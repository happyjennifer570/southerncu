<?php
/*
|--------------------------------------------------------------------------
| CURRENCY HELPERS
|--------------------------------------------------------------------------
| Save as: inc/currency.php  (the shared inc folder, next to conn.php)
|
| Reads the customer's own currency, for example "Nigerian Naira - NGN",
| and builds money text from it.
*/

if (!function_exists('currencySymbolMap')) {

    function currencySymbolMap() {
        return [
            'AFN' => '؋', 'ALL' => 'L', 'DZD' => 'دج', 'ARS' => '$', 'AUD' => '$',
            'BRL' => 'R$', 'GBP' => '£', 'CAD' => '$', 'CNY' => '¥', 'CZK' => 'Kč',
            'DKK' => 'kr', 'EGP' => '£', 'EUR' => '€', 'GHS' => '₵', 'INR' => '₹',
            'IDR' => 'Rp', 'JPY' => '¥', 'KES' => 'KSh', 'MYR' => 'RM', 'MXN' => '$',
            'NGN' => '₦', 'NOK' => 'kr', 'PKR' => '₨', 'PHP' => '₱', 'QAR' => '﷼',
            'RUB' => '₽', 'SAR' => '﷼', 'SGD' => '$', 'ZAR' => 'R', 'KRW' => '₩',
            'SEK' => 'kr', 'CHF' => 'CHF', 'THB' => '฿', 'TRY' => '₺', 'AED' => 'د.إ',
            'USD' => '$'
        ];
    }
}

if (!function_exists('currencyCodeOf')) {

    function currencyCodeOf($raw) {

        $raw = trim((string)$raw);

        if (preg_match('/-\s*([A-Za-z]{3})\s*$/', $raw, $m)) {
            return strtoupper($m[1]);
        }

        if (preg_match('/^[A-Za-z]{3}$/', $raw)) {
            return strtoupper($raw);
        }

        return 'USD';
    }
}

if (!function_exists('currencyNameOf')) {

    function currencyNameOf($raw) {

        if (preg_match('/^(.*?)\s*-\s*[A-Za-z]{3}\s*$/', trim((string)$raw), $m)) {

            $name = trim($m[1]);

            if ($name !== '') {
                return $name;
            }
        }

        return '';
    }
}

if (!function_exists('currencyLabelOf')) {

    /* Example: "Nigerian Naira (NGN)" */
    function currencyLabelOf($raw) {

        $code = currencyCodeOf($raw);
        $name = currencyNameOf($raw);

        return $name !== '' ? $name . ' (' . $code . ')' : $code;
    }
}

if (!function_exists('currencySymbolFor')) {

    function currencySymbolFor($raw) {

        $map = currencySymbolMap();
        $code = currencyCodeOf($raw);

        return isset($map[$code]) ? $map[$code] : $code;
    }
}

if (!function_exists('currencyPrefix')) {

    /* Symbol placed before the number. Word-like symbols get a space (CHF 10.00). */
    function currencyPrefix($raw) {

        $symbol = currencySymbolFor($raw);

        if (preg_match('/\p{L}{2,}/u', $symbol)) {
            $symbol .= ' ';
        }

        return $symbol;
    }
}

if (!function_exists('moneyText')) {

    function moneyText($amount, $raw) {
        return currencyPrefix($raw) . number_format((float)$amount, 2);
    }
}

if (!function_exists('currencyPdfPrefix')) {

    /* PDF fonts cannot draw symbols such as the naira sign, so those use the code. */
    function currencyPdfPrefix($raw) {

        $symbol = currencySymbolFor($raw);

        if (preg_match('/^[\x20-\x7E\x{A3}\x{A5}]+$/u', $symbol)) {
            $out = $symbol;
        } else {
            $out = currencyCodeOf($raw);
        }

        if (preg_match('/\p{L}{2,}/u', $out)) {
            $out .= ' ';
        }

        return $out;
    }
}

if (!function_exists('moneyPdfText')) {

    function moneyPdfText($amount, $raw) {
        return currencyPdfPrefix($raw) . number_format((float)$amount, 2);
    }
}

if (!function_exists('currencyEntities')) {

    /* Turns symbols such as the naira sign into HTML entities, for emails. */
    function currencyEntities($text) {

        $chars = preg_split('//u', (string)$text, -1, PREG_SPLIT_NO_EMPTY);

        if (!$chars) {
            return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
        }

        $out = '';

        foreach ($chars as $ch) {

            if (strlen($ch) === 1) {
                $out .= htmlspecialchars($ch, ENT_QUOTES, 'UTF-8');
                continue;
            }

            $code = null;

            if (function_exists('iconv')) {

                $ucs = @iconv('UTF-8', 'UCS-4BE', $ch);

                if ($ucs !== false && strlen($ucs) === 4) {
                    $u = unpack('N', $ucs);
                    $code = $u[1];
                }
            }

            $out .= $code ? '&#' . $code . ';' : $ch;
        }

        return $out;
    }
}

if (!function_exists('currencyHtmlText')) {

    function currencyHtmlText($amount, $raw) {
        return currencyEntities(currencyPrefix($raw)) . number_format((float)$amount, 2);
    }
}