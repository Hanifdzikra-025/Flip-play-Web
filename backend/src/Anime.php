<?php
declare(strict_types=1);

namespace FlipPlay;

class Anime extends Media
{
    public function __construct(string $title, int $year, private int $episodeCount)
    {
        parent::__construct($title, $year);
    }

    public function getDetails(): string
    {
        return sprintf(
            'Anime: %s (%d) - %d episode',
            $this->getTitle(),
            $this->getYear(),
            $this->episodeCount
        );
    }
}
