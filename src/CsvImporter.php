<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory;

use RuntimeException;

/**
 * Fills the history from a CSV file, for a site migration.
 *
 * One line per past address: type, id, old slug, current slug, and the scope
 * if there is one. A first line starting with "type" is taken as a header.
 */
final class CsvImporter
{
    public function __construct(private readonly SlugHistory $history)
    {
    }

    /**
     * @return array{int, list<int>} how many addresses were kept, and the
     *     numbers of the lines that were not
     */
    public function import(string $file): array
    {
        $handle = is_readable($file) ? fopen($file, 'r') : false;

        if ($handle === false) {
            throw new RuntimeException(sprintf('Cannot read "%s".', $file));
        }

        $imported = 0;
        $skipped = [];
        $line = 0;

        try {
            while (($row = fgetcsv($handle, escape: '')) !== false) {
                ++$line;
                $row = array_map(static fn (?string $cell): string => trim((string) $cell), $row);

                if ($row === [''] || ($line === 1 && strtolower($row[0]) === 'type')) {
                    continue;
                }

                [$type, $id, $old, $current] = array_pad($row, 4, '');

                if ($type !== '' && $id !== '' && $this->history->remember($type, $id, $old, $current, $row[4] ?? '')) {
                    ++$imported;
                } else {
                    $skipped[] = $line;
                }
            }
        } finally {
            fclose($handle);
        }

        return [$imported, $skipped];
    }
}
