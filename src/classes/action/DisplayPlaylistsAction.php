<?php

declare(strict_types=1);

namespace iutnc\deefy\action;

use iutnc\deefy\render\AudioTrackRenderer;
use iutnc\deefy\repository\DeefyRepository;

/**
 * Fonctionnalité 1 : liste des playlists enregistrées en base.
 */
class DisplayPlaylistsAction extends Action
{
    public function execute(): string
    {
        $playlists = DeefyRepository::getInstance()->findAllPlaylists();

        $html = '<h2>Mes playlists</h2>';
        if (count($playlists) === 0) {
            return $html . self::message('Aucune playlist enregistrée.')
                . '<p><a class="button" href="?action=add-playlist">Créer une playlist</a></p>';
        }

        $html .= '<ul class="playlists">';
        foreach ($playlists as $p) {
            $nb = (int) $p['nb_pistes'];
            $html .= '<li><a href="?action=playlist&amp;id=' . (int) $p['id'] . '">'
                . '<span class="pl-name">' . self::e($p['nom']) . '</span>'
                . '<span class="pl-meta">' . $nb . ' piste' . ($nb > 1 ? 's' : '') . ' · '
                . AudioTrackRenderer::formatDuree((int) $p['duree']) . '</span>'
                . '</a></li>';
        }
        return $html . '</ul>';
    }
}
