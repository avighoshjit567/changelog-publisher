<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Action\GenerateChangelogAction;
use XCloud\ChangelogPublisher\Plugin;
use XCloud\ChangelogPublisher\Settings;

final class PluginTest extends TestCase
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

    public function test_it_exposes_its_version(): void
    {
        $this->assertSame('0.1.0', Plugin::VERSION);
    }

    public function test_it_builds_a_generate_action_from_settings(): void
    {
        Functions\when('get_option')->justReturn([
            'github_repo' => 'xCloudDev/xCloud',
            'github_token' => 'token',
            'llm_provider' => 'claude',
            'llm_api_key' => 'key',
            'llm_model' => 'claude-sonnet-4-6',
            'post_type' => 'changelog',
            'post_status' => 'draft',
            'prompt_template' => 'PROMPT {{CHANGES}}',
        ]);

        $action = Plugin::buildAction(new Settings());

        $this->assertInstanceOf(GenerateChangelogAction::class, $action);
    }

    public function test_resolve_provider_uses_configured_provider_when_key_present(): void
    {
        Functions\when('get_option')->justReturn(['llm_provider' => 'claude', 'llm_api_key' => 'key']);

        $this->assertSame('claude', Plugin::resolveProviderName(new Settings()));
    }

    public function test_resolve_provider_falls_back_to_none_when_api_key_blank(): void
    {
        Functions\when('get_option')->justReturn(['llm_provider' => 'openai', 'llm_api_key' => '']);

        $this->assertSame('none', Plugin::resolveProviderName(new Settings()));
    }

    public function test_resolve_provider_keeps_none_when_explicitly_selected(): void
    {
        Functions\when('get_option')->justReturn(['llm_provider' => 'none', 'llm_api_key' => '']);

        $this->assertSame('none', Plugin::resolveProviderName(new Settings()));
    }
}
