<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher;

final class Settings
{
    public const OPTION_KEY = 'xcloud_changelog_publisher';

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

    /**
     * @return array<string, string>
     */
    public function postTypeChoices(): array
    {
        $types = get_post_types(['public' => true], 'names');

        return is_array($types) ? $types : [];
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
