<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Posts;

use XCloud\ChangelogPublisher\Generator\ChangelogData;

interface PostCreatorInterface
{
    public function createOrUpdate(ChangelogData $data, string $tag, string $content): int;
}
