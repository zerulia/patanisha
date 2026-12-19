<?php

namespace App\Reconciliation\Import;

final class CsvTable
{
    /**
     * Yields rows keyed by column name. Lines above the header are skipped,
     * because statement exports often start with account details.
     *
     * @param  list<string>  $required
     * @return \Generator<int, array<string, string>> keyed by record number
     */
    public static function read(string $path, array $required): \Generator
    {
        if (! is_file($path) || ($file = fopen($path, 'r')) === false) {
            throw new ImportException("Cannot open {$path}");
        }

        try {
            $header = null;
            $record = 0;
            while (($cells = fgetcsv($file, escape: '')) !== false) {
                $record++;
                $cells = array_map(fn ($c) => trim((string) $c, " \t\n\r\0\x0B\u{FEFF}"), $cells);
                if ($header === null) {
                    if (array_diff($required, $cells) === []) {
                        $header = $cells;
                    }

                    continue;
                }
                if (implode('', $cells) === '') {
                    continue;
                }
                if (count($cells) !== count($header)) {
                    throw new ImportException("Record {$record}: expected ".count($header).' columns, found '.count($cells));
                }
                yield $record => array_combine($header, $cells);
            }
            if ($header === null) {
                throw new ImportException('Header not found. Needed columns: '.implode(', ', $required));
            }
        } finally {
            fclose($file);
        }
    }

    public static function date(string $value, string $format, int $record): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
        if ($date === false || $date->format($format) !== $value) {
            throw new ImportException("Record {$record}: \"{$value}\" is not a date in the format {$format}");
        }

        return $date;
    }
}
