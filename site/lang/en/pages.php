<?php

/*
| Page text (English). About, contact, terms and privacy are the shop's own texts from its current pages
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
            ['title' => 'Fast & Safe Delivery', 'text' => 'Careful handling and timely delivery so your flowers arrive fresh and on time'],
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

    'terms' => [
        'title' => 'Terms & Conditions',
        'intro' => 'Welcome to Florista. By using our store, you agree to the following Terms & Conditions:',
        'items' => [
            'All floral arrangements are carefully prepared. Some flowers or arrangements may vary depending on availability while maintaining the overall quality and design.',
            'Orders are confirmed only after successful payment.',
            'Customers are responsible for providing accurate delivery information. The store is not responsible for delays caused by incorrect details.',
            'Orders cannot be canceled or modified once preparation has started unless approved by the store.',
            'All prices displayed are valid at the time of purchase.',
            'Florista reserves the right to update these Terms & Conditions at any time without prior notice.',
        ],
        'outro' => 'If you have any questions, please contact our customer support team.',
    ],

    'privacy' => [
        'title' => 'Privacy Policy',
        'intro' => 'At Florista, we are committed to protecting your privacy and keeping your personal information secure.',
        'collect' => 'When using our store, we may collect information such as your name, phone number, email address, and delivery address for the following purposes:',
        'items' => [
            'Processing and fulfilling your orders.',
            'Preparing and delivering floral arrangements.',
            'Communicating with you regarding your orders or inquiries.',
            'Improving our services and your shopping experience.',
        ],
        'paras' => [
            'We do not sell, rent, or share your personal information with third parties except when necessary to complete the delivery process or when required by law.',
            'We implement appropriate security measures to protect your personal information from unauthorized access, alteration, or disclosure.',
            'By using the Florista store, you agree to this Privacy Policy. We reserve the right to update this policy at any time when necessary.',
        ],
    ],
];
