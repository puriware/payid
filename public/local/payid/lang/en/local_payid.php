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
 * English language strings for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'PayID Commerce';
$string['generalsettings'] = 'General Settings';
$string['invoiceprefix'] = 'Invoice number prefix';
$string['invoiceprefix_desc'] = 'Prefix used for generated invoice numbers (e.g. INV -> INV-202612-00001).';
$string['orderexpiryhours'] = 'Unpaid order expiry (hours)';
$string['orderexpiryhours_desc'] = 'Number of hours before a pending order automatically expires.';
$string['reminderdays'] = 'Expiry reminder days';
$string['reminderdays_desc'] = 'Comma-separated list of days before enrolment expiry to send reminder notifications (e.g. 7,3,1).';
$string['companyname'] = 'Institution / Company name';
$string['companyname_desc'] = 'Displayed on printed invoices. Defaults to Moodle site name if empty.';
$string['companyaddress'] = 'Institution / Company address';
$string['companyaddress_desc'] = 'Displayed on printed invoices.';

// Navigation & Pages.
$string['catalog'] = 'Course Catalog';
$string['cart'] = 'Shopping Cart';
$string['checkout'] = 'Checkout';
$string['myorders'] = 'My Orders';
$string['invoice'] = 'Invoice';
$string['redeemvoucher'] = 'Redeem Voucher';
$string['dashboard'] = 'Commerce Dashboard';
$string['admindashboard'] = 'Admin Dashboard';
$string['manageproducts'] = 'Manage Courses & Packages';
$string['managecoupons'] = 'Manage Discount Coupons';
$string['managevouchers'] = 'Manage Enrolment Vouchers';
$string['manageorders'] = 'Manage Orders & Reports';

// Products & Catalog.
$string['product'] = 'Product';
$string['productcode'] = 'Product code';
$string['productname'] = 'Product / Package name';
$string['productcodeexists'] = 'This product code is already in use.';
$string['addproduct'] = 'Add Course / Package';
$string['editproduct'] = 'Edit Course / Package';
$string['productsaved'] = 'Product saved successfully.';
$string['productdeleted'] = 'Product deleted or archived.';
$string['noproducts'] = 'No courses or packages are currently available.';
$string['productnotavailable'] = 'This product is no longer available.';
$string['productsoldout'] = 'This product has reached its maximum sales quota.';
$string['soldout'] = 'Sold Out';
$string['type'] = 'Type';
$string['type_single'] = 'Single Course';
$string['type_bundle'] = 'Course Package';
$string['filter_all'] = 'All';
$string['searchplaceholder'] = 'Search courses or packages...';
$string['includedcourses'] = 'Included Courses';
$string['selectcourses'] = 'Select one or more courses';
$string['morecourses'] = 'more courses';
$string['price'] = 'Price';
$string['priceidr'] = 'Price (IDR)';
$string['comparepriceidr'] = 'Compare-at / Original Price (IDR, optional)';
$string['invalidprice'] = 'Price cannot be negative.';
$string['accessduration'] = 'Access duration';
$string['assignrole'] = 'Assigned role';
$string['maxsales'] = 'Max sales quota (0 = unlimited)';
$string['salestart'] = 'Sale start date';
$string['saleend'] = 'Sale end date';
$string['sortorder'] = 'Sort order';
$string['prodstatus_active'] = 'Active';
$string['prodstatus_draft'] = 'Draft';
$string['prodstatus_archived'] = 'Archived';
$string['duration_lifetime'] = 'Lifetime access';
$string['duration_day'] = '{$a} day(s)';
$string['duration_week'] = '{$a} week(s)';
$string['duration_month'] = '{$a} month(s)';
$string['duration_year'] = '{$a} year(s)';
$string['unit_lifetime'] = 'Lifetime (Unlimited)';
$string['unit_day'] = 'Day(s)';
$string['unit_week'] = 'Week(s)';
$string['unit_month'] = 'Month(s)';
$string['unit_year'] = 'Year(s)';
$string['unit_followproduct'] = 'Follow product duration';
$string['viewdetails'] = 'Details';
$string['browsecatalog'] = 'Browse Catalog';
$string['logintobuy'] = 'Log in to Buy';

