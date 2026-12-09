<?php

declare(strict_types=1);

namespace App\Model;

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

    public function __construct(private SimplePdo $db) {}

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
