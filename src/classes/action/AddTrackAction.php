<?php

declare(strict_types=1);

namespace iutnc\deefy\action;

use iutnc\deefy\audio\tracks\AlbumTrack;
use iutnc\deefy\audio\tracks\AudioTrack;
use iutnc\deefy\audio\tracks\PodcastTrack;
use iutnc\deefy\repository\DeefyRepository;
use iutnc\deefy\session\CsrfToken;
use iutnc\deefy\session\PlaylistSession;

/**
 * Fonctionnalité 3 : ajout d'une piste à la playlist courante.
 */
class AddTrackAction extends Action
{
    private const TAILLE_MAX = 20 * 1024 * 1024;

    /** extensions acceptées => types MIME autorisés */
    private const FORMATS = [
        'mp3' => ['audio/mpeg', 'audio/mp3', 'audio/x-mpeg'],
        'ogg' => ['audio/ogg', 'application/ogg'],
        'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave'],
    ];

    private array $erreurs = [];

    public function execute(): string
    {
        $playlist = PlaylistSession::get();
        if ($playlist === null || $playlist->id === null) {
            return '<h2>Ajouter une piste</h2>'
                . self::message('Aucune playlist courante : sélectionnez ou créez d\'abord une playlist.', 'error')
                . '<p><a class="button" href="?action=playlists">Mes playlists</a></p>';
        }

        if ($this->httpMethod !== 'POST') {
            return $this->formulaire($playlist->nom);
        }

        CsrfToken::verifier($_POST['csrf'] ?? null);

        $piste = $this->construirePiste();
        if ($piste === null) {
            return $this->formulaire($playlist->nom, $_POST);
        }

        $fichier = $this->traiterUpload();
        if ($fichier === null) {
            return $this->formulaire($playlist->nom, $_POST);
        }
        if ($fichier !== '') {
            $piste = $this->avecFichier($piste, $fichier);
        }

        try {
            DeefyRepository::getInstance()->addNewTrackToPlaylist($piste, $playlist->id);
        } catch (\Throwable $e) {
            if ($fichier !== '') {
                @unlink(self::dossierAudio() . $fichier);
            }
            throw $e;
        }

        $playlist->ajouterPiste($piste);
        PlaylistSession::set($playlist);

        return self::message('Piste "' . $piste->titre . '" ajoutée à la playlist.', 'success')
            . DisplayPlaylistAction::afficher($playlist);
    }

    private static function dossierAudio(): string
    {
        return dirname(__DIR__, 3) . '/audio/';
    }

    private static function texte(string $cle, int $max = 100): string
    {
        $valeur = trim((string) ($_POST[$cle] ?? ''));
        return mb_substr($valeur, 0, $max);
    }

    /**
     * Valide les champs du formulaire et construit la piste (sans fichier).
     */
    private function construirePiste(): ?AudioTrack
    {
        $type = $_POST['type'] ?? '';
        $titre = self::texte('titre');
        $genre = self::texte('genre', 30);
        $duree = filter_var($_POST['duree'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 86400]]);

        if ($titre === '') {
            $this->erreurs[] = 'Le titre est obligatoire.';
        }
        if ($duree === false) {
            $this->erreurs[] = 'La durée doit être un nombre entier de secondes (entre 0 et 86400).';
        }

        if ($type === 'album') {
            $album = self::texte('album');
            $artiste = self::texte('artiste');
            $annee = filter_var($_POST['annee'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 2100]]);
            $numero = filter_var($_POST['numero'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);

            if ($album === '') {
                $this->erreurs[] = 'Le nom de l\'album est obligatoire.';
            }
            if ($annee === false) {
                $this->erreurs[] = 'L\'année doit être comprise entre 1000 et 2100.';
            }
            if ($numero === false) {
                $this->erreurs[] = 'Le numéro de piste doit être un entier positif.';
            }
            if (count($this->erreurs) > 0) {
                return null;
            }

            $piste = new AlbumTrack($titre, '', $album, $numero);
            $piste->setArtiste($artiste);
            $piste->setAnnee($annee);
        } elseif ($type === 'podcast') {
            $auteur = self::texte('auteur');
            $date = trim((string) ($_POST['date'] ?? ''));
            if ($date !== '') {
                $d = \DateTime::createFromFormat('Y-m-d', $date);
                if ($d === false || $d->format('Y-m-d') !== $date) {
                    $this->erreurs[] = 'La date du podcast est invalide.';
                }
            }
            if (count($this->erreurs) > 0) {
                return null;
            }

            $piste = new PodcastTrack($titre, '');
            $piste->setAuteur($auteur);
            $piste->setDate($date);
        } else {
            $this->erreurs[] = 'Type de piste inconnu.';
            return null;
        }

        $piste->setGenre($genre);
        $piste->setDuree($duree);
        return $piste;
    }

    /**
     * Vérifie et enregistre le fichier audio envoyé.
     * Retourne le nom du fichier stocké, '' si aucun fichier, null en cas d'erreur.
     */
    private function traiterUpload(): ?string
    {
        $f = $_FILES['fichier'] ?? null;
        if ($f === null || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $this->erreurs[] = 'Erreur lors de l\'envoi du fichier.';
            return null;
        }
        if ($f['size'] > self::TAILLE_MAX) {
            $this->erreurs[] = 'Le fichier est trop volumineux (20 Mo maximum).';
            return null;
        }

        $extension = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!isset(self::FORMATS[$extension])) {
            $this->erreurs[] = 'Format non accepté : seuls les fichiers .mp3, .ogg et .wav sont autorisés.';
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, self::FORMATS[$extension], true)) {
            $this->erreurs[] = 'Le contenu du fichier ne correspond pas à un fichier audio valide.';
            return null;
        }

        // nom aléatoire : on ne réutilise jamais le nom fourni par l'utilisateur
        $nom = bin2hex(random_bytes(12)) . '.' . $extension;
        if (!move_uploaded_file($f['tmp_name'], self::dossierAudio() . $nom)) {
            $this->erreurs[] = 'Impossible d\'enregistrer le fichier sur le serveur.';
            return null;
        }
        return $nom;
    }

    private function avecFichier(AudioTrack $piste, string $fichier): AudioTrack
    {
        if ($piste instanceof AlbumTrack) {
            $nouvelle = new AlbumTrack($piste->titre, $fichier, $piste->album, $piste->numeroPiste);
            $nouvelle->setArtiste($piste->artiste);
            $nouvelle->setAnnee($piste->annee);
        } else {
            $nouvelle = new PodcastTrack($piste->titre, $fichier);
            $nouvelle->setAuteur($piste->auteur);
            $nouvelle->setDate($piste->date);
        }
        $nouvelle->setGenre($piste->genre);
        $nouvelle->setDuree($piste->duree);
        return $nouvelle;
    }

    private function formulaire(string $nomPlaylist, array $v = []): string
    {
        $val = fn (string $cle): string => self::e((string) ($v[$cle] ?? ''));
        $type = ($v['type'] ?? 'album') === 'podcast' ? 'podcast' : 'album';

        $html = '<h2>Ajouter une piste</h2>'
            . '<p>Playlist courante : <strong>' . self::e($nomPlaylist) . '</strong></p>';

        if (count($this->erreurs) > 0) {
            $html .= '<ul class="message error">';
            foreach ($this->erreurs as $err) {
                $html .= '<li>' . self::e($err) . '</li>';
            }
            $html .= '</ul>';
        }

        return $html
            . '<form method="post" action="?action=add-track" enctype="multipart/form-data" class="form">'
            . CsrfToken::champ()
            . '<fieldset><legend>Informations générales</legend>'
            . '<label for="type">Type de piste</label>'
            . '<select id="type" name="type">'
            . '<option value="album"' . ($type === 'album' ? ' selected' : '') . '>Piste d\'album</option>'
            . '<option value="podcast"' . ($type === 'podcast' ? ' selected' : '') . '>Podcast</option>'
            . '</select>'
            . '<label for="titre">Titre *</label>'
            . '<input type="text" id="titre" name="titre" maxlength="100" required value="' . $val('titre') . '">'
            . '<label for="genre">Genre</label>'
            . '<input type="text" id="genre" name="genre" maxlength="30" value="' . $val('genre') . '">'
            . '<label for="duree">Durée (en secondes) *</label>'
            . '<input type="number" id="duree" name="duree" min="0" max="86400" required value="' . $val('duree') . '">'
            . '<label for="fichier">Fichier audio (.mp3, .ogg ou .wav, 20 Mo max)</label>'
            . '<input type="file" id="fichier" name="fichier" accept=".mp3,.ogg,.wav,audio/*">'
            . '</fieldset>'
            . '<fieldset><legend>Piste d\'album</legend>'
            . '<label for="artiste">Artiste</label>'
            . '<input type="text" id="artiste" name="artiste" maxlength="100" value="' . $val('artiste') . '">'
            . '<label for="album">Album</label>'
            . '<input type="text" id="album" name="album" maxlength="100" value="' . $val('album') . '">'
            . '<label for="annee">Année</label>'
            . '<input type="number" id="annee" name="annee" min="1000" max="2100" value="' . $val('annee') . '">'
            . '<label for="numero">Numéro de piste dans l\'album</label>'
            . '<input type="number" id="numero" name="numero" min="1" max="999" value="' . $val('numero') . '">'
            . '</fieldset>'
            . '<fieldset><legend>Podcast</legend>'
            . '<label for="auteur">Auteur</label>'
            . '<input type="text" id="auteur" name="auteur" maxlength="100" value="' . $val('auteur') . '">'
            . '<label for="date">Date</label>'
            . '<input type="date" id="date" name="date" value="' . $val('date') . '">'
            . '</fieldset>'
            . '<button type="submit">Ajouter la piste</button>'
            . '</form>';
    }
}
