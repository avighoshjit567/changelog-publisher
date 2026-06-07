<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Generator;

final class Section
{
    /**
     * @param list<string> $items
     */
    public function __construct(
        public readonly string $heading,
        public readonly array $items,
    ) {
    }
}
