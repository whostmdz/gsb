Documentation GSB : 

Thomas Diemoz - Projet 2026–2027 - BTS SIO SLAM

Version de travail du 17 décembre 2026 - Révision 5b2e219 via dev mais idem pour main.

1. Présentation du projet
Chez Galaxy Swiss Bourdin (GSB), les visiteurs médicaux engagent des frais lors de leurs déplacements. Chaque mois, ils déclarent leurs dépenses dans une fiche. Le service comptable vérifie les montants, valide la fiche et suit son remboursement.
Je suis parti d’une application PHP qui permettait déjà aux visiteurs de saisir leurs frais. J’ai ajouté un espace comptable et adapté la consultation pour que le visiteur puisse retrouver le montant validé et télécharger sa fiche en PDF.

2. Guide du visiteur
Se connecter

1. Saisir son identifiant et son mot de passe.

2. Consulter la boîte mail associée au compte.

3. Recopier le code de vérification reçu. Il est valable cinq minutes. Après trois erreurs, il faut recommencer la connexion.
Déclarer ses frais

1. Ouvrir la saisie de la fiche du mois en cours.

2. Dans les frais forfaitaires, saisir les quantités. Pour trois repas, saisir 3 dans la ligne des repas. L’application applique le tarif unitaire.

3. Pour un parking, renseigner la date figurant sur le ticket, le libellé Parking et le montant 12,75 dans les frais hors forfait.

4. Cliquer sur Ajouter et enregistrer la fiche. Ce bouton enregistre aussi les quantités saisies. Pour modifier uniquement les quantités, utiliser Enregistrer la fiche.

5. Rouvrir la fiche et vérifier que les trois repas et le parking apparaissent une seule fois.

Capture à ajouter — Fiche du mois après enregistrement, avec les deux catégories de frais visibles.

Consulter une fiche
Sélectionner le mois souhaité dans la consultation, puis valider le choix. Tant que le comptable n’a pas validé la fiche, le montant reste provisoire. Si des kilomètres sont déclarés et que le véhicule reste à préciser, le calcul peut être en attente.
Code	État	Conséquence pour le visiteur
CR	Saisie en cours	La fiche peut encore être modifiée.
CL	Saisie clôturée	Le comptable peut contrôler les frais. Le visiteur ne peut plus les modifier.
VA	Validée	Le montant retenu est connu.
MP	Mise en paiement	Le règlement est en cours de traitement.
RB	Remboursée	Le comptable a confirmé le remboursement.
Imprimer ouvre la fenêtre d’impression du navigateur. Télécharger PDF récupère un document généré par le serveur pour le mois sélectionné.

3. Guide du comptable
Contrôler et valider une fiche

1. Ouvrir Valider la fiche de frais, sélectionner le visiteur et le mois, puis cliquer sur Afficher la fiche.

2. Vérifier que la saisie est clôturée. La clôture d’un mois terminé concerne toutes les fiches encore en saisie pour ce mois.

3. Comparer les quantités aux justificatifs. Si des kilomètres ont été déclarés, sélectionner le véhicule correspondant au barème applicable. Utiliser Corriger pour enregistrer les changements.

4. Examiner les lignes hors forfait. Utiliser Refuser pour conserver une ligne marquée REFUSE : et l’exclure du total. Utiliser Reporter pour déplacer la dépense sur la fiche du mois suivant. Ces actions enregistrent aussi les corrections en cours.

5. Renseigner le nombre de justificatifs reçus. Enregistrer les justificatifs permet d’interrompre le contrôle et de le reprendre plus tard.

6. Vérifier le total puis cliquer sur Valider la fiche. Après confirmation, les montants ne sont plus modifiables depuis cet écran.
Exemple de calcul
Le comptable corrige le nombre de repas de trois à quatre. Il retient aussi cinq kilomètres avec un véhicule Diesel 4 CV et accepte le parking.
Frais	Calcul	Montant retenu
Repas	4 × 25,00 €	100,00 €
Kilomètres	5 × 0,529 €	2,65 €
Parking	Montant du ticket	12,75 €
Total		115,40 €
La ligne kilométrique vaut 2,645 € avant arrondi. Si le parking est refusé, le total passe à 102,65 €. Le visiteur peut toujours voir la ligne refusée.
Capture à ajouter — Aperçu du montant avant validation, avec le véhicule sélectionné.

