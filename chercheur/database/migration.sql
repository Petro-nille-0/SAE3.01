-- =====================================================================
-- Migration à exécuter UNE FOIS sur la base `test` (phpMyAdmin > SQL)
-- Ajoute ce qui manque au schéma pour gérer les expérimentations.
-- =====================================================================

-- 1) Un créneau appartient à une expérimentation (la table creneau n'avait aucun lien avec experimentation)
ALTER TABLE `creneau`
  ADD COLUMN IF NOT EXISTS `id_exp` varchar(50) DEFAULT NULL,
  ADD KEY `id_exp` (`id_exp`),
  ADD CONSTRAINT `fk_creneau_experimentation` FOREIGN KEY (`id_exp`) REFERENCES `experimentation` (`id_exp`);

-- Rattachement des créneaux existants : via les participants déjà inscrits (table participer)
UPDATE `creneau` c
JOIN (
    SELECT i.id_creneau, MIN(p.id_exp) AS id_exp
    FROM `inscription` i
    JOIN `participer` p ON p.id_utilisateur = i.id_utilisateur
    GROUP BY i.id_creneau
) x ON x.id_creneau = c.id_creneau
SET c.id_exp = x.id_exp
WHERE c.id_exp IS NULL;

-- Créneaux sans inscription : rattachement manuel (à adapter)
UPDATE `creneau` SET `id_exp` = 'EXP01' WHERE `id_creneau` = 'C06' AND `id_exp` IS NULL;
UPDATE `creneau` SET `id_exp` = 'EXP10' WHERE `id_creneau` = 'C11' AND `id_exp` IS NULL;

-- 2) Restriction « port de lunettes » (NULL = indifférent, OUI = lunettes requises, NON = sans lunettes)
ALTER TABLE `experimentation`
  ADD COLUMN IF NOT EXISTS `lunettes_requis` varchar(50) DEFAULT NULL;

-- 3) Communication avec les participants : messages / notifications
CREATE TABLE IF NOT EXISTS `message_exp` (
  `id_message` varchar(50) NOT NULL,
  `id_exp` varchar(50) NOT NULL,
  `id_utilisateur` varchar(50) NOT NULL,          -- auteur
  `objet` varchar(100) DEFAULT NULL,
  `contenu` text DEFAULT NULL,
  `date_envoi` datetime DEFAULT NULL,
  PRIMARY KEY (`id_message`),
  KEY `id_exp` (`id_exp`),
  KEY `id_utilisateur` (`id_utilisateur`),
  CONSTRAINT `fk_message_experimentation` FOREIGN KEY (`id_exp`) REFERENCES `experimentation` (`id_exp`),
  CONSTRAINT `fk_message_auteur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `destinataire_message` (
  `id_message` varchar(50) NOT NULL,
  `id_utilisateur` varchar(50) NOT NULL,          -- participant destinataire
  `lu` varchar(50) NOT NULL DEFAULT 'NON',
  PRIMARY KEY (`id_message`,`id_utilisateur`),
  KEY `id_utilisateur` (`id_utilisateur`),
  CONSTRAINT `fk_dest_message` FOREIGN KEY (`id_message`) REFERENCES `message_exp` (`id_message`),
  CONSTRAINT `fk_dest_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Facultatif : description_exp et titre_exp sont limités à 50 caractères dans votre schéma.
-- ALTER TABLE `experimentation` MODIFY `description_exp` varchar(500) DEFAULT NULL;