// Cart & Checkout.
$string['addtocart'] = 'Add to Cart';
$string['addedtocart'] = 'Item added to your shopping cart.';
$string['removedfromcart'] = 'Item removed from cart.';
$string['cartcleared'] = 'Shopping cart cleared.';
$string['clearcart'] = 'Clear Cart';
$string['cartempty'] = 'Your shopping cart is empty.';
$string['continueshopping'] = 'Continue Shopping';
$string['ordersummary'] = 'Order Summary';
$string['subtotal'] = 'Subtotal';
$string['discount'] = 'Discount';
$string['total'] = 'Total';
$string['proceedtocheckout'] = 'Proceed to Checkout';
$string['paynow'] = 'Pay Now';
$string['paymentdescription'] = 'PayID Order {$a}';
$string['noaccountconfigured'] = 'No active payment account is configured for this product.';
$string['mixedpaymentaccounts'] = 'Items in your cart belong to different payment accounts. Please purchase them separately.';
$string['nogatewaysavailable'] = 'No Indonesian payment gateway (IDR) is currently enabled on this payment account. Please contact the administrator.';
$string['orderfreecompleted'] = 'Your order is 100% discounted and your course access has been activated!';
$string['ordercannotbepaid'] = 'This order can no longer be paid.';
$string['enrolpluginmissing'] = 'The enrol_payid plugin is not installed or enabled.';

// Coupons.
$string['couponcode'] = 'Coupon code';
$string['couponplaceholder'] = 'Enter coupon code';
$string['applycoupon'] = 'Apply';
$string['couponapplied'] = 'Coupon {$a} applied!';
$string['addcoupon'] = 'Add Discount Coupon';
$string['editcoupon'] = 'Edit Discount Coupon';
$string['couponsaved'] = 'Coupon saved.';
$string['coupondeleted'] = 'Coupon deleted.';
$string['nocoupons'] = 'No discount coupons found.';
$string['discounttype'] = 'Discount type';
$string['discount_percent'] = 'Percentage (%)';
$string['discount_fixed'] = 'Fixed Amount (IDR)';
$string['discountvalue'] = 'Discount value';
$string['minpurchase'] = 'Minimum purchase (IDR)';
$string['maxdiscount'] = 'Max discount cap (IDR, 0 = no cap)';
$string['maxuses'] = 'Max total uses (0 = unlimited)';
$string['maxusesperuser'] = 'Max uses per user';
$string['restrictproduct'] = 'Restrict to product';
$string['allproducts'] = 'All products';
$string['validfrom'] = 'Valid from';
$string['validuntil'] = 'Valid until';
$string['enabled'] = 'Enabled';
$string['usage'] = 'Usage';
$string['invalidcoupon'] = 'Invalid coupon: {$a}';
$string['coupon_invalid'] = 'Coupon code is invalid or disabled.';
$string['coupon_notstarted'] = 'This coupon is not active yet.';
$string['coupon_expired'] = 'This coupon has expired.';
$string['coupon_exhausted'] = 'This coupon has reached its usage limit.';
$string['coupon_userlimit'] = 'You have already used this coupon the maximum number of times.';
$string['coupon_productmismatch'] = 'This coupon does not apply to the items in your cart.';
$string['coupon_minpurchase'] = 'Minimum purchase of {$a} is required for this coupon.';

