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
    'new_review' => [
        'title' => 'تقييم جديد :stars',
    ],
    'new_message' => [
        'title' => 'رسالة جديدة من زبون',
    ],
    'no_delivery_price' => [
        'title' => 'زبون من مكان بلا سعر توصيل',
        'body' => ':place · :name. أضف سعره من إعدادات التوصيل.',
        'body_km' => 'على بعد :km كم · :name. أضف سعره من إعدادات التوصيل.',
    ],
    'waiter_call' => [
        'title' => 'استدعاء الجرسون',
    ],
];
