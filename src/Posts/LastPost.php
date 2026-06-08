<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Posts;

final class LastPost
{
    public function __construct(
        public readonly string $title,
        public readonly string $editUrl,
        public readonly string $date,
        public readonly string $status,
    ) {
    }
}
