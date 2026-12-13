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

require_once 'config/database.php';
require_once 'classes/StockManager.php';

$manager = new StockManager(ConnexionBDD::getInstance());

//  L'id vient TOUJOURS de l'URL (modifier.php?id=3), même à l'envoi du formulaire 
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    $_SESSION['flash'] = ['type' => 'erreur', 'message' => 'Identifiant de produit invalide.'];
    header('Location: index.php');
    exit;
}

// Le produit doit exister
$produit = $manager->getProduitById($id);
if ($produit === null) {
    $_SESSION['flash'] = ['type' => 'erreur', 'message' => 'Produit introuvable.'];
    header('Location: index.php');
    exit;
}

$categories = $manager->getCategories();
$idsValides = array_map('intval', array_column($categories, 'id'));
$erreurs = [];

// Valeurs initiales du formulaire = valeurs actuelles du produit
$old = [
    'libelle'      => $produit->getLibelle(),
    'prix'         => (string)$produit->getPrix(),
    'quantite'     => (string)$produit->getQuantite(),
    'seuil_alerte' => (string)$produit->getSeuilAlerte(),
    'categorie_id' => $produit->getCategorieId() !== null ? (string)$produit->getCategorieId() : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ----- Récupération + nettoyage -----
    $old['libelle']      = trim($_POST['libelle'] ?? '');
    $old['prix']         = trim($_POST['prix'] ?? '');
    $old['quantite']     = trim($_POST['quantite'] ?? '');
    $old['seuil_alerte'] = trim($_POST['seuil_alerte'] ?? '');
    $old['categorie_id'] = trim($_POST['categorie_id'] ?? '');

    // VALIDATION (identique à ajouter.php) 
    if ($old['libelle'] === '' || mb_strlen($old['libelle']) > 100) {
        $erreurs['libelle'] = 'Le libellé est obligatoire (100 caractères maximum).';
    }

    $prix = filter_var(str_replace(',', '.', $old['prix']), FILTER_VALIDATE_FLOAT);
    if ($prix === false || $prix <= 0 ) {
        $erreurs['prix'] = 'Le prix doit être un nombre strictement positif.';
    }

    $quantite = filter_var($old['quantite'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($quantite === false) {
        $erreurs['quantite'] = 'La quantité doit être un entier supérieur ou égal à 0.';
    }

    $seuil = filter_var($old['seuil_alerte'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($seuil === false) {
        $erreurs['seuil_alerte'] = "Le seuil d'alerte doit être un entier supérieur ou égal à 0.";
    }

    $categorieId = null;
    if ($old['categorie_id'] !== '') {
        $categorieId = filter_var($old['categorie_id'], FILTER_VALIDATE_INT);
        if ($categorieId === false || !in_array($categorieId, $idsValides, true)) {
            $erreurs['categorie_id'] = 'Catégorie invalide.';
        }
    }

    // MISE À JOUR si aucune erreur
    if (empty($erreurs)) {
        try {
            // Arguments NOMMÉS. On passe l'id existant : le DAO fera UPDATE ... WHERE id = :id
            $modifie = new Produit(
                id: $id,
                libelle: $old['libelle'],
                prix: (float)$prix,
                quantite: (int)$quantite,
                seuilAlerte: (int)$seuil,
                categorieId: $categorieId
            );

            $manager->modifierProduit($modifie);

            $_SESSION['flash'] = ['type' => 'succes', 'message' => 'Produit modifié avec succès.'];
            header('Location: index.php');   // PRG
            exit;
        } catch (InvalidArgumentException $e) {
            $erreurs['general'] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $erreurs['general'] = 'Erreur technique, la modification a échoué.';
        }
    }
}

$titre = 'Modifier un produit';
require 'templates/header.php';
?>

<h1>Modifier le produit n° <?= (int)$id ?></h1>

<?php if (isset($erreurs['general'])): ?>
    <div class="message erreur"><?= e($erreurs['general']) ?></div>
<?php endif; ?>

<!-- L'id reste dans l'URL de l'action : (int) garantit qu'elle est sûre -->
<form method="post" action="modifier.php?id=<?= (int)$id ?>" class="formulaire">

    <label for="libelle">Libellé</label>
    <input type="text" id="libelle" name="libelle" value="<?= e($old['libelle']) ?>" required>
    <?php if (isset($erreurs['libelle'])): ?><small class="erreur"><?= e($erreurs['libelle']) ?></small><?php endif; ?>

    <label for="prix">Prix (DH)</label>
    <input type="number" id="prix" name="prix" step="0.01" min="0.01" value="<?= e($old['prix']) ?>" required>
    <?php if (isset($erreurs['prix'])): ?><small class="erreur"><?= e($erreurs['prix']) ?></small><?php endif; ?>

    <label for="quantite">Quantité</label>
    <input type="number" id="quantite" name="quantite" min="0" value="<?= e($old['quantite']) ?>" required>
    <?php if (isset($erreurs['quantite'])): ?><small class="erreur"><?= e($erreurs['quantite']) ?></small><?php endif; ?>

    <label for="seuil_alerte">Seuil d'alerte</label>
    <input type="number" id="seuil_alerte" name="seuil_alerte" min="0" value="<?= e($old['seuil_alerte']) ?>" required>
    <?php if (isset($erreurs['seuil_alerte'])): ?><small class="erreur"><?= e($erreurs['seuil_alerte']) ?></small><?php endif; ?>

    <label for="categorie_id">Catégorie</label>
    <select id="categorie_id" name="categorie_id">
        <option value="">— Aucune —</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $old['categorie_id'] === (string)$c['id'] ? 'selected' : '' ?>>
                <?= e($c['libelle']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($erreurs['categorie_id'])): ?><small class="erreur"><?= e($erreurs['categorie_id']) ?></small><?php endif; ?>

    <div class="actions">
        <button type="submit" class="btn btn-primaire">Enregistrer les modifications</button>
        <a href="index.php" class="btn">Annuler</a>
    </div>
</form>

<?php require 'templates/footer.php'; ?>