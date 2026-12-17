<?php

/**
 * Vue Liste des frais hors forfait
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

?>
<hr>
<div class="row">
    <div class="col-12">
        <div class="card border-info mb-4">
            <div class="card-header bg-info-subtle text-info-emphasis">Descriptif des éléments hors forfait</div>
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th class="date">Date</th>
                            <th class="libelle">Libellé</th>
                            <th class="montant">Montant</th>
                            <th class="action">&nbsp;</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    foreach ($lesFraisHorsForfait as $unFraisHorsForfait) {
                        $libelle = htmlspecialchars($unFraisHorsForfait['libelle']);
                        $date = $unFraisHorsForfait['date'];
                        $montant = $unFraisHorsForfait['montant'];
                        $id = $unFraisHorsForfait['id']; ?>
                        <tr>
                            <td> <?php echo $date ?></td>
                            <td> <?php echo $libelle ?></td>
                            <td><?php echo $montant ?></td>
                            <td>
                                <a href="index.php?uc=gererFrais&action=supprimerFrais&idFrais=<?php echo $id ?>"
                                   onclick="return confirm('Voulez-vous vraiment supprimer ce frais?');">
                                    Supprimer ce frais
                                </a>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <h3>Nouvel élément hors forfait</h3>
    <div class="col-lg-4">
        <fieldset>
            <div class="mb-3">
                <label class="form-label" for="txtDateHF">Date (jj/mm/aaaa): </label>
                <input type="date" id="txtDateHF" name="dateFrais" form="ficheVisiteur"
                       class="form-control" value="<?= htmlspecialchars($dateSaisie) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="txtLibelleHF">Libellé</label>
                <input type="text" id="txtLibelleHF" name="libelle" form="ficheVisiteur"
                       class="form-control" maxlength="100" value="<?= htmlspecialchars($libelleSaisi) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="txtMontantHF">Montant : </label>
                <div class="input-group">
                    <span class="input-group-text">€</span>
                    <input type="text" id="txtMontantHF" name="montant" form="ficheVisiteur" inputmode="decimal"
                           class="form-control" value="<?= htmlspecialchars($montantSaisi) ?>">
                </div>
            </div>
            <button class="btn btn-success" type="submit" form="ficheVisiteur"
                    formaction="index.php?uc=gererFrais&amp;action=validerCreationFrais">
                Ajouter et enregistrer la fiche
            </button>
            <button class="btn btn-danger" type="reset" form="ficheVisiteur">Réinitialiser</button>
        </fieldset>
    </div>
</div>
