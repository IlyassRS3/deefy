<?php

declare(strict_types=1);

namespace iutnc\deefy\render;

use iutnc\deefy\audio\tracks\AudioTrack;

/**
 * Renderer commun aux pistes : render() applique le patron "méthode template",
 * les sous-classes fournissent compact() et long().
 */
abstract class AudioTrackRenderer implements Renderer
{
    protected AudioTrack $track;

    public function __construct(AudioTrack $track)
    {
        $this->track = $track;
    }

    public function render(int $selector = self::COMPACT): string
    {
        return match ($selector) {
            self::LONG => $this->long(),
            default => $this->compact(),
        };
    }

    abstract protected function compact(): string;

    abstract protected function long(): string;

    protected static function e(string|int $valeur): string
    {
        return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public static function formatDuree(int $secondes): string
    {
        if ($secondes >= 3600) {
            return sprintf('%d:%02d:%02d', intdiv($secondes, 3600), intdiv($secondes % 3600, 60), $secondes % 60);
        }
        return sprintf('%d:%02d', intdiv($secondes, 60), $secondes % 60);
    }

    protected function audio(): string
    {
        if ($this->track->nomFichier === '') {
            return '<p class="no-audio">Aucun fichier audio</p>';
        }
        $src = 'audio/' . rawurlencode($this->track->nomFichier);
        return '<audio controls preload="none" src="' . self::e($src) . '"></audio>';
    }
}
