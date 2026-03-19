# 🍽️ Vite & Gourmand — Application Web Traiteur

> Application web pour le traiteur bordelais **Vite & Gourmand**, permettant la présentation des menus, la commande en ligne et la gestion complète des prestations.

---

## 📋 Présentation du projet

**Vite & Gourmand** est une entreprise de traiteur fondée il y a 25 ans à Bordeaux par Julie et José.  
Cette application web permet :
- Aux **visiteurs** de consulter les menus et contacter l'entreprise
- Aux **clients** (utilisateurs inscrits) de commander des menus, suivre leurs commandes et laisser des avis
- Aux **employés** de gérer les commandes, menus, horaires et modérer les avis
- à l'**administrateur** de gérer les comptes employés et consulter les statistiques

---

## ⚙️ Stack technique

| Couche        | Technologie                        |
|---------------|------------------------------------|
| Front-end     | HTML5, CSS3, JavaScript (ES6+)     |
| Framework CSS | Bootstrap 5.3                      |
| Back-end      | PHP 8.1+                           |
| BDD relationnelle | MySQL / MariaDB               |
| BDD NoSQL     | MongoDB (stats commandes)          |
| Déploiement   | InfinityFree                       |
| Versioning    | Git / GitHub                       |

---

## 🚀 Installation en local

### Prérequis

- PHP 8.1 ou supérieur
- MySQL 8.0 ou MariaDB 10.6+
- Un serveur local : [XAMPP](https://www.apachefriends.org/) ou [Laragon](https://laragon.org/)
- Git

### Étapes

**1. Cloner le dépôt**
```bash
git clone https://github.com/VOTRE_USERNAME/vite-gourmand.git
cd vite-gourmand
```

**2. Placer le projet dans le serveur local**
```
XAMPP  → C:/xampp/htdocs/vite-gourmand/
Laragon → C:/laragon/www/vite-gourmand/
```

**3. Créer la base de données**

Ouvrir phpMyAdmin (http://localhost/phpmyadmin) puis importer :
```
database/vite_gourmand.sql
```

Ou via la ligne de commande :
```bash
mysql -u root -p < database/vite_gourmand.sql
```

**4. Configurer la connexion BDD**

Copier le fichier de configuration et l'adapter :
```bash
cp config/db.example.php config/db.php
```

Éditer `config/db.php` avec vos identifiants :
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'vite_gourmand');
define('DB_USER', 'root');
define('DB_PASS', '');
```

**5. Lancer le projet**

Ouvrir dans le navigateur :
```
http://localhost/vite-gourmand/
```

---

## 🔐 Identifiants de démonstration

| Rôle          | Email                          | Mot de passe   |
|---------------|--------------------------------|----------------|
| Administrateur | jose@vite-gourmand.fr         | Admin@2025!    |
| Employé       | employe@vite-gourmand.fr       | Employe@2025!  |
| Utilisateur   | client@example.com             | Client@2025!   |

> ⚠️ **Important** : Changer ces mots de passe en production.

---

## 📁 Structure du projet

```
vite-gourmand/
├── assets/
│   ├── css/
│   │   └── style.css          # Charte graphique principale
│   ├── js/
│   │   └── main.js            # Scripts JavaScript
│   └── img/                   # Images du projet
├── config/
│   ├── db.php                 # Connexion BDD (non versionné)
│   └── db.example.php         # Exemple de configuration
├── database/
│   └── vite_gourmand.sql      # Schéma + données de démo
├── includes/
│   ├── header.php             # En-tête et navbar (réutilisable)
│   └── footer.php             # Pied de page (réutilisable)
├── pages/
│   ├── menus.php              # Vue globale des menus + filtres
│   ├── menu-detail.php        # Détail d'un menu
│   ├── commande.php           # Formulaire de commande
│   ├── inscription.php        # Création de compte
│   ├── login.php              # Connexion
│   ├── deconnexion.php        # Déconnexion
│   ├── mot-de-passe-oublie.php# Réinitialisation mot de passe
│   ├── espace-utilisateur.php # Espace client
│   ├── espace-employe.php     # Espace employé
│   ├── espace-admin.php       # Espace administrateur
│   ├── contact.php            # Formulaire de contact
│   ├── mentions-legales.php   # Mentions légales
│   ├── cgv.php                # Conditions Générales de Vente
│   └── confidentialite.php    # Politique RGPD
├── index.php                  # Page d'accueil
├── .htaccess                  # Réécriture d'URL + sécurité
├── .gitignore                 # Fichiers exclus du versioning
└── README.md                  # Ce fichier
```

---

## 🌿 Stratégie Git

```
main
└── develop
    ├── feature/page-accueil
    ├── feature/base-de-donnees
    ├── feature/authentification
    ├── feature/menus
    ├── feature/commande
    ├── feature/espace-utilisateur
    ├── feature/espace-employe
    └── feature/espace-admin
```

- **`main`** : code stable, déployé en production
- **`develop`** : intégration des fonctionnalités testées
- **`feature/xxx`** : une branche par fonctionnalité, mergée dans `develop` après tests

---

## 🔒 Sécurité

- Mots de passe hashés avec **bcrypt** (cost 12)
- Protection contre les injections SQL via **PDO + requêtes préparées**
- Protection XSS via `htmlspecialchars()` sur toutes les sorties
- `session_regenerate_id()` à la connexion (anti-fixation de session)
- Fichiers sensibles (`config/db.php`) exclus du versioning via `.gitignore`
- Validation côté serveur sur tous les formulaires
- Messages d'erreur volontairement vagues (anti-énumération)

---

## ♿ Accessibilité (RGAA)

- Balises sémantiques HTML5 (`<main>`, `<nav>`, `<article>`, `<aside>`, `<section>`)
- Attributs `aria-label`, `aria-current`, `aria-live`, `aria-required`, `role`
- Contrastes conformes aux recommandations WCAG AA
- Navigation clavier fonctionnelle
- Textes alternatifs sur toutes les images

---

## 🌐 Déploiement (InfinityFree)

1. Créer un compte sur [InfinityFree](https://infinityfree.com)
2. Créer un site et noter les identifiants FTP
3. Uploader les fichiers via FileZilla :
   - Hôte : `ftpupload.net`
   - Dossier cible : `/htdocs/`
4. Importer `vite_gourmand.sql` via le phpMyAdmin d'InfinityFree
5. Adapter `config/db.php` avec les identifiants fournis par InfinityFree

---

## 📄 Licence

Projet réalisé dans le cadre du titre professionnel **Développeur Web et Web Mobile** — Studi 2025.  
© Vite & Gourmand — Tous droits réservés.
