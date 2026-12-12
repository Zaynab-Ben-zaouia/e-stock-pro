<?php
// Validation côté serveur du formulaire produit (utilisée par ajouter.php et modifier.php)
// Retourne [ valeurs nettoyées, tableau des erreurs ]
function validerProduit(array $data, array $idsCategories): array
{
    $valeurs = [
        'libelle'      => trim($data['libelle'] ?? ''),
        // On accepte la virgule décimale : 12,5 devient 12.5
        'prix'         => trim(str_replace(',', '.', $data['prix'] ?? '')),
        'quantite'     => trim($data['quantite'] ?? ''),
        'seuil_alerte' => trim($data['seuil_alerte'] ?? ''),
        'categorie_id' => trim($data['categorie_id'] ?? ''),
    ];
    $erreurs = [];

    if ($valeurs['libelle'] === '' || mb_strlen($valeurs['libelle']) > 100) {
        $erreurs[] = 'Le libellé est obligatoire (100 caractères maximum).';
    }

    $prix = filter_var($valeurs['prix'], FILTER_VALIDATE_FLOAT);
    if ($prix === false || $prix < 0) {
        $erreurs[] = 'Le prix doit être un nombre positif.';
    }

    $positif = ['options' => ['min_range' => 0]];
    if (filter_var($valeurs['quantite'], FILTER_VALIDATE_INT, $positif) === false) {
        $erreurs[] = 'La quantité doit être un entier positif ou nul.';
    }
    if (filter_var($valeurs['seuil_alerte'], FILTER_VALIDATE_INT, $positif) === false) {
        $erreurs[] = "Le seuil d'alerte doit être un entier positif ou nul.";
    }

    // La catégorie est facultative, mais si elle est donnée elle doit exister
    if ($valeurs['categorie_id'] !== ''
        && (!ctype_digit($valeurs['categorie_id'])
            || !in_array((int) $valeurs['categorie_id'], $idsCategories, true))) {
        $erreurs[] = 'Catégorie invalide.';
    }

    return [$valeurs, $erreurs];
}
