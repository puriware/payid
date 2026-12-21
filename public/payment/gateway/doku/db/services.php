<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'paygw_doku_create_transaction' => [
        'classname'   => 'paygw_doku\external\create_transaction',
        'classpath'   => '',
        'description' => 'Creates a DOKU Jokul Checkout payment URL.',
        'type'        => 'write',
        'ajax'        => true,
    ],
];
