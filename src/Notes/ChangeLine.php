<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Notes;

final class ChangeLine
{
    public function __construct(
        public readonly string $prefix,
        public readonly string $title,
    ) {
    }
}
