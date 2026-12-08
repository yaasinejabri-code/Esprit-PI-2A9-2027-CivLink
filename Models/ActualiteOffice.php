<?php

final class ActualiteOffice
{
    private static function xml(string $value): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', ' ', $value) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function paragraphs(array $article): array
    {
        $text = (string)$article['contenu'];
        $parts = preg_split('/\R\s*\*\R|\R\s*\R/u', $text) ?: [$text];
        return array_values(array_filter(array_map('trim', $parts), static fn($p) => $p !== ''));
    }

    // Creates an OOXML ZIP archive without requiring an external PHP package.
    private static function archive(array $files): string
    {
        $content = '';
        $directory = '';
        $offset = 0;
        $count = 0;
        foreach ($files as $name => $data) {
            $name = (string)$name;
            $data = (string)$data;
            $compressed = gzdeflate($data, 6);
            if ($compressed === false) {
                throw new RuntimeException('Compression indisponible.');
            }
            $crc = crc32($data);
            $size = strlen($compressed);
            $originalSize = strlen($data);
            $filenameLength = strlen($name);
            $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 8, 0, 0, $crc, $size, $originalSize, $filenameLength, 0);
            $content .= $local . $name . $compressed;
            $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 8, 0, 0, $crc, $size, $originalSize, $filenameLength, 0, 0, 0, 0, 0, $offset) . $name;
            $offset += strlen($local) + $filenameLength + $size;
            $count++;
        }
        return $content . $directory . pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($directory), strlen($content), 0);
    }

    public static function word(array $article): string
    {
        $blocks = [];
        $texts = [
            (string)$article['titre'],
            'Catégorie : ' . (string)$article['categorie'],
            'Publié le : ' . (string)$article['datePublication'],
            (string)$article['resume'],
            ...self::paragraphs($article),
        ];
        foreach ($texts as $i => $text) {
            $run = $i === 0 ? '<w:rPr><w:b/><w:sz w:val="32"/></w:rPr>' : '';
            $blocks[] = '<w:p><w:r>' . $run . '<w:t xml:space="preserve">' . self::xml($text) . '</w:t></w:r></w:p>';
        }
        $doc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . implode('', $blocks) . '<w:sectPr/></w:body></w:document>';
        return self::archive([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
                . '</Relationships>',
            'word/document.xml' => $doc,
        ]);
    }

    public static function excel(array $article): string
    {
        $rows = [
            ['Champ', 'Valeur'],
            ['Titre', (string)$article['titre']],
            ['Catégorie', (string)$article['categorie']],
            ['Date de publication', (string)$article['datePublication']],
            ['Résumé', (string)$article['resume']],
            ['Contenu', implode("\n\n", self::paragraphs($article))],
        ];
        $xmlRows = '';
        foreach ($rows as $index => $cells) {
            $r = $index + 1;
            $xmlRows .= '<row r="' . $r . '">';
            foreach ($cells as $c => $value) {
                $col = $c === 0 ? 'A' : 'B';
                // Inline strings are data, not spreadsheet formulas.
                $xmlRows .= '<c r="' . $col . $r . '" t="inlineStr"><is><t xml:space="preserve">'
                    . self::xml($value) . '</t></is></c>';
            }
            $xmlRows .= '</row>';
        }
        return self::archive([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Actualité" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '</Relationships>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<cols><col min="1" max="1" width="24" customWidth="1"/><col min="2" max="2" width="78" customWidth="1"/></cols>'
                . '<sheetData>' . $xmlRows . '</sheetData></worksheet>',
        ]);
    }
}
