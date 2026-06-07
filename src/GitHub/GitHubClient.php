<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\GitHub;

use XCloud\ChangelogPublisher\Http\HttpClient;

final class GitHubClient implements GitHubClientInterface
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly string $repo,
        private readonly string $token,
    ) {
    }

    public function latestRelease(): GitHubRelease
    {
        return $this->fetch("https://api.github.com/repos/{$this->repo}/releases/latest");
    }

    public function releaseByTag(string $tag): GitHubRelease
    {
        return $this->fetch("https://api.github.com/repos/{$this->repo}/releases/tags/" . rawurlencode($tag));
    }

    private function fetch(string $url): GitHubRelease
    {
        $response = $this->http->get($url, [
            'Authorization' => "Bearer {$this->token}",
            'Accept' => 'application/vnd.github+json',
            'User-Agent' => 'xcloud-changelog-publisher',
            'X-GitHub-Api-Version' => '2022-11-28',
        ]);

        if (! $response->isOk()) {
            throw new GitHubException("GitHub request failed ({$response->status}): {$response->body}");
        }

        return GitHubRelease::fromArray($response->json());
    }
}
