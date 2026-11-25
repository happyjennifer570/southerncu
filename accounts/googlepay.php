<?php
$p2p = [
    'key'            => 'googlepay',
    'title'          => 'Google Pay',
    'page'           => 'googlepay.php',
    'icon'           => 'bi-google',
    'color'          => '#4285f4',
    'bg'             => '#e8f0fe',
    'subtitle'       => 'Send money from your account using Google Pay.',
    'id_label'       => 'Recipient email or phone number',
    'id_placeholder' => 'name@example.com or phone number',
    'id_type'        => 'email_or_phone',
    'summary_prefix' => 'Google Pay to: '
];

require __DIR__ . "/inc/p2p_service.php";