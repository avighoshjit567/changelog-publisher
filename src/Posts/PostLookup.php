<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Posts;

final class PostLookup
{
    private const TAG_META_KEY = '_xccp_source_tag';

    public function latest(string $postType): ?LastPost
    {
        $ids = get_posts([
            'post_type' => $postType,
            'post_status' => 'any',
            'numberposts' => 1,
            'orderby' => 'date',
            'order' => 'DESC',
            'fields' => 'ids',
            'meta_query' => [
                ['key' => self::TAG_META_KEY, 'compare' => 'EXISTS'],
            ],
        ]);

        if (! is_array($ids) || $ids === []) {
            return null;
        }

        $id = (int) $ids[0];

        return new LastPost(
            (string) get_the_title($id),
            (string) (get_edit_post_link($id) ?: ''),
            (string) get_the_date('', $id),
            (string) get_post_status($id),
        );
    }
}
