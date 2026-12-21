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
 * PHPUnit tests for enrol_payid stacking renewals and suspend-on-expiry.
 *
 * @package    enrol_payid
 * @category   test
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_payid;

/**
 * Tests timed enrolment, extend/stacking renewal, and reactivation from suspended state.
 */
final class enrol_stacking_test extends \advanced_testcase {

    /**
     * Test initial enrolment, stacking duration extension, and suspend/reactivate flow.
     */
    public function test_enrol_extend_and_suspend(): void {
        global $DB;
        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();

        /** @var \enrol_payid_plugin $plugin */
        $plugin = enrol_get_plugin('payid');
        $this->assertNotNull($plugin);

        // 1. First enrolment for 30 days.
        $res1 = $plugin->enrol_or_extend_user((int)$course->id, (int)$user->id, 30 * DAYSECS);
        $this->assertEquals('enrol', $res1['action']);
        $this->assertGreaterThan(time() + 29 * DAYSECS, $res1['timeend']);

        // 2. Repurchase/extend by another 30 days -> must stack on top of existing timeend.
        $res2 = $plugin->enrol_or_extend_user((int)$course->id, (int)$user->id, 30 * DAYSECS);
        $this->assertEquals('extend', $res2['action']);
        $this->assertEquals($res1['timeend'] + 30 * DAYSECS, $res2['timeend']);

        // 3. Suspend and reactivate via renewal.
        $this->assertTrue($plugin->suspend_user_course((int)$course->id, (int)$user->id));
        $ue = $DB->get_record('user_enrolments', ['enrolid' => $res1['enrolid'], 'userid' => $user->id], '*', MUST_EXIST);
        $this->assertEquals(ENROL_USER_SUSPENDED, (int)$ue->status);

        $plugin->enrol_or_extend_user((int)$course->id, (int)$user->id, 15 * DAYSECS);
        $ue2 = $DB->get_record('user_enrolments', ['enrolid' => $res1['enrolid'], 'userid' => $user->id], '*', MUST_EXIST);
        $this->assertEquals(ENROL_USER_ACTIVE, (int)$ue2->status);
    }
}
