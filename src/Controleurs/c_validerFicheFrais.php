<?php

use Modeles\PdoGsb;
use Outils\Utilitaires;

// je vérifie le rôle avant de traiter une fiche d'un autre utilisateur
if (!Utilitaires::estConnecte() || ($_SESSION['role'] ?? null) !== 'comptable') {
    http_response_code(403);
    Utilitaires::ajouterErreur('Accès réservé au comptable.');
    require PATH_VIEWS . 'v_erreurs.php';
    return;
}

$lesVisiteurs = $pdo->getLesVisiteursComptable();
$visiteurs = [];
foreach ($lesVisiteurs as $visiteur) {
    $visiteurs[$visiteur['id']] = $visiteur['nom'] . ' ' . $visiteur['prenom'] . ' (' . $visiteur['id'] . ')';
}

$moisMax = (new DateTimeImmutable('first day of last month'))->format('Y-m');
$estPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$moisChoisi = $estPost ? ($_POST['mois'] ?? '') : ($_GET['mois'] ?? $moisMax);
$idVisiteur = $estPost ? ($_POST['idVisiteur'] ?? '') : ($_GET['idVisiteur'] ?? '');
if (!$estPost && isset($_GET['visiteur'])) {
    $idVisiteur = is_string($_GET['visiteur']) ? array_search($_GET['visiteur'], $visiteurs, true) : false;
}
$idVisiteur = is_string($idVisiteur) && isset($visiteurs[$idVisiteur]) ? $idVisiteur : '';
$moisValide = is_string($moisChoisi) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $moisChoisi)
    && $moisChoisi <= $moisMax;
$mois = $moisValide ? str_replace('-', '', $moisChoisi) : '';
$_SESSION['csrf_comptable'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_comptable'];
$message = $_SESSION['message_comptable'] ?? '';
unset($_SESSION['message_comptable']);
$erreur = '';

if (!$moisValide) {
    $erreur = 'Choisissez un mois terminé.';
    $moisChoisi = $moisMax;
}
if (!$estPost && isset($_GET['visiteur']) && $idVisiteur === '') {
    $erreur = 'Choisissez un visiteur dans la liste.';
}

if ($estPost) {
    try {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals($csrf, $token)) {
            throw new DomainException('Formulaire expiré, veuillez réessayer.');
        }
        if (!$moisValide) {
            throw new DomainException('Choisissez un mois terminé.');
        }
        $action = $_POST['action'] ?? '';
        if (!is_string($action)) {
            throw new DomainException('Action incorrecte.');
        }
        if ($action === 'cloturerMois') {
            $nb = $pdo->cloturerFichesMois($mois);
            $message = $nb . ' fiche(s) clôturée(s).';
        } else {
            if ($idVisiteur === '') {
                throw new DomainException('Choisissez un visiteur.');
            }
            $donnees = $_POST;
            $donnees['idFrais'] = $_POST['idFrais'] ?? $_GET['idFrais'] ?? null;
            $pdo->traiterFicheComptable($idVisiteur, $mois, $action, $donnees);
            $message = match ($action) {
                'corrigerForfaits', 'enregistrerJustificatifs' => 'Les modifications ont été enregistrées.',
                'refuserFrais' => 'Le frais a été refusé.',
                'reporterFrais' => 'Le frais a été reporté au mois suivant.',
                'validerFiche' => 'La fiche de frais a été validée.',
            };
        }
        // je redirige pour ne pas rejouer le formulaire si on actualise la page
        $_SESSION['message_comptable'] = $message;
        header('Location: index.php?' . http_build_query([
            'uc' => 'validerFicheFrais', 'idVisiteur' => $idVisiteur, 'mois' => $moisChoisi
        ]));
        exit;
    } catch (DomainException $e) {
        $erreur = $e->getMessage();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $erreur = "L'opération a échoué. Aucune modification n'a été validée.";
    }
}

$fiche = false;
if ($moisValide && $idVisiteur !== '') {
    $fiche = $pdo->getLesInfosFicheFrais($idVisiteur, $mois);
    if ($fiche) {
        $lesFraisForfait = $pdo->getDetailFraisForfait($idVisiteur, $mois, $fiche);
        $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $mois);
        $version = PdoGsb::versionFiche($fiche, $lesFraisForfait, $lesFraisHorsForfait);
        $baremeKm = $mois >= PdoGsb::DEBUT_BAREME ? PdoGsb::BAREME_KM : [];
        $montantTotal = $fiche['montantValide'];
        if ($fiche['idEtat'] === 'CL') {
            $montantHorsForfait = $pdo->getMontantHorsForfait($idVisiteur, $mois);
            $montantTotal = PdoGsb::calculerTotalFiche($lesFraisForfait, $montantHorsForfait);
        }
    } elseif ($erreur === '') {
        $erreur = 'Pas de fiche de frais pour ce visiteur ce mois.';
    }
}

require PATH_VIEWS . 'comptable/v_validerFicheFrais.php';
