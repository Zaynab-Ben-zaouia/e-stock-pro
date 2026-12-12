<?php
session_start();
require_once 'classes/StockManager.php';
require_once 'config/validation.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'ADMIN') {
    $_SESSION['erreur'] = "Accès réservé à l'administrateur.";
    header('Location: index.php');
    exit;
}

// L'id du produit vient de l'URL : modifier.php?id=3
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['erreur'] = 'Produit invalide.';
    header('Location: index.php');
    exit;
}

$erreurs = [];
$categories = [];

try {
    $manager = new StockManager();
    $categories = $manager->getCategories();
    $produit = $manager->getProduitById($id);
} catch (PDOException $e) {
    $_SESSION['erreur'] = 'Erreur technique : impossible de lire le produit.';
    header('Location: index.php');
    exit;
}

if ($produit === null) {
    $_SESSION['erreur'] = 'Produit introuvable.';
    header('Location: index.php');
    exit;
}

// Valeurs affichées au départ : celles du produit
$valeurs = [
    'libelle'      => $produit->getLibelle(),
    'prix'         => (string) $produit->getPrix(),
    'quantite'     => (string) $produit->getQuantite(),
    'seuil_alerte' => (string) $produit->getSeuilAlerte(),
    'categorie_id' => $produit->getCategorieId() === null ? '' : (string) $produit->getCategorieId(),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = array_map('intval', array_column($categories, 'id'));
    [$valeurs, $erreurs] = validerProduit($_POST, $ids);

    if (empty($erreurs)) {
        try {
            $modifie = new Produit(
                $id,
                $valeurs['libelle'],
                (float) $valeurs['prix'],
                (int) $valeurs['quantite'],
                (int) $valeurs['seuil_alerte'],
                $valeurs['categorie_id'] === '' ? null : (int) $valeurs['categorie_id']
            );
            $manager->modifierProduit($modifie);

            $_SESSION['message'] = 'Produit modifié avec succès.';
            header('Location: index.php');   // PRG
            exit;
        } catch (InvalidArgumentException $e) {
            $erreurs[] = $e->getMessage();
        } catch (PDOException $e) {
            $erreurs[] = "Erreur technique : le produit n'a pas été modifié.";
        }
    }
}

$titre = 'Modifier un produit';
$action = 'modifier.php?id=' . $id;
$libelleBouton = 'Enregistrer';
include 'templates/header.php';
?>
<h1>Modifier un produit</h1>
<?php include 'templates/form_produit.php'; ?>
<?php include 'templates/footer.php'; ?>
