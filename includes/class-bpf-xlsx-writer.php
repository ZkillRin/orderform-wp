<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Xlsx_Writer
{
    public static function is_available()
    {
        return class_exists('ZipArchive');
    }

    public static function date_cell($mysql_datetime)
    {
        $timestamp = strtotime((string) $mysql_datetime . ' UTC');

        if ($timestamp === false) {
            return (string) $mysql_datetime;
        }

        return array('date' => $timestamp / 86400 + 25569);
    }

    public static function build($sheet_name, $header, $rows)
    {
        if (!self::is_available()) {
            return new WP_Error(
                'bpf_xlsx_unavailable',
                __('The PHP Zip extension is required to export to Excel.', 'bakpak-forms')
            );
        }

        $path = wp_tempnam('bpf-export.xlsx');

        if (!$path) {
            return new WP_Error(
                'bpf_xlsx_temp',
                __('A temporary file could not be created.', 'bakpak-forms')
            );
        }

        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            return new WP_Error(
                'bpf_xlsx_open',
                __('The Excel file could not be created.', 'bakpak-forms')
            );
        }

        $zip->addFromString('[Content_Types].xml', self::content_types());
        $zip->addFromString('_rels/.rels', self::root_rels());
        $zip->addFromString('xl/workbook.xml', self::workbook($sheet_name));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbook_rels());
        $zip->addFromString('xl/styles.xml', self::styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheet($header, $rows));

        if (!$zip->close()) {
            @unlink($path);

            return new WP_Error(
                'bpf_xlsx_close',
                __('The Excel file could not be created.', 'bakpak-forms')
            );
        }

        return $path;
    }

    private static function xml_header()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    }

    private static function content_types()
    {
        return self::xml_header()
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function root_rels()
    {
        return self::xml_header()
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbook($sheet_name)
    {
        $sheet_name = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', (string) $sheet_name);
        $sheet_name = mb_substr(trim($sheet_name), 0, 31);

        if ($sheet_name === '') {
            $sheet_name = 'Responses';
        }

        return self::xml_header()
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::escape($sheet_name) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function workbook_rels()
    {
        return self::xml_header()
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function styles()
    {
        return self::xml_header()
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="yyyy\-mm\-dd\ hh:mm"/></numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE7ECF3"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private static function sheet($header, $rows)
    {
        $header = array_values($header);
        $column_count = count($header);
        $widths = array();

        foreach ($header as $index => $label) {
            $widths[$index] = self::text_width($label);
        }

        foreach ($rows as $row) {
            foreach (array_values($row) as $index => $value) {
                if (!isset($widths[$index])) {
                    continue;
                }

                if (is_array($value)) {
                    $widths[$index] = max($widths[$index], 18);
                    continue;
                }

                $widths[$index] = max($widths[$index], self::text_width($value));
            }
        }

        $xml = self::xml_header()
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>';

        foreach ($widths as $index => $width) {
            $number = $index + 1;
            $xml .= '<col min="' . $number . '" max="' . $number . '" width="' . $width . '" customWidth="1"/>';
        }

        $xml .= '</cols><sheetData>';
        $xml .= self::row_xml(1, $header, true);

        $row_number = 2;

        foreach ($rows as $row) {
            $xml .= self::row_xml($row_number, $row, false);
            $row_number++;
        }

        $xml .= '</sheetData>';
        $xml .= '<autoFilter ref="A1:' . self::column_name($column_count - 1) . ($row_number - 1) . '"/>';
        $xml .= '</worksheet>';

        return $xml;
    }

    private static function row_xml($number, $cells, $is_header)
    {
        $xml = '<row r="' . $number . '">';

        foreach (array_values($cells) as $index => $value) {
            $ref = self::column_name($index) . $number;

            if ($is_header) {
                $xml .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t xml:space="preserve">' . self::escape($value) . '</t></is></c>';
                continue;
            }

            if (is_array($value) && isset($value['date'])) {
                $xml .= '<c r="' . $ref . '" s="2"><v>' . number_format((float) $value['date'], 6, '.', '') . '</v></c>';
                continue;
            }

            if (is_int($value)) {
                $xml .= '<c r="' . $ref . '"><v>' . $value . '</v></c>';
                continue;
            }

            $text = (string) $value;

            if ($text === '') {
                continue;
            }

            $xml .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . self::escape($text) . '</t></is></c>';
        }

        return $xml . '</row>';
    }

    private static function column_name($index)
    {
        $name = '';
        $index++;

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $name = chr(65 + $mod) . $name;
            $index = (int) (($index - $mod) / 26);
        }

        return $name;
    }

    private static function text_width($value)
    {
        $longest = 0;

        foreach (preg_split('/\r\n|\r|\n/', (string) $value) as $line) {
            $longest = max($longest, mb_strlen($line));
        }

        return (int) min(50, max(8, $longest + 2));
    }

    private static function escape($value)
    {
        $value = mb_substr((string) $value, 0, 32000);
        $value = wp_check_invalid_utf8($value, true);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value);

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}