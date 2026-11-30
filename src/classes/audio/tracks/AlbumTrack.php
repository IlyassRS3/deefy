<?php

declare(strict_types=1);

namespace iutnc\deefy\audio\tracks;

use iutnc\deefy\exception\InvalidPropertyValueException;

class AlbumTrack extends AudioTrack
{
    protected string $artiste = '';
    protected string $album;
    protected int $annee = 0;
    protected int $numeroPiste;

    public function __construct(string $titre, string $nomFichier, string $album, int $numeroPiste)
    {
        parent::__construct($titre, $nomFichier);
        $this->album = $album;
        $this->numeroPiste = $numeroPiste;
    }

    public function setArtiste(string $artiste): void
    {
        $this->artiste = $artiste;
    }

    public function setAnnee(int $annee): void
    {
        if ($annee < 0) {
            throw new InvalidPropertyValueException('Année invalide');
        }
        $this->annee = $annee;
    }
}
