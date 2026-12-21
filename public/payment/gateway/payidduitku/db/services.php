<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'paygw_payidduitku_create_transaction' => [
        'classname'   => 'paygw_payidduitku\external\create_transaction',
        'classpath'   => '',
        'description' => 'Creates a Duitku POP invoice payment URL.',
        'type'        => 'write',
        'ajax'        => true,
    ],
];
