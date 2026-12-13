# 📦 E-Stock Pro

> Application web de **gestion de stock** développée en **PHP orienté objet** et **MySQL**, avec une attention particulière portée à la **sécurité** (PDO, requêtes préparées, XSS, sessions, rôles).

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-utf8mb4-4479A1?logo=mysql&logoColor=white)
![PDO](https://img.shields.io/badge/PDO-requ%C3%AAtes%20pr%C3%A9par%C3%A9es-success)
![Statut](https://img.shields.io/badge/statut-mini--projet%20acad%C3%A9mique-blue)

Mini-projet du module **Développement Web 2** (Programmation Web 2, 2026-2027).

---

## 📑 Sommaire

1. [Présentation](#-présentation)
2. [Fonctionnalités](#-fonctionnalités)
3. [Technologies](#-technologies)
4. [Architecture du projet](#-architecture-du-projet)
5. [Modélisation POO](#-modélisation-poo)
6. [Base de données](#-base-de-données)
7. [Sécurité](#-sécurité)
8. [Installation](#-installation)
9. [Comptes de test](#-comptes-de-test)
10. [Rôles et permissions](#-rôles-et-permissions)
11. [Export CSV](#-export-csv)
12. [Captures d'écran](#-captures-décran)
13. [Améliorations possibles](#-améliorations-possibles)
14. [Auteur](#-auteur)

---

## 🎯 Présentation

**E-Stock Pro** permet à une entreprise de suivre son inventaire : consulter le catalogue de produits, repérer immédiatement les produits dont le stock est critique, ajuster les quantités en un clic et exporter l'inventaire au format CSV.

L'application distingue deux profils d'utilisateurs (**ADMIN** et **GESTIONNAIRE**) avec des droits différents, vérifiés **côté serveur**.

**Objectifs pédagogiques :**

- Appliquer les piliers de la POO : encapsulation, héritage, polymorphisme, méthodes magiques.
- Sécuriser l'accès aux données avec PDO et les requêtes préparées.
- Valider, filtrer et échapper les données (XSS, validation serveur, pattern Post/Redirect/Get).
- Assurer la persistance avec MySQL et l'export vers un fichier CSV.

---

## ✨ Fonctionnalités

### 🔐 Authentification
- Connexion avec mot de passe haché (`password_verify()`).
- Régénération de l'ID de session après connexion (`session_regenerate_id(true)`).
- Message d'erreur unique (ne révèle pas si c'est l'e-mail ou le mot de passe qui est faux).
- Déconnexion avec destruction complète de la session.

### 📊 Tableau de bord
- **3 indicateurs clés (KPI)** calculés dynamiquement par des requêtes SQL d'agrégation :
  - 💰 Valeur financière totale du stock (`SUM(prix * quantite)`, en DH)
  - 🗂️ Nombre total de références (`COUNT(*)`)
  - 🚨 Nombre de produits en alerte critique (`quantite <= seuil_alerte`)
- **Recherche** par nom de produit et **filtre** par catégorie.
- **Catalogue** en tableau HTML, avec **alerte visuelle** (ligne rouge/orange) si le stock est sous le seuil.
- Boutons **`+`** et **`-`** pour ajuster rapidement les quantités.

### 🛠️ CRUD (réservé à l'ADMIN)
- Ajouter, modifier et supprimer un produit.

### 📤 Export
- Téléchargement immédiat de l'inventaire au format CSV (`inventaire_YYYY-MM-DD.csv`).

---

## 🧰 Technologies

| Couche | Technologie |
|---|---|
| Langage serveur | PHP 8.1+ (POO) |
| Base de données | MySQL / MariaDB (`utf8mb4_unicode_ci`) |
| Accès aux données | PDO (requêtes préparées natives) |
| Front-end | HTML5, CSS3 |
| Environnement local | XAMPP / WAMP / Laragon + phpMyAdmin |

---

## 🗂️ Architecture du projet

```
e-stock-pro/
├── .gitignore                   # Fichiers exclus de Git (config réelle, logs…)
├── README.md
├── config/
│   ├── database.example.php     # Modèle de configuration (ConnexionBDD + helper e())
│   └── database.php             # Votre configuration réelle (ignorée par Git)
├── database/
│   └── gestion_stock_db.sql     # Script d'import : tables + données de test
├── classes/
│   ├── Personne.php             # Classe mère abstraite
│   ├── Utilisateur.php          # Classe fille (extends Personne)
│   ├── Produit.php              # Entité Produit (encapsulation)
│   └── StockManager.php         # DAO : CRUD, KPIs, export CSV
├── assets/
│   └── css/
│       └── style.css            # Cartes KPI, tableaux, alertes
├── templates/
│   ├── header.php               # En-tête HTML + navigation + CSS
│   └── footer.php               # Pied de page
├── index.php                    # Tableau de bord (KPIs + catalogue + filtres)
├── login.php                    # Connexion
├── logout.php                   # Déconnexion
├── ajouter.php                  # Ajout d'un produit (ADMIN)
├── modifier.php                 # Modification d'un produit (ADMIN)
├── supprimer.php                # Suppression en POST (ADMIN)
└── export.php                   # Export CSV
```

---

## 🧱 Modélisation POO

```
          ┌──────────────────┐
          │ Personne         │  (abstraite)
          │ # nom, prenom,   │
          │ # email          │
          └────────▲─────────┘
                   │ extends
          ┌────────┴─────────┐          ┌──────────────────────┐
          │ Utilisateur      │          │ Produit              │
          │ - motDePasse     │          │ - id, libelle, prix, │
          │ - role           │          │ - quantite,          │
          └──────────────────┘          │ - seuilAlerte,       │
                                        │ - categorie          │
 ┌──────────────────┐                   │ + estEnAlerte(): bool│
 │ ConnexionBDD     │                   │ + __toString()       │
 │ (Singleton, PDO) │                   └──────────▲───────────┘
 └────────▲─────────┘                              │ manipule
          │ utilise                    ┌───────────┴───────────┐
          └────────────────────────────┤ StockManager (DAO)    │
                                       └───────────────────────┘
```

| Classe | Rôle |
|---|---|
| `ConnexionBDD` | Connexion PDO unique (Singleton) : `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false` ; constructeur et clonage privés |
| `Personne` | Classe mère **abstraite** (propriétés `protected` : nom, prénom, e-mail) |
| `Utilisateur` | Hérite de `Personne` ; ajoute `motDePasse` (haché) et `role` |
| `Produit` | Attributs **privés**, getters/setters avec validation (prix et quantité positifs), `estEnAlerte()`, `__toString()` |
| `StockManager` | DAO : toutes les opérations SQL (liste, filtre, KPI, ajout, modification, suppression, export CSV) |

**Méthodes principales de `StockManager` :**

```php
getAllProduits(?int $categorieId = null, ?string $recherche = null): array
getProduitById(int $id): ?Produit
getStatistiques(): array                 // valeur_totale, nb_references, nb_alertes
ajouterProduit(Produit $p): bool
modifierProduit(Produit $p): bool        // ADMIN
modifierQuantite(int $idProduit, int $delta): bool
supprimerProduit(int $idProduit): bool   // ADMIN
exporterStockCSV(string $filename): void
```

---

## 🗄️ Base de données

Base : `gestion_stock_db` (interclassement `utf8mb4_unicode_ci`), composée de 3 tables.

| Table | Description |
|---|---|
| `categories` | `id`, `libelle` (unique) |
| `produits` | `id`, `libelle`, `prix`, `quantite`, `seuil_alerte`, `categorie_id` (FK, `ON DELETE SET NULL`), `date_ajout` |
| `utilisateurs` | `id`, `nom`, `prenom`, `email` (unique), `mot_de_passe`, `role` (`ADMIN` / `GESTIONNAIRE`) |

```
categories 1 ───── * produits
```

Le script complet (création des tables + jeu de données) est fourni dans [`database/gestion_stock_db.sql`](database/gestion_stock_db.sql).

---

## 🛡️ Sécurité

| Menace | Protection mise en place |
|---|---|
| **Injection SQL** | Requêtes préparées PDO (`prepare()` + `execute()`), émulation désactivée |
| **XSS** | Fonction `e()` basée sur `htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8')` pour toute donnée affichée |
| **Données invalides** | Validation côté serveur dans un tableau `$erreurs` avant toute écriture en base |
| **Accès non autorisé** | Vérification de `$_SESSION['user']` en haut de chaque page protégée + contrôle du rôle `ADMIN` côté serveur |
| **Fixation de session** | `session_regenerate_id(true)` après connexion |
| **Mots de passe** | Hachage `password_hash()` / vérification `password_verify()` (bcrypt) |
| **Double soumission (F5)** | Pattern **Post/Redirect/Get** : `header('Location: ...'); exit;` après chaque écriture |
| **Erreurs SQL** | `try / catch (PDOException $e)` ; gestion des doublons (code `1062`) ; erreurs techniques journalisées, jamais affichées |
| **Suppression par lien** | Suppression via formulaire **POST** uniquement |
| **Fuite d'identifiants** | `config/database.php` exclu du dépôt via `.gitignore` |

---

## 🚀 Installation

### Prérequis
- PHP **8.1** ou supérieur
- MySQL / MariaDB
- Un serveur local : XAMPP, WAMP ou Laragon

### Étapes

**1. Cloner le dépôt**

```bash
git clone https://github.com/<votre-utilisateur>/e-stock-pro.git
```

Placez ensuite le dossier dans `htdocs` (XAMPP) ou `www` (WAMP).

**2. Importer la base de données**

Dans phpMyAdmin, créez la base `gestion_stock_db` (interclassement `utf8mb4_unicode_ci`), sélectionnez-la, puis ouvrez l'onglet **Importer** et choisissez le fichier :

```
database/gestion_stock_db.sql
```

**3. Configurer la connexion**

Copiez `config/database.example.php` vers `config/database.php` :

```bash
cp config/database.example.php config/database.php
```

(sous Windows, copiez-collez le fichier et renommez la copie.)

Puis ouvrez `config/database.php` et modifiez les constantes `User` et `Password` avec vos identifiants MySQL :

```php
private const User = 'root';      // votre utilisateur MySQL
private const Password = '';      // votre mot de passe (vide par défaut sous XAMPP)
```

**4. Lancer l'application**

Démarrez Apache et MySQL, puis ouvrez :

```
http://localhost/e-stock-pro/login.php
```

---

## 🔑 Comptes de test

| Rôle | E-mail | Mot de passe |
|---|---|---|
| ADMIN | `admin@estock.ma` | `password` |
| GESTIONNAIRE | `stock@estock.ma` | `password` |

> ⚠️ Comptes de démonstration uniquement. À changer avant tout usage réel.

---

## 👥 Rôles et permissions

| Action | GESTIONNAIRE | ADMIN |
|---|:---:|:---:|
| Consulter le catalogue et les KPI | ✅ | ✅ |
| Rechercher / filtrer | ✅ | ✅ |
| Ajuster les quantités (`+` / `-`) | ✅ | ✅ |
| Exporter en CSV | ✅ | ✅ |
| Ajouter un produit | ❌ | ✅ |
| Modifier un produit | ❌ | ✅ |
| Supprimer un produit | ❌ | ✅ |

Les restrictions sont appliquées **côté serveur** : un gestionnaire qui tape directement l'URL `ajouter.php` est bloqué.

---

## 📤 Export CSV

Le bouton **« Exporter l'inventaire en CSV »** appelle `export.php`, qui génère `inventaire_YYYY-MM-DD.csv`.

- Séparateur : point-virgule (`;`), via `fputcsv()`
- En-têtes : `ID;Libelle;Prix;Quantite;Statut;Categorie`
- Statut : `EN STOCK` ou `ALERTE STOCK`

```php
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="inventaire_' . date('Y-m-d') . '.csv"');
```

---

## 🖼️ Captures d'écran

- Page de connexion

![Loging](/Screenshot/image.png)

- Tableau de bord

![index](/Screenshot/image-1.png)

- Affichage cote Admine

![Admine](/Screenshot/image-3.png)

- Affichage cote gestionnaire

![Gestionnaire](/Screenshot/image-2.png)

---

## 🚧 Améliorations possibles

- Migration vers une architecture **MVC** complète (Front Controller, Router, autoloading PSR-4).
- Protection **CSRF** par jeton sur tous les formulaires POST.
- Pagination du catalogue.
- Gestion des utilisateurs depuis l'interface (ADMIN).
- Historique des mouvements de stock.

---

## 👩‍💻 Auteur

**Fatima Zahra Jinari**
Mini-projet : Développement Web 2 : 2026-2027

---

## 📄 Licence

Projet à but pédagogique. Libre d'utilisation pour l'apprentissage.