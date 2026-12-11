-- Development/reference data consolidated from timestamped SQLite migrations.
-- Apply after table-final.sql to a new, empty database.
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- role: 4 row(s)
INSERT INTO "role" ("id", "libelle") VALUES (1, 'visiteur');
INSERT INTO "role" ("id", "libelle") VALUES (2, 'utilisateur');
INSERT INTO "role" ("id", "libelle") VALUES (3, 'gestionnaire');
INSERT INTO "role" ("id", "libelle") VALUES (4, 'admin');

-- race: 3 row(s)
INSERT INTO "race" ("id", "libelle") VALUES (1, 'Canidés');
INSERT INTO "race" ("id", "libelle") VALUES (2, 'Félidés');
INSERT INTO "race" ("id", "libelle") VALUES (3, 'NAC');

-- category: 5 row(s)
INSERT INTO "category" ("id", "libelle") VALUES (1, 'Alimentation');
INSERT INTO "category" ("id", "libelle") VALUES (2, 'Hygiène et soins');
INSERT INTO "category" ("id", "libelle") VALUES (3, 'Médicaments vétérinaires');
INSERT INTO "category" ("id", "libelle") VALUES (4, 'Accessoires');
INSERT INTO "category" ("id", "libelle") VALUES (5, 'Antiparasitaires');

-- type_animal: 5 row(s)
INSERT INTO "type_animal" ("id", "id_race", "libelle") VALUES (1, 1, 'Chien');
INSERT INTO "type_animal" ("id", "id_race", "libelle") VALUES (2, 2, 'Chat');
INSERT INTO "type_animal" ("id", "id_race", "libelle") VALUES (3, 3, 'Lapin');
INSERT INTO "type_animal" ("id", "id_race", "libelle") VALUES (4, 3, 'Hamster');
INSERT INTO "type_animal" ("id", "id_race", "libelle") VALUES (5, 3, 'Oiseau');

-- user: 4 row(s)
INSERT INTO "user" ("id", "role_id", "nom", "email", "mot_de_passe", "email_verified_at") VALUES (1, 4, 'Administrateur démo', 'admin@clinique-veto.test', '$2y$12$.yVWdc.5ylgCPfPdTZchk.t4PyzP3ufmIWJjjpg8Z9BMkczY2UHVG', '2026-12-11 10:52:47');
INSERT INTO "user" ("id", "role_id", "nom", "email", "mot_de_passe", "email_verified_at") VALUES (2, 3, 'Gestionnaire démo', 'gestion@clinique-veto.test', '$2y$12$F8a9hKSRG.WlRizfF0yTj.A3RhpvsCG0WSpHvoM6IqkE.gszYakmC', '2026-12-11 10:52:47');
INSERT INTO "user" ("id", "role_id", "nom", "email", "mot_de_passe", "email_verified_at") VALUES (3, 2, 'Client démo', 'client@clinique-veto.test', '$2y$12$JTjt0dKSAMLWVXJRBv9ZGe0Lznetbz5OK5UHgNGNTls3eNdhjL8Ri', '2026-12-11 10:52:47');
INSERT INTO "user" ("id", "role_id", "nom", "email", "mot_de_passe", "email_verified_at") VALUES (4, 1, 'Visiteur démo', 'visiteur@clinique-veto.test', '$2y$12$nmXb1Oy7jVJWnWrk0XPMPe0g8AUB6a3zrin7R35dVz6CozicOw6K6', '2026-12-11 10:52:47');

