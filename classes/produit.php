<?php
/**
 * on ne les modifie que via les setters, qui valident les valeurs.
 */
class Produit
{
    private ?int $id;
    private string $libelle;
    private float $prix;
    private int $quantite;
    private int $seuilAlerte;
    private ?int $categorieId;     // clé étrangère (utile pour les formulaires)
    private ?string $categorie;    // libellé de la catégorie (utile pour l'affichage)

    public function __construct(
        ?int $id,                  // null pour un nouveau produit (pas encore en base)
        string $libelle,
        float $prix,
        int $quantite,
        int $seuilAlerte,
        ?int $categorieId = null,
        ?string $categorie = null
    ) {
        $this->id = $id;
        // Les setters valident : une exception est levée si la valeur est mauvaise
        $this->setLibelle($libelle);
        $this->setPrix($prix);
        $this->setQuantite($quantite);
        $this->setSeuilAlerte($seuilAlerte);
        $this->categorieId = $categorieId;
        $this->categorie = $categorie;
    }

    //Getters
    public function getId(): ?int            { return $this->id; }
    public function getLibelle(): string     { return $this->libelle; }
    public function getPrix(): float         { return $this->prix; }
    public function getQuantite(): int       { return $this->quantite; }
    public function getSeuilAlerte(): int    { return $this->seuilAlerte; }
    public function getCategorieId(): ?int   { return $this->categorieId; }
    public function getCategorie(): ?string  { return $this->categorie; }

    //Setters avec validation
    public function setLibelle(string $libelle): void
    {
        $libelle = trim($libelle);
        if ($libelle === '' || mb_strlen($libelle) > 100) {
            throw new InvalidArgumentException('Libellé invalide (1 à 100 caractères).');
        }
        $this->libelle = $libelle;
    }

    public function setPrix(float $prix): void
    {
        if ($prix <= 0) {
            throw new InvalidArgumentException('Le prix doit être strictement positif.');
        }
        $this->prix = round($prix, 2);
    }

    public function setQuantite(int $quantite): void
    {
        if ($quantite < 0) {
            throw new InvalidArgumentException('La quantité ne peut pas être négative.');
        }
        $this->quantite = $quantite;
    }

    public function setSeuilAlerte(int $seuil): void
    {
        if ($seuil < 0) {
            throw new InvalidArgumentException("Le seuil d'alerte ne peut pas être négatif.");
        }
        $this->seuilAlerte = $seuil;
    }

    public function setCategorieId(?int $categorieId): void
    {
        $this->categorieId = $categorieId;
    }

    /** Règle métier : "en alerte" si le stock est au seuil ou en dessous. */
    public function estEnAlerte(): bool
    {
        return $this->quantite <= $this->seuilAlerte;
    }

    // Méthode magique : s'appelle avec echo $produit
    public function __toString(): string
    {
        return sprintf(
            '%s — %s DH — stock : %d%s',
            $this->libelle,
            number_format($this->prix, 2, ',', ' '),
            $this->quantite,
            $this->estEnAlerte() ? ' (ALERTE)' : ''
        );
    }
}