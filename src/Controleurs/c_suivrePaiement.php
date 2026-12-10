<?php

$cleFiche = filter_input(INPUT_GET, 'fiche') ?? '';
$fiche = false;
$erreur = '';
$message = $_SESSION['message_paiement'] ?? '';
unset($_SESSION['message_paiement']);
$_SESSION['csrf_comptable'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_comptable'];

try {
    if ($cleFiche !== '' || $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($cleFiche) || !preg_match('/^(\d{4}(?:0[1-9]|1[0-2])):(.{1,5})$/uD', $cleFiche, $choix)) {
            throw new DomainException('Choisissez une fiche dans la liste.');
        }
        [, $mois, $idVisiteur] = $choix;
        $fiche = $pdo->getLesInfosFicheFrais($idVisiteur, $mois);
        if (!$fiche) {
            throw new DomainException('Pas de fiche de frais pour ce visiteur ce mois.');
        }
        if (!in_array($fiche['idEtat'], ['VA', 'MP', 'RB'], true)) {
            $fiche = false;
            throw new DomainException('Cette fiche est en attente de validation.');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($csrf, (string) filter_input(INPUT_POST, 'csrf'))) {
                throw new DomainException('Formulaire expiré, veuillez réessayer.');
            }
            $action = (string) filter_input(INPUT_POST, 'action');
            $pdo->suivrePaiement($idVisiteur, $mois, $action);
            $_SESSION['message_paiement'] = $action === 'mettreEnPaiement'
                ? 'La fiche a été mise en paiement.' : 'Le remboursement a été enregistré.';
            header('Location: index.php?' . http_build_query(['uc' => 'suivrePaiement', 'fiche' => $cleFiche]), true, 303);
            exit;
        }
    }
} catch (DomainException $exception) {
    $erreur = $exception->getMessage();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    $erreur = 'Le suivi du paiement est temporairement indisponible.';
}

$lesFiches = $pdo->getFichesASuivre();
if ($fiche) {
    $lesFraisForfait = $pdo->getLesFraisForfait($idVisiteur, $mois);
    $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $mois);
}
require PATH_VIEWS . 'comptable/v_suivrePaiement.php';
