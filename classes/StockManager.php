<?php
require_once __DIR__ . '/produit.php';
require_once __DIR__ . '/utilisateur.php';

/**
 * DAO : centralise TOUTES les requêtes SQL.
 * Règle : toute donnée venant de l'utilisateur passe par une requête préparée.
 */
class StockManager
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Utilitaire interne : transforme une ligne SQL en objet Produit
    private function hydrater(array $row): Produit
    {
        return new Produit(
            (int)$row['id'],
            $row['libelle'],
            (float)$row['prix'],
            (int)$row['quantite'],
            (int)$row['seuil_alerte'],
            $row['categorie_id'] !== null ? (int)$row['categorie_id'] : null,
            $row['categorie']      // NULL si la catégorie a été supprimée
        );
    }

    // LECTURE

    /** Liste des produits, avec filtre optionnel par catégorie et recherche par libellé. */
    public function getAllProduits(?int $categorieId = null, ?string $recherche = null): array
    {
        // Seule la STRUCTURE est concaténée ; les valeurs passent par des marqueurs
        $sql = 'SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte,
                        p.categorie_id, c.libelle AS categorie
                FROM produits p
                LEFT JOIN categories c ON c.id = p.categorie_id
                WHERE 1 = 1';
        $params = [];

        if ($categorieId !== null) {
            $sql .= ' AND p.categorie_id = :cat';
            $params[':cat'] = $categorieId;
        }
        if ($recherche !== null && $recherche !== '') {
            $sql .= ' AND p.libelle LIKE :q';
            $params[':q'] = '%' . $recherche . '%';   // le joker est dans la DONNÉE
        }
        $sql .= ' ORDER BY p.libelle';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $produits = [];
        foreach ($stmt->fetchAll() as $row) {
            $produits[] = $this->hydrater($row);
        }
        return $produits;
    }

    /** Un produit par son id (pour le formulaire de modification). */
    public function getProduitById(int $id): ?Produit
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte,
                    p.categorie_id, c.libelle AS categorie
            FROM produits p
            LEFT JOIN categories c ON c.id = p.categorie_id
            WHERE p.id = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? $this->hydrater($row) : null;
    }

    /** Les 3 indicateurs du tableau de bord, en UNE seule requête d'agrégation. */
    public function getStatistiques(): array
    {
        $sql = 'SELECT COALESCE(SUM(prix * quantite), 0) AS valeur_totale,
                        COUNT(*) AS nb_references,
                        COUNT(CASE WHEN quantite <= seuil_alerte THEN 1 END) AS nb_alertes
                FROM produits';
        // COALESCE : SUM d'une table vide vaut NULL, on le remplace par 0
        // query() suffit : aucune donnée utilisateur dans cette requête
        return $this->pdo->query($sql)->fetch();
    }

    /** Catégories pour les menus déroulants. */
    public function getCategories(): array
    {
        return $this->pdo
            ->query('SELECT id, libelle FROM categories ORDER BY libelle')
            ->fetchAll();
    }

    /** Recherche d'un utilisateur par e-mail (pour la connexion). */
    public function getUtilisateurParEmail(string $email): ?Utilisateur
    {
        $stmt = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return new Utilisateur(
            $row['nom'],
            $row['prenom'],
            $row['email'],
            $row['mot_de_passe'],
            $row['role'],
            (int)$row['id']
        );
    }

    // ÉCRITURE

    public function ajouterProduit(Produit $p): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id)
            VALUES (:libelle, :prix, :quantite, :seuil, :cat)'
        );
        $stmt->bindValue(':libelle',  $p->getLibelle(),  PDO::PARAM_STR);
        $stmt->bindValue(':prix',     $p->getPrix());               // décimal : envoyé comme chaîne
        $stmt->bindValue(':quantite', $p->getQuantite(), PDO::PARAM_INT);
        $stmt->bindValue(':seuil',    $p->getSeuilAlerte(), PDO::PARAM_INT);
        $stmt->bindValue(':cat', $p->getCategorieId(),
            $p->getCategorieId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** Mise à jour complète (réservée à l'ADMIN, vérifié dans modifier.php). */
    public function modifierProduit(Produit $p): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE produits
            SET libelle = :libelle, prix = :prix, quantite = :quantite,
                seuil_alerte = :seuil, categorie_id = :cat
            WHERE id = :id'
        );
        $stmt->bindValue(':libelle',  $p->getLibelle(),  PDO::PARAM_STR);
        $stmt->bindValue(':prix',     $p->getPrix());
        $stmt->bindValue(':quantite', $p->getQuantite(), PDO::PARAM_INT);
        $stmt->bindValue(':seuil',    $p->getSeuilAlerte(), PDO::PARAM_INT);
        $stmt->bindValue(':cat', $p->getCategorieId(),
            $p->getCategorieId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':id',       $p->getId(),       PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function modifierQuantite(int $idProduit, int $delta): bool
    {
        // :delta et :delta2 sont deux noms DIFFÉRENTS : avec EMULATE_PREPARES=false,
        // un même marqueur nommé ne peut pas être utilisé deux fois.
        $stmt = $this->pdo->prepare(
            'UPDATE produits
            SET quantite = quantite + :delta
            WHERE id = :id AND quantite + :delta2 >= 0'
        );
        $stmt->bindValue(':delta',  $delta,     PDO::PARAM_INT);
        $stmt->bindValue(':delta2', $delta,     PDO::PARAM_INT);
        $stmt->bindValue(':id',     $idProduit, PDO::PARAM_INT);
        $stmt->execute();
        // false si le produit n'existe pas OU si le stock serait devenu négatif
        return $stmt->rowCount() > 0;
    }

    public function supprimerProduit(int $idProduit): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM produits WHERE id = :id');
        $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    // EXPORT CSV

    /** Neutralise l'injection de formules Excel (=, +, -, @ en début de cellule). */
    private function csvSur(string $valeur): string
    {
        if ($valeur !== '' && strpbrk($valeur[0], '=+-@') !== false) {
            return "'" . $valeur;
        }
        return $valeur;
    }

    /**
     * Envoie directement le fichier CSV au navigateur.
     * À appeler AVANT tout affichage (aucun HTML, aucun espace avant).
     */
    public function exporterStockCSV(string $filename): void
    {
        // Nom de fichier assaini : lettres, chiffres, point, tiret, underscore
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($filename));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $sortie = fopen('php://output', 'w');           // écrit dans la réponse HTTP
        fwrite($sortie, "\xEF\xBB\xBF");                // BOM UTF-8 : Excel affiche bien les accents

        fputcsv($sortie, ['ID', 'Libelle', 'Prix', 'Quantite', 'Statut', 'Categorie'], ';', '"', '\\');

        foreach ($this->getAllProduits() as $p) {
            fputcsv($sortie, [
                $p->getId(),
                $this->csvSur($p->getLibelle()),
                number_format($p->getPrix(), 2, ',', ''),
                $p->getQuantite(),
                $p->estEnAlerte() ? 'ALERTE STOCK' : 'EN STOCK',
                $this->csvSur($p->getCategorie() ?? ''),
            ], ';', '"', '\\');
        }
        fclose($sortie);
    }
}