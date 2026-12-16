<?php
$moisEnLettres = [
    1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
    'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'
];
$ficheValidee = in_array($lesInfosFicheFrais['idEtat'], ['VA', 'MP', 'RB'], true);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche de frais <?= $numMois . '/' . $numAnnee ?></title>
    <style>
        @page { margin: 18mm; }
        body { font: 10pt "DejaVu Sans", sans-serif; color: #233750; }
        .entete { margin-bottom: 14px; padding: 10px 0 15px; border-bottom: 1px solid #d5e0eb; }
        .entete img { float: right; width: 76px; }
        h1 { margin: 0; font-size: 15pt; color: #174e82; }
        h2 { font-size: 11pt; margin: 22px 0 6px; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 7px; text-align: left; overflow-wrap: break-word; }
        th { background: #e6eff8; font-size: 9pt; }
        tbody td { border-bottom: 1px solid #d5e0eb; }
        .nombre { text-align: right; }
        .total { background: #174e82; color: white; padding: 10px; text-align: right; font-weight: bold; }
        .fin { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="entete">
        <img alt="GSB" src="data:image/jpeg;base64,<?= base64_encode(file_get_contents(__DIR__ . '/../../public/images/logo.jpg')) ?>">
        <h1><?= $ficheValidee ? 'Remboursement de frais engagés' : 'Fiche de frais' ?></h1>
        <?= $moisEnLettres[(int) $numMois] . ' ' . $numAnnee ?>
    </div>
    <p>
        <strong>Visiteur</strong> &nbsp; <?= htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?>
        (<?= htmlspecialchars($idVisiteur) ?>)<br>
        <strong>État</strong> &nbsp; <?= htmlspecialchars($libEtat) ?> depuis le <?= $dateModif ?>
        <?php if (isset($lesInfosFicheFrais['tarifKm'])) { ?>
            <br><strong>Véhicule</strong> &nbsp; <?= htmlspecialchars($lesInfosFicheFrais['vehicule']) ?>
        <?php } ?>
    </p>

    <h2>Frais forfaitaires</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 32%">Libellé</th>
                <th class="nombre" style="width: 15%">Quantité</th>
                <th class="nombre">Montant unitaire</th>
                <th class="nombre">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lesFraisForfait as $frais) {
                $decimales = $frais['idfrais'] === 'KM' ? 3 : 2;
                ?>
                <tr>
                    <td><?= htmlspecialchars($frais['libelle']) ?></td>
                    <td class="nombre"><?= (int) $frais['quantite'] ?></td>
                    <td class="nombre">
                        <?= $frais['prixUnitaire'] === null ? '—' : number_format($frais['prixUnitaire'], $decimales, ',', ' ') . ' €' ?>
                    </td>
                    <td class="nombre">
                        <?= $frais['total'] === null ? 'Tarif en attente' : number_format($frais['total'], 2, ',', ' ') . ' €' ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <h2>Autres frais</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 20%">Date</th>
                <th>Libellé</th>
                <th class="nombre" style="width: 24%">Montant</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lesFraisHorsForfait as $frais) { ?>
                <tr>
                    <td><?= htmlspecialchars($frais['date']) ?></td>
                    <td><?= htmlspecialchars($frais['libelle']) ?></td>
                    <td class="nombre"><?= number_format($frais['montant'], 2, ',', ' ') ?> €</td>
                </tr>
            <?php } ?>
            <?php if (!$lesFraisHorsForfait) { ?>
                <tr><td colspan="3">Aucun frais hors forfait</td></tr>
            <?php } ?>
        </tbody>
    </table>
    <div class="fin">
        <p>Justificatifs reçus &nbsp; <?= (int) $nbJustificatifs ?></p>
        <p class="total">
            <?php if ($ficheValidee) { ?>
                Total validé <?= $numMois . '/' . $numAnnee ?> &nbsp; <?= number_format($montantValide, 2, ',', ' ') ?> €
            <?php } else { ?>
                En attente de validation
            <?php } ?>
        </p>
    </div>
</body>
</html>
