<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Rendering;

use XCloud\ChangelogPublisher\Generator\ChangelogData;
use XCloud\ChangelogPublisher\Generator\Section;

final class BlockRenderer
{
    public function __construct(private readonly BlockTemplate $template)
    {
    }

    public function render(ChangelogData $data): string
    {
        $sections = '';
        foreach ($data->sections as $section) {
            $sections .= $this->renderSection($section);
        }

        return strtr($this->template->wrapper, [
            '{{SUMMARY}}' => $this->escape($data->summary),
            '{{SECTIONS}}' => $sections,
        ]);
    }

    private function renderSection(Section $section): string
    {
        $items = '';
        foreach ($section->items as $item) {
            $items .= strtr($this->template->item, ['{{ITEM}}' => $this->escape($item)]);
        }

        return strtr($this->template->section, [
            '{{HEADING}}' => $this->escape($section->heading),
            '{{ITEMS}}' => $items,
        ]);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
