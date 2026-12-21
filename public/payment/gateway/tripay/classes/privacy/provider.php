<?php
namespace paygw_tripay\privacy;

use core_privacy\local\metadata\collection;

class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\data_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('paygw_tripay', [
            'userid' => 'privacy:metadata:userid',
            'merchant_ref' => 'privacy:metadata:merchantref',
            'status' => 'privacy:metadata:status',
        ], 'privacy:metadata:paygw_tripay');
        return $collection;
    }
}