// Vouchers.
$string['vouchercode'] = 'Voucher code';
$string['havevoucherbtn'] = 'Have a Voucher? Redeem Here';
$string['entervouchercode'] = 'Enter Your Enrolment Voucher Code';
$string['redeemvoucher_help'] = 'Enter a voucher code provided by the administrator to immediately enrol in your course or course package.';
$string['generatevouchers'] = 'Generate Vouchers';
$string['voucher_prefix'] = 'Code prefix';
$string['voucher_count'] = 'Number of vouchers (1-1000)';
$string['voucher_targetproduct'] = 'Target Product / Package';
$string['voucher_targetcourse'] = 'OR Direct Target Course';
$string['voucher_maxuses'] = 'Max uses per voucher code';
$string['notes'] = 'Notes / Batch label';
$string['batch'] = 'Batch';
$string['allbatches'] = 'All batches';
$string['target'] = 'Target';
$string['novouchers'] = 'No enrolment vouchers generated yet.';
$string['voucherdeleted'] = 'Voucher deleted.';
$string['vouchersgenerated'] = 'Successfully generated {$a->count} voucher(s) in batch {$a->batch}.';
$string['voucher_targetrequired'] = 'Please select either a target Product/Package or a target Course.';
$string['voucher_countrange'] = 'Voucher count must be between 1 and 1000.';
$string['voucher_generatefailed'] = 'Failed to generate unique voucher codes. Please try again.';
$string['voucher_invalid'] = 'Voucher code is invalid or disabled.';
$string['voucher_busy'] = 'Voucher redemption is temporarily busy. Please try again.';
$string['voucher_notstarted'] = 'This voucher is not active yet.';
$string['voucher_expired'] = 'This voucher has expired.';
$string['voucher_exhausted'] = 'This voucher has already been fully used.';
$string['voucher_alreadyused'] = 'You have already redeemed this voucher.';
$string['voucher_nocourses'] = 'No courses are linked to this voucher.';
$string['voucher_wrongcourse'] = 'This voucher is not valid for this course.';
$string['voucher_redeemed_title'] = 'Voucher Redeemed Successfully!';
$string['voucher_redeemed_desc'] = 'Voucher {$a} has been applied. You are now enrolled in the following course(s):';
$string['gotomycourses'] = 'Go to My Courses';

// Orders & Reports.
$string['ordernumber'] = 'Order #';
$string['orderstatus'] = 'Status';
$string['gateway'] = 'Gateway';
$string['ordernotfound'] = 'Order not found.';
$string['noorders'] = 'No orders found.';
$string['viewinvoice'] = 'Invoice';
$string['printinvoice'] = 'Print Invoice';
$string['billedto'] = 'Billed To';
$string['paidat'] = 'Paid At';
$string['activatedcourses'] = 'Activated Course Access';
$string['paymentcompletednotice'] = 'Payment confirmed! Your course access is now active.';
$string['markpaid'] = 'Mark Paid & Enrol';
$string['revokeaccess'] = 'Revoke / Refund';
$string['ordermarkedpaid'] = 'Order marked as paid and user enrolled.';
$string['orderrevoked'] = 'Order refunded and course access suspended.';
$string['exportcsv'] = 'Export CSV';
$string['totalrevenue'] = 'Total Revenue';
$string['paidorders'] = 'Paid Orders';
$string['pendingorders'] = 'Pending Orders';
$string['activeproducts'] = 'Active Products';
$string['vouchersredeemed'] = 'Vouchers Redeemed';
$string['recentorders'] = 'Recent Orders';
$string['status_pending'] = 'Pending';
$string['status_waiting_payment'] = 'Waiting Payment';
$string['status_paid'] = 'Paid';
$string['status_expired'] = 'Expired';
$string['status_failed'] = 'Failed';
$string['status_cancelled'] = 'Cancelled';
$string['status_refunded'] = 'Refunded';

