<?php

declare(strict_types=1);

namespace iutnc\deefy\audio\lists;

use iutnc\deefy\audio\tracks\AudioTrack;
use iutnc\deefy\exception\InvalidPropertyNameException;

/**
 * Liste de pistes audio (album, playlist...).
 */
class AudioList
{
    protected ?int $id = null;
    protected string $nom;
    protected int $nbPistes = 0;
    protected int $duree = 0;
    /** @var AudioTrack[] */
    protected array $pistes = [];

    /**
     * @param AudioTrack[] $pistes
     */
    public function __construct(string $nom, array $pistes = [])
    {
        $this->nom = $nom;
        $this->pistes = array_values($pistes);
        $this->recalculer();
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

    protected function recalculer(): void
    {
        $this->nbPistes = count($this->pistes);
        $this->duree = 0;
        foreach ($this->pistes as $piste) {
            $this->duree += $piste->duree;
        }
    }
}
