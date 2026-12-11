INSERT OR IGNORE INTO race (id, libelle) VALUES
    (1, 'Canidés'),
    (2, 'Félidés'),
    (3, 'NAC');

INSERT OR IGNORE INTO type_animal (id, id_race, libelle) VALUES
    (1, 1, 'Chien'),
    (2, 2, 'Chat'),
    (3, 3, 'Lapin'),
    (4, 3, 'Hamster'),
    (5, 3, 'Oiseau');
