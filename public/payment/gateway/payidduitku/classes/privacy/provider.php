<?php
namespace paygw_payidduitku\privacy;

use core_privacy\local\metadata\collection;

class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\data_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('paygw_payidduitku', [
            'userid' => 'privacy:metadata:userid',
            'merchant_order_id' => 'privacy:metadata:orderid',
            'status' => 'privacy:metadata:status',
        ], 'privacy:metadata:paygw_payidduitku');
        return $collection;
    }
}
