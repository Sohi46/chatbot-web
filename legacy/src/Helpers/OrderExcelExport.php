<?php

namespace TeleportLegacy\Helpers;

use TeleportLegacy\Services\LayananOrderPemasangan;

/**
 * Export Excel order pemasangan — kolom rapi + embed foto KTP.
 */
final class OrderExcelExport
{
    private const HEADERS = [
        'No.',
        'Tanggal Masuk',
        'Nama Customer',
        'ALAMAT PEMASANGAN',
        'NO TELEPHONE',
        'EMAIL',
        'MAPS',
        'KAPASITAS',
        'HARGA',
        'PPN 11%',
        'FOTO KTP',
        'SALES/MARKETING',
        'Status Order',
        'ID Order',
        'Report Order',
    ];

    /** @var list<int> lebar kolom (character units × ~7px) */
    private const COL_WIDTHS = [5, 14, 22, 38, 16, 24, 32, 20, 14, 14, 24, 18, 14, 20, 55];

    private const KTP_COL = 10;
    private const ROW_HEIGHT_NORMAL = 18;
    private const ROW_HEIGHT_WITH_IMG = 78;
    private const IMG_WIDTH_EMU  = 1200000;
    private const IMG_HEIGHT_EMU = 900000;

    public static function download(string $filename, LayananOrderPemasangan $service): void
    {
        if (!class_exists(\ZipArchive::class)) {
            SimpleXlsx::download($filename, self::HEADERS, $service->rowsForExcel());
            return;
        }

        self::outputXlsx($filename, self::buildFromService($service));
    }

    public static function buildFromService(LayananOrderPemasangan $service): string
    {
        $orders = $service->listAll();
        $rows = [];
        /** @var array<int, array{name:string, data:string}> $images */
        $images = [];
        $imgIndex = 1;

        foreach ($orders as $i => $order) {
            $rowNum = $i + 2;
            $ktpPath = self::resolveKtpPath($order['foto_ktp'] ?? null);
            $ktpLabel = '-';

            if ($ktpPath !== null) {
                $packed = self::imageBytesForExcel($ktpPath);
                if ($packed !== null) {
                    [$binary, $ext] = $packed;
                    $mediaName = 'ktp_' . $imgIndex . '.' . $ext;
                    $images[$rowNum] = ['name' => $mediaName, 'data' => $binary];
                    $ktpLabel = '';
                    $imgIndex++;
                }
            }

            $rows[] = [
                (string) ($i + 1),
                date('d-M-Y', strtotime((string) $order['tanggal_masuk'])),
                (string) $order['nama_customer'],
                (string) $order['alamat_pemasangan'],
                (string) $order['no_telepon'],
                $order['email'] ? (string) $order['email'] : '-',
                $order['link_maps'] ? (string) $order['link_maps'] : '-',
                (string) $order['kapasitas'],
                $service->formatRupiah((float) $order['harga_paket']),
                $service->formatRupiah((float) $order['ppn_nominal']),
                $ktpLabel,
                (string) ($order['sales_marketing'] !== '' ? $order['sales_marketing'] : '-'),
                (string) $order['status_order'],
                (string) $order['id_order'],
                $service->buildReport($order),
            ];
        }

        return self::buildZip($rows, $images);
    }

    private static function outputXlsx(string $filename, string $binary): void
    {
        if (!str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) strlen($binary));
        header('Cache-Control: max-age=0');

