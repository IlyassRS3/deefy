-- Deefy : création et remplissage de la base de données (MySQL / MariaDB)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS playlist2track;
DROP TABLE IF EXISTS track;
DROP TABLE IF EXISTS playlist;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE playlist (
    id  INT(11) NOT NULL AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- type : 'A' = piste d'album, 'P' = podcast
CREATE TABLE track (
    id             INT(11) NOT NULL AUTO_INCREMENT,
    titre          VARCHAR(100) NOT NULL,
    genre          VARCHAR(30) DEFAULT NULL,
    duree          INT(11) DEFAULT NULL,
    filename       VARCHAR(100) DEFAULT NULL,
    type           CHAR(1) NOT NULL,
    artiste_album  VARCHAR(100) DEFAULT NULL,
    titre_album    VARCHAR(100) DEFAULT NULL,
    annee_album    INT(11) DEFAULT NULL,
    numero_album   INT(11) DEFAULT NULL,
    auteur_podcast VARCHAR(100) DEFAULT NULL,
    date_podcast   DATE DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE playlist2track (
    id_pl               INT(11) NOT NULL,
    id_track            INT(11) NOT NULL,
    no_piste_dans_liste INT(11) NOT NULL,
    PRIMARY KEY (id_pl, id_track),
    CONSTRAINT fk_p2t_playlist FOREIGN KEY (id_pl) REFERENCES playlist (id) ON DELETE CASCADE,
    CONSTRAINT fk_p2t_track FOREIGN KEY (id_track) REFERENCES track (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Données de test

INSERT INTO playlist (id, nom) VALUES
(1, 'Best of pop'),
(2, 'Soirée rock'),
(3, 'Podcasts du matin'),
(4, 'Ma playlist vide');

INSERT INTO track (id, titre, genre, duree, filename, type, artiste_album, titre_album, annee_album, numero_album, auteur_podcast, date_podcast) VALUES
(1, 'Blinding Lights', 'pop', 200, 'extrait-01.wav', 'A', 'The Weeknd', 'After Hours', 2020, 9, NULL, NULL),
(2, 'Thriller', 'pop', 357, 'extrait-02.wav', 'A', 'Michael Jackson', 'Thriller', 1982, 4, NULL, NULL),
(3, 'Levitating', 'pop', 203, 'extrait-03.wav', 'A', 'Dua Lipa', 'Future Nostalgia', 2020, 5, NULL, NULL),
(4, 'Bohemian Rhapsody', 'rock', 354, 'extrait-04.wav', 'A', 'Queen', 'A Night at the Opera', 1975, 11, NULL, NULL),
(5, 'Smells Like Teen Spirit', 'rock', 301, 'extrait-05.wav', 'A', 'Nirvana', 'Nevermind', 1991, 1, NULL, NULL),
(6, 'Hotel California', 'rock', 391, 'extrait-06.wav', 'A', 'Eagles', 'Hotel California', 1976, 1, NULL, NULL),
(7, 'Les bases du PHP objet', 'technologie', 1520, 'extrait-01.wav', 'P', NULL, NULL, NULL, NULL, 'Radio IUT', '2026-09-15'),
(8, 'Sécurité des applications web', 'technologie', 1845, 'extrait-03.wav', 'P', NULL, NULL, NULL, NULL, 'Radio IUT', '2026-10-02'),
(9, 'Histoire du jazz', 'culture', 2410, 'extrait-05.wav', 'P', NULL, NULL, NULL, NULL, 'Les ondes du soir', '2026-06-21');

INSERT INTO playlist2track (id_pl, id_track, no_piste_dans_liste) VALUES
(1, 1, 1),
(1, 2, 2),
(1, 3, 3),
(2, 4, 1),
(2, 5, 2),
(2, 6, 3),
(2, 2, 4),
(3, 7, 1),
(3, 8, 2),
(3, 9, 3);

ALTER TABLE playlist AUTO_INCREMENT = 5;
ALTER TABLE track AUTO_INCREMENT = 10;
