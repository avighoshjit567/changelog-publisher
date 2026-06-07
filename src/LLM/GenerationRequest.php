<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\LLM;

use XCloud\ChangelogPublisher\Notes\ChangeLine;

final class GenerationRequest
{
    /**
     * @param list<ChangeLine> $changes
     */
    public function __construct(
        public readonly string $version,
        public readonly string $date,
        public readonly array $changes,
        public readonly string $promptTemplate,
    ) {
    }

    public function renderPrompt(): string
    {
        $changeText = implode("\n", array_map(
            static function (ChangeLine $c): string {
                $prefix = $c->prefix !== '' ? "[{$c->prefix}] " : '';

                return "- {$prefix}{$c->title}";
            },
            $this->changes,
        ));

        return strtr($this->promptTemplate, [
            '{{VERSION}}' => $this->version,
            '{{DATE}}' => $this->date,
            '{{CHANGES}}' => $changeText,
        ]);
    }
}
