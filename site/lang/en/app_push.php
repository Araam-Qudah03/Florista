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
    'waiter_call' => [
        'title' => 'Waiter call',
    ],
];
