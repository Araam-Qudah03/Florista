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
    'waiter_call' => [
        'title' => 'Waiter call',
    ],
];
