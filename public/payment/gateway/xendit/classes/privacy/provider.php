<?php
namespace paygw_xendit\privacy;

use core_privacy\local\metadata\collection;

class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\data_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('paygw_xendit', [
            'userid' => 'privacy:metadata:userid',
            'external_id' => 'privacy:metadata:externalid',
            'status' => 'privacy:metadata:status',
        ], 'privacy:metadata:paygw_xendit');
        return $collection;
    }
}
