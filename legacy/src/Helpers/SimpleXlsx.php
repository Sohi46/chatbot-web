<?php

namespace TeleportLegacy\Helpers;

/**
 * SimpleXlsx — generator file .xlsx ringan tanpa dependency eksternal.
 */
final class SimpleXlsx
{
    /**
     * @param list<string> $headers
     * @param list<list<string|int|float|null>> $rows
     */
    public static function download(string $filename, array $headers, array $rows): void
    {
        if (!class_exists(\ZipArchive::class)) {
            self::downloadCsvFallback($filename, $headers, $rows);
            return;
        }

        $sheet = self::buildSheetXml($headers, $rows);
        $files = [
            '[Content_Types].xml'         => self::contentTypes(),
            '_rels/.rels'                 => self::rootRels(),
            'xl/workbook.xml'             => self::workbook(),
            'xl/_rels/workbook.xml.rels'  => self::workbookRels(),
            'xl/worksheets/sheet1.xml'    => $sheet,
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmp === false) {
            self::downloadCsvFallback($filename, $headers, $rows);
            return;
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmp, \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            self::downloadCsvFallback($filename, $headers, $rows);
            return;
        }

        foreach ($files as $path => $content) {
            $zip->addFromString($path, $content);
        }
        $zip->close();

        if (!str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($tmp));
        header('Cache-Control: max-age=0');

        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    /**
     * @param list<string> $headers
     * @param list<list<string|int|float|null>> $rows
     */
    private static function downloadCsvFallback(string $filename, array $headers, array $rows): void
    {
        $filename = preg_replace('/\.xlsx$/i', '.csv', $filename) ?: ($filename . '.csv');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        if ($out === false) {
            exit;
        }

        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, array_map(static fn ($v) => (string) ($v ?? ''), $row));
        }
        fclose($out);
        exit;
    }

    /**
     * @param list<string> $headers
     * @param list<list<string|int|float|null>> $rows
     */
    private static function buildSheetXml(array $headers, array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>';

        $xml .= self::rowXml(1, $headers);

        $rowNum = 2;
        foreach ($rows as $row) {
            $xml .= self::rowXml($rowNum, array_map(static fn ($v) => (string) ($v ?? ''), $row));
            $rowNum++;
        }

        return $xml . '</sheetData></worksheet>';
    }

    /** @param list<string> $cells */
    private static function rowXml(int $rowNum, array $cells): string
    {
        $xml = '<row r="' . $rowNum . '">';
        foreach ($cells as $index => $value) {
            $ref = self::colLetter($index) . $rowNum;
            $xml .= '<c r="' . $ref . '" t="inlineStr"><is><t>'
                . self::escapeXml($value) . '</t></is></c>';
        }
        return $xml . '</row>';
    }

    private static function colLetter(int $index): string
    {
        $letters = '';
        $n = $index + 1;
        while ($n > 0) {
            $n--;
            $letters = chr(65 + ($n % 26)) . $letters;
            $n = intdiv($n, 26);
        }
        return $letters;
    }

    private static function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="DATA ORDER SALES TDP" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';
    }
}
