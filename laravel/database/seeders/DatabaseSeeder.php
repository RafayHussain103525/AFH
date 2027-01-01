<?php

namespace Database\Seeders;

use App\Features\Content\Models\Content;
use App\Features\Media\Models\Media;
use App\Features\News\Models\NewsItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- admin account (from env, never a hardcoded weak default) ----
        $username = (string) config('afh.admin.username', 'admin');
        $password = config('afh.admin.password');
        if (! $password) {
            $password = \Illuminate\Support\Str::password(20);
            $this->command?->warn("ADMIN_PASSWORD is not set — generated: {$password}");
        }
        $user = User::firstOrNew(['username' => $username]);
        $user->username = $username; // explicit: never rely on mass assignment for the login key
        $user->name = 'Hospital Administrator';
        $user->email = (string) config('afh.admin.email', 'admin@afh.org.pk');
        if (! $user->exists || ! Hash::check($password, $user->password)) {
            $user->password = Hash::make($password);
        }
        $user->save();

        // ---- media library (seed rows + files already in storage/app/media) ----
        $seedFile = database_path('seeders/media-seed.json');
        if (is_file($seedFile)) {
            $rows = json_decode(file_get_contents($seedFile), true)['rows'] ?? [];
            foreach ($rows as $row) {
                Media::updateOrCreate(['slug' => $row['slug']], [
                    'title' => $row['title'],
                    'alt' => $row['alt'],
                    'caption' => $row['caption'] ?? '',
                    'slot' => $row['slot'],
                    'width' => $row['width'],
                    'height' => $row['height'],
                    'lqip' => $row['lqip'] ?? null,
                    'variants' => $row['variants'],
                    'source' => 'seed',
                    'bytes' => array_sum(array_column($row['variants'], 'bytes')),
                ]);
            }
        }

        // ---- editable content blocks ----
        foreach (config('afh.content') as $key => [$label, $default]) {
            Content::firstOrCreate(['key' => $key], ['label' => $label, 'value' => $default]);
        }

        // ---- news cards (the three dossier stories shown on the site) ----
        if (NewsItem::count() === 0) {
            $stories = [
                ['Community', 'World Dialysis Day at AFH', 'The dialysis unit and its team were featured in a 92HD News package on kidney care access.', 'lab-tech'],
                ['Awareness', 'Breast cancer awareness seminar', 'A hospital-wide seminar on early detection, covered by regional news media.', 'cpr'],
                ['Clinical', 'Neurosurgery: year one', 'The department marked its first year of outpatient and surgical service in Lahore.', 'ct'],
                ['Media', 'World AIDS Day seminar', 'A 92HD News media package recorded the hospital\'s awareness session on HIV testing and stigma.', 'cpr'],
                ['Public health', 'Dengue awareness drive', 'Seasonal campaign on vector control and warning signs, produced by the hospital\'s own team.', 'er'],
                ['Academics', 'Nursing competencies workshop', 'Green International University\'s School of Nursing held its research workshop with AFH\'s nursing leadership.', 'peds'],
            ];
            foreach ($stories as $i => [$tag, $title, $body, $slug]) {
                $media = Media::where('slug', $slug)->first();
                NewsItem::create([
                    'tag' => $tag, 'title' => $title, 'body' => $body,
                    'slug' => \Illuminate\Support\Str::slug($title),
                    'media_id' => $media?->id,
                    'published' => true,
                    'published_on' => now()->subDays($i),
                ]);
            }
        }
    }
}
