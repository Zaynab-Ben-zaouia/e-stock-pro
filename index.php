<?php
session_start();
require_once 'classes/StockManager.php';

// Page protégée : il faut être connecté
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$estAdmin = $_SESSION['user']['role'] === 'ADMIN';

// Messages laissés par les autres pages (affichés une seule fois)
$message = $_SESSION['message'] ?? null;
$erreur = $_SESSION['erreur'] ?? null;
unset($_SESSION['message'], $_SESSION['erreur']);

// ---------- Lecture et validation des paramètres de l'URL (GET) ----------
$recherche = trim($_GET['recherche'] ?? '');

$categorieId = filter_input(INPUT_GET, 'categorie', FILTER_VALIDATE_INT);
if (!$categorieId || $categorieId <= 0) {
    $categorieId = null;
}

$alertesSeulement = ($_GET['alertes'] ?? '') === '1';

// Tri : on n'accepte que les colonnes de la liste blanche
$colonnesTri = ['libelle', 'categorie', 'prix', 'quantite', 'valeur'];
$tri = $_GET['tri'] ?? 'libelle';
if (!in_array($tri, $colonnesTri, true)) {
    $tri = 'libelle';
}
$ordre = ($_GET['ordre'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

// Filtres actifs : ils sont conservés dans les liens de tri
$filtres = [];
if ($recherche !== '') {
    $filtres['recherche'] = $recherche;
}
if ($categorieId !== null) {
    $filtres['categorie'] = $categorieId;
}
if ($alertesSeulement) {
    $filtres['alertes'] = 1;
}

// Lien d'un en-tête de colonne : un clic inverse le sens du tri
function lienTri(string $colonne, string $tri, string $ordre, array $filtres): string
{
    $nouvelOrdre = ($tri === $colonne && $ordre === 'asc') ? 'desc' : 'asc';
    return 'index.php?' . http_build_query(
        array_merge($filtres, ['tri' => $colonne, 'ordre' => $nouvelOrdre])
    );
}

// Petite flèche à côté de la colonne triée
function fleche(string $colonne, string $tri, string $ordre): string
{
    if ($tri !== $colonne) {
        return '';
    }
    return $ordre === 'asc' ? ' ▲' : ' ▼';
}

// ---------- Lecture des données ----------
$stats = ['valeur_totale' => 0, 'nb_references' => 0, 'nb_alertes' => 0];
$parCategorie = [];
$produits = [];
$categories = [];

try {
    $manager = new StockManager();
    $stats = $manager->getStatistiques();
    $parCategorie = $manager->getStatistiquesParCategorie();
    $categories = $manager->getCategories();
    $produits = $manager->getAllProduits($categorieId, $recherche, $tri, $ordre, $alertesSeulement);
} catch (PDOException $e) {
    $erreur = 'Erreur technique : impossible de lire les données.';
}

// Valeur des articles affichés dans le tableau
$totalAffiche = 0;
foreach ($produits as $p) {
    $totalAffiche += $p->getPrix() * $p->getQuantite();
}

// Plus grande valeur par catégorie : sert à dessiner les barres (100 % = la plus grande)
$maxValeur = 1;
foreach ($parCategorie as $ligne) {
    $maxValeur = max($maxValeur, (float) $ligne['valeur']);
}

$titre = 'Tableau de bord';
include 'templates/header.php';
?>
<h1>Tableau de bord</h1>
<p class="intro">Bonjour <?= e($_SESSION['user']['nom_complet']) ?>, voici l'état de votre boutique.</p>

<?php if ($message): ?><p class="succes"><?= e($message) ?></p><?php endif; ?>
<?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>

<!-- Les 3 indicateurs + la répartition par catégorie -->
<div class="haut">
    <div class="kpis">
        <div class="kpi">
            <span class="kpi-titre">Valeur du stock</span>
            <span class="valeur"><?= number_format($stats['valeur_totale'], 2, ',', ' ') ?> DH</span>
        </div>
        <div class="kpi">
            <span class="kpi-titre">Références</span>
            <span class="valeur"><?= (int) $stats['nb_references'] ?></span>
        </div>
        <div class="kpi kpi-alerte">
            <span class="kpi-titre">Produits en alerte</span>
            <span class="valeur"><?= (int) $stats['nb_alertes'] ?></span>
        </div>
    </div>

    <div class="panel">
        <h2>Valeur du stock par catégorie</h2>
        <?php foreach ($parCategorie as $ligne): ?>
            <?php $largeur = (int) round((float) $ligne['valeur'] / $maxValeur * 100); ?>
            <div class="cat-ligne">
                <span class="cat-nom"><?= e($ligne['categorie']) ?>
                    <small>(<?= (int) $ligne['nb_produits'] ?> articles)</small></span>
                <div class="barre"><span style="width: <?= $largeur ?>%"></span></div>
                <span class="cat-valeur"><?= number_format((float) $ligne['valeur'], 0, ',', ' ') ?> DH</span>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Recherche et filtres -->
<form method="get" action="index.php" class="filtres">
    <input type="text" name="recherche" placeholder="Rechercher un article"
           value="<?= e($recherche) ?>">
    <select name="categorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>"
                <?= $categorieId === (int) $cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['libelle']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label class="case">
        <input type="checkbox" name="alertes" value="1" <?= $alertesSeulement ? 'checked' : '' ?>>
        Alertes seulement
    </label>
    <input type="hidden" name="tri" value="<?= e($tri) ?>">
    <input type="hidden" name="ordre" value="<?= e($ordre) ?>">
    <button type="submit">Filtrer</button>
    <a href="index.php">Réinitialiser</a>
</form>

<div class="barre-actions">
    <a class="btn" href="export.php">Exporter l'inventaire en CSV</a>
    <?php if ($estAdmin): ?>
        <a class="btn" href="ajouter.php">Ajouter un article</a>
    <?php endif; ?>
</div>

<!-- Catalogue : les en-têtes sont cliquables pour trier -->
<div class="tableau-conteneur">
<table>
    <thead>
        <tr>
            <th><a class="tri" href="<?= e(lienTri('libelle', $tri, $ordre, $filtres)) ?>">Article<?= fleche('libelle', $tri, $ordre) ?></a></th>
            <th><a class="tri" href="<?= e(lienTri('categorie', $tri, $ordre, $filtres)) ?>">Catégorie<?= fleche('categorie', $tri, $ordre) ?></a></th>
            <th><a class="tri" href="<?= e(lienTri('prix', $tri, $ordre, $filtres)) ?>">Prix<?= fleche('prix', $tri, $ordre) ?></a></th>
            <th><a class="tri" href="<?= e(lienTri('quantite', $tri, $ordre, $filtres)) ?>">Stock<?= fleche('quantite', $tri, $ordre) ?></a></th>
            <th><a class="tri" href="<?= e(lienTri('valeur', $tri, $ordre, $filtres)) ?>">Valeur<?= fleche('valeur', $tri, $ordre) ?></a></th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($produits)): ?>
        <tr><td colspan="7" class="vide">Aucun article trouvé.</td></tr>
    <?php endif; ?>

    <?php foreach ($produits as $p): ?>
        <?php
        // Barre de stock : 100 % = trois fois le seuil d'alerte
        $seuil = max($p->getSeuilAlerte(), 1);
        $pourcentage = (int) min(100, round($p->getQuantite() / ($seuil * 3) * 100));
        ?>
        <tr class="<?= $p->estEnAlerte() ? 'alerte' : '' ?>">
            <td class="nom"><?= e($p->getLibelle()) ?></td>
            <td><span class="etiquette"><?= e($p->getCategorie() ?? '-') ?></span></td>
            <td><?= number_format($p->getPrix(), 2, ',', ' ') ?> DH</td>
            <td>
                <strong><?= $p->getQuantite() ?></strong>
                <small>(seuil <?= $p->getSeuilAlerte() ?>)</small>
                <div class="barre petite <?= $p->estEnAlerte() ? 'barre-alerte' : '' ?>">
                    <span style="width: <?= $pourcentage ?>%"></span>
                </div>
            </td>
            <td><?= number_format($p->getPrix() * $p->getQuantite(), 2, ',', ' ') ?> DH</td>
            <td>
                <?php if ($p->estEnAlerte()): ?>
                    <span class="badge badge-alerte">ALERTE STOCK</span>
                <?php else: ?>
                    <span class="badge badge-ok">EN STOCK</span>
                <?php endif; ?>
            </td>
            <td class="actions">
                <!-- Ajustement rapide du stock : POST vers ajuster.php -->
                <form method="post" action="ajuster.php" class="inline">
                    <input type="hidden" name="id" value="<?= $p->getId() ?>">
                    <input type="hidden" name="delta" value="1">
                    <button class="rond" type="submit" title="Ajouter 1">+</button>
                </form>
                <form method="post" action="ajuster.php" class="inline">
                    <input type="hidden" name="id" value="<?= $p->getId() ?>">
                    <input type="hidden" name="delta" value="-1">
                    <button class="rond" type="submit" title="Retirer 1">−</button>
                </form>

                <a class="btn btn-petit btn-vendre" href="vendre.php?id=<?= $p->getId() ?>">Vendre</a>

                <?php if ($estAdmin): ?>
                    <a class="btn btn-petit" href="modifier.php?id=<?= $p->getId() ?>">Modifier</a>
                    <form method="post" action="supprimer.php" class="inline"
                          onsubmit="return confirm('Supprimer cet article ?');">
                        <input type="hidden" name="id" value="<?= $p->getId() ?>">
                        <button class="btn-petit btn-danger" type="submit">Supprimer</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4"><?= count($produits) ?> article(s) affiché(s)</td>
            <td colspan="3"><strong><?= number_format($totalAffiche, 2, ',', ' ') ?> DH</strong></td>
        </tr>
    </tfoot>
</table>
</div>
<?php include 'templates/footer.php'; ?>
