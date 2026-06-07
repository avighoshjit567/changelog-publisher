<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Notes;

final class NotesFilter
{
    /**
     * @param list<string> $dropPrefixes  Conventional prefixes to exclude entirely.
     * @param list<string> $dropTitles    Regexes (without delimiters) matching whole titles to drop.
     */
    public function __construct(
        private readonly array $dropPrefixes = ['CHORE', 'REFACTOR'],
        private readonly array $dropTitles = ['^v\d+\.\d+\.\d+$', '^Dev$'],
        private readonly string $botAuthorRegex = '\[bot\]$',
    ) {
    }

    /**
     * @return list<ChangeLine>
     */
    public function filter(string $releaseBody): array
    {
        $lines = [];

        foreach ($this->whatsChangedLines($releaseBody) as $raw) {
            $line = $this->parseLine($raw);

            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function whatsChangedLines(string $body): array
    {
        $collecting = false;
        $out = [];

        foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
            if (str_starts_with($line, '## What\'s Changed')) {
                $collecting = true;
                continue;
            }

            if (str_starts_with($line, '## ')) {
                $collecting = false; // Any later "## ..." heading ends the section.
                continue;
            }

            if ($collecting && str_starts_with(trim($line), '* ')) {
                $out[] = trim($line);
            }
        }

        return $out;
    }

    private function parseLine(string $raw): ?ChangeLine
    {
        // Format: "* TITLE by @author in URL"
        if (preg_match('/^\*\s+(.*)\s+by\s+@([^\s]+)\s+in\s+\S+$/u', $raw, $m) !== 1) {
            return null;
        }

        $title = trim($m[1]);
        $author = $m[2];

        if (preg_match('/' . $this->botAuthorRegex . '/u', $author) === 1) {
            return null;
        }

        $prefix = '';
        if (preg_match('/^([A-Z]+):\s*(.*)$/u', $title, $pm) === 1) {
            $prefix = $pm[1];
            $title = trim($pm[2]);
        }

        if ($prefix !== '' && in_array($prefix, $this->dropPrefixes, true)) {
            return null;
        }

        foreach ($this->dropTitles as $pattern) {
            if (preg_match('/' . $pattern . '/u', $title) === 1) {
                return null;
            }
        }

        return new ChangeLine($prefix, $title);
    }
}
