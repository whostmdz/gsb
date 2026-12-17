<?php

/**
 * Gestion des frais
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
 */

use Modeles\PdoGsb;
use Outils\Utilitaires;

$idVisiteur = $_SESSION['idVisiteur'];
$mois = Utilitaires::getMois(date('d/m/Y'));
$numAnnee = substr($mois, 0, 4);
$numMois = substr($mois, 4, 2);
$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$message = $_SESSION['message_frais'] ?? '';
unset($_SESSION['message_frais']);

$fiche = $pdo->getLesInfosFicheFrais($idVisiteur, $mois);
if (!$fiche && $action === 'saisirFrais') {
    $pdo->creeNouvellesLignesFrais($idVisiteur, $mois);
    $fiche = $pdo->getLesInfosFicheFrais($idVisiteur, $mois);
}
if (!$fiche || $fiche['idEtat'] !== 'CR') {
    Utilitaires::ajouterErreur($fiche ? 'Cette fiche est clôturée.' : 'Aucune fiche de frais pour ce mois.');
    include PATH_VIEWS . 'v_erreurs.php';
    return;
}

$dateSaisie = '';
$libelleSaisi = '';
$montantSaisi = '';
if ($action === 'supprimerFrais') {
    $idFrais = filter_input(INPUT_GET, 'idFrais', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $pdo->supprimerFraisHorsForfaitVisiteur($idFrais, $idVisiteur, $mois);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['validerMajFraisForfait', 'validerCreationFrais'], true)) {
    $dateSaisie = trim((string) filter_input(INPUT_POST, 'dateFrais'));
    $libelleSaisi = trim((string) filter_input(INPUT_POST, 'libelle'));
    $montantSaisi = trim((string) filter_input(INPUT_POST, 'montant'));
    $horsForfait = null;
    if ($action === 'validerCreationFrais' || $dateSaisie !== '' || $libelleSaisi !== '' || $montantSaisi !== '') {
        $date = $dateSaisie === '' ? '' : Utilitaires::dateAnglaisVersFrancais($dateSaisie);
        $montant = str_replace(',', '.', $montantSaisi);
        Utilitaires::valideInfosFrais($date, $libelleSaisi, $montant);
        $horsForfait = ['date' => $date, 'libelle' => $libelleSaisi, 'montant' => $montant];
    }
    if (isset($_POST['mois']) && $_POST['mois'] !== $mois) {
        Utilitaires::ajouterErreur('Le mois a changé. Rechargez la fiche avant de saisir vos frais.');
    }
    if (Utilitaires::nbErreurs() === 0) {
        try {
            $forfaits = $_POST['lesFrais'] ?? null;
            if ($action === 'validerMajFraisForfait' && $forfaits === null) {
                throw new DomainException('Les quantités sont manquantes.');
            }
            $pdo->enregistrerSaisieVisiteur($idVisiteur, $mois, $forfaits, $horsForfait, $_POST['version'] ?? null);
            $_SESSION['message_frais'] = "Fiche de $numMois/$numAnnee enregistrée.";
            header('Location: index.php?uc=gererFrais&action=saisirFrais', true, 303);
            exit;
        } catch (DomainException $e) {
            Utilitaires::ajouterErreur($e->getMessage());
        } catch (PDOException $e) {
            error_log($e->getMessage());
            Utilitaires::ajouterErreur("La fiche n'a pas été enregistrée. Réessayez.");
        }
    }
}

$lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $mois);
$lesFraisForfait = $pdo->getDetailFraisForfait($idVisiteur, $mois, $fiche);
$version = PdoGsb::versionFiche($fiche, $lesFraisForfait, $lesFraisHorsForfait);
$quantitesSaisies = [];
if (Utilitaires::nbErreurs() > 0) {
    if (($_POST['version'] ?? $version) === $version && is_array($_POST['lesFrais'] ?? null)) {
        $quantitesSaisies = $_POST['lesFrais'];
    }
    include PATH_VIEWS . 'v_erreurs.php';
}
require PATH_VIEWS . 'v_listeFraisForfait.php';
require PATH_VIEWS . 'v_listeFraisHorsForfait.php';
