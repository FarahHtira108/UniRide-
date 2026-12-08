<?php
declare(strict_types=1);

/**
 * controllers/PdfExporter.php
 * Générateur PDF 1.4 natif en PHP pur (sans dépendance externe) pour l'export Back Office.
 */
final class PdfExporter
{
    /** @var string[] */
    private array $pages = [];
    private string $currentStream = '';
    private float $y = 0.0;

    public static function downloadRapport(
        array $stats,
        array $statsOffre,
        array $statsFidelite,
        array $offres,
        array $comptes
    ): string {
        $pdf = new self();
        $pdf->newPage();

        // Section 1 : Statistiques
        $pdf->sectionTitle('1. Statistiques generales');
        $topCode = !empty($statsOffre['topOffre']['code'])
            ? $statsOffre['topOffre']['code'] . ' (' . (int) $statsOffre['topOffre']['nb'] . ' util.)'
            : 'Aucune';
        $niv = $statsFidelite['niveaux'] ?? ['BRONZE' => 0, 'ARGENT' => 0, 'OR' => 0];

        $pdf->lineText('Offres actives : ' . (int) ($stats['offresActives'] ?? 0) . ' / ' . (int) ($statsOffre['totalOffres'] ?? 0)
            . '   |   Reduction moyenne : ' . number_format((float) ($statsOffre['moyennePourcentage'] ?? 0), 1, ',', ' ') . ' %'
            . '   |   Top offre : ' . $topCode);
        $pdf->lineText('Comptes fidelite : ' . (int) ($stats['comptes'] ?? 0)
            . '   |   Points distribues : ' . (int) ($stats['points'] ?? 0)
            . '   |   Moyenne points : ' . number_format((float) ($statsFidelite['moyennePoints'] ?? 0), 1, ',', ' '));
        $pdf->lineText('Repartition niveaux : Bronze = ' . (int) ($niv['BRONZE'] ?? 0)
            . '   |   Argent = ' . (int) ($niv['ARGENT'] ?? 0)
            . '   |   Or = ' . (int) ($niv['OR'] ?? 0));
        $pdf->y -= 10;

        // Section 2 : Liste des offres
        $pdf->sectionTitle('2. Liste des offres (' . count($offres) . ')');
        $offreCols = [
            ['label' => '#', 'x' => 40, 'w' => 24],
            ['label' => 'Code', 'x' => 64, 'w' => 92],
            ['label' => 'Description', 'x' => 156, 'w' => 154],
            ['label' => 'Reduc.', 'x' => 310, 'w' => 45],
            ['label' => 'Expiration', 'x' => 355, 'w' => 70],
            ['label' => 'Util.', 'x' => 425, 'w' => 60],
            ['label' => 'Statut', 'x' => 485, 'w' => 70],
        ];
        $pdf->tableHeader($offreCols);
        if ($offres === []) {
            $pdf->lineText('Aucune offre enregistree.');
        } else {
            foreach ($offres as $o) {
                $maxU = $o->getMaxUtilisations() === null ? 'illimite' : (string) $o->getMaxUtilisations();
                $pdf->tableRow($offreCols, [
                    (string) $o->getIdOffre(),
                    $o->getCode(),
                    $o->getDescription(),
                    $o->getPourcentage() . ' %',
                    $o->getDateExpiration(),
                    $o->getNbUtilisations() . '/' . $maxU,
                    $o->getStatutAffiche(),
                ]);
            }
        }
        $pdf->y -= 12;

        // Section 3 : Comptes fidelite
        $pdf->sectionTitle('3. Comptes fidelite (' . count($comptes) . ')');
        $compteCols = [
            ['label' => '#', 'x' => 40, 'w' => 24],
            ['label' => 'Utilisateur', 'x' => 64, 'w' => 128],
            ['label' => 'Email', 'x' => 192, 'w' => 155],
            ['label' => 'Roles', 'x' => 347, 'w' => 88],
            ['label' => 'Points', 'x' => 435, 'w' => 45],
            ['label' => 'Niveau', 'x' => 480, 'w' => 45],
            ['label' => 'Offres', 'x' => 525, 'w' => 30],
        ];
        $pdf->tableHeader($compteCols);
        if ($comptes === []) {
            $pdf->lineText('Aucun compte fidelite enregistre.');
        } else {
            foreach ($comptes as $c) {
                $pdf->tableRow($compteCols, [
                    (string) $c->getIdUser(),
                    trim($c->getPrenom() . ' ' . $c->getNom()),
                    $c->getEmail(),
                    $c->getRoles() !== '' ? $c->getRoles() : 'Utilisateur',
                    (string) $c->getPoints(),
                    $c->getNiveau(),
                    (string) $c->getNbOffresUtilisees(),
                ]);
            }
        }

        return $pdf->buildBinary();
    }

