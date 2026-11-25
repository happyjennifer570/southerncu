<?php
/*
|--------------------------------------------------------------------------
| SERVICES REGISTRY
|--------------------------------------------------------------------------
| One list of every financial service. The dashboard and the service pages
| read from it, so a logo or description is changed in ONE place.
|
| 'featured' => true  : shown as its own tile on the dashboard
| 'featured' => false : shown inside the "More" panel
| 'mark'              : built-in logo key (see regMark). '' = use the icon.
|
| Tiles appear in the order they are listed below.
|
| OFFICIAL LOGO FILES: put a file named after the service key in
| accounts/assets/services/ (for example cashapp.svg or zelle.png) and it
| is used automatically instead of the built-in mark.
*/

function regEsc($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function regServices() {

    $list = [

        /* ---------- MAIN ROW ---------- */

        'electricity' => [
            'title'    => 'Electricity',
            'desc'     => 'Pay your electricity bill',
            'file'     => 'electricity.php',
            'icon'     => 'bi-lightning-charge',
            'color'    => '#e08a12',
            'bg'       => '#fff4e0',
            'mark'     => '',
            'featured' => true
        ],

        'investments' => [
            'title'    => 'Investments',
            'desc'     => 'Grow your savings',
            'file'     => 'investments.php',
            'icon'     => 'bi-graph-up-arrow',
            'color'    => '#159b72',
            'bg'       => '#e7f7f1',
            'mark'     => '',
            'featured' => true
        ],

        'paypal' => [
            'title'    => 'PayPal',
            'desc'     => 'Send money to PayPal',
            'file'     => 'paypal.php',
            'icon'     => 'bi-paypal',
            'color'    => '#0879bd',
            'bg'       => '#e6f3fb',
            'mark'     => '',
            'featured' => true
        ],

        'crypto_deposit' => [
            'title'    => 'Crypto Deposit',
            'desc'     => 'Fund with cryptocurrency',
            'file'     => 'crypto_deposit.php',
            'icon'     => 'bi-currency-bitcoin',
            'color'    => '#e8820c',
            'bg'       => '#fff1e3',
            'mark'     => '',
            'featured' => true
        ],

        /* ---------- INSIDE "MORE" ---------- */

        'cashapp' => [
            'title'    => 'Cash App',
            'desc'     => 'Send money to Cash App',
            'file'     => 'cashapp.php',
            'icon'     => 'bi-cash-coin',
            'color'    => '#00a844',
            'bg'       => '#e6f8ed',
            'mark'     => 'cashapp',
            'featured' => false
        ],

        'zelle' => [
            'title'    => 'Zelle',
            'desc'     => 'Send money with Zelle',
            'file'     => 'zelle.php',
            'icon'     => 'bi-send',
            'color'    => '#6d1ed4',
            'bg'       => '#f1e8fc',
            'mark'     => 'zelle',
            'featured' => false
        ],

        'venmo' => [
            'title'    => 'Venmo',
            'desc'     => 'Send money to Venmo',
            'file'     => 'venmo.php',
            'icon'     => 'bi-wallet2',
            'color'    => '#3d95ce',
            'bg'       => '#e7f2fa',
            'mark'     => 'venmo',
            'featured' => false
        ],

        'chime' => [
            'title'    => 'Chime',
            'desc'     => 'Send money to Chime',
            'file'     => 'chime.php',
            'icon'     => 'bi-bank',
            'color'    => '#1ec677',
            'bg'       => '#e5f9f0',
            'mark'     => 'chime',
            'featured' => false
        ],

        'applecash' => [
            'title'    => 'Apple Cash',
            'desc'     => 'Send money to Apple Cash',
            'file'     => 'applecash.php',
            'icon'     => 'bi-apple',
            'color'    => '#ffffff',
            'bg'       => '#111111',
            'mark'     => '',
            'featured' => false
        ],

        'googlepay' => [
            'title'    => 'Google Pay',
            'desc'     => 'Send money with Google Pay',
            'file'     => 'googlepay.php',
            'icon'     => 'bi-google',
            'color'    => '#4285f4',
            'bg'       => '#e8f0fe',
            'mark'     => '',
            'featured' => false
        ]
    ];

    foreach ($list as $key => $item) {
        $list[$key]['key'] = $key;
    }

    return $list;
}

function regFind($key) {
    $all = regServices();
    return $all[$key] ?? null;
}

/*
|--------------------------------------------------------------------------
| BUILT-IN LOGO MARKS (simplified, in each brand's colours)
|--------------------------------------------------------------------------
*/
function regMark($mark, $size) {

    $size = (int)$size;

    $open = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="'
        . $size . '" height="' . $size . '" role="img" style="display:block;" aria-label="';

    switch ($mark) {

        case 'cashapp':
            return $open . 'Cash App">'
                . '<rect width="48" height="48" rx="12" fill="#00D632"/>'
                . '<text x="24" y="34" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="30" font-weight="700" fill="#FFFFFF">$</text>'
                . '</svg>';

        case 'zelle':
            return $open . 'Zelle">'
                . '<rect width="48" height="48" rx="12" fill="#6D1ED4"/>'
                . '<rect x="22" y="8" width="4" height="6" fill="#FFFFFF"/>'
                . '<rect x="22" y="34" width="4" height="6" fill="#FFFFFF"/>'
                . '<polygon points="13,13 35,13 35,18 20.5,30 35,30 35,35 13,35 13,30 27.5,18 13,18" fill="#FFFFFF"/>'
                . '</svg>';

        case 'venmo':
            return $open . 'Venmo">'
                . '<rect width="48" height="48" rx="12" fill="#3D95CE"/>'
                . '<polygon points="11,13 19.5,13 25,27 30.5,13 39,13 29,37 21,37" fill="#FFFFFF"/>'
                . '</svg>';

        case 'chime':
            return $open . 'Chime">'
                . '<rect width="48" height="48" rx="12" fill="#1EC677"/>'
                . '<path d="M31.8 16.2 A11 11 0 1 0 31.8 31.8" fill="none" stroke="#FFFFFF" stroke-width="6" stroke-linecap="round"/>'
                . '</svg>';
    }

    return '';
}

/*
|--------------------------------------------------------------------------
| LOGO FOR ONE SERVICE
|--------------------------------------------------------------------------
| 1) official file in accounts/assets/services/<key>.(svg|png|webp|jpg)
| 2) built-in mark
| 3) coloured icon box
*/
function regLogo(array $s, $size = 46) {

    $size = (int)$size;
    $radius = (int)round($size * 0.27);
    $key = (string)($s['key'] ?? '');
    $title = regEsc($s['title'] ?? '');

    if ($key !== '') {

        $dir = dirname(__DIR__) . '/assets/services/';

        foreach (['svg', 'png', 'webp', 'jpg', 'jpeg'] as $ext) {
            if (is_file($dir . $key . '.' . $ext)) {
                return '<img src="assets/services/' . regEsc($key) . '.' . $ext . '" alt="' . $title . ' logo"'
                    . ' width="' . $size . '" height="' . $size . '"'
                    . ' style="display:block;object-fit:contain;border-radius:' . $radius . 'px;background:#fff;">';
            }
        }
    }

    if (!empty($s['mark'])) {

        $svg = regMark($s['mark'], $size);

        if ($svg !== '') {
            return $svg;
        }
    }

    $font = (int)round($size * 0.48);

    return '<span style="display:inline-flex;align-items:center;justify-content:center;width:' . $size . 'px;height:' . $size . 'px;'
        . 'border-radius:' . $radius . 'px;background:' . regEsc($s['bg'] ?? '#eaf3fc') . ';color:' . regEsc($s['color'] ?? '#2366a0') . ';'
        . 'font-size:' . $font . 'px;"><i class="bi ' . regEsc($s['icon'] ?? 'bi-app') . '"></i></span>';
}