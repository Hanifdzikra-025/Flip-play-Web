<?php
declare(strict_types=1);

namespace FlipPlay;

class Library
{
    /** @var Media[] */
    private array $mediaItems = [];

    public function addMedia(Media $media): void
    {
        $this->mediaItems[] = $media;
    }

    /** @return Media[] */
    public function getAllMedia(): array
    {
        return $this->mediaItems;
    }

    public function findByTitle(string $title): ?Media
    {
        foreach ($this->mediaItems as $media) {
            if (mb_strtolower($media->getTitle()) === mb_strtolower(trim($title))) {
                return $media;
            }
        }

        return null;
    }
}