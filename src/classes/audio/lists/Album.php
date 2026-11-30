<?php

declare(strict_types=1);

namespace iutnc\deefy\audio\lists;

/**
 * Un album : liste de pistes figée à la création.
 */
class Album extends AudioList
{
    protected string $artiste = '';
    protected string $dateSortie = '';

    public function __construct(string $nom, array $pistes)
    {
        parent::__construct($nom, $pistes);
    }

    public function setArtiste(string $artiste): void
    {
        $this->artiste = $artiste;
    }

    public function setDateSortie(string $dateSortie): void
    {
        $this->dateSortie = $dateSortie;
    }
}
