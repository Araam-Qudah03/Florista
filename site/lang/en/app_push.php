<?php

/*
| Push notifications to the team's dashboard app.
*/
return [
    'new_order' => [
        'title' => 'New order :n',
        'body' => ':place · :name · :total JOD',
    ],
    'new_booking' => [
        'title' => 'New booking',
        'body' => ':product · :when · :name',
    ],
    'new_review' => [
        'title' => 'New review :stars',
    ],
    'new_message' => [
        'title' => 'New customer message',
    ],
    'no_delivery_price' => [
        'title' => 'A customer from a place without a delivery price',
        'body' => ':place · :name. Add its price in the delivery settings.',
        'body_km' => ':km km away · :name. Add its price in the delivery settings.',
    ],
    'waiter_call' => [
        'title' => 'Waiter call',
    ],
];
