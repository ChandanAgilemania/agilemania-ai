<?php

return [
    'key_id' => env('RAZORPAY_KEY_ID'),
    'key_secret' => env('RAZORPAY_KEY_SECRET'),
    'pro_plan_amount' => (int) env('RAZORPAY_PRO_PLAN_AMOUNT', 99000),
    'pro_plan_credits' => (int) env('RAZORPAY_PRO_PLAN_CREDITS', 20),
];
