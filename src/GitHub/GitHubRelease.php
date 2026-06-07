<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\GitHub;

final class GitHubRelease
{
    public function __construct(
        public readonly string $tag,
        public readonly string $name,
        public readonly string $body,
        public readonly string $publishedAt,
        public readonly string $htmlUrl,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['tag_name'] ?? ''),
            (string) ($data['name'] ?? ($data['tag_name'] ?? '')),
            (string) ($data['body'] ?? ''),
            (string) ($data['published_at'] ?? ''),
            (string) ($data['html_url'] ?? ''),
        );
    }
}
