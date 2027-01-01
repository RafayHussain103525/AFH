<?php

return [
    // site-wide editable text blocks (admin -> Content). Keys are seeded into
    // the `contents` table; the value shown here is the fallback default.
    'content' => [
        'home.hero.eyebrow' => ['Home hero — eyebrow', 'Madinah Foundation · Teaching hospital of AUMDC'],
        'home.hero.title' => ['Home hero — headline (HTML allowed: <span class="accent">…</span>)', 'World-class care, <span class="accent">without the bill.</span>'],
        'home.hero.lede' => ['Home hero — paragraph', 'A 650-bed tertiary-care hospital on Raiwind Road, Lahore — 13 modular theatres, a 1.5T MRI, 128-slice CT and a promise that no patient is turned away for what they can afford.'],
        'home.emergency.note' => ['Home — emergency card note', 'Neonatal, surgical & medical intensive care on site'],
        'about.intro' => ['About page — intro (shown in the admin editor only)', 'Ali Fatima Hospital is a 650-bed tertiary-care teaching hospital on Raiwind Road, Lahore, run by the Madinah Foundation.'],
        'contact.note' => ['Contact page — note (admin reference)', 'Reception answers 24 hours a day: 042-35459806.'],
        'site.footer.blurb' => ['Footer — about text (admin reference)', 'A 650-bed tertiary-care teaching hospital serving the underprivileged cross-section of Lahore and beyond, under the auspices of the Madinah Foundation.'],
    ],

    // Image slots used by the media library. `ratio` is width/height; `tol` is
    // the relative tolerance the aspect-ratio checker allows before it refuses
    // an upload for that slot.
    'slots' => [
        'wide' => ['label' => 'Hero / full-width banner', 'ratio' => 2.4, 'tol' => 0.45, 'min_w' => 1200],
        'landscape' => ['label' => 'Landscape photo (cards, features)', 'ratio' => 1.5, 'tol' => 0.35, 'min_w' => 800],
        'square' => ['label' => 'Square photo', 'ratio' => 1.0, 'tol' => 0.25, 'min_w' => 600],
        'portrait' => ['label' => 'Portrait photo (galleries, marks)', 'ratio' => 0.8, 'tol' => 0.3, 'min_w' => 600],
        'mark' => ['label' => 'Certificate / logo mark', 'ratio' => 2.25, 'tol' => 0.9, 'min_w' => 100],
    ],

    'media' => [
        'max_kb' => 8192,
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'exts' => ['jpg', 'jpeg', 'png', 'webp'],
        'widths' => [480, 768, 1152, 1600],
        'storage' => env('AFH_MEDIA_DIR', '/data/media'),
    ],

    'pdf' => [
        'max_kb' => 20480,
        'storage' => env('AFH_UPLOAD_DIR', '/data/uploads'),
    ],

    // Admin account seeded on deploy. Read through config() so the seeder
    // keeps working when `php artisan config:cache` has been run.
    'admin' => [
        'username' => env('ADMIN_USERNAME', 'admin'),
        'password' => env('ADMIN_PASSWORD'),
        'email' => env('ADMIN_EMAIL', 'admin@afh.org.pk'),
    ],

    'chat' => [
        'url' => env('AFH_AI_URL', 'http://ai:8001'),
        'token' => env('AFH_INTERNAL_TOKEN', ''),
    ],
];
