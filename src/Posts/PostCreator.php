<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Posts;

use XCloud\ChangelogPublisher\Generator\ChangelogData;

final class PostCreator implements PostCreatorInterface
{
    private const TAG_META_KEY = '_xccp_source_tag';

    public function __construct(
        private readonly string $postType,
        private readonly string $status,
    ) {
    }

    public function createOrUpdate(ChangelogData $data, string $tag, string $content): int
    {
        $existingId = $this->findByTag($tag);

        if ($existingId !== null) {
            $updatedId = (int) wp_update_post([
                'ID' => $existingId,
                'post_title' => $data->version,
                'post_content' => $content,
            ]);

            if ($updatedId === 0) {
                throw new \RuntimeException("Failed to update changelog post for tag '{$tag}'.");
            }

            return $updatedId;
        }

        $id = (int) wp_insert_post([
            'post_type' => $this->postType,
            'post_status' => $this->status,
            'post_title' => $data->version,
            'post_content' => $content,
            'post_date' => $data->date . ' 00:00:00',
        ]);

        if ($id === 0) {
            throw new \RuntimeException("Failed to create changelog post for tag '{$tag}'.");
        }

        update_post_meta($id, self::TAG_META_KEY, sanitize_text_field($tag));

        return $id;
    }

    private function findByTag(string $tag): ?int
    {
        $found = get_posts([
            'post_type' => $this->postType,
            'post_status' => 'any',
            'numberposts' => 1,
            'fields' => 'ids',
            'meta_key' => self::TAG_META_KEY,
            'meta_value' => $tag,
        ]);

        if (is_array($found) && $found !== []) {
            return (int) $found[0];
        }

        return null;
    }
}
