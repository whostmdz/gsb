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

Le dump historique contient VA = Validée et mise en paiement. Le module affiche Validée pour VA ;
le suivi du paiement devra distinguer cet état de la mise en paiement, après vérification des données existantes.
La liste suppose que visiteur.id = utilisateur.id, comme dans la migration des comptes actuelle.
Les tests nécessitent la base migrée et un compte comptable.
