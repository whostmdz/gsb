START TRANSACTION;
-- Je distingue la validation de la mise en paiement dans le référentiel.
INSERT INTO etat (id, libelle) VALUES ('MP', 'Mise en paiement')
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);
UPDATE etat SET libelle = 'Validée' WHERE id = 'VA';
COMMIT;
