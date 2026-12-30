<?php

namespace App\Support;

use DateTimeInterface;
use RuntimeException;
use ZipArchive;

/**
 * Menulis satu lembar .xlsx sederhana tanpa pustaka tambahan.
 * Dipilih daripada CSV karena Excel berbahasa Indonesia sering salah memisah kolom CSV
 * dan menghilangkan angka nol di depan nomor telepon.
 */
final class ExcelFile
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<list<string|int|DateTimeInterface|null>>  $rows
     * @param  list<int>  $widths  lebar kolom dalam huruf
     * @return string isi berkas
     */
    public static function make(string $sheet, array $headers, iterable $rows, array $widths = []): string
    {
        $xml = '';
        $number = 1;
        $write = function (array $cells, int $headerStyle = 0) use (&$xml, &$number) {
            $xml .= "<row r=\"{$number}\">";
            foreach (array_values($cells) as $i => $cell) {
                $xml .= self::cell(self::column($i).$number, $cell, $headerStyle);
            }
            $xml .= '</row>';
            $number++;
        };
        $write($headers, 1);
        foreach ($rows as $row) {
            $write($row);
        }
        $columns = implode('', array_map(fn ($w, $i) => '<col min="'.($i + 1).'" max="'.($i + 1)."\" width=\"{$w}\" customWidth=\"1\"/>", $widths, array_keys($widths)));
        $range = 'A1:'.self::column(count($headers) - 1).max(1, $number - 1);
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $package = 'http://schemas.openxmlformats.org/package/2006';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';

        $files = [
            '[Content_Types].xml' => "{$head}<Types xmlns=\"{$package}/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"{$type}.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"{$type}.worksheet+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"{$type}.styles+xml\"/></Types>",
            '_rels/.rels' => "{$head}<Relationships xmlns=\"{$package}/relationships\"><Relationship Id=\"rId1\" Type=\"{$office}/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
            'xl/workbook.xml' => "{$head}<workbook xmlns=\"{$main}\" xmlns:r=\"{$office}\"><sheets><sheet name=\"".self::escape(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $sheet), 0, 31)).'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => "{$head}<Relationships xmlns=\"{$package}/relationships\"><Relationship Id=\"rId1\" Type=\"{$office}/worksheet\" Target=\"worksheets/sheet1.xml\"/><Relationship Id=\"rId2\" Type=\"{$office}/styles\" Target=\"styles.xml\"/></Relationships>",
            // Gaya 0 biasa, 1 judul kolom, 2 angka ribuan, 3 tanggal, 4 tanggal dan jam.
            'xl/styles.xml' => "{$head}<styleSheet xmlns=\"{$main}\"><numFmts count=\"2\"><numFmt numFmtId=\"164\" formatCode=\"dd/mm/yyyy\"/><numFmt numFmtId=\"165\" formatCode=\"dd/mm/yyyy hh:mm\"/></numFmts><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><name val=\"Calibri\"/></font></fonts><fills count=\"2\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs><cellXfs count=\"5\"><xf/><xf fontId=\"1\" applyFont=\"1\"/><xf numFmtId=\"3\" applyNumberFormat=\"1\"/><xf numFmtId=\"164\" applyNumberFormat=\"1\"/><xf numFmtId=\"165\" applyNumberFormat=\"1\"/></cellXfs><cellStyles count=\"1\"><cellStyle name=\"Normal\" xfId=\"0\" builtinId=\"0\"/></cellStyles></styleSheet>",
            'xl/worksheets/sheet1.xml' => "{$head}<worksheet xmlns=\"{$main}\"><sheetViews><sheetView workbookViewId=\"0\"><pane ySplit=\"1\" topLeftCell=\"A2\" activePane=\"bottomLeft\" state=\"frozen\"/></sheetView></sheetViews>".($columns ? "<cols>{$columns}</cols>" : '')."<sheetData>{$xml}</sheetData><autoFilter ref=\"{$range}\"/></worksheet>",
        ];

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas Excel tidak bisa dibuat.');
        }
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private static function cell(string $ref, mixed $value, int $style): string
    {
        return match (true) {
            $value === null || $value === '' => '',
            is_int($value) => "<c r=\"{$ref}\" s=\"2\"><v>{$value}</v></c>",
            $value instanceof DateTimeInterface => "<c r=\"{$ref}\" s=\"".($value->format('His') === '000000' ? 3 : 4).'"><v>'.self::serial($value).'</v></c>',
            default => "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t xml:space=\"preserve\">".self::escape((string) $value).'</t></is></c>',
        };
    }

    /** Excel menghitung hari sejak 30 Desember 1899. */
    private static function serial(DateTimeInterface $date): string
    {
        $days = (int) (new \DateTimeImmutable('1899-12-30'))->diff(new \DateTimeImmutable($date->format('Y-m-d')))->format('%a');
        $seconds = (int) $date->format('G') * 3600 + (int) $date->format('i') * 60 + (int) $date->format('s');

        return rtrim(rtrim(number_format($days + $seconds / 86400, 8, '.', ''), '0'), '.');
    }

    private static function column(int $index): string
    {
        $name = '';
        for ($i = $index + 1; $i > 0; $i = intdiv($i - 1, 26)) {
            $name = chr(65 + ($i - 1) % 26).$name;
        }

        return $name;
    }

    private static function escape(string $text): string
    {
        // Karakter kendali tidak sah di XML dan membuat Excel menolak seluruh berkas.
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
