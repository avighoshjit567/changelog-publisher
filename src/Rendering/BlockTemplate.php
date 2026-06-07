<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Rendering;

final class BlockTemplate
{
    /**
     * @param string $wrapper  Placeholders: {{SUMMARY}}, {{SECTIONS}}
     * @param string $section  Placeholders: {{HEADING}}, {{ITEMS}}
     * @param string $item     Placeholder:  {{ITEM}}
     */
    public function __construct(
        public readonly string $wrapper,
        public readonly string $section,
        public readonly string $item,
    ) {
    }

    public static function default(): self
    {
        return new self(
            wrapper: "<!-- wp:paragraph -->\n<p>{{SUMMARY}}</p>\n<!-- /wp:paragraph -->\n{{SECTIONS}}",
            section: "<!-- wp:heading {\"level\":3} -->\n<h3>{{HEADING}}</h3>\n<!-- /wp:heading -->\n"
                . "<!-- wp:list -->\n<ul>{{ITEMS}}</ul>\n<!-- /wp:list -->\n",
            item: "<!-- wp:list-item -->\n<li>{{ITEM}}</li>\n<!-- /wp:list-item -->\n",
        );
    }
}
