<?php
session_start();
require_once 'classes/StockManager.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'ADMIN') {
    $_SESSION['erreur'] = "Accès réservé à l'administrateur.";
    header('Location: index.php');
    exit;
}

// Suppression uniquement par POST (jamais par un simple lien)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!$id) {
        $_SESSION['erreur'] = 'Produit invalide.';
    } else {
        try {
            $manager = new StockManager();
            $manager->supprimerProduit($id);
            $_SESSION['message'] = 'Produit supprimé.';
        } catch (PDOException $e) {
            $_SESSION['erreur'] = 'Erreur technique : suppression impossible.';
        }
    }
}

header('Location: index.php');   // PRG
exit;
