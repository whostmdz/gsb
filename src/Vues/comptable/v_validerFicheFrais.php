<?php
$e = static fn($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$modifiable = $fiche && $fiche['idEtat'] === 'CL';
?>

<h2>Valider la fiche de frais</h2>

<?php if ($message !== '') { ?>
    <div class="alert alert-success" role="status"><?= $e($message) ?></div>
<?php } ?>
<?php if ($erreur !== '') { ?>
    <div class="alert alert-danger" role="alert"><?= $e($erreur) ?></div>
<?php } ?>

<div class="card border-primary mb-4">
    <div class="card-header text-bg-primary">Choisir une fiche</div>
    <div class="card-body">
        <form method="get" action="index.php" class="row g-3 align-items-end">
            <input type="hidden" name="uc" value="validerFicheFrais">
            <div class="col-md-6">
                <label for="visiteur" class="form-label">Choisir le visiteur</label>
                <input type="text" name="visiteur" id="visiteur" class="form-control" list="visiteurs"
                       value="<?= $e($visiteurs[$idVisiteur] ?? '') ?>" required placeholder="Saisir un nom">
                <datalist id="visiteurs">
                    <?php foreach ($visiteurs as $libelle) { ?>
                        <option value="<?= $e($libelle) ?>"></option>
                    <?php } ?>
                </datalist>
            </div>
            <div class="col-md-3">
                <label for="mois" class="form-label">Mois</label>
                <input type="month" name="mois" id="mois" class="form-control"
                       value="<?= $e($moisChoisi) ?>" max="<?= $e($moisMax) ?>" required>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">Afficher la fiche</button>
            </div>
        </form>
        <form method="post" action="index.php?uc=validerFicheFrais" class="mt-3"
              onsubmit="return confirm('Clôturer toutes les fiches en cours de ce mois ?')">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="mois" value="<?= $e($moisChoisi) ?>">
            <input type="hidden" name="idVisiteur" value="<?= $e($idVisiteur) ?>">
            <button type="submit" name="action" value="cloturerMois" class="btn btn-outline-secondary">
                Clôturer les fiches de <?= $e($moisChoisi) ?>
            </button>
        </form>
    </div>
</div>

<?php if ($fiche) { ?>
    <p>État : <strong><?= $e($fiche['idEtat'] === 'VA' ? 'Validée' : $fiche['libEtat']) ?></strong>
       — Dernière modification : <?= $e($fiche['dateModif']) ?></p>
    <?php if (!$modifiable) { ?>
        <div class="alert alert-info">Seules les fiches clôturées peuvent être corrigées ou validées.</div>
    <?php } ?>

    <div class="card border-primary mb-4">
        <div class="card-header text-bg-primary">Éléments forfaitisés</div>
        <div class="card-body">
            <form method="post" action="index.php?uc=validerFicheFrais" id="ficheComptable">
                <input type="hidden" name="version" value="<?= $version ?>">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="idVisiteur" value="<?= $e($idVisiteur) ?>">
                <input type="hidden" name="mois" value="<?= $e($moisChoisi) ?>">
                <?php foreach ($lesFraisForfait as $frais) { ?>
                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-6 col-form-label" for="frais-<?= $e($frais['idfrais']) ?>">
                            <?= $e($frais['libelle']) ?>
                        </label>
                        <div class="col-sm-6">
                            <input type="number" class="form-control" id="frais-<?= $e($frais['idfrais']) ?>"
                                   data-tarif="<?= $e($frais['montant']) ?>"
                                   name="lesFrais[<?= $e($frais['idfrais']) ?>]" value="<?= $e($frais['quantite']) ?>"
                                   min="0" max="2147483647" step="1" required <?= !$modifiable ? 'disabled' : '' ?>>
                        </div>
                    </div>
                <?php } ?>
                <?php if ($baremeKm && ($modifiable || $fiche['vehicule'])) { ?>
                    <div class="row mb-3 align-items-center">
                        <label class="col-sm-6 col-form-label" for="vehicule">Véhicule déclaré</label>
                        <div class="col-sm-6">
                            <select class="form-select" name="vehicule" id="vehicule" <?= !$modifiable ? 'disabled' : '' ?>>
                                <option value="">Choisir un véhicule</option>
                                <?php foreach ($baremeKm as $vehicule => $prix) { ?>
                                    <option data-tarif="<?= $e($prix) ?>" value="<?= $e($vehicule) ?>" <?= $fiche['vehicule'] === $vehicule ? 'selected' : '' ?>>
                                        <?= $e($vehicule) ?> · <?= number_format($prix, 3, ',') ?> €/km
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                <?php } ?>
                <?php if ($modifiable) { ?>
                    <button class="btn btn-primary" type="submit" name="action" value="corrigerForfaits">Corriger</button>
                    <button class="btn btn-outline-secondary" type="reset">Réinitialiser</button>
                <?php } ?>
            </form>
        </div>
    </div>

    <div class="card border-primary mb-4">
        <div class="card-header text-bg-primary">Éléments hors forfait</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Date</th><th>Libellé</th><th>Montant</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($lesFraisHorsForfait as $frais) {
                    $refuse = str_starts_with(strtoupper((string) $frais['libelle']), 'REFUSE :');
                    ?>
                    <tr>
                        <td><?= $e($frais['date']) ?></td>
                        <td><?= $e($frais['libelle']) ?></td>
                        <td><?= $e(number_format((float) $frais['montant'], 2, ',', ' ')) ?> €</td>
                        <td>
                            <?php if ($modifiable && !$refuse) { ?>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="submit" form="ficheComptable" name="action" value="refuserFrais"
                                            formaction="index.php?uc=validerFicheFrais&amp;idFrais=<?= $e($frais['id']) ?>"
                                            class="btn btn-outline-danger btn-sm"
                                            onclick="return confirm('Refuser ce frais et enregistrer les modifications ?')">Refuser</button>
                                    <button type="submit" form="ficheComptable" name="action" value="reporterFrais"
                                            formaction="index.php?uc=validerFicheFrais&amp;idFrais=<?= $e($frais['id']) ?>"
                                            class="btn btn-outline-secondary btn-sm"
                                            onclick="return confirm('Reporter ce frais et enregistrer les modifications ?')">Reporter</button>
                                </div>
                            <?php } elseif ($refuse) { ?>
                                <span class="text-danger">Non remboursé</span>
                            <?php } else { ?>—<?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (!$lesFraisHorsForfait) { ?>
                    <tr><td colspan="4">Aucun frais hors forfait.</td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-primary mb-4">
        <div class="card-header text-bg-primary">Justificatifs et validation</div>
        <div class="card-body">
            <p>Montant <?= $modifiable ? 'à valider' : 'enregistré' ?> :
                <strong id="montantFiche" aria-live="polite">
                    <?= $montantTotal === null ? 'Choisissez le véhicule déclaré.' : number_format((float) $montantTotal, 2, ',', ' ') . ' €' ?>
                </strong>
            </p>
            <label for="nbJustificatifs" class="form-label">Nombre de justificatifs</label>
            <input type="number" id="nbJustificatifs" name="nbJustificatifs" form="ficheComptable"
                   class="form-control mb-3" min="0" max="2147483647" step="1"
                   value="<?= $e($fiche['nbJustificatifs'] ?? 0) ?>" required <?= !$modifiable ? 'disabled' : '' ?>>
            <?php if ($modifiable) { ?>
                <button class="btn btn-primary" form="ficheComptable" name="action" value="enregistrerJustificatifs" type="submit">Enregistrer les justificatifs</button>
                <button class="btn btn-success" form="ficheComptable" name="action" value="validerFiche" type="submit"
                        onclick="return confirm('Valider définitivement cette fiche de frais ?')">Valider la fiche</button>
                <button class="btn btn-outline-secondary" type="reset" form="ficheComptable">Réinitialiser</button>
            <?php } ?>
        </div>
    </div>
<?php } ?>

<?php if ($modifiable) { ?>
<script>
    // L'aperçu suit la saisie. Le montant enregistré est recalculé en PHP.
    const fiche = document.getElementById('ficheComptable');
    const vehicule = document.getElementById('vehicule');
    const montant = document.getElementById('montantFiche');
    const valider = document.querySelector('button[value="validerFiche"]');

    function afficherMontant() {
        let centimes = <?= (int) round($montantHorsForfait * 100) ?>;
        for (const champ of fiche.querySelectorAll('input[data-tarif]')) {
            let tarif = champ.dataset.tarif;
            if (champ.id === 'frais-KM' && vehicule) {
                tarif = vehicule.selectedOptions[0].dataset.tarif;
            }
            if (!champ.validity.valid || (!tarif && champ.valueAsNumber > 0)) {
                montant.textContent = champ.validity.valid ? 'Choisissez le véhicule déclaré.' : 'Vérifiez les quantités.';
                valider.disabled = true;
                return;
            }
            // Les tarifs kilométriques ont trois décimales.
            const milliemes = Math.round(Number(tarif || 0) * 1000);
            centimes += Math.round(champ.valueAsNumber * milliemes / 10);
        }
        montant.textContent = (centimes / 100).toLocaleString('fr-FR', {style: 'currency', currency: 'EUR'});
        valider.disabled = false;
    }

    fiche.addEventListener('input', afficherMontant);
    fiche.addEventListener('reset', () => setTimeout(afficherMontant, 0));
    afficherMontant();
</script>
<?php } ?>
