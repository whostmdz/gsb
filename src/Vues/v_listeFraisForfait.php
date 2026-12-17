<?php

/**
 * Vue Liste des frais au forfait
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Réseau CERTA <contact@reseaucerta.org>
 * @author    José GIL <jgil@ac-nice.fr>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @version   GIT: <0>
 * @link      http://www.reseaucerta.org Contexte « Laboratoire GSB »
 * @link      https://getbootstrap.com/docs/5.3/ Documentation Bootstrap v5.3
 */

if ($message !== '') { ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($message) ?></div>
<?php } ?>
<div class="row">
    <h2>Renseigner ma fiche de frais du mois
        <?php echo $numMois . '-' . $numAnnee ?>
    </h2>
    <h3>Eléments forfaitisés</h3>
    <div class="col-lg-4">
        <form method="post" id="ficheVisiteur"
              action="index.php?uc=gererFrais&action=validerMajFraisForfait"
              role="form">
            <input type="hidden" name="mois" value="<?= $mois ?>">
            <input type="hidden" name="version" value="<?= $version ?>">
            <fieldset>
                <?php
                foreach ($lesFraisForfait as $unFrais) {
                    $idFrais = $unFrais['idfrais'];
                    $libelle = htmlspecialchars($unFrais['libelle']);
                    $quantite = $quantitesSaisies[$idFrais] ?? $unFrais['quantite'] ?? 0; ?>
                    <div class="mb-3">
                        <label class="form-label" for="idFrais<?php echo htmlspecialchars($idFrais) ?>"><?php echo $libelle ?></label>
                        <input type="text" id="idFrais<?php echo htmlspecialchars($idFrais) ?>"
                               name="lesFrais[<?php echo $idFrais ?>]"
                               inputmode="numeric" pattern="[0-9]+" required
                               value="<?= htmlspecialchars(is_scalar($quantite) ? (string) $quantite : '') ?>"
                               class="form-control">
                    </div>
                    <?php
                }
                ?>
                <button class="btn btn-success" type="submit">Enregistrer la fiche</button>
                <button class="btn btn-danger" type="reset">Réinitialiser</button>
            </fieldset>
        </form>
    </div>
</div>
