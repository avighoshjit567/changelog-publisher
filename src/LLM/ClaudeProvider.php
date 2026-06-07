<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\LLM;

use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\InvalidChangelogDataException;
use XCloud\ChangelogPublisher\Http\HttpClient;

final class ClaudeProvider implements LLMProvider
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly string $apiKey,
        private readonly string $model,
    ) {
    }

    public function generate(GenerationRequest $request): ChangelogData
    {
        $body = json_encode([
            'model' => $this->model,
            'max_tokens' => 2048,
            'messages' => [
                ['role' => 'user', 'content' => $request->renderPrompt()],
            ],
        ], JSON_THROW_ON_ERROR);

        $response = $this->http->post('https://api.anthropic.com/v1/messages', [
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ], $body);

        if (! $response->isOk()) {
            throw new LLMException("Claude request failed ({$response->status}): {$response->body}");
        }

        $text = $response->json()['content'][0]['text'] ?? '';
        $payload = json_decode((string) $text, true);

        if (! is_array($payload)) {
            throw new LLMException('Claude returned a non-JSON changelog payload.');
        }

        try {
            return ChangelogData::fromArray($payload);
        } catch (InvalidChangelogDataException $e) {
            throw new LLMException('Claude returned invalid changelog data: ' . $e->getMessage(), 0, $e);
        }
    }
}
