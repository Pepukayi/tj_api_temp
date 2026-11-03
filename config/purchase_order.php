<?php

return [
    'seller' => [
        'name' => env('PO_SELLER_NAME', 'Retrospective Trading 41 CC T/A Trojan Trading'),
        'address' => [
            'Units 1 & 2, Marconi Mews',
            '28 Marconi Road',
            'Montague Gardens, 7441',
        ],
        'phone' => env('PO_SELLER_PHONE', '086 100 5195'),
        'fax' => env('PO_SELLER_FAX', '086 326 9262'),
        'vat_number' => env('PO_SELLER_VAT_NUMBER'),
        'registration_number' => env('PO_SELLER_REGISTRATION_NUMBER'),
    ],
];
