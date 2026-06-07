<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\InvalidChangelogDataException;

final class ChangelogDataTest extends TestCase
{
    private function valid(): array
    {
        return [
            'version' => 'v2.6.3',
            'date' => '2026-06-07',
            'summary' => 'A friendly summary.',
            'sections' => [
                ['heading' => 'New Features', 'items' => ['Command palette']],
                ['heading' => 'Bug Fixes', 'items' => ['Fixed Redis alert']],
            ],
        ];
    }

    public function test_it_builds_from_a_valid_array(): void
    {
        $data = ChangelogData::fromArray($this->valid());

        $this->assertSame('v2.6.3', $data->version);
        $this->assertSame('A friendly summary.', $data->summary);
        $this->assertCount(2, $data->sections);
        $this->assertSame('New Features', $data->sections[0]->heading);
        $this->assertSame(['Command palette'], $data->sections[0]->items);
    }

    public function test_it_rejects_missing_version(): void
    {
        $payload = $this->valid();
        unset($payload['version']);

        $this->expectException(InvalidChangelogDataException::class);
        ChangelogData::fromArray($payload);
    }

    public function test_it_rejects_when_no_sections(): void
    {
        $payload = $this->valid();
        $payload['sections'] = [];

        $this->expectException(InvalidChangelogDataException::class);
        ChangelogData::fromArray($payload);
    }

    public function test_it_rejects_a_section_without_items_array(): void
    {
        $payload = $this->valid();
        $payload['sections'] = [['heading' => 'Oops']];

        $this->expectException(InvalidChangelogDataException::class);
        ChangelogData::fromArray($payload);
    }

    public function test_it_round_trips_to_array(): void
    {
        $this->assertSame($this->valid(), ChangelogData::fromArray($this->valid())->toArray());
    }
}
