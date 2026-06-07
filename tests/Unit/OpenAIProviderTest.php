<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Http\HttpResponse;
use XCloud\ChangelogPublisher\LLM\GenerationRequest;
use XCloud\ChangelogPublisher\LLM\LLMException;
use XCloud\ChangelogPublisher\LLM\OpenAIProvider;
use XCloud\ChangelogPublisher\Notes\ChangeLine;
use XCloud\ChangelogPublisher\Tests\Support\FakeHttpClient;

final class OpenAIProviderTest extends TestCase
{
    private function request(): GenerationRequest
    {
        return new GenerationRequest(
            'v2.6.3',
            '2026-06-07',
            [new ChangeLine('FIX', 'Fixed Redis alert')],
            'V:{{VERSION}} C:{{CHANGES}}',
        );
    }

    private function openAiBody(array $payload): string
    {
        return json_encode([
            'choices' => [
                ['message' => ['content' => json_encode($payload)]],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    public function test_it_returns_changelog_data_from_openai_response(): void
    {
        $payload = [
            'version' => 'v2.6.3',
            'date' => '2026-06-07',
            'summary' => 'Summary.',
            'sections' => [['heading' => 'Bug Fixes', 'items' => ['Fixed Redis alert']]],
        ];
        $http = new FakeHttpClient(new HttpResponse(200, $this->openAiBody($payload)));

        $data = (new OpenAIProvider($http, 'key', 'gpt-4o'))->generate($this->request());

        $this->assertInstanceOf(ChangelogData::class, $data);
        $this->assertSame('Fixed Redis alert', $data->sections[0]->items[0]);
    }

    public function test_it_sends_bearer_auth_and_model(): void
    {
        $payload = [
            'version' => 'v2.6.3',
            'date' => '2026-06-07',
            'summary' => 'Summary.',
            'sections' => [['heading' => 'Bug Fixes', 'items' => ['x']]],
        ];
        $http = new FakeHttpClient(new HttpResponse(200, $this->openAiBody($payload)));

        (new OpenAIProvider($http, 'secret', 'gpt-4o'))->generate($this->request());

        $this->assertSame('https://api.openai.com/v1/chat/completions', $http->lastUrl);
        $this->assertSame('Bearer secret', $http->lastHeaders['Authorization']);
        $this->assertStringContainsString('gpt-4o', (string) $http->lastBody);
    }

    public function test_it_throws_on_api_error(): void
    {
        $http = new FakeHttpClient(new HttpResponse(429, '{"error":"rate limit"}'));

        $this->expectException(LLMException::class);
        (new OpenAIProvider($http, 'key', 'gpt-4o'))->generate($this->request());
    }
}
