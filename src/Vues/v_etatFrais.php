<?php

/**
 * Vue État de Frais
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
<a class="btn btn-primary mb-3 d-print-none"
   href="index.php?uc=etatFrais&amp;action=telechargerPdf&amp;mois=<?= $numAnnee . $numMois ?>">
    Télécharger PDF
</a>
<button type="button" class="btn btn-outline-primary mb-3 d-print-none" onclick="window.print()">
    Imprimer la fiche
</button>
<p class="d-none d-print-block">
    GSB — <?= htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?>
    (<?= htmlspecialchars($idVisiteur) ?>)
</p>
<div class="card border-primary mb-4">
    <div class="card-header text-bg-primary">Fiche de frais du mois
        <?php echo $numMois . '-' . $numAnnee ?> : </div>
    <div class="card-body">
        <strong><u>Etat :</u></strong> <?php echo $libEtat ?>
        depuis le <?php echo $dateModif ?> <br>
        <?php if ($enAttente) { ?>
            <strong>Montant provisoire</strong>
            <?= $montantProvisoire === null ? 'En attente du tarif kilométrique' : number_format($montantProvisoire, 2, ',', ' ') . ' €' ?>
        <?php } else { ?>
            <strong><u>Montant validé :</u></strong> <?= number_format((float) $montantValide, 2, ',', ' ') ?> €
        <?php } ?>
        <?php if (isset($lesInfosFicheFrais['tarifKm'])) { ?>
            <br>Véhicule déclaré : <?= htmlspecialchars($lesInfosFicheFrais['vehicule']) ?>
            (<?= number_format($lesInfosFicheFrais['tarifKm'], 3, ',') ?> €/km)
        <?php } ?>
    </div>
</div>
<div class="card border-info mb-4">
    <div class="card-header bg-info-subtle text-info-emphasis">Eléments forfaitisés</div>
    <div class="table-responsive">
        <table class="table table-bordered mb-0">
            <thead>
                <tr>
                    <th>Frais forfaitaires</th>
                    <th class="text-end">Quantité</th>
                    <th class="text-end">Montant unitaire</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lesFraisForfait as $frais) {
                    $decimales = $frais['idfrais'] === 'KM' ? 3 : 2;
                    ?>
                    <tr>
                        <th scope="row"><?= htmlspecialchars($frais['libelle']) ?></th>
                        <td class="qteForfait text-end"><?= (int) $frais['quantite'] ?></td>
                        <td class="text-end">
                            <?php if ($frais['prixUnitaire'] === null) { ?>
                                —
                            <?php } else { ?>
                                <?= number_format($frais['prixUnitaire'], $decimales, ',', ' ') ?> €
                            <?php } ?>
                        </td>
                        <td class="text-end">
                            <?php if ($frais['total'] === null) { ?>
                                En attente du tarif
                            <?php } else { ?>
                                <?= number_format($frais['total'], 2, ',', ' ') ?> €
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card border-info mb-4">
    <div class="card-header bg-info-subtle text-info-emphasis">Descriptif des éléments hors forfait -
        <?php echo $nbJustificatifs ?> justificatifs reçus</div>
    <div class="table-responsive">
        <table class="table table-bordered mb-0">
            <tr>
                <th class="date">Date</th>
                <th class="libelle">Libellé</th>
                <th class="montant text-end">Montant</th>
            </tr>
            <?php
            foreach ($lesFraisHorsForfait as $unFraisHorsForfait) {
                $date = $unFraisHorsForfait['date'];
                $libelle = htmlspecialchars($unFraisHorsForfait['libelle']);
                $montant = $unFraisHorsForfait['montant']; ?>
                <tr>
                    <td><?php echo $date ?></td>
                    <td><?php echo $libelle ?></td>
                    <td class="text-end"><?= number_format((float) $montant, 2, ',', ' ') ?> €</td>
                </tr>
                <?php
            }
            ?>
        </table>
    </div>
</div>
