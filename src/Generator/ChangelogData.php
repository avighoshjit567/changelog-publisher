<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Generator;

final class ChangelogData
{
    /**
     * @param list<Section> $sections
     */
    public function __construct(
        public readonly string $version,
        public readonly string $date,
        public readonly string $summary,
        public readonly array $sections,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        foreach (['version', 'date', 'summary'] as $key) {
            if (! isset($data[$key]) || ! is_string($data[$key]) || trim($data[$key]) === '') {
                throw new InvalidChangelogDataException("Missing or empty field: {$key}");
            }
        }

        if (! isset($data['sections']) || ! is_array($data['sections']) || $data['sections'] === []) {
            throw new InvalidChangelogDataException('At least one section is required.');
        }

        $sections = [];
        foreach ($data['sections'] as $section) {
            if (! is_array($section)
                || ! isset($section['heading'])
                || ! is_string($section['heading'])
                || trim($section['heading']) === ''
                || ! isset($section['items'])
                || ! is_array($section['items'])
            ) {
                throw new InvalidChangelogDataException('Each section needs a heading and an items array.');
            }

            $items = [];
            foreach ($section['items'] as $item) {
                if (is_string($item) && trim($item) !== '') {
                    $items[] = $item;
                }
            }

            $sections[] = new Section($section['heading'], $items);
        }

        return new self($data['version'], $data['date'], $data['summary'], $sections);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'date' => $this->date,
            'summary' => $this->summary,
            'sections' => array_map(
                static fn (Section $s): array => ['heading' => $s->heading, 'items' => $s->items],
                $this->sections,
            ),
        ];
    }
}
