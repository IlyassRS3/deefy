<?php

declare(strict_types=1);

namespace iutnc\deefy\action;

use iutnc\deefy\audio\lists\Playlist;
use iutnc\deefy\render\AudioListRenderer;
use iutnc\deefy\repository\DeefyRepository;
use iutnc\deefy\session\PlaylistSession;

/**
 * Fonctionnalité 2 : affiche une playlist choisie, qui devient la playlist courante.
 */
class DisplayPlaylistAction extends Action
{
    public function execute(): string
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            return self::message('Identifiant de playlist invalide.', 'error');
        }

        $playlist = DeefyRepository::getInstance()->findPlaylistById($id);
        if ($playlist === null) {
            return self::message('Cette playlist n\'existe pas.', 'error');
        }

        PlaylistSession::set($playlist);
        return self::afficher($playlist);
    }

    public static function afficher(Playlist $playlist): string
    {
        $renderer = new AudioListRenderer($playlist);
        return $renderer->render(AudioListRenderer::COMPACT)
            . '<p class="actions"><a class="button" href="?action=add-track">Ajouter une piste</a></p>';
    }
}
