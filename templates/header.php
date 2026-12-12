<?php
// Variable attendue : $titre (titre de la page)
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Maison de Femme') ?> - Maison de Femme</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php if (isset($_SESSION['user'])): ?>
    <header class="navbar">
        <a class="brand" href="index.php">
            Maison de Femme
            <small>Gestion de stock</small>
        </a>
        <nav class="liens">
            <a href="index.php">Stock</a>
            <a href="ventes.php">Ventes</a>
        </nav>
        <div class="user">
            <span class="pastille"><?= e($_SESSION['user']['nom_complet']) ?>
                · <?= e($_SESSION['user']['role']) ?></span>
            <a href="logout.php">Déconnexion</a>
        </div>
    </header>
<?php endif; ?>
<main class="container">
