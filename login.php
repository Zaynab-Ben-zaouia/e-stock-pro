<?php
session_start();
require_once 'classes/StockManager.php';

// Déjà connecté : on va directement au tableau de bord
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$erreurs = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    // Validation côté serveur
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Veuillez saisir un email valide.';
    }
    if ($motDePasse === '') {
        $erreurs[] = 'Veuillez saisir le mot de passe.';
    }

    if (empty($erreurs)) {
        try {
            $manager = new StockManager();
            $utilisateur = $manager->getUtilisateurByEmail($email);

            if ($utilisateur !== null && $utilisateur->verifierMotDePasse($motDePasse)) {
                // Nouvel identifiant de session : protège contre le vol de session
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'         => $utilisateur->getId(),
                    'nom_complet' => $utilisateur->getNomComplet(),
                    'role'       => $utilisateur->getRole(),
                ];
                header('Location: index.php');
                exit;
            }
            // Même message si l'email ou le mot de passe est faux
            $erreurs[] = 'Email ou mot de passe incorrect.';
        } catch (PDOException $e) {
            $erreurs[] = 'Erreur technique, veuillez réessayer plus tard.';
        }
    }
}

$titre = 'Connexion';
include 'templates/header.php';
?>
<div class="login-box">
    <h1>Maison de Femme</h1>
    <p class="sous-titre">Connectez-vous à votre espace de gestion de stock.</p>

    <?php foreach ($erreurs as $erreur): ?>
        <p class="erreur"><?= e($erreur) ?></p>
    <?php endforeach; ?>

    <form method="post" action="login.php">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <button type="submit">Se connecter</button>
    </form>
</div>
<?php include 'templates/footer.php'; ?>
