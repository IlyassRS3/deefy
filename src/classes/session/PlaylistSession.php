<?php

declare(strict_types=1);

namespace iutnc\deefy\session;

use iutnc\deefy\audio\lists\Playlist;
use iutnc\deefy\audio\tracks\AlbumTrack;
use iutnc\deefy\audio\tracks\PodcastTrack;

/**
 * Gestion de la playlist courante stockée en session.
 */
class PlaylistSession
{
    private const CLE = 'playlist';

    public static function set(Playlist $playlist): void
    {
        $_SESSION[self::CLE] = serialize($playlist);
    }

    public static function get(): ?Playlist
    {
        if (!isset($_SESSION[self::CLE])) {
            return null;
        }
        $playlist = unserialize($_SESSION[self::CLE], [
            'allowed_classes' => [Playlist::class, AlbumTrack::class, PodcastTrack::class],
        ]);
        return $playlist instanceof Playlist ? $playlist : null;
    }
}
