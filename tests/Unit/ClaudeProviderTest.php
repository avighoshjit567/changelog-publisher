<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Http\HttpResponse;
use XCloud\ChangelogPublisher\LLM\ClaudeProvider;
use XCloud\ChangelogPublisher\LLM\GenerationRequest;
use XCloud\ChangelogPublisher\LLM\LLMException;
use XCloud\ChangelogPublisher\Notes\ChangeLine;
use XCloud\ChangelogPublisher\Tests\Support\FakeHttpClient;

final class ClaudeProviderTest extends TestCase
{
    private function request(): GenerationRequest
    {
        return new GenerationRequest(
            'v2.6.3',
            '2026-06-07',
            [new ChangeLine('FEAT', 'Global command palette')],
            'Version: {{VERSION}} Date: {{DATE}} Changes: {{CHANGES}}',
        );
    }

    private function claudeBody(array $payload): string
    {
        return json_encode([
            'content' => [
                ['type' => 'text', 'text' => json_encode($payload)],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    public function test_it_returns_changelog_data_from_claude_response(): void
    {
        $payload = [
            'version' => 'v2.6.3',
            'date' => '2026-06-07',
            'summary' => 'Summary.',
            'sections' => [['heading' => 'New Features', 'items' => ['Command palette']]],
        ];
        $http = new FakeHttpClient(new HttpResponse(200, $this->claudeBody($payload)));

        $data = (new ClaudeProvider($http, 'key', 'claude-sonnet-4-6'))->generate($this->request());

        $this->assertInstanceOf(ChangelogData::class, $data);
        $this->assertSame('Command palette', $data->sections[0]->items[0]);
    }

    public function test_it_sends_api_key_and_model(): void
    {
        $payload = [
            'version' => 'v2.6.3',
            'date' => '2026-06-07',
            'summary' => 'Summary.',
            'sections' => [['heading' => 'New', 'items' => ['x']]],
        ];
        $http = new FakeHttpClient(new HttpResponse(200, $this->claudeBody($payload)));

        (new ClaudeProvider($http, 'secret', 'claude-sonnet-4-6'))->generate($this->request());

        $this->assertSame('https://api.anthropic.com/v1/messages', $http->lastUrl);
        $this->assertSame('secret', $http->lastHeaders['x-api-key']);
        $this->assertStringContainsString('claude-sonnet-4-6', (string) $http->lastBody);
        $this->assertStringContainsString('Global command palette', (string) $http->lastBody);
    }

    public function test_it_throws_on_api_error(): void
    {
        $http = new FakeHttpClient(new HttpResponse(401, '{"error":"bad key"}'));

        $this->expectException(LLMException::class);
        (new ClaudeProvider($http, 'key', 'claude-sonnet-4-6'))->generate($this->request());
    }

    public function test_it_throws_when_response_text_is_not_json(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, $this->claudeBody([])));

        $this->expectException(LLMException::class);
        (new ClaudeProvider($http, 'key', 'claude-sonnet-4-6'))->generate($this->request());
    }
}
