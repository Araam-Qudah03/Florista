<?php

/*
| Orders: statuses, channels, success page, "my orders" and tracking (English).
*/

return [
    'status' => [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Preparing',
        'ready' => 'Ready',
        'on_the_way' => 'On the way',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],
    'channel' => [
        'delivery' => 'Delivery',
        'pickup' => 'Pickup from the shop',
        'table' => 'Table order',
        'street' => 'Order to your car',
    ],
    'payment_status' => [
        'unpaid' => 'Pay on delivery or pickup',
        'awaiting_review' => 'CliQ receipt under review',
        'paid' => 'Paid',
        'rejected' => 'Payment rejected',
    ],

    // after the order is completed
    'rate_h' => 'Rate your order',
    'rate_l' => 'Got your order? How many stars do we get?',
    'rate_pick' => 'Choose the stars first.',
    'rate_text' => 'Your opinion in words (optional)',
    'rate_send' => 'Send rating',
    'rate_thanks' => 'Thank you! The shop has your rating.',

    'closed' => 'The shop is not taking orders right now. Please try again shortly or call us.',
    'closed_bar' => 'The shop is not taking orders right now',
    'busy_bar' => 'The shop is busy right now — preparation takes :m extra minutes',

    'placed_title' => 'We got your order!',
    'placed_l' => 'Your order reached the shop. We start on it as soon as it is confirmed.',
    'number' => 'Order number',
    'reference' => 'Order code',
    'prep' => 'Expected preparation time',
    'arrival' => 'Expected arrival',
    'arrival_shop' => 'The shop will set the arrival day, and you will see it here.',
    'arrival_today' => 'Today',
    'arrival_between' => 'between :from and :to',
    'arrival_day' => ':day, :time',
    'arrival_about' => 'about :time',
    'arrival_wait' => 'Counted from the moment the shop confirms your order.',
    'arrival_left' => 'About :m left',
    'arrival_late' => 'Your order is later than expected. Call the shop if you would like to ask about it.',
    'track_all' => 'Track orders',

    'mine' => 'My orders',
    'mine_l' => 'Follow your orders here.',
    'none' => 'You have no orders yet.',
    'signed_in_as' => 'Orders of :name',
    'sign_out' => 'Sign out',
    'sign_out_sure' => 'After signing out, your orders will not show on this device again. Continue?',
    'signin_first' => 'Sign in from the cart to see your orders.',
    'order' => 'Order',
    'placed_at' => 'Placed at',
    'where' => 'Receiving method',
    'payment' => 'Payment',
    'items' => 'Items',
    'notes' => 'Order notes',
    'subtotal' => 'Subtotal',
    'fee' => 'Delivery fee',
    'discount' => 'Discount',
    'total' => 'Total',
    'cancelled_l' => 'This order was cancelled.',
    'reason' => 'Reason',
    'auto' => 'This page updates by itself.',
];
