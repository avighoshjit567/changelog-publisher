<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Generator;

use XCloud\ChangelogPublisher\GitHub\GitHubRelease;

interface ChangelogGeneratorInterface
{
    public function generate(GitHubRelease $release, string $promptTemplate): ChangelogData;
}
