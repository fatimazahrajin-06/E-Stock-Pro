<?php
// abstract sert de modele commun et empeche new Personne()

abstract class Personne 
{
    protected string $nom; // j ai utilisee protected pour ces attributs seraient visible pour la class fille 'utilisateur'
    protected string $prenom;
    protected string $email;

    public function __construct(string $nom, string $prenom, string $email) 
    {
        $this->setNom($nom); // en utilisant la methode setNom on peut ajouter des vérifications avant d'affecter la valeur
        $this->setPrenom($prenom);
        $this->setEmail($email);
    }

    public function getNom(): string {return $this->nom;}
    public function getPrenom(): string {return $this->prenom;}
    public function getEmail(): string {return $this->email;}

    public function setNom(string $nom): void
    {
        $nom = trim($nom); //permet de supprimer les espaces inutiles au début et à la fin d'une chaîne de caractères
        if ($nom === '' || mb_strlen($nom)>50){
            throw new InvalidArgumentException('Le nom doit contenir emtre 1 et 50 caracteres.'); // throw : Déclenche une exception.
        }
        $this->nom = $nom;
    }

    public function setPrenom(string $prenom): void 
    {
        $prenom = trim($prenom);
        if ($prenom === '' || mb_strlen($prenom) > 50){
            throw new InvalidArgumentException('Le prenom doit contenir emtre 1 et 50 caracteres.'); // throw : Déclenche une exception.
        }
        $this->prenom = $prenom;
    }

    public function setEmail(string $email): void
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email)> 100){
            throw new InvalidArgumentException('Adresse email invalide.');
        }
        $this->email = $email;
    }

    public function getNomComplet(): string 
    {
        return $this->prenom . ' ' . $this->nom;
    }
}
?>