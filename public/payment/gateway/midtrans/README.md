# Midtrans Payment Gateway (`paygw_midtrans`)

Moodle 5.3+ payment gateway plugin for Midtrans Snap (IDR): QRIS, Virtual Accounts (BCA, BNI, BRI, Mandiri, Permata), GoPay, ShopeePay, Credit Card, and Retail.

## Setup
1. Enable **Midtrans** in *Site administration → Plugins → Payment gateways → Manage payment gateways*.
2. Configure **Merchant ID**, **Client Key**, **Server Key**, optional **Webhook Signature Key**, and **Environment** in your Payment Account.
3. Set Midtrans Payment Notification URL to `https://<your-domain>/payment/gateway/midtrans/webhook.php`.

## License
GNU GPL v3 or later.