// Tasks & Notifications.
$string['task_expire_orders'] = 'Expire overdue pending PayID orders';
$string['task_expiry_reminders'] = 'Send course access expiry reminders';
$string['task_reconcile_orders'] = 'Reconcile waiting PayID orders across payment gateways';
$string['messageprovider:order_created'] = 'Order created confirmation';
$string['messageprovider:payment_success'] = 'Payment confirmed and course access activated';
$string['messageprovider:voucher_redeemed'] = 'Voucher redeemed confirmation';
$string['messageprovider:enrolment_expiring'] = 'Course access expiring reminder';
$string['msg_order_created_subject'] = 'Order {$a->ordernumber} created ({$a->amount})';
$string['msg_order_created_body'] = "Your order {\$a->ordernumber} for {\$a->amount} has been created.\n\nComplete your payment here: {\$a->url}";
$string['msg_payment_success_subject'] = 'Payment confirmed for order {$a->ordernumber}';
$string['msg_payment_success_body'] = "Thank you! Your payment of {\$a->amount} for order {\$a->ordernumber} is confirmed.\n\nActivated courses: {\$a->courses}\nInvoice: {\$a->url}";
$string['msg_voucher_redeemed_subject'] = 'Voucher {$a->code} redeemed successfully';
$string['msg_voucher_redeemed_body'] = "Your voucher {\$a->code} has been redeemed.\n\nEnrolled courses: {\$a->courses}\nStart learning: {\$a->url}";
$string['msg_expiry_reminder_subject'] = 'Course access expiring in {$a->days} day(s): {$a->coursename}';
$string['msg_expiry_reminder_body'] = "Your access to {\$a->coursename} will expire on {\$a->expirydate}.\n\nRenew anytime to extend your duration seamlessly: {\$a->url}";

// Capabilities.
$string['payid:manageproducts'] = 'Manage PayID courses and packages';
$string['payid:managecoupons'] = 'Manage PayID discount coupons';
$string['payid:managevouchers'] = 'Generate and manage PayID enrolment vouchers';
$string['payid:viewreports'] = 'View PayID sales dashboard and reports';
$string['payid:manageorders'] = 'Manually mark paid or revoke PayID orders';
$string['payid:purchase'] = 'Purchase courses and redeem vouchers';

// Privacy.
$string['privacy:metadata:local_payid_cart'] = 'Stores items currently in a user\'s shopping cart.';
$string['privacy:metadata:local_payid_orders'] = 'Stores user purchase orders and invoice records.';
$string['privacy:metadata:local_payid_voucher_uses'] = 'Stores records of vouchers redeemed by users.';
$string['privacy:metadata:local_payid_enrol_logs'] = 'Stores course enrolment and renewal audit logs.';
$string['privacy:metadata:userid'] = 'The ID of the user.';
$string['privacy:metadata:productid'] = 'The ID of the purchased product.';
$string['privacy:metadata:order_number'] = 'The unique invoice/order number.';
$string['privacy:metadata:total_amount'] = 'The total paid amount.';
$string['privacy:metadata:status'] = 'The status of the order.';
$string['privacy:metadata:voucherid'] = 'The ID of the redeemed voucher.';
$string['privacy:metadata:courseid'] = 'The ID of the enrolled course.';
$string['privacy:metadata:action'] = 'The enrolment action (enrol, extend, revoke).';
$string['privacy:metadata:timecreated'] = 'The timestamp when the record was created.';

// v1.0.1 UI/UX & Security Validation strings.
$string['buynow'] = 'Buy Now';
$string['cartshort'] = 'Cart';
$string['savepercent'] = 'Save {$a}%';
$string['paybefore'] = 'Complete payment before: {$a}';
$string['checkpaymentstatus'] = 'Refresh / Check Payment Status';
$string['autoselectedgateway'] = 'Payment method: <strong>{$a}</strong>';
$string['alreadyowned'] = 'Owned';
$string['alreadyownednotice'] = 'You already have active access to all courses in this product.';
$string['opencourse'] = 'Open Course';
$string['productalreadyowned'] = 'You already own this course or package and have active access.';

