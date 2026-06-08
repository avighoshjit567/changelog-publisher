<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\LLM\GenerationRequest;
use XCloud\ChangelogPublisher\LLM\RuleBasedProvider;
use XCloud\ChangelogPublisher\Notes\ChangeLine;

final class RuleBasedProviderTest extends TestCase
{
    private function request(array $changes): GenerationRequest
    {
        return new GenerationRequest('v1.1.0', '2026-06-08', $changes, 'unused');
    }

    public function test_it_groups_changes_by_prefix_into_mapped_headings(): void
    {
        $data = (new RuleBasedProvider())->generate($this->request([
            new ChangeLine('FEAT', 'Dark mode'),
            new ChangeLine('FIX', 'Login crash'),
            new ChangeLine('PERF', 'Faster uploads'),
            new ChangeLine('', 'Misc tweak'),
        ]));

        $this->assertInstanceOf(ChangelogData::class, $data);

        $byHeading = [];
        foreach ($data->sections as $section) {
            $byHeading[$section->heading] = $section->items;
        }

        $this->assertSame(['Dark mode'], $byHeading['New Features']);
        $this->assertSame(['Login crash'], $byHeading['Bug Fixes']);
        $this->assertSame(['Faster uploads', 'Misc tweak'], $byHeading['Other Changes']);
    }

    public function test_it_orders_sections_features_then_fixes_then_other(): void
    {
        $data = (new RuleBasedProvider())->generate($this->request([
            new ChangeLine('', 'Misc'),
            new ChangeLine('FIX', 'Bug'),
            new ChangeLine('FEAT', 'Feature'),
        ]));

        $headings = array_map(static fn ($s): string => $s->heading, $data->sections);

        $this->assertSame(['New Features', 'Bug Fixes', 'Other Changes'], $headings);
    }

    public function test_it_omits_empty_sections_and_sets_version_summary(): void
    {
        $data = (new RuleBasedProvider())->generate($this->request([
            new ChangeLine('FEAT', 'Only a feature'),
        ]));

        $headings = array_map(static fn ($s): string => $s->heading, $data->sections);

        $this->assertSame(['New Features'], $headings); // no Bug Fixes / Other Changes
        $this->assertSame('v1.1.0', $data->version);
        $this->assertSame('2026-06-08', $data->date);
        $this->assertStringContainsString('v1.1.0', $data->summary);
        $this->assertNotSame('', $data->summary);
    }
}
