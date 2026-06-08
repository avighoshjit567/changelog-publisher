<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Http\HttpResponse;
use XCloud\ChangelogPublisher\LLM\ClaudeProvider;
use XCloud\ChangelogPublisher\LLM\LLMException;
use XCloud\ChangelogPublisher\LLM\OpenAIProvider;
use XCloud\ChangelogPublisher\LLM\ProviderFactory;
use XCloud\ChangelogPublisher\Tests\Support\FakeHttpClient;

final class ProviderFactoryTest extends TestCase
{
    private function factory(): ProviderFactory
    {
        return new ProviderFactory(new FakeHttpClient(new HttpResponse(200, '{}')));
    }

    public function test_it_makes_a_claude_provider(): void
    {
        $this->assertInstanceOf(
            ClaudeProvider::class,
            $this->factory()->make('claude', 'key', 'claude-sonnet-4-6')
        );
    }

    public function test_it_makes_an_openai_provider(): void
    {
        $this->assertInstanceOf(
            OpenAIProvider::class,
            $this->factory()->make('openai', 'key', 'gpt-4o')
        );
    }

    public function test_it_throws_on_unknown_provider(): void
    {
        $this->expectException(LLMException::class);
        $this->factory()->make('gemini', 'key', 'model');
    }

    public function test_it_makes_a_rule_based_provider_for_none(): void
    {
        $this->assertInstanceOf(
            \XCloud\ChangelogPublisher\LLM\RuleBasedProvider::class,
            $this->factory()->make('none', '', '')
        );
    }
}
