<?php
session_start();
require_once 'classes/StockManager.php';
require_once 'config/validation.php';

// Contrôle d'accès : connecté ET administrateur
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'ADMIN') {
    $_SESSION['erreur'] = "Accès réservé à l'administrateur.";
    header('Location: index.php');
    exit;
}

$erreurs = [];
$valeurs = ['libelle' => '', 'prix' => '', 'quantite' => '0',
            'seuil_alerte' => '5', 'categorie_id' => ''];
$categories = [];

try {
    $manager = new StockManager();
    $categories = $manager->getCategories();
} catch (PDOException $e) {
    $erreurs[] = 'Erreur technique : impossible de lire les catégories.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($erreurs)) {
    $ids = array_map('intval', array_column($categories, 'id'));
    [$valeurs, $erreurs] = validerProduit($_POST, $ids);

    if (empty($erreurs)) {
        try {
            $produit = new Produit(
                null,
                $valeurs['libelle'],
                (float) $valeurs['prix'],
                (int) $valeurs['quantite'],
                (int) $valeurs['seuil_alerte'],
                $valeurs['categorie_id'] === '' ? null : (int) $valeurs['categorie_id']
            );
            $manager->ajouterProduit($produit);

            $_SESSION['message'] = 'Produit ajouté avec succès.';
            header('Location: index.php');   // PRG
            exit;
        } catch (InvalidArgumentException $e) {
            $erreurs[] = $e->getMessage();
        } catch (PDOException $e) {
            $erreurs[] = "Erreur technique : le produit n'a pas été ajouté.";
        }
    }
}

$titre = 'Ajouter un produit';
$action = 'ajouter.php';
$libelleBouton = 'Ajouter';
include 'templates/header.php';
?>
<h1>Ajouter un produit</h1>
<?php include 'templates/form_produit.php'; ?>
<?php include 'templates/footer.php'; ?>
