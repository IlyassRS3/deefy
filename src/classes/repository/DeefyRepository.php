<?php

declare(strict_types=1);

namespace iutnc\deefy\repository;

use iutnc\deefy\audio\lists\Playlist;
use iutnc\deefy\audio\tracks\AlbumTrack;
use iutnc\deefy\audio\tracks\AudioTrack;
use iutnc\deefy\audio\tracks\PodcastTrack;
use PDO;

/**
 * Accès à la base de données (singleton). Toutes les requêtes paramétrées
 * passent par des requêtes préparées pour éviter les injections SQL.
 */
class DeefyRepository
{
    private PDO $pdo;
    private static ?DeefyRepository $instance = null;
    private static array $config = [];

    private function __construct(array $conf)
    {
        $this->pdo = new PDO($conf['dsn'], $conf['user'], $conf['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (str_starts_with($conf['dsn'], 'sqlite:')) {
            $this->pdo->exec('PRAGMA foreign_keys = ON');
        }
    }

    public static function setConfig(string $file): void
    {
        $conf = is_file($file) ? parse_ini_file($file) : false;
        if ($conf === false) {
            // l'erreur sera signalée au premier accès à la base
            self::$config = [];
            return;
        }

        $driver = $conf['driver'] ?? 'mysql';
        if ($driver === 'sqlite') {
            $path = $conf['database'];
            if (!str_starts_with($path, '/')) {
                $path = dirname($file) . '/' . $path;
            }
            $dsn = 'sqlite:' . $path;
        } else {
            $dsn = sprintf(
                '%s:host=%s;dbname=%s;charset=utf8mb4',
                $driver,
                $conf['host'] ?? 'localhost',
                $conf['database'] ?? ''
            );
        }

        self::$config = [
            'dsn' => $dsn,
            'user' => $conf['username'] ?? null,
            'pass' => $conf['password'] ?? null,
        ];
    }

    public static function getInstance(): DeefyRepository
    {
        if (self::$instance === null) {
            if (count(self::$config) === 0) {
                throw new \PDOException('Configuration de la base de données absente ou invalide');
            }
            self::$instance = new DeefyRepository(self::$config);
        }
        return self::$instance;
    }

    /**
     * Liste des playlists avec leur nombre de pistes et leur durée totale.
     */
    public function findAllPlaylists(): array
    {
        $sql = 'SELECT p.id, p.nom, COUNT(t.id) AS nb_pistes, COALESCE(SUM(t.duree), 0) AS duree
                FROM playlist p
                LEFT JOIN playlist2track pt ON pt.id_pl = p.id
                LEFT JOIN track t ON t.id = pt.id_track
                GROUP BY p.id, p.nom
                ORDER BY p.nom';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function findPlaylistById(int $id): ?Playlist
    {
        $stmt = $this->pdo->prepare('SELECT id, nom FROM playlist WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT t.* FROM track t
             INNER JOIN playlist2track pt ON pt.id_track = t.id
             WHERE pt.id_pl = ?
             ORDER BY pt.no_piste_dans_liste'
        );
        $stmt->execute([$id]);

        $pistes = [];
        foreach ($stmt->fetchAll() as $t) {
            $pistes[] = $this->creerPiste($t);
        }

        $playlist = new Playlist($row['nom'], $pistes);
        $playlist->setId((int) $row['id']);
        return $playlist;
    }

    public function saveEmptyPlaylist(Playlist $playlist): Playlist
    {
        $stmt = $this->pdo->prepare('INSERT INTO playlist (nom) VALUES (?)');
        $stmt->execute([$playlist->nom]);
        $playlist->setId((int) $this->pdo->lastInsertId());
        return $playlist;
    }

    public function saveTrack(AudioTrack $track): AudioTrack
    {
        $valeurs = [
            'titre' => $track->titre,
            'genre' => $track->genre,
            'duree' => $track->duree,
            'filename' => $track->nomFichier,
            'type' => 'A',
            'artiste_album' => null,
            'titre_album' => null,
            'annee_album' => null,
            'numero_album' => null,
            'auteur_podcast' => null,
            'date_podcast' => null,
        ];

        if ($track instanceof AlbumTrack) {
            $valeurs['artiste_album'] = $track->artiste;
            $valeurs['titre_album'] = $track->album;
            $valeurs['annee_album'] = $track->annee;
            $valeurs['numero_album'] = $track->numeroPiste;
        } elseif ($track instanceof PodcastTrack) {
            $valeurs['type'] = 'P';
            $valeurs['auteur_podcast'] = $track->auteur;
            $valeurs['date_podcast'] = $track->date !== '' ? $track->date : null;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO track (titre, genre, duree, filename, type, artiste_album, titre_album,
                                annee_album, numero_album, auteur_podcast, date_podcast)
             VALUES (:titre, :genre, :duree, :filename, :type, :artiste_album, :titre_album,
                     :annee_album, :numero_album, :auteur_podcast, :date_podcast)'
        );
        $stmt->execute($valeurs);
        $track->setId((int) $this->pdo->lastInsertId());
        return $track;
    }

    public function addTrackToPlaylist(int $idTrack, int $idPlaylist): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(MAX(no_piste_dans_liste), 0) + 1 FROM playlist2track WHERE id_pl = ?'
        );
        $stmt->execute([$idPlaylist]);
        $numero = (int) $stmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            'INSERT INTO playlist2track (id_pl, id_track, no_piste_dans_liste) VALUES (?, ?, ?)'
        );
        $stmt->execute([$idPlaylist, $idTrack, $numero]);
    }

    /**
     * Enregistre une nouvelle piste et l'ajoute à la playlist dans une même transaction.
     */
    public function addNewTrackToPlaylist(AudioTrack $track, int $idPlaylist): AudioTrack
    {
        $this->pdo->beginTransaction();
        try {
            $this->saveTrack($track);
            $this->addTrackToPlaylist($track->id, $idPlaylist);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
        return $track;
    }

    private function creerPiste(array $t): AudioTrack
    {
        if ($t['type'] === 'P') {
            $piste = new PodcastTrack($t['titre'], (string) $t['filename']);
            $piste->setAuteur((string) $t['auteur_podcast']);
            $piste->setDate((string) $t['date_podcast']);
        } else {
            $piste = new AlbumTrack(
                $t['titre'],
                (string) $t['filename'],
                (string) $t['titre_album'],
                (int) $t['numero_album']
            );
            $piste->setArtiste((string) $t['artiste_album']);
            $piste->setAnnee((int) $t['annee_album']);
        }
        $piste->setId((int) $t['id']);
        $piste->setGenre((string) $t['genre']);
        $piste->setDuree((int) $t['duree']);
        return $piste;
    }
}
