<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Support;

use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\LLM\GenerationRequest;
use XCloud\ChangelogPublisher\LLM\LLMProvider;

final class RecordingLLMProvider implements LLMProvider
{
    public ?GenerationRequest $lastRequest = null;

    public function __construct(private readonly ChangelogData $response)
    {
    }

    public function generate(GenerationRequest $request): ChangelogData
    {
        $this->lastRequest = $request;

        return $this->response;
    }
}
