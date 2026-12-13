-- je garde le véhicule sur la fiche car il peut changer d'un mois à l'autre
ALTER TABLE fichefrais ADD COLUMN IF NOT EXISTS vehicule VARCHAR(20) NULL;
