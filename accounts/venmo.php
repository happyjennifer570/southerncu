<?php
$p2p = [
    'key'            => 'venmo',
    'title'          => 'Venmo',
    'page'           => 'venmo.php',
    'icon'           => 'bi-wallet2',
    'color'          => '#3d95ce',
    'bg'             => '#e7f2fa',
    'subtitle'       => 'Send money from your account to a Venmo account.',
    'id_label'       => 'Venmo username',
    'id_placeholder' => '@username',
    'id_type'        => 'username',
    'summary_prefix' => 'To Venmo: '
];

require __DIR__ . "/inc/p2p_service.php";