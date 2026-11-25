<?php
$p2p = [
    'key'            => 'applecash',
    'title'          => 'Apple Cash',
    'page'           => 'applecash.php',
    'icon'           => 'bi-apple',
    'color'          => '#ffffff',
    'bg'             => '#111111',
    'subtitle'       => 'Send money from your account to an Apple Cash user.',
    'id_label'       => 'Recipient email or phone number',
    'id_placeholder' => 'name@example.com or phone number',
    'id_type'        => 'email_or_phone',
    'summary_prefix' => 'Apple Cash to: '
];

require __DIR__ . "/inc/p2p_service.php";