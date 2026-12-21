<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Navigation hooks for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Extend global navigation with PayID Catalog, Cart, Voucher, and Orders links.
 *
 * @param global_navigation $navigation
 */
function local_payid_extend_navigation(global_navigation $navigation): void {
    global $USER;

    if (!isloggedin() || isguestuser()) {
        $node = $navigation->add(
            get_string('catalog', 'local_payid'),
            new moodle_url('/local/payid/index.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_payid_catalog',
            new pix_icon('i/course', '')
        );
        $node->showinflatnavigation = true;
        return;
    }

    $cartcount = \local_payid\cart_manager::get_cart_count((int)$USER->id);
    $cartlabel = get_string('cart', 'local_payid') . ($cartcount > 0 ? " ({$cartcount})" : '');

    $root = $navigation->add(
        get_string('catalog', 'local_payid'),
        new moodle_url('/local/payid/index.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_payid_catalog',
        new pix_icon('i/course', '')
    );
    $root->showinflatnavigation = true;

    $root->add(
        $cartlabel,
        new moodle_url('/local/payid/cart.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_payid_cart'
    );
    $root->add(
        get_string('redeemvoucher', 'local_payid'),
        new moodle_url('/local/payid/redeem.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_payid_redeem'
    );
    $root->add(
        get_string('myorders', 'local_payid'),
        new moodle_url('/local/payid/orders.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_payid_orders'
    );
}
