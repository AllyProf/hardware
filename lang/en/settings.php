<?php

return [
    'title' => 'Business Settings',
    'tabs' => [
        'profile' => 'Business Profile',
        'stock' => 'Stock',
        'finance' => 'Finance',
        'payments' => 'Payment Methods',
        'automation' => 'Automation',
        'shifts' => 'Sales Shifts',
        'subscription' => 'Subscription',
    ],
    'stock' => [
        'title' => 'Stock Setup',
        'intro' => 'Choose how this shop keeps stock.',
        'has_main_store' => 'Does this business have Store Stock (warehouse)?',
        'yes_title' => 'Yes — Store Stock + Selling Stock',
        'yes_help' => 'Receive from suppliers into Store Stock (warehouse). Move items to Selling Stock before selling at the counter.',
        'no_title' => 'No — one shop stock only',
        'no_help' => 'Receive and sell from the same stock. No warehouse move step.',
        'save' => 'Save Stock Setup',
    ],
    'profit_report' => 'Profit Report',
];
