-- Demo accounts, animals, owners and consultations (SQLite).
--
-- Demo-only credentials (change or delete them outside development):
--   admin@clinique-veto.test        / Admin123!
--   gestion@clinique-veto.test      / Gestion123!
--   client@clinique-veto.test       / User123!
--   visiteur@clinique-veto.test     / Visiteur123!
--
-- Idempotent: users are matched by email, animals by name + type,
-- consultations by customer + animal + date + reason.

-- ---------------------------------------------------------------------------
-- Comptes utilisateurs (un par rôle)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO user (role_id, nom, email, mot_de_passe)
SELECT r.id, 'Administrateur démo', 'admin@clinique-veto.test',
       '$2y$12$.yVWdc.5ylgCPfPdTZchk.t4PyzP3ufmIWJjjpg8Z9BMkczY2UHVG'
FROM role r
WHERE r.libelle = 'admin'
  AND NOT EXISTS (SELECT 1 FROM user u WHERE u.email = 'admin@clinique-veto.test');

INSERT OR IGNORE INTO user (role_id, nom, email, mot_de_passe)
SELECT r.id, 'Gestionnaire démo', 'gestion@clinique-veto.test',
       '$2y$12$F8a9hKSRG.WlRizfF0yTj.A3RhpvsCG0WSpHvoM6IqkE.gszYakmC'
FROM role r
WHERE r.libelle = 'gestionnaire'
  AND NOT EXISTS (SELECT 1 FROM user u WHERE u.email = 'gestion@clinique-veto.test');

INSERT OR IGNORE INTO user (role_id, nom, email, mot_de_passe)
SELECT r.id, 'Client démo', 'client@clinique-veto.test',
       '$2y$12$JTjt0dKSAMLWVXJRBv9ZGe0Lznetbz5OK5UHgNGNTls3eNdhjL8Ri'
FROM role r
WHERE r.libelle = 'utilisateur'
  AND NOT EXISTS (SELECT 1 FROM user u WHERE u.email = 'client@clinique-veto.test');

INSERT OR IGNORE INTO user (role_id, nom, email, mot_de_passe)
SELECT r.id, 'Visiteur démo', 'visiteur@clinique-veto.test',
       '$2y$12$nmXb1Oy7jVJWnWrk0XPMPe0g8AUB6a3zrin7R35dVz6CozicOw6K6'
FROM role r
WHERE r.libelle = 'visiteur'
  AND NOT EXISTS (SELECT 1 FROM user u WHERE u.email = 'visiteur@clinique-veto.test');

-- ---------------------------------------------------------------------------
-- Animaux (type_animal : 1 Chien, 2 Chat, 3 Lapin, 4 Hamster, 5 Oiseau)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO animal (id_type_animal, nom, date_naissance, poids, sexe)
SELECT 1, 'Rex', '2019-05-12', 28.5, 'M'
WHERE NOT EXISTS (SELECT 1 FROM animal WHERE nom = 'Rex' AND id_type_animal = 1);

INSERT OR IGNORE INTO animal (id_type_animal, nom, date_naissance, poids, sexe)
SELECT 2, 'Minou', '2021-03-08', 4.2, 'F'
WHERE NOT EXISTS (SELECT 1 FROM animal WHERE nom = 'Minou' AND id_type_animal = 2);

INSERT OR IGNORE INTO animal (id_type_animal, nom, date_naissance, poids, sexe)
SELECT 1, 'Luna', '2020-11-20', 22.0, 'F'
WHERE NOT EXISTS (SELECT 1 FROM animal WHERE nom = 'Luna' AND id_type_animal = 1);

INSERT OR IGNORE INTO animal (id_type_animal, nom, date_naissance, poids, sexe)
SELECT 2, 'Nala', '2022-07-01', 3.8, 'F'
WHERE NOT EXISTS (SELECT 1 FROM animal WHERE nom = 'Nala' AND id_type_animal = 2);

INSERT OR IGNORE INTO animal (id_type_animal, nom, date_naissance, poids, sexe)
SELECT 3, 'Caramel', '2023-02-14', 1.6, 'M'
WHERE NOT EXISTS (SELECT 1 FROM animal WHERE nom = 'Caramel' AND id_type_animal = 3);

