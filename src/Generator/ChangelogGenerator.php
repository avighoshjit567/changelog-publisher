<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Generator;

use XCloud\ChangelogPublisher\GitHub\GitHubRelease;
use XCloud\ChangelogPublisher\LLM\GenerationRequest;
use XCloud\ChangelogPublisher\LLM\LLMProvider;
use XCloud\ChangelogPublisher\Notes\NotesFilter;

final class ChangelogGenerator implements ChangelogGeneratorInterface
{
    public function __construct(
        private readonly NotesFilter $filter,
        private readonly LLMProvider $provider,
    ) {
    }

    public function generate(GitHubRelease $release, string $promptTemplate): ChangelogData
    {
        $changes = $this->filter->filter($release->body);

        if ($changes === []) {
            throw new \RuntimeException('No user-facing changes found in this release.');
        }

        $request = new GenerationRequest(
            $release->tag,
            substr($release->publishedAt, 0, 10),
            $changes,
            $promptTemplate,
        );

        return $this->provider->generate($request);
    }
}
