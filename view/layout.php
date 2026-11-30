<?php
/**
 * Layout principal : assemble les composants communs et injecte le contenu de la page.
 * Variables fournies par Controller::render() :
 *   $title, $currentPage, $content, $extraScripts, $utilisateur
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<main>
<?= $content ?>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
