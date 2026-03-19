-- ============================================================
-- VITE & GOURMAND — Base de données relationnelle
-- Fichier : vite_gourmand.sql
-- Encodage : UTF-8
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Suppression si existant (pour réinstallation propre)
DROP DATABASE IF EXISTS vite_gourmand;
CREATE DATABASE vite_gourmand CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vite_gourmand;

-- ============================================================
-- TABLE : role
-- ============================================================
CREATE TABLE role (
    role_id   INT          NOT NULL AUTO_INCREMENT,
    libelle   VARCHAR(50)  NOT NULL,
    PRIMARY KEY (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO role (libelle) VALUES ('utilisateur'), ('employe'), ('admin');

-- ============================================================
-- TABLE : utilisateur
-- ============================================================
CREATE TABLE utilisateur (
    utilisateur_id  INT          NOT NULL AUTO_INCREMENT,
    email           VARCHAR(180) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,
    prenom          VARCHAR(80)  NOT NULL,
    nom             VARCHAR(80)  NOT NULL,
    telephone       VARCHAR(20)  NULL,
    adresse         VARCHAR(255) NULL,
    ville           VARCHAR(100) NULL,
    code_postal     VARCHAR(10)  NULL,
    actif           TINYINT(1)   NOT NULL DEFAULT 1,
    role_id         INT          NOT NULL DEFAULT 1,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (utilisateur_id),
    FOREIGN KEY (role_id) REFERENCES role(role_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Compte admin par défaut (mot de passe : Admin@2025!)
-- IMPORTANT : changer ce mot de passe en production
INSERT INTO utilisateur (email, password, prenom, nom, actif, role_id)
VALUES (
    'jose@vite-gourmand.fr',
    '$2y$12$placeholder_hash_to_replace',
    'José',
    'Admin',
    1,
    3
);

-- ============================================================
-- TABLE : reset_password
-- (Réinitialisation de mot de passe par lien mail)
-- ============================================================
CREATE TABLE reset_password (
    id          INT          NOT NULL AUTO_INCREMENT,
    email       VARCHAR(180) NOT NULL,
    token       VARCHAR(255) NOT NULL UNIQUE,
    expires_at  DATETIME     NOT NULL,
    used        TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : regime
-- ============================================================
CREATE TABLE regime (
    regime_id  INT         NOT NULL AUTO_INCREMENT,
    libelle    VARCHAR(80) NOT NULL,
    PRIMARY KEY (regime_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO regime (libelle) VALUES
    ('Classique'),
    ('Végétarien'),
    ('Vegan'),
    ('Sans gluten'),
    ('Halal'),
    ('Kasher');

-- ============================================================
-- TABLE : theme
-- ============================================================
CREATE TABLE theme (
    theme_id  INT         NOT NULL AUTO_INCREMENT,
    libelle   VARCHAR(80) NOT NULL,
    PRIMARY KEY (theme_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO theme (libelle) VALUES
    ('Classique'),
    ('Noël'),
    ('Pâques'),
    ('Événement'),
    ('Mariage'),
    ('Entreprise');

-- ============================================================
-- TABLE : allergene
-- ============================================================
CREATE TABLE allergene (
    allergene_id  INT         NOT NULL AUTO_INCREMENT,
    libelle       VARCHAR(80) NOT NULL,
    PRIMARY KEY (allergene_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO allergene (libelle) VALUES
    ('Gluten'), ('Crustacés'), ('Œufs'), ('Poissons'),
    ('Arachides'), ('Soja'), ('Lait'), ('Fruits à coque'),
    ('Céleri'), ('Moutarde'), ('Graines de sésame'),
    ('Anhydride sulfureux'), ('Lupin'), ('Mollusques');

-- ============================================================
-- TABLE : menu
-- ============================================================
CREATE TABLE menu (
    menu_id              INT           NOT NULL AUTO_INCREMENT,
    titre                VARCHAR(150)  NOT NULL,
    description          TEXT          NOT NULL,
    nombre_personne_min  INT           NOT NULL DEFAULT 2,
    prix_par_personne    DECIMAL(10,2) NOT NULL,
    conditions           TEXT          NULL,
    quantite_restante    INT           NOT NULL DEFAULT 10,
    actif                TINYINT(1)    NOT NULL DEFAULT 1,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    theme_id             INT           NOT NULL,
    regime_id            INT           NOT NULL,
    PRIMARY KEY (menu_id),
    FOREIGN KEY (theme_id)  REFERENCES theme(theme_id)  ON UPDATE CASCADE,
    FOREIGN KEY (regime_id) REFERENCES regime(regime_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : image_menu
-- (Galerie d'images pour chaque menu)
-- ============================================================
CREATE TABLE image_menu (
    image_id    INT          NOT NULL AUTO_INCREMENT,
    menu_id     INT          NOT NULL,
    chemin      VARCHAR(255) NOT NULL,
    alt         VARCHAR(255) NOT NULL DEFAULT '',
    principale  TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (image_id),
    FOREIGN KEY (menu_id) REFERENCES menu(menu_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : plat
-- ============================================================
CREATE TABLE plat (
    plat_id    INT           NOT NULL AUTO_INCREMENT,
    nom        VARCHAR(150)  NOT NULL,
    type_plat  ENUM('entree','plat','dessert') NOT NULL,
    prix       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (plat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : menu_plat
-- (Relation N-N : un plat peut être dans plusieurs menus)
-- ============================================================
CREATE TABLE menu_plat (
    menu_id  INT NOT NULL,
    plat_id  INT NOT NULL,
    PRIMARY KEY (menu_id, plat_id),
    FOREIGN KEY (menu_id) REFERENCES menu(menu_id)  ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (plat_id) REFERENCES plat(plat_id)  ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : plat_allergene
-- (Relation N-N : allergènes par plat)
-- ============================================================
CREATE TABLE plat_allergene (
    plat_id      INT NOT NULL,
    allergene_id INT NOT NULL,
    PRIMARY KEY (plat_id, allergene_id),
    FOREIGN KEY (plat_id)      REFERENCES plat(plat_id)           ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (allergene_id) REFERENCES allergene(allergene_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : horaire
-- ============================================================
CREATE TABLE horaire (
    horaire_id     INT         NOT NULL AUTO_INCREMENT,
    jour           VARCHAR(20) NOT NULL,
    heure_ouverture VARCHAR(5) NULL COMMENT 'Format HH:MM, NULL = fermé',
    heure_fermeture VARCHAR(5) NULL COMMENT 'Format HH:MM, NULL = fermé',
    ferme          TINYINT(1)  NOT NULL DEFAULT 0,
    PRIMARY KEY (horaire_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO horaire (jour, heure_ouverture, heure_fermeture, ferme) VALUES
    ('Lundi',    '09:00', '18:00', 0),
    ('Mardi',    '09:00', '18:00', 0),
    ('Mercredi', '09:00', '18:00', 0),
    ('Jeudi',    '09:00', '18:00', 0),
    ('Vendredi', '09:00', '20:00', 0),
    ('Samedi',   '10:00', '17:00', 0),
    ('Dimanche', NULL,    NULL,    1);

-- ============================================================
-- TABLE : commande
-- ============================================================
CREATE TABLE commande (
    commande_id        INT           NOT NULL AUTO_INCREMENT,
    numero_commande    VARCHAR(50)   NOT NULL UNIQUE,
    utilisateur_id     INT           NOT NULL,
    menu_id            INT           NOT NULL,
    date_commande      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_prestation    DATE          NOT NULL,
    heure_livraison    TIME          NOT NULL,
    adresse_livraison  VARCHAR(255)  NOT NULL,
    ville_livraison    VARCHAR(100)  NOT NULL,
    nombre_personnes   INT           NOT NULL,
    prix_menu          DECIMAL(10,2) NOT NULL,
    prix_livraison     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    prix_total         DECIMAL(10,2) NOT NULL,
    reduction          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    statut             ENUM(
                           'en_attente',
                           'accepte',
                           'en_preparation',
                           'en_cours_livraison',
                           'livre',
                           'attente_retour_materiel',
                           'terminee',
                           'annulee'
                       ) NOT NULL DEFAULT 'en_attente',
    motif_annulation   TEXT          NULL,
    mode_contact       VARCHAR(50)   NULL COMMENT 'GSM ou mail',
    pret_materiel      TINYINT(1)    NOT NULL DEFAULT 0,
    PRIMARY KEY (commande_id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(utilisateur_id) ON UPDATE CASCADE,
    FOREIGN KEY (menu_id)        REFERENCES menu(menu_id)               ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : suivi_commande
-- (Historique des changements de statut)
-- ============================================================
CREATE TABLE suivi_commande (
    suivi_id     INT         NOT NULL AUTO_INCREMENT,
    commande_id  INT         NOT NULL,
    statut       VARCHAR(60) NOT NULL,
    commentaire  TEXT        NULL,
    modifie_par  INT         NULL COMMENT 'utilisateur_id de l employé/admin',
    date_modif   DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (suivi_id),
    FOREIGN KEY (commande_id) REFERENCES commande(commande_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : avis
-- ============================================================
CREATE TABLE avis (
    avis_id       INT         NOT NULL AUTO_INCREMENT,
    commande_id   INT         NOT NULL UNIQUE,
    utilisateur_id INT        NOT NULL,
    note          TINYINT     NOT NULL CHECK (note BETWEEN 1 AND 5),
    description   TEXT        NOT NULL,
    statut        ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
    created_at    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (avis_id),
    FOREIGN KEY (commande_id)    REFERENCES commande(commande_id)       ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(utilisateur_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : contact
-- (Formulaire de contact depuis le site)
-- ============================================================
CREATE TABLE contact (
    contact_id  INT          NOT NULL AUTO_INCREMENT,
    titre       VARCHAR(150) NOT NULL,
    description TEXT         NOT NULL,
    email       VARCHAR(180) NOT NULL,
    traite      TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (contact_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================================

-- Menus exemples
INSERT INTO menu (titre, description, nombre_personne_min, prix_par_personne, conditions, quantite_restante, theme_id, regime_id) VALUES
(
    'Menu Noël Prestige',
    'Un menu raffiné pour célébrer les fêtes de fin d\'année avec élégance. Foie gras, pintade rôtie et bûche maison au programme.',
    6,
    45.00,
    'Commande à effectuer minimum 7 jours avant la prestation. Livraison en barquettes hermétiques à conserver au réfrigérateur 48h maximum.',
    8,
    2, 1
),
(
    'Menu Pâques en Famille',
    'Célébrez Pâques autour d\'un agneau de lait rôti aux herbes de Provence, accompagné de légumes de saison.',
    4,
    38.00,
    'Commande à effectuer minimum 5 jours avant la prestation.',
    5,
    3, 1
),
(
    'Menu Végétarien du Marché',
    'Un menu 100% végétarien, élaboré avec les produits frais du marché des Capucins de Bordeaux.',
    2,
    28.00,
    'Commande à effectuer minimum 48h avant la prestation.',
    10,
    1, 2
);

-- Plats exemples
INSERT INTO plat (nom, type_plat, prix) VALUES
    ('Velouté de potimarron et foie gras poêlé', 'entree', 12.00),
    ('Pintade rôtie aux cèpes et marrons', 'plat', 22.00),
    ('Bûche maison chocolat-framboise', 'dessert', 9.00),
    ('Salade de betteraves et chèvre chaud', 'entree', 8.00),
    ('Gigot d\'agneau aux herbes de Provence', 'plat', 20.00),
    ('Tarte tatin maison', 'dessert', 7.00),
    ('Velouté d\'asperges et œuf poché', 'entree', 9.00),
    ('Risotto aux champignons des bois', 'plat', 16.00),
    ('Mousse au chocolat noir vegan', 'dessert', 6.00);

-- Association menus / plats
INSERT INTO menu_plat VALUES (1,1),(1,2),(1,3),(2,4),(2,5),(2,6),(3,7),(3,8),(3,9);

-- Allergènes des plats
INSERT INTO plat_allergene VALUES
    (1,3),(1,7),   -- velouté : oeufs, lait
    (2,8),          -- pintade : fruits à coque
    (3,3),(3,7),   -- bûche : oeufs, lait
    (4,7),          -- betterave chèvre : lait
    (7,3),(7,7),   -- velouté asperges : oeufs, lait
    (8,7),          -- risotto : lait
    (9,8);          -- mousse vegan : fruits à coque

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- FIN DU FICHIER
-- ============================================================
