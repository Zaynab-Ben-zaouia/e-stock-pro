<?php
require_once __DIR__ . '/Personne.php';

// Classe fille : hérite de Personne
class Utilisateur extends Personne
{
    private int $id;
    private string $motDePasse; // contient le hash, jamais le mot de passe en clair
    private string $role;       // 'ADMIN' ou 'GESTIONNAIRE'

    public function __construct(
        int $id,
        string $nom,
        string $prenom,
        string $email,
        string $motDePasse,
        string $role
    ) {
        // On appelle le constructeur du parent pour nom, prénom, email
        parent::__construct($nom, $prenom, $email);
        $this->id = $id;
        $this->motDePasse = $motDePasse;
        $this->role = $role;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function estAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    // Compare le mot de passe saisi avec le hash de la base
    public function verifierMotDePasse(string $motDePasseSaisi): bool
    {
        return password_verify($motDePasseSaisi, $this->motDePasse);
    }
}
