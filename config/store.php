<?php

return [
    'name' => env('APP_NAME', 'Divya Shree Enterprises'),
    'gstin' => env('STORE_GSTIN', '29AABCD1234E1Z5'),
    'state' => env('STORE_STATE', 'Karnataka'),
    'address' => env('STORE_ADDRESS', 'Bengaluru, Karnataka, India'),
    'phone' => env('STORE_PHONE', '+91 98765 43210'),
    'email' => env('STORE_EMAIL', 'support@divyashree.local'),
    'gst_inclusive' => (bool) env('STORE_GST_INCLUSIVE', true),
    'default_gst_rate' => (float) env('STORE_DEFAULT_GST_RATE', 18.00),
    'free_shipping_threshold' => (float) env('STORE_FREE_SHIPPING_THRESHOLD', 2000.00),
    'flat_shipping_fee' => (float) env('STORE_FLAT_SHIPPING_FEE', 99.00),
];
