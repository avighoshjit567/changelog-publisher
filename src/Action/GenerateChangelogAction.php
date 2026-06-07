<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Action;

use XCloud\ChangelogPublisher\Generator\ChangelogGeneratorInterface;
use XCloud\ChangelogPublisher\GitHub\GitHubClientInterface;
use XCloud\ChangelogPublisher\Posts\PostCreatorInterface;
use XCloud\ChangelogPublisher\Rendering\BlockRenderer;

final class GenerateChangelogAction
{
    public function __construct(
        private readonly GitHubClientInterface $github,
        private readonly ChangelogGeneratorInterface $generator,
        private readonly BlockRenderer $renderer,
        private readonly PostCreatorInterface $posts,
        private readonly string $promptTemplate,
    ) {
    }

    public function execute(?string $tag = null): int
    {
        $release = $tag !== null && $tag !== ''
            ? $this->github->releaseByTag($tag)
            : $this->github->latestRelease();

        $data = $this->generator->generate($release, $this->promptTemplate);
        $content = $this->renderer->render($data);

        return $this->posts->createOrUpdate($data, $release->tag, $content);
    }
}
