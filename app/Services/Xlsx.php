<?php

namespace App\Services;

/**
 * ينشئ ملف Excel (xlsx) منسقاً من اليمين إلى اليسار دون الحاجة إلى حزم إضافية.
 * كل ورقة: ['name' => , 'title' => , 'note' => , 'blocks' => [['heading' => , 'columns' => [[العنوان, النوع, جمع؟]], 'rows' => []]]]
 * الأنواع: text, money, int, hours, percent, date. ويمكن تحديد نوع خلية واحدة هكذا: ['v' => القيمة, 't' => النوع]
 */
class Xlsx
{
    private const BRAND = 'FF7D1535';

    private array $fonts = [];

    private array $fills = ['<fill><patternFill patternType="none"/></fill>', '<fill><patternFill patternType="gray125"/></fill>'];

    private array $xfs = [];

    public function __construct(private string $center, private int $decimals = 2) {}

    public function build(array $sheets): string
    {
        $this->style('text');
        $files = [];
        $names = [];
        $defined = '';
        foreach (array_values($sheets) as $i => $sheet) {
            $name = $this->sheetName($sheet['name'], $names);
            $names[] = $name;
            [$xml, $head] = $this->sheet($sheet, $i === 0);
            $files['xl/worksheets/sheet'.($i + 1).'.xml'] = $xml;
            if ($head) {
                $defined .= '<definedName name="_xlnm.Print_Titles" localSheetId="'.$i.'">\''.$this->esc(str_replace("'", "''", $name)).'\'!$'.$head.':$'.$head.'</definedName>';
            }
        }
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg = 'http://schemas.openxmlformats.org/package/2006/';
        $list = $links = $types = '';
        foreach ($names as $i => $name) {
            $n = $i + 1;
            $list .= '<sheet name="'.$this->esc($name).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $links .= '<Relationship Id="rId'.$n.'" Type="'.$rel.'/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
            $types .= '<Override PartName="/xl/worksheets/sheet'.$n.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $files = [
            '[Content_Types].xml' => $head.'<Types xmlns="'.$pkg.'content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$types.'</Types>',
            '_rels/.rels' => $head.'<Relationships xmlns="'.$pkg.'relationships"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $head.'<workbook xmlns="'.$main.'" xmlns:r="'.$rel.'"><bookViews><workbookView activeTab="0"/></bookViews><sheets>'.$list.'</sheets>'.($defined ? '<definedNames>'.$defined.'</definedNames>' : '').'<calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>',
            'xl/_rels/workbook.xml.rels' => $head.'<Relationships xmlns="'.$pkg.'relationships">'.$links.'<Relationship Id="rIdS" Type="'.$rel.'/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $head.$this->styles($main),
        ] + $files;

        return $this->zip($files);
    }

    private function sheet(array $sheet, bool $active): array
    {
        $rows = '';
        $merge = [];
        $widths = [];
        $r = 0;
        $span = max(4, ...array_map(fn ($b) => count($b['columns']), $sheet['blocks']));
        $last = $this->col($span - 1);
        $line = function (array $cells, float $height = 0) use (&$rows, &$r) {
            $rows .= '<row r="'.(++$r).'"'.($height ? ' ht="'.$height.'" customHeight="1"' : '').'>'.implode('', $cells).'</row>';
        };
        $wide = function (string $text, string $style, float $height) use ($line, &$r, &$merge, $last) {
            $line([$this->cell('A'.($r + 1), $text, 'text', $style)], $height);
            $merge[] = 'A'.$r.':'.$last.$r;
        };
        $wide($this->center, 'center', 20);
        $wide($sheet['title'], 'title', 30);
        $wide(($sheet['note'] ?? '').(empty($sheet['note']) ? '' : ' · ').'أُصدر في '.ar_date(date('Y-m-d')).' الساعة '.time12(date('H:i')), 'note', 20);

        $single = count($sheet['blocks']) === 1;
        $freeze = null;
        $filter = '';
        foreach ($sheet['blocks'] as $block) {
            $line([], 8);
            if (! empty($block['heading'])) {
                $wide($block['heading'], 'heading', 24);
            }
            $cells = [];
            foreach ($block['columns'] as $c => $column) {
                $cells[] = $this->cell($this->col($c).($r + 1), $column[0], 'text', 'head');
                $widths[$c] = max($widths[$c] ?? 0, mb_strlen($column[0]) + 5);
            }
            $line($cells, 26);
            $first = $r + 1;
            if ($single) {
                $freeze = $r;
            }
            foreach (array_values($block['rows']) as $n => $row) {
                $cells = [];
                foreach (array_values($row) as $c => $value) {
                    $type = $block['columns'][$c][1];
                    if (is_array($value)) {
                        [$value, $type] = [$value['v'], $value['t']];
                    }
                    $cells[] = $this->cell($this->col($c).($r + 1), $value, $type, $n % 2 ? 'odd' : 'even');
                    $length = $type === 'date' ? 13 : mb_strlen(is_float($value) ? number_format($value, 2) : (string) $value) + 3;
                    $widths[$c] = max($widths[$c], min(46, $length));
                }
                $line($cells, 21);
            }
            if (! $block['rows']) {
                $wide('لا توجد بيانات في هذه الفترة', 'note', 22);

                continue;
            }
            if ($single) {
                $filter = '<autoFilter ref="A'.($first - 1).':'.$this->col(count($block['columns']) - 1).$r.'"/>';
            }
            if (array_filter($block['columns'], fn ($c) => ! empty($c[2]))) {
                $end = $r;
                $cells = [];
                foreach ($block['columns'] as $c => $column) {
                    $at = $this->col($c);
                    if (! empty($column[2])) {
                        $sum = array_sum(array_map(fn ($row) => (float) array_values($row)[$c], $block['rows']));
                        $cells[] = '<c r="'.$at.($end + 1).'" s="'.$this->style($column[1], 'total').'"><f>SUM('.$at.$first.':'.$at.$end.')</f><v>'.round($sum, 3).'</v></c>';
                        $widths[$c] = max($widths[$c], strlen(number_format($sum, 2)) + 4);
                    } else {
                        $cells[] = $this->cell($at.($end + 1), $c === 0 ? 'الإجمالي' : '', 'text', 'total');
                    }
                }
                $line($cells, 25);
            }
        }
        $cols = '';
        for ($c = 0; $c < $span; $c++) {
            $cols .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.max(count($widths) < 4 ? 20 : 12, $widths[$c] ?? 0).'" customWidth="1"/>';
        }
        $pane = $freeze ? '<pane ySplit="'.$freeze.'" topLeftCell="A'.($freeze + 1).'" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft"/>' : '';
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n".'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><tabColor rgb="'.self::BRAND.'"/><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<sheetViews><sheetView showGridLines="0" rightToLeft="1"'.($active ? ' tabSelected="1"' : '').' workbookViewId="0">'.$pane.'</sheetView></sheetViews><sheetFormatPr defaultRowHeight="18"/><cols>'.$cols.'</cols><sheetData>'.$rows.'</sheetData>'.$filter
            .'<mergeCells count="'.count($merge).'">'.implode('', array_map(fn ($m) => '<mergeCell ref="'.$m.'"/>', $merge)).'</mergeCells><printOptions horizontalCentered="1"/><pageMargins left="0.4" right="0.4" top="0.5" bottom="0.6" header="0.3" footer="0.3"/><pageSetup paperSize="9" orientation="'.($span > 5 ? 'landscape' : 'portrait').'" fitToWidth="1" fitToHeight="0"/><headerFooter><oddFooter>&amp;C&amp;P / &amp;N</oddFooter></headerFooter></worksheet>';

        return [$xml, $freeze];
    }

    private function cell(string $at, $value, string $type, string $look): string
    {
        $style = $this->style($type, $look);
        if ($value === null || $value === '') {
            return '<c r="'.$at.'" s="'.$style.'"/>';
        }
        if ($type === 'date') {
            $days = (int) round((strtotime(substr($value, 0, 10).' UTC') - strtotime('1899-12-30 UTC')) / 86400);

            return '<c r="'.$at.'" s="'.$style.'"><v>'.$days.'</v></c>';
        }
        if ($type !== 'text') {
            return '<c r="'.$at.'" s="'.$style.'"><v>'.round((float) $value, 4).'</v></c>';
        }

        // النص يُحفظ نصاً دائماً، فلا يُفسَّر كمعادلة ولا تضيع أصفار أرقام الهواتف
        return '<c r="'.$at.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$this->esc((string) $value).'</t></is></c>';
    }

    private function style(string $type, string $look = 'plain'): int
    {
        $font = fn (int $size, string $color, bool $bold) => $this->index($this->fonts, '<font>'.($bold ? '<b/>' : '').'<sz val="'.$size.'"/><color rgb="'.$color.'"/><name val="Arial"/></font>');
        $fill = fn (string $color) => $this->index($this->fills, '<fill><patternFill patternType="solid"><fgColor rgb="'.$color.'"/><bgColor indexed="64"/></patternFill></fill>');
        [$f, $g, $border] = match ($look) {
            'center' => [$font(11, 'FF735761', true), 0, 0], 'title' => [$font(18, self::BRAND, true), 0, 0], 'note' => [$font(10, 'FF735761', false), 0, 0],
            'heading' => [$font(13, self::BRAND, true), 0, 0], 'head' => [$font(11, 'FFFFFFFF', true), $fill(self::BRAND), 1],
            'odd' => [$font(11, 'FF2A1119', false), $fill('FFFAEFF2'), 1], 'total' => [$font(12, 'FF2A1119', true), $fill('FFFFE3A0'), 1],
            'even' => [$font(11, 'FF2A1119', false), 0, 1], default => [$font(11, 'FF2A1119', false), 0, 0],
        };
        $format = ['text' => 49, 'money' => 164, 'int' => 3, 'hours' => 165, 'percent' => 9, 'date' => 166][$type];
        $side = $look === 'head' || in_array($type, ['int', 'hours', 'percent', 'date'], true) ? 'center' : 'right';

        return $this->index($this->xfs, '<xf numFmtId="'.$format.'" fontId="'.$f.'" fillId="'.$g.'" borderId="'.$border.'" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="'.$side.'" vertical="center" readingOrder="2"/></xf>');
    }

    private function index(array &$list, string $xml): int
    {
        $at = array_search($xml, $list, true);
        if ($at === false) {
            $list[] = $xml;
            $at = count($list) - 1;
        }

        return $at;
    }

    private function styles(string $main): string
    {
        $edge = implode('', array_map(fn ($s) => "<$s style=\"thin\"><color rgb=\"FFE6D2D9\"/></$s>", ['left', 'right', 'top', 'bottom']));
        $money = '#,##0'.($this->decimals ? '.'.str_repeat('0', $this->decimals) : '');
        $all = fn (string $tag, array $items) => "<$tag count=\"".count($items).'">'.implode('', $items)."</$tag>";

        return '<styleSheet xmlns="'.$main.'"><numFmts count="3"><numFmt numFmtId="164" formatCode="'.$money.';[Red]-'.$money.'"/><numFmt numFmtId="165" formatCode="#,##0.0"/><numFmt numFmtId="166" formatCode="yyyy/mm/dd"/></numFmts>'
            .$all('fonts', $this->fonts).$all('fills', $this->fills).'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border>'.$edge.'<diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'.$all('cellXfs', $this->xfs).'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function sheetName(string $name, array $used): string
    {
        $base = mb_substr(trim(preg_replace('/[\[\]:*?\/\\\\]/u', ' ', $name)), 0, 28) ?: 'ورقة';
        for ($i = 2, $try = $base; in_array($try, $used, true); $i++) {
            $try = $base.' '.$i;
        }

        return $try;
    }

    private function col(int $i): string
    {
        return ($i >= 26 ? chr(64 + intdiv($i, 26)) : '').chr(65 + $i % 26);
    }

    private function esc(string $text): string
    {
        return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text) ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** ضغط ZIP بسيط، فلا يحتاج إلى تفعيل إضافة zip في PHP. */
    private function zip(array $files): string
    {
        $body = $central = '';
        [$time, $date] = [(date('G') << 11) | (date('i') << 5), ((date('Y') - 1980) << 9) | (date('n') << 5) | date('j')];
        foreach ($files as $name => $data) {
            $packed = gzdeflate($data, 6);
            $meta = pack('vvvvvVVVvv', 20, 0, 8, $time, $date, crc32($data), strlen($packed), strlen($data), strlen($name), 0);
            $central .= "PK\x01\x02".pack('v', 20).$meta.pack('vvvVV', 0, 0, 0, 0, strlen($body)).$name;
            $body .= "PK\x03\x04".$meta.$name.$packed;
        }

        return $body.$central."PK\x05\x06".pack('vvvvVVv', 0, 0, count($files), count($files), strlen($central), strlen($body), 0);
    }
}
