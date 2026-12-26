<?php
/** views/pdf.php : rapport PDF (offres, comptes fidélité, statistiques) */
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

$t = fn($v) => mb_convert_encoding((string) $v, 'Windows-1252', 'UTF-8');

$pdf = new FPDF();
$pdf->AddPage();

$titre = function (string $texte) use ($pdf, $t) {
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 13);
    $pdf->SetTextColor(8, 40, 77);
    $pdf->Cell(0, 9, $t($texte), 0, 1);
};

$tableau = function (array $entetes, array $largeurs, array $lignes) use ($pdf, $t) {
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(0, 181, 143);
    $pdf->SetTextColor(255, 255, 255);
    foreach ($entetes as $i => $e) {
        $pdf->Cell($largeurs[$i], 8, $t($e), 1, 0, 'C', true);
    }
    $pdf->Ln();
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(11, 19, 43);
    foreach ($lignes as $ligne) {
        foreach ($ligne as $i => $v) {
            $texte = $t($v);
            while ($pdf->GetStringWidth($texte) > $largeurs[$i] - 2) { // évite le débordement
                $texte = substr($texte, 0, -1);
            }
            $pdf->Cell($largeurs[$i], 7, $texte, 1);
        }
        $pdf->Ln();
    }
};

$pdf->SetFont('Arial', 'B', 18);
$pdf->SetTextColor(8, 40, 77);
$pdf->Cell(0, 10, $t('UniRide - Offres & Fidélité'), 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, $t('Rapport généré le ' . date('d/m/Y H:i')), 0, 1);

$titre('Statistiques générales');
$tableau(['Offres actives', 'Utilisations', 'Comptes fidélité', 'Points distribués'], [47, 47, 47, 47], [array_values($stats)]);

$titre('Liste des offres');
$tableau(
    ['Code', 'Description', 'Réduction', 'Expire le', 'Utilisations', 'Statut'],
    [32, 58, 22, 26, 24, 26],
    array_map(fn($o) => [
        $o->getCode(), $o->getDescription(), $o->getPourcentage() . ' %', $o->getDateExpiration(),
        $o->getNbUtilisations() . ' / ' . ($o->getMaxUtilisations() ?? 'illimité'), $o->getStatutAffiche(),
    ], $offres)
);

$titre('Comptes fidélité');
$tableau(
    ['Utilisateur', 'Email', 'Points', 'Niveau'],
    [60, 78, 25, 25],
    array_map(fn($c) => [$c->getPrenom() . ' ' . $c->getNom(), $c->getEmail(), $c->getPoints(), $c->getNiveau()], $comptes)
);

$titre('Comptes par niveau');
$tableau(['Bronze', 'Argent', 'Or'], [40, 40, 40], [array_values($niveaux)]);

$pdf->Output('D', 'uniride_rapport.pdf');
