<?php

/**
 * Gestion de l'affichage des frais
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

use Dompdf\Dompdf;
use Modeles\PdoGsb;
use Outils\Utilitaires;

$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$idVisiteur = $_SESSION['idVisiteur'];
switch ($action) {
    case 'selectionnerMois':
        $lesMois = $pdo->getLesMoisDisponibles($idVisiteur);
        // Afin de sélectionner par défaut le dernier mois dans la zone de liste
        // on demande toutes les clés, et on prend la première,
        // les mois étant triés décroissants
        $lesCles = array_keys($lesMois);
        $moisASelectionner = $lesCles[0];
        include PATH_VIEWS . 'v_listeMois.php';
        break;
    case 'telechargerPdf':
    case 'voirEtatFrais':
        $leMois = $action === 'telechargerPdf'
            ? filter_input(INPUT_GET, 'mois')
            : filter_input(INPUT_POST, 'lstMois');

        // je récupère uniquement la fiche du visiteur connecté
        $lesInfosFicheFrais = false;
        if (is_string($leMois) && preg_match('/^\d{4}(0[1-9]|1[0-2])$/D', $leMois)) {
            $lesInfosFicheFrais = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
        }
        if (!$lesInfosFicheFrais) {
            http_response_code(404);
            Utilitaires::ajouterErreur('Aucune fiche de frais pour ce mois.');
            include PATH_VIEWS . 'v_erreurs.php';
            break;
        }

        if ($action === 'voirEtatFrais') {
            $lesMois = $pdo->getLesMoisDisponibles($idVisiteur);
            $moisASelectionner = $leMois;
            include PATH_VIEWS . 'v_listeMois.php';
        }

        $lesFraisForfait = $pdo->getDetailFraisForfait($idVisiteur, $leMois, $lesInfosFicheFrais);
        $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $leMois);
        $numAnnee = substr($leMois, 0, 4);
        $numMois = substr($leMois, 4, 2);
        $libEtat = $lesInfosFicheFrais['libEtat'];
        $montantValide = $lesInfosFicheFrais['montantValide'];
        $nbJustificatifs = $lesInfosFicheFrais['nbJustificatifs'];
        $dateModif = Utilitaires::dateAnglaisVersFrancais($lesInfosFicheFrais['dateModif']);

        if ($action === 'telechargerPdf') {
            // je mets le contenu de la vue dans une variable pour Dompdf
            ob_start();
            include PATH_VIEWS . 'v_fichePdf.php';
            $html = ob_get_clean();

            // je garde un pdf par visiteur et par mois en dehors de public
            $fiche = dirname(__DIR__, 2) . '/pdf/fiche-' . rawurlencode($idVisiteur) . '-' . $leMois;
            $empreinte = hash('sha256', $html);
            $contenu = false;

            // je bloque le fichier texte le temps de vérifier ou de refaire le pdf
            $version = @fopen($fiche . '.txt', 'c+');
            try {
                $verrouille = $version && flock($version, LOCK_EX);
                if (!$verrouille) {
                    error_log("Impossible d'enregistrer les fiches dans le dossier pdf.");
                } elseif (fgets($version) === $empreinte && is_readable($fiche . '.pdf')) {
                    $contenu = file_get_contents($fiche . '.pdf');
                }

                if (!$contenu || !str_ends_with(rtrim($contenu), '%%EOF')) {
                    $pdf = new Dompdf();
                    $pdf->setPaper('A4');
                    $pdf->loadHtml($html, 'UTF-8');
                    $pdf->render();
                    $contenu = $pdf->output();

                    // je garde la nouvelle empreinte seulement si le pdf est bien enregistré
                    if ($verrouille) {
                        rewind($version);
                        ftruncate($version, 0);
                        if (file_put_contents($fiche . '.pdf', $contenu) === strlen($contenu)) {
                            fwrite($version, $empreinte);
                        }
                    }
                }
            } catch (Throwable $erreur) {
                error_log($erreur->getMessage());
                http_response_code(500);
                Utilitaires::ajouterErreur('Impossible de générer le PDF. Vous pouvez imprimer la fiche.');
                include PATH_VIEWS . 'v_erreurs.php';
                break;
            } finally {
                if ($version) {
                    fclose($version);
                }
            }

            // j'enlève le HTML déjà chargé par index.php avant d'envoyer le PDF
            ob_clean();
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="fiche-frais-' . $leMois . '.pdf"');
            header('Cache-Control: private, no-store');
            echo $contenu;
            exit;
        }

        $enAttente = in_array($lesInfosFicheFrais['idEtat'], ['CR', 'CL'], true);
        if ($enAttente) {
            $montantProvisoire = PdoGsb::calculerTotalFiche(
                $lesFraisForfait, $pdo->getMontantHorsForfait($idVisiteur, $leMois)
            );
        }
        include PATH_VIEWS . 'v_etatFrais.php';
}
