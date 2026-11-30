<?php

declare(strict_types=1);

namespace iutnc\deefy\render;

use iutnc\deefy\audio\tracks\PodcastTrack;

class PodcastTrackRenderer extends AudioTrackRenderer
{
    public function __construct(PodcastTrack $track)
    {
        parent::__construct($track);
    }

    protected function compact(): string
    {
        $t = $this->track;
        $meta = 'Podcast';
        if ($t->auteur !== '') {
            $meta .= ' de ' . self::e($t->auteur);
        }
        return '<div class="track">'
            . '<div class="track-info">'
            . '<span class="track-title">' . self::e($t->titre) . '</span>'
            . '<span class="track-meta">' . $meta . ' · ' . self::formatDuree($t->duree) . '</span>'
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
            . '<dt>Auteur</dt><dd>' . self::e($t->auteur) . '</dd>'
            . '<dt>Date</dt><dd>' . self::e($t->date) . '</dd>'
            . '<dt>Genre</dt><dd>' . self::e($t->genre) . '</dd>'
            . '<dt>Durée</dt><dd>' . self::formatDuree($t->duree) . '</dd>'
            . '</dl>'
            . $this->audio()
            . '</article>';
    }
}
