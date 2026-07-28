<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::firstOrCreate(
            ['slug' => 'for-foretag'],
            [
                'title'        => 'För företag',
                'content'      => '<p>Vill du synas mer och få fler kunder? Med en Premium-profil på '
                    . 'Företagskatalogen får ditt företag prioriterad placering i sökresultat, en egen '
                    . 'sida med bilder, tjänster och recensioner, samt ett kontaktformulär direkt till dig.</p>'
                    . '<p>Kontakta oss för att komma igång.</p>',
                'excerpt'      => 'Bli Premium-företag och få fler kunder via Företagskatalogen.',
                'location'     => 'footer',
                'sort_order'   => 0,
                'is_published' => true,
                'published_at' => now(),
            ]
        );

        Page::firstOrCreate(
            ['slug' => 'om-oss'],
            [
                'title'        => 'Om oss',
                'content'      => '<p>Företagskatalogen.se är Sveriges smartaste företagskatalog – vi samlar '
                    . 'information om över en miljon svenska företag på ett ställe.</p>',
                'excerpt'      => 'Om Företagskatalogen.se.',
                'location'     => 'footer',
                'sort_order'   => 1,
                'is_published' => true,
                'published_at' => now(),
            ]
        );
    }
}
