<?php
declare(strict_types=1);

namespace FlipPlay;

abstract class Media
{
    public function __construct(
        private string $title,
        private int $year
    ) {
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    abstract public function getDetails(): string;
}