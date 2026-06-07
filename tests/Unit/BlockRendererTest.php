<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\Section;
use XCloud\ChangelogPublisher\Rendering\BlockRenderer;
use XCloud\ChangelogPublisher\Rendering\BlockTemplate;

final class BlockRendererTest extends TestCase
{
    private function data(): ChangelogData
    {
        return new ChangelogData('v2.6.3', '2026-06-07', 'A friendly summary.', [
            new Section('New Features', ['Command palette', 'Guided SSH setup']),
            new Section('Bug Fixes', ['Fixed Redis alert']),
        ]);
    }

    public function test_it_renders_summary_and_all_section_headings(): void
    {
        $html = (new BlockRenderer(BlockTemplate::default()))->render($this->data());

        $this->assertStringContainsString('A friendly summary.', $html);
        $this->assertStringContainsString('New Features', $html);
        $this->assertStringContainsString('Bug Fixes', $html);
    }

    public function test_it_renders_every_item(): void
    {
        $html = (new BlockRenderer(BlockTemplate::default()))->render($this->data());

        $this->assertStringContainsString('Command palette', $html);
        $this->assertStringContainsString('Guided SSH setup', $html);
        $this->assertStringContainsString('Fixed Redis alert', $html);
    }

    public function test_it_escapes_html_in_content(): void
    {
        $data = new ChangelogData('v1', '2026-06-07', 'Summary <script>', [
            new Section('New', ['<b>bold</b> & stuff']),
        ]);

        $html = (new BlockRenderer(BlockTemplate::default()))->render($data);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;b&gt;bold&lt;/b&gt; &amp; stuff', $html);
    }

    public function test_it_produces_valid_block_comment_delimiters(): void
    {
        $html = (new BlockRenderer(BlockTemplate::default()))->render($this->data());

        $this->assertSame(
            substr_count($html, '<!-- wp:'),
            substr_count($html, '<!-- /wp:')
        );
    }
}
