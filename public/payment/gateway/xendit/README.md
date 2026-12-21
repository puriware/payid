# Xendit Payment Gateway (`paygw_xendit`)

Moodle 5.3+ payment gateway plugin for Xendit XenInvoice v2 (IDR): QRIS, Virtual Accounts (BCA, Mandiri, BNI, BRI, BSI, Permata), OVO, DANA, ShopeePay, Credit Card, and Retail.

## Setup
1. Enable **Xendit** in *Manage payment gateways*.
2. Configure **Environment**, **Secret API Key**, and **Webhook Verification Token (`x-callback-token`)** in your Payment Account.
3. Set Xendit *Invoices paid* webhook URL to `https://<your-domain>/payment/gateway/xendit/webhook.php`.

## License
GNU GPL v3 or later.
