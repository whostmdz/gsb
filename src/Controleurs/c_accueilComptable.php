<?php

/**
 * Gestion de l'accueil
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

if (!$estConnecte) {
    include PATH_VIEWS . 'v_connexion.php';
} elseif (($_SESSION['role'] ?? null) === 'comptable') {
    // je charge la vue comptable et pas celle du visiteur
    include PATH_VIEWS . '/comptable/v_accueilComptable.php';
} else {
    http_response_code(403);
    \Outils\Utilitaires::ajouterErreur("Cet accueil est réservé aux comptables.");
    include PATH_VIEWS . 'v_erreurs.php';
}
