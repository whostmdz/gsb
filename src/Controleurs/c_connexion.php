<?php

/**
 * Gestion de la connexion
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

use Outils\Utilitaires;

$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
if (!$action) {
    $action = 'demandeConnexion';
}

switch ($action) {
    case 'demandeConnexion':
        include PATH_VIEWS . 'v_connexion.php';
        break;
    case 'valideConnexion':
        $login = filter_input(INPUT_POST, 'login', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $mdp = filter_input(INPUT_POST, 'mdp', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $visiteur = $pdo->getInfosVisiteur($login, $mdp);


        if (!password_verify($mdp,$pdo->getMdpUtilisateur($login))) {
            Utilitaires::ajouterErreur('Login ou mot de passe incorrect');
            include PATH_VIEWS . 'v_erreurs.php';
            include PATH_VIEWS . 'v_connexion.php';
        } else {
            $id = $visiteur['id'];
            $nom = $visiteur['nom'];
            $prenom = $visiteur['prenom'];
            $role = $visiteur['role'];
            Utilitaires::connecter($id, $nom, $prenom, $role);
            $email = $visiteur['email'];
            $code = rand(1000, 9999);
            $_SESSION['tentativesA2F']=0;
            $_SESSION['tempsCode']=time()+300;
            $pdo->setCodeA2f($id,$code);
            mail($email, '[GSB-AppliFrais] Code de vérification', "Code : $code");
            
            include PATH_VIEWS . 'v_code2facteurs.php';
            
        }
        break;
        case 'valideA2fConnexion':
            $code = filter_input(INPUT_POST, 'code', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        
            //vérification , session expirée ou tentatives dépassées avant même de vérifier le code
            if (!isset($_SESSION['idVisiteur'], $_SESSION['tempsCode'], $_SESSION['tentativesA2F'])
                || time() >= $_SESSION['tempsCode']
                || $_SESSION['tentativesA2F'] >= 5
            ) {
                $_SESSION = [];
                session_destroy();
                header('Location: index.php');
                exit;
            }
        
            $codeBdd = $pdo->getCodeVisiteur($_SESSION['idVisiteur']);
        
            // vérification du code
            if ($code == $codeBdd) {
                //on termine la connexion
                Utilitaires::connecterA2f($_SESSION['idVisiteur']);
                unset($_SESSION['tentativesA2F']);
                unset($_SESSION['tempsCode']);
                session_regenerate_id(true);
                header('Location: index.php');
                exit;
            } else {
                // echec dcp on incrémente les tentatives
                $_SESSION['tentativesA2F']++;
        
                // si on atteint 3 erreurs, on destroy la session
                if ($_SESSION['tentativesA2F'] >= 3) {
                    $_SESSION = [];
                    session_destroy();
                    header('Location: index.php');
                    exit;
                }
        
                // sinon, on affiche l'erreur
                $restantes = 5 - $_SESSION['tentativesA2F'];
                Utilitaires::ajouterErreur("Code incorrect, $restantes tentative(s) restante(s)");
                include PATH_VIEWS . 'v_erreurs.php';
                include PATH_VIEWS . 'v_code2facteurs.php';
            }
            break; // fin du case
        
        default:
            include PATH_VIEWS . 'v_connexion.php';
            break;
        }
