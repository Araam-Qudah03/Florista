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
        'whatsapp' => 'https://wa.me/962777388085',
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
    | What the terms page says about a wrong or damaged order. The admin writes it (docs/BRIEF.md 8.26).
    */
    'policies' => [
        'wrong_order' => [
            'ar' => 'إذا وصلك طلب خاطئ أو تالف، تواصل معنا فوراً مع صورة للطلب، وتقرر إدارة المتجر الحل المناسب.',
            'en' => 'If your order arrives wrong or damaged, contact us at once with a picture of it, and the shop decides how to put it right.',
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
        /*
        | Normal delivery goes from area to area, set by the owner in the web admin (docs/BRIEF.md 8.23, 8.50). An address
        | whose pin is within radius_km of the area's centre pays the area's fee; one in no area is not delivered to.
        | The places come from Google Places; Amman is the city itself, without the towns around it.
        | The day of delivery is not here: the shop sets it with each order (docs/BRIEF.md 8.53).
        */
        'zones' => [
            ['name' => 'إربد', 'lat' => 32.556810, 'lng' => 35.846887, 'radius_km' => 16.5, 'fee' => 3.00],
            ['name' => 'عمان', 'lat' => 31.954379, 'lng' => 35.910578, 'radius_km' => 18, 'fee' => 5.00],
            ['name' => 'المفرق', 'lat' => 32.341673, 'lng' => 36.202003, 'radius_km' => 9.5, 'fee' => 3.00],
        ],
        /*
        | Preparation of a product without minutes of its own. 0 until the owner writes it.
        */
        'prep_minutes' => 0,
        /*
        | Fast delivery, picked by the customer (App\Shop\DeliveryQuote): only inside the shop's own area and up to
        | max_km by road, with prices of its own from kilometre to kilometre (they start as what these distances paid
        | before) and one time the owner writes as it is told, plus preparation; it starts as the platform's own 30–45.
        | The area is Irbid as Google Places draws it.
        */
        'express' => [
            'enabled' => true,
            'max_km' => 20,
            'minutes_from' => 30,
            'minutes_to' => 45,
            'area' => ['name' => 'إربد', 'lat' => 32.556810, 'lng' => 35.846887, 'radius_km' => 16.5],
            'bands' => [
                ['from' => 0, 'to' => 10, 'fee' => 3.00],
                ['from' => 10, 'to' => 20, 'fee' => 5.00],
            ],
        ],
        // The drive of a fast delivery, once the driver has left (App\Shop\DeliveryEstimate)
        'minutes_per_km' => 1.5,
        // Until the Google keys are set (config/services.php), local builds show a demo distance slider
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

    /*
    | Loyalty points (App\Shop\Loyalty). Every number is the owner's, set in the web admin; the shop had no points on
    | the platform, so it is off and empty until then. rewards: the discounts a customer can pick, each
    | id · title (own words, may be empty) · points · type (amount in JOD, or percent) · value.
    | max_percent: 100 when empty · expiry_months: never when empty.
    */
    'loyalty' => [
        'enabled' => false,
        'points_per_jod' => null,
        // Paying with points: off until the owner turns it on, in one of two ways
        'redeem' => false,
        // "steps": the list in "rewards"; "value": every value_points points are worth value_jod
        'way' => 'steps',
        'value_points' => 1,
        'value_jod' => null,
        'min_points' => null,
        'rewards' => [],
        'max_percent' => null,
        // Gifts for points, with or without the discounts
        'gifts_on' => false,
        'gifts' => [],
        'expiry_months' => null,
    ],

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
    | Advance bookings (BRIEF 8.9): working hours per weekday (0 = Sunday), minutes per booking, bookings at the same
    | time, how many days ahead and how many hours before. The owner changes them in the web admin.
    */
    'booking' => [
        'days' => array_fill(0, 7, ['open' => true, 'from' => '10:00', 'to' => '22:00']),
        'slot_minutes' => 60,
        'capacity' => 1,
        'horizon_days' => 60,
        'notice_hours' => 3,
    ],

    /*
    | Orders. The shop never had an order on the platform (admin-audit.md), so
    | numbers start fresh at #1001. The live orders screen, the app (it takes its
    | pace from here) and the tracking page follow changes within these seconds
    | (no websocket server on the hosting).
    */
    'orders' => [
        'first_number' => 1001,
        'board_poll_seconds' => 2,
        'track_poll_seconds' => 3,
    ],

    // Ordering needs no code: limits on new profiles and on orders, as [most, minutes]. The address limits are wide
    // because every customer on the shop's own Wi-Fi shares one address.
    'limits' => [
        'profile' => ['device' => [10, 60], 'ip' => [120, 60], 'phone' => [10, 60]],
        'order' => ['device' => [6, 10], 'ip' => [120, 60], 'phone' => [12, 60]],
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
