<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Posts\LastPost;
use XCloud\ChangelogPublisher\Posts\PostLookup;

final class PostLookupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_it_returns_the_latest_generated_post_mapped(): void
    {
        Functions\when('get_posts')->justReturn([123]);
        Functions\when('get_the_title')->justReturn('v1.1.0');
        Functions\when('get_edit_post_link')->justReturn('http://wp/edit?post=123');
        Functions\when('get_the_date')->justReturn('2026-06-08');
        Functions\when('get_post_status')->justReturn('draft');

        $last = (new PostLookup())->latest('xcloud-changelog');

        $this->assertInstanceOf(LastPost::class, $last);
        $this->assertSame('v1.1.0', $last->title);
        $this->assertSame('http://wp/edit?post=123', $last->editUrl);
        $this->assertSame('2026-06-08', $last->date);
        $this->assertSame('draft', $last->status);
    }

    public function test_it_returns_null_when_no_generated_post_exists(): void
    {
        Functions\when('get_posts')->justReturn([]);

        $this->assertNull((new PostLookup())->latest('xcloud-changelog'));
    }
}
