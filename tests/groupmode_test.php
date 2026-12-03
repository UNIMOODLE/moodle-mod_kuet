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
 * Tests for grouping membership lookups.
 *
 * @package    mod_kuet
 * @copyright  2026 UNIMOODLE
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_kuet;

use mod_kuet\api\groupmode;
use mod_kuet\models\sessions;
use mod_kuet\persistents\kuet_sessions;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/session_fixture_trait.php');

/**
 * Tests for grouping membership lookups.
 *
 * @covers \mod_kuet\api\groupmode
 */
final class groupmode_test extends \advanced_testcase {
    use session_fixture_trait;

    /**
     * A user in two groups must not hide either group or generate database warnings.
     */
    public function test_overlapping_group_memberships(): void {
        $this->resetAfterTest(true);
        self::setAdminUser();
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $grouping = $generator->create_grouping(['courseid' => $course->id]);
        $group1 = $generator->create_group(['courseid' => $course->id, 'name' => 'First team']);
        $group2 = $generator->create_group(['courseid' => $course->id, 'name' => 'Second team']);
        $shared = $generator->create_and_enrol($course);
        $first = $generator->create_and_enrol($course);
        $second = $generator->create_and_enrol($course);
        foreach ([$group1, $group2] as $group) {
            $generator->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $group->id]);
            $generator->create_group_member(['groupid' => $group->id, 'userid' => $shared->id]);
        }
        $generator->create_group_member(['groupid' => $group1->id, 'userid' => $first->id]);
        $generator->create_group_member(['groupid' => $group2->id, 'userid' => $second->id]);

        $groups = groupmode::get_grouping_groups($grouping->id);
        $this->assertEqualsCanonicalizing([$group1->id, $group2->id], array_column($groups, 'id'));
        $this->assertEqualsCanonicalizing(['First team', 'Second team'], groupmode::get_grouping_groups_name($grouping->id));
        $this->assertEqualsCanonicalizing(
            [$shared->id, $first->id, $second->id],
            groupmode::get_grouping_userids($grouping->id)
        );
        $this->assertCount(3, groupmode::get_grouping_users($grouping->id));
        $this->assertEqualsCanonicalizing(
            [$shared->id, $first->id],
            groupmode::get_grouping_group_members_by_userid($grouping->id, $first->id)
        );
        $members = groupmode::get_grouping_group_members($grouping->id);
        $sharedmembers = array_values(array_filter($members, static fn($member) => $member->id == $shared->id));
        $this->assertCount(2, $sharedmembers);
        $this->assertEqualsCanonicalizing([$group1->id, $group2->id], array_column($sharedmembers, 'groupid'));
        $this->assertDebuggingNotCalled();
    }

    /**
     * An ambiguous grouping cannot be finalised or started, including automatically.
     */
    public function test_ambiguous_grouping_blocks_session(): void {
        $this->resetAfterTest(true);
        self::setAdminUser();
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $kuet = $generator->create_module('kuet', ['course' => $course->id]);
        $grouping = $generator->create_grouping(['courseid' => $course->id]);
        $student = $generator->create_and_enrol($course);
        $groups = [];
        for ($i = 0; $i < 2; $i++) {
            $group = $generator->create_group(['courseid' => $course->id]);
            $generator->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $group->id]);
            $generator->create_group_member(['groupid' => $group->id, 'userid' => $student->id]);
            $groups[] = $group;
        }
        $fixture = $this->session_fixture([
            'kuetid' => $kuet->id,
            'groupings' => $grouping->id,
            'status' => sessions::SESSION_CREATING,
        ]);
        $sid = $generator->get_plugin_generator('mod_kuet')->create_session($kuet, (object) $fixture);
        $config = \mod_kuet\models\sessions::get_session_config($sid, $kuet->cmid);
        $groupconfig = array_values(array_filter($config, static fn($item) => $item['iconconfig'] === 'groups'))[0];
        $this->assertStringContainsString($student->username, $groupconfig['grouperror']);
        global $PAGE;
        $html = $PAGE->get_renderer('core')->render_from_template('mod_kuet/session/sessionresume', ['config' => $config]);
        $this->assertStringContainsString('text-danger', $html);
        $this->assertStringContainsString($student->username, $html);
        $html = $PAGE->get_renderer('core')->render_from_template('mod_kuet/createsession/step_3', [
            'config' => $config,
            'invalidgrouping' => true,
        ]);
        $this->assertStringContainsString('data-invalid-grouping="1"', $html);
        $this->assertStringContainsString('aria-disabled="true"', $html);
        foreach (['mark_session_active', 'mark_session_started'] as $method) {
            try {
                kuet_sessions::$method($sid);
                $this->fail('An ambiguous grouping must not change the session status.');
            } catch (\moodle_exception $exception) {
                $this->assertSame('session_grouping_invalid', $exception->errorcode);
            }
            $this->assertSame(sessions::SESSION_CREATING, (new kuet_sessions($sid))->get('status'));
        }
        foreach (['activesession', 'startsession'] as $method) {
            try {
                if ($method === 'activesession') {
                    \mod_kuet\external\activesession_external::activesession($kuet->cmid, $sid);
                } else {
                    \mod_kuet\external\startsession_external::startsession($kuet->cmid, $sid);
                }
                $this->fail('The external service must reject an ambiguous grouping.');
            } catch (\moodle_exception $exception) {
                $this->assertSame('session_grouping_invalid', $exception->errorcode);
            }
        }

        $session = new kuet_sessions($sid);
        $session->set('status', sessions::SESSION_ACTIVE);
        $session->set('automaticstart', 1);
        $session->set('sessionmode', sessions::PODIUM_PROGRAMMED);
        $session->set('startdate', time() - 60);
        $session->set('enddate', time() + 600);
        $session->update();
        ob_start();
        try {
            (new \mod_kuet\task\active_session_management())->execute();
        } finally {
            ob_end_clean();
        }
        $this->assertSame(sessions::SESSION_ACTIVE, (new kuet_sessions($sid))->get('status'));

        groups_remove_member($groups[1]->id, $student->id);
        $this->assertSame('', groupmode::get_grouping_validation_error($grouping->id));
        kuet_sessions::mark_session_started($sid);
        $this->assertSame(sessions::SESSION_STARTED, (new kuet_sessions($sid))->get('status'));
    }
}
