INSERT INTO category (libelle) VALUES
('Alimentation'),
('Hygiène et soins'),
('Médicaments vétérinaires'),
('Accessoires'),
('Antiparasitaires');

INSERT INTO product (id_category, libelle, description, prix_unitaire) VALUES

-- Alimentation
(1, 'Croquettes pour chien', 'Croquettes complètes pour chiens adultes, sac de 5 kg', 45000),
(1, 'Croquettes pour chat', 'Alimentation équilibrée pour chats adultes, sac de 2 kg', 28000),
(1, 'Pâtée pour chat', 'Aliment humide au poulet pour chats', 8000),
(1, 'Lait pour chiot', 'Lait maternisé adapté aux jeunes chiots', 25000),

-- Hygiène et soins
(2, 'Shampooing pour chien', 'Shampooing doux pour le pelage des chiens', 18000),
(2, 'Shampooing pour chat', 'Shampooing spécial pour chats', 20000),
(2, 'Désinfectant vétérinaire', 'Solution désinfectante pour les soins externes', 15000),
(2, 'Nettoyant pour oreilles', 'Solution nettoyante pour les oreilles des animaux', 12000),

-- Médicaments vétérinaires
(3, 'Vitamines pour animaux', 'Complément vitaminé pour animaux', 22000),
(3, 'Solution de réhydratation', 'Solution de réhydratation vétérinaire', 10000),
(3, 'Pommade cicatrisante', 'Pommade pour les petites plaies cutanées', 16000),

-- Accessoires
(4, 'Collier pour chien', 'Collier réglable pour chien', 12000),
(4, 'Laisse pour chien', 'Laisse résistante pour promenade', 15000),
(4, 'Gamelle pour animaux', 'Gamelle en acier inoxydable', 10000),
(4, 'Brosse pour animaux', 'Brosse pour entretien du pelage', 9000),

-- Antiparasitaires
(5, 'Antiparasitaire pour chien', 'Produit vétérinaire contre les parasites externes', 30000),
(5, 'Antiparasitaire pour chat', 'Produit vétérinaire contre les parasites externes', 25000),
(5, 'Collier antiparasitaire', 'Collier de protection contre les parasites', 35000);

