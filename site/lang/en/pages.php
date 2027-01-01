<?php

/*
| Page text (English). About and contact are the shop's own texts from its current pages
| (source/platform-pages/*.en.txt). The about heading said "Learn more about Tarkhineh!", another shop's
| template text (BRIEF section 8); it now names this shop, as the Arabic page does.
*/

return [
    'about' => [
        'title' => 'About us',
        'kicker' => 'Learn more about our shop!',
        'intro' => 'Discover our story, values, and what makes us special.',
        'values' => [
            ['title' => 'Fresh Daily Flowers', 'text' => 'Handpicked fresh blooms every morning to keep your bouquets vibrant and lasting'],
            ['title' => 'Safe Delivery', 'text' => 'Careful handling and timely delivery so your flowers arrive fresh and on time'],
            ['title' => 'Custom Floral Design', 'text' => 'Tailored arrangements crafted with care for every occasion and personal touch'],
            ['title' => 'Easy Payment Options', 'text' => 'Simple and flexible payment methods for a smooth and convenient ordering experience'],
        ],
        'stat' => '50+',
        'stat_text' => 'We curate a wide range of designs for the most beautiful fresh flower bouquets.',
        'cta' => 'Browse categories',
    ],

    'contact' => [
        'title' => 'Contact Us',
        'headline' => 'Contact Us',
        'intro' => 'We are here to help. Reach out anytime.',
        'social' => 'Social Networks',
        'email' => 'Email',
        'phone' => 'Phone number',
        'location' => 'Shop location',
        'whatsapp' => 'WhatsApp',
        'form_title' => 'Contact Us',
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'form_phone' => 'Phone number (optional)',
        'form_email' => 'Email address',
        'message' => 'Message',
        'send' => 'Send',
        'sent' => 'Thank you, we received your message! We will reply soon.',
    ],

    // Written for the shop (docs/BRIEF.md 8.26). '@wrong' is the admin's own text, '@contact' the shop's contact details.
    'policy_contents' => 'On this page',
    'policy_updated' => 'Last updated: 28/12/2026',

    'terms' => [
        'title' => 'Terms & Conditions',
        'intro' => 'By using the Florista site or ordering from it, you agree to these terms. Please read them before you confirm your order.',
        'sections' => [
            ['title' => 'Orders and confirmation', 'text' => [
                'We receive your order as soon as you send it. It is confirmed once the shop accepts it, and you can follow it under "My orders".',
                'Enter your name, phone number and address correctly: we may call you about the order.',
            ]],
            ['title' => 'Products and availability', 'text' => [
                'We prepare every arrangement with care. Flowers are a natural product, so some may differ from the photo in kind, colour or placing, depending on what is available, while the quality of the design stays the same.',
                'If we cannot prepare your order, we contact you to agree on a substitute or to cancel it.',
            ]],
            ['title' => 'Prices and payment', 'text' => [
                'Prices are in Jordanian dinars. You see the total with the delivery fee before you confirm.',
                'The payment methods on offer are shown at checkout. A CliQ transfer counts as paid after the shop has checked the receipt.',
            ]],
            ['title' => 'Delivery and pickup', 'text' => [
                'The delivery fee depends on your location. The time you see is an estimate and can change with traffic or a busy day.',
                'You are responsible for a correct address and for someone being there to receive the order. The shop is not responsible for delays caused by incorrect details.',
            ]],
            ['title' => 'Cancelling or changing an order', 'text' => [
                'An order cannot be cancelled or changed once preparation has started, unless the shop agrees.',
            ]],
            ['title' => 'No returns', 'text' => [
                'We do not accept returns or give refunds once an order has been prepared: fresh flowers do not last, and every order is made for the person who placed it.',
                '@wrong',
            ]],
            ['title' => 'Advance bookings', 'text' => [
                'A booking request for car decoration or an opening stand is not a confirmed appointment. It is confirmed after the shop has contacted you.',
            ]],
            ['title' => 'Reviews', 'text' => [
                'We welcome your opinion. The shop checks reviews before publishing them and may hide those with insults or personal information.',
            ]],
            ['title' => 'Pictures and content', 'text' => [
                'The pictures, designs and texts belong to Florista and may not be used commercially without the shop\'s consent.',
            ]],
            ['title' => 'Changes to these terms', 'text' => [
                'We may change these terms, and the new version is published on this page. Each order follows the terms published when it was sent.',
            ]],
            ['title' => 'Law and language', 'text' => [
                'These terms are governed by the laws of the Hashemite Kingdom of Jordan. If the Arabic and English texts differ, the Arabic one applies.',
            ]],
            ['title' => 'Contact us', 'text' => [
                '@contact',
            ]],
        ],
    ],

    'privacy' => [
        'title' => 'Privacy Policy',
        'intro' => 'This page explains what data we collect when you use the Florista site, why we need it and who sees it.',
        'sections' => [
            ['title' => 'What we collect', 'text' => [
                'Your name and phone number when you order or book.',
                'Your delivery address and its place on the map, if you choose delivery.',
                'Your orders and notes, and the picture of the transfer receipt if you pay by CliQ.',
                'Your email address and message, if you write to us from the contact page.',
            ]],
            ['title' => 'How we use it', 'text' => [
                'To prepare and deliver your order, contact you about it and answer your questions.',
                'To show you your earlier orders.',
            ]],
            ['title' => 'Who sees it', 'text' => [
                'The shop\'s team and the person delivering your order, only as far as the order needs it.',
                'We do not sell or rent your data. We pass it on only to complete your order or when the law requires it.',
                'Each customer sees only their own orders.',
            ]],
            ['title' => 'Map and location', 'text' => [
                'We use Google Maps to set your address and work out the delivery distance, so Google receives your search words and the position of the pin.',
                'We read your current location only if you press "Use current location" and your browser allows it.',
            ]],
            ['title' => 'Payment', 'text' => [
                'The site stores no bank card numbers. CliQ receipts are seen only by the shop\'s team, to check the payment.',
            ]],
            ['title' => 'Cookies', 'text' => [
                'We use only what the site needs to work: to remember your basket and language, and your device once you order (one year) so that only you see your orders. We use no advertising cookies.',
            ]],
            ['title' => 'Messages', 'text' => [
                'We contact you by phone or WhatsApp about your order or booking.',
            ]],
            ['title' => 'Protecting your data', 'text' => [
                'We limit who in the shop\'s team can see orders, and take suitable measures against unauthorised access.',
            ]],
            ['title' => 'Your rights', 'text' => [
                'You can ask to see, correct or delete your data by contacting us. We may keep what the law requires us to keep.',
                'On a shared device, press "Sign out" on the "My orders" page.',
            ]],
            ['title' => 'Changes to this policy', 'text' => [
                'We may change this policy, and the new version is published on this page.',
            ]],
            ['title' => 'Law and language', 'text' => [
                'This policy is governed by the laws of the Hashemite Kingdom of Jordan. If the Arabic and English texts differ, the Arabic one applies.',
            ]],
            ['title' => 'Contact us', 'text' => [
                '@contact',
            ]],
        ],
    ],
];
