<?php

/**
 * Vue Accueil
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
?>



<div class="alert alert-warning" role="alert"><strong>Rappel : </strong> Contrôlez que les frais forfaitisés sont conformes : nombre de jours enregistrés ne dépassant pas le nombre de jours effectivement travaillés (congés), distance kilométrique cohérente, éventuellement consultation des fiches de comptes-rendus pour s'assurer des déplacements effectifs. En cas d'incohérence ou d'erreur constatée, contacter par téléphone le visiteur pour régler le litige. Les valeurs sont corrigées en conséquence sans que ne soit conservée trace de la modification.
</div>
<div id="accueil">
    <h2>
        Gestion des frais<small class="text-body-secondary fs-5"> - Comptable :
            <?= $_SESSION['prenom'] . ' ' . $_SESSION['nom'] ?></small>
            
    </h2>
</div>
<div class="row">
    <div class="col-lg-12">
        <div class="card border-primary mb-4">
            <div class="card-header text-bg-primary">
                <h3 class="h5 mb-0">
                    <svg class="icon" aria-hidden="true" focusable="false"><use href="./images/icons.svg#bookmark"></use></svg>
                    Navigation
                    
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 d-flex flex-column flex-sm-row gap-3">
                        <a href="index.php?uc=gererFraisComptable&action=saisirFrais"
                           class="btn btn-success btn-lg" role="button">
                            <svg class="icon" aria-hidden="true" focusable="false"><use href="./images/icons.svg#pencil"></use></svg>
                            <br>Valider les fiches de frais</a>
                        <a href="index.php?uc=etatFrais&action=selectionnerMois"
                           class="btn btn-primary btn-lg" role="button">
                            <svg class="icon" aria-hidden="true" focusable="false"><use href="./images/icons.svg#list-alt"></use></svg>
                            <br>Suivre le paiement des fiches de frais</a>
                            
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
