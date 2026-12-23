<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $dina = User::updateOrCreate(
            ['email' => 'dina@flipplay.test'],
            ['name' => 'Dina', 'password' => Hash::make('password')]
        );
        User::updateOrCreate(
            ['email' => 'arga@flipplay.test'],
            ['name' => 'Arga', 'password' => Hash::make('password')]
        );

        $anime = Media::updateOrCreate(
            ['title' => 'Frieren: Beyond Journey\'s End'],
            [
                'type' => 'anime',
                'genre' => 'Adventure, Fantasy',
                'year' => 2023,
                'episodes' => 28,
                'description' => 'Perjalanan Frieren setelah petualangan bersama kelompok pahlawan.',
            ]
        );
        Media::updateOrCreate(
            ['title' => 'Crash Landing on You'],
            [
                'type' => 'drama',
                'genre' => 'Romance, Drama',
                'year' => 2019,
                'episodes' => 16,
            ]
        );
        Media::updateOrCreate(
            ['title' => 'One Piece'],
            [
                'type' => 'manga',
                'genre' => 'Adventure',
                'year' => 1997,
                'author' => 'Eiichiro Oda',
            ]
        );
        Media::updateOrCreate(
            ['title' => 'Re:Zero - Starting Life in Another World'],
            [
                'type' => 'novel',
                'genre' => 'Fantasy',
                'year' => 2014,
                'author' => 'Tappei Nagatsuki',
            ]
        );

        $dina->media()->syncWithoutDetaching([
            $anime->id => ['created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
