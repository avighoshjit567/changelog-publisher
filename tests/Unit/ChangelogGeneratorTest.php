<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\ChangelogGenerator;
use XCloud\ChangelogPublisher\Generator\Section;
use XCloud\ChangelogPublisher\GitHub\GitHubRelease;
use XCloud\ChangelogPublisher\Notes\NotesFilter;
use XCloud\ChangelogPublisher\Tests\Support\RecordingLLMProvider;

final class ChangelogGeneratorTest extends TestCase
{
    public function test_it_filters_notes_and_passes_metadata_to_the_provider(): void
    {
        $release = new GitHubRelease(
            'v2.6.3',
            'v2.6.3',
            "## What's Changed\n* FEAT: Command palette by @sazzad in https://github.com/x/x/pull/1\n* CHORE: noise by @bot in https://github.com/x/x/pull/2\n",
            '2026-06-07T10:24:08Z',
            'https://github.com/x/x/releases/tag/v2.6.3',
        );

        $provider = new RecordingLLMProvider(
            new ChangelogData('v2.6.3', '2026-06-07', 'Summary', [
                new Section('New Features', ['Command palette']),
            ]),
        );

        $generator = new ChangelogGenerator(new NotesFilter(), $provider);
        $data = $generator->generate($release, 'PROMPT {{CHANGES}}');

        $captured = $provider->lastRequest;
        $this->assertNotNull($captured);
        $this->assertSame('v2.6.3', $captured->version);
        $this->assertSame('2026-06-07', $captured->date); // derived from published_at
        $this->assertCount(1, $captured->changes); // CHORE filtered out
        $this->assertSame('Command palette', $captured->changes[0]->title);
        $this->assertSame('Command palette', $data->sections[0]->items[0]);
    }

    public function test_it_throws_when_no_user_facing_changes_survive_filtering(): void
    {
        $release = new GitHubRelease(
            'v2.6.3',
            'v2.6.3',
            "## What's Changed\n* CHORE: noise by @someone in https://github.com/x/x/pull/2\n",
            '2026-06-07T10:24:08Z',
            'https://github.com/x/x/releases/tag/v2.6.3',
        );

        $provider = new RecordingLLMProvider(
            new ChangelogData('v2.6.3', '2026-06-07', 'Summary', [
                new Section('New', ['x']),
            ]),
        );

        $generator = new ChangelogGenerator(new NotesFilter(), $provider);

        $this->expectException(\RuntimeException::class);
        $generator->generate($release, 'PROMPT');
    }
}
