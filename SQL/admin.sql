-- =====================================================================
-- Tables nécessaires à la partie ADMINISTRATEUR (à exécuter une seule fois
-- sur la base `sae`, APRÈS avoir importé sae.sql).
-- Les CREATE TABLE sont rejouables, mais NE RELANCEZ PAS ce script après avoir modifié la matrice des permissions
-- (les autorisations de départ seraient réinsérées).
-- =====================================================================
SET NAMES utf8mb4;

-- NB : si une jointure échoue avec « Illegal mix of collations », convertissez ces tables :
--   ALTER TABLE JOURNAL CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci;  (idem DEMANDE_RGPD)

-- Journal d'activité (connexions, actions admin, RGPD…) ---------------
CREATE TABLE IF NOT EXISTS JOURNAL (
  id_journal      BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur  VARCHAR(50)  NULL,                 -- pas de FK : on garde la trace même si le compte est anonymisé
  type_evenement  VARCHAR(30)  NOT NULL,             -- connexion | compte | role | experimentation | parametre | rgpd | acces
  action_journal  VARCHAR(255) NOT NULL,
  adresse_ip      VARCHAR(45)  NULL,
  resultat        VARCHAR(10)  NOT NULL DEFAULT 'succes',   -- succes | echec
  date_debut      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_fin        DATETIME     NULL,
  INDEX idx_journal_date (date_debut),
  INDEX idx_journal_user (id_utilisateur),
  INDEX idx_journal_type (type_evenement, resultat, date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Paramètres de l'application (clé / valeur) --------------------------
CREATE TABLE IF NOT EXISTS PARAMETRE (
  cle     VARCHAR(100) PRIMARY KEY,
  valeur  TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Libellés personnalisables de l'interface ----------------------------
CREATE TABLE IF NOT EXISTS LIBELLE (
  cle           VARCHAR(100) PRIMARY KEY,
  defaut        VARCHAR(255) NOT NULL,
  personnalise  VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Adaptations des tables existantes ----------------------------------
-- 1) Un hash PHP (password_hash) fait 60 caractères : la colonne était en VARCHAR(50).
ALTER TABLE UTILISATEUR MODIFY mot_de_passe_hash VARCHAR(255) DEFAULT NULL;
-- 2) Les modèles globaux sont la table existante MODELE_EXPERIMENTATION : on lui ajoute un statut (archivage).
ALTER TABLE MODELE_EXPERIMENTATION ADD COLUMN IF NOT EXISTS statut_modele VARCHAR(12) NOT NULL DEFAULT 'publie';  -- brouillon | publie | archive

-- Rôles et permissions -------------------------------------------------
CREATE TABLE IF NOT EXISTS ROLE_APP (
  cle_role  VARCHAR(30) PRIMARY KEY,                 -- valeur stockée dans UTILISATEUR.role_utilisateur
  libelle   VARCHAR(60) NOT NULL,
  systeme   TINYINT(1) NOT NULL DEFAULT 0            -- 1 = rôle d'origine, non supprimable
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS PERMISSION (
  code_permission VARCHAR(50) PRIMARY KEY,
  libelle         VARCHAR(120) NOT NULL,
  categorie       VARCHAR(40)  NOT NULL,
  ordre           INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ROLE_PERMISSION (
  cle_role        VARCHAR(30) NOT NULL,
  code_permission VARCHAR(50) NOT NULL,
  PRIMARY KEY (cle_role, code_permission),
  FOREIGN KEY (cle_role) REFERENCES ROLE_APP(cle_role) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (code_permission) REFERENCES PERMISSION(code_permission) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Interfaces externes (LimeSurvey, SSO, SMTP…) -------------------------
CREATE TABLE IF NOT EXISTS SERVICE_EXTERNE (
  code_service   VARCHAR(30) PRIMARY KEY,
  nom_service    VARCHAR(80)  NOT NULL,
  description    VARCHAR(160) NULL,
  config         TEXT NULL,                          -- JSON (champs non secrets)
  secret_chiffre TEXT NULL,                          -- mot de passe / jeton, chiffré (AES-256-GCM)
  derniere_synchro DATETIME NULL,
  dernier_test   DATETIME NULL,
  test_ok        TINYINT(1) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Demandes RGPD (accès / suppression de données) -----------------------
CREATE TABLE IF NOT EXISTS DEMANDE_RGPD (
  id_demande       INT AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur   VARCHAR(50) NOT NULL,
  type_demande     VARCHAR(12) NOT NULL,             -- acces | suppression
  date_demande     DATE NOT NULL,
  statut_demande   VARCHAR(12) NOT NULL DEFAULT 'en_attente',   -- en_attente | traitee | refusee
  date_traitement  DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Données initiales
-- ---------------------------------------------------------------------
INSERT IGNORE INTO ROLE_APP (cle_role, libelle, systeme) VALUES
 ('participant','Participant',1), ('chercheur','Enseignant-chercheur',1), ('ingenieur','Gestionnaire / Ingénieur',1),
 ('responsable','Responsable d’équipe',1), ('directeur','Directeur de laboratoire',1), ('admin','Administrateur',1);

INSERT IGNORE INTO PERMISSION (code_permission, libelle, categorie, ordre) VALUES
 ('exp_consulter_inscrire','Consulter et s’inscrire aux expérimentations','Expérimentations',10),
 ('exp_gerer','Créer et gérer ses expérimentations','Expérimentations',20),
 ('exp_valider_inscriptions','Valider les inscriptions et les créneaux','Expérimentations',30),
 ('retrib_gerer','Gérer les rétributions des participants','Expérimentations',40),
 ('ressources_labo','Gérer les ressources du laboratoire','Laboratoire',50),
 ('exp_equipe','Consulter les expérimentations de l’équipe','Laboratoire',60),
 ('exp_labo','Consulter les expérimentations du laboratoire','Laboratoire',70),
 ('stats','Accéder aux statistiques','Suivi',80),
 ('rapports','Accéder aux rapports d’activité','Suivi',90),
 ('admin_comptes','Gérer les comptes, rôles et permissions','Administration',100),
 ('admin_journaux','Accéder aux journaux d’activité','Administration',110),
 ('admin_parametres','Paramétrer l’application et les modèles globaux','Administration',120),
 ('admin_rgpd','Assurer la conformité RGPD','Administration',130);

-- Matrice d'origine (identique à l'ancienne page statique) + RGPD pour l'admin
INSERT IGNORE INTO ROLE_PERMISSION (cle_role, code_permission) VALUES
 ('participant','exp_consulter_inscrire'),
 ('chercheur','exp_gerer'),('chercheur','exp_valider_inscriptions'),('chercheur','retrib_gerer'),('chercheur','stats'),
 ('ingenieur','exp_valider_inscriptions'),('ingenieur','ressources_labo'),('ingenieur','exp_labo'),
 ('responsable','exp_equipe'),('responsable','stats'),('responsable','rapports'),
 ('directeur','exp_equipe'),('directeur','exp_labo'),('directeur','stats'),('directeur','rapports'),
 ('admin','stats'),('admin','rapports'),('admin','admin_comptes'),('admin','admin_journaux'),('admin','admin_parametres'),('admin','admin_rgpd');

INSERT IGNORE INTO LIBELLE (cle, defaut, personnalise) VALUES
 ('login.bouton','Se connecter','Connexion'),
 ('experience.creer','Créer une expérimentation','Nouvelle expérience');

INSERT IGNORE INTO SERVICE_EXTERNE (code_service, nom_service, description) VALUES
 ('limesurvey','LimeSurvey','Questionnaires et résultats liés aux expérimentations'),
 ('sso','Authentification unique','Identifiants de l’université (SSO)'),
 ('smtp','Serveur de courriel (SMTP)','Notifications et messages aux participants'),
 ('restitutions','Envoi des restitutions','Courriers et rapports');
