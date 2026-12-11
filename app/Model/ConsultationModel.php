<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\ListQuery;
use App\Utils\Paginator;
use flight\database\SimplePdo;
use PDO;

/**
 * Demande de consultation publique.
 *
 * Ce modèle couvre tout le parcours d'une demande :
 *   - retrouver ou créer le client (par téléphone) ;
 *   - retrouver ou créer son animal ;
 *   - enregistrer la demande de consultation.
 *
 * Toutes les requêtes SQL de ce parcours restent ici (contrôleurs minces).
 */
class ConsultationModel
{
    public const STATUS_PENDING = 'demandée';
    public const STATUS_CONFIRMED = 'confirmée';
    public const STATUS_CANCELLED = 'annulée';
    public const STATUS_COMPLETED = 'terminée';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLED,
        self::STATUS_COMPLETED,
    ];

    /** @var array<string, string> */
    private const SORT_COLUMNS = [
        'id' => 'c.id',
        'date_souhaitee' => 'c.date_souhaitee',
        'client' => 'cu.nom',
        'status' => 'c.status',
    ];

    public function __construct(private SimplePdo $db) {}

    /** @return string[] */
    public static function allowedSorts(): array
    {
        return array_keys(self::SORT_COLUMNS);
    }

    /**
     * Types d'animaux proposés dans le formulaire public.
     *
     * @return array<int, array{id: int, libelle: string, race: string}>
     */
    public function animalTypes(): array
    {
        $statement = $this->db->prepare(
            'SELECT t.id, t.libelle, r.libelle AS race'
            . ' FROM type_animal t'
            . ' INNER JOIN race r ON r.id = t.id_race'
            . ' ORDER BY r.libelle ASC, t.libelle ASC'
        );
        $statement->execute();

        /** @var array<int, array<string, mixed>> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'libelle' => (string) $row['libelle'],
                'race' => (string) $row['race'],
            ];
        }, $rows);
    }

    public function animalTypeExists(int $id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM type_animal WHERE id = :id');
        $statement->execute([':id' => $id]);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Enregistre une demande de consultation et retourne son identifiant.
     *
     * Le client est retrouvé par son téléphone normalisé (chiffres uniquement)
     * afin d'éviter les doublons quand la même personne revient.
     *
     * @param array{
     *   nom: string, prenom: string, num: string, adresse: string,
     *   animal_nom: string, animal_type: string, animal_naissance: string,
     *   animal_poids: string, animal_sexe: string,
     *   motif: string, date_souhaitee: string
     * } $values
     */
    public function requestConsultation(array $values): int
    {
        $this->db->beginTransaction();

        try {
            $customerId = $this->findOrCreateCustomer($values);
            $animalId = $this->findOrCreateAnimal($customerId, $values);

            $statement = $this->db->prepare(
                'INSERT INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, created_at)'
                . ' VALUES (:id_customer, :id_animal, :date_souhaitee, :motif, :status, :created_at)'
            );
            $statement->execute([
                ':id_customer' => $customerId,
                ':id_animal' => $animalId,
                ':date_souhaitee' => $values['date_souhaitee'],
                ':motif' => $values['motif'],
                ':status' => self::STATUS_PENDING,
                ':created_at' => date('Y-m-d H:i:s'),
            ]);
            $consultationId = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $consultationId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Liste des demandes pour l'administration.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, pages: int, q: string, sort: string, dir: string, status: string, from: string, to: string}
     */
    public function getConsultations(ListQuery $query, string $status = '', string $from = '', string $to = ''): array
    {
        $conditions = ['1 = 1'];
        $params = [];

        if ($query->q !== '') {
            $conditions[] = '(cu.nom LIKE :q1 OR cu.prenom LIKE :q2 OR cu.num LIKE :q3'
                . ' OR a.nom LIKE :q4 OR c.motif LIKE :q5 OR CAST(c.id AS CHAR) LIKE :q6)';
            $like = '%' . $query->q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
            $params[':q6'] = $like;
        }

        if ($status !== '') {
            $conditions[] = 'c.status = :status';
            $params[':status'] = $status;
        }

        if ($from !== '') {
            $conditions[] = 'c.date_souhaitee >= :from';
            $params[':from'] = $from;
        }

        if ($to !== '') {
            $conditions[] = 'c.date_souhaitee <= :to';
            $params[':to'] = $to;
        }

        $where = ' WHERE ' . implode(' AND ', $conditions);
        $orderBy = self::SORT_COLUMNS[$query->sort] ?? self::SORT_COLUMNS['date_souhaitee'];
        $fromTables = ' FROM consultation c'
            . ' INNER JOIN customer cu ON cu.id = c.id_customer'
            . ' INNER JOIN animal a ON a.id = c.id_animal';

        $result = Paginator::paginate(
            $this->db,
            'SELECT COUNT(*) FROM consultation c'
                . ' INNER JOIN customer cu ON cu.id = c.id_customer'
                . ' INNER JOIN animal a ON a.id = c.id_animal'
                . $where,
            'SELECT c.id, c.date_souhaitee, c.date_confirmee, c.motif, c.status, c.notes,'
                . ' c.motif_annulation, c.created_at,'
                . ' cu.id AS customer_id, cu.nom AS client_nom, cu.prenom AS client_prenom,'
                . ' cu.num AS client_num, cu.deleted_at AS client_deleted_at,'
                . ' a.id AS animal_id, a.nom AS animal_nom, a.deleted_at AS animal_deleted_at,'
                . ' t.libelle AS type_animal, r.libelle AS race'
                . $fromTables
                . ' INNER JOIN type_animal t ON t.id = a.id_type_animal'
                . ' INNER JOIN race r ON r.id = t.id_race'
                . $where
                . " ORDER BY CASE WHEN c.status = '" . self::STATUS_PENDING . "' THEN 0 ELSE 1 END ASC, "
                . $orderBy . ' ' . $query->sqlDir() . ', c.id DESC',
            $params,
            $query->page,
            $query->perPage
        );

        return $result + [
            'q' => $query->q,
            'sort' => $query->sort,
            'dir' => $query->dir,
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * Compteurs par statut (pour les onglets et le badge du menu).
     *
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);

        $statement = $this->db->prepare('SELECT status, COUNT(*) AS total FROM consultation GROUP BY status');
        $statement->execute();
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $status = (string) $row['status'];
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) $row['total'];
            }
        }

        return $counts;
    }

    public function pendingCount(): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM consultation WHERE status = :status'
        );
        $statement->execute([':status' => self::STATUS_PENDING]);

        return (int) $statement->fetchColumn();
    }

    /**
     * Détail complet d'une demande pour l'administration.
     *
     * @return array<string, mixed>|null
     */
    public function findDetailed(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT c.id, c.date_souhaitee, c.date_confirmee, c.motif, c.status, c.notes,'
                . ' c.motif_annulation, c.created_at,'
                . ' cu.id AS customer_id, cu.nom AS client_nom, cu.prenom AS client_prenom,'
                . ' cu.num AS client_num, cu.adresse AS client_adresse, cu.deleted_at AS client_deleted_at,'
                . ' a.id AS animal_id, a.nom AS animal_nom, a.date_naissance AS animal_naissance,'
                . ' a.poids AS animal_poids, a.sexe AS animal_sexe, a.deleted_at AS animal_deleted_at,'
                . ' t.libelle AS type_animal, r.libelle AS race'
                . ' FROM consultation c'
                . ' INNER JOIN customer cu ON cu.id = c.id_customer'
                . ' INNER JOIN animal a ON a.id = c.id_animal'
                . ' INNER JOIN type_animal t ON t.id = a.id_type_animal'
                . ' INNER JOIN race r ON r.id = t.id_race'
                . ' WHERE c.id = :id'
        );
        $statement->execute([':id' => $id]);
        /** @var array<string, mixed>|false $row */
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Suivi public : la référence doit correspondre au téléphone du client.
     *
     * @return array<string, mixed>|null
     */
    public function findForCustomer(int $id, string $phone): ?array
    {
        $statement = $this->db->prepare(
            'SELECT c.id, c.date_souhaitee, c.date_confirmee, c.motif, c.status,'
                . ' c.motif_annulation, c.created_at,'
                . ' cu.nom AS client_nom, cu.prenom AS client_prenom,'
                . ' a.nom AS animal_nom, t.libelle AS type_animal, r.libelle AS race'
                . ' FROM consultation c'
                . ' INNER JOIN customer cu ON cu.id = c.id_customer'
                . ' INNER JOIN animal a ON a.id = c.id_animal'
                . ' INNER JOIN type_animal t ON t.id = a.id_type_animal'
                . ' INNER JOIN race r ON r.id = t.id_race'
                . " WHERE c.id = :id"
                . " AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(cu.num,' ',''),'-',''),'.',''),'(',''),')',''),'+','') = :phone"
                . ' LIMIT 1'
        );
        $statement->execute([
            ':id' => $id,
            ':phone' => self::normalizePhone($phone),
        ]);
        /** @var array<string, mixed>|false $row */
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Confirme une demande (demandée → confirmée) avec le créneau définitif.
     */
    public function confirm(int $id, string $dateConfirmee, string $notes = ''): bool
    {
        $statement = $this->db->prepare(
            'UPDATE consultation SET status = :status, date_confirmee = :date_confirmee, notes = :notes'
                . ' WHERE id = :id AND status = :pending'
        );
        $statement->execute([
            ':status' => self::STATUS_CONFIRMED,
            ':date_confirmee' => $dateConfirmee,
            ':notes' => $notes === '' ? null : $notes,
            ':id' => $id,
            ':pending' => self::STATUS_PENDING,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Annule une demande (demandée ou confirmée → annulée).
     */
    public function cancel(int $id, string $reason): bool
    {
        $statement = $this->db->prepare(
            'UPDATE consultation SET status = :status, motif_annulation = :reason'
                . ' WHERE id = :id AND status IN (:pending, :confirmed)'
        );
        $statement->execute([
            ':status' => self::STATUS_CANCELLED,
            ':reason' => $reason,
            ':id' => $id,
            ':pending' => self::STATUS_PENDING,
            ':confirmed' => self::STATUS_CONFIRMED,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Clôt une consultation confirmée (confirmée → terminée).
     */
    public function complete(int $id): bool
    {
        $statement = $this->db->prepare(
            'UPDATE consultation SET status = :status WHERE id = :id AND status = :confirmed'
        );
        $statement->execute([
            ':status' => self::STATUS_COMPLETED,
            ':id' => $id,
            ':confirmed' => self::STATUS_CONFIRMED,
        ]);

        return $statement->rowCount() > 0;
    }

    /** Garde uniquement les chiffres : « 01 02 03 » et « 010203 » se rejoignent. */
    public static function normalizePhone(string $phone): string
    {
        return (string) preg_replace('/\D+/', '', $phone);
    }

    /**
     * @param array{nom: string, prenom: string, num: string, adresse: string} $values
     */
    private function findOrCreateCustomer(array $values): int
    {
        $phone = self::normalizePhone($values['num']);

        $statement = $this->db->prepare(
            'SELECT id FROM customer'
            . " WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(num,' ',''),'-',''),'.',''),'(',''),')',''),'+','') = :num"
            . ' ORDER BY id ASC LIMIT 1'
        );
        $statement->execute([':num' => $phone]);
        $existing = $statement->fetchColumn();
        if ($existing !== false) {
            return (int) $existing;
        }

        $insert = $this->db->prepare(
            'INSERT INTO customer (nom, prenom, num, adresse)'
            . ' VALUES (:nom, :prenom, :num, :adresse)'
        );
        $insert->execute([
            ':nom' => $values['nom'],
            ':prenom' => $values['prenom'],
            ':num' => $phone,
            ':adresse' => $values['adresse'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array{
     *   animal_nom: string, animal_type: string, animal_naissance: string,
     *   animal_poids: string, animal_sexe: string
     * } $values
     */
    private function findOrCreateAnimal(int $customerId, array $values): int
    {
        $typeId = (int) $values['animal_type'];

        $statement = $this->db->prepare(
            'SELECT a.id FROM animal a'
            . ' INNER JOIN animal_customer ac ON ac.id_animal = a.id'
            . ' WHERE ac.id_customer = :customer AND a.nom = :nom AND a.id_type_animal = :type'
            . ' ORDER BY a.id ASC LIMIT 1'
        );
        $statement->execute([
            ':customer' => $customerId,
            ':nom' => $values['animal_nom'],
            ':type' => $typeId,
        ]);
        $existing = $statement->fetchColumn();
        if ($existing !== false) {
            return (int) $existing;
        }

        $insert = $this->db->prepare(
            'INSERT INTO animal (id_type_animal, nom, date_naissance, poids, sexe)'
            . ' VALUES (:type, :nom, :naissance, :poids, :sexe)'
        );
        $insert->execute([
            ':type' => $typeId,
            ':nom' => $values['animal_nom'],
            ':naissance' => $values['animal_naissance'],
            ':poids' => $values['animal_poids'],
            ':sexe' => $values['animal_sexe'],
        ]);
        $animalId = (int) $this->db->lastInsertId();

        $link = $this->db->prepare(
            'INSERT INTO animal_customer (id_animal, id_customer) VALUES (:animal, :customer)'
        );
        $link->execute([':animal' => $animalId, ':customer' => $customerId]);

        return $animalId;
    }
}
