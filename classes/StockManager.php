<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Produit.php';
require_once __DIR__ . '/Utilisateur.php';

// DAO : toutes les requêtes SQL du projet sont ici
class StockManager
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = ConnexionBDD::getInstance();
    }

    // Transforme une ligne de la base en objet Produit
    private function hydrater(array $ligne): Produit
    {
        return new Produit(
            (int) $ligne['id'],
            $ligne['libelle'],
            (float) $ligne['prix'],
            (int) $ligne['quantite'],
            (int) $ligne['seuil_alerte'],
            $ligne['categorie_id'] !== null ? (int) $ligne['categorie_id'] : null,
            $ligne['categorie']
        );
    }

    // Liste des produits, avec filtre par catégorie et recherche par libellé
    public function getAllProduits(
        ?int $categorieId = null,
        ?string $recherche = null,
        string $tri = 'libelle',
        string $ordre = 'asc',
        bool $alertesSeulement = false
    ): array
    {
        $sql = 'SELECT p.*, c.libelle AS categorie
                FROM produits p
                LEFT JOIN categories c ON c.id = p.categorie_id
                WHERE 1 = 1';

        if ($categorieId !== null) {
            $sql .= ' AND p.categorie_id = :categorie_id';
        }
        if ($recherche !== null && $recherche !== '') {
            $sql .= ' AND p.libelle LIKE :recherche';
        }
        if ($alertesSeulement) {
            $sql .= ' AND p.quantite <= p.seuil_alerte';
        }

        // Un nom de colonne ne peut pas être un paramètre (:xxx) :
        // on utilise donc une LISTE BLANCHE de colonnes autorisées
        $colonnes = [
            'libelle'   => 'p.libelle',
            'categorie' => 'c.libelle',
            'prix'      => 'p.prix',
            'quantite'  => 'p.quantite',
            'valeur'    => '(p.prix * p.quantite)',
        ];
        $colonneTri = $colonnes[$tri] ?? 'p.libelle';
        $sens = strtolower($ordre) === 'desc' ? 'DESC' : 'ASC';
        $sql .= ' ORDER BY ' . $colonneTri . ' ' . $sens . ', p.libelle';

        $stmt = $this->pdo->prepare($sql);
        if ($categorieId !== null) {
            $stmt->bindValue(':categorie_id', $categorieId, PDO::PARAM_INT);
        }
        if ($recherche !== null && $recherche !== '') {
            $stmt->bindValue(':recherche', '%' . $recherche . '%', PDO::PARAM_STR);
        }
        $stmt->execute();

        $produits = [];
        foreach ($stmt->fetchAll() as $ligne) {
            $produits[] = $this->hydrater($ligne);
        }
        return $produits;
    }

    // Un seul produit (pour la page de modification)
    public function getProduitById(int $id): ?Produit
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.libelle AS categorie
             FROM produits p
             LEFT JOIN categories c ON c.id = p.categorie_id
             WHERE p.id = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();
        return $ligne ? $this->hydrater($ligne) : null;
    }

    // Les 3 indicateurs du tableau de bord
    public function getStatistiques(): array
    {
        // Ces requêtes ne contiennent aucune donnée utilisateur : query() suffit
        $valeur = $this->pdo
            ->query('SELECT COALESCE(SUM(prix * quantite), 0) FROM produits')
            ->fetchColumn();
        $nbRefs = $this->pdo
            ->query('SELECT COUNT(*) FROM produits')
            ->fetchColumn();
        $nbAlertes = $this->pdo
            ->query('SELECT COUNT(*) FROM produits WHERE quantite <= seuil_alerte')
            ->fetchColumn();

        return [
            'valeur_totale' => (float) $valeur,
            'nb_references' => (int) $nbRefs,
            'nb_alertes'    => (int) $nbAlertes,
        ];
    }

    // Valeur du stock et nombre d'articles pour chaque catégorie
    public function getStatistiquesParCategorie(): array
    {
        return $this->pdo->query(
            "SELECT c.libelle AS categorie,
                    COUNT(p.id) AS nb_produits,
                    COALESCE(SUM(p.prix * p.quantite), 0) AS valeur
             FROM categories c
             LEFT JOIN produits p ON p.categorie_id = c.id
             GROUP BY c.id, c.libelle
             ORDER BY valeur DESC"
        )->fetchAll();
    }

    // ---------- VENTES ----------

    // Enregistre une vente : le stock baisse ET la vente est notée.
    // Une TRANSACTION garantit que les deux se font ensemble, ou aucun des deux.
    public function enregistrerVente(int $idProduit, int $quantite, int $idUtilisateur): bool
    {
        try {
            $this->pdo->beginTransaction();

            // FOR UPDATE verrouille la ligne : deux ventes simultanées ne se mélangent pas
            $stmt = $this->pdo->prepare(
                'SELECT libelle, prix, quantite FROM produits WHERE id = :id FOR UPDATE'
            );
            $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);
            $stmt->execute();
            $produit = $stmt->fetch();

            if (!$produit) {
                throw new RuntimeException('Article introuvable.');
            }
            if ($produit['quantite'] < $quantite) {
                throw new RuntimeException(
                    'Stock insuffisant : il reste ' . $produit['quantite'] . ' article(s).'
                );
            }

            // 1) le stock baisse
            $stmt = $this->pdo->prepare(
                'UPDATE produits SET quantite = quantite - :quantite WHERE id = :id'
            );
            $stmt->bindValue(':quantite', $quantite, PDO::PARAM_INT);
            $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);
            $stmt->execute();

            // 2) la vente est enregistrée (avec le prix du moment)
            $stmt = $this->pdo->prepare(
                'INSERT INTO ventes (produit_id, libelle_produit, utilisateur_id, quantite, prix_unitaire)
                 VALUES (:produit_id, :libelle, :utilisateur_id, :quantite, :prix)'
            );
            $stmt->bindValue(':produit_id', $idProduit, PDO::PARAM_INT);
            $stmt->bindValue(':libelle', $produit['libelle'], PDO::PARAM_STR);
            $stmt->bindValue(':utilisateur_id', $idUtilisateur, PDO::PARAM_INT);
            $stmt->bindValue(':quantite', $quantite, PDO::PARAM_INT);
            $stmt->bindValue(':prix', $produit['prix'], PDO::PARAM_STR);
            $stmt->execute();

            $this->pdo->commit();   // tout a réussi : on valide
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();   // un problème : on annule tout
            }
            throw $e;
        }
    }

    // Chiffre d'affaires du jour, du mois, et articles vendus ce mois
    public function getStatistiquesVentes(): array
    {
        $jour = $this->pdo->query(
            'SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
             FROM ventes WHERE DATE(date_vente) = CURDATE()'
        )->fetchColumn();

        $mois = $this->pdo->query(
            'SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
             FROM ventes
             WHERE YEAR(date_vente) = YEAR(CURDATE()) AND MONTH(date_vente) = MONTH(CURDATE())'
        )->fetchColumn();

        $articles = $this->pdo->query(
            'SELECT COALESCE(SUM(quantite), 0)
             FROM ventes
             WHERE YEAR(date_vente) = YEAR(CURDATE()) AND MONTH(date_vente) = MONTH(CURDATE())'
        )->fetchColumn();

        return [
            'ca_jour'         => (float) $jour,
            'ca_mois'         => (float) $mois,
            'articles_mois'   => (int) $articles,
        ];
    }

    // Les articles les plus vendus
    public function getMeilleuresVentes(int $limite = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT libelle_produit,
                    SUM(quantite) AS total_quantite,
                    SUM(quantite * prix_unitaire) AS chiffre_affaires
             FROM ventes
             GROUP BY libelle_produit
             ORDER BY total_quantite DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Les dernières ventes, avec le nom de la vendeuse
    public function getDernieresVentes(int $limite = 20): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT v.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur
             FROM ventes v
             LEFT JOIN utilisateurs u ON u.id = v.utilisateur_id
             ORDER BY v.date_vente DESC, v.id DESC
             LIMIT :limite"
        );
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Liste des catégories (pour le filtre et les formulaires)
    public function getCategories(): array
    {
        return $this->pdo
            ->query('SELECT id, libelle FROM categories ORDER BY libelle')
            ->fetchAll();
    }

    public function ajouterProduit(Produit $p): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id)
             VALUES (:libelle, :prix, :quantite, :seuil, :categorie_id)'
        );
        $stmt->bindValue(':libelle', $p->getLibelle(), PDO::PARAM_STR);
        $stmt->bindValue(':prix', (string) $p->getPrix(), PDO::PARAM_STR);
        $stmt->bindValue(':quantite', $p->getQuantite(), PDO::PARAM_INT);
        $stmt->bindValue(':seuil', $p->getSeuilAlerte(), PDO::PARAM_INT);
        $stmt->bindValue(':categorie_id', $p->getCategorieId(), PDO::PARAM_INT);
        return $stmt->execute();
    }

    // À réserver à l'ADMIN (le contrôle du rôle se fait dans la page)
    public function modifierProduit(Produit $p): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE produits
             SET libelle = :libelle, prix = :prix, quantite = :quantite,
                 seuil_alerte = :seuil, categorie_id = :categorie_id
             WHERE id = :id'
        );
        $stmt->bindValue(':libelle', $p->getLibelle(), PDO::PARAM_STR);
        $stmt->bindValue(':prix', (string) $p->getPrix(), PDO::PARAM_STR);
        $stmt->bindValue(':quantite', $p->getQuantite(), PDO::PARAM_INT);
        $stmt->bindValue(':seuil', $p->getSeuilAlerte(), PDO::PARAM_INT);
        $stmt->bindValue(':categorie_id', $p->getCategorieId(), PDO::PARAM_INT);
        $stmt->bindValue(':id', $p->getId(), PDO::PARAM_INT);
        return $stmt->execute();
    }

    // Incrémente (+1) ou décrémente (-1) le stock, sans jamais descendre sous 0
    public function modifierQuantite(int $idProduit, int $delta): bool
    {
        // Avec les vraies requêtes préparées, un même nom ne peut pas
        // être utilisé deux fois : d'où :delta1 et :delta2
        $stmt = $this->pdo->prepare(
            'UPDATE produits
             SET quantite = quantite + :delta1
             WHERE id = :id AND quantite + :delta2 >= 0'
        );
        $stmt->bindValue(':delta1', $delta, PDO::PARAM_INT);
        $stmt->bindValue(':delta2', $delta, PDO::PARAM_INT);
        $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    // À réserver à l'ADMIN
    public function supprimerProduit(int $idProduit): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM produits WHERE id = :id');
        $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // Cherche un utilisateur par son email (pour la connexion)
    public function getUtilisateurByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE email = :email');
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        $ligne = $stmt->fetch();
        if (!$ligne) {
            return null;
        }
        return new Utilisateur(
            (int) $ligne['id'],
            $ligne['nom'],
            $ligne['prenom'],
            $ligne['email'],
            $ligne['mot_de_passe'],
            $ligne['role']
        );
    }

    // Envoie le fichier CSV au navigateur (rien ne doit être affiché avant)
    public function exporterStockCSV(string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $sortie = fopen('php://output', 'w');
        // BOM UTF-8 : pour qu'Excel affiche bien les accents
        fwrite($sortie, "\xEF\xBB\xBF");
        fputcsv($sortie, ['ID', 'Libelle', 'Prix', 'Quantite', 'Statut', 'Categorie'], ';');

        foreach ($this->getAllProduits() as $p) {
            fputcsv($sortie, [
                $p->getId(),
                $p->getLibelle(),
                $p->getPrix(),
                $p->getQuantite(),
                $p->estEnAlerte() ? 'ALERTE STOCK' : 'EN STOCK',
                $p->getCategorie() ?? '',
            ], ';');
        }
        fclose($sortie);
    }
}
