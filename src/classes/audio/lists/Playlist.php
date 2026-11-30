<?php

declare(strict_types=1);

namespace iutnc\deefy\audio\lists;

use iutnc\deefy\audio\tracks\AudioTrack;

/**
 * Playlist : liste de pistes modifiable.
 */
class Playlist extends AudioList
{
    public function ajouterPiste(AudioTrack $piste): void
    {
        $this->pistes[] = $piste;
        $this->recalculer();
    }

    public function supprimerPiste(int $indice): void
    {
        if (isset($this->pistes[$indice])) {
            array_splice($this->pistes, $indice, 1);
            $this->recalculer();
        }
    }

    /**
     * Ajoute une liste de pistes en évitant les doublons.
     *
     * @param AudioTrack[] $pistes
     */
    public function ajouterListe(array $pistes): void
    {
        foreach ($pistes as $piste) {
            if (!in_array($piste, $this->pistes, true)) {
                $this->pistes[] = $piste;
            }
        }
        $this->recalculer();
    }
}
