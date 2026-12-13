<?php
// Variable optionnelle définie par la page avant l'inclusion
$titre = $titre ?? 'E-Stock Pro';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> — E-Stock Pro</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="barre">
    <a href="index.php" class="logo">📦 E-Stock Pro</a>

    <?php if (isset($_SESSION['user'])): ?>
        <nav>
            <span class="utilisateur">
                <?= e($_SESSION['user']['prenom']) ?> <?= e($_SESSION['user']['nom']) ?>
                <small>(<?= e($_SESSION['user']['role']) ?>)</small>
            </span>
            <a href="logout.php" class="btn btn-sortie">Déconnexion</a>
        </nav>
    <?php endif; ?>
</header>
<main class="container">