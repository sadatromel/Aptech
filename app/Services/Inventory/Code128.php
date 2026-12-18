<?php

declare(strict_types=1);

namespace App\Services\Inventory;

/**
 * Code 128 (code set B) barcodes as SVG, readable by ordinary barcode
 * scanners: start B, the characters, the modulo-103 check character, stop.
 */
final class Code128
{
    /** Bar/space widths of symbol values 0-106 (106 = stop, 7 elements) */
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];
    private const START_B = 104;
    private const STOP = 106;

    /** Symbol values for $text: start B, data, check, stop. */
    public static function encode(string $text): array
    {
        if ($text === '' || preg_match('/[^\x20-\x7E]/', $text)) {
            throw new \InvalidArgumentException('Code 128 B takes printable ASCII characters only.');
        }
        $values = [self::START_B];
        $sum = self::START_B;
        foreach (str_split($text) as $i => $ch) {
            $v = ord($ch) - 32;
            $values[] = $v;
            $sum += $v * ($i + 1);
        }
        $values[] = $sum % 103;
        $values[] = self::STOP;
        return $values;
    }

    /** The barcode as an SVG document, with $caption above and the text below. */
    public static function svg(string $text, string $caption = '', float $module = 2.0, int $height = 60): string
    {
        $quiet = 10 * $module;
        $bars = '';
        $x = $quiet;
        foreach (self::encode($text) as $value) {
            foreach (str_split(self::PATTERNS[$value]) as $k => $w) {
                $width = (int) $w * $module;
                if ($k % 2 === 0) {
                    $bars .= sprintf('<rect x="%.2f" y="%d" width="%.2f" height="%d"/>', $x, $caption !== '' ? 22 : 6, $width, $height);
                }
                $x += $width;
            }
        }
        $total = $x + $quiet;
        $top = $caption !== '' ? 22 : 6;
        $h = $top + $height + 22;
        $esc = fn (string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%.0f" height="%d" viewBox="0 0 %.2f %d">', $total, $h, $total, $h)
            . sprintf('<rect width="%.2f" height="%d" fill="#fff"/>', $total, $h)
            . ($caption !== '' ? sprintf('<text x="%.2f" y="15" font-family="Arial, sans-serif" font-size="12" text-anchor="middle">%s</text>', $total / 2, $esc(mb_strimwidth($caption, 0, 48, '…'))) : '')
            . '<g fill="#000">' . $bars . '</g>'
            . sprintf('<text x="%.2f" y="%d" font-family="Courier New, monospace" font-size="14" font-weight="bold" text-anchor="middle">%s</text>', $total / 2, $top + $height + 16, $esc($text))
            . '</svg>';
    }

    /** Self-check of the pattern table: every symbol is 11 modules wide (stop 13). */
    public static function tableIsValid(): bool
    {
        foreach (self::PATTERNS as $v => $p) {
            if (array_sum(str_split($p)) !== ($v === self::STOP ? 13 : 11)) {
                return false;
            }
        }
        return count(self::PATTERNS) === 107;
    }
}
