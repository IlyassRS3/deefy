<?php

declare(strict_types=1);

namespace iutnc\deefy\action;

use iutnc\deefy\audio\lists\Playlist;
use iutnc\deefy\repository\DeefyRepository;
use iutnc\deefy\session\CsrfToken;
use iutnc\deefy\session\PlaylistSession;

/**
 * Fonctionnalité 4 : création d'une playlist vide qui devient la playlist courante.
 */
class AddPlaylistAction extends Action
{
    public function execute(): string
    {
        if ($this->httpMethod !== 'POST') {
            return $this->formulaire();
        }

        CsrfToken::verifier($_POST['csrf'] ?? null);

        $nom = trim((string) ($_POST['nom'] ?? ''));
        if ($nom === '' || mb_strlen($nom) > 100) {
            return $this->formulaire('Le nom doit contenir entre 1 et 100 caractères.', $nom);
        }

        $playlist = DeefyRepository::getInstance()->saveEmptyPlaylist(new Playlist($nom));
        PlaylistSession::set($playlist);

        return self::message('Playlist "' . $nom . '" créée, elle est maintenant la playlist courante.', 'success')
            . DisplayPlaylistAction::afficher($playlist);
    }

    private function formulaire(string $erreur = '', string $nom = ''): string
    {
        $html = '<h2>Créer une playlist</h2>';
        if ($erreur !== '') {
            $html .= self::message($erreur, 'error');
        }
        return $html . '<form method="post" action="?action=add-playlist" class="form">'
            . CsrfToken::champ()
            . '<label for="nom">Nom de la playlist</label>'
            . '<input type="text" id="nom" name="nom" maxlength="100" required value="' . self::e($nom) . '">'
            . '<button type="submit">Créer</button>'
            . '</form>';
    }
}
