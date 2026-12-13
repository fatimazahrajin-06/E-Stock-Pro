<?php
ini_set('display_errors', '1');   // DÉVELOPPEMENT SEULEMENT : à désactiver en production
error_reporting(E_ALL);

// ===== 1. CONTRÔLE D'ACCÈS : il faut être connecté =====
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;   // sans exit, PHP continuerait à exécuter la page !
}

require_once 'config/database.php';
require_once 'classes/StockManager.php';

// Le rôle sert uniquement à AFFICHER ou non les boutons (confort).
// Le vrai blocage est dans ajouter.php / modifier.php / supprimer.php.
$estAdmin = ($_SESSION['user']['role'] ?? '') === 'ADMIN';

$manager = new StockManager(ConnexionBDD::getInstance());

// TRAITEMENT DES BOUTONS + / − (POST) 
// Placé AVANT tout HTML car il peut appeler header()
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajuster'])) {
    $id    = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $delta = filter_input(INPUT_POST, 'delta', FILTER_VALIDATE_INT);

    // Liste blanche : seules les valeurs +1 et -1 sont acceptées
    if ($id === false || $id === null || !in_array($delta, [1, -1], true)) {
        $_SESSION['flash'] = ['type' => 'erreur', 'message' => 'Requête invalide.'];
    } else {
        try {
            if (!$manager->modifierQuantite($id, $delta)) {
                $_SESSION['flash'] = [
                    'type' => 'erreur',
                    'message' => 'Opération impossible (stock insuffisant ou produit introuvable).',
                ];
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $_SESSION['flash'] = ['type' => 'erreur', 'message' => 'Erreur technique, veuillez réessayer.'];
        }
    }

    // PRG : on redirige (en gardant les filtres) pour qu'un F5 ne rejoue pas l'action
    header('Location: index.php?' . http_build_query([
        'categorie' => (int)($_POST['categorie'] ?? 0),
        'q'         => trim($_POST['q'] ?? ''),
    ]));
    exit;
}

// FILTRES (GET) 
$categorieId = (int)($_GET['categorie'] ?? 0);   // (int) : "abc" devient 0 = pas de filtre
$recherche   = trim($_GET['q'] ?? '');

//DONNÉES 
$produits   = $manager->getAllProduits(
    $categorieId > 0 ? $categorieId : null,
    $recherche !== '' ? $recherche : null
);
$stats      = $manager->getStatistiques();
$categories = $manager->getCategories();

// Message flash : affiché UNE fois puis supprimé
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// AFFICHAGE 
$titre = 'Tableau de bord';
require 'templates/header.php';
?>

<section class="entete-page" aria-labelledby="titre-tableau-de-bord">
    <div>
        <span class="entete-page-label">GESTION DE STOCK</span>
        <h1 id="titre-tableau-de-bord">Tableau de bord</h1>
        <p>Suivez votre inventaire et repérez rapidement les produits à réapprovisionner.</p>
    </div>
    <span class="entete-page-icon" aria-hidden="true">📦</span>
</section>

<?php if ($flash): ?>
    <div class="message <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<!-- ===== 3 cartes KPI ===== -->
<section class="kpis">
    <div class="kpi">
        <span class="kpi-label">Valeur totale du stock</span>
        <span class="kpi-valeur">
            <?= e(number_format((float)$stats['valeur_totale'], 2, ',', ' ')) ?> DH
        </span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Nombre de références</span>
        <span class="kpi-valeur"><?= (int)$stats['nb_references'] ?></span>
    </div>
    <div class="kpi kpi-alerte">
        <span class="kpi-label">Produits en alerte</span>
        <span class="kpi-valeur"><?= (int)$stats['nb_alertes'] ?></span>
    </div>
</section>

<!-- ===== Recherche + filtre (méthode GET : l'URL est partageable) ===== -->
<form method="get" action="index.php" class="filtres">
    <input type="text" name="q" placeholder="Rechercher un produit…" value="<?= e($recherche) ?>">
    <select name="categorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $categorieId === (int)$c['id'] ? 'selected' : '' ?>>
                <?= e($c['libelle']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Filtrer</button>
    <a href="index.php" class="btn btn-reset">↻ Réinitialiser</a>
</form>

<!-- ===== Boutons d'action globaux ===== -->
<div class="actions">
    <a href="export.php" class="btn">📥 Exporter l'inventaire en CSV</a>
    <?php if ($estAdmin): ?>
        <a href="ajouter.php" class="btn btn-primaire">+ Ajouter un produit</a>
    <?php endif; ?>
</div>

<!-- ===== Catalogue ===== -->
<table class="catalogue">
    <thead>
        <tr>
            <th>ID</th><th>Libellé</th><th>Prix (DH)</th>
            <th>Quantité</th><th>Seuil</th><th>Catégorie</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($produits)): ?>
        <tr><td colspan="7">Aucun produit trouvé.</td></tr>
    <?php endif; ?>

    <?php foreach ($produits as $p): ?>
        <!-- La classe "alerte" colore la ligne en rouge (règle métier dans Produit) -->
        <tr class="<?= $p->estEnAlerte() ? 'alerte' : '' ?>">
            <td><?= (int)$p->getId() ?></td>
            <td><?= e($p->getLibelle()) ?></td>
            <td><?= e(number_format($p->getPrix(), 2, ',', ' ')) ?></td>
            <td><?= (int)$p->getQuantite() ?></td>
            <td><?= (int)$p->getSeuilAlerte() ?></td>
            <td><?= e($p->getCategorie() ?? '—') ?></td>
            <td class="actions-ligne">

                <!-- − et + : formulaires POST (jamais des liens GET) -->
                <form method="post" action="index.php" class="inline">
                    <input type="hidden" name="ajuster" value="1">
                    <input type="hidden" name="id" value="<?= (int)$p->getId() ?>">
                    <input type="hidden" name="delta" value="-1">
                    <input type="hidden" name="categorie" value="<?= $categorieId ?>">
                    <input type="hidden" name="q" value="<?= e($recherche) ?>">
                    <button type="submit" title="Retirer 1">−</button>
                </form>
                <form method="post" action="index.php" class="inline">
                    <input type="hidden" name="ajuster" value="1">
                    <input type="hidden" name="id" value="<?= (int)$p->getId() ?>">
                    <input type="hidden" name="delta" value="1">
                    <input type="hidden" name="categorie" value="<?= $categorieId ?>">
                    <input type="hidden" name="q" value="<?= e($recherche) ?>">
                    <button type="submit" title="Ajouter 1">+</button>
                </form>

                <?php if ($estAdmin): ?>
                    <a href="modifier.php?id=<?= (int)$p->getId() ?>" class="lien-modif">Modifier</a>
                    <form method="post" action="supprimer.php" class="inline"
                            onsubmit="return confirm('Supprimer ce produit ?');">
                        <input type="hidden" name="id" value="<?= (int)$p->getId() ?>">
                        <button type="submit" class="danger">Supprimer</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php require 'templates/footer.php'; ?>