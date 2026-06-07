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
        $settingsForm = $this->renderSettingsForm();

        echo <<<HTML
            <div class="wrap">
                <h1>xCloud Changelog Publisher</h1>
                {$notice}
                <h2>Generate</h2>
                <p>Repository: <strong>{$repo}</strong></p>
                <form method="post" action="{$actionUrl}">
                    <input type="hidden" name="action" value="{$action}">
                    {$nonceField}
                    <p><label>Specific tag (optional):
                        <input type="text" name="tag" placeholder="latest release if blank"></label></p>
                    <p><button type="submit" class="button button-primary">Fetch latest release &amp; generate draft</button></p>
                </form>
                <hr>
                <h2>Settings</h2>
                {$settingsForm}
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

    private function renderSettingsForm(): string
    {
        $optionKey = Settings::OPTION_KEY;

        ob_start();
        settings_fields(Settings::OPTIONS_GROUP);
        $hidden = (string) ob_get_clean();

        $repo = esc_attr($this->settings->githubRepo());
        $tokenMask = esc_attr($this->settings->maskedGithubToken());
        $apiKey = $this->settings->llmApiKey();
        $apiKeyMask = $apiKey !== '' ? '••••' . esc_attr(substr($apiKey, -4)) : '';
        $model = esc_attr($this->settings->llmModel());
        $prompt = esc_textarea($this->settings->promptTemplate());

        $providerSelect = $this->select(
            "{$optionKey}[llm_provider]",
            ['claude' => 'Claude (Anthropic)', 'openai' => 'OpenAI'],
            $this->settings->llmProvider(),
        );
        $statusSelect = $this->select(
            "{$optionKey}[post_status]",
            ['draft' => 'Draft', 'pending' => 'Pending review', 'publish' => 'Publish'],
            $this->settings->postStatus(),
        );

        $postTypeOptions = [];
        foreach ($this->settings->postTypeChoices() as $slug) {
            $postTypeOptions[(string) $slug] = (string) $slug;
        }
        $postTypeSelect = $this->select("{$optionKey}[post_type]", $postTypeOptions, $this->settings->postType());

        $submit = get_submit_button('Save settings');

        return <<<HTML
            <form method="post" action="options.php">
                {$hidden}
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label>GitHub repository</label></th>
                        <td><input type="text" class="regular-text" name="{$optionKey}[github_repo]" value="{$repo}" placeholder="owner/repo"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label>GitHub token (PAT)</label></th>
                        <td>
                            <input type="password" class="regular-text" name="{$optionKey}[github_token]" value="" placeholder="{$tokenMask}" autocomplete="new-password">
                            <p class="description">Leave blank to keep the current token.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label>LLM provider</label></th>
                        <td>{$providerSelect}</td>
                    </tr>
                    <tr>
                        <th scope="row"><label>LLM API key</label></th>
                        <td>
                            <input type="password" class="regular-text" name="{$optionKey}[llm_api_key]" value="" placeholder="{$apiKeyMask}" autocomplete="new-password">
                            <p class="description">Leave blank to keep the current key.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label>LLM model</label></th>
                        <td><input type="text" class="regular-text" name="{$optionKey}[llm_model]" value="{$model}" placeholder="claude-sonnet-4-6 / gpt-4o"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label>Changelog post type</label></th>
                        <td>{$postTypeSelect}</td>
                    </tr>
                    <tr>
                        <th scope="row"><label>Default post status</label></th>
                        <td>{$statusSelect}</td>
                    </tr>
                    <tr>
                        <th scope="row"><label>Prompt template</label></th>
                        <td>
                            <textarea name="{$optionKey}[prompt_template]" rows="10" class="large-text code">{$prompt}</textarea>
                            <p class="description">Tokens: {{VERSION}}, {{DATE}}, {{CHANGES}}.</p>
                        </td>
                    </tr>
                </table>
                {$submit}
            </form>
            HTML;
    }

    /**
     * @param array<string, string> $options
     */
    private function select(string $name, array $options, string $current): string
    {
        $name = esc_attr($name);
        $html = "<select name=\"{$name}\">";

        foreach ($options as $value => $label) {
            $value = esc_attr((string) $value);
            $label = esc_html((string) $label);
            $selected = selected($value, $current, false);
            $html .= "<option value=\"{$value}\"{$selected}>{$label}</option>";
        }

        return $html . '</select>';
    }

    private function redirect(string $status, string $detail): void
    {
        $url = add_query_arg([
            'page' => self::MENU_SLUG,
            'xccp_status' => $status,
            'xccp_detail' => mb_substr($detail, 0, 200),
        ], admin_url('admin.php'));

        wp_safe_redirect($url);
        exit;
    }

    private function renderNotice(): string
    {
        $status = isset($_GET['xccp_status']) ? sanitize_text_field(wp_unslash((string) $_GET['xccp_status'])) : '';
        $detail = isset($_GET['xccp_detail']) ? esc_html(wp_unslash((string) $_GET['xccp_detail'])) : '';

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
