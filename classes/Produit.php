<?php
// Entité Produit : attributs privés (encapsulation)
class Produit
{
    private ?int $id;
    private string $libelle;
    private float $prix;
    private int $quantite;
    private int $seuilAlerte;
    private ?int $categorieId;   // numéro de la catégorie (pour la base)
    private ?string $categorie;  // nom de la catégorie (pour l'affichage)

    public function __construct(
        ?int $id,
        string $libelle,
        float $prix,
        int $quantite,
        int $seuilAlerte,
        ?int $categorieId = null,
        ?string $categorie = null
    ) {
        $this->id = $id;
        $this->libelle = $libelle;
        // On passe par les setters pour valider prix et quantité
        $this->setPrix($prix);
        $this->setQuantite($quantite);
        $this->seuilAlerte = $seuilAlerte;
        $this->categorieId = $categorieId;
        $this->categorie = $categorie;
    }

    // ---------- Getters ----------
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function getSeuilAlerte(): int
    {
        return $this->seuilAlerte;
    }

    public function getCategorieId(): ?int
    {
        return $this->categorieId;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    // ---------- Setters (avec validation) ----------
    public function setLibelle(string $libelle): void
    {
        $this->libelle = $libelle;
    }

    public function setPrix(float $prix): void
    {
        if ($prix < 0) {
            throw new InvalidArgumentException('Le prix doit être positif.');
        }
        $this->prix = $prix;
    }

    public function setQuantite(int $quantite): void
    {
        if ($quantite < 0) {
            throw new InvalidArgumentException('La quantité doit être positive.');
        }
        $this->quantite = $quantite;
    }

    public function setSeuilAlerte(int $seuilAlerte): void
    {
        $this->seuilAlerte = $seuilAlerte;
    }

    public function setCategorieId(?int $categorieId): void
    {
        $this->categorieId = $categorieId;
    }

    // ---------- Méthodes métier ----------
    // Vrai si le stock est bas : quantité <= seuil d'alerte
    public function estEnAlerte(): bool
    {
        return $this->quantite <= $this->seuilAlerte;
    }

    // Appelée automatiquement quand on fait echo $produit
    public function __toString(): string
    {
        return $this->libelle . ' (' . $this->quantite . ' en stock, '
            . number_format($this->prix, 2) . ' DH)';
    }
}