// v1.2.0 Commercial Polish & Admin Operations strings.
$string['coverimage'] = 'Cover image (thumbnail)';
$string['allcategories'] = 'All categories';
$string['sort_default'] = 'Sort: Featured';
$string['sort_newest'] = 'Sort: Newest';
$string['sort_price_asc'] = 'Price: Low to High';
$string['sort_price_desc'] = 'Price: High to Low';
$string['downloadpdf'] = 'Download PDF';
$string['webhooklogs'] = 'Webhook & Gateway Logs';
$string['webhooks'] = 'Logs';
$string['nowebhookpayload'] = 'No gateway transaction or webhook payload recorded for this order yet.';
$string['syncstatus'] = 'Sync Status';
$string['syncpaid'] = 'Payment confirmed via gateway API! Order marked as PAID and user enrolled.';
$string['syncstillwaiting'] = 'Synced with gateway: payment is still pending/unpaid.';
$string['ordercancelled'] = 'Order cancelled.';
$string['confirmcancelorder'] = 'Cancel this unpaid order?';
$string['renewalwindowdays'] = 'Early renewal window (days)';
$string['renewalwindowdays_desc'] = 'Allow learners to repurchase/extend a timed course within this many days before expiry (0 = only after expiry).';
$string['event_order_created'] = 'PayID order created';
$string['event_order_paid'] = 'PayID order paid';
$string['event_order_refunded'] = 'PayID order refunded';
$string['event_voucher_redeemed'] = 'PayID voucher redeemed';

// v2.0.0 Enterprise & Growth strings (PPN/NPWP, Corporate Seats, Affiliates, Charts).
$string['tax_enabled'] = 'Enable Tax / PPN';
$string['tax_enabled_desc'] = 'Apply tax (e.g. Indonesian PPN) to paid orders.';
$string['tax_label'] = 'Tax label';
$string['tax_label_desc'] = 'Display label on cart and invoices (e.g. PPN, VAT).';
$string['tax_rate'] = 'Tax rate (%)';
$string['tax_rate_desc'] = 'Percentage tax rate (e.g. 11 for 11% PPN).';
$string['tax_inclusive'] = 'Prices include tax';
$string['tax_inclusive_desc'] = 'If checked, product prices already include tax; otherwise tax is added on top of subtotal.';
$string['buyercompanyplaceholder'] = 'Company / Institution name (optional for B2B invoice)';
$string['buyernpwpplaceholder'] = 'NPWP / Tax ID (optional)';
$string['corporatebulktitle'] = 'Corporate / Team Bulk Seats';
$string['seatcount'] = 'Number of seats (2-500)';
$string['buybulkseats'] = 'Buy Bulk Seats (Auto Vouchers)';
$string['corporateseatvouchers'] = 'Corporate Seat Vouchers';
$string['downloadseatscsv'] = 'Download Seat Vouchers CSV';
$string['manageaffiliates'] = 'Affiliates & Commissions';
$string['affiliate_default_rate'] = 'Default affiliate commission (%)';
$string['affiliate_default_rate_desc'] = 'Default commission percentage when registering new affiliate partners.';
$string['addaffiliate'] = 'Register Affiliate Partner';
$string['referralcode'] = 'Referral Code';
$string['commissionrate'] = 'Commission (%)';
$string['bankinfo'] = 'Bank / Payout Info';
$string['affiliatepartners'] = 'Affiliate Partners';
$string['commissions'] = 'Commission History';
$string['commissionamount'] = 'Commission';
$string['markcommissionpaid'] = 'Mark Paid';
$string['noaffiliates'] = 'No affiliate partners registered yet.';
$string['nocommissions'] = 'No commissions recorded yet.';
$string['affiliate_usernotfound'] = 'No active Moodle user found with that email.';
$string['affiliate_exists'] = 'This user or referral code is already registered.';
$string['affiliate_added'] = 'Affiliate partner registered successfully.';
$string['commission_paid'] = 'Commission marked as paid.';
$string['affiliateportal'] = 'Affiliate Partner Portal';
$string['notanaffiliate'] = 'Your account is not registered as an affiliate partner.';
$string['yourreferrallink'] = 'Your Referral Link';
$string['pendingcommission'] = 'Pending Commission';
$string['paidcommission'] = 'Paid Commission';
$string['chart_monthlyrevenue'] = 'Monthly Paid Revenue (Last 6 Months)';
$string['chart_gatewaybreakdown'] = 'Revenue by Payment Gateway';

