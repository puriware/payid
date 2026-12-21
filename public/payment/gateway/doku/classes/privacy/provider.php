<?php
namespace paygw_doku\privacy;

use core_privacy\local\metadata\collection;

class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\data_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('paygw_doku', [
            'userid' => 'privacy:metadata:userid',
            'invoice_number' => 'privacy:metadata:invoicenumber',
            'status' => 'privacy:metadata:status',
        ], 'privacy:metadata:paygw_doku');
        return $collection;
    }
}
