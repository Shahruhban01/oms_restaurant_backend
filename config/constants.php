<?php

define('ROLES', [
    'superadmin' => 'superadmin',
    'admin'      => 'admin',
    'waiter'     => 'waiter',
    'kitchen'    => 'kitchen',
    'cashier'    => 'cashier',
]);

define('ORDER_STATUS', [
    'pending'    => 'pending',
    'preparing'  => 'preparing',
    'ready'      => 'ready',
    'served'     => 'served',
    'cancelled'  => 'cancelled',
]);

define('PAYMENT_STATUS', [
    'unpaid' => 'unpaid',
    'paid'   => 'paid',
]);

define('PAYMENT_METHODS', [
    'cash'   => 'cash',
    'card'   => 'card',
    'upi'    => 'upi',
    'other'  => 'other',
]);

define('PLAN_TYPES', [
    'free'       => 'free',
    'pro_once'   => 'pro_once',
    'pro_monthly'=> 'pro_monthly',
    'enterprise' => 'enterprise',
]);

define('PLAN_LIMITS', [
    'free' => [
        'max_staff'       => 3,
        'max_tables'      => 5,
        'max_daily_orders'=> 50,
        'max_menu_items'  => 20,
        'max_categories'  => 5,
        'max_inventory'   => 10,
        'api_rate_limit'  => 60,
    ],
    'pro_once' => [
        'max_staff'       => 20,
        'max_tables'      => 30,
        'max_daily_orders'=> 500,
        'max_menu_items'  => 200,
        'max_categories'  => 30,
        'max_inventory'   => 200,
        'api_rate_limit'  => 200,
    ],
    'pro_monthly' => [
        'max_staff'       => 20,
        'max_tables'      => 30,
        'max_daily_orders'=> 500,
        'max_menu_items'  => 200,
        'max_categories'  => 30,
        'max_inventory'   => 200,
        'api_rate_limit'  => 200,
    ],
    'enterprise' => [
        'max_staff'       => 9999,
        'max_tables'      => 9999,
        'max_daily_orders'=> 9999,
        'max_menu_items'  => 9999,
        'max_categories'  => 9999,
        'max_inventory'   => 9999,
        'api_rate_limit'  => 1000,
    ],
]);