// v2.0.1 - v2.2.0 strings.
$string['privacy:metadata:local_payid_affiliates'] = 'Stores registered affiliate partner profiles and payout details.';
$string['privacy:metadata:local_payid_commissions'] = 'Stores affiliate commissions earned from referred orders.';
$string['privacy:metadata:buyer_company'] = 'Optional B2B company name provided for invoicing.';
$string['privacy:metadata:buyer_npwp'] = 'Optional Indonesian Tax ID (NPWP) provided for invoicing.';
$string['privacy:metadata:referral_code'] = 'Unique referral code assigned to an affiliate partner.';
$string['privacy:metadata:bank_info'] = 'Bank or payout account details for affiliate commission disbursement.';
$string['privacy:metadata:affiliate_id'] = 'The ID of the affiliate partner.';
$string['privacy:metadata:orderid'] = 'The ID of the associated order.';
$string['privacy:metadata:commission_amount'] = 'The calculated commission amount.';
$string['msg_corporate_paid_subject'] = 'Corporate seat vouchers ready for order {$a->ordernumber}';
$string['msg_corporate_paid_body'] = "Thank you! Your corporate payment of {\$a->amount} for order {\$a->ordernumber} is confirmed.\n\n{\$a->seats} single-use enrolment voucher(s) have been generated and are ready to view or export as CSV on your invoice:\n{\$a->url}";
$string['myactiveaccess'] = 'My Active Course Access';
$string['orderhistory'] = 'Order History';
$string['expiringindays'] = 'Expires in {$a} day(s)';
$string['renewnow'] = 'Renew Now';
$string['attach_pdf_invoice'] = 'Attach PDF invoice to confirmation email';
$string['attach_pdf_invoice_desc'] = 'Automatically attach the generated A4 PDF invoice when sending payment confirmation emails.';
$string['copycode'] = 'Copy';
$string['copied'] = 'Copied!';
$string['confirmdelete'] = 'Are you sure you want to delete this item?';
$string['confirmmarkpaid'] = 'Mark this order as PAID and immediately enrol the user into all included courses?';
$string['confirmrevoke'] = 'Refund this order and suspend the user\'s course access?';
$string['couponcodeexists'] = 'This coupon code already exists.';
$string['invalidcouponvalue'] = 'Discount value must be greater than 0.';
$string['invalidcouponpercent'] = 'Percentage discount cannot exceed 100%.';
$string['invaliddatewindow'] = 'End date must be after start date.';

