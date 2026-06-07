<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use Brain\Monkey;
use Mockery;
use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Action\GenerateChangelogAction;
use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\ChangelogGeneratorInterface;
use XCloud\ChangelogPublisher\Generator\Section;
use XCloud\ChangelogPublisher\GitHub\GitHubClientInterface;
use XCloud\ChangelogPublisher\GitHub\GitHubRelease;
use XCloud\ChangelogPublisher\Posts\PostCreatorInterface;
use XCloud\ChangelogPublisher\Rendering\BlockRenderer;
use XCloud\ChangelogPublisher\Rendering\BlockTemplate;

final class GenerateChangelogActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_runs_latest_release_through_the_full_pipeline(): void
    {
        $release = new GitHubRelease('v2.6.3', 'v2.6.3', '## What\'s Changed', '2026-06-07T10:00:00Z', 'url');
        $data = new ChangelogData('v2.6.3', '2026-06-07', 'Summary', [new Section('New', ['x'])]);

        $github = Mockery::mock(GitHubClientInterface::class);
        $github->shouldReceive('latestRelease')->once()->andReturn($release);
        $github->shouldNotReceive('releaseByTag');

        $generator = Mockery::mock(ChangelogGeneratorInterface::class);
        $generator->shouldReceive('generate')->once()->with($release, 'PROMPT')->andReturn($data);

        $posts = Mockery::mock(PostCreatorInterface::class);
        $posts->shouldReceive('createOrUpdate')->once()
            ->with($data, 'v2.6.3', Mockery::type('string'))
            ->andReturn(555);

        $action = new GenerateChangelogAction(
            $github,
            $generator,
            new BlockRenderer(BlockTemplate::default()),
            $posts,
            'PROMPT',
        );

        $this->assertSame(555, $action->execute());
    }

    public function test_it_uses_release_by_tag_when_a_tag_is_given(): void
    {
        $release = new GitHubRelease('v2.6.2', 'v2.6.2', 'body', '2026-05-01T10:00:00Z', 'url');
        $data = new ChangelogData('v2.6.2', '2026-05-01', 'Summary', [new Section('New', ['x'])]);

        $github = Mockery::mock(GitHubClientInterface::class);
        $github->shouldReceive('releaseByTag')->once()->with('v2.6.2')->andReturn($release);

        $generator = Mockery::mock(ChangelogGeneratorInterface::class);
        $generator->shouldReceive('generate')->andReturn($data);

        $posts = Mockery::mock(PostCreatorInterface::class);
        $posts->shouldReceive('createOrUpdate')->andReturn(99);

        $action = new GenerateChangelogAction(
            $github,
            $generator,
            new BlockRenderer(BlockTemplate::default()),
            $posts,
            'PROMPT',
        );

        $this->assertSame(99, $action->execute('v2.6.2'));
    }
}
