<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('FLIPPLAY_CREATOR_EMAIL');
        $password = env('FLIPPLAY_CREATOR_PASSWORD');

        if (! is_string($email) || $email === '' ||
            ! is_string($password) || strlen($password) < 8) {
            throw new RuntimeException(
                'Set FLIPPLAY_CREATOR_EMAIL and an 8-character FLIPPLAY_CREATOR_PASSWORD in your local .env.'
            );
        }

        $creator = User::firstOrNew(['email' => $email]);
        $creator->name = 'FlipPlay Creator';
        $creator->password = $password;
        $creator->role = 'creator';
        $creator->save();
    }
}
