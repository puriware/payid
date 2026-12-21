# PayID Commerce Enrolment (`enrol_payid`)

Timed course and multi-course bundle enrolment plugin for Moodle 5.3+.

## Features
- Timed enrolments with default **Suspend on expiry** (preserving grades and learner progress).
- **Extend / Stacking renewals** when learners repurchase or redeem another voucher.
- Inline course purchase options & voucher redemption box on `/enrol/index.php`.
- Automated expiration scheduled task (`\enrol_payid\task\process_expirations`).
- Full English (`en`) and Indonesian (`id`) language packs.

## Requirements
- Moodle 5.3+ & PHP 8.3+
- Recommended companion plugin: `local_payid`

## License
GNU GPL v3 or later.
