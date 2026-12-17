<?php

/**
 * Classe d'accès aux données.
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Cheri Bibi - Réseau CERTA <contact@reseaucerta.org>
 * @author    José GIL <jgil@ac-nice.fr>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @version   GIT: <0>
 * @link      http://www.php.net/manual/fr/book.pdo.php PHP Data Objects sur php.net
 */

/**
 * Classe d'accès aux données.
 *
 * Utilise les services de la classe PDO
 * pour l'application GSB
 * Les attributs sont tous statiques,
 * les 4 premiers pour la connexion
 * $connexion de type PDO
 * $instance qui contiendra l'unique instance de la classe
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Cheri Bibi - Réseau CERTA <contact@reseaucerta.org>
 * @author    José GIL <jgil@ac-nice.fr>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @version   Release: 1.0
 * @link      http://www.php.net/manual/fr/book.pdo.php PHP Data Objects sur php.net
 */

namespace Modeles;

use PDO;
use Outils\Utilitaires;

require '../config/bdd.php';

class PdoGsb
{
    // les prix au km du fichier ETAT-FRAIS
    public const DEBUT_BAREME = '202609';
    public const BAREME_KM = [
        'Diesel 4 CV' => 0.529,
        'Diesel 5/6 CV' => 0.606,
        'Essence 4 CV' => 0.636,
        'Essence 5/6 CV' => 0.665
    ];

    protected $connexion;
    private static $instance = null;

    /**
     * Constructeur privé, crée l'instance de PDO qui sera sollicitée
     * pour toutes les méthodes de la classe
     */
    private function __construct()
    {
        $this->connexion = new PDO(DB_DSN, DB_USER, DB_PWD);
        $this->connexion->query('SET CHARACTER SET utf8');
    }

    /**
     * Méthode destructeur appelée dès qu'il n'y a plus de référence sur un
     * objet donné, ou dans n'importe quel ordre pendant la séquence d'arrêt.
     */
    public function __destruct()
    {
        $this->connexion = null;
    }

    /**
     * Fonction statique qui crée l'unique instance de la classe
     * Appel : $instancePdoGsb = PdoGsb::getPdoGsb();
     *
     * @return l'unique objet de la classe PdoGsb
     */
    public static function getPdoGsb(): PdoGsb
    {
        if (self::$instance == null) {
            self::$instance = new PdoGsb();
        }
        return self::$instance;
    }

