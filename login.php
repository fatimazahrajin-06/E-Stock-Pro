<?php
// SESSION 
session_set_cookie_params(
    ['httponly' => true, // JavaScript ne peut pas lire le cookie
    'samesite' => 'Lax']); // le navigateur n'envoie pas le cookie lors d'une requête POST venant d'un autre site
session_start(); // reprend la session

require_once 'config/database.php';      
require_once 'classes/StockManager.php'; 


if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$erreurs = [];
$email   = '';   // pour réafficher l'e-mail saisi en cas d'erreur

// TRAITEMENT DU FORMULAIRE 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';   // pas de trim : un espace peut faire partie du mot de passe

    // Validation côté serveur
    if ($email === '' || $password === '') {
        $erreurs[] = 'Veuillez remplir tous les champs.';
    } else {
        try {
            $manager = new StockManager(ConnexionBDD::getInstance());

            // Recherche de l'utilisateur (requête préparée dans le DAO)
            $user = $manager->getUtilisateurParEmail($email);

            // Vérification du mot de passe avec le haché stocké.
            if ($user !== null && $user->verifierMotDePasse($password)) {

                // Anti "fixation de session" : nouvel identifiant après connexion
                session_regenerate_id(true);

                // On ne stocke que le nécessaire (JAMAIS le mot de passe)
                $_SESSION['user'] = [
                    'id'     => $user->getId(),
                    'nom'    => $user->getNom(),
                    'prenom' => $user->getPrenom(),
                    'email'  => $user->getEmail(),
                    'role'   => $user->getRole(),
                ];

                // Redirection après le POST
                header('Location: index.php');
                exit;
            }

            $erreurs[] = 'E-mail ou mot de passe incorrect.';

        } catch (PDOException $e) {
            error_log($e->getMessage());   // détail technique dans le journal seulement
            $erreurs[] = 'Erreur technique, veuillez réessayer.';
        }
    }
}

// AFFICHAGE 
$titre = 'Connexion';
require 'templates/header.php';
?>

<section class="carte-login">
    <h1>Connexion</h1>

    <?php foreach ($erreurs as $err): ?>
        <div class="message erreur"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="login.php" class="formulaire">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>

        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required>

        <button type="submit" class="btn btn-primaire">Se connecter</button>
    </form>
</section>

<?php require 'templates/footer.php'; ?>