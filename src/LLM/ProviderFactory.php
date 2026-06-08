<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\LLM;

use XCloud\ChangelogPublisher\Http\HttpClient;

final class ProviderFactory
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    public function make(string $provider, string $apiKey, string $model): LLMProvider
    {
        return match ($provider) {
            'claude' => new ClaudeProvider($this->http, $apiKey, $model),
            'openai' => new OpenAIProvider($this->http, $apiKey, $model),
            'none' => new RuleBasedProvider(),
            default => throw new LLMException("Unknown LLM provider: {$provider}"),
        };
    }
}
