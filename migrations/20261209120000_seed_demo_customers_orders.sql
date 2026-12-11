INSERT INTO customer (nom, prenom, num, adresse)
SELECT 'Client démonstration 01', 'Amina', '0000000001', 'Adresse fictive 1'
WHERE NOT EXISTS (SELECT 1 FROM customer WHERE num = '0000000001');

INSERT INTO customer (nom, prenom, num, adresse)
SELECT 'Client démonstration 02', 'Noah', '0000000002', 'Adresse fictive 2'
WHERE NOT EXISTS (SELECT 1 FROM customer WHERE num = '0000000002');

INSERT INTO customer (nom, prenom, num, adresse)
SELECT 'Client démonstration 03', 'Lina', '0000000003', 'Adresse fictive 3'
WHERE NOT EXISTS (SELECT 1 FROM customer WHERE num = '0000000003');

INSERT INTO customer (nom, prenom, num, adresse)
SELECT 'Client démonstration 04', 'Moussa', '0000000004', 'Adresse fictive 4'
WHERE NOT EXISTS (SELECT 1 FROM customer WHERE num = '0000000004');

INSERT INTO customer (nom, prenom, num, adresse)
SELECT 'Client démonstration 05', 'Ines', '0000000005', 'Adresse fictive 5'
WHERE NOT EXISTS (SELECT 1 FROM customer WHERE num = '0000000005');

INSERT INTO customer (nom, prenom, num, adresse)
SELECT 'Client démonstration 06', 'Leo', '0000000006', 'Adresse fictive 6'
WHERE NOT EXISTS (SELECT 1 FROM customer WHERE num = '0000000006');

INSERT INTO orders (id_customer, date_commande, status)
SELECT c.id, '2026-12-01', 'livrée' FROM customer c
WHERE c.num = '0000000001'
AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.id_customer = c.id AND o.date_commande = '2026-12-01');

INSERT INTO orders (id_customer, date_commande, status)
SELECT c.id, '2026-12-03', 'expédiée' FROM customer c
WHERE c.num = '0000000002'
AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.id_customer = c.id AND o.date_commande = '2026-12-03');

INSERT INTO orders (id_customer, date_commande, status)
SELECT c.id, '2026-12-05', 'en cours' FROM customer c
WHERE c.num = '0000000003'
AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.id_customer = c.id AND o.date_commande = '2026-12-05');

INSERT INTO orders (id_customer, date_commande, status)
SELECT c.id, '2026-12-06', 'livrée' FROM customer c
WHERE c.num = '0000000004'
AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.id_customer = c.id AND o.date_commande = '2026-12-06');

INSERT INTO orders (id_customer, date_commande, status)
SELECT c.id, '2026-12-08', 'en cours' FROM customer c
WHERE c.num = '0000000005'
AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.id_customer = c.id AND o.date_commande = '2026-12-08');

INSERT INTO orders (id_customer, date_commande, status)
SELECT c.id, '2026-12-09', 'livrée' FROM customer c
WHERE c.num = '0000000006'
AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.id_customer = c.id AND o.date_commande = '2026-12-09');

INSERT INTO order_line (id_order, id_product, quantite, prix_unitaire, sous_total)
SELECT o.id, p.id, 2, p.prix_unitaire, p.prix_unitaire * 2
FROM orders o
INNER JOIN customer c ON c.id = o.id_customer
INNER JOIN product p ON p.libelle = 'Croquettes pour chien'
WHERE c.num = '0000000001' AND o.date_commande = '2026-12-01'
AND NOT EXISTS (SELECT 1 FROM order_line ol WHERE ol.id_order = o.id AND ol.id_product = p.id);

INSERT INTO order_line (id_order, id_product, quantite, prix_unitaire, sous_total)
SELECT o.id, p.id, 1, p.prix_unitaire, p.prix_unitaire
FROM orders o
INNER JOIN customer c ON c.id = o.id_customer
INNER JOIN product p ON p.libelle = 'Shampooing pour chien'
WHERE c.num = '0000000002' AND o.date_commande = '2026-12-03'
AND NOT EXISTS (SELECT 1 FROM order_line ol WHERE ol.id_order = o.id AND ol.id_product = p.id);

INSERT INTO order_line (id_order, id_product, quantite, prix_unitaire, sous_total)
SELECT o.id, p.id, 3, p.prix_unitaire, p.prix_unitaire * 3
FROM orders o
INNER JOIN customer c ON c.id = o.id_customer
INNER JOIN product p ON p.libelle = 'Pâtée pour chat'
WHERE c.num = '0000000003' AND o.date_commande = '2026-12-05'
AND NOT EXISTS (SELECT 1 FROM order_line ol WHERE ol.id_order = o.id AND ol.id_product = p.id);

INSERT INTO order_line (id_order, id_product, quantite, prix_unitaire, sous_total)
SELECT o.id, p.id, 1, p.prix_unitaire, p.prix_unitaire
FROM orders o
INNER JOIN customer c ON c.id = o.id_customer
INNER JOIN product p ON p.libelle = 'Gamelle pour animaux'
WHERE c.num = '0000000004' AND o.date_commande = '2026-12-06'
AND NOT EXISTS (SELECT 1 FROM order_line ol WHERE ol.id_order = o.id AND ol.id_product = p.id);

INSERT INTO order_line (id_order, id_product, quantite, prix_unitaire, sous_total)
SELECT o.id, p.id, 1, p.prix_unitaire, p.prix_unitaire
FROM orders o
INNER JOIN customer c ON c.id = o.id_customer
INNER JOIN product p ON p.libelle = 'Vitamines pour animaux'
WHERE c.num = '0000000005' AND o.date_commande = '2026-12-08'
AND NOT EXISTS (SELECT 1 FROM order_line ol WHERE ol.id_order = o.id AND ol.id_product = p.id);

INSERT INTO order_line (id_order, id_product, quantite, prix_unitaire, sous_total)
SELECT o.id, p.id, 1, p.prix_unitaire, p.prix_unitaire
FROM orders o
INNER JOIN customer c ON c.id = o.id_customer
INNER JOIN product p ON p.libelle = 'Collier pour chien'
WHERE c.num = '0000000006' AND o.date_commande = '2026-12-09'
AND NOT EXISTS (SELECT 1 FROM order_line ol WHERE ol.id_order = o.id AND ol.id_product = p.id);
