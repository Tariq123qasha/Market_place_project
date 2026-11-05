<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MediaSeeder extends Seeder
{
    /**
     * مكتبة وسائط — صور placeholder
     */
    public function run(): void
    {
        $adminId = User::where('user_type', 'super_admin')->value('id');

        $folders = ['general', 'banners', 'products', 'blog', 'logos'];
        $colors = ['4f46e5', '10b981', 'f59e0b', 'ef4444', '8b5cf6', '06b6d4', 'ec4899'];
        $extensions = ['jpg', 'png', 'webp'];
        $mimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

        $created = 0;

        DB::transaction(function () use ($folders, $colors, $extensions, $mimeTypes, $adminId, &$created) {
            foreach ($folders as $folder) {
                // 4 files per folder = 20 total
                for ($i = 1; $i <= 4; $i++) {
                    $color = $colors[array_rand($colors)];
                    $ext = $extensions[array_rand($extensions)];
                    $mime = $mimeTypes[array_search($ext, $extensions, true)] ?? 'image/jpeg';
                    $filename = "{$folder}-" . Str::random(8) . ".{$ext}";
                    $text = urlencode("{$folder}-{$i}");

                    // Skip if exists
                    if (Media::where('name', $filename)->exists()) {
                        continue;
                    }

                    Media::create([
                        'name'          => $filename,
                        'original_name' => "{$folder}-image-{$i}.{$ext}",
                        'mime_type'     => $mime,
                        'extension'     => $ext,
                        'size'          => rand(50000, 500000),
                        'file_path'     => "media/{$folder}/{$filename}",
                        'thumbnail_path'=> "media/{$folder}/thumb-{$filename}",
                        'width'         => [800, 1200, 600][rand(0, 2)],
                        'height'        => [600, 800, 400][rand(0, 2)],
                        'folder'        => $folder,
                        'alt_text'      => "صورة {$folder} #{$i}",
                        'title'         => "{$folder} Image {$i}",
                        'caption'       => null,
                        'is_used'       => false,
                        'uploaded_by'   => $adminId,
                    ]);

                    $created++;
                }
            }
        });

        $this->command->info('');
        $this->command->info("✅ Media files: {$created} new, " . Media::count() . " total");
        $this->command->table(
            ['Folder', 'Count'],
            Media::selectRaw('folder, COUNT(*) as total')
                ->groupBy('folder')
                ->get()
                ->map(fn($r) => [$r->folder, $r->total])
                ->toArray()
        );
    }
}