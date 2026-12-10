<?php
$e = static fn($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$euros = static fn($valeur) => number_format((float) $valeur, 2, ',', ' ') . ' €';
?>
<h2>Suivre le paiement des fiches de frais</h2>
<?php if ($message !== '') { ?><p class="alert alert-success" role="status"><?= $e($message) ?></p><?php } ?>
<?php if ($erreur !== '') { ?><p class="alert alert-danger" role="alert"><?= $e($erreur) ?></p><?php } ?>

<?php if ($lesFiches) { ?>
<form method="get" class="mb-4">
    <input type="hidden" name="uc" value="suivrePaiement">
    <label class="form-label" for="fiche">Fiche à traiter</label>
    <select class="form-select mb-2" id="fiche" name="fiche" required>
        <option value="">Choisir une fiche</option>
        <?php foreach ($lesFiches as $ligne) {
            $cle = $ligne['mois'] . ':' . $ligne['idvisiteur'];
            $periode = substr($ligne['mois'], 4) . '/' . substr($ligne['mois'], 0, 4);
        ?>
        <option value="<?= $e($cle) ?>" <?= $cle === $cleFiche ? 'selected' : '' ?>>
            <?= $e($ligne['nom'] . ' ' . $ligne['prenom'] . ' (' . $ligne['idvisiteur'] . ') · ' . $periode . ' · ' . $ligne['libelle']) ?>
        </option>
        <?php } ?>
    </select>
    <button class="btn btn-primary">Afficher la fiche</button>
</form>
<?php } else { ?><p>Aucune fiche en attente de règlement.</p><?php } ?>

<?php if ($fiche) { ?>
<div class="card border-primary mb-3">
    <h3 class="card-header h5">Fiche de <?= $e($idVisiteur) ?> · <?= $e(substr($mois, 4) . '/' . substr($mois, 0, 4)) ?></h3>
    <div class="card-body">
        <p><?= $e($fiche['libEtat']) ?> depuis le <?= $e($fiche['dateModif']) ?></p>
        <p>Montant validé <strong><?= $euros($fiche['montantValide']) ?></strong> · Justificatifs reçus <?= $e($fiche['nbJustificatifs']) ?></p>
        <h4 class="h6">Quantités forfaitisées</h4>
        <ul><?php foreach ($lesFraisForfait as $ligne) { ?>
            <li><?= $e($ligne['libelle']) ?> · <?= $e($ligne['quantite']) ?></li>
        <?php } ?></ul>
        <h4 class="h6">Frais hors forfait</h4>
        <?php if ($lesFraisHorsForfait) { ?>
        <ul><?php foreach ($lesFraisHorsForfait as $ligne) { ?>
            <li><?= $e($ligne['date']) ?> · <?= $e($ligne['libelle']) ?> · <?= $euros($ligne['montant']) ?></li>
        <?php } ?></ul>
        <?php } else { ?><p>Aucun frais hors forfait.</p><?php } ?>
        <?php if ($fiche['idEtat'] !== 'RB') { ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <?php if ($fiche['idEtat'] === 'VA') { ?>
                <button class="btn btn-primary" name="action" value="mettreEnPaiement">Mettre en paiement</button>
            <?php } else { ?>
                <button class="btn btn-success" name="action" value="confirmerRemboursement">Confirmer le remboursement</button>
            <?php } ?>
        </form>
        <?php } ?>
    </div>
</div>
<?php } ?>
