<?php
$p2p = [
    'key'            => 'zelle',
    'title'          => 'Zelle',
    'page'           => 'zelle.php',
    'icon'           => 'bi-send',
    'color'          => '#6d1ed4',
    'bg'             => '#f1e8fc',
    'subtitle'       => 'Send money from your account using Zelle.',
    'id_label'       => 'Recipient email or phone number',
    'id_placeholder' => 'name@example.com or phone number',
    'id_type'        => 'email_or_phone',
    'summary_prefix' => 'Zelle to: '
];

require __DIR__ . "/inc/p2p_service.php";