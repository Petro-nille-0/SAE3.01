
-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : sam. 02 jan. 2027 à 12:08
-- Version du serveur : 10.11.19-MariaDB
-- Version de PHP : 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `sae`
--

-- --------------------------------------------------------

--
-- Structure de la table `composer_`
--

CREATE TABLE `composer_` (
  `id_equipe` varchar(50) NOT NULL,
  `id_utilisateur` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `composer_`
--

INSERT INTO `composer_` (`id_equipe`, `id_utilisateur`) VALUES
('EQ01', 'U01'),
('EQ01', 'U24'),
('EQ02', 'U01'),
('EQ02', 'U02'),
('EQ02', 'U24'),
('EQ03', 'U02'),
('EQ03', 'U04'),
('EQ04', 'U03'),
('EQ05', 'U03'),
('EQ06', 'U04'),
('EQ07', 'U04'),
('EQ08', 'U05'),
('EQ09', 'U05'),
('EQ10', 'U01');

-- --------------------------------------------------------

--
-- Structure de la table `creneau`
--

CREATE TABLE `creneau` (
  `id_creneau` varchar(50) NOT NULL,
  `date_creneau` date DEFAULT NULL,
  `heure_debut` time DEFAULT NULL,
  `heure_fin` time DEFAULT NULL,
  `nb_places` int(11) DEFAULT NULL,
  `est_annule` varchar(50) DEFAULT NULL,
  `date_validation_creneau` date DEFAULT NULL,
  `id_utilisateur` varchar(50) NOT NULL,
  `id_exp` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `creneau`
--

INSERT INTO `creneau` (`id_creneau`, `date_creneau`, `heure_debut`, `heure_fin`, `nb_places`, `est_annule`, `date_validation_creneau`, `id_utilisateur`, `id_exp`) VALUES
('C01', '2025-11-20', '09:00:00', '09:45:00', 3, 'NON', '2025-11-10', 'U01', 'EXP01'),
('C02', '2025-11-20', '10:00:00', '10:45:00', 3, 'NON', '2025-11-10', 'U01', 'EXP01'),
('C03', '2025-11-25', '14:00:00', '15:00:00', 1, 'NON', '2025-11-15', 'U02', 'EXP02'),
('C04', '2025-11-26', '14:00:00', '15:00:00', 1, 'NON', '2025-11-15', 'U02', 'EXP02'),
('C05', '2026-01-12', '11:00:00', '11:30:00', 4, 'NON', '2025-12-20', 'U02', 'EXP03'),
('C06', '2025-12-02', '09:00:00', '09:45:00', 3, 'OUI', '2025-11-10', 'U01', 'EXP01'),
('C07', '2025-12-10', '13:30:00', '15:00:00', 8, 'NON', '2025-12-01', 'U03', 'EXP05'),
('C08', '2025-12-15', '10:00:00', '10:50:00', 1, 'NON', '2025-12-05', 'U03', 'EXP06'),
('C09', '2026-02-03', '15:00:00', '15:35:00', 2, 'NON', '2026-01-20', 'U04', 'EXP08'),
('C10', '2026-02-10', '09:00:00', '09:40:00', 5, 'NON', '2026-01-25', 'U04', 'EXP10'),
('C11', '2026-02-17', '14:00:00', '14:40:00', 5, 'NON', '2026-01-25', 'U04', 'EXP10'),
('C12', '2026-03-05', '16:00:00', '16:20:00', 10, 'NON', '2026-02-20', 'U03', 'EXP07'),
('C13', '2027-01-01', '09:00:00', '09:45:00', 3, 'NON', '2026-12-27', 'U01', 'EXP01'),
('C14', '2027-01-01', '14:00:00', '14:45:00', 1, 'NON', '2026-12-27', 'U01', 'EXP01'),
('C15', '2027-01-03', '10:30:00', '11:15:00', 2, 'NON', '2026-12-27', 'U01', 'EXP01'),
('C16', '2027-01-02', '11:00:00', '12:00:00', 2, 'NON', '2026-12-27', 'U02', 'EXP02'),
('C17', '2027-01-05', '15:00:00', '16:00:00', 2, 'NON', '2026-12-27', 'U02', 'EXP02');

-- --------------------------------------------------------

--
-- Structure de la table `demande_rgpd`
--

CREATE TABLE `demande_rgpd` (
  `id_demande` int(11) NOT NULL,
  `id_utilisateur` varchar(50) NOT NULL,
  `type_demande` varchar(12) NOT NULL,
  `date_demande` date NOT NULL,
  `statut_demande` varchar(12) NOT NULL DEFAULT 'en_attente',
  `date_traitement` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `document`
--

CREATE TABLE `document` (
  `id_document` varchar(50) NOT NULL,
  `titre_document` varchar(50) DEFAULT NULL,
  `type_document` varchar(50) DEFAULT NULL,
  `nom_fichier` varchar(50) DEFAULT NULL,
  `chemin_fichier` varchar(50) DEFAULT NULL,
  `date_ajout_document` varchar(50) DEFAULT NULL,
  `id_exp` varchar(50) NOT NULL,
  `id_utilisateur` varchar(50) NOT NULL,
  `est_public` varchar(3) NOT NULL DEFAULT 'NON'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `document`
--

INSERT INTO `document` (`id_document`, `titre_document`, `type_document`, `nom_fichier`, `chemin_fichier`, `date_ajout_document`, `id_exp`, `id_utilisateur`, `est_public`) VALUES
('D01', 'Notice d\'information EXP01', 'notice', 'notice_exp01.pdf', '/docs/exp01/notice_exp01.pdf', '2025-09-12', 'EXP01', 'U01', 'OUI'),
('D02', 'Formulaire de consentement', 'consentement', 'consent_exp01.pdf', '/docs/exp01/consent_exp01.pdf', '2025-09-12', 'EXP01', 'U01', 'OUI'),
('D03', 'Guide d\'entretien', 'protocole', 'guide_exp02.docx', '/docs/exp02/guide_exp02.docx', '2025-09-22', 'EXP02', 'U02', 'NON'),
('D04', 'Notice d\'information EXP03', 'notice', 'notice_exp03.pdf', '/docs/exp03/notice_exp03.pdf', '2025-11-06', 'EXP03', 'U02', 'OUI'),
('D05', 'Consentement IRM', 'consentement', 'consent_exp04.pdf', '/docs/exp04/consent_exp04.pdf', '2025-06-02', 'EXP04', 'U03', 'OUI'),
('D06', 'Protocole focus group', 'protocole', 'proto_exp05.pdf', '/docs/exp05/proto_exp05.pdf', '2025-10-03', 'EXP05', 'U03', 'NON'),
('D07', 'Notice d\'information EXP06', 'notice', 'notice_exp06.pdf', '/docs/exp06/notice_exp06.pdf', '2025-10-16', 'EXP06', 'U03', 'OUI'),
('D08', 'Questionnaire de stress', 'questionnaire', 'quest_exp07.pdf', '/docs/exp07/quest_exp07.pdf', '2026-01-06', 'EXP07', 'U04', 'OUI'),
('D09', 'Liste de vocabulaire', 'protocole', 'vocab_exp08.xlsx', '/docs/exp08/vocab_exp08.xlsx', '2025-11-21', 'EXP08', 'U04', 'NON'),
('D10', 'Notice d\'information EXP10', 'notice', 'notice_exp10.pdf', '/docs/exp10/notice_exp10.pdf', '2026-01-16', 'EXP10', 'U04', 'OUI');

-- --------------------------------------------------------

--
-- Structure de la table `employer`
--

CREATE TABLE `employer` (
  `id_langue` varchar(50) NOT NULL,
  `id_exp` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `employer`
--

INSERT INTO `employer` (`id_langue`, `id_exp`) VALUES
('LG01', 'EXP01'),
('LG01', 'EXP02'),
('LG01', 'EXP03'),
('LG01', 'EXP04'),
('LG01', 'EXP05'),
('LG01', 'EXP06'),
('LG01', 'EXP07'),
('LG01', 'EXP08'),
('LG01', 'EXP09'),
('LG01', 'EXP10'),
('LG02', 'EXP02'),
('LG02', 'EXP06'),
('LG02', 'EXP10'),
('LG03', 'EXP08');

-- --------------------------------------------------------

--
-- Structure de la table `equipe`
--

CREATE TABLE `equipe` (
  `id_equipe` varchar(50) NOT NULL,
  `nom_equipe` varchar(50) DEFAULT NULL,
  `id_labo` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `equipe`
--

INSERT INTO `equipe` (`id_equipe`, `nom_equipe`, `id_labo`) VALUES
('EQ01', 'Perception et Attention', 'LAB01'),
('EQ02', 'Mémoire et Langage', 'LAB01'),
('EQ03', 'Interfaces Homme-Machine', 'LAB02'),
('EQ04', 'Traitement Automatique des Langues', 'LAB02'),
('EQ05', 'Neuro-imagerie', 'LAB03'),
('EQ06', 'Bilinguisme', 'LAB04'),
('EQ07', 'Pratiques Numériques', 'LAB05'),
('EQ08', 'Facteurs Humains', 'LAB06'),
('EQ09', 'Apprentissage et Didactique', 'LAB07'),
('EQ10', 'Cognition Sociale', 'LAB08');

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `experience_participant`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `experience_participant` (
`Titre` varchar(50)
,`Description` varchar(50)
,`Retribution` varchar(50)
,`Montant` varchar(50)
,`age_min` int(11)
,`age_max` int(11)
,`Laboratoire` varchar(50)
);

-- --------------------------------------------------------

--
-- Structure de la table `experimentation`
--

CREATE TABLE `experimentation` (
  `id_exp` varchar(50) NOT NULL,
  `titre_exp` varchar(50) DEFAULT NULL,
  `description_exp` varchar(50) DEFAULT NULL,
  `statut_exp` varchar(50) DEFAULT NULL,
  `date_creation_exp` date DEFAULT NULL,
  `date_debut_exp` date DEFAULT NULL,
  `date_fin_exp` date DEFAULT NULL,
  `duree_session_min` time DEFAULT NULL,
  `nb_sessions` int(11) DEFAULT NULL,
  `inscription_avec_validation` varchar(50) DEFAULT NULL,
  `type_retribution` varchar(50) DEFAULT NULL,
  `montant_retribution_prevu` varchar(50) DEFAULT NULL,
  `age_min` int(11) DEFAULT NULL,
  `age_max` int(11) DEFAULT NULL,
  `genre_requis` varchar(50) DEFAULT NULL,
  `consentement_requis` varchar(50) DEFAULT NULL,
  `id_modele` varchar(50) NOT NULL,
  `id_equipe` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `experimentation`
--

INSERT INTO `experimentation` (`id_exp`, `titre_exp`, `description_exp`, `statut_exp`, `date_creation_exp`, `date_debut_exp`, `date_fin_exp`, `duree_session_min`, `nb_sessions`, `inscription_avec_validation`, `type_retribution`, `montant_retribution_prevu`, `age_min`, `age_max`, `genre_requis`, `consentement_requis`, `id_modele`, `id_equipe`) VALUES
('EXP01', 'Attention visuelle et distracteurs', 'Attention sélective', 'en_cours', '2025-09-10', '2025-10-01', '2026-03-31', '00:45:00', 1, 'NON', 'bon_achat', '15', 18, 35, NULL, 'OUI', 'MOD01', 'EQ01'),
('EXP02', 'Acquisition d\'une langue seconde', 'Entretiens bilinguisme', 'en_cours', '2025-09-20', '2025-10-15', '2026-04-30', '01:00:00', 2, 'OUI', 'virement', '30', 18, 60, NULL, 'OUI', 'MOD02', 'EQ02'),
('EXP03', 'Ergonomie d\'une application mobile', 'Test d\'une interface', 'planifiee', '2025-11-05', '2026-01-10', '2026-02-28', '00:30:00', 3, 'OUI', 'aucune', '0', 18, 99, NULL, 'OUI', 'MOD03', 'EQ03'),
('EXP04', 'Mémoire de travail', 'Tâches de mémoire en IRM', 'terminee', '2025-06-01', '2025-07-01', '2025-09-15', '01:00:00', 1, 'OUI', 'virement', '50', 20, 40, 'F', 'OUI', 'MOD07', 'EQ04'),
('EXP05', 'Usages des réseaux sociaux', 'Focus group étudiants', 'en_cours', '2025-10-01', '2025-11-01', '2026-01-31', '01:30:00', 1, 'OUI', 'bon_achat', '20', 18, 30, NULL, 'OUI', 'MOD04', 'EQ05'),
('EXP06', 'Lecture sur écran', 'Suivi du regard à la lecture', 'en_cours', '2025-10-15', '2025-11-10', '2026-02-28', '00:50:00', 1, 'NON', 'bon_achat', '15', 18, 50, NULL, 'OUI', 'MOD08', 'EQ06'),
('EXP07', 'Stress et performance', 'Questionnaire et tâche', 'planifiee', '2026-01-05', '2026-03-01', '2026-05-31', '00:20:00', 1, 'NON', 'aucune', '0', 18, 65, NULL, 'OUI', 'MOD05', 'EQ07'),
('EXP08', 'Apprentissage du vocabulaire', 'Rappel à J+1, J+7, J+30', 'en_cours', '2025-11-20', '2025-12-01', '2026-03-15', '00:35:00', 3, 'OUI', 'virement', '45', 18, 40, NULL, 'OUI', 'MOD10', 'EQ08'),
('EXP09', 'Prise de décision en groupe', 'Observation d\'équipes', 'terminee', '2025-05-10', '2025-06-01', '2025-08-30', '02:00:00', 1, 'OUI', 'bon_achat', '25', 20, 55, NULL, 'OUI', 'MOD09', 'EQ09'),
('EXP10', 'Navigation sur site e-commerce', 'Test utilisateur', 'en_cours', '2026-01-15', '2026-02-01', '2026-04-15', '00:40:00', 2, 'NON', 'bon_achat', '20', 18, 70, NULL, 'OUI', 'MOD06', 'EQ10');

-- --------------------------------------------------------

--
-- Structure de la table `inscription`
--

CREATE TABLE `inscription` (
  `id_inscription` varchar(50) NOT NULL,
  `date_inscription` date DEFAULT NULL,
  `statut_inscription` varchar(50) DEFAULT NULL,
  `consentement_exp_donne` varchar(50) DEFAULT NULL,
  `est_present` varchar(50) DEFAULT NULL,
  `commentaire_incident` varchar(50) DEFAULT NULL,
  `id_creneau` varchar(50) NOT NULL,
  `id_retribution` varchar(50) DEFAULT NULL,
  `id_utilisateur` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `inscription`
--

INSERT INTO `inscription` (`id_inscription`, `date_inscription`, `statut_inscription`, `consentement_exp_donne`, `est_present`, `commentaire_incident`, `id_creneau`, `id_retribution`, `id_utilisateur`) VALUES
('I01', '2025-11-05', 'validee', 'OUI', 'OUI', NULL, 'C01', 'R01', 'U06'),
('I02', '2025-11-06', 'validee', 'OUI', 'OUI', NULL, 'C01', 'R02', 'U07'),
('I03', '2025-11-07', 'validee', 'OUI', 'NON', 'Absent non excusé', 'C02', 'R03', 'U08'),
('I04', '2025-11-12', 'validee', 'OUI', 'OUI', NULL, 'C03', 'R04', 'U09'),
('I05', '2025-11-13', 'en_attente', 'OUI', NULL, NULL, 'C04', 'R05', 'U10'),
('I06', '2025-12-18', 'validee', 'OUI', NULL, NULL, 'C05', 'R06', 'U11'),
('I07', '2025-12-02', 'validee', 'OUI', 'OUI', NULL, 'C07', 'R07', 'U13'),
('I08', '2025-12-03', 'validee', 'OUI', 'OUI', NULL, 'C07', 'R08', 'U14'),
('I09', '2025-12-08', 'validee', 'OUI', 'OUI', 'Retard de 10 min', 'C08', 'R09', 'U15'),
('I10', '2026-01-25', 'validee', 'OUI', 'OUI', NULL, 'C09', 'R10', 'U16'),
('I11', '2026-01-28', 'refusee', 'OUI', NULL, NULL, 'C10', 'R11', 'U17'),
('I12', '2026-02-25', 'en_attente', 'OUI', NULL, NULL, 'C12', 'R12', 'U18'),
('I13', '2026-12-27', 'validee', 'OUI', NULL, NULL, 'C16', NULL, 'U22'),
('I14', '2027-01-02', 'validee', 'OUI', NULL, NULL, 'C17', NULL, 'U22');

-- --------------------------------------------------------

--
-- Structure de la table `journal`
--

CREATE TABLE `journal` (
  `id_journal` bigint(20) NOT NULL,
  `id_utilisateur` varchar(50) DEFAULT NULL,
  `type_evenement` varchar(30) NOT NULL,
  `action_journal` varchar(255) NOT NULL,
  `adresse_ip` varchar(45) DEFAULT NULL,
  `resultat` varchar(10) NOT NULL DEFAULT 'succes',
  `date_debut` datetime NOT NULL DEFAULT current_timestamp(),
  `date_fin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `journal`
--

INSERT INTO `journal` (`id_journal`, `id_utilisateur`, `type_evenement`, `action_journal`, `adresse_ip`, `resultat`, `date_debut`, `date_fin`) VALUES
(1, 'U22', 'connexion', 'Déconnexion', '::1', 'succes', '2026-12-30 22:21:01', NULL),
(2, 'U23', 'connexion', 'Session ouverte', '::1', 'succes', '2026-12-30 22:21:18', '2026-12-30 22:21:26'),
(3, 'U23', 'connexion', 'Déconnexion', '::1', 'succes', '2026-12-30 22:21:26', NULL),
(4, 'U24', 'connexion', 'Connexion refusée (espace indisponible pour le rôle « chercheur »)', '::1', 'echec', '2026-12-30 22:21:46', NULL),
(5, NULL, 'connexion', 'Tentative de connexion échouée', '::1', 'echec', '2026-12-30 22:28:20', NULL),
(6, 'U24', 'connexion', 'Connexion refusée (espace indisponible pour le rôle « chercheur »)', '::1', 'echec', '2026-12-30 22:28:50', NULL),
(7, 'U24', 'connexion', 'Connexion refusée (espace indisponible pour le rôle « chercheur »)', '::1', 'echec', '2026-12-30 22:30:54', NULL),
(8, NULL, 'connexion', 'Tentative de connexion échouée', '::1', 'echec', '2026-12-31 13:07:28', NULL),
(9, NULL, 'connexion', 'Tentative de connexion échouée', '::1', 'echec', '2026-12-31 13:07:39', NULL),
(10, 'U24', 'connexion', 'Session ouverte', '::1', 'succes', '2026-12-31 13:07:57', NULL),
(11, 'U24', 'connexion', 'Session ouverte', '::1', 'succes', '2027-01-02 11:52:11', '2027-01-02 11:55:13'),
(12, 'U24', 'connexion', 'Déconnexion', '::1', 'succes', '2027-01-02 11:55:13', NULL),
(13, 'U22', 'connexion', 'Session ouverte', '::1', 'succes', '2027-01-02 11:55:20', '2027-01-02 11:55:49'),
(14, 'U22', 'connexion', 'Déconnexion', '::1', 'succes', '2027-01-02 11:55:49', NULL),
(15, 'U24', 'connexion', 'Session ouverte', '::1', 'succes', '2027-01-02 11:56:05', '2027-01-02 12:05:06'),
(16, 'U24', 'connexion', 'Déconnexion', '::1', 'succes', '2027-01-02 12:05:06', NULL),
(17, 'U22', 'connexion', 'Session ouverte', '::1', 'succes', '2027-01-02 12:05:09', '2027-01-02 12:05:27'),
(18, 'U22', 'connexion', 'Déconnexion', '::1', 'succes', '2027-01-02 12:05:27', NULL),
(19, 'U24', 'connexion', 'Tentative de connexion échouée', '::1', 'echec', '2027-01-02 12:05:44', NULL),
(20, 'U24', 'connexion', 'Tentative de connexion échouée', '::1', 'echec', '2027-01-02 12:05:51', NULL),
(21, 'U24', 'connexion', 'Session ouverte', '::1', 'succes', '2027-01-02 12:05:58', '2027-01-02 12:07:15'),
(22, 'U24', 'connexion', 'Déconnexion', '::1', 'succes', '2027-01-02 12:07:15', NULL),
(23, 'U22', 'connexion', 'Session ouverte', '::1', 'succes', '2027-01-02 12:07:17', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `laboratoire_`
--

CREATE TABLE `laboratoire_` (
  `id_labo` varchar(50) NOT NULL,
  `nom_labo` varchar(50) DEFAULT NULL,
  `sigle_labo` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `laboratoire_`
--

INSERT INTO `laboratoire_` (`id_labo`, `nom_labo`, `sigle_labo`) VALUES
('LAB01', 'Laboratoire de Psychologie Cognitive', 'LPC'),
('LAB02', 'Laboratoire d\'Informatique et Interaction', 'LII'),
('LAB03', 'Laboratoire de Neurosciences', 'LNS'),
('LAB04', 'Laboratoire de Linguistique Appliquée', 'LLA'),
('LAB05', 'Laboratoire de Sociologie des Usages', 'LSU'),
('LAB06', 'Laboratoire d\'Ergonomie', 'LERGO'),
('LAB07', 'Laboratoire de Sciences de l\'Éducation', 'LSE'),
('LAB08', 'Laboratoire de Psychologie Sociale', 'LPS'),
('LAB09', 'Laboratoire de Biomécanique', 'LBM'),
('LAB10', 'Laboratoire de Sciences du Sport', 'LSS');

-- --------------------------------------------------------

--
-- Structure de la table `langue`
--

CREATE TABLE `langue` (
  `id_langue` varchar(50) NOT NULL,
  `libelle_langue` varchar(50) DEFAULT NULL,
  `code_langue` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `langue`
--

INSERT INTO `langue` (`id_langue`, `libelle_langue`, `code_langue`) VALUES
('LG01', 'Français', 'fr'),
('LG02', 'Anglais', 'en'),
('LG03', 'Espagnol', 'es'),
('LG04', 'Allemand', 'de'),
('LG05', 'Arabe', 'ar'),
('LG06', 'Italien', 'it'),
('LG07', 'Portugais', 'pt'),
('LG08', 'Chinois', 'zh'),
('LG09', 'Russe', 'ru'),
('LG10', 'Japonais', 'ja');

-- --------------------------------------------------------

--
-- Structure de la table `libelle`
--

CREATE TABLE `libelle` (
  `cle` varchar(100) NOT NULL,
  `defaut` varchar(255) NOT NULL,
  `personnalise` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `libelle`
--

INSERT INTO `libelle` (`cle`, `defaut`, `personnalise`) VALUES
('experience.creer', 'Créer une expérimentation', 'Nouvelle expérience'),
('login.bouton', 'Se connecter', 'Connexion');

-- --------------------------------------------------------

--
-- Structure de la table `modele_experimentation`
--

CREATE TABLE `modele_experimentation` (
  `id_modele` varchar(50) NOT NULL,
  `nom_modele` varchar(50) DEFAULT NULL,
  `description_modele` varchar(50) DEFAULT NULL,
  `duree_session_defaut` time DEFAULT NULL,
  `nb_session_defaut` int(11) DEFAULT NULL,
  `statut_modele` varchar(12) NOT NULL DEFAULT 'publie'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `modele_experimentation`
--

INSERT INTO `modele_experimentation` (`id_modele`, `nom_modele`, `description_modele`, `duree_session_defaut`, `nb_session_defaut`, `statut_modele`) VALUES
('MOD01', 'Test comportemental', 'Tâche sur ordinateur', '00:45:00', 1, 'publie'),
('MOD02', 'Entretien individuel', 'Entretien semi-directif', '01:00:00', 2, 'publie'),
('MOD03', 'Étude longitudinale', 'Suivi sur plusieurs séances', '00:30:00', 5, 'publie'),
('MOD04', 'Focus group', 'Discussion en groupe', '01:30:00', 1, 'publie'),
('MOD05', 'Questionnaire en ligne', 'Questionnaire à remplir', '00:20:00', 1, 'publie'),
('MOD06', 'Test utilisateur', 'Test d\'une interface', '00:40:00', 2, 'publie'),
('MOD07', 'Enregistrement EEG', 'Mesure de l\'activité cérébrale', '01:30:00', 1, 'publie'),
('MOD08', 'Eye-tracking', 'Suivi du regard', '00:50:00', 1, 'publie'),
('MOD09', 'Observation', 'Observation en situation', '02:00:00', 1, 'publie'),
('MOD10', 'Test de mémoire', 'Tâches de rappel', '00:35:00', 3, 'publie');

-- --------------------------------------------------------

--
-- Structure de la table `notification`
--

CREATE TABLE `notification` (
  `id_notification` int(11) NOT NULL,
  `id_utilisateur` varchar(50) NOT NULL,
  `id_expediteur` varchar(50) DEFAULT NULL,
  `emetteur` varchar(30) NOT NULL,
  `est_retard` tinyint(1) NOT NULL DEFAULT 0,
  `titre` varchar(150) NOT NULL,
  `message` varchar(500) NOT NULL,
  `lien` varchar(255) DEFAULT NULL,
  `lue` tinyint(1) NOT NULL DEFAULT 0,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `notification`
--

INSERT INTO `notification` (`id_notification`, `id_utilisateur`, `id_expediteur`, `emetteur`, `est_retard`, `titre`, `message`, `lien`, `lue`, `date_creation`) VALUES
(1, 'U22', NULL, 'systeme', 0, 'Livrable en attente', 'Un de vos livrables est en cours d’évaluation par votre responsable d’équipe', NULL, 1, '2026-12-23 20:28:39'),
(2, 'U22', NULL, 'systeme', 1, 'La tâche “Tâche 1” (Expérience 1) est en retard', 'Une de vos tâches liées à l’Expérience 1 est en retard de 3 jours', 'index.php?page=projet&id=EXP01', 1, '2026-12-23 20:28:39'),
(3, 'U22', NULL, 'directeur', 0, 'Votre projet “ExpérienceTest” a été approuvé !', 'Le Directeur de Laboratoire a approuvé la création de votre projet.', NULL, 1, '2026-12-23 20:28:39'),
(4, 'U22', NULL, 'systeme', 0, 'Demande d’inscription envoyée : Acquisition d\'une langue seconde', 'Votre demande pour le créneau du 02/01/2027 de 11:00 à 12:00 est en attente de validation.', 'index.php?page=projet&id=EXP02', 1, '2026-12-27 18:21:14'),
(5, 'U22', NULL, 'systeme', 0, 'Demande d’inscription envoyée : Acquisition d\'une langue seconde', 'Votre demande pour le créneau du 05/01/2027 de 15:00 à 16:00 est en attente de validation.', 'index.php?page=projet&id=EXP02', 0, '2027-01-02 11:55:41'),
(6, 'U01', 'U22', 'systeme', 0, 'Nouvelle demande d’inscription : Acquisition d\'une langue seconde', 'Elouan Corderoch demande à participer au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 11:55:41'),
(7, 'U02', 'U22', 'systeme', 0, 'Nouvelle demande d’inscription : Acquisition d\'une langue seconde', 'Elouan Corderoch demande à participer au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 11:55:41'),
(8, 'U24', 'U22', 'systeme', 0, 'Nouvelle demande d’inscription : Acquisition d\'une langue seconde', 'Elouan Corderoch demande à participer au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 11:55:41'),
(9, 'U01', 'U22', 'systeme', 0, 'Inscription annulée : Acquisition d\'une langue seconde', 'Elouan Corderoch a annulé son inscription au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 12:05:20'),
(10, 'U02', 'U22', 'systeme', 0, 'Inscription annulée : Acquisition d\'une langue seconde', 'Elouan Corderoch a annulé son inscription au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 12:05:20'),
(11, 'U24', 'U22', 'systeme', 0, 'Inscription annulée : Acquisition d\'une langue seconde', 'Elouan Corderoch a annulé son inscription au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 12:05:20'),
(12, 'U22', NULL, 'systeme', 0, 'Demande d’inscription envoyée : Acquisition d\'une langue seconde', 'Votre demande pour le créneau du 05/01/2027 de 15:00 à 16:00 est en attente de validation.', 'index.php?page=projet&id=EXP02', 0, '2027-01-02 12:05:22'),
(13, 'U01', 'U22', 'systeme', 0, 'Nouvelle demande d’inscription : Acquisition d\'une langue seconde', 'Elouan Corderoch demande à participer au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 12:05:22'),
(14, 'U02', 'U22', 'systeme', 0, 'Nouvelle demande d’inscription : Acquisition d\'une langue seconde', 'Elouan Corderoch demande à participer au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 12:05:22'),
(15, 'U24', 'U22', 'systeme', 0, 'Nouvelle demande d’inscription : Acquisition d\'une langue seconde', 'Elouan Corderoch demande à participer au créneau du 05/01/2027 de 15:00 à 16:00.', 'inscriptions.php?id=EXP02', 0, '2027-01-02 12:05:22'),
(16, 'U22', 'U24', 'chercheur', 0, 'Inscription validée', 'Votre inscription au créneau du mar. 05/01/2027 de 15:00 à 16:00 est validée.', 'index.php?page=projet&id=EXP02', 0, '2027-01-02 12:07:00');

-- --------------------------------------------------------

--
-- Structure de la table `parametre`
--

CREATE TABLE `parametre` (
  `cle` varchar(100) NOT NULL,
  `valeur` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `parler`
--

CREATE TABLE `parler` (
  `id_langue` varchar(50) NOT NULL,
  `id_utilisateur` varchar(50) NOT NULL,
  `niveau_langue` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `parler`
--

INSERT INTO `parler` (`id_langue`, `id_utilisateur`, `niveau_langue`) VALUES
('LG01', 'U01', 'natif'),
('LG01', 'U02', 'natif'),
('LG01', 'U03', 'C2'),
('LG01', 'U06', 'natif'),
('LG01', 'U07', 'natif'),
('LG01', 'U09', 'natif'),
('LG01', 'U10', 'C2'),
('LG01', 'U11', 'natif'),
('LG01', 'U13', 'C1'),
('LG02', 'U01', 'C1'),
('LG02', 'U06', 'B2'),
('LG02', 'U09', 'C1'),
('LG03', 'U03', 'natif'),
('LG03', 'U07', 'B1'),
('LG04', 'U02', 'B2'),
('LG05', 'U10', 'natif'),
('LG06', 'U14', 'B2'),
('LG07', 'U16', 'natif'),
('LG08', 'U13', 'natif'),
('LG10', 'U19', 'A2');

-- --------------------------------------------------------

--
-- Structure de la table `participer`
--

CREATE TABLE `participer` (
  `id_utilisateur` varchar(50) NOT NULL,
  `id_exp` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `participer`
--

INSERT INTO `participer` (`id_utilisateur`, `id_exp`) VALUES
('U06', 'EXP01'),
('U07', 'EXP01'),
('U08', 'EXP01'),
('U09', 'EXP02'),
('U10', 'EXP02'),
('U11', 'EXP03'),
('U13', 'EXP05'),
('U14', 'EXP05'),
('U15', 'EXP06'),
('U16', 'EXP10'),
('U17', 'EXP10'),
('U18', 'EXP07'),
('U22', 'EXP02');

-- --------------------------------------------------------

--
-- Structure de la table `permission`
--

CREATE TABLE `permission` (
  `code_permission` varchar(50) NOT NULL,
  `libelle` varchar(120) NOT NULL,
  `categorie` varchar(40) NOT NULL,
  `ordre` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `permission`
--

INSERT INTO `permission` (`code_permission`, `libelle`, `categorie`, `ordre`) VALUES
('admin_comptes', 'Gérer les comptes, rôles et permissions', 'Administration', 100),
('admin_journaux', 'Accéder aux journaux d’activité', 'Administration', 110),
('admin_parametres', 'Paramétrer l’application et les modèles globaux', 'Administration', 120),
('admin_rgpd', 'Assurer la conformité RGPD', 'Administration', 130),
('exp_consulter_inscrire', 'Consulter et s’inscrire aux expérimentations', 'Expérimentations', 10),
('exp_equipe', 'Consulter les expérimentations de l’équipe', 'Laboratoire', 60),
('exp_gerer', 'Créer et gérer ses expérimentations', 'Expérimentations', 20),
('exp_labo', 'Consulter les expérimentations du laboratoire', 'Laboratoire', 70),
('exp_valider_inscriptions', 'Valider les inscriptions et les créneaux', 'Expérimentations', 30),
('rapports', 'Accéder aux rapports d’activité', 'Suivi', 90),
('ressources_labo', 'Gérer les ressources du laboratoire', 'Laboratoire', 50),
('retrib_gerer', 'Gérer les rétributions des participants', 'Expérimentations', 40),
('stats', 'Accéder aux statistiques', 'Suivi', 80);

-- --------------------------------------------------------

--
-- Structure de la table `ressource_labo`
--

CREATE TABLE `ressource_labo` (
  `id_ressource` varchar(50) NOT NULL,
  `nom_ressource` varchar(50) DEFAULT NULL,
  `type_ressource` varchar(50) DEFAULT NULL,
  `localisation_ressource` varchar(50) DEFAULT NULL,
  `capacite_ressource` varchar(50) DEFAULT NULL,
  `disponible` varchar(50) DEFAULT NULL,
  `id_labo` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `ressource_labo`
--

INSERT INTO `ressource_labo` (`id_ressource`, `nom_ressource`, `type_ressource`, `localisation_ressource`, `capacite_ressource`, `disponible`, `id_labo`) VALUES
('RES01', 'Salle de test A', 'salle', 'Bâtiment A - 1er étage', '6', 'OUI', 'LAB01'),
('RES02', 'Salle d\'entretien', 'salle', 'Bâtiment A - RDC', '3', 'OUI', 'LAB01'),
('RES03', 'Eye-tracker Tobii', 'equipement', 'Bâtiment A - Salle A', '1', 'OUI', 'LAB01'),
('RES04', 'Salle usability', 'salle', 'Bâtiment B - 2e étage', '8', 'OUI', 'LAB02'),
('RES05', 'IRM 3 Tesla', 'equipement', 'Bâtiment C - Sous-sol', '1', 'NON', 'LAB03'),
('RES06', 'Casque EEG 64 canaux', 'equipement', 'Bâtiment C - Salle 12', '1', 'OUI', 'LAB03'),
('RES07', 'Salle focus group', 'salle', 'Bâtiment D - RDC', '10', 'OUI', 'LAB05'),
('RES08', 'Cabine audio', 'salle', 'Bâtiment E - 1er étage', '2', 'OUI', 'LAB04'),
('RES09', 'Simulateur ergonomie', 'equipement', 'Bâtiment F - Salle 3', '2', 'OUI', 'LAB06'),
('RES10', 'Salle informatique', 'salle', 'Bâtiment B - RDC', '20', 'OUI', 'LAB02');

-- --------------------------------------------------------

--
-- Structure de la table `retribution`
--

CREATE TABLE `retribution` (
  `id_retribution` varchar(50) NOT NULL,
  `montant_verse` varchar(50) DEFAULT NULL,
  `code_coupon` varchar(50) DEFAULT NULL,
  `date_attribution` varchar(50) DEFAULT NULL,
  `date_envoi` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `retribution`
--

INSERT INTO `retribution` (`id_retribution`, `montant_verse`, `code_coupon`, `date_attribution`, `date_envoi`) VALUES
('R01', '15', 'COUPON-AB12CD', '2025-11-20', '2025-11-22'),
('R02', '15', 'COUPON-EF34GH', '2025-11-20', '2025-11-22'),
('R03', '15', 'COUPON-IJ56KL', '2025-11-20', NULL),
('R04', '30', NULL, '2025-11-25', '2025-11-28'),
('R05', '30', NULL, '2025-11-26', NULL),
('R06', '0', NULL, '2026-01-12', NULL),
('R07', '20', 'COUPON-MN78OP', '2025-12-10', '2025-12-12'),
('R08', '20', 'COUPON-QR90ST', '2025-12-10', '2025-12-12'),
('R09', '45', NULL, '2025-12-15', '2025-12-18'),
('R10', '20', 'COUPON-UV12WX', '2026-02-03', '2026-02-05'),
('R11', '20', 'COUPON-YZ34AB', '2026-02-10', NULL),
('R12', '0', NULL, '2026-03-05', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `role_app`
--

CREATE TABLE `role_app` (
  `cle_role` varchar(30) NOT NULL,
  `libelle` varchar(60) NOT NULL,
  `systeme` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `role_app`
--

INSERT INTO `role_app` (`cle_role`, `libelle`, `systeme`) VALUES
('admin', 'Administrateur', 1),
('chercheur', 'Enseignant-chercheur', 1),
('directeur', 'Directeur de laboratoire', 1),
('ingenieur', 'Gestionnaire / Ingénieur', 1),
('participant', 'Participant', 1),
('responsable', 'Responsable d’équipe', 1);

-- --------------------------------------------------------

--
-- Structure de la table `role_permission`
--

CREATE TABLE `role_permission` (
  `cle_role` varchar(30) NOT NULL,
  `code_permission` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `role_permission`
--

INSERT INTO `role_permission` (`cle_role`, `code_permission`) VALUES
('admin', 'admin_comptes'),
('admin', 'admin_journaux'),
('admin', 'admin_parametres'),
('admin', 'admin_rgpd'),
('admin', 'rapports'),
('admin', 'stats'),
('chercheur', 'exp_gerer'),
('chercheur', 'exp_valider_inscriptions'),
('chercheur', 'retrib_gerer'),
('chercheur', 'stats'),
('directeur', 'exp_equipe'),
('directeur', 'exp_labo'),
('directeur', 'rapports'),
('directeur', 'stats'),
('ingenieur', 'exp_labo'),
('ingenieur', 'exp_valider_inscriptions'),
('ingenieur', 'ressources_labo'),
('participant', 'exp_consulter_inscrire'),
('responsable', 'exp_equipe'),
('responsable', 'rapports'),
('responsable', 'stats');

-- --------------------------------------------------------

--
-- Structure de la table `service_externe`
--

CREATE TABLE `service_externe` (
  `code_service` varchar(30) NOT NULL,
  `nom_service` varchar(80) NOT NULL,
  `description` varchar(160) DEFAULT NULL,
  `config` text DEFAULT NULL,
  `secret_chiffre` text DEFAULT NULL,
  `derniere_synchro` datetime DEFAULT NULL,
  `dernier_test` datetime DEFAULT NULL,
  `test_ok` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `service_externe`
--

INSERT INTO `service_externe` (`code_service`, `nom_service`, `description`, `config`, `secret_chiffre`, `derniere_synchro`, `dernier_test`, `test_ok`) VALUES
('limesurvey', 'LimeSurvey', 'Questionnaires et résultats liés aux expérimentations', NULL, NULL, NULL, NULL, NULL),
('restitutions', 'Envoi des restitutions', 'Courriers et rapports', NULL, NULL, NULL, NULL, NULL),
('smtp', 'Serveur de courriel (SMTP)', 'Notifications et messages aux participants', NULL, NULL, NULL, NULL, NULL),
('sso', 'Authentification unique', 'Identifiants de l’université (SSO)', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_utilisateur` varchar(50) NOT NULL,
  `nom_utilisateur` varchar(50) DEFAULT NULL,
  `prenom_utilisateur` varchar(50) DEFAULT NULL,
  `email_utilisateur` varchar(50) DEFAULT NULL,
  `mot_de_passe_hash` varchar(255) DEFAULT NULL,
  `role_utilisateur` varchar(50) DEFAULT NULL,
  `date_creation_compte` date DEFAULT NULL,
  `compte_actif` varchar(50) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `genre` varchar(50) DEFAULT NULL,
  `contraintes_specifiques` varchar(50) DEFAULT NULL,
  `consentement_rgpd` varchar(50) DEFAULT NULL,
  `date_consentement_rgpd` date DEFAULT NULL,
  `email_contact` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_utilisateur`, `nom_utilisateur`, `prenom_utilisateur`, `email_utilisateur`, `mot_de_passe_hash`, `role_utilisateur`, `date_creation_compte`, `compte_actif`, `date_naissance`, `genre`, `contraintes_specifiques`, `consentement_rgpd`, `date_consentement_rgpd`, `email_contact`) VALUES
('U01', 'Martin', 'Claire', 'claire.martin@univ.fr', 'hash_bcrypt_u01_a1b2c3d4e5', 'chercheur', '2025-09-01', 'OUI', '1985-03-12', 'F', NULL, 'OUI', '2025-09-01', NULL),
('U02', 'Dubois', 'Marc', 'marc.dubois@univ.fr', 'hash_bcrypt_u02_f6g7h8i9j0', 'chercheur', '2025-09-03', 'OUI', '1979-11-25', 'M', NULL, 'OUI', '2025-09-03', NULL),
('U03', 'Garcia', 'Inès', 'ines.garcia@univ.fr', 'hash_bcrypt_u03_k1l2m3n4o5', 'chercheur', '2025-09-05', 'OUI', '1988-01-09', 'F', NULL, 'OUI', '2025-09-05', NULL),
('U04', 'Roux', 'Thomas', 'thomas.roux@univ.fr', 'hash_bcrypt_u04_p6q7r8s9t0', 'chercheur', '2025-09-07', 'OUI', '1982-08-21', 'M', NULL, 'OUI', '2025-09-07', NULL),
('U05', 'Lefevre', 'Sophie', 'sophie.lefevre@univ.fr', 'hash_bcrypt_u05_u1v2w3x4y5', 'admin', '2025-08-15', 'OUI', '1990-06-30', 'F', NULL, 'OUI', '2025-08-15', NULL),
('U06', 'Bernard', 'Lucas', 'lucas.bernard@mail.fr', 'hash_bcrypt_u06_z6a7b8c9d0', 'participant', '2025-10-05', 'OUI', '2001-02-14', 'M', NULL, 'OUI', '2025-10-05', NULL),
('U07', 'Petit', 'Emma', 'emma.petit@mail.fr', 'hash_bcrypt_u07_e1f2g3h4i5', 'participant', '2025-10-06', 'OUI', '2002-07-08', 'F', 'Daltonisme', 'OUI', '2025-10-06', NULL),
('U08', 'Robert', 'Hugo', 'hugo.robert@mail.fr', 'hash_bcrypt_u08_j6k7l8m9n0', 'participant', '2025-10-10', 'OUI', '1998-12-01', 'M', NULL, 'OUI', '2025-10-10', NULL),
('U09', 'Richard', 'Léa', 'lea.richard@mail.fr', 'hash_bcrypt_u09_o1p2q3r4s5', 'participant', '2025-10-12', 'OUI', '2000-04-19', 'F', NULL, 'OUI', '2025-10-12', NULL),
('U10', 'Durand', 'Nathan', 'nathan.durand@mail.fr', 'hash_bcrypt_u10_t6u7v8w9x0', 'participant', '2025-11-02', 'OUI', '1995-09-23', 'M', 'Mobilité réduite', 'OUI', '2025-11-02', NULL),
('U11', 'Moreau', 'Chloé', 'chloe.moreau@mail.fr', 'hash_bcrypt_u11_y1z2a3b4c5', 'participant', '2025-11-15', 'OUI', '2003-01-30', 'F', NULL, 'OUI', '2025-11-15', NULL),
('U12', 'Simon', 'Antoine', 'antoine.simon@mail.fr', 'hash_bcrypt_u12_d6e7f8g9h0', 'participant', '2025-12-01', 'NON', '1988-05-17', 'M', NULL, 'NON', NULL, NULL),
('U13', 'Laurent', 'Manon', 'manon.laurent@mail.fr', 'hash_bcrypt_u13_i1j2k3l4m5', 'participant', '2025-12-04', 'OUI', '1999-10-11', 'F', NULL, 'OUI', '2025-12-04', NULL),
('U14', 'Lefebvre', 'Julien', 'julien.lefebvre@mail.fr', 'hash_bcrypt_u14_n6o7p8q9r0', 'participant', '2025-12-10', 'OUI', '1993-03-27', 'M', NULL, 'OUI', '2025-12-10', NULL),
('U15', 'Michel', 'Camille', 'camille.michel@mail.fr', 'hash_bcrypt_u15_s1t2u3v4w5', 'participant', '2026-01-08', 'OUI', '2004-06-02', 'F', 'Malvoyance', 'OUI', '2026-01-08', NULL),
('U16', 'Fournier', 'Maxime', 'maxime.fournier@mail.fr', 'hash_bcrypt_u16_x6y7z8a9b0', 'participant', '2026-01-12', 'OUI', '1997-11-15', 'M', NULL, 'OUI', '2026-01-12', NULL),
('U17', 'Girard', 'Sarah', 'sarah.girard@mail.fr', 'hash_bcrypt_u17_c1d2e3f4g5', 'participant', '2026-01-20', 'OUI', '2001-09-05', 'F', NULL, 'OUI', '2026-01-20', NULL),
('U18', 'Bonnet', 'Paul', 'paul.bonnet@mail.fr', 'hash_bcrypt_u18_h6i7j8k9l0', 'participant', '2026-02-02', 'OUI', '1996-12-24', 'M', NULL, 'OUI', '2026-02-02', NULL),
('U19', 'Dupont', 'Alice', 'alice.dupont@mail.fr', 'hash_bcrypt_u19_m1n2o3p4q5', 'participant', '2026-02-14', 'OUI', '2002-02-18', 'F', NULL, 'OUI', '2026-02-14', NULL),
('U20', 'Lambert', 'Yanis', 'yanis.lambert@mail.fr', 'hash_bcrypt_u20_r6s7t8u9v0', 'participant', '2026-02-20', 'OUI', '1994-07-29', 'M', NULL, 'OUI', '2026-02-20', NULL),
('U21', 'Corderoch', 'Elouan', 'Test@univ.fr', '$2y$12$gR5sCUejGchFrONzYgvPr.lezCZ9XigjRS/4POrSiMn', 'participant', '2026-12-21', 'OUI', '2007-06-04', 'M', '', 'OUI', '2026-12-21', NULL),
('U22', 'Corderoch', 'Elouan', 'Test@gmail.com', '$2y$12$LSHi16CZnbfgBTB2NKMZyeBw6fVG53.xye/NrWi41vRGAboZ41bY6', 'participant', '2026-12-21', 'OUI', '2006-05-08', 'M', '', 'OUI', '2026-12-21', NULL),
('U23', 'Test', 'Admin', 'test.admin@univ.fr', '$2y$10$0N32FQQYy5qy6gGs5yM4N.E2aHd49oP0aScdb53J31TyQu//rQoU6', 'admin', '2026-12-30', 'OUI', '1990-01-01', 'A', NULL, 'OUI', '2026-12-30', NULL),
('U24', 'Test', 'Chercheur', 'test.chercheur@univ.fr', '$2y$10$kUdQf9bKWWUagpczkQIXcuyek/FmB5XVKEz7IG2JYfkhe.0Y74B4y', 'chercheur', '2026-12-30', 'OUI', '1985-01-01', 'A', NULL, 'OUI', '2026-12-30', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `utiliser`
--

CREATE TABLE `utiliser` (
  `id_ressource` varchar(50) NOT NULL,
  `id_creneau` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `utiliser`
--

INSERT INTO `utiliser` (`id_ressource`, `id_creneau`) VALUES
('RES01', 'C01'),
('RES01', 'C02'),
('RES02', 'C03'),
('RES02', 'C04'),
('RES03', 'C01'),
('RES03', 'C02'),
('RES03', 'C08'),
('RES04', 'C05'),
('RES04', 'C09'),
('RES07', 'C07'),
('RES08', 'C06'),
('RES10', 'C10'),
('RES10', 'C11'),
('RES10', 'C12');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `composer_`
--
ALTER TABLE `composer_`
  ADD PRIMARY KEY (`id_equipe`,`id_utilisateur`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `creneau`
--
ALTER TABLE `creneau`
  ADD PRIMARY KEY (`id_creneau`),
  ADD KEY `id_utilisateur` (`id_utilisateur`),
  ADD KEY `fk_creneau_experimentation` (`id_exp`);

--
-- Index pour la table `demande_rgpd`
--
ALTER TABLE `demande_rgpd`
  ADD PRIMARY KEY (`id_demande`);

--
-- Index pour la table `document`
--
ALTER TABLE `document`
  ADD PRIMARY KEY (`id_document`),
  ADD KEY `id_exp` (`id_exp`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `employer`
--
ALTER TABLE `employer`
  ADD PRIMARY KEY (`id_langue`,`id_exp`),
  ADD KEY `id_exp` (`id_exp`);

--
-- Index pour la table `equipe`
--
ALTER TABLE `equipe`
  ADD PRIMARY KEY (`id_equipe`),
  ADD KEY `id_labo` (`id_labo`);

--
-- Index pour la table `experimentation`
--
ALTER TABLE `experimentation`
  ADD PRIMARY KEY (`id_exp`),
  ADD KEY `id_modele` (`id_modele`),
  ADD KEY `fk_experimentation_equipe` (`id_equipe`);

--
-- Index pour la table `inscription`
--
ALTER TABLE `inscription`
  ADD PRIMARY KEY (`id_inscription`),
  ADD UNIQUE KEY `uniq_inscription` (`id_creneau`,`id_utilisateur`),
  ADD KEY `id_creneau` (`id_creneau`),
  ADD KEY `id_retribution` (`id_retribution`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `journal`
--
ALTER TABLE `journal`
  ADD PRIMARY KEY (`id_journal`),
  ADD KEY `idx_journal_date` (`date_debut`),
  ADD KEY `idx_journal_user` (`id_utilisateur`),
  ADD KEY `idx_journal_type` (`type_evenement`,`resultat`,`date_debut`);

--
-- Index pour la table `laboratoire_`
--
ALTER TABLE `laboratoire_`
  ADD PRIMARY KEY (`id_labo`);

--
-- Index pour la table `langue`
--
ALTER TABLE `langue`
  ADD PRIMARY KEY (`id_langue`);

--
-- Index pour la table `libelle`
--
ALTER TABLE `libelle`
  ADD PRIMARY KEY (`cle`);

--
-- Index pour la table `modele_experimentation`
--
ALTER TABLE `modele_experimentation`
  ADD PRIMARY KEY (`id_modele`);

--
-- Index pour la table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id_notification`),
  ADD KEY `id_utilisateur` (`id_utilisateur`,`lue`),
  ADD KEY `idx_notification_expediteur` (`id_expediteur`);

--
-- Index pour la table `parametre`
--
ALTER TABLE `parametre`
  ADD PRIMARY KEY (`cle`);

--
-- Index pour la table `parler`
--
ALTER TABLE `parler`
  ADD PRIMARY KEY (`id_langue`,`id_utilisateur`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `participer`
--
ALTER TABLE `participer`
  ADD PRIMARY KEY (`id_utilisateur`,`id_exp`),
  ADD KEY `id_exp` (`id_exp`);

--
-- Index pour la table `permission`
--
ALTER TABLE `permission`
  ADD PRIMARY KEY (`code_permission`);

--
-- Index pour la table `ressource_labo`
--
ALTER TABLE `ressource_labo`
  ADD PRIMARY KEY (`id_ressource`),
  ADD KEY `id_labo` (`id_labo`);

--
-- Index pour la table `retribution`
--
ALTER TABLE `retribution`
  ADD PRIMARY KEY (`id_retribution`);

--
-- Index pour la table `role_app`
--
ALTER TABLE `role_app`
  ADD PRIMARY KEY (`cle_role`);

--
-- Index pour la table `role_permission`
--
ALTER TABLE `role_permission`
  ADD PRIMARY KEY (`cle_role`,`code_permission`),
  ADD KEY `code_permission` (`code_permission`);

--
-- Index pour la table `service_externe`
--
ALTER TABLE `service_externe`
  ADD PRIMARY KEY (`code_service`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_utilisateur`);

--
-- Index pour la table `utiliser`
--
ALTER TABLE `utiliser`
  ADD PRIMARY KEY (`id_ressource`,`id_creneau`),
  ADD KEY `id_creneau` (`id_creneau`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `demande_rgpd`
--
ALTER TABLE `demande_rgpd`
  MODIFY `id_demande` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `journal`
--
ALTER TABLE `journal`
  MODIFY `id_journal` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `notification`
--
ALTER TABLE `notification`
  MODIFY `id_notification` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

-- --------------------------------------------------------

--
-- Structure de la vue `experience_participant`
--
DROP TABLE IF EXISTS `experience_participant`;

CREATE ALGORITHM=UNDEFINED DEFINER=`etu`@`localhost` SQL SECURITY DEFINER VIEW `experience_participant`  AS SELECT `experimentation`.`titre_exp` AS `Titre`, `experimentation`.`description_exp` AS `Description`, `experimentation`.`type_retribution` AS `Retribution`, `experimentation`.`montant_retribution_prevu` AS `Montant`, `experimentation`.`age_min` AS `age_min`, `experimentation`.`age_max` AS `age_max`, `laboratoire_`.`nom_labo` AS `Laboratoire` FROM ((`experimentation` join `equipe` on(`equipe`.`id_equipe` = `experimentation`.`id_equipe`)) join `laboratoire_` on(`laboratoire_`.`id_labo` = `equipe`.`id_labo`)) ;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `composer_`
--
ALTER TABLE `composer_`
  ADD CONSTRAINT `COMPOSER__ibfk_1` FOREIGN KEY (`id_equipe`) REFERENCES `equipe` (`id_equipe`),
  ADD CONSTRAINT `COMPOSER__ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Contraintes pour la table `creneau`
--
ALTER TABLE `creneau`
  ADD CONSTRAINT `CRENEAU_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`),
  ADD CONSTRAINT `fk_creneau_experimentation` FOREIGN KEY (`id_exp`) REFERENCES `experimentation` (`id_exp`);

--
-- Contraintes pour la table `document`
--
ALTER TABLE `document`
  ADD CONSTRAINT `DOCUMENT_ibfk_1` FOREIGN KEY (`id_exp`) REFERENCES `experimentation` (`id_exp`),
  ADD CONSTRAINT `DOCUMENT_ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Contraintes pour la table `employer`
--
ALTER TABLE `employer`
  ADD CONSTRAINT `EMPLOYER_ibfk_1` FOREIGN KEY (`id_langue`) REFERENCES `langue` (`id_langue`),
  ADD CONSTRAINT `EMPLOYER_ibfk_2` FOREIGN KEY (`id_exp`) REFERENCES `experimentation` (`id_exp`);

--
-- Contraintes pour la table `equipe`
--
ALTER TABLE `equipe`
  ADD CONSTRAINT `EQUIPE_ibfk_1` FOREIGN KEY (`id_labo`) REFERENCES `laboratoire_` (`id_labo`);

--
-- Contraintes pour la table `experimentation`
--
ALTER TABLE `experimentation`
  ADD CONSTRAINT `EXPERIMENTATION_ibfk_1` FOREIGN KEY (`id_modele`) REFERENCES `modele_experimentation` (`id_modele`),
  ADD CONSTRAINT `fk_experimentation_equipe` FOREIGN KEY (`id_equipe`) REFERENCES `equipe` (`id_equipe`);

--
-- Contraintes pour la table `inscription`
--
ALTER TABLE `inscription`
  ADD CONSTRAINT `INSCRIPTION_ibfk_1` FOREIGN KEY (`id_creneau`) REFERENCES `creneau` (`id_creneau`),
  ADD CONSTRAINT `INSCRIPTION_ibfk_2` FOREIGN KEY (`id_retribution`) REFERENCES `retribution` (`id_retribution`),
  ADD CONSTRAINT `INSCRIPTION_ibfk_3` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Contraintes pour la table `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `fk_notification_expediteur` FOREIGN KEY (`id_expediteur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL,
  ADD CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `parler`
--
ALTER TABLE `parler`
  ADD CONSTRAINT `PARLER_ibfk_1` FOREIGN KEY (`id_langue`) REFERENCES `langue` (`id_langue`),
  ADD CONSTRAINT `PARLER_ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Contraintes pour la table `participer`
--
ALTER TABLE `participer`
  ADD CONSTRAINT `PARTICIPER_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`),
  ADD CONSTRAINT `PARTICIPER_ibfk_2` FOREIGN KEY (`id_exp`) REFERENCES `experimentation` (`id_exp`);

--
-- Contraintes pour la table `ressource_labo`
--
ALTER TABLE `ressource_labo`
  ADD CONSTRAINT `RESSOURCE_LABO_ibfk_1` FOREIGN KEY (`id_labo`) REFERENCES `laboratoire_` (`id_labo`);

--
-- Contraintes pour la table `role_permission`
--
ALTER TABLE `role_permission`
  ADD CONSTRAINT `role_permission_ibfk_1` FOREIGN KEY (`cle_role`) REFERENCES `role_app` (`cle_role`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `role_permission_ibfk_2` FOREIGN KEY (`code_permission`) REFERENCES `permission` (`code_permission`) ON DELETE CASCADE;

--
-- Contraintes pour la table `utiliser`
--
ALTER TABLE `utiliser`
  ADD CONSTRAINT `UTILISER_ibfk_1` FOREIGN KEY (`id_ressource`) REFERENCES `ressource_labo` (`id_ressource`),
  ADD CONSTRAINT `UTILISER_ibfk_2` FOREIGN KEY (`id_creneau`) REFERENCES `creneau` (`id_creneau`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
