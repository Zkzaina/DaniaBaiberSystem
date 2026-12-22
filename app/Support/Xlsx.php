<?php

namespace App\Support;

use App\Support\Lists\Column;
use OpenSpout\Common\Entity\Cell;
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
                fn (Column $c) => Cell::fromValue($c->export($row), $c->type === 'money' ? $money : null),
                $columns,
            )));
        }

        $writer->close();
    }

    /** Excel allows 31 characters and no : \ / ? * [ ] in a sheet name. */
    private static function sheetName(string $name): string
    {
        return mb_substr(str_replace([':', '\\', '/', '?', '*', '[', ']'], ' ', $name), 0, 31) ?: 'Sheet1';
    }
}
