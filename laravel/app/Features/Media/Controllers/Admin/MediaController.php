<?php

namespace App\Features\Media\Controllers\Admin;

use App\Features\Media\Models\Media;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(): View
    {
        return view('admin.media', [
            'media' => Media::orderByDesc('updated_at')->get(),
            'slots' => config('afh.slots'),
        ]);
    }

    /** Upload or replace a picture. Checks slot aspect ratio, re-encodes to WebP variants. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'alt' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
            'slot' => ['required', 'string', 'in:'.implode(',', array_keys(config('afh.slots')))],
            'slug' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9-]+$/'],
            'image' => ['required', 'file', 'max:'.config('afh.media.max_kb')],
        ], [
            'image.max' => 'Image is too large (max '.round(config('afh.media.max_kb') / 1024).' MB).',
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, config('afh.media.exts'), true)) {
            return back()->withInput()->withErrors(['image' => 'Only JPG, PNG or WebP images are accepted.']);
        }
        $info = @getimagesize($file->getRealPath());
        $mime = $info['mime'] ?? '';
        if (! $info || ! in_array($mime, config('afh.media.mimes'), true)) {
            return back()->withInput()->withErrors(['image' => 'The file is not a valid JPG, PNG or WebP image.']);
        }
        [$w, $h] = $info;

        // Decompression-bomb guard: refuse absurd pixel counts before GD allocates.
        if ($w > 12000 || $h > 12000 || $w * $h > 40000000) {
            return back()->withInput()->withErrors(['image' => 'Image dimensions are too large (max 12000x12000 px / 40 MP).']);
        }

        // ---- aspect-ratio checker ----
        $slot = config("afh.slots.{$data['slot']}");
        if ($w < $slot['min_w']) {
            return back()->withInput()->withErrors(['image' => "This image is {$w}px wide. The “{$slot['label']}” slot needs at least {$slot['min_w']}px wide, or it will look soft."]);
        }
        $ar = $w / max(1, $h);
        $dev = abs($ar - $slot['ratio']) / $slot['ratio'];
        if ($dev > $slot['tol']) {
            return back()->withInput()->withErrors([
                'image' => sprintf(
                    'Aspect ratio %.2f:1 does not fit the “%s” slot (target %.2f:1, accepted range ±%d%%). Use “Free” cropping in another slot, or crop the picture first.',
                    $ar, $slot['label'], $slot['ratio'], (int) round($slot['tol'] * 100)
                ),
            ]);
        }

        $slugInput = $data['slug'] ?? null;
        $slug = $slugInput ?: Str::slug($data['title']);
        if ($slug === '') {
            $slug = 'photo-'.Str::lower(Str::random(6));
        }
        $existing = Media::where('slug', $slug)->first();
        if ($existing && $slug !== $slugInput) {
            return back()->withInput()->withErrors(['title' => "A picture with the slug “{$slug}” already exists. Choose a different title."]);
        }

        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src) {
            return back()->withInput()->withErrors(['image' => 'Could not decode the image.']);
        }

        $dir = rtrim((string) config('afh.media.storage'), '/').'/'.$slug;
        File::ensureDirectoryExists($dir);
        foreach (glob($dir.'/*.webp') ?: [] as $old) {
            @unlink($old);
        }

        $variants = [];
        $targets = array_values(array_filter(config('afh.media.widths'), fn ($tw) => $tw <= $w));
        if (! $targets) {
            $targets = [$w];
        }
        if (end($targets) < min($w, 2000)) {
            $targets[] = min($w, 2000);
        }
        foreach (array_unique($targets) as $tw) {
            $tw = (int) $tw;
            $th = max(1, (int) round($h * $tw / $w));
            $dst = imagecreatetruecolor($tw, $th);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
            $path = "{$dir}/{$tw}.webp";
            imagewebp($dst, $path, 82);
            imagedestroy($dst);
            $variants[] = ['w' => $tw, 'file' => "{$tw}.webp", 'bytes' => (int) @filesize($path)];
        }

        // Low-quality image placeholder (24px wide, inlined as a data URI)
        $lw = 24;
        $lh = max(1, (int) round($h * $lw / $w));
        $small = imagecreatetruecolor($lw, $lh);
        imagecopyresampled($small, $src, 0, 0, 0, 0, $lw, $lh, $w, $h);
        ob_start();
        imagewebp($small, null, 50);
        $lqip = 'data:image/webp;base64,'.base64_encode((string) ob_get_clean());
        imagedestroy($small);
        imagedestroy($src);

        $largest = collect($variants)->sortByDesc('w')->first();
        $row = [
            'title' => $data['title'],
            'alt' => $data['alt'],
            'caption' => $data['caption'] ?? '',
            'slot' => $data['slot'],
            'width' => $largest['w'],
            'height' => (int) round($h * $largest['w'] / $w),
            'lqip' => $lqip,
            'variants' => $variants,
            'source' => 'upload',
            'bytes' => array_sum(array_column($variants, 'bytes')),
        ];

        if ($existing) {
            $existing->update($row);
        } else {
            Media::create($row + ['slug' => $slug]);
        }
        Media::flushSlug($slug);

        return redirect('/admin/media')->with('ok', "“{$data['title']}” saved as /media/{$slug}/ with ".count($variants).' WebP sizes.');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'alt' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);
        $media->update($data);
        Media::flushSlug($media->slug);

        return back()->with('ok', 'Details updated.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        if ($media->source !== 'upload') {
            return back()->withErrors(['media' => 'This is a built-in picture. Upload a new file with the same slug to replace it, or delete pictures you added.']);
        }
        $dir = rtrim((string) config('afh.media.storage'), '/').'/'.$media->slug;
        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }
        Media::flushSlug($media->slug);
        $media->delete();

        return redirect('/admin/media')->with('ok', 'Picture deleted.');
    }
}
