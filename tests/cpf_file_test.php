<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace enrol_conditional;

use enrol_conditional_plugin;
use enrolcond_userfile\condition;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/enrol/conditional/lib.php');

/**
 * Regression for authorisations imported before the account exists, on Moodle 5.1.
 *
 * @package enrol_conditional
 * @copyright 2026 Moodle 5.1 adaptation contributors
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(enrol_conditional_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(condition::class)]
final class cpf_file_test extends \advanced_testcase {
    /**
     * Import over 3,000 authorisations, then create an authorised account and an outsider.
     */
    public function test_future_account_large_csv_and_course_isolation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        \core\plugininfo\enrol::enable_plugin('conditional', true);
        $plugin = enrol_get_plugin('conditional');
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $future = '01234567890';
        $this->assertFalse($DB->record_exists('user', ['username' => $future]));
        $lines = ['username', $future];
        for ($i = 1; $i <= 3500; $i++) {
            $lines[] = sprintf('%011d', 70000000000 + $i);
        }
        $lines[] = $future;
        $content = "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
        $fileid = 123456;
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => condition::COMPONENT,
            'filearea' => condition::FILEAREA,
            'itemid' => $fileid,
            'filepath' => '/',
            'filename' => 'autorizados.csv',
            'userid' => (int) $GLOBALS['USER']->id,
        ], $content);
        $parsed = \local_enrolconditions\local\usernames::parse_csv($content);
        $this->assertCount(3501, $parsed);
        $this->assertSame($future, $parsed[0]);
        $this->assertFalse($DB->record_exists('user', ['username' => $future]));
        $config = ['fileid' => $fileid, 'filename' => 'autorizados.csv',
            'userid' => (int) $GLOBALS['USER']->id, 'count' => count($parsed)];
        $tree = json_encode(['op' => 'and', 'children' => [['type' => 'userfile', 'config' => $config]]]);
        $id = $plugin->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
            'customtext2' => $tree,
        ]);
        $instance = $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
        $allowed = $this->getDataGenerator()->create_user(['username' => $future]);
        $outsider = $this->getDataGenerator()->create_user(['username' => '01234567891']);
        $this->assertFalse(is_enrolled($context, $allowed));
        $this->setUser($allowed);
        $this->assertTrue($plugin->can_self_enrol($instance));
        $plugin->enrol_conditional($instance, (object) []);
        $this->assertTrue(is_enrolled($context, $allowed));
        $this->setUser($outsider);
        $this->assertNotSame(true, $plugin->can_self_enrol($instance));
        try {
            $plugin->enrol_conditional($instance, (object) []);
            $this->fail('Unlisted username must not enrol');
        } catch (\moodle_exception $e) {
            $this->assertSame('conditionsnotmetshort', $e->errorcode);
        }
        $this->assertFalse(is_enrolled($context, $outsider));
        $othercourse = $this->getDataGenerator()->create_course();
        $this->expectException(\moodle_exception::class);
        (new condition())->is_met((int) $allowed->id, (object) ['courseid' => $othercourse->id], $config);
    }
}
