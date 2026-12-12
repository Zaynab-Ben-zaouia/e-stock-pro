<?php
session_start();
require_once 'classes/StockManager.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// L'id de l'article vient de l'URL : vendre.php?id=3
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['erreur'] = 'Article invalide.';
    header('Location: index.php');
    exit;
}

try {
    $manager = new StockManager();
    $produit = $manager->getProduitById($id);
} catch (PDOException $e) {
    $_SESSION['erreur'] = 'Erreur technique : impossible de lire cet article.';
    header('Location: index.php');
    exit;
}

if ($produit === null) {
    $_SESSION['erreur'] = 'Article introuvable.';
    header('Location: index.php');
    exit;
}

$erreurs = [];
$quantite = '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantite = trim($_POST['quantite'] ?? '');

    // Validation côté serveur : entier supérieur ou égal à 1
    $q = filter_var($quantite, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($q === false) {
        $erreurs[] = 'La quantité doit être un entier supérieur ou égal à 1.';
    } elseif ($q > $produit->getQuantite()) {
        $erreurs[] = 'Stock insuffisant : il reste ' . $produit->getQuantite() . ' article(s).';
    }

    if (empty($erreurs)) {
        try {
            $manager->enregistrerVente($id, $q, (int) $_SESSION['user']['id']);

            $total = $q * $produit->getPrix();
            $_SESSION['message'] = 'Vente enregistrée : ' . $q . ' × ' . $produit->getLibelle()
                . ' = ' . number_format($total, 2, ',', ' ') . ' DH';
            header('Location: ventes.php');   // PRG
            exit;
        } catch (RuntimeException $e) {
            $erreurs[] = $e->getMessage();
        } catch (PDOException $e) {
            $erreurs[] = "Erreur technique : la vente n'a pas été enregistrée.";
        }
    }
}

$titre = 'Vendre un article';
include 'templates/header.php';
?>
<h1>Vendre un article</h1>

<div class="formulaire">
    <div class="info-produit">
        <p><strong><?= e($produit->getLibelle()) ?></strong></p>
        <p>Prix : <?= number_format($produit->getPrix(), 2, ',', ' ') ?> DH</p>
        <p>En stock : <?= $produit->getQuantite() ?></p>
    </div>

    <?php foreach ($erreurs as $erreur): ?>
        <p class="erreur"><?= e($erreur) ?></p>
    <?php endforeach; ?>

    <?php if ($produit->getQuantite() === 0): ?>
        <p class="erreur">Cet article est en rupture de stock.</p>
        <a href="index.php">Retour au stock</a>
    <?php else: ?>
        <form method="post" action="vendre.php?id=<?= $produit->getId() ?>">
            <label for="quantite">Quantité vendue</label>
            <input type="number" id="quantite" name="quantite" min="1"
                   max="<?= $produit->getQuantite() ?>" step="1" required
                   value="<?= e($quantite) ?>">
            <button type="submit">Enregistrer la vente</button>
            <a class="lien-retour" href="index.php">Annuler</a>
        </form>
    <?php endif; ?>
</div>
<?php include 'templates/footer.php'; ?>