// v2.3.0 Subscription & Membership strings.
$string['sub_settings_heading'] = 'Subscription & Membership Settings';
$string['sub_settings_heading_desc'] = 'Configure Free Trial eligibility, Upgrade/Downgrade plan switch policy, automated renewal invoicing, grace period, and optional native auto-debit recurring.';
$string['sub_enable_trial'] = 'Enable Free Trial';
$string['sub_enable_trial_desc'] = 'Allow learners to activate a one-time free trial on plans that configure Trial Days > 0.';
$string['sub_switch_policy'] = 'Plan Switch Policy (Upgrade / Downgrade)';
$string['sub_switch_policy_desc'] = 'Choose how remaining days are handled when an active subscriber switches to a different plan.';
$string['sub_switch_stack'] = 'Stack (Extend after current period ends — Recommended)';
$string['sub_switch_prorate'] = 'Prorate (Apply unused balance credit to new plan)';
$string['sub_switch_immediate'] = 'Immediate (Start new plan cycle immediately)';
$string['sub_renewal_days_before'] = 'Auto-invoice before expiry (days)';
$string['sub_renewal_days_before_desc'] = 'Generate a pending renewal invoice and send a payment reminder this many days before the billing period ends.';
$string['sub_default_grace_days'] = 'Default grace period (days)';
$string['sub_default_grace_days_desc'] = 'Number of days a subscriber keeps access after period end (past_due) before automatic suspension.';
$string['sub_enable_autodebit'] = 'Enable Native Auto-Debit Recurring (Midtrans / Xendit)';
$string['sub_enable_autodebit_desc'] = 'Allow active subscribers to link native Xendit Recurring API / Midtrans Subscription API auto-debit alongside managed renewal invoicing.';
$string['task_process_subscriptions'] = 'Process PayID subscription renewals, grace periods, and expirations';
$string['admin_plans'] = 'Subscription Plans';
$string['admin_subscriptions'] = 'Subscribers & MRR';
$string['createplan'] = 'Create Subscription Plan';
$string['editplan'] = 'Edit Subscription Plan';
$string['planname'] = 'Plan Name';
$string['plancode'] = 'Plan Code';
$string['paymentaccount'] = 'Payment Account';
$string['compareprice'] = 'Compare / Strikethrough Price';
$string['billinginterval'] = 'Billing Cycle';
$string['planscope'] = 'Course Access Scope';
$string['scope_all_courses'] = 'All Visible Courses (All-Access)';
$string['scope_categories'] = 'Selected Course Categories';
$string['scope_courses'] = 'Selected Specific Courses';
$string['scopecategories'] = 'Categories (if Category scope)';
$string['scopecourses'] = 'Courses (if Specific Courses scope)';
$string['trialdays'] = 'Trial Days';
$string['gracedays'] = 'Grace Days';
$string['sortorder'] = 'Sort Order';
$string['autoenrollnew'] = 'Auto-enrol new courses';
$string['featuredplan'] = 'Featured (Best Value)';
$string['plansaved'] = 'Subscription plan saved.';
$string['planarchived'] = 'Subscription plan archived.';
$string['archive'] = 'Archive';
$string['noplansyet'] = 'No subscription plans created yet.';
$string['viewpublicplans'] = 'View Public Plans';
$string['membershipplans'] = 'Membership Plans';
$string['membershipplans_sub'] = 'Unlock unlimited structured learning with flexible recurring membership plans.';
$string['mysubscriptions'] = 'My Subscriptions';
$string['viewmembershipplans'] = 'Explore Membership Plans';
$string['noplansavailable'] = 'No membership plans are currently available.';
$string['nosubscriptionsyet'] = 'No subscriptions found yet.';
$string['plannotfound'] = 'Subscription plan not found or inactive.';
$string['trialnoteligible'] = 'You are not eligible for a free trial on this plan.';
$string['trialstarted'] = 'Your free trial is now active! You have been enrolled in all included courses.';
$string['subactivated'] = 'Your subscription is now active!';
$string['subcancelled'] = 'Subscription cancelled. You will retain access until the end of your current billing period.';
$string['subexpirednow'] = 'Subscription expired and enrolments suspended.';
$string['subsynced'] = 'Synchronized {$a} courses for this subscriber.';
$string['sub_mrr'] = 'Estimated MRR';
$string['sub_status_active'] = 'Active';
$string['sub_status_trialing'] = 'Free Trial';
$string['sub_status_past_due'] = 'Past Due (Grace)';
$string['sub_status_cancelled'] = 'Cancelled';
$string['sub_status_expired'] = 'Expired';
$string['periodend'] = 'Current Period Ends';
$string['billingmode'] = 'Billing Mode';
$string['synccourses'] = 'Sync Courses';
$string['forceexpire'] = 'Force Expire';
$string['includesnewcourses'] = 'Automatically includes newly released courses';
$string['graceperiodinfo'] = '{$a}-day grace period on renewal';
$string['startfreetrial'] = 'Start {$a}-Day Free Trial';
$string['subscribenow'] = 'Subscribe Now';
$string['switchplan'] = 'Switch to This Plan';
$string['renewnow'] = 'Renew / Extend Now';
$string['payrenewalinvoice'] = 'Pay Renewal Invoice';
$string['cancelsubscription'] = 'Cancel Subscription';
$string['prorationcredit'] = 'Includes {$a} proration credit from your current plan';
$string['enableautodebit'] = 'Enable Auto-Debit';
$string['autodebitenabled'] = 'Auto-debit recurring billing has been enabled.';
$string['autodebitunavailable'] = 'Auto-debit is not enabled or configured for this payment account.';
$string['planimage'] = 'Plan Cover Image';
$string['planimage_help'] = 'Recommended 16:9 image (JPG, PNG, or WebP) displayed at the top of the membership card.';
$string['removeimage'] = 'Remove current image';
$string['planscope_all_label'] = 'Unlimited access to all active courses';
$string['planscope_categories_label'] = 'Access to selected categories ({$a} courses)';
$string['planscope_courses_label'] = 'Access to {$a} selected courses';
$string['type_subscription'] = 'Subscription';
$string['privacy:metadata:local_payid_subscriptions'] = 'Records of user recurring membership subscriptions.';
$string['privacy:metadata:local_payid_sub_events'] = 'Audit log of user subscription lifecycle events.';
$string['privacy:metadata:planid'] = 'The ID of the subscribed membership plan.';
$string['privacy:metadata:gateway'] = 'The payment gateway used for billing.';
$string['privacy:metadata:current_period_start'] = 'Start timestamp of the current billing cycle.';
$string['privacy:metadata:current_period_end'] = 'End timestamp of the current billing cycle.';
$string['privacy:metadata:subscriptionid'] = 'The ID of the associated subscription.';
$string['privacy:metadata:event_type'] = 'The lifecycle event type recorded for the subscription.';

