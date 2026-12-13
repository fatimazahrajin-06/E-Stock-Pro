<?php
// ATTENTION : aucun espace, aucune ligne vide, aucun HTML avant ce <?php,
// sinon les en-têtes HTTP du CSV ne pourront plus être envoyés.

// CONTRÔLE D'ACCÈS : connecté suffit (ADMIN et GESTIONNAIRE peuvent exporter) 
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';
require_once 'classes/StockManager.php';

try {
    $manager = new StockManager(ConnexionBDD::getInstance());
    // Envoie les en-têtes Content-Type / Content-Disposition puis le contenu
    $manager->exporterStockCSV('inventaire_' . date('Y-m-d') . '.csv');
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Erreur lors de l\'export.');
}
exit;