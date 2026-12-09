<?php

/** Export PDF autonome pour les actualités publiques, sans librairie externe. */
final class ActualitePdf
{
    private array $pages = [];
    private array $commands = [];
    private float $y = 0;
    private int $pageNumber = 0;

    private function encode(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', ' ', $s) ?? '';
        $s = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        return $s === false ? '' : $s;
    }

    private function escape(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
    }

    private function page(): void
    {
        if ($this->pageNumber > 0) {
            $this->pages[] = implode("\n", $this->commands) . "\n";
        }
        $this->pageNumber++;
        $this->commands = [
            '0.13 0.20 0.29 rg',
            'BT /F2 14 Tf 48 792 Td (CIVLINK  /  ACTUALITES) Tj ET',
            '0.93 0.49 0.20 rg',
            '48 779 499 3 re f',
            '0.13 0.20 0.29 rg',
            'BT /F1 9 Tf 48 32 Td (CIVLINK - Export PDF) Tj ET'
        ];
        $this->y = 751;
    }

    private function line(string $text, float $size = 11, bool $bold = false, float $gap = 17): void
    {
        if ($this->y - $gap < 54) {
            $this->page();
        }
        $encoded = $this->escape($this->encode($text));
        $font = $bold ? 'F2' : 'F1';
        $this->commands[] = sprintf('BT /%s %.1F Tf 48 %.1F Td (%s) Tj ET', $font, $size, $this->y, $encoded);
        $this->y -= $gap;
    }

    private function length(string $s): int
    {
        return preg_match_all('/./us', $s) ?: 0;
    }

    private function slice(string $s, int $start, ?int $length = null): string
    {
        preg_match_all('/./us', $s, $matches);
        return implode('', array_slice($matches[0], $start, $length));
    }

    private function wrap(string $text, int $maxCharacters): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $current = '';
        foreach ($words as $word) {
            // Split extreme long words to avoid writing beyond the page edge.
            while ($this->length($word) > $maxCharacters) {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                $lines[] = $this->slice($word, 0, $maxCharacters);
                $word = $this->slice($word, $maxCharacters);
            }
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if ($this->length($candidate) > $maxCharacters && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines;
    }

    public function article(array $data): string
    {
        $this->page();
        foreach ($this->wrap((string)$data['titre'], 51) as $line) {
            $this->line($line, 19, true, 27);
        }
        $this->y -= 10;
        $date = date('d/m/Y', strtotime((string)$data['datePublication']));
        $this->line('Categorie : ' . $data['categorie'] . '     |     Publie le : ' . $date, 10, false, 22);
        $this->y -= 8;
        foreach ($this->wrap((string)$data['resume'], 83) as $line) {
            $this->line($line, 11, true, 18);
        }
        $this->y -= 18;
        $paragraphs = preg_split('/\R\s*\*\s*\R|\R\s*\R/u', trim((string)$data['contenu'])) ?: [];
        foreach ($paragraphs as $paragraph) {
            if (trim($paragraph) === '') {
                continue;
            }
            foreach ($this->wrap($paragraph, 87) as $line) {
                $this->line($line, 11, false, 17);
            }
            $this->y -= 11;
        }
        $this->pages[] = implode("\n", $this->commands) . "\n";
        return $this->build();
    }

    private function build(): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $pageObjectIds = [];
        $next = 5;
        foreach ($this->pages as $content) {
            $pageId = $next++;
            $contentId = $next++;
            $pageObjectIds[] = $pageId;
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }
        $kids = implode(' ', array_map(static fn($id) => "$id 0 R", $pageObjectIds));
        $objects[2] = '<< /Type /Pages /Kids [' . $kids . '] /Count ' . count($pageObjectIds) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
        return $pdf;
    }
}
