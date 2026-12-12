<?php
session_start();
require_once 'classes/StockManager.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$message = $_SESSION['message'] ?? null;
$erreur = $_SESSION['erreur'] ?? null;
unset($_SESSION['message'], $_SESSION['erreur']);

$stats = ['ca_jour' => 0, 'ca_mois' => 0, 'articles_mois' => 0];
$meilleures = [];
$ventes = [];

try {
    $manager = new StockManager();
    $stats = $manager->getStatistiquesVentes();
    $meilleures = $manager->getMeilleuresVentes(5);
    $ventes = $manager->getDernieresVentes(20);
} catch (PDOException $e) {
    $erreur = "Erreur technique : impossible de lire les ventes. La table 'ventes' est-elle créée ?";
}

$titre = 'Ventes';
include 'templates/header.php';
?>
<h1>Ventes</h1>
<p class="intro">Le chiffre d'affaires et l'historique de la boutique.</p>

<?php if ($message): ?><p class="succes"><?= e($message) ?></p><?php endif; ?>
<?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>

<div class="kpis-3">
    <div class="kpi">
        <span class="kpi-titre">Chiffre d'affaires du jour</span>
        <span class="valeur"><?= number_format($stats['ca_jour'], 2, ',', ' ') ?> DH</span>
    </div>
    <div class="kpi">
        <span class="kpi-titre">Chiffre d'affaires du mois</span>
        <span class="valeur"><?= number_format($stats['ca_mois'], 2, ',', ' ') ?> DH</span>
    </div>
    <div class="kpi">
        <span class="kpi-titre">Articles vendus ce mois</span>
        <span class="valeur"><?= (int) $stats['articles_mois'] ?></span>
    </div>
</div>

<div class="deux-colonnes">
    <div class="panel">
        <h2>Articles les plus vendus</h2>
        <?php if (empty($meilleures)): ?>
            <p>Aucune vente pour le moment.</p>
        <?php endif; ?>
        <?php foreach ($meilleures as $rang => $ligne): ?>
            <p>
                <strong><?= $rang + 1 ?>.</strong>
                <?= e($ligne['libelle_produit']) ?><br>
                <small><?= (int) $ligne['total_quantite'] ?> vendu(s) ·
                    <?= number_format((float) $ligne['chiffre_affaires'], 2, ',', ' ') ?> DH</small>
            </p>
        <?php endforeach; ?>
    </div>

    <div class="tableau-conteneur">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Article</th>
                    <th>Qté</th>
                    <th>Prix unitaire</th>
                    <th>Total</th>
                    <th>Vendeuse</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ventes)): ?>
                <tr><td colspan="6" class="vide">Aucune vente enregistrée.</td></tr>
            <?php endif; ?>
            <?php foreach ($ventes as $v): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($v['date_vente']))) ?></td>
                    <td class="nom"><?= e($v['libelle_produit']) ?></td>
                    <td><?= (int) $v['quantite'] ?></td>
                    <td><?= number_format((float) $v['prix_unitaire'], 2, ',', ' ') ?> DH</td>
                    <td><strong><?= number_format($v['quantite'] * $v['prix_unitaire'], 2, ',', ' ') ?> DH</strong></td>
                    <td><?= e($v['vendeur'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'templates/footer.php'; ?>
