<?php
declare(strict_types=1);

namespace FlipPlay;

class Manga extends Media
{
    public function __construct(string $title, int $year, private string $mangaka)
    {
        parent::__construct($title, $year);
    }

    public function getDetails(): string
    {
        return sprintf(
            'Manga: %s (%d) - mangaka %s',
            $this->getTitle(),
            $this->getYear(),
            $this->mangaka
        );
    }
}
