<?php
// Formulaire partagé par ajouter.php et modifier.php
// Variables attendues : $valeurs, $categories, $erreurs, $action, $libelleBouton
?>
<div class="formulaire">
    <?php foreach ($erreurs as $erreur): ?>
        <p class="erreur"><?= e($erreur) ?></p>
    <?php endforeach; ?>

    <form method="post" action="<?= e($action) ?>">
        <label for="libelle">Libellé</label>
        <input type="text" id="libelle" name="libelle" maxlength="100" required
               value="<?= e($valeurs['libelle']) ?>">

        <label for="prix">Prix (DH)</label>
        <input type="number" id="prix" name="prix" min="0" step="0.01" required
               value="<?= e($valeurs['prix']) ?>">

        <label for="quantite">Quantité</label>
        <input type="number" id="quantite" name="quantite" min="0" step="1" required
               value="<?= e($valeurs['quantite']) ?>">

        <label for="seuil_alerte">Seuil d'alerte</label>
        <input type="number" id="seuil_alerte" name="seuil_alerte" min="0" step="1" required
               value="<?= e($valeurs['seuil_alerte']) ?>">

        <label for="categorie_id">Catégorie</label>
        <select id="categorie_id" name="categorie_id">
            <option value="">Aucune</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>"
                    <?= (string) $cat['id'] === $valeurs['categorie_id'] ? 'selected' : '' ?>>
                    <?= e($cat['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit"><?= e($libelleBouton) ?></button>
        <a class="lien-retour" href="index.php">Annuler</a>
    </form>
</div>
