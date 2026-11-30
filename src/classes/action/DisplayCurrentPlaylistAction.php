<?php

declare(strict_types=1);

namespace iutnc\deefy\action;

use iutnc\deefy\session\PlaylistSession;

/**
 * Fonctionnalité 5 : affiche la playlist stockée en session.
 */
class DisplayCurrentPlaylistAction extends Action
{
    public function execute(): string
    {
        $playlist = PlaylistSession::get();
        if ($playlist === null) {
            return '<h2>Playlist courante</h2>'
                . self::message('Aucune playlist courante : choisissez-en une dans "Mes playlists" ou créez-en une.')
                . '<p><a class="button" href="?action=playlists">Mes playlists</a> '
                . '<a class="button secondary" href="?action=add-playlist">Créer une playlist</a></p>';
        }
        return DisplayPlaylistAction::afficher($playlist);
    }
}
