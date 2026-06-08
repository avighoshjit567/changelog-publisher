<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher;

final class Settings
{
    public const OPTION_KEY = 'xcloud_changelog_publisher';
    public const OPTIONS_GROUP = self::OPTION_KEY . '_group';

    private const DEFAULT_PROMPT = <<<'PROMPT'
        You are writing a customer-facing changelog for xCloud release {{VERSION}} ({{DATE}}).
        Rewrite the raw changes below into clear, benefit-focused language for non-technical users.
        Drop anything purely internal. Group items under headings like "New Features",
        "Improvements", and "Bug Fixes". Return ONLY JSON of the shape:
        {"version":"...","date":"...","summary":"...","sections":[{"heading":"...","items":["..."]}]}

        Raw changes:
        {{CHANGES}}
        PROMPT;

    /** @var array<string, mixed>|null */
    private ?array $options = null;

    public function __construct()
    {
    }

    public function githubRepo(): string
    {
        return $this->string('github_repo');
    }

    public function githubToken(): string
    {
        return $this->string('github_token');
    }

    public function llmProvider(): string
    {
        return $this->string('llm_provider', 'claude');
    }

    public function llmApiKey(): string
    {
        return $this->string('llm_api_key');
    }

    public function llmModel(): string
    {
        return $this->string('llm_model');
    }

    public function postType(): string
    {
        return $this->string('post_type');
    }

    public function postStatus(): string
    {
        return $this->string('post_status', 'draft');
    }

    public function isReady(): bool
    {
        return $this->githubRepo() !== ''
            && $this->githubToken() !== ''
            && $this->postType() !== '';
    }

    public function promptTemplate(): string
    {
        $value = $this->string('prompt_template');

        return $value !== '' ? $value : self::DEFAULT_PROMPT;
    }

    public function maskedGithubToken(): string
    {
        $token = $this->githubToken();

        return $token === '' ? '' : '••••' . substr($token, -4);
    }

    public function maskedLlmApiKey(): string
    {
        $key = $this->llmApiKey();

        return $key === '' ? '' : '••••' . substr($key, -4);
    }

    /**
     * @return array<string, string>
     */
    public function postTypeChoices(): array
    {
        $types = get_post_types(['public' => true], 'names');

        return is_array($types) ? $types : [];
    }

    public function registerSettings(): void
    {
        register_setting(self::OPTIONS_GROUP, self::OPTION_KEY, [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanitize'],
            'default' => [],
        ]);
    }

    /**
     * @param mixed $input
     * @return array<string, string>
     */
    public function sanitize($input): array
    {
        $input = is_array($input) ? $input : [];
        $clean = [];

        foreach (['github_repo', 'llm_provider', 'llm_model', 'post_type', 'post_status'] as $key) {
            $clean[$key] = isset($input[$key]) ? sanitize_text_field((string) $input[$key]) : '';
        }

        // Secrets: keep the stored value when the field is submitted blank
        // (the form never re-displays secrets, so a blank means "unchanged").
        $clean['github_token'] = $this->keepSecret($input, 'github_token', $this->githubToken());
        $clean['llm_api_key'] = $this->keepSecret($input, 'llm_api_key', $this->llmApiKey());

        $clean['prompt_template'] = isset($input['prompt_template'])
            ? sanitize_textarea_field((string) $input['prompt_template'])
            : '';

        return $clean;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function keepSecret(array $input, string $key, string $existing): string
    {
        $submitted = isset($input[$key]) ? sanitize_text_field((string) $input[$key]) : '';

        return $submitted !== '' ? $submitted : $existing;
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        if ($this->options === null) {
            $stored = get_option(self::OPTION_KEY);
            $this->options = is_array($stored) ? $stored : [];
        }

        return $this->options;
    }

    private function string(string $key, string $default = ''): string
    {
        $value = $this->options()[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }
}