        echo $binary;
        exit;
    }

    private static function resolveKtpPath(?string $relative): ?string
    {
        if ($relative === null || trim($relative) === '') {
            return null;
        }

        $base = realpath(__DIR__ . '/../../storage/uploads');
        $path = realpath(__DIR__ . '/../../storage/uploads/' . $relative);
        if (!$base || !$path || !str_starts_with($path, $base) || !is_file($path)) {
            return null;
        }

        return $path;
    }

    /** @return array{0:string,1:string}|null [binary, extension png|jpg] */
    private static function imageBytesForExcel(string $path): ?array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            $data = file_get_contents($path);
            return ($data !== false && $data !== '') ? [$data, $ext === 'png' ? 'png' : 'jpg'] : null;
        }

        if ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $im = @imagecreatefromwebp($path);
            if (!$im) {
                return null;
            }
            ob_start();
            imagejpeg($im, null, 90);
            $jpeg = ob_get_clean();
            imagedestroy($im);
            return ($jpeg !== false && $jpeg !== '') ? [$jpeg, 'jpg'] : null;
        }

        return null;
    }

    /**
     * @param list<list<string>> $rows
     * @param array<int, array{name:string, data:string}> $images
     */
    private static function buildZip(array $rows, array $images): string
    {
        $hasDrawing = $images !== [];
        $mediaFiles = [];
        $drawingAnchors = [];
        $imgIndex = 1;

        foreach ($images as $rowNum => $img) {
            $mediaFiles['xl/media/' . $img['name']] = $img['data'];
            $drawingAnchors[] = [
                'row'   => $rowNum - 1,
                'col'   => self::KTP_COL,
                'rId'   => 'rId' . $imgIndex,
                'media' => $img['name'],
            ];
            $imgIndex++;
        }

        $files = [
            '[Content_Types].xml'              => self::contentTypes($hasDrawing, $mediaFiles),
            '_rels/.rels'                      => self::rootRels(),
            'xl/workbook.xml'                  => self::workbook(),
            'xl/_rels/workbook.xml.rels'       => self::workbookRels(),
            'xl/styles.xml'                    => self::styles(),
            'xl/worksheets/sheet1.xml'         => self::buildSheet($rows, $images),
            'xl/worksheets/_rels/sheet1.xml.rels' => self::sheetRels($hasDrawing),
        ];

        if ($hasDrawing) {
            $files['xl/drawings/drawing1.xml'] = self::drawingXml($drawingAnchors);
            $files['xl/drawings/_rels/drawing1.xml.rels'] = self::drawingRels($drawingAnchors);
        }

        foreach ($mediaFiles as $path => $binary) {
            $files[$path] = $binary;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'order_xlsx_');
        if ($tmp === false) {
            return '';
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmp, \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            return '';
        }

        foreach ($files as $path => $content) {
            $zip->addFromString($path, $content);
        }
        $zip->close();

        $binary = file_get_contents($tmp) ?: '';
        @unlink($tmp);

        return $binary !== '' ? $binary : '';
    }

    /**
     * @param list<list<string>> $rows
     * @param array<int, array{name:string, data:string}> $images
     */
    private static function buildSheet(array $rows, array $images): string
    {
        $lastCol = self::colLetter(count(self::HEADERS) - 1);
        $lastRow = max(1, count($rows) + 1);

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>';

        foreach (self::COL_WIDTHS as $i => $w) {
            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        }

        $xml .= '</cols><sheetData>';
        $xml .= self::rowXml(1, self::HEADERS, self::ROW_HEIGHT_NORMAL, 1);

        $rowNum = 2;
        foreach ($rows as $row) {
            $style = 2;
            $ht = self::ROW_HEIGHT_NORMAL;
            if (isset($images[$rowNum])) {
                $ht = self::ROW_HEIGHT_WITH_IMG;
            }
            if (count($row) === count(self::HEADERS) && ($row[count(self::HEADERS) - 1] ?? '') !== '') {
                $style = 3;
            }
            $xml .= self::rowXml($rowNum, $row, $ht, $style);
            $rowNum++;
        }

        $xml .= '</sheetData>'
            . '<autoFilter ref="A1:' . $lastCol . $lastRow . '"/>';

        if ($images !== []) {
            $xml .= '<drawing r:id="rId1"/>';
        }

        return $xml . '</worksheet>';
    }

    /** @param list<string> $cells */
    private static function rowXml(int $rowNum, array $cells, float $height, int $style): string
    {
        $ht = number_format($height, 2, '.', '');
        $xml = '<row r="' . $rowNum . '" ht="' . $ht . '" customHeight="1">';

        foreach ($cells as $index => $value) {
            $ref = self::colLetter($index) . $rowNum;
            $xml .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
                . self::escapeXml($value) . '</t></is></c>';
        }

        return $xml . '</row>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFD0D7E2"/></left>'
            . '<right style="thin"><color rgb="FFD0D7E2"/></right>'
            . '<top style="thin"><color rgb="FFD0D7E2"/></top>'
            . '<bottom style="thin"><color rgb="FFD0D7E2"/></bottom>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            . '<alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            . '<alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            . '<alignment vertical="top" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    /**
     * @param list<array{row:int, col:int, rId:string, media:string}> $anchors
     */
    private static function drawingXml(array $anchors): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" '
            . 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        $picId = 1;
        foreach ($anchors as $a) {
            $xml .= '<xdr:oneCellAnchor>'
                . '<xdr:from><xdr:col>' . $a['col'] . '</xdr:col><xdr:colOff>50000</xdr:colOff>'
                . '<xdr:row>' . $a['row'] . '</xdr:row><xdr:rowOff>30000</xdr:rowOff></xdr:from>'
                . '<xdr:ext cx="' . self::IMG_WIDTH_EMU . '" cy="' . self::IMG_HEIGHT_EMU . '"/>'
                . '<xdr:pic>'
                . '<xdr:nvPicPr><xdr:cNvPr id="' . $picId . '" name="Foto KTP"/><xdr:cNvPicPr/></xdr:nvPicPr>'
                . '<xdr:blipFill><a:blip r:embed="' . $a['rId'] . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . self::IMG_WIDTH_EMU . '" cy="' . self::IMG_HEIGHT_EMU . '"/></a:xfrm>'
                . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>'
                . '</xdr:pic><xdr:clientData/></xdr:oneCellAnchor>';
            $picId++;
        }

        return $xml . '</xdr:wsDr>';
    }

    /**
     * @param list<array{row:int, col:int, rId:string, media:string}> $anchors
     */
    private static function drawingRels(array $anchors): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        foreach ($anchors as $a) {
            $xml .= '<Relationship Id="' . $a['rId'] . '" '
                . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" '
                . 'Target="../media/' . $a['media'] . '"/>';
        }

        return $xml . '</Relationships>';
    }

    private static function sheetRels(bool $hasDrawing): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        if ($hasDrawing) {
            $xml .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>';
        }

        return $xml . '</Relationships>';
    }

    /**
     * @param array<string, string> $mediaFiles
     */
    private static function contentTypes(bool $hasDrawing, array $mediaFiles): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Default Extension="jpeg" ContentType="image/jpeg"/>'
            . '<Default Extension="jpg" ContentType="image/jpeg"/>'
            . '<Default Extension="png" ContentType="image/png"/>'
            . '<Default Extension="webp" ContentType="image/webp"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        if ($hasDrawing) {
            $xml .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }

        foreach (array_keys($mediaFiles) as $path) {
            $xml .= '<Override PartName="/' . $path . '" ContentType="image/' . (str_ends_with($path, '.png') ? 'png' : 'jpeg') . '"/>';
        }

        return $xml . '</Types>';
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
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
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
}
