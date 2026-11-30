<?php

declare(strict_types=1);

namespace iutnc\deefy\action;

use iutnc\deefy\session\PlaylistSession;

class DefaultAction extends Action
{
    public function execute(): string
    {
        $courante = PlaylistSession::get();
        $info = $courante === null
            ? 'Aucune playlist courante pour le moment.'
            : 'Playlist courante : ' . $courante->nom;

        return '<section class="welcome">'
            . '<h2>Bienvenue sur Deefy</h2>'
            . '<p>Écoutez et organisez vos pistes audio et podcasts en playlists.</p>'
            . '<p class="current">' . self::e($info) . '</p>'
            . '<div class="cards">'
            . '<a class="card" href="?action=playlists"><strong>Mes playlists</strong><span>Parcourir les playlists enregistrées</span></a>'
            . '<a class="card" href="?action=add-playlist"><strong>Créer une playlist</strong><span>Nouvelle playlist vide</span></a>'
            . '<a class="card" href="?action=current"><strong>Playlist courante</strong><span>Afficher et compléter la playlist en cours</span></a>'
            . '</div>'
            . '</section>';
    }
}