    /**
     * Retourne les informations d'un visiteur
     *
     * @param String $login Login du visiteur
     * @param String $mdp   Mot de passe du visiteur
     *
     * @return l'id, le nom et le prénom sous la forme d'un tableau associatif
     */
    public function getInfosVisiteur($login): array|false /** permet de retourner un array ou false, car avant page blanche sans le false*/
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT utilisateur.id as id, utilisateur.nom as nom, utilisateur.prenom as prenom, '
            . 'utilisateur.mdp as mdp, utilisateur.email as email, utilisateur.role as role '
            . 'FROM utilisateur '
            . 'WHERE utilisateur.login = :unLogin'
        );
        $requetePrepare->bindParam(':unLogin', $login, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetch();
    }

    /**
     * Retourne sous forme d'un tableau associatif toutes les lignes de frais
     * hors forfait concernées par les deux arguments.
     * La boucle foreach ne peut être utilisée ici car on procède
     * à une modification de la structure itérée - transformation du champ date-
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return tous les champs des lignes de frais hors forfait sous la forme
     * d'un tableau associatif
     */
    public function getLesFraisHorsForfait($idVisiteur, $mois): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT * FROM lignefraishorsforfait '
            . 'WHERE lignefraishorsforfait.idvisiteur = :unIdVisiteur '
            . 'AND lignefraishorsforfait.mois = :unMois ORDER BY lignefraishorsforfait.id'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $lesLignes = $requetePrepare->fetchAll();
        $nbLignes = count($lesLignes);
        for ($i = 0; $i < $nbLignes; $i++) {
            $date = $lesLignes[$i]['date'];
            $lesLignes[$i]['date'] = Utilitaires::dateAnglaisVersFrancais($date);
        }
        return $lesLignes;
    }

    /**
     * Retourne le nombre de justificatif d'un visiteur pour un mois donné
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return le nombre entier de justificatifs
     */
    public function getNbjustificatifs($idVisiteur, $mois): int
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.nbjustificatifs as nb FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $laLigne = $requetePrepare->fetch();
        return $laLigne['nb'];
    }

    /**
     * Retourne sous forme d'un tableau associatif toutes les lignes de frais
     * au forfait concernées par les deux arguments
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return l'id, le libelle et la quantité sous la forme d'un tableau
     * associatif
     */
    public function getLesFraisForfait($idVisiteur, $mois): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fraisforfait.id as idfrais, '
            . 'fraisforfait.libelle as libelle, '
            . 'fraisforfait.montant as montant, '
            . 'lignefraisforfait.quantite as quantite '
            . 'FROM lignefraisforfait '
            . 'INNER JOIN fraisforfait '
            . 'ON fraisforfait.id = lignefraisforfait.idfraisforfait '
            . 'WHERE lignefraisforfait.idvisiteur = :unIdVisiteur '
            . 'AND lignefraisforfait.mois = :unMois '
            . 'ORDER BY lignefraisforfait.idfraisforfait'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetchAll();
    }

    /**
     * Retourne tous les id de la table FraisForfait
     *
     * @return un tableau associatif
     */
    public function getLesIdFrais(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fraisforfait.id as idfrais '
            . 'FROM fraisforfait ORDER BY fraisforfait.id'
        );
        $requetePrepare->execute();
        return $requetePrepare->fetchAll();
    }

    // Une ancienne page ouverte dans un autre onglet ne doit pas écraser la dernière saisie.
    public static function versionFiche($fiche, $forfaits, $horsForfait): string
    {
        return hash('sha256', serialize([$fiche, $forfaits, $horsForfait]));
    }

    private function verrouillerFiche($idVisiteur, $mois, $etatAttendu, $version): void
    {
        $req = $this->connexion->prepare(
            'SELECT idetat FROM fichefrais WHERE idvisiteur = ? AND mois = ? FOR UPDATE'
        );
        $req->execute([$idVisiteur, $mois]);
        if ($req->fetchColumn() !== $etatAttendu) {
            throw new \DomainException("L'état de cette fiche ne permet plus sa modification.");
        }
        if ($version !== null) {
            $fiche = $this->getLesInfosFicheFrais($idVisiteur, $mois);
            $versionActuelle = self::versionFiche(
                $fiche,
                $this->getDetailFraisForfait($idVisiteur, $mois, $fiche),
                $this->getLesFraisHorsForfait($idVisiteur, $mois)
            );
            if ($version !== $versionActuelle) {
                throw new \DomainException('La fiche a changé depuis son affichage. Vérifiez les données avant de recommencer.');
            }
        }
    }

    public function enregistrerSaisieVisiteur($idVisiteur, $mois, $forfaits, $horsForfait, $version): void
    {
        $this->connexion->beginTransaction();
        try {
            $this->verrouillerFiche($idVisiteur, $mois, 'CR', $version);
            if ($forfaits !== null) {
                $this->majFraisForfait($idVisiteur, $mois, $forfaits);
            }
            if ($horsForfait !== null) {
                $this->creeNouveauFraisHorsForfait(
                    $idVisiteur, $mois, $horsForfait['libelle'], $horsForfait['date'], $horsForfait['montant']
                );
            }
            $this->connexion->commit();
        } catch (\Throwable $e) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $e;
        }
    }

    public function majFraisForfait($idVisiteur, $mois, $lesFrais): void
    {
        $attendus = array_column($this->getLesFraisForfait($idVisiteur, $mois), 'idfrais');
        if (!is_array($lesFrais) || count($lesFrais) !== count($attendus)) {
            throw new \DomainException('Les quantités sont incomplètes.');
        }
        foreach ($attendus as $idFrais) {
            $quantite = $lesFrais[$idFrais] ?? null;
            if (!Utilitaires::estEntierPositif($quantite) || $quantite > 2147483647) {
                throw new \DomainException('Les quantités doivent être des entiers positifs ou nuls.');
            }
        }
        $req = $this->connexion->prepare(
            'UPDATE lignefraisforfait SET quantite = ? WHERE idvisiteur = ? AND mois = ? AND idfraisforfait = ?'
        );
        foreach ($lesFrais as $idFrais => $quantite) {
            $req->execute([(int) $quantite, $idVisiteur, $mois, $idFrais]);
        }
    }

    /**
     * Met à jour le nombre de justificatifs de la table ficheFrais
     * pour le mois et le visiteur concerné
     *
     * @param String  $idVisiteur      ID du visiteur
     * @param String  $mois            Mois sous la forme aaaamm
     * @param Integer $nbJustificatifs Nombre de justificatifs
     *
     * @return null
     */
    public function majNbJustificatifs($idVisiteur, $mois, $nbJustificatifs): void
    {
        $requetePrepare = $this->connexion->prepare(
            'UPDATE fichefrais '
            . 'SET nbjustificatifs = :unNbJustificatifs '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(
            ':unNbJustificatifs',
            $nbJustificatifs,
            PDO::PARAM_INT
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    /**
     * Teste si un visiteur possède une fiche de frais pour le mois passé en argument
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return vrai ou faux
     */
    public function estPremierFraisMois($idVisiteur, $mois): bool
    {
        $boolReturn = false;
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.mois FROM fichefrais '
            . 'WHERE fichefrais.mois = :unMois '
            . 'AND fichefrais.idvisiteur = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        if (!$requetePrepare->fetch()) {
            $boolReturn = true;
        }
        return $boolReturn;
    }

    /**
     * Retourne le dernier mois en cours d'un visiteur
     *
     * @param String $idVisiteur ID du visiteur
     *
     * @return string|null Mois au format aaaamm ou null lors de la première saisie
     */
    public function dernierMoisSaisi($idVisiteur): ?string
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT MAX(mois) as dernierMois '
            . 'FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        $laLigne = $requetePrepare->fetch();
        $dernierMois = $laLigne['dernierMois'];
        return $dernierMois;
    }

    /**
     * Crée une nouvelle fiche de frais et les lignes de frais au forfait
     * pour un visiteur et un mois donnés
     *
     * Récupère le dernier mois en cours de traitement, met à 'CL' son champs
     * idEtat, crée une nouvelle fiche de frais avec un idEtat à 'CR' et crée
     * les lignes de frais forfait de quantités nulles
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return null
     */
    public function creeNouvellesLignesFrais($idVisiteur, $mois): void
    {
        $this->connexion->beginTransaction();
        try {
            $req = $this->connexion->prepare('SELECT id FROM visiteur WHERE id = ? FOR UPDATE');
            $req->execute([$idVisiteur]);
            $dernierMois = $this->dernierMoisSaisi($idVisiteur);
            if ($dernierMois !== null && $dernierMois < $mois) {
                $req = $this->connexion->prepare(
                    "UPDATE fichefrais SET idetat = 'CL', datemodif = CURRENT_DATE
                     WHERE idvisiteur = ? AND mois = ? AND idetat = 'CR'"
                );
                $req->execute([$idVisiteur, $dernierMois]);
            }
            if ($this->estPremierFraisMois($idVisiteur, $mois)) {
                $this->creerFicheVide($idVisiteur, $mois);
            }
            $this->connexion->commit();
        } catch (\Throwable $e) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $e;
        }
    }

    private function creerFicheVide($idVisiteur, $mois): void
    {
        $req = $this->connexion->prepare(
            "INSERT INTO fichefrais (idvisiteur, mois, nbjustificatifs, montantvalide, datemodif, idetat)
             VALUES (?, ?, 0, 0, CURRENT_DATE, 'CR')"
        );
        $req->execute([$idVisiteur, $mois]);
        $req = $this->connexion->prepare(
            'INSERT INTO lignefraisforfait (idvisiteur, mois, idfraisforfait, quantite)
             SELECT ?, ?, id, 0 FROM fraisforfait'
        );
        $req->execute([$idVisiteur, $mois]);
    }

    /**
     * Crée un nouveau frais hors forfait pour un visiteur un mois donné
     * à partir des informations fournies en paramètre
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     * @param String $libelle    Libellé du frais
     * @param String $date       Date du frais au format français jj//mm/aaaa
     * @param Float  $montant    Montant du frais
     *
     * @return null
     */
    public function creeNouveauFraisHorsForfait($idVisiteur, $mois, $libelle, $date, $montant): void
    {
        $dateFr = Utilitaires::dateFrancaisVersAnglais($date);
        $requetePrepare = $this->connexion->prepare(
            'INSERT INTO lignefraishorsforfait '
            . 'VALUES (null, :unIdVisiteur,:unMois, :unLibelle, :uneDateFr,'
            . ':unMontant) '
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unLibelle', $libelle, PDO::PARAM_STR);
        $requetePrepare->bindParam(':uneDateFr', $dateFr, PDO::PARAM_STR);
        $requetePrepare->bindValue(':unMontant', $montant, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    /**
     * Supprime le frais hors forfait dont l'id est passé en argument
     *
     * @param String $idFrais ID du frais
     *
     * @return null
     */
    public function supprimerFraisHorsForfait($idFrais): void
    {
        $requetePrepare = $this->connexion->prepare(
            'DELETE FROM lignefraishorsforfait '
            . 'WHERE lignefraishorsforfait.id = :unIdFrais'
        );
        $requetePrepare->bindParam(':unIdFrais', $idFrais, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    /**
     * Retourne les mois pour lesquel un visiteur a une fiche de frais
     *
     * @param String $idVisiteur ID du visiteur
     *
     * @return un tableau associatif de clé un mois -aaaamm- et de valeurs
     *         l'année et le mois correspondant
     */
    public function getLesMoisDisponibles($idVisiteur): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.mois AS mois FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'ORDER BY fichefrais.mois desc'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        $lesMois = array();
        while ($laLigne = $requetePrepare->fetch()) {
            $mois = $laLigne['mois'];
            $numAnnee = substr($mois, 0, 4);
            $numMois = substr($mois, 4, 2);
            $lesMois[] = array(
                'mois' => $mois,
                'numAnnee' => $numAnnee,
                'numMois' => $numMois
            );
        }
        return $lesMois;
    }

    /**
     * Retourne les informations d'une fiche de frais d'un visiteur pour un
     * mois donné
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return un tableau avec des champs de jointure entre une fiche de frais
     *         et la ligne d'état
     */
    public function getLesInfosFicheFrais($idVisiteur, $mois): array|false
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.idetat as idEtat, '
            . 'fichefrais.datemodif as dateModif,'
            . 'fichefrais.nbjustificatifs as nbJustificatifs, '
            . 'fichefrais.montantvalide as montantValide, '
            . 'fichefrais.vehicule, '
            . 'etat.libelle as libEtat '
            . 'FROM fichefrais '
            . 'INNER JOIN etat ON fichefrais.idetat = etat.id '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $laLigne = $requetePrepare->fetch();
        if ($laLigne && $mois >= self::DEBUT_BAREME) {
            $laLigne['tarifKm'] = self::BAREME_KM[$laLigne['vehicule']] ?? null;
        }
        return $laLigne;
    }

    /**
     * Modifie l'état et la date de modification d'une fiche de frais.
     * Modifie le champ idEtat et met la date de modif à aujourd'hui.
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     * @param String $etat       Nouvel état de la fiche de frais
     *
     * @return null
     */
    public function majEtatFicheFrais($idVisiteur, $mois, $etat): void
    {
        $requetePrepare = $this->connexion->prepare(
            'UPDATE fichefrais '
            . 'SET idetat = :unEtat, datemodif = now() '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unEtat', $etat, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    public function getMdpUtilisateur($login) {
        $requetePrepare = $this->connexion->prepare(
            'SELECT mdp '
            . 'FROM utilisateur '
            . 'WHERE utilisateur.login = :unLogin'
        );
        $requetePrepare->bindParam(':unLogin', $login, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetch(PDO::FETCH_OBJ)->mdp;
    }

    public function setCodeA2f($id, $code) {
        $requetePrepare = $this->connexion->prepare(
            'UPDATE utilisateur '
          . 'SET codea2f = :unCode '
          . 'WHERE utilisateur.id = :unIdVisiteur '
        );
        $requetePrepare->bindParam(':unCode', $code, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $id, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    public function getCodeVisiteur($id) {
        $requetePrepare = $this->connexion->prepare(
            'SELECT utilisateur.codea2f AS codea2f '
          . 'FROM utilisateur '
          . 'WHERE utilisateur.id = :unId'
        );
        $requetePrepare->bindParam(':unId', $id, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetch()['codea2f'];
    }



    // je récupère les visiteurs à partir des comptes utilisateurs
    public function getLesVisiteursComptable(): array
    {
        $req = $this->connexion->query(
            "SELECT v.id, u.nom, u.prenom FROM visiteur v
             INNER JOIN utilisateur u ON u.id = v.id
             WHERE u.role = 'visiteur' ORDER BY u.nom, u.prenom, v.id"
        );
        return $req->fetchAll(PDO::FETCH_ASSOC);
    }

    // je clôture uniquement les fiches du mois choisi encore en cours de saisie
    public function cloturerFichesMois($mois): int
    {
        if (!preg_match('/^\d{4}(0[1-9]|1[0-2])$/D', $mois) || $mois >= date('Ym')) {
            throw new \DomainException('Seuls les mois terminés peuvent être clôturés.');
        }
        $req = $this->connexion->prepare(
            "UPDATE fichefrais SET idetat = 'CL', datemodif = CURRENT_DATE
             WHERE mois = ? AND idetat = 'CR'"
        );
        $req->execute([$mois]);
        return $req->rowCount();
    }

    // je garde le même calcul pour la fiche du visiteur et la validation du comptable
    public function getDetailFraisForfait($idVisiteur, $mois, $fiche): array
    {
        $lesFrais = $this->getLesFraisForfait($idVisiteur, $mois);
        foreach ($lesFrais as $i => $frais) {
            $prix = $frais['montant'];
            if ($frais['idfrais'] === 'KM' && $mois >= self::DEBUT_BAREME) {
                $prix = $fiche['tarifKm'] ?? null;
            }

            $lesFrais[$i]['prixUnitaire'] = $prix;
            if ($prix === null) {
                $lesFrais[$i]['total'] = $frais['quantite'] > 0 ? null : 0;
            } else {
                $lesFrais[$i]['total'] = round($frais['quantite'] * $prix, 2);
            }
        }
        return $lesFrais;
    }

    public function getMontantFicheComptable($idVisiteur, $mois): ?string
    {
        $fiche = $this->getLesInfosFicheFrais($idVisiteur, $mois);
        $lesFrais = $this->getDetailFraisForfait($idVisiteur, $mois, $fiche);
        return self::calculerTotalFiche($lesFrais, $this->getMontantHorsForfait($idVisiteur, $mois));
    }

    public static function calculerTotalFiche(array $lesFrais, string $montantHorsForfait): ?string
    {
        $total = (float) $montantHorsForfait;
        foreach ($lesFrais as $frais) {
            if ($frais['total'] === null) {
                return null;
            }
            $total += $frais['total'];
        }

        return number_format($total, 2, '.', '');
    }

    public function getMontantHorsForfait($idVisiteur, $mois): string
    {
        $req = $this->connexion->prepare(
            "SELECT COALESCE(SUM(montant), 0) FROM lignefraishorsforfait
             WHERE idvisiteur = ? AND mois = ?
             AND COALESCE(libelle, '') NOT LIKE 'REFUSE :%'"
        );
        $req->execute([$idVisiteur, $mois]);
        return (string) $req->fetchColumn();
    }

    // je verrouille la fiche pendant les modifications pour éviter deux validations simultanées
    public function traiterFicheComptable($idVisiteur, $mois, $action, array $donnees): void
    {
        $this->connexion->beginTransaction();
        try {
            $this->verrouillerFiche($idVisiteur, $mois, 'CL', $donnees['version'] ?? null);

            // je sauvegarde les valeurs du formulaire avant de calculer le remboursement
            if ($action === 'corrigerForfaits' || array_key_exists('lesFrais', $donnees)) {
                $this->majFraisForfait($idVisiteur, $mois, $donnees['lesFrais'] ?? []);
            }
            if ($mois >= self::DEBUT_BAREME && array_key_exists('vehicule', $donnees)) {
                $vehicule = $donnees['vehicule'];
                if ($vehicule === '') {
                    $vehicule = null;
                } elseif (!is_string($vehicule) || !isset(self::BAREME_KM[$vehicule])) {
                    throw new \DomainException('Véhicule incorrect.');
                }
                $req = $this->connexion->prepare(
                    'UPDATE fichefrais SET vehicule = ? WHERE idvisiteur = ? AND mois = ?'
                );
                $req->execute([$vehicule, $idVisiteur, $mois]);
            }
            if (isset($donnees['nbJustificatifs']) || in_array($action, ['enregistrerJustificatifs', 'validerFiche'], true)) {
                $nb = $donnees['nbJustificatifs'] ?? null;
                if (!Utilitaires::estEntierPositif($nb) || $nb > 2147483647) {
                    throw new \DomainException('Le nombre de justificatifs doit être un entier positif ou nul.');
                }
                $this->majNbJustificatifs($idVisiteur, $mois, $nb);
            }

            switch ($action) {
                case 'corrigerForfaits':
                case 'enregistrerJustificatifs':
                    break;

                case 'refuserFrais':
                case 'reporterFrais':
                    $idFrais = filter_var($donnees['idFrais'] ?? null, FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]);
                    if (!$idFrais) {
                        throw new \DomainException('Frais incorrect.');
                    }
                    $req = $this->connexion->prepare(
                        "SELECT id FROM lignefraishorsforfait
                         WHERE id = ? AND idvisiteur = ? AND mois = ?
                         AND COALESCE(libelle, '') NOT LIKE 'REFUSE :%' FOR UPDATE"
                    );
                    $req->execute([$idFrais, $idVisiteur, $mois]);
                    if (!$req->fetchColumn()) {
                        throw new \DomainException('Ce frais est introuvable ou déjà refusé.');
                    }

                    if ($action === 'refuserFrais') {
                        // je garde le frais visible pour le visiteur, sans le rembourser
                        $req = $this->connexion->prepare(
                            "UPDATE lignefraishorsforfait
                             SET libelle = LEFT(CONCAT('REFUSE : ', COALESCE(libelle, '')), 100)
                             WHERE id = ? AND idvisiteur = ? AND mois = ?"
                        );
                        $req->execute([$idFrais, $idVisiteur, $mois]);
                    } else {
                        $moisSuivant = \DateTimeImmutable::createFromFormat('!Ym', $mois)
                            ->modify('+1 month')->format('Ym');
                        $req = $this->connexion->prepare(
                            'SELECT idetat FROM fichefrais WHERE idvisiteur = ? AND mois = ? FOR UPDATE'
                        );
                        $req->execute([$idVisiteur, $moisSuivant]);
                        $etat = $req->fetchColumn();
                        if ($etat === false) {
                            $this->creerFicheVide($idVisiteur, $moisSuivant);
                        } elseif (!in_array($etat, ['CR', 'CL'], true)) {
                            throw new \DomainException('La fiche du mois suivant est déjà validée ou remboursée.');
                        }
                        $req = $this->connexion->prepare(
                            'UPDATE lignefraishorsforfait SET mois = ? WHERE id = ? AND idvisiteur = ? AND mois = ?'
                        );
                        $req->execute([$moisSuivant, $idFrais, $idVisiteur, $mois]);
                    }
                    break;

                case 'validerFiche':
                    $montant = $this->getMontantFicheComptable($idVisiteur, $mois);
                    if ($montant === null) {
                        throw new \DomainException('Choisissez le véhicule déclaré avant de valider la fiche.');
                    }
                    $req = $this->connexion->prepare(
                        "UPDATE fichefrais SET montantvalide = ?,
                         idetat = 'VA', datemodif = CURRENT_DATE
                         WHERE idvisiteur = ? AND mois = ? AND idetat = 'CL'"
                    );
                    $req->execute([$montant, $idVisiteur, $mois]);
                    break;

                default:
                    throw new \DomainException('Action inconnue.');
            }
            $this->connexion->commit();
        } catch (\Throwable $e) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $e;
        }
    }

    // je limite la suppression du visiteur à sa propre fiche encore en cours
    public function supprimerFraisHorsForfaitVisiteur($idFrais, $idVisiteur, $mois): void
    {
        $req = $this->connexion->prepare(
            "DELETE l FROM lignefraishorsforfait l
             INNER JOIN fichefrais f ON f.idvisiteur = l.idvisiteur AND f.mois = l.mois
             WHERE l.id = ? AND l.idvisiteur = ? AND l.mois = ? AND f.idetat = 'CR'"
        );
        $req->execute([$idFrais, $idVisiteur, $mois]);
    }

    public function getFichesASuivre(): array
    {
        $req = $this->connexion->query(
            "SELECT f.idvisiteur, f.mois, u.nom, u.prenom, e.libelle
             FROM fichefrais f JOIN visiteur v ON v.id = f.idvisiteur
             JOIN utilisateur u ON u.id = v.idUtilisateur
             JOIN etat e ON e.id = f.idetat
             WHERE f.idetat IN ('VA', 'MP')
             ORDER BY f.mois, u.nom, u.prenom, f.idvisiteur"
        );
        return $req->fetchAll(PDO::FETCH_ASSOC);
    }

    public function suivrePaiement(string $idVisiteur, string $mois, string $action): void
    {
        [$avant, $apres] = match ($action) {
            'mettreEnPaiement' => ['VA', 'MP'],
            'confirmerRemboursement' => ['MP', 'RB'],
            default => throw new \DomainException('Action de paiement inconnue.')
        };
        // Je contrôle l’état dans la requête pour éviter de rejouer une transition.
        $req = $this->connexion->prepare(
            'UPDATE fichefrais SET idetat = ?, datemodif = CURRENT_DATE
             WHERE idvisiteur = ? AND mois = ? AND idetat = ?'
        );
        $req->execute([$apres, $idVisiteur, $mois, $avant]);
        if ($req->rowCount() !== 1) {
            throw new \DomainException("Cette opération ne correspond plus à l’état de la fiche.");
        }
    }
}
