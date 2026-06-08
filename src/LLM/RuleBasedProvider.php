<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\LLM;

use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\Section;
use XCloud\ChangelogPublisher\Notes\ChangeLine;

final class RuleBasedProvider implements LLMProvider
{
    /**
     * @param array<string, string> $headingMap  Conventional prefix => section heading.
     */
    public function __construct(
        private readonly array $headingMap = ['FEAT' => 'New Features', 'FIX' => 'Bug Fixes'],
        private readonly string $defaultHeading = 'Other Changes',
    ) {
    }

    public function generate(GenerationRequest $request): ChangelogData
    {
        $buckets = [];
        foreach ($request->changes as $change) {
            $heading = $this->headingMap[$change->prefix] ?? $this->defaultHeading;
            $buckets[$heading][] = $change->title;
        }

        $order = array_values($this->headingMap);
        $order[] = $this->defaultHeading;
        $order = array_values(array_unique($order));

        $sections = [];
        foreach ($order as $heading) {
            if (! empty($buckets[$heading])) {
                $sections[] = new Section($heading, $buckets[$heading]);
            }
        }

        return new ChangelogData(
            $request->version,
            $request->date,
            "What's new in {$request->version}.",
            $sections,
        );
    }
}
