<?php
// Petites fonctions d'affichage utilisées dans les vues
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function dateFr($s) { return $s ? date('d/m/Y à H:i', strtotime($s)) : ''; }
function prixFr($p) { return rtrim(rtrim(number_format((float)$p, 2, ',', ''), '0'), ',') . ' DT'; }
// Classe CSS "actif" pour le lien de la page courante (navbar)
function navActive($page, $currentPage) { return $page === $currentPage ? 'actif' : ''; }
