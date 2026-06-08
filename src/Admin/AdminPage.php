<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Admin;

use XCloud\ChangelogPublisher\Plugin;
use XCloud\ChangelogPublisher\Posts\PostLookup;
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

        $tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash((string) $_GET['tab'])) : 'repositories';
        if ($tab !== 'settings') {
            $tab = 'repositories';
        }

        $notice = $this->renderNotice();
        $reposActive = $tab === 'repositories' ? ' nav-tab-active' : '';
        $settingsActive = $tab === 'settings' ? ' nav-tab-active' : '';
        $reposUrl = esc_url($this->tabUrl('repositories'));
        $settingsUrl = esc_url($this->tabUrl('settings'));
        $body = $tab === 'settings' ? $this->renderSettingsForm() : $this->renderRepositoriesTab();

        echo <<<HTML
            <div class="wrap">
                <h1>xCloud Changelog Publisher</h1>
                <p>Generate changelog posts from your GitHub releases.</p>
                {$notice}
                <nav class="nav-tab-wrapper">
                    <a href="{$reposUrl}" class="nav-tab{$reposActive}">Repositories</a>
                    <a href="{$settingsUrl}" class="nav-tab{$settingsActive}">Settings</a>
                </nav>
                {$body}
            </div>
            HTML;
    }

    private function tabUrl(string $tab): string
    {
        return add_query_arg(['page' => self::MENU_SLUG, 'tab' => $tab], admin_url('admin.php'));
    }

    private function renderRepositoriesTab(): string
    {
        $repo = $this->settings->githubRepo();
        $repoCell = $repo !== ''
            ? '<a href="' . esc_url("https://github.com/{$repo}") . '" target="_blank" rel="noopener">'
                . esc_html($repo) . ' &#8599;</a>'
            : '<em>Not configured</em>';

        $lastCell = '&mdash;';
        $postType = $this->settings->postType();
        if ($postType !== '') {
            $last = (new PostLookup())->latest($postType);
            if ($last !== null) {
                $title = $last->title !== '' ? $last->title : '(untitled)';
                $editUrl = $last->editUrl !== '' ? esc_url($last->editUrl) : '#';
                $lastCell = '<a href="' . $editUrl . '">' . esc_html($title) . '</a> &middot; '
                    . esc_html($last->date) . ' (' . esc_html(ucfirst($last->status)) . ')';
            }
        }

        $ready = $this->settings->isReady();
        $statusCell = $ready
            ? '<span style="color:#1a7f37;font-weight:600;">&#9679; Ready</span>'
            : '<span style="color:#bf8700;font-weight:600;">&#9679; Needs setup</span>';

        $actionCell = $this->renderGenerateForm(! $ready);

        return <<<HTML
            <table class="wp-list-table widefat fixed striped" style="margin-top:1rem;">
                <thead>
                    <tr>
                        <th>Repository</th>
                        <th>Last Post</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{$repoCell}</td>
                        <td>{$lastCell}</td>
                        <td>{$statusCell}</td>
                        <td>{$actionCell}</td>
                    </tr>
                </tbody>
            </table>
            HTML;
    }

    private function renderGenerateForm(bool $disabled): string
    {
        $action = self::ACTION;
        $actionUrl = esc_url(admin_url('admin-post.php'));
        $nonceField = wp_nonce_field(self::ACTION, self::NONCE, true, false);
        $disabledAttr = $disabled ? ' disabled' : '';
        $hint = $disabled
            ? '<p class="description">Complete the <a href="' . esc_url($this->tabUrl('settings'))
                . '">Settings</a> first.</p>'
            : '';

        return <<<HTML
            <form method="post" action="{$actionUrl}" style="margin:0;">
                <input type="hidden" name="action" value="{$action}">
                {$nonceField}
                <p style="margin:.2rem 0;"><input type="text" name="tag" placeholder="tag (optional)" class="regular-text"></p>
                <p style="margin:.2rem 0;"><button type="submit" class="button button-primary"{$disabledAttr}>Generate post</button></p>
                {$hint}
            </form>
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
        $apiKeyMask = esc_attr($this->settings->maskedLlmApiKey());
        $model = esc_attr($this->settings->llmModel());
        $prompt = esc_textarea($this->settings->promptTemplate());

        $providerSelect = $this->select(
            "{$optionKey}[llm_provider]",
            ['claude' => 'Claude (Anthropic)', 'openai' => 'OpenAI', 'none' => 'No AI (group by type)'],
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