-- customer: 6 row(s)
INSERT INTO "customer" ("id", "nom", "prenom", "num", "adresse", "deleted_at", "email", "user_id") VALUES (1, 'Client démonstration 01', 'Amina', '0000000001', 'Adresse fictive 1', NULL, NULL, NULL);
INSERT INTO "customer" ("id", "nom", "prenom", "num", "adresse", "deleted_at", "email", "user_id") VALUES (2, 'Client démonstration 02', 'Noah', '0000000002', 'Adresse fictive 2', NULL, NULL, NULL);
INSERT INTO "customer" ("id", "nom", "prenom", "num", "adresse", "deleted_at", "email", "user_id") VALUES (3, 'Client démonstration 03', 'Lina', '0000000003', 'Adresse fictive 3', NULL, NULL, NULL);
INSERT INTO "customer" ("id", "nom", "prenom", "num", "adresse", "deleted_at", "email", "user_id") VALUES (4, 'Client démonstration 04', 'Moussa', '0000000004', 'Adresse fictive 4', NULL, NULL, NULL);
INSERT INTO "customer" ("id", "nom", "prenom", "num", "adresse", "deleted_at", "email", "user_id") VALUES (5, 'Client démonstration 05', 'Ines', '0000000005', 'Adresse fictive 5', NULL, NULL, NULL);
INSERT INTO "customer" ("id", "nom", "prenom", "num", "adresse", "deleted_at", "email", "user_id") VALUES (6, 'Client démonstration 06', 'Leo', '0000000006', 'Adresse fictive 6', NULL, NULL, NULL);

-- animal: 8 row(s)
INSERT INTO "animal" ("id", "id_type_animal", "nom", "date_naissance", "poids", "sexe", "deleted_at") VALUES (1, 1, 'Rex', '2019-05-12', 28.5, 'M', NULL);
INSERT INTO "animal" ("id", "id_type_animal", "nom", "date_naissance", "poids", "sexe", "deleted_at") VALUES (2, 2, 'Minou', '2021-03-08', 4.2, 'F', NULL);
INSERT INTO "animal" ("id", "id_type_animal", "nom", "date_naissance", "poids", "sexe", "deleted_at") VALUES (3, 1, 'Luna', '2020-11-20', 22, 'F', NULL);
INSERT INTO "animal" ("id", "id_type_animal", "nom", "date_naissance", "poids", "sexe", "deleted_at") VALUES (4, 2, 'Nala', '2022-07-01', 3.8, 'F', NULL);
INSERT INTO "animal" ("id", "id_type_animal", "nom", "date_naissance", "poids", "sexe", "deleted_at") VALUES (5, 3, 'Caramel', '2023-02-14', 1.6, 'M', NULL);
INSERT INTO "animal" ("id", "id_type_animal", "nom", "date_naissance", "poids", "sexe", "deleted_at") VALUES (6, 1, 'Simba', '2018-09-30', 31, 'M', NULL);
INSERT INTO "animal" ("id", "id_type_animal", "nom", "date_naissance", "poids", "sexe", "deleted_at") VALUES (7, 4, 'Croquette', '2024-01-10', 0.12, 'F', NULL);
INSERT INTO "animal" ("id", "id_type_animal", "nom", "date_naissance", "poids", "sexe", "deleted_at") VALUES (8, 5, 'Paco', '2023-06-05', 0.09, 'M', NULL);

-- animal_customer: 8 row(s)
INSERT INTO "animal_customer" ("id", "id_animal", "id_customer") VALUES (1, 1, 1);
INSERT INTO "animal_customer" ("id", "id_animal", "id_customer") VALUES (2, 2, 1);
INSERT INTO "animal_customer" ("id", "id_animal", "id_customer") VALUES (3, 3, 2);
INSERT INTO "animal_customer" ("id", "id_animal", "id_customer") VALUES (4, 4, 3);
INSERT INTO "animal_customer" ("id", "id_animal", "id_customer") VALUES (5, 5, 3);
INSERT INTO "animal_customer" ("id", "id_animal", "id_customer") VALUES (6, 6, 4);
INSERT INTO "animal_customer" ("id", "id_animal", "id_customer") VALUES (7, 7, 5);
INSERT INTO "animal_customer" ("id", "id_animal", "id_customer") VALUES (8, 8, 6);

