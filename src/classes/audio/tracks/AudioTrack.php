<?php

declare(strict_types=1);

namespace iutnc\deefy\audio\tracks;

use iutnc\deefy\exception\InvalidPropertyNameException;
use iutnc\deefy\exception\InvalidPropertyValueException;

/**
 * Propriétés et comportements communs à toutes les pistes audio.
 */
abstract class AudioTrack
{
    protected ?int $id = null;
    protected string $titre;
    protected string $genre = '';
    protected int $duree = 0;
    protected string $nomFichier;

    public function __construct(string $titre, string $nomFichier)
    {
        $this->titre = $titre;
        $this->nomFichier = $nomFichier;
    }

    public function __get(string $name): mixed
    {
        if (!property_exists($this, $name)) {
            throw new InvalidPropertyNameException("Propriété inexistante : $name");
        }
        return $this->$name;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setGenre(string $genre): void
    {
        $this->genre = $genre;
    }

    public function setDuree(int $duree): void
    {
        if ($duree < 0) {
            throw new InvalidPropertyValueException('La durée ne peut pas être négative');
        }
        $this->duree = $duree;
    }

    public function __toString(): string
    {
        return json_encode(get_object_vars($this), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
