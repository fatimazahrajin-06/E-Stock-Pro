<?php
// CONTRÔLE D'ACCÈS 
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'ADMIN') {
    http_response_code(403);
    exit('Accès refusé');
}

// Cette page ne répond QU'AU POST : taper son URL à la main ne supprime rien
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);   // Method Not Allowed
    exit('Méthode non autorisée');
}

require_once 'config/database.php';
require_once 'classes/StockManager.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false || $id === null) {
    $_SESSION['flash'] = ['type' => 'erreur', 'message' => 'Identifiant de produit invalide.'];
} else {
    try {
        $manager = new StockManager(ConnexionBDD::getInstance());
        if ($manager->supprimerProduit($id)) {
            $_SESSION['flash'] = ['type' => 'succes', 'message' => 'Produit supprimé.'];
        } else {
            $_SESSION['flash'] = ['type' => 'erreur', 'message' => 'Produit introuvable.'];
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $_SESSION['flash'] = ['type' => 'erreur', 'message' => 'Erreur technique, suppression impossible.'];
    }
}

// retour au tableau de bord
header('Location: index.php');
exit;