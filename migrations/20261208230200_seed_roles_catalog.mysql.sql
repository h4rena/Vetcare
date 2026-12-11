-- Reference catalog: roles, categories and products (MySQL).
-- Idempotent: safe to re-run and safe on an existing database.

INSERT IGNORE INTO `role` (`id`, `libelle`) VALUES
    (1, 'visiteur'),
    (2, 'utilisateur'),
    (3, 'gestionnaire'),
    (4, 'admin');

INSERT IGNORE INTO `category` (`id`, `libelle`) VALUES
    (1, 'Alimentation'),
    (2, 'Hygiène et soins'),
    (3, 'Médicaments vétérinaires'),
    (4, 'Accessoires'),
    (5, 'Antiparasitaires');

INSERT IGNORE INTO `product` (`id`, `id_category`, `libelle`, `description`, `prix_unitaire`, `image`) VALUES
    -- Alimentation
    (1, 1, 'Croquettes pour chien', 'Croquettes complètes pour chiens adultes, sac de 5 kg', 45000, 'assets/images/products/dog-food.webp'),
    (2, 1, 'Croquettes pour chat', 'Alimentation équilibrée pour chats adultes, sac de 2 kg', 28000, 'assets/images/products/cat-food.jpg'),
    (3, 1, 'Pâtée pour chat', 'Aliment humide au poulet pour chats', 8000, 'assets/images/products/cat-pate.jpg'),
    (4, 1, 'Lait pour chiot', 'Lait maternisé adapté aux jeunes chiots', 25000, 'assets/images/products/puppy.jpg'),

    -- Hygiène et soins
    (5, 2, 'Shampooing pour chien', 'Shampooing doux pour le pelage des chiens', 18000, 'assets/images/products/dog-shampoo.webp'),
    (6, 2, 'Shampooing pour chat', 'Shampooing spécial pour chats', 20000, 'assets/images/products/cat-bath.jpg'),
    (7, 2, 'Désinfectant vétérinaire', 'Solution désinfectante pour les soins externes', 15000, 'assets/images/products/dog-shampoo.webp'),
    (8, 2, 'Nettoyant pour oreilles', 'Solution nettoyante pour les oreilles des animaux', 12000, 'assets/images/products/cat-grooming.webp'),

    -- Médicaments vétérinaires
    (9, 3, 'Vitamines pour animaux', 'Complément vitaminé pour animaux', 22000, 'assets/images/products/dog-food.webp'),
    (10, 3, 'Solution de réhydratation', 'Solution de réhydratation vétérinaire', 10000, 'assets/images/products/puppy.jpg'),
    (11, 3, 'Pommade cicatrisante', 'Pommade pour les petites plaies cutanées', 16000, 'assets/images/products/dog-shampoo.webp'),

    -- Accessoires
    (12, 4, 'Collier pour chien', 'Collier réglable pour chien', 12000, 'assets/images/products/dog-collar.webp'),
    (13, 4, 'Laisse pour chien', 'Laisse résistante pour promenade', 15000, 'assets/images/products/dog-leash.webp'),
    (14, 4, 'Gamelle pour animaux', 'Gamelle en acier inoxydable', 10000, 'assets/images/products/dog-bowl.jpg'),
    (15, 4, 'Brosse pour animaux', 'Brosse pour entretien du pelage', 9000, 'assets/images/products/pet-brush.jpg'),

    -- Antiparasitaires
    (16, 5, 'Antiparasitaire pour chien', 'Produit vétérinaire contre les parasites externes', 30000, 'assets/images/products/dog-collar.webp'),
    (17, 5, 'Antiparasitaire pour chat', 'Produit vétérinaire contre les parasites externes', 25000, 'assets/images/products/cat-bath.jpg'),
    (18, 5, 'Collier antiparasitaire', 'Collier de protection contre les parasites', 35000, 'assets/images/products/dog-collar.webp');
