<?php
// ===== CONTRÔLE D'ACCÈS =====
session_start();
if (!isset($_SESSION['user'])) {             // connecté ?
    header('Location: login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'ADMIN') { // administrateur ?
    http_response_code(403);
    exit('Accès refusé');
}

require_once 'config/database.php';
require_once 'classes/StockManager.php';

$manager    = new StockManager(ConnexionBDD::getInstance());
$categories = $manager->getCategories();
$idsValides = array_map('intval', array_column($categories, 'id'));

$erreurs = [];
// Valeurs par défaut du formulaire (réaffichées en cas d'erreur)
$old = [
    'libelle'      => '',
    'prix'         => '',
    'quantite'     => '0',
    'seuil_alerte' => '5',
    'categorie_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération + nettoyage 
    $old['libelle']      = trim($_POST['libelle'] ?? '');
    $old['prix']         = trim($_POST['prix'] ?? '');
    $old['quantite']     = trim($_POST['quantite'] ?? '');
    $old['seuil_alerte'] = trim($_POST['seuil_alerte'] ?? '');
    $old['categorie_id'] = trim($_POST['categorie_id'] ?? '');

    // VALIDATION CÔTÉ SERVEUR (on ne se fie jamais aux attributs HTML) 
    if ($old['libelle'] === '' || mb_strlen($old['libelle']) > 100) {
        $erreurs['libelle'] = 'Le libellé est obligatoire (100 caractères maximum).';
    }

    // On accepte la virgule décimale française : 12,50 -> 12.50
    $prix = filter_var(str_replace(',', '.', $old['prix']), FILTER_VALIDATE_FLOAT);
    if ($prix === false || $prix <= 0 || $prix > 99999999.99) {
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

    // Catégorie : vide = aucune ; sinon elle doit exister réellement
    $categorieId = null;
    if ($old['categorie_id'] !== '') {
        $categorieId = filter_var($old['categorie_id'], FILTER_VALIDATE_INT);
        if ($categorieId === false || !in_array($categorieId, $idsValides, true)) {
            $erreurs['categorie_id'] = 'Catégorie invalide.';
        }
    }

    // ÉCRITURE EN BASE seulement si AUCUNE erreur 
    if (empty($erreurs)) {
        try {
            // Arguments NOMMÉS : l'ordre n'a plus d'importance, pas de décalage possible
            $produit = new Produit(
                id: null,                    // nouveau produit : l'id sera attribué par MySQL
                libelle: $old['libelle'],
                prix: (float)$prix,
                quantite: (int)$quantite,
                seuilAlerte: (int)$seuil,
                categorieId: $categorieId
            );

            $manager->ajouterProduit($produit);

            $_SESSION['flash'] = ['type' => 'succes', 'message' => 'Produit ajouté avec succès.'];
            header('Location: index.php');   // PRG : évite le doublon avec F5
            exit;
        } catch (InvalidArgumentException $e) {
            // Levée par les setters de Produit (2e filet de sécurité)
            $erreurs['general'] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());     // détail technique : dans le journal seulement
            // 1062 = doublon sur une contrainte UNIQUE
            $erreurs['general'] = ((int)($e->errorInfo[1] ?? 0) === 1062)
                ? 'Cet enregistrement existe déjà.'
                : "Erreur technique, le produit n'a pas été ajouté.";
        }
    }
}

$titre = 'Ajouter un produit';
require 'templates/header.php';
?>

<h1>Ajouter un produit</h1>

<?php if (isset($erreurs['general'])): ?>
    <div class="message erreur"><?= e($erreurs['general']) ?></div>
<?php endif; ?>

<form method="post" action="ajouter.php" class="formulaire">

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
        <button type="submit" class="btn btn-primaire">Enregistrer</button>
        <a href="index.php" class="btn">Annuler</a>
    </div>
</form>

<?php require 'templates/footer.php'; ?>