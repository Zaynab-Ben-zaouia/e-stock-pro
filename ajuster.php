<?php
session_start();
require_once 'classes/StockManager.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Cette page ne répond qu'aux envois de formulaire (POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$delta = filter_input(INPUT_POST, 'delta', FILTER_VALIDATE_INT);

// Validation : un id valide, et seulement +1 ou -1
if (!$id || !in_array($delta, [1, -1], true)) {
    $_SESSION['erreur'] = 'Demande invalide.';
} else {
    try {
        $manager = new StockManager();
        if (!$manager->modifierQuantite($id, $delta)) {
            $_SESSION['erreur'] = 'Impossible : produit introuvable ou stock déjà à 0.';
        }
    } catch (PDOException $e) {
        $_SESSION['erreur'] = 'Erreur technique lors de la mise à jour.';
    }
}

// Post / Redirect / Get : évite de refaire l'action avec F5
header('Location: index.php');
exit;
