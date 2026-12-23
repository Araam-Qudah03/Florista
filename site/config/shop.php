<?php

/*
|--------------------------------------------------------------------------
| أزهار فلوريستا shop settings (Baianati)
|--------------------------------------------------------------------------
| Values from source/admin-audit.md (how the shop is set up today on Baianati
| Platform) and the decisions in docs/BRIEF.md section 8. The web
| admin (Step 7) lays the owner's saved values over these (App\Shop\ShopSettings).
*/

return [

    'name' => ['ar' => 'أزهار فلوريستا', 'en' => 'Florista Flowers'],
    'short_name' => 'florista',
    'tagline' => ['ar' => 'للمناسبات والزهور', 'en' => 'Events & Flowers'],
    'currency' => 'JOD',

    'contact' => [
        // Two numbers: the call button offers both («اختر رقماً للاتصال»); WhatsApp uses the first.
        // The platform navbar shows 0797356926, a typo of the first number (BRIEF 8.4), fixed here.
        'phones' => ['0797359626', '0777388085'],
        'whatsapp' => 'https://wa.me/9620797359626',
        'email' => 'florista@gmail.com',
        'instagram' => 'https://www.instagram.com/flo_rista1',
        'facebook' => 'https://www.facebook.com/share/1YTXqjhrxE/',
        // City for map links to customers' addresses (the address field holds only building and street)
        'city' => ['ar' => 'إربد', 'en' => 'Irbid, Jordan'],
        'address' => [
            'ar' => 'إربد، دوار اليوسفي، بجانب مسجد المختار',
            'en' => 'Irbid, Al-Yousefi roundabout, next to Al-Mukhtar Mosque',
        ],
    ],

    /*
    | Delivery: Google driving distance from the store pin; each band's price is
    | a flat fee for the whole band (admin-audit.md, Delivery management).
    | A distance on a boundary belongs to the lower band. Beyond the last band
    | checkout is blocked.
    */
    'delivery' => [
        'enabled' => true,
        'origin' => [
            'lat' => 32.529470,
            'lng' => 35.867269,
            'address' => 'GVH8+GV9, Irbid, Jordan',
        ],
        'bands' => [
            ['from' => 0, 'to' => 6, 'fee' => 2.00],
            ['from' => 6, 'to' => 10, 'fee' => 3.00],
            ['from' => 10, 'to' => 150, 'fee' => 5.00],
        ],
        // Shown on the delivery card at checkout (platform default label)
        'eta_minutes' => [30, 45],
        // Until the Google Distance Matrix key is set, local builds show a demo distance slider
        'demo_distance' => env('SHOP_DEMO_DISTANCE', env('APP_ENV') === 'local'),
    ],

    'pickup' => ['enabled' => true],

    /*
    | Table QR and street (car) sales units: links carry ?table=…&source=qr.
    | Supported as on the platform, but the shop has none today (admin-audit.md),
    | so the seeder creates none. A session lasts 30 minutes.
    */
    'sales_units' => [
        'session_minutes' => 30,
        'call_waiter' => true,
        // Switch ON with 0.00 per person, so nothing is added
        'per_person_fee' => 0.00,
        'welcome_popup' => false,
        // All QR pop-up texts are empty in the admin, so no pop-up shows
        'order_popup' => [
            'title' => ['ar' => '', 'en' => ''],
            'text' => ['ar' => '', 'en' => ''],
        ],
    ],

    'payments' => [
        // Card is ON in settings but no gateway is configured, so it shows as "not available"
        'card' => ['enabled' => true, 'gateway' => null],
        'cash' => ['enabled' => true],
        'visa_on_delivery' => ['enabled' => false],
        'cliq' => [
            'enabled' => true,
            'alias' => 'MZY87 / AHLI BANK',
            // The account holder's name is never written into project files (BRIEF 8.4 #3)
            'account_name' => env('SHOP_CLIQ_ACCOUNT_NAME'),
        ],
    ],

    // No coupons are set up (admin-audit.md): every code is refused
    'coupons' => false,

    'note_max_length' => 250,

    /*
    | Home page (approved prototype, BRIEF 8.13 / 8.14).
    | Occasions: each tied to one existing category. Booking: categories booked
    | in advance. Best sellers need real completed orders (none yet).
    */
    'home' => [
        'hero_image' => 'images/site/hero-23-photo-wide.webp',
        'occasions' => [
            ['key' => 'wedding', 'category' => 140],
            ['key' => 'graduation', 'category' => 138],
            ['key' => 'baby', 'category' => 145],
            ['key' => 'opening', 'category' => 146],
            ['key' => 'love', 'category' => 144],
        ],
        // Owner's picks («مختارات فلوريستا»); empty = the first available product of each category
        'featured' => [],
        'best_sellers_min_orders' => 3,
        'reviews_max' => 3,
    ],
    'booking_categories' => [142, 146],

    /*
    | Orders. The shop never had an order on the platform (admin-audit.md), so
    | numbers start fresh at #1001. The live orders screen and the tracking page
    | check for changes every few seconds (no websocket server on the hosting).
    */
    'orders' => [
        'first_number' => 1001,
        'board_poll_seconds' => 5,
        'track_poll_seconds' => 10,
    ],

    // Home-page story: synced from ../data/scenes.json by `php artisan shop:sync-data`
    'story' => [
        'path' => resource_path('data/scenes.json'),
        'media_url' => '/story/',
    ],

    // Catalogue source: synced from ../data/menu.json by `php artisan shop:sync-data`
    'menu_json' => database_path('data/menu.json'),

    // Project folders outside the app (the sources of truth while the site is built)
    'project_data_path' => base_path('../data'),
    'project_assets_path' => base_path('../assets'),
];
