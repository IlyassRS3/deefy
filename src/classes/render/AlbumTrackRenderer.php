<?php

declare(strict_types=1);

namespace iutnc\deefy\render;

use iutnc\deefy\audio\tracks\AlbumTrack;

class AlbumTrackRenderer extends AudioTrackRenderer
{
    public function __construct(AlbumTrack $track)
    {
        parent::__construct($track);
    }

    protected function compact(): string
    {
        $t = $this->track;
        return '<div class="track">'
            . '<div class="track-info">'
            . '<span class="track-title">' . self::e($t->titre) . '</span>'
            . '<span class="track-meta">' . self::e($t->artiste) . ' — ' . self::e($t->album)
            . ' · ' . self::formatDuree($t->duree) . '</span>'
            . '</div>'
            . $this->audio()
            . '</div>';
    }

    protected function long(): string
    {
        $t = $this->track;
        return '<article class="track-long">'
            . '<h3>' . self::e($t->titre) . '</h3>'
            . '<dl>'
            . '<dt>Artiste</dt><dd>' . self::e($t->artiste) . '</dd>'
            . '<dt>Album</dt><dd>' . self::e($t->album) . ' (piste ' . self::e($t->numeroPiste) . ')</dd>'
            . '<dt>Année</dt><dd>' . self::e($t->annee) . '</dd>'
            . '<dt>Genre</dt><dd>' . self::e($t->genre) . '</dd>'
            . '<dt>Durée</dt><dd>' . self::formatDuree($t->duree) . '</dd>'
            . '</dl>'
            . $this->audio()
            . '</article>';
    }
}