    private function newPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';

        // Bandeau en-tête UniRide (Navy + Turquoise)
        $this->currentStream .= "0.031 0.157 0.302 rg 0 782 595.28 60 re f\n";
        $this->currentStream .= "0.000 0.710 0.561 rg 0 778 595.28 4 re f\n";
        $this->drawText(40, 812, 'UniRide - Rapport Offres & Fidelite', 15, true, '1 1 1');
        $this->drawText(40, 793, 'Exporte le ' . date('d/m/Y H:i') . ' (base uniride)', 9, false, '0.86 0.90 0.95');
        $this->y = 752.0;
    }

    private function ensureSpace(float $needed, ?array $repeatHeaderCols = null): void
    {
        if ($this->y - $needed < 52.0) {
            $this->newPage();
            if ($repeatHeaderCols !== null) {
                $this->tableHeader($repeatHeaderCols);
            }
        }
    }

    private function sectionTitle(string $title): void
    {
        $this->ensureSpace(34);
        $this->drawText(40, $this->y, $title, 12, true, '0.031 0.157 0.302');
        $this->y -= 5;
        $this->currentStream .= sprintf("0.000 0.710 0.561 RG 1.2 w 40 %.2F m 555 %.2F l S\n", $this->y, $this->y);
        $this->y -= 15;
    }

    private function lineText(string $text): void
    {
        $this->ensureSpace(16);
        $this->drawText(40, $this->y, $text, 9.5, false, '0.10 0.16 0.26');
        $this->y -= 15;
    }

    private function tableHeader(array $cols): void
    {
        $this->ensureSpace(24);
        $this->currentStream .= sprintf("0.91 0.95 0.97 rg 40 %.2F 515 18 re f\n", $this->y - 4);
        foreach ($cols as $col) {
            $this->drawText((float) $col['x'] + 2, $this->y + 1, $this->truncate($col['label'], (int) floor($col['w'] / 5.2)), 8.5, true, '0.031 0.157 0.302');
        }
        $this->y -= 18;
    }

    private function tableRow(array $cols, array $values): void
    {
        $this->ensureSpace(18, $cols);
        foreach ($cols as $idx => $col) {
            $maxChars = max(3, (int) floor(($col['w'] - 4) / 4.7));
            $val = $this->truncate((string) ($values[$idx] ?? ''), $maxChars);
            $this->drawText((float) $col['x'] + 2, $this->y, $val, 8.2, false, '0.10 0.16 0.26');
        }
        $this->y -= 4;
        $this->currentStream .= sprintf("0.89 0.92 0.95 RG 0.5 w 40 %.2F m 555 %.2F l S\n", $this->y, $this->y);
        $this->y -= 12;
    }

    private function drawText(float $x, float $y, string $text, float $size, bool $bold, string $rgb): void
    {
        $font = $bold ? 'F2' : 'F1';
        $encoded = $this->encodePdfText($text);
        $this->currentStream .= sprintf(
            "BT /%s %.1F Tf %s rg %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $size,
            $rgb,
            $x,
            $y,
            $encoded
        );
    }

    private function truncate(string $text, int $maxLen): string
    {
        $clean = preg_replace('/\s+/', ' ', trim($text)) ?? '';
        if (mb_strlen($clean) <= $maxLen) {
            return $clean;
        }
        return mb_substr($clean, 0, max(1, $maxLen - 2)) . '..';
    }

    private function encodePdfText(string $utf8): string
    {
        $win1252 = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $utf8);
        if ($win1252 === false) {
            $win1252 = preg_replace('/[^\x20-\x7E]/', '?', $utf8) ?? '';
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $win1252);
    }

    private function buildBinary(): string
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
            $this->currentStream = '';
        }

        $totalPages = count($this->pages);
        foreach ($this->pages as $idx => &$stream) {
            $footer = 'UniRide - Covoiturage universitaire   |   Page ' . ($idx + 1) . ' / ' . $totalPages;
            $stream .= "0.85 0.89 0.93 RG 0.6 w 40 36 m 555 36 l S\n";
            $stream .= sprintf(
                "BT /F1 8.0 Tf 0.36 0.42 0.50 rg 40 22 Td (%s) Tj ET\n",
                $this->encodePdfText($footer)
            );
        }
        unset($stream);

        // Objets PDF :
        // 1: Catalog, 2: Pages, 3: Font Helvetica, 4: Font Helvetica-Bold,
        // puis par page: (pageObj, contentObj)
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $pageRefs = [];
        $nextId = 5;

        foreach ($this->pages as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageRefs[] = $pageId . ' 0 R';

            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] "
                . "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageRefs) . "] /Count {$totalPages} >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
        return $pdf;
    }
}
