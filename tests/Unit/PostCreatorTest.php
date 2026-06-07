<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\Section;
use XCloud\ChangelogPublisher\Posts\PostCreator;

final class PostCreatorTest extends TestCase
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

    private function data(): ChangelogData
    {
        return new ChangelogData('v2.6.3', '2026-06-07', 'Summary', [
            new Section('New Features', ['Command palette']),
        ]);
    }

    public function test_it_inserts_a_new_draft_when_no_post_exists_for_the_tag(): void
    {
        Functions\when('get_posts')->justReturn([]); // none found by tag
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('update_post_meta')->justReturn(true);

        $captured = [];
        Functions\when('wp_insert_post')->alias(function (array $args) use (&$captured): int {
            $captured = $args;

            return 555;
        });

        $id = (new PostCreator('changelog', 'draft'))
            ->createOrUpdate($this->data(), 'v2.6.3', '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->');

        $this->assertSame(555, $id);
        $this->assertSame('changelog', $captured['post_type']);
        $this->assertSame('draft', $captured['post_status']);
        $this->assertSame('v2.6.3', $captured['post_title']);
    }

    public function test_it_updates_the_existing_draft_when_a_post_for_the_tag_exists(): void
    {
        Functions\when('get_posts')->justReturn([777]); // existing post id
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('update_post_meta')->justReturn(true);

        $captured = [];
        Functions\when('wp_update_post')->alias(function (array $args) use (&$captured): int {
            $captured = $args;

            return 777;
        });

        $id = (new PostCreator('changelog', 'draft'))
            ->createOrUpdate($this->data(), 'v2.6.3', '<p>new</p>');

        $this->assertSame(777, $id);
        $this->assertSame(777, $captured['ID']);
        $this->assertStringContainsString('new', $captured['post_content']);
    }

    public function test_it_throws_when_insert_fails(): void
    {
        Functions\when('get_posts')->justReturn([]);
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('wp_insert_post')->justReturn(0);

        $this->expectException(\RuntimeException::class);

        (new PostCreator('changelog', 'draft'))
            ->createOrUpdate($this->data(), 'v2.6.3', '<p>x</p>');
    }
}
