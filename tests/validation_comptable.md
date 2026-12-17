# tests manuels - validation comptable

- se connecter avec un compte comptable, ouvrir la page depuis l'accueil et la sidebar
- chercher un visiteur par son nom, sélectionner un mois terminé, vérifier le cas sans fiche
- clôturer un mois de test : seules les fiches CR de ce mois doivent passer CL
- corriger les quantités d'une fiche CL, vérifier la persistance et le total (quantité x tarif)
- tester quantité négative, décimale et identifiant forfait falsifié : aucun changement
- refuser un hors forfait : préfixe REFUSE : conservé, montant exclu du total, double refus bloqué
- reporter un frais : même identifiant et date, mois suivant, fiche CR avec forfaits à zéro si absente
- tester report vers une fiche déjà validée : opération refusée
- saisir le nombre de justificatifs puis valider : état VA, date du jour, montant validé exact
- actualiser après validation : pas de nouvelle écriture ; fiche non modifiable
- tenter les actions avec un visiteur (url directe et post), csrf absent et id de frais d'un autre visiteur
- vérifier que le visiteur ne peut pas supprimer un frais d'une autre fiche ou modifier une fiche clôturée

## Mise en service du suivi des paiements

Sur la base de la branche dev (comptes dans `utilisateur`), appliquer le script depuis la racine du dépôt.

```sh
mariadb -u root -p gsb_frais < resources/bdd/suivi_paiement.sql
```

Le dump historique utilisait VA pour « Validée et mise en paiement ». Le contrôleur de validation de dev utilisait déjà VA pour « Validée ». Le script crée MP et renomme VA en conservant les fiches et leurs dates. Avant de traiter la file, rapprocher les anciennes fiches VA du registre des règlements. Pour celles dont la mise en paiement est confirmée, les classer en MP avec leur date réelle avant la reprise. Un passage global de VA à MP ferait aussi avancer les fiches récemment validées.

## Recette du suivi

- Clôturer un mois terminé depuis la page de validation ou avec `php script/cloturer_fiches.php AAAAMM`. Sans argument, le script prend le mois précédent.
- Enregistrer les justificatifs puis rouvrir la fiche. Elle doit rester clôturée et afficher le nombre enregistré.
- Valider, ouvrir **Suivre le paiement**, puis sélectionner la fiche. Vérifier le détail, le montant validé et les justificatifs.
- Mettre en paiement puis confirmer le remboursement. Vérifier les états MP puis RB, la date de modification et la disparition de la fiche de la liste à traiter.
- Vérifier le refus du remboursement direct depuis VA, du double envoi de la même transition et d’une action sans jeton de formulaire.
- Vérifier que le lien direct est interdit au visiteur et que sa consultation personnelle affiche le remboursement.

## Sauvegarde des montants

- Sur une fiche de test vide, saisir 3 repas et un parking à 12,75 € puis cliquer directement sur « Ajouter et enregistrer la fiche ». Rouvrir la fiche et vérifier les 3 repas et les 12,75 €. Actualiser, le parking doit apparaître une seule fois.
- Modifier les quantités et saisir un montant à trois décimales. Vérifier le message d'erreur, les champs conservés et l'absence de modification en base. Corriger le montant avec un point puis enregistrer.
- Ouvrir la même fiche dans deux onglets. Enregistrer une correction dans le premier puis soumettre le second. Vérifier que la première correction est conservée.
- Sur une fiche clôturée depuis septembre 2026 avec uniquement un parking à 12,75 € et 3 repas à 25 €, passer à 4 repas, saisir 5 km, choisir Diesel 4 CV et saisir 1 justificatif. L'aperçu doit indiquer 115,40 €.
- Cliquer directement sur « Valider la fiche ». Retrouver 4 repas, 5 km et 1 justificatif après réouverture. Vérifier les 115,40 € dans le suivi du paiement, la consultation visiteur et le PDF.
