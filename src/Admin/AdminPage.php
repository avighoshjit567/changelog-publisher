<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Admin;

use XCloud\ChangelogPublisher\Plugin;
use XCloud\ChangelogPublisher\Settings;

final class AdminPage
{
    public const MENU_SLUG = 'xcloud-changelog-publisher';
    public const ACTION = 'xccp_generate';
    public const NONCE = 'xccp_generate_nonce';

    public function __construct(private readonly Settings $settings)
    {
    }

    public function registerMenu(): void
    {
        add_menu_page(
            'Changelog Publisher',
            'Changelog Publisher',
            'manage_options',
            self::MENU_SLUG,
            [$this, 'render'],
            'dashicons-megaphone',
        );
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $action = self::ACTION;
        $repo = esc_html($this->settings->githubRepo());
        $actionUrl = esc_url(admin_url('admin-post.php'));
        $nonceField = wp_nonce_field(self::ACTION, self::NONCE, true, false);
        $notice = $this->renderNotice();

        echo <<<HTML
            <div class="wrap">
                <h1>xCloud Changelog Publisher</h1>
                {$notice}
                <p>Repository: <strong>{$repo}</strong></p>
                <form method="post" action="{$actionUrl}">
                    <input type="hidden" name="action" value="{$action}">
                    {$nonceField}
                    <p><label>Specific tag (optional):
                        <input type="text" name="tag" placeholder="latest release if blank"></label></p>
                    <p><button type="submit" class="button button-primary">Fetch latest release &amp; generate draft</button></p>
                </form>
            </div>
            HTML;
    }

    public function handleRequest(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die('Insufficient permissions.');
        }

        check_admin_referer(self::ACTION, self::NONCE);

        $tag = isset($_POST['tag']) ? sanitize_text_field(wp_unslash((string) $_POST['tag'])) : '';

        try {
            $postId = Plugin::buildAction($this->settings)->execute($tag !== '' ? $tag : null);
            $this->redirect('success', (string) $postId);
        } catch (\Throwable $e) {
            $this->redirect('error', $e->getMessage());
        }
    }

    private function redirect(string $status, string $detail): void
    {
        $url = add_query_arg([
            'page' => self::MENU_SLUG,
            'xccp_status' => $status,
            'xccp_detail' => rawurlencode($detail),
        ], admin_url('admin.php'));

        wp_safe_redirect($url);
        exit;
    }

    private function renderNotice(): string
    {
        $status = isset($_GET['xccp_status']) ? sanitize_text_field(wp_unslash((string) $_GET['xccp_status'])) : '';
        $detail = isset($_GET['xccp_detail']) ? esc_html(rawurldecode(wp_unslash((string) $_GET['xccp_detail']))) : '';

        if ($status === 'success') {
            $link = esc_url(get_edit_post_link((int) $detail) ?: '#');

            return "<div class=\"notice notice-success\"><p>Draft created. <a href=\"{$link}\">Edit it</a>.</p></div>";
        }

        if ($status === 'error') {
            return "<div class=\"notice notice-error\"><p>Generation failed: {$detail}</p></div>";
        }

        return '';
    }
}
