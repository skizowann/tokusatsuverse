<?php

namespace Database\Seeders;

use App\Models\Franchise;
use App\Models\Genre;
use App\Models\Series;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed sample catalog data for the Tokusatsuverse live demo.
     *
     * These are illustrative demo records, not a recovery of the old database.
     */
    private function copyPosterToPublicStorage(string $filename): string
    {
        $source = public_path('images/posters/' . $filename);
        $destination = 'posters/' . $filename;

        if (! is_file($source)) {
            throw new \\RuntimeException("Poster source file not found: {$source}");
        }

        $contents = file_get_contents($source);
        if ($contents === false || ! Storage::disk('public')->put($destination, $contents)) {
            throw new \\RuntimeException("Unable to copy poster to public storage: {$destination}");
        }

        return $destination;
    }

    public function run(): void
    {
        $franchises = [
            'Kamen Rider' => 'A sample collection of Kamen Rider series.',
            'Ultraman' => 'A sample collection of Ultra series.',
            'Metal Hero' => 'A sample collection of Metal Hero series.',
        ];

        $franchiseModels = [];
        foreach ($franchises as $name => $description) {
            $franchiseModels[$name] = Franchise::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description]
            );
        }

        $genreNames = [
            'Action',
            'Adventure',
            'Science Fiction',
            'Drama',
            'Superhero',
            'Kaiju',
            'Fantasy',
        ];

        $genreModels = [];
        foreach ($genreNames as $name) {
            $genreModels[$name] = Genre::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        }

        $catalog = [
            [
                'title' => 'Kamen Rider Geats',
                'franchise' => 'Kamen Rider',
                'poster_file' => 'geats.jpg',
                'release_year' => 2022,
                'synopsis' => 'A masked-hero competition where Riders fight for the future they wish to create.',
                'genres' => ['Action', 'Adventure', 'Science Fiction', 'Superhero'],
            ],
            [
                'title' => 'Kamen Rider Revice',
                'franchise' => 'Kamen Rider',
                'poster_file' => 'revice.jpg',
                'release_year' => 2021,
                'synopsis' => 'A young man teams up with his inner demon to protect his family and the people around him.',
                'genres' => ['Action', 'Drama', 'Superhero'],
            ],
            [
                'title' => 'Kamen Rider Saber',
                'franchise' => 'Kamen Rider',
                'poster_file' => 'saber.png',
                'release_year' => 2020,
                'synopsis' => 'A swordsman becomes a Kamen Rider and fights to protect the world of stories.',
                'genres' => ['Action', 'Adventure', 'Fantasy', 'Superhero'],
            ],
            [
                'title' => 'Kamen Rider Zi-O',
                'franchise' => 'Kamen Rider',
                'poster_file' => 'zio.png',
                'release_year' => 2018,
                'synopsis' => 'A young man encounters the powers of past Riders while facing a future shaped by time.',
                'genres' => ['Action', 'Adventure', 'Science Fiction', 'Superhero'],
            ],
            [
                'title' => 'Ultraman Blazar',
                'franchise' => 'Ultraman',
                'poster_file' => 'blazar.png',
                'release_year' => 2023,
                'synopsis' => 'A new Ultra hero joins a defense team to confront giant creatures threatening Earth.',
                'genres' => ['Action', 'Science Fiction', 'Kaiju', 'Superhero'],
            ],
            [
                'title' => 'Ultraman Arc',
                'franchise' => 'Ultraman',
                'poster_file' => 'arc.jpg',
                'release_year' => 2024,
                'synopsis' => 'A young investigator gains the power to become Ultraman Arc and protect the planet.',
                'genres' => ['Action', 'Adventure', 'Science Fiction', 'Kaiju'],
            ],
            [
                'title' => 'Ultraman Omega',
                'franchise' => 'Ultraman',
                'poster_file' => 'omega.jpg',
                'release_year' => 2025,
                'synopsis' => 'A sample catalog entry for the Ultraman Omega series.',
                'genres' => ['Action', 'Science Fiction', 'Kaiju', 'Superhero'],
            ],
            [
                'title' => 'Space Sheriff Gavan',
                'franchise' => 'Metal Hero',
                'poster_file' => 'gavan.jpg',
                'release_year' => 1982,
                'synopsis' => 'A space sheriff protects Earth from threats emerging across the galaxy.',
                'genres' => ['Action', 'Adventure', 'Science Fiction', 'Superhero'],
            ],
        ];

        foreach ($catalog as $item) {
            $franchise = $franchiseModels[$item['franchise']];

            $series = Series::updateOrCreate(
                ['slug' => Str::slug($item['title'])],
                [
                    'title' => $item['title'],
                    'franchise_id' => $franchise->id,
                    'poster' => $this->copyPosterToPublicStorage($item['poster_file']),
                    'release_year' => $item['release_year'],
                    'synopsis' => $item['synopsis'],
                ]
            );

            $genreIds = collect($item['genres'])
                ->filter(fn ($name) => isset($genreModels[$name]))
                ->map(fn ($name) => $genreModels[$name]->id)
                ->all();

            $series->genres()->syncWithoutDetaching($genreIds);
        }
    }
}
