<?php

// Seeds the public catalog with short demo clips. Copies sample MP4s into private storage and creates/updates the demo Movie rows (safe to re-run).

namespace App\Modules\MovieNight\Database\Seeders;

use App\Modules\MovieNight\Enums\MovieStatus;
use App\Modules\MovieNight\Enums\MovieVisibility;
use App\Modules\MovieNight\Models\Movie;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Seeds the public MovieNight catalog with short (5–10 second) demo clips.
 *
 * The sample MP4s live in ./samples (Blender open movies + a public sample
 * clip) and are copied to the private "local" disk, just like an admin upload.
 */
class MovieNightSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            [
                'title' => 'Big Buck Bunny',
                'slug' => 'big-buck-bunny',
                'synopsis' => 'A gentle giant rabbit takes on three woodland bullies. A 10-second clip from the Blender open movie.',
                'duration_seconds' => 10,
                'year' => 2008,
                'genre' => 'Animation',
                'file' => 'big-buck-bunny.mp4',
            ],
            [
                'title' => 'Sintel',
                'slug' => 'sintel',
                'synopsis' => 'A lone warrior searches for the dragon she once raised. A 10-second clip from the Blender open movie.',
                'duration_seconds' => 10,
                'year' => 2010,
                'genre' => 'Fantasy',
                'file' => 'sintel.mp4',
            ],
            [
                'title' => 'Jellyfish Drift',
                'slug' => 'jellyfish-drift',
                'synopsis' => 'Mesmerising jellyfish drifting through deep blue water. A 10-second nature clip.',
                'duration_seconds' => 10,
                'year' => 2024,
                'genre' => 'Documentary',
                'file' => 'jellyfish.mp4',
            ],
            [
                'title' => 'Opening Whistle',
                'slug' => 'opening-whistle',
                'synopsis' => 'A quick five-second demo clip to test the MovieNight catalog.',
                'duration_seconds' => 5,
                'year' => 2026,
                'genre' => 'Sports',
                'file' => 'warm-up-reel.mp4',
            ],
        ];

        foreach ($samples as $sample) {
            $videoPath = 'movies/official/'.$sample['file'];
            $source = __DIR__.'/samples/'.$sample['file'];

            if (! Storage::disk('local')->exists($videoPath) && is_file($source)) {
                $contents = file_get_contents($source);

                if ($contents !== false) {
                    Storage::disk('local')->put($videoPath, $contents);
                }
            }

            Movie::query()->updateOrCreate(
                ['slug' => $sample['slug']],
                [
                    'title' => $sample['title'],
                    'synopsis' => $sample['synopsis'],
                    'poster_path' => null,
                    'duration_seconds' => $sample['duration_seconds'],
                    'year' => $sample['year'],
                    'genre' => $sample['genre'],
                    'video_path' => $videoPath,
                    'status' => MovieStatus::Ready,
                    'visibility' => MovieVisibility::Public,
                    'owner_id' => null,
                    'uploaded_by' => null,
                ],
            );
        }
    }
}
