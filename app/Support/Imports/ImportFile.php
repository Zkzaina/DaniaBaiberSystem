<?php

namespace App\Support\Imports;

use App\Support\Xlsx;
use DateTimeInterface;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

/** Reads an uploaded xlsx and writes the template and the error file (OpenSpout, which supports PHP 8.5). */
final class ImportFile
{
    public const REASON = 'سبب الخطأ';

    /**
     * The first sheet's rows as trimmed text, keyed by their row number in the sheet (1 = the header).
     * Keeps at most $limit rows; the sheet is still read to its end, because a reader left halfway keeps the file
     * locked on Windows (the file is 10 MB at most).
     *
     * @return array<int, list<string>>
     */
    public static function read(string $path, int $limit): array
    {
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $n = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    if (++$n <= $limit) {
                        $rows[$n] = array_map(self::text(...), $row->toArray());
                    }
                }
                break;   // the first sheet only
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /** A cell as the text the user typed: whole numbers without «.0», dates as dd/mm/yyyy. */
    private static function text(mixed $value): string
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('d/m/Y'),
            is_float($value) && floor($value) === $value && abs($value) < 1e15 => (string) (int) $value,
            is_bool($value) => $value ? '1' : '0',
            default => trim((string) $value),
        };
    }

    /**
     * SET-08 #1: the kind's columns on sheet 1, the instructions on sheet 2. «تصدير» gives the records too: the same
     * file, already filled in.
     */
    public static function template(ImportKind $kind, string $path, iterable $rows = []): void
    {
        $bold = (new Style)->setFontBold();
        $writer = self::open($path, 'البيانات');
        $writer->addRow(Row::fromValues($kind->columns(), $bold));
        foreach ($rows as $values) {
            $writer->addRow(new Row(array_map(fn ($v) => Xlsx::cell($v), $values)));
        }

        $writer->addNewSheetAndMakeItCurrent();
        $writer->getCurrentSheet()->setName('التعليمات');
        $writer->getCurrentSheet()->setSheetView((new SheetView)->setRightToLeft(true));
        $writer->addRow(Row::fromValues(['العمود', 'التعليمات'], $bold));
        foreach ([...$kind->help(), ['الحد الأقصى', Imports::MAX_ROWS.' صف و10 ميغابايت']] as $line) {
            $writer->addRow(Row::fromValues($line));
        }
        $writer->close();
    }

    /** SET-08 #3: the wrong rows as uploaded, with «سبب الخطأ» (column: message, joined with « | »). */
    public static function errors(ImportKind $kind, array $errors, string $path): void
    {
        $columns = $kind->columns();
        $writer = self::open($path, 'الأخطاء');
        $writer->addRow(Row::fromValues([...$columns, self::REASON], (new Style)->setFontBold()));
        foreach ($errors as $e) {
            $values = array_pad(array_slice($e['values'], 0, count($columns)), count($columns), '');
            $reason = implode(' | ', array_map(fn ($x) => ($columns[$x[0]] ?? '—').': '.$x[1], $e['errors']));
            $writer->addRow(new Row(array_map(fn ($v) => Xlsx::cell($v), [...$values, $reason])));
        }
        $writer->close();
    }

    private static function open(string $path, string $sheet): Writer
    {
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName($sheet);
        $writer->getCurrentSheet()->setSheetView((new SheetView)->setRightToLeft(true));

        return $writer;
    }
}
