<?php

declare(strict_types=1);

namespace iutnc\deefy\render;

use iutnc\deefy\audio\lists\AudioList;
use iutnc\deefy\audio\tracks\AlbumTrack;
use iutnc\deefy\audio\tracks\AudioTrack;
use iutnc\deefy\audio\tracks\PodcastTrack;

class AudioListRenderer implements Renderer
{
    private AudioList $liste;

    public function __construct(AudioList $liste)
    {
        $this->liste = $liste;
    }

    public function render(int $selector = self::COMPACT): string
    {
        $l = $this->liste;
        $html = '<section class="playlist">'
            . '<h2>' . htmlspecialchars($l->nom, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</h2>'
            . '<p class="playlist-meta">' . $l->nbPistes . ' piste' . ($l->nbPistes > 1 ? 's' : '')
            . ' · durée totale ' . AudioTrackRenderer::formatDuree($l->duree) . '</p>';

        if ($l->nbPistes === 0) {
            $html .= '<p class="empty">Cette playlist ne contient encore aucune piste.</p>';
        } else {
            $html .= '<ol class="tracks">';
            foreach ($l->pistes as $piste) {
                $html .= '<li>' . self::rendererPour($piste)->render($selector) . '</li>';
            }
            $html .= '</ol>';
        }

        return $html . '</section>';
    }

    public static function rendererPour(AudioTrack $piste): Renderer
    {
        if ($piste instanceof AlbumTrack) {
            return new AlbumTrackRenderer($piste);
        }
        if ($piste instanceof PodcastTrack) {
            return new PodcastTrackRenderer($piste);
        }
        throw new \InvalidArgumentException('Type de piste non pris en charge');
    }
}