INSERT OR IGNORE INTO animal (id_type_animal, nom, date_naissance, poids, sexe)
SELECT 1, 'Simba', '2018-09-30', 31.0, 'M'
WHERE NOT EXISTS (SELECT 1 FROM animal WHERE nom = 'Simba' AND id_type_animal = 1);

INSERT OR IGNORE INTO animal (id_type_animal, nom, date_naissance, poids, sexe)
SELECT 4, 'Croquette', '2024-01-10', 0.12, 'F'
WHERE NOT EXISTS (SELECT 1 FROM animal WHERE nom = 'Croquette' AND id_type_animal = 4);

INSERT OR IGNORE INTO animal (id_type_animal, nom, date_naissance, poids, sexe)
SELECT 5, 'Paco', '2023-06-05', 0.09, 'M'
WHERE NOT EXISTS (SELECT 1 FROM animal WHERE nom = 'Paco' AND id_type_animal = 5);

-- ---------------------------------------------------------------------------
-- Propriétaires (animal_customer)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO animal_customer (id_animal, id_customer)
SELECT a.id, c.id
FROM animal a
INNER JOIN customer c ON c.num = '0000000001'
WHERE a.nom = 'Rex' AND a.id_type_animal = 1
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Rex' AND a2.id_type_animal = 1)
  AND NOT EXISTS (SELECT 1 FROM animal_customer ac WHERE ac.id_animal = a.id AND ac.id_customer = c.id);

INSERT OR IGNORE INTO animal_customer (id_animal, id_customer)
SELECT a.id, c.id
FROM animal a
INNER JOIN customer c ON c.num = '0000000001'
WHERE a.nom = 'Minou' AND a.id_type_animal = 2
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Minou' AND a2.id_type_animal = 2)
  AND NOT EXISTS (SELECT 1 FROM animal_customer ac WHERE ac.id_animal = a.id AND ac.id_customer = c.id);

INSERT OR IGNORE INTO animal_customer (id_animal, id_customer)
SELECT a.id, c.id
FROM animal a
INNER JOIN customer c ON c.num = '0000000002'
WHERE a.nom = 'Luna' AND a.id_type_animal = 1
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Luna' AND a2.id_type_animal = 1)
  AND NOT EXISTS (SELECT 1 FROM animal_customer ac WHERE ac.id_animal = a.id AND ac.id_customer = c.id);

INSERT OR IGNORE INTO animal_customer (id_animal, id_customer)
SELECT a.id, c.id
FROM animal a
INNER JOIN customer c ON c.num = '0000000003'
WHERE a.nom = 'Nala' AND a.id_type_animal = 2
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Nala' AND a2.id_type_animal = 2)
  AND NOT EXISTS (SELECT 1 FROM animal_customer ac WHERE ac.id_animal = a.id AND ac.id_customer = c.id);

INSERT OR IGNORE INTO animal_customer (id_animal, id_customer)
SELECT a.id, c.id
FROM animal a
INNER JOIN customer c ON c.num = '0000000003'
WHERE a.nom = 'Caramel' AND a.id_type_animal = 3
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Caramel' AND a2.id_type_animal = 3)
  AND NOT EXISTS (SELECT 1 FROM animal_customer ac WHERE ac.id_animal = a.id AND ac.id_customer = c.id);

INSERT OR IGNORE INTO animal_customer (id_animal, id_customer)
SELECT a.id, c.id
FROM animal a
INNER JOIN customer c ON c.num = '0000000004'
WHERE a.nom = 'Simba' AND a.id_type_animal = 1
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Simba' AND a2.id_type_animal = 1)
  AND NOT EXISTS (SELECT 1 FROM animal_customer ac WHERE ac.id_animal = a.id AND ac.id_customer = c.id);

INSERT OR IGNORE INTO animal_customer (id_animal, id_customer)
SELECT a.id, c.id
FROM animal a
INNER JOIN customer c ON c.num = '0000000005'
WHERE a.nom = 'Croquette' AND a.id_type_animal = 4
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Croquette' AND a2.id_type_animal = 4)
  AND NOT EXISTS (SELECT 1 FROM animal_customer ac WHERE ac.id_animal = a.id AND ac.id_customer = c.id);

