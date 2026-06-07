<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\GitHub;

interface GitHubClientInterface
{
    public function latestRelease(): GitHubRelease;

    public function releaseByTag(string $tag): GitHubRelease;
}
