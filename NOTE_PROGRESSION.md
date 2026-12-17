**22/09/2026**
user : p.ayot:xiej3uuY0
t.diemoz2:
# Migration vers Bootstrap 5.3 

Le CSS officiel Bootstrap 5.3.8 est conservé dans
`public/styles/bootstrap/bootstrap.css`. 
Les icônes sont définies dans `public/images/icons.svg` : aucune connexion à un CDN n'est nécessaire. (Cela charge directement le fichier)

Changement :

- Panneaux remplacés par des cartes (`card`, `card-header`, `card-body`).
- Navigation avec `nav-item`, `nav-link`, `active` et `aria-current` sur le lien.
- Formulaires avec `mb-3`, `form-label`, `form-select`, `input-group-text` et `w-100`.
- Images avec `img-fluid` et centrage avec `d-block mx-auto`.
- Tableaux placés dans un conteneur `table-responsive`.
- Colonnes `col-md-*` de Bootstrap 3 remplacées par `col-lg-*` pour conserver
  le seuil de 992 px ; décalage du formulaire avec `offset-lg-3`.
- Glyphicons remplacés par des SVG locaux et anciennes polices supprimées.
- Pied de page en flex pour éviter le chevauchement du contenu.

Réf: [migration de v3 à v4](https://getbootstrap.com/docs/4.6/migration/)
et [migration de v4 à v5](https://getbootstrap.com/docs/5.3/migration/).
Le dossier `docs/` contient la documentation PHP générée ; il n'est pas utilisé
pour l'interface de l'application et n'a pas été régénéré.

**04/11/2026**

- ajout sidebar + nom prenom du visiteur en bas a gauche
- modif du css pour le footer

**12/11/2026**

- Script pour les mots de passe hashés avec argon2id fini.
dossier `script/migrer_mdp.php`

**21/11/2026**

- Script pour créer une table utilisateur pour une seule connexion et une gestion claire des rôles + migration de la table
dossier `script/modif_bdd.txt`

**25 et 26/11/2026**

- ajout de l'a2f par mail dans `c_connexion.php`
- modif de la bdd + ajout d'un utilisateur comptable
- pour la connexion je recupere les infos dans la table `utilisateur` vu que le visiteur et le comptable ont la meme page de connexion

**01/12/2026**

- fix accueil comptable, j'avais bien le role comptable en session mais ca m'affichait quand meme l'accueil du visiteur
- modif de la sidebar en fonction du role
- ajout du fichier `whatILearned.txt` pour m'y retrouver dans le mvc pour l'exam

**02/12/2026**

- ajout limite de temps pour le code a2f (5min) + limite de tentatives
- au bout de 3 erreurs je detruis la session et on revient a la page de connexion

**07/12/2026**

- modif css espace comptable en orange
- ajout validation fiche de frais dans `c_validerFicheFrais.php`
- choix du visiteur + du mois, possibilité de corriger les quantités et de refuser ou reporter un frais hors forfait au mois suivant
- si je refuse un frais je garde la ligne dans la bdd et je rajoute `REFUSE :` devant le libellé. Du coup il apparait toujours sur la fiche mais je le compte plus dans le montant a rembourser

**10/12/2026**

- ajout du script `script/cloturer_fiches.php` pour cloturer les fiches du mois precedent
- ajout enregistrement du nombre de justificatifs + suivi du paiement
- modif bdd avec `resources/bdd/suivi_paiement.sql` vu qu'avant la validation et la mise en paiement avaient le meme état
- maintenant la fiche passe de VA (validée) a MP (mise en paiement) puis RB (remboursée)
- fix footer, il prend enfin toute la largeur en bas de la page

**13/12/2026**

- ajout du bareme kilometrique en fonction du carburant + de la puissance du vehicule (voir `ETAT-FRAIS.docx`)
- ajout de la colonne `vehicule` dans `fichefrais`. Je l'ai mise dans la fiche vu que le visiteur peut changer de voiture d'un mois a l'autre
- le comptable choisit le vehicule puis clique sur corriger pour enregistrer. Pour les fiches avant septembre 2026 je garde l'ancien tarif

**15/12/2026**

- ajout bouton imprimer fiche de frais
- j'ai enlevé la sidebar + le choix du mois a l'impression

**16/12/2026**

- ajout prix unitaires + total de chaque ligne sur la fiche de frais
- ajout bouton télécharger pdf avec dompdf
- je recupere le mois de la fiche affichée et l'id du visiteur en session dans `c_etatFrais.php`
- pour la mise en page du pdf j'ai fait une vue a part `v_fichePdf.php`
- penser a faire un `composer install` a la racine du projet apres le pull pour avoir dompdf

**17/12/2026**

- T8, je garde le pdf dans le dossier `pdf` a la racine du projet. Il faut que php puisse écrire dedans
- a coté du pdf j'ai un fichier txt avec l'empreinte du html de la fiche. Si elle est identique je renvoie directement le pdf, sinon je le refais avec dompdf
- j'ai testé en téléchargeant 3 fois la meme fiche, dompdf a été appelé une seule fois. J'ai changé le nombre de repas le meme jour et le pdf s'est bien mis a jour au téléchargement suivant

**reste a faire**

- T5, verifier les anciens mdp dans `visiteur` + expliquer le choix d'argon2id et pourquoi on utilise pas md5 ou sha1
- T3, finir les commentaires des fonctions et regenerer la doc avec phpDocumentor
- reprendre `script/modif_bdd.txt` pour pouvoir refaire la bdd depuis le debut (mettre le code a2f en varchar(8))
- refaire les tests visiteur + comptable avec `tests/validation_comptable.md`
