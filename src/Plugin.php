<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher;

use XCloud\ChangelogPublisher\Action\GenerateChangelogAction;
use XCloud\ChangelogPublisher\Admin\AdminPage;
use XCloud\ChangelogPublisher\Generator\ChangelogGenerator;
use XCloud\ChangelogPublisher\GitHub\GitHubClient;
use XCloud\ChangelogPublisher\Http\WpHttpClient;
use XCloud\ChangelogPublisher\LLM\ProviderFactory;
use XCloud\ChangelogPublisher\Notes\NotesFilter;
use XCloud\ChangelogPublisher\Posts\PostCreator;
use XCloud\ChangelogPublisher\Rendering\BlockRenderer;
use XCloud\ChangelogPublisher\Rendering\BlockTemplate;

final class Plugin
{
    public const VERSION = '0.1.0';

    public function boot(): void
    {
        $settings = new Settings();
        $page = new AdminPage($settings);

        add_action('admin_menu', [$page, 'registerMenu']);
        add_action('admin_init', [$settings, 'registerSettings']);
        add_action('admin_post_' . AdminPage::ACTION, [$page, 'handleRequest']);
    }

    public static function resolveProviderName(Settings $settings): string
    {
        $name = $settings->llmProvider();

        // Auto-fallback: an API provider selected without a key uses No-AI mode
        // instead of failing at generation time.
        if ($name !== 'none' && $settings->llmApiKey() === '') {
            return 'none';
        }

        return $name;
    }

    public static function buildAction(Settings $settings): GenerateChangelogAction
    {
        $http = new WpHttpClient();

        $provider = (new ProviderFactory($http))->make(
            self::resolveProviderName($settings),
            $settings->llmApiKey(),
            $settings->llmModel(),
        );

        return new GenerateChangelogAction(
            new GitHubClient($http, $settings->githubRepo(), $settings->githubToken()),
            new ChangelogGenerator(new NotesFilter(), $provider),
            new BlockRenderer(BlockTemplate::default()),
            new PostCreator($settings->postType(), $settings->postStatus()),
            $settings->promptTemplate(),
        );
    }
}