// v2.4.0 Hybrid per-product subscription strings.
$string['purchasemode'] = 'Purchase Mode';
$string['purchasemode_one_time'] = 'One-Time Purchase Only';
$string['purchasemode_subscription'] = 'Recurring Subscription Only';
$string['purchasemode_both'] = 'Hybrid (One-Time & Subscription)';
$string['subpriceidr'] = 'Subscription Price (IDR)';
$string['subinterval'] = 'Subscription Billing Cycle';
$string['onetimeoption'] = 'One-Time Purchase';
$string['subscriptionoption'] = 'Recurring Subscription';
$string['subavailablebadge'] = 'Or subscribe {$a}';
$string['onetimeavailablebadge'] = 'Or one-time {$a}';
$string['invalidsubprice'] = 'Subscription price must be greater than 0.';
$string['description_en'] = 'Description (English / Default)';
$string['description_id'] = 'Description (Bahasa Indonesia)';
$string['subscriptiononlyproduct'] = 'This product is available by recurring subscription only. Please use Subscribe Now.';
$string['companyemail'] = 'Company Email (Invoice)';
$string['companyemail_desc'] = 'Support or billing email displayed in the invoice header (HTML & PDF).';
$string['companyphone'] = 'Company WhatsApp / Phone (Invoice)';
$string['companyphone_desc'] = 'WhatsApp or phone number displayed in the invoice header (HTML & PDF).';
$string['range_all'] = 'All Time';
$string['range_7d'] = 'Last 7 Days';
$string['range_30d'] = 'Last 1 Month (30 Days)';
$string['range_90d'] = 'Last 3 Months (90 Days)';
$string['range_ytd'] = 'This Year';
$string['range_custom'] = 'Custom Range';
$string['datefrom'] = 'From Date';
$string['dateto'] = 'To Date';