INSERT OR IGNORE INTO animal_customer (id_animal, id_customer)
SELECT a.id, c.id
FROM animal a
INNER JOIN customer c ON c.num = '0000000006'
WHERE a.nom = 'Paco' AND a.id_type_animal = 5
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Paco' AND a2.id_type_animal = 5)
  AND NOT EXISTS (SELECT 1 FROM animal_customer ac WHERE ac.id_animal = a.id AND ac.id_customer = c.id);

-- ---------------------------------------------------------------------------
-- Consultations (les quatre statuts sont représentés)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-12-15', 'Vaccination annuelle', 'demandée', NULL, '2026-12-11 09:15:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Rex' AND a.id_type_animal = 1
WHERE c.num = '0000000001'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Rex' AND a2.id_type_animal = 1)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-12-15' AND x.motif = 'Vaccination annuelle');

INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-12-12', 'Boiterie patte arrière', 'confirmée', 'Prévoir une radiographie', '2026-12-10 14:30:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Luna' AND a.id_type_animal = 1
WHERE c.num = '0000000002'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Luna' AND a2.id_type_animal = 1)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-12-12' AND x.motif = 'Boiterie patte arrière');

INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-12-10', 'Toux persistante', 'annulée', 'Annulée par le client', '2026-12-09 11:05:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Nala' AND a.id_type_animal = 2
WHERE c.num = '0000000003'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Nala' AND a2.id_type_animal = 2)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-12-10' AND x.motif = 'Toux persistante');

INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-11-28', 'Contrôle post-opératoire', 'terminée', 'Cicatrisation correcte', '2026-11-20 16:00:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Simba' AND a.id_type_animal = 1
WHERE c.num = '0000000004'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Simba' AND a2.id_type_animal = 1)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-11-28' AND x.motif = 'Contrôle post-opératoire');

INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-11-15', 'Stérilisation', 'terminée', 'Intervention réalisée sans complication', '2026-11-02 10:00:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Minou' AND a.id_type_animal = 2
WHERE c.num = '0000000001'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Minou' AND a2.id_type_animal = 2)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-11-15' AND x.motif = 'Stérilisation');

INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-12-18', 'Perte d''appétit', 'demandée', NULL, '2026-12-11 08:45:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Caramel' AND a.id_type_animal = 3
WHERE c.num = '0000000003'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Caramel' AND a2.id_type_animal = 3)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-12-18' AND x.motif = 'Perte d''appétit');

INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-12-14', 'Contrôle du poids', 'confirmée', NULL, '2026-12-11 12:10:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Croquette' AND a.id_type_animal = 4
WHERE c.num = '0000000005'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Croquette' AND a2.id_type_animal = 4)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-12-14' AND x.motif = 'Contrôle du poids');

INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-12-20', 'Problème de plumage', 'demandée', NULL, '2026-12-11 17:20:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Paco' AND a.id_type_animal = 5
WHERE c.num = '0000000006'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Paco' AND a2.id_type_animal = 5)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-12-20' AND x.motif = 'Problème de plumage');

INSERT OR IGNORE INTO consultation (id_customer, id_animal, date_souhaitee, motif, status, notes, created_at)
SELECT c.id, a.id, '2026-12-02', 'Rappel de vaccin', 'annulée', 'Reporté à janvier', '2026-11-25 09:00:00'
FROM customer c
INNER JOIN animal a ON a.nom = 'Rex' AND a.id_type_animal = 1
WHERE c.num = '0000000001'
  AND a.id = (SELECT MIN(a2.id) FROM animal a2 WHERE a2.nom = 'Rex' AND a2.id_type_animal = 1)
  AND NOT EXISTS (SELECT 1 FROM consultation x WHERE x.id_customer = c.id AND x.id_animal = a.id AND x.date_souhaitee = '2026-12-02' AND x.motif = 'Rappel de vaccin');
