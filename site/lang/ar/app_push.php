<?php

/*
| Push notifications to the team's dashboard app.
*/
return [
    'new_order' => [
        'title' => 'طلب جديد :n',
        'body' => ':place · :name · :total د.أ',
    ],
    'new_booking' => [
        'title' => 'حجز موعد جديد',
        'body' => ':product · :when · :name',
    ],
    'waiter_call' => [
        'title' => 'استدعاء الجرسون',
    ],
];