Suivre le paiement
Ouvrir Suivre le paiement et sélectionner la fiche validée. Vérifier le montant puis cliquer sur Mettre en paiement. Une fois le règlement effectué, cliquer sur Confirmer le remboursement. La fiche disparaît de la liste des paiements à traiter. Elle reste consultable par le visiteur.

L’application enregistre les étapes du règlement. Le virement bancaire est effectué en dehors de GSB.

4. Documentation technique
Organisation du projet
Le projet utilise PHP 8, MariaDB et PDO pour l’accès aux données. Bootstrap sert à la présentation des pages. Composer installe les bibliothèques PHP, dont Dompdf pour la génération des PDF.
Emplacement	Rôle
public/index.php	Point d’entrée, contrôle des rôles et choix du contrôleur
src/Controleurs/	Traitement des demandes de l’utilisateur
src/Modeles/PdoGsb.php	Requêtes préparées, calculs et mise à jour des fiches
src/Vues/	Formulaires, consultation et modèle HTML du PDF
src/Vues/comptable/	Écrans réservés au comptable
resources/Outils/Utilitaires.php	Fonctions communes de session, de dates et de gestion des erreurs
resources/bdd/	Schéma initial et évolution des états de paiement
script/	Scripts de migration et de clôture
pdf/	Documents et empreintes conservés hors du répertoire public
Parcours des pages
Profil	Page ou action	Contrôleur
Commun	Connexion et vérification du code	c_connexion.php
Visiteur	Accueil	c_accueil.php
Visiteur	Saisir et modifier ses frais	c_gererFrais.php
Visiteur	Consulter, imprimer ou télécharger une fiche	c_etatFrais.php
Comptable	Accueil	c_accueilComptable.php
Comptable	Corriger et valider une fiche	c_validerFicheFrais.php
Comptable	Suivre les règlements	c_suivrePaiement.php
Commun	Déconnexion	c_deconnexion.php
Exemple du fonctionnement MVC
Quand un visiteur demande sa fiche de novembre 2026, le navigateur envoie le mois 202611. Le contrôleur récupère l’identifiant du visiteur depuis sa session. La fiche est identifiée par le couple visiteur et mois.

1. public/index.php vérifie le rôle et dirige la demande vers c_etatFrais.php.

2. Le contrôleur vérifie le mois puis appelle getLesInfosFicheFrais() dans le modèle PdoGsb.

3. Le modèle interroge la base et renvoie les informations de la fiche. Le contrôleur récupère ensuite le détail des frais.

4. La vue v_etatFrais.php affiche le résultat. Pour un téléchargement, v_fichePdf.php prépare la version imprimable.
Données principales

Table	Contenu
utilisateur	Identifiant de connexion, mot de passe haché, rôle, email et code de vérification
visiteur	Informations du visiteur et lien vers son compte par idUtilisateur
fichefrais	Visiteur, mois, état, véhicule, justificatifs et montant validé
lignefraisforfait	Quantité déclarée pour chaque catégorie de frais
fraisforfait	Libellés et tarifs forfaitaires
lignefraishorsforfait	Date, libellé et montant de chaque dépense individuelle
etat	Correspondance entre le code et le libellé de chaque état
À partir de septembre 2026, le tarif kilométrique dépend du carburant et de la puissance du véhicule. J’ai conservé le véhicule sur la fiche mensuelle pour qu’un changement de voiture ne modifie pas les mois précédents.
Téléchargement et réutilisation du PDF — T7 et T8

J'ai choisi Dompdf parce que mon application utilise déjà une architecture MVC avec des vues en HTML et CSS. Cela me permet de créer une vue spécialement destinée au PDF, de conserver une séparation entre les traitements et l'affichage et de faciliter les modifications de la mise en page.
Le bouton Imprimer appelle window.print(). Le navigateur ouvre sa boîte de dialogue et peut proposer d’enregistrer la page en PDF. Sous Windows, on peut aussi avoir une imprimante virtuelle comme Microsoft Print to PDF. Dans les deux cas, le fichier reste sur le poste du visiteur. Le serveur ne peut donc pas le réutiliser au téléchargement suivant.

