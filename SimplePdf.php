<?php
/** Models/SimplePdf.php — mini générateur PDF (Helvetica, A4, texte/rectangles/lignes), sans dépendance. */
final class SimplePdf
{
    public const W = 595.28, H = 841.89;
    private array $pages = [];
    private string $buf = '';
    private const WR = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    private const WB = [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584];

    public function __construct() { $this->addPage(); }

    public function addPage(): void
    {
        if ($this->buf !== '' || $this->pages) $this->pages[] = $this->buf;
        $this->buf = '';
    }

    /** UTF-8 -> Windows-1252 (accents français, « € »...). */
    private static function enc(string $s): string
    {
        $s = str_replace(["\u{202F}", "\u{00A0}", "\u{2019}"], [' ', ' ', "'"], $s);
        return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    }
    private static function esc(string $s): string { return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s); }

    public function width(string $s, float $size, bool $bold = false): float
    {
        $t = $bold ? self::WB : self::WR; $w = 0;
        $plain = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);   // largeur d'une lettre accentuée ≈ lettre de base
        foreach (str_split($plain === false || $plain === '' ? $s : $plain) as $c) { $o = ord($c) - 32; $w += $t[$o] ?? 556; }
        return $w * $size / 1000;
    }

    private static function rgb(string $hex): string
    {
        $hex = ltrim($hex, '#');
        return sprintf('%.3F %.3F %.3F', hexdec(substr($hex, 0, 2)) / 255, hexdec(substr($hex, 2, 2)) / 255, hexdec(substr($hex, 4, 2)) / 255);
    }
    private function y(float $y): float { return self::H - $y; }   // origine en haut à gauche

    public function rect(float $x, float $y, float $w, float $h, string $fill, ?string $stroke = null): void
    {
        $op = $stroke ? ($fill ? 'B' : 'S') : 'f';
        $this->buf .= ($fill ? self::rgb($fill) . " rg\n" : '') . ($stroke ? self::rgb($stroke) . " RG 0.6 w\n" : '')
            . sprintf("%.2F %.2F %.2F %.2F re %s\n", $x, $this->y($y + $h), $w, $h, $op);
    }
    public function line(float $x1, float $y1, float $x2, float $y2, string $color = '#e5e7eb', float $w = 0.6): void
    {
        $this->buf .= self::rgb($color) . sprintf(" RG %.2F w %.2F %.2F m %.2F %.2F l S\n", $w, $x1, $this->y($y1), $x2, $this->y($y2));
    }
    /** @param string $align L|R|C — x = bord gauche (L), droit (R) ou centre (C). */
    public function text(float $x, float $y, string $s, float $size = 10, string $color = '#111c29', bool $bold = false, string $align = 'L'): void
    {
        $w = $this->width($s, $size, $bold);
        if ($align === 'R') $x -= $w; elseif ($align === 'C') $x -= $w / 2;
        $this->buf .= sprintf("BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, self::rgb($color), $x, $this->y($y), self::esc(self::enc($s)));
    }
    /** Coupe un texte long en lignes. */
    public function wrap(string $s, float $maxW, float $size, bool $bold = false): array
    {
        $lines = []; $cur = '';
        foreach (preg_split('/\s+/u', trim($s)) as $word) {
            $try = $cur === '' ? $word : "$cur $word";
            if ($cur !== '' && $this->width($try, $size, $bold) > $maxW) { $lines[] = $cur; $cur = $word; } else $cur = $try;
        }
        if ($cur !== '') $lines[] = $cur;
        return $lines;
    }

    public function output(): string
    {
        $pages = array_merge($this->pages, [$this->buf]);
        $objs = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
                 4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
        $kids = [];
        foreach ($pages as $i => $content) {
            $pid = 5 + $i * 2; $cid = $pid + 1; $kids[] = "$pid 0 R";
            $objs[$pid] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::W, self::H, $cid);
            $objs[$cid] = "<< /Length " . strlen($content) . " >>\nstream\n$content\nendstream";
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);
        $out = "%PDF-1.4\n"; $off = [];
        foreach ($objs as $n => $body) { $off[$n] = strlen($out); $out .= "$n 0 obj\n$body\nendobj\n"; }
        $x = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) $out .= sprintf("%010d 00000 n \n", $o);
        return $out . 'trailer << /Size ' . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
    }
}
