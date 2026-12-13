<?php
require_once __DIR__.'/personne.php';

// classe fille de personne 

class Utilisateur extends Personne 
{
    public const ROLE_admin = 'ADMIN';
    public const ROLE_gestionnaire = 'GESTIONNAIRE';

    private ?int $id;
    private string $motDePasse;
    private string $role;

    public function __construct(
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseHache,
        string $role = self::ROLE_gestionnaire,
        ?int $id = null
    ){
        parent ::__construct($nom,$prenom,$email,);
        $this->id = $id;
        $this->motDePasse = $motDePasseHache;
        $this->setRole($role);
    }

    public static function creer ( // creation d'un nouvel utilisateur
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseClair,
        string $role = self::ROLE_gestionnaire     ): self {
        if (mb_strlen($motDePasseClair)<8){
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caracteres.');
        }
        $hash = password_hash($motDePasseClair, PASSWORD_DEFAULT);
        return new self($nom, $prenom, $email,$hash,$role);
    }

    public static function depuisBase(array $ligne): self {
        return new self(
            $ligne['nom'],
            $ligne['prenom'],
            $ligne['email'],
            $ligne['mot_de_passe'],
            $ligne['role'],
            (int) $ligne['id']
        );
    }
    
    public function getId(): ?int  {return $this->id;}
    public function getMotDePasse(): string { return $this->motDePasse;}
    public function getRole(): string { return $this->role;}

    public function setRole(string $role): void {
        if (!in_array($role, [self::ROLE_admin, self ::ROLE_gestionnaire],true)) {
            throw new InvalidArgumentException('Role invalide.');
        }
        $this->role = $role;
    }

    public function estAdmine(): bool
    {
        return $this->role === self::ROLE_admin;
    }

    public function verifierMotDePasse(string $motDePasseClaire):bool {return password_verify($motDePasseClaire,$this->motDePasse);}
    public function __toString():string{return $this->getNomComplet() . '(' . $this->role . ')';
    //C'est une Magic Method : qui permet de définir comment un objet doit être affiché lorsqu'on le traite comme une chaîne de caractères.
    }
}