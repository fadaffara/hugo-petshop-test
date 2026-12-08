<?php

namespace App\Support;

/**
 * Penulis file .xlsx minimal (satu sheet, teks & angka, baris judul tebal) tanpa dependensi
 * dan tanpa ekstensi PHP zip: arsip ZIP ditulis manual (metode "stored").
 */
class XlsxSederhana
{
    /** @param array<int,string> $judul @param array<int,array<int,string|int|float|null>> $baris */
    public static function buat(string $namaSheet, array $judul, array $baris): string
    {
        $file = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="' . self::esc(mb_substr($namaSheet, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FFFDE68A"/></patternFill></fill></fills>'
                . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
                . '<cellXfs count="3"><xf/><xf fontId="1" fillId="2" applyFont="1" applyFill="1"/><xf numFmtId="3" applyNumberFormat="1"/></cellXfs>'
                . '</styleSheet>',
            'xl/worksheets/sheet1.xml' => self::sheet($judul, $baris),
        ];

        return self::zip($file);
    }

    private static function sheet(array $judul, array $baris): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $semua = array_merge([$judul], $baris);
        foreach ($semua as $i => $row) {
            $r = $i + 1;
            $xml .= '<row r="' . $r . '">';
            foreach (array_values($row) as $c => $nilai) {
                $ref = self::kolom($c) . $r;
                if ($i === 0) {
                    $xml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . self::esc((string) $nilai) . '</t></is></c>';
                } elseif (is_int($nilai) || is_float($nilai)) {
                    $xml .= '<c r="' . $ref . '" s="2"><v>' . $nilai . '</v></c>';
                } else {
                    $xml .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . self::esc((string) $nilai) . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    private static function kolom(int $n): string
    {
        $s = '';
        for ($n++; $n > 0; $n = intdiv($n - 1, 26)) {
            $s = chr(65 + ($n - 1) % 26) . $s;
        }

        return $s;
    }

    private static function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** @param array<string,string> $file */
    private static function zip(array $file): string
    {
        $data = '';
        $pusat = '';
        $offset = 0;
        [$waktu, $tanggal] = self::dosTime();

        foreach ($file as $nama => $isi) {
            $crc = crc32($isi);
            $len = strlen($isi);
            $lokal = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $waktu, $tanggal, $crc, $len, $len, strlen($nama), 0) . $nama;
            $data .= $lokal . $isi;
            $pusat .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $waktu, $tanggal, $crc, $len, $len, strlen($nama), 0, 0, 0, 0, 0, $offset) . $nama;
            $offset += strlen($lokal) + $len;
        }

        return $data . $pusat . pack('VvvvvVVv', 0x06054b50, 0, 0, count($file), count($file), strlen($pusat), $offset, 0);
    }

    private static function dosTime(): array
    {
        $t = getdate();

        return [
            ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2),
            (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'],
        ];
    }
}
