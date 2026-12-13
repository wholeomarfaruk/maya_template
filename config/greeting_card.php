<?php

return [
    // File name for every downloaded/shared card (".png" or ".jpg" is added automatically).
    'download_name' => 'muktahar-beel-half-marathon-2027',

    // Uploaded templates wider than this are scaled down on save. A huge canvas
    // (e.g. 3200×4000) is slow to drag/zoom on phones; 1600px is plenty for Facebook.
    'max_template_width' => 1600,

    // Organizer and event details (from the event poster). Used by the website
    // header/footer, page meta and the "your card" page.
    'organization' => [
        'name' => 'MAYA Foundation',
        'full_name' => 'Manobik Amra Foundation',
        'logo' => 'images/maya-logo.png',
        'phone' => '01711282701',
    ],
    'event' => [
        'name_bn' => 'মুক্তাহার বিল হাফ ম্যারাথন পাবনা ২০২৭',
        'name_en' => 'Muktahar Beel Half Marathon Pabna 2027',
        'tagline' => 'স্বপ্নের পথে দৌড়',
        'date' => '12 March 2027',
        'venue' => 'Khoyerbaria S A R High School',
        'address' => 'Nandanpur, Santhia, Pabna',
    ],

    // Fonts selectable for the name on the greeting card. They are self-hosted in
    // public/fonts/greeting-card/{slug}.css — after adding or changing a font here, run:
    //   php artisan greeting-card:fonts
    // key = CSS font-family name, value = Google Fonts "family=" query part (used only for downloading).
    'fonts' => [
        'Hind Siliguri' => 'Hind+Siliguri:wght@400;700',
        'Noto Serif Bengali' => 'Noto+Serif+Bengali:wght@400;700',
        'Noto Sans Bengali' => 'Noto+Sans+Bengali:wght@400;700',
        'Tiro Bangla' => 'Tiro+Bangla',
        'Baloo Da 2' => 'Baloo+Da+2:wght@400;700',
    ],

    // Defaults used until the admin saves the greeting card settings.
    'defaults' => [
        'enabled' => true,
        'template' => 'images/greeting-card/template.png', // front frame PNG (transparent where the photo shows)
        'background' => null,    // optional image drawn behind the user's photo
        'template_width' => 1600,
        'template_height' => 2000,
        'title' => 'মুক্তাহার বিল হাফ ম্যারাথন পাবনা ২০২৭',
        'description' => 'স্বপ্নের পথে দৌড়ে আমিও আছি — আপনার ছবি ও নাম দিয়ে কার্ড বানিয়ে ডাউনলোড করুন, তারপর ফেসবুকে শেয়ার করুন।',
        'name_x' => 50,          // % of template width (centre of the name) — the orange bar
        'name_y' => 74,          // % of template height (centre of the name)
        'name_max_width' => 52,  // % of template width; longer names shrink to fit
        'font_size' => 52,       // px in template pixels
        'font_family' => 'Hind Siliguri',
        'font_weight' => '700',
        'name_color' => '#ffffff',
    ],
];
