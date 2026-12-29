<?php

namespace App\Support;

use App\Support\Lists\Column;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes the Excel file of a list (FSD CMP-11): one sheet, right to left, a bold title row,
 * amounts as numbers with three decimals.
 */
final class Xlsx
{
    /**
     * @param  list<Column>  $columns
     * @param  iterable<mixed>  $rows
     */
    public static function write(string $path, string $sheetName, array $columns, iterable $rows): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName(self::sheetName($sheetName));
        $sheet->setSheetView((new SheetView)->setRightToLeft(true));
        foreach ($columns as $i => $column) {
            $sheet->setColumnWidth($column->type === 'money' ? 16 : 22, $i + 1);
        }

        $writer->addRow(Row::fromValues(array_map(fn (Column $c) => $c->label, $columns), (new Style)->setFontBold()));

        $money = (new Style)->setFormat('#,##0.000');
        foreach ($rows as $row) {
            $writer->addRow(new Row(array_map(
                fn (Column $c) => self::cell($c->export($row), $c->type === 'money' ? $money : null),
                $columns,
            )));
        }

        $writer->close();
    }

    /**
     * A workbook with one sheet per part (RPT-04, US-079): a bold header row, then the rows. The cells listed in
     * `money` hold fils (whole numbers) and are written as dinars with three decimals.
     *
     * @param  list<array{name: string, header: list<string>, rows: list<list<string|int|float|null>>, money: list<int>}>  $sheets
     */
    public static function writeSheets(string $path, array $sheets): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        $bold = (new Style)->setFontBold();
        $money = (new Style)->setFormat('#,##0.000');
        foreach ($sheets as $i => $sheet) {
            $current = $i === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $current->setName(self::sheetName($sheet['name']));
            $current->setSheetView((new SheetView)->setRightToLeft(true));
            foreach ($sheet['header'] as $col => $_) {
                $current->setColumnWidth(in_array($col, $sheet['money'], true) ? 16 : 22, $col + 1);
            }

            $writer->addRow(Row::fromValues($sheet['header'], $bold));
            foreach ($sheet['rows'] as $row) {
                $writer->addRow(new Row(array_map(
                    fn ($value, $col) => in_array($col, $sheet['money'], true) && is_int($value)
                        ? Cell::fromValue(round($value / 1000, 3), $money)
                        : self::cell($value),
                    $row,
                    array_keys($row),
                )));
            }
        }

        $writer->close();
    }

    /** A text that starts with «=» (a name, a note) is written as text: never as a formula Excel would run. */
    public static function cell(mixed $value, ?Style $style = null): Cell
    {
        return is_string($value) && $value !== '' ? new StringCell($value, $style) : Cell::fromValue($value, $style);
    }

    /** Excel allows 31 characters and no : \ / ? * [ ] in a sheet name. */
    private static function sheetName(string $name): string
    {
        return mb_substr(str_replace([':', '\\', '/', '?', '*', '[', ']'], ' ', $name), 0, 31) ?: 'Sheet1';
    }
}
