<?php
declare(strict_types=1);

use FlipPlay\Anime;
use FlipPlay\Drama;
use FlipPlay\Library;
use FlipPlay\Manga;
use FlipPlay\Novel;
use FlipPlay\User;

require_once __DIR__ . '/src/Media.php';
require_once __DIR__ . '/src/Anime.php';
require_once __DIR__ . '/src/Drama.php';
require_once __DIR__ . '/src/Manga.php';
require_once __DIR__ . '/src/Novel.php';
require_once __DIR__ . '/src/Library.php';
require_once __DIR__ . '/src/User.php';

function ask(string $prompt): string
{
    echo $prompt;
    $input = fgets(STDIN);

    if ($input === false) {
        echo "\nInput dihentikan.\n";
        exit(0);
    }

    return trim($input);
}

function askForPositiveInteger(string $prompt): int
{
    while (true) {
        $input = ask($prompt);
        $number = filter_var($input, FILTER_VALIDATE_INT);

        if ($number !== false && $number > 0) {
            return $number;
        }

        echo "Masukkan angka bulat lebih dari 0.\n";
    }
}

$library = new Library();
$anime = new Anime('Frieren: Beyond Journey\'s End', 2023, 28);
$drama = new Drama('Crash Landing on You', 2019, 16);
$manga = new Manga('One Piece', 1997, 'Eiichiro Oda');
$novel = new Novel('Re:Zero - Starting Life in Another World', 2014, 'Tappei Nagatsuki');
$library->addMedia($anime);
$library->addMedia($drama);
$library->addMedia($manga);
$library->addMedia($novel);

$user = new User('Dina');
$user->addToCollection($anime);

do {
    echo "\n=== FlipPlay ===\n";
    echo "1. Tambah media\n";
    echo "2. Lihat semua media\n";
    echo "3. Cari media\n";
    echo "4. Lihat koleksi pengguna\n";
    echo "0. Keluar\n";
    $choice = ask("Pilih menu: ");

    switch ($choice) {
        case '1':
            echo "\nJenis media:\n";
            echo "1. Anime\n";
            echo "2. Drama\n";
            echo "3. Manga\n";
            echo "4. Novel\n";
            $mediaType = ask("Pilih jenis: ");

            if (!in_array($mediaType, ['1', '2', '3', '4'], true)) {
                echo "Pilihan jenis media tidak tersedia.\n";
                break;
            }

            $title = ask("Judul: ");
            while ($title === '') {
                echo "Judul tidak boleh kosong.\n";
                $title = ask("Judul: ");
            }

            $year = askForPositiveInteger("Tahun terbit: ");

            if ($mediaType === '1') {
                $episodes = askForPositiveInteger("Jumlah episode: ");
                $media = new Anime($title, $year, $episodes);
            } elseif ($mediaType === '2') {
                $episodes = askForPositiveInteger("Jumlah episode: ");
                $media = new Drama($title, $year, $episodes);
            } elseif ($mediaType === '3') {
                $author = ask("Nama mangaka: ");
                while ($author === '') {
                    echo "Nama mangaka tidak boleh kosong.\n";
                    $author = ask("Nama mangaka: ");
                }

                $media = new Manga($title, $year, $author);
            } else {
                $author = ask("Nama penulis: ");
                while ($author === '') {
                    echo "Nama penulis tidak boleh kosong.\n";
                    $author = ask("Nama penulis: ");
                }

                $media = new Novel($title, $year, $author);
            }

            $library->addMedia($media);
            echo "Media berhasil ditambahkan: " . $media->getDetails() . "\n";
            break;

        case '2':
            echo "\n=== Media yang tersedia ===\n";
            if ($library->getAllMedia() === []) {
                echo "Belum ada media di library.\n";
                break;
            }

            foreach ($library->getAllMedia() as $media) {
                echo '- ' . $media->getDetails() . "\n";
            }
            break;

        case '3':
            $searchTitle = ask("Masukkan judul yang dicari: ");
            $foundMedia = $library->findByTitle($searchTitle);

            if ($foundMedia !== null) {
                echo "Ditemukan: " . $foundMedia->getDetails() . "\n";
            } else {
                echo "Media dengan judul \"{$searchTitle}\" tidak ditemukan.\n";
            }
            break;

        case '4':
            echo "\n=== Koleksi {$user->getName()} ===\n";
            if ($user->getCollection() === []) {
                echo "Koleksi pengguna masih kosong.\n";
                break;
            }

            foreach ($user->getCollection() as $media) {
                echo '- ' . $media->getDetails() . "\n";
            }
            break;

        case '0':
            echo "Program selesai.\n";
            break;

        default:
            echo "Pilihan menu tidak tersedia.\n";
    }
} while ($choice !== '0');