<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'paygw_tripay_create_transaction' => [
        'classname'   => 'paygw_tripay\external\create_transaction',
        'classpath'   => '',
        'description' => 'Creates a Tripay checkout transaction URL.',
        'type'        => 'write',
        'ajax'        => true,
    ],
];
