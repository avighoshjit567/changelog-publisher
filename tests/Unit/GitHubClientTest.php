<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\GitHub\GitHubClient;
use XCloud\ChangelogPublisher\GitHub\GitHubException;
use XCloud\ChangelogPublisher\Http\HttpResponse;
use XCloud\ChangelogPublisher\Tests\Support\FakeHttpClient;

final class GitHubClientTest extends TestCase
{
    private function fixture(): string
    {
        return (string) file_get_contents(__DIR__ . '/../Fixtures/release-v2.6.3.json');
    }

    public function test_it_fetches_and_maps_the_latest_release(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, $this->fixture()));
        $client = new GitHubClient($http, 'xCloudDev/xCloud', 'secret-token');

        $release = $client->latestRelease();

        $this->assertSame('v2.6.3', $release->tag);
        $this->assertSame('v2.6.3', $release->name);
        $this->assertSame('2026-06-07T10:24:08Z', $release->publishedAt);
        $this->assertStringContainsString('What\'s Changed', $release->body);
    }

    public function test_it_calls_the_correct_url_with_auth_headers(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, $this->fixture()));
        (new GitHubClient($http, 'xCloudDev/xCloud', 'secret-token'))->latestRelease();

        $this->assertSame(
            'https://api.github.com/repos/xCloudDev/xCloud/releases/latest',
            $http->lastUrl
        );
        $this->assertSame('Bearer secret-token', $http->lastHeaders['Authorization']);
        $this->assertSame('application/vnd.github+json', $http->lastHeaders['Accept']);
    }

    public function test_it_fetches_a_release_by_tag(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, $this->fixture()));
        (new GitHubClient($http, 'xCloudDev/xCloud', 'token'))->releaseByTag('v2.6.3');

        $this->assertSame(
            'https://api.github.com/repos/xCloudDev/xCloud/releases/tags/v2.6.3',
            $http->lastUrl
        );
    }

    public function test_it_throws_on_non_2xx(): void
    {
        $http = new FakeHttpClient(new HttpResponse(404, '{"message":"Not Found"}'));
        $client = new GitHubClient($http, 'xCloudDev/xCloud', 'token');

        $this->expectException(GitHubException::class);
        $client->latestRelease();
    }
}
