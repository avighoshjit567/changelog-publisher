<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Plugin;

final class PluginTest extends TestCase
{
    public function test_it_exposes_its_version(): void
    {
        $this->assertSame('0.1.0', Plugin::VERSION);
    }
}
