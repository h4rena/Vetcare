UPDATE product SET image = 'assets/images/products/dog-food.webp'
WHERE libelle IN ('Croquettes pour chien', 'Vitamines pour animaux')
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/cat-food.jpg'
WHERE libelle = 'Croquettes pour chat'
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/cat-pate.jpg'
WHERE libelle = 'Pâtée pour chat'
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/puppy.jpg'
WHERE libelle IN ('Lait pour chiot', 'Solution de réhydratation')
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/dog-shampoo.webp'
WHERE libelle IN ('Shampooing pour chien', 'Désinfectant vétérinaire', 'Pommade cicatrisante')
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/cat-bath.jpg'
WHERE libelle IN ('Shampooing pour chat', 'Antiparasitaire pour chat')
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/cat-grooming.webp'
WHERE libelle = 'Nettoyant pour oreilles'
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/dog-collar.webp'
WHERE libelle IN ('Collier pour chien', 'Antiparasitaire pour chien', 'Collier antiparasitaire')
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/dog-leash.webp'
WHERE libelle = 'Laisse pour chien'
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/dog-bowl.jpg'
WHERE libelle = 'Gamelle pour animaux'
AND (image IS NULL OR image = '');

UPDATE product SET image = 'assets/images/products/pet-brush.jpg'
WHERE libelle = 'Brosse pour animaux'
AND (image IS NULL OR image = '');
