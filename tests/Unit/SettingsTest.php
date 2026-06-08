<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Settings;

final class SettingsTest extends TestCase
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

    public function test_it_reads_typed_values_from_the_option(): void
    {
        Functions\when('get_option')->justReturn([
            'github_repo' => 'xCloudDev/xCloud',
            'github_token' => 'ghp_secret1234',
            'llm_provider' => 'claude',
            'llm_api_key' => 'sk-key',
            'llm_model' => 'claude-sonnet-4-6',
            'post_type' => 'changelog',
            'prompt_template' => 'PROMPT',
            'post_status' => 'draft',
        ]);

        $settings = new Settings();

        $this->assertSame('xCloudDev/xCloud', $settings->githubRepo());
        $this->assertSame('ghp_secret1234', $settings->githubToken());
        $this->assertSame('claude', $settings->llmProvider());
        $this->assertSame('claude-sonnet-4-6', $settings->llmModel());
        $this->assertSame('changelog', $settings->postType());
        $this->assertSame('draft', $settings->postStatus());
    }

    public function test_it_falls_back_to_defaults_when_option_is_empty(): void
    {
        Functions\when('get_option')->justReturn(false);

        $settings = new Settings();

        $this->assertSame('', $settings->githubRepo());
        $this->assertSame('draft', $settings->postStatus());
        $this->assertNotSame('', $settings->promptTemplate()); // ships with a default prompt
    }

    public function test_it_masks_the_github_token(): void
    {
        Functions\when('get_option')->justReturn(['github_token' => 'ghp_secret1234']);

        $this->assertSame('••••1234', (new Settings())->maskedGithubToken());
    }

    public function test_it_lists_public_custom_post_types_for_the_dropdown(): void
    {
        Functions\when('get_post_types')->justReturn([
            'changelog' => 'changelog',
            'product' => 'product',
        ]);

        $choices = (new Settings())->postTypeChoices();

        $this->assertArrayHasKey('changelog', $choices);
        $this->assertArrayHasKey('product', $choices);
    }

    public function test_it_sanitizes_submitted_settings(): void
    {
        Functions\when('get_option')->justReturn(false);
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_textarea_field')->returnArg();

        $clean = (new Settings())->sanitize([
            'github_repo' => 'xCloudDev/xCloud',
            'llm_provider' => 'openai',
            'prompt_template' => 'Hello {{CHANGES}}',
            'unexpected' => 'dropped',
        ]);

        $this->assertSame('xCloudDev/xCloud', $clean['github_repo']);
        $this->assertSame('openai', $clean['llm_provider']);
        $this->assertSame('Hello {{CHANGES}}', $clean['prompt_template']);
        $this->assertArrayNotHasKey('unexpected', $clean);
    }

    public function test_sanitize_keeps_existing_secret_when_submitted_blank(): void
    {
        Functions\when('get_option')->justReturn([
            'github_token' => 'ghp_keepme1234',
            'llm_api_key' => 'sk-keepme',
        ]);
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_textarea_field')->returnArg();

        $clean = (new Settings())->sanitize(['github_token' => '', 'llm_api_key' => '']);

        $this->assertSame('ghp_keepme1234', $clean['github_token']);
        $this->assertSame('sk-keepme', $clean['llm_api_key']);
    }

    public function test_sanitize_updates_secret_when_a_new_value_is_provided(): void
    {
        Functions\when('get_option')->justReturn(['github_token' => 'old']);
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_textarea_field')->returnArg();

        $clean = (new Settings())->sanitize(['github_token' => 'new-token']);

        $this->assertSame('new-token', $clean['github_token']);
    }

    public function test_it_masks_the_llm_api_key(): void
    {
        Functions\when('get_option')->justReturn(['llm_api_key' => 'sk-secret9876']);

        $this->assertSame('••••9876', (new Settings())->maskedLlmApiKey());
    }

    public function test_is_ready_true_when_repo_token_and_post_type_set(): void
    {
        Functions\when('get_option')->justReturn([
            'github_repo' => 'xCloudDev/xCloud',
            'github_token' => 'ghp_x',
            'post_type' => 'xcloud-changelog',
        ]);

        $this->assertTrue((new Settings())->isReady());
    }

    public function test_is_ready_false_when_repo_missing(): void
    {
        Functions\when('get_option')->justReturn([
            'github_token' => 'ghp_x',
            'post_type' => 'xcloud-changelog',
        ]);

        $this->assertFalse((new Settings())->isReady());
    }

    public function test_is_ready_false_when_token_missing(): void
    {
        Functions\when('get_option')->justReturn([
            'github_repo' => 'xCloudDev/xCloud',
            'post_type' => 'xcloud-changelog',
        ]);

        $this->assertFalse((new Settings())->isReady());
    }

    public function test_is_ready_false_when_post_type_missing(): void
    {
        Functions\when('get_option')->justReturn([
            'github_repo' => 'xCloudDev/xCloud',
            'github_token' => 'ghp_x',
        ]);

        $this->assertFalse((new Settings())->isReady());
    }
}
