<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Notes\ChangeLine;
use XCloud\ChangelogPublisher\Notes\NotesFilter;

final class NotesFilterTest extends TestCase
{
    private function body(): string
    {
        return (string) file_get_contents(__DIR__ . '/../Fixtures/release-v2.6.3-body.txt');
    }

    public function test_it_keeps_only_user_facing_lines(): void
    {
        $lines = (new NotesFilter())->filter($this->body());

        $titles = array_map(static fn (ChangeLine $l): string => $l->title, $lines);

        $this->assertContains('refine Total Cost layout + transparent-input consistency on server creation', $titles);
        $this->assertContains('stop false-positive service alert for non-required Redis and active PHP', $titles);
        $this->assertContains('Global command palette (⌘K) search', $titles);
    }

    public function test_it_drops_bot_chore_refactor_devbump_and_version_lines(): void
    {
        $lines = (new NotesFilter())->filter($this->body());

        $titles = array_map(static fn (ChangeLine $l): string => $l->title, $lines);

        $this->assertNotContains('nginx version sync and module self-heal for old servers', $titles);
        $this->assertCount(3, $lines);
    }

    public function test_it_extracts_the_conventional_prefix(): void
    {
        $lines = (new NotesFilter())->filter($this->body());

        $byTitle = [];
        foreach ($lines as $line) {
            $byTitle[$line->title] = $line->prefix;
        }

        $this->assertSame('FEAT', $byTitle['Global command palette (⌘K) search']);
        $this->assertSame('FIX', $byTitle['stop false-positive service alert for non-required Redis and active PHP']);
    }

    public function test_it_ignores_new_contributors_and_full_changelog_sections(): void
    {
        $lines = (new NotesFilter())->filter($this->body());

        foreach ($lines as $line) {
            $this->assertStringNotContainsString('made their first contribution', $line->title);
            $this->assertStringNotContainsString('Full Changelog', $line->title);
        }
    }
}
