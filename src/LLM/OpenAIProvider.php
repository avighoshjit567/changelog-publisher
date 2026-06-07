<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\LLM;

use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\InvalidChangelogDataException;
use XCloud\ChangelogPublisher\Http\HttpClient;

final class OpenAIProvider implements LLMProvider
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
            'messages' => [
                ['role' => 'user', 'content' => $request->renderPrompt()],
            ],
            'response_format' => ['type' => 'json_object'],
        ], JSON_THROW_ON_ERROR);

        $response = $this->http->post('https://api.openai.com/v1/chat/completions', [
            'Authorization' => "Bearer {$this->apiKey}",
            'Content-Type' => 'application/json',
        ], $body);

        if (! $response->isOk()) {
            throw new LLMException("OpenAI request failed ({$response->status}): {$response->body}");
        }

        $text = $response->json()['choices'][0]['message']['content'] ?? '';
        $payload = json_decode((string) $text, true);

        if (! is_array($payload)) {
            throw new LLMException('OpenAI returned a non-JSON changelog payload.');
        }

        try {
            return ChangelogData::fromArray($payload);
        } catch (InvalidChangelogDataException $e) {
            throw new LLMException('OpenAI returned invalid changelog data: ' . $e->getMessage(), 0, $e);
        }
    }
}