Au premier téléchargement, Dompdf transforme le HTML en PDF. Le contrôleur enregistre le document et une empreinte SHA-256 du HTML dans le dossier pdf/.

À la demande suivante, le contrôleur recalcule l’empreinte. Si elle correspond et que le PDF est disponible et complet, le serveur renvoie le fichier existant. Si le comptable change une quantité ou valide la fiche, le contenu affiché change et le PDF est remplacé au téléchargement suivant.

J’ai choisi de comparer le contenu car deux corrections peuvent avoir lieu le même jour. Une comparaison limitée à la date aurait pu renvoyer une ancienne version.
Mots de passe — T5
Le script de migration utilise password_hash() avec Argon2id. À la connexion, password_verify() vérifie le mot de passe saisi à partir de l’empreinte du compte. Argon2id permet de régler le coût en temps et en mémoire. MD5 et SHA-1 sont trop rapides pour le stockage des mots de passe, ce qui facilite les essais massifs.

Le besoin est différent pour les PDF. SHA-256 sert ici à détecter une modification du contenu d’une fiche.
À compléter pour la T5 — Vérifier le sort des anciens mots de passe dans la table visiteur et joindre l’étude comparative demandée.

5. Lancement local et dépannage

La procédure suppose que la base GSB est configurée et que le visiteur peut se connecter. Installer les dépendances sur chaque machine qui héberge PHP. Si Windows sert uniquement à consulter le site hébergé sous Arch Linux, le navigateur suffit.
Via Powershell : 

    where.exe php
    php -v
    php --ini
    composer --version

Si PHP est introuvable, ajouter le dossier contenant php.exe au PATH. Avec XAMPP, ce dossier est souvent C:\xampp\php. Si Composer est absent, télécharger Composer-Setup.exe, sélectionner le PHP utilisé par le projet puis rouvrir le terminal.

Si plusieurs versions de PHP sont installées, vérifier celle du serveur web et celle du terminal. Avec Apache, redémarrer le service après une modification de son php.ini. La configuration utilisée par Apache peut différer de celle indiquée par php --ini.

Dans un terminal : 

    sudo pacman -S --needed php composer
    php --ini
    php -m | grep -i iconv

Sur mon installation, Composer signalait que ext-iconv manquait. J’ai ouvert /etc/php/php.ini avec sudo nvim /etc/php/php.ini, recherché /extension=iconv et supprimé le point-virgule en début de ligne. Après avoir sauvegardé avec :wq, j’ai vérifié que php -m | grep -i iconv affichait iconv. Cette manipulation concerne mon installation Arch. Sous Windows, vérifier d’abord les modules avec php -m.

Sur les deux systèmes — Installer les dépendances de GSB
Se placer dans le dossier gsb, là où se trouvent composer.json et composer.lock. La commande composer install récupère les versions prévues par le fichier de verrouillage.

    composer install
    composer check-platform-reqs
    composer show dompdf/dompdf
    php -S localhost:8000 -t public

php -S localhost:8000 -t public pour linux et wamp pour windows.

Ouvrir l’application locale. Le serveur intégré sert au développement. Seul le dossier public/ doit être exposé. PHP doit pouvoir écrire dans pdf/ pour réutiliser les documents.

6. Vérifications et preuves
Les essais ci-dessous ont été réalisés sur une base temporaire avec des données de test. L’exemple à 115,40 € illustre le calcul avant validation. Le test à 66,08 € correspond à une autre saisie.
Essai	Résultat observé
Saisir trois repas et un parking à 12,75 €, puis actualiser	Quantités conservées et une seule ligne de parking
Modifier une fiche ouverte dans deux onglets	La deuxième soumission signale que la fiche a changé
Valider une fiche à 66,08 €	Même total dans la consultation, le suivi des paiements et le PDF
Télécharger trois fois la même fiche	Un seul appel au rendu de Dompdf
Modifier le nombre de repas le même jour	Le téléchargement suivant contient le nouveau montant
Demander le PDF avec un compte comptable	Accès refusé, réponse HTTP 403
