<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'paygw_duitku_create_transaction' => [
        'classname'   => 'paygw_duitku\external\create_transaction',
        'classpath'   => '',
        'description' => 'Creates a Duitku POP invoice payment URL.',
        'type'        => 'write',
        'ajax'        => true,
    ],
];