-- product: 18 row(s)
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (1, 1, 'Croquettes pour chien', 'Croquettes complètes pour chiens adultes, sac de 5 kg', 45000, 'assets/images/products/dog-food.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (2, 1, 'Croquettes pour chat', 'Alimentation équilibrée pour chats adultes, sac de 2 kg', 28000, 'assets/images/products/cat-food.jpg', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (3, 1, 'Pâtée pour chat', 'Aliment humide au poulet pour chats', 8000, 'assets/images/products/cat-pate.jpg', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (4, 1, 'Lait pour chiot', 'Lait maternisé adapté aux jeunes chiots', 25000, 'assets/images/products/puppy.jpg', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (5, 2, 'Shampooing pour chien', 'Shampooing doux pour le pelage des chiens', 18000, 'assets/images/products/dog-shampoo.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (6, 2, 'Shampooing pour chat', 'Shampooing spécial pour chats', 20000, 'assets/images/products/cat-bath.jpg', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (7, 2, 'Désinfectant vétérinaire', 'Solution désinfectante pour les soins externes', 15000, 'assets/images/products/dog-shampoo.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (8, 2, 'Nettoyant pour oreilles', 'Solution nettoyante pour les oreilles des animaux', 12000, 'assets/images/products/cat-grooming.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (9, 3, 'Vitamines pour animaux', 'Complément vitaminé pour animaux', 22000, 'assets/images/products/dog-food.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (10, 3, 'Solution de réhydratation', 'Solution de réhydratation vétérinaire', 10000, 'assets/images/products/puppy.jpg', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (11, 3, 'Pommade cicatrisante', 'Pommade pour les petites plaies cutanées', 16000, 'assets/images/products/dog-shampoo.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (12, 4, 'Collier pour chien', 'Collier réglable pour chien', 12000, 'assets/images/products/dog-collar.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (13, 4, 'Laisse pour chien', 'Laisse résistante pour promenade', 15000, 'assets/images/products/dog-leash.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (14, 4, 'Gamelle pour animaux', 'Gamelle en acier inoxydable', 10000, 'assets/images/products/dog-bowl.jpg', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (15, 4, 'Brosse pour animaux', 'Brosse pour entretien du pelage', 9000, 'assets/images/products/pet-brush.jpg', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (16, 5, 'Antiparasitaire pour chien', 'Produit vétérinaire contre les parasites externes', 30000, 'assets/images/products/dog-collar.webp', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (17, 5, 'Antiparasitaire pour chat', 'Produit vétérinaire contre les parasites externes', 25000, 'assets/images/products/cat-bath.jpg', 0, 5);
INSERT INTO "product" ("id", "id_category", "libelle", "description", "prix_unitaire", "image", "stock_quantity", "low_stock_threshold") VALUES (18, 5, 'Collier antiparasitaire', 'Collier de protection contre les parasites', 35000, 'assets/images/products/dog-collar.webp', 0, 5);

-- orders: 6 row(s)
INSERT INTO "orders" ("id", "id_customer", "date_commande", "status", "deleted_at") VALUES (1, 1, '2026-12-01', 'livrée', NULL);
INSERT INTO "orders" ("id", "id_customer", "date_commande", "status", "deleted_at") VALUES (2, 2, '2026-12-03', 'expédiée', NULL);
INSERT INTO "orders" ("id", "id_customer", "date_commande", "status", "deleted_at") VALUES (3, 3, '2026-12-05', 'en cours', NULL);
INSERT INTO "orders" ("id", "id_customer", "date_commande", "status", "deleted_at") VALUES (4, 4, '2026-12-06', 'livrée', NULL);
INSERT INTO "orders" ("id", "id_customer", "date_commande", "status", "deleted_at") VALUES (5, 5, '2026-12-08', 'en cours', NULL);
INSERT INTO "orders" ("id", "id_customer", "date_commande", "status", "deleted_at") VALUES (6, 6, '2026-12-09', 'livrée', NULL);

-- order_line: 6 row(s)
INSERT INTO "order_line" ("id", "id_order", "id_product", "quantite", "prix_unitaire", "sous_total") VALUES (1, 1, 1, 2, 45000, 90000);
INSERT INTO "order_line" ("id", "id_order", "id_product", "quantite", "prix_unitaire", "sous_total") VALUES (2, 2, 5, 1, 18000, 18000);
INSERT INTO "order_line" ("id", "id_order", "id_product", "quantite", "prix_unitaire", "sous_total") VALUES (3, 3, 3, 3, 8000, 24000);
INSERT INTO "order_line" ("id", "id_order", "id_product", "quantite", "prix_unitaire", "sous_total") VALUES (4, 4, 14, 1, 10000, 10000);
INSERT INTO "order_line" ("id", "id_order", "id_product", "quantite", "prix_unitaire", "sous_total") VALUES (5, 5, 9, 1, 22000, 22000);
INSERT INTO "order_line" ("id", "id_order", "id_product", "quantite", "prix_unitaire", "sous_total") VALUES (6, 6, 12, 1, 12000, 12000);

-- consultation: 9 row(s)
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (1, 1, 1, '2026-12-15', 'Vaccination annuelle', 'demandée', NULL, '2026-12-11 09:15:00', NULL, NULL);
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (2, 2, 3, '2026-12-12', 'Boiterie patte arrière', 'confirmée', 'Prévoir une radiographie', '2026-12-10 14:30:00', '2026-12-12 09:00:00', NULL);
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (3, 3, 4, '2026-12-10', 'Toux persistante', 'annulée', 'Annulée par le client', '2026-12-09 11:05:00', NULL, 'Annulée par le client');
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (4, 4, 6, '2026-11-28', 'Contrôle post-opératoire', 'terminée', 'Cicatrisation correcte', '2026-11-20 16:00:00', NULL, NULL);
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (5, 1, 2, '2026-11-15', 'Stérilisation', 'terminée', 'Intervention réalisée sans complication', '2026-11-02 10:00:00', NULL, NULL);
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (6, 3, 5, '2026-12-18', 'Perte d''appétit', 'demandée', NULL, '2026-12-11 08:45:00', NULL, NULL);
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (7, 5, 7, '2026-12-14', 'Contrôle du poids', 'confirmée', NULL, '2026-12-11 12:10:00', '2026-12-14 09:00:00', NULL);
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (8, 6, 8, '2026-12-20', 'Problème de plumage', 'demandée', NULL, '2026-12-11 17:20:00', NULL, NULL);
INSERT INTO "consultation" ("id", "id_customer", "id_animal", "date_souhaitee", "motif", "status", "notes", "created_at", "date_confirmee", "motif_annulation") VALUES (9, 1, 1, '2026-12-02', 'Rappel de vaccin', 'annulée', 'Reporté à janvier', '2026-11-25 09:00:00', NULL, 'Reporté à janvier');

-- posts: 2 row(s)
INSERT INTO "posts" ("id", "title", "content", "created_at", "updated_at") VALUES (1, 'Hello Flight', 'Your first post from the skeleton migration.', '2026-12-11 10:52:47', '2026-12-11 10:52:47');
INSERT INTO "posts" ("id", "title", "content", "created_at", "updated_at") VALUES (2, 'Build something great', 'Inject SimplePdo, use ActiveRecord, render with Twig.', '2026-12-11 10:52:47', '2026-12-11 10:52:47');

-- _migrations: 15 row(s)
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (1, '20240803000000_create_posts.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (2, '20261201000000_create_core_tables.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (3, '20261208230000_create_consultation.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (4, '20261208230100_seed_animal_types.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (5, '20261208230200_seed_roles_catalog.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (6, '20261209091500_add_soft_delete_columns.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (7, '20261209110000_assign_product_images.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (8, '20261209120000_seed_demo_customers_orders.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (9, '20261211120000_seed_demo_users_animals_consultations.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (10, '20261211140000_add_consultation_scheduling.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (11, '20261211150000_backfill_consultation_schedules.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (12, '20261211160000_add_customer_checkout_details.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (13, '20261211170000_add_email_verification.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (14, '20261211180000_create_audit_and_order_status_history.sql', '2026-12-11T10:52:47+00:00');
INSERT INTO "_migrations" ("id", "name", "applied_at") VALUES (15, '20261211190000_level3_comfort_features.sql', '2026-12-11T10:52:47+00:00');

COMMIT;
