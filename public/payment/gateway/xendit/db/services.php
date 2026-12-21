<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'paygw_xendit_create_transaction' => [
        'classname'   => 'paygw_xendit\external\create_transaction',
        'classpath'   => '',
        'description' => 'Creates a Xendit XenInvoice checkout URL.',
        'type'        => 'write',
        'ajax'        => true,
    ],
];
