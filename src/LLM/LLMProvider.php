<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\LLM;

use XCloud\ChangelogPublisher\Generator\ChangelogData;

interface LLMProvider
{
    public function generate(GenerationRequest $request): ChangelogData;
}
