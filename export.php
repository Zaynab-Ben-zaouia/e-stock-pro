<?php
session_start();
require_once 'classes/StockManager.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Aucun affichage avant : les en-têtes HTTP sont envoyés dans exporterStockCSV()
$manager = new StockManager();
$manager->exporterStockCSV('inventaire_' . date('Y-m-d') . '.csv');
exit;
