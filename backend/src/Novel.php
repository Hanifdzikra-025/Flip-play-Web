<?php
declare(strict_types=1);

namespace FlipPlay;

class Novel extends Media
{
    public function __construct(string $title, int $year, private string $author)
    {
        parent::__construct($title, $year);
    }

    public function getDetails(): string
    {
        return sprintf(
            'Novel: %s (%d) - penulis %s',
            $this->getTitle(),
            $this->getYear(),
            $this->author
        );
    }
}
