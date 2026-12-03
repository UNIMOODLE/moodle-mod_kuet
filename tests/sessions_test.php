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

// Project implemented by the "Recovery, Transformation and Resilience Plan.
// Funded by the European Union - Next GenerationEU".
//
// Produced by the UNIMOODLE University Group: Universities of
// Valladolid, Complutense de Madrid, UPV/EHU, León, Salamanca,
// Illes Balears, Valencia, Rey Juan Carlos, La Laguna, Zaragoza, Málaga,
// Córdoba, Extremadura, Vigo, Las Palmas de Gran Canaria y Burgos..

/**
 * Sessions test
 *
 * @package    mod_kuet
 * @copyright  2023 Proyecto UNIMOODLE {@link https://unimoodle.github.io}
 * @author     UNIMOODLE Group (Coordinator) <direccion.area.estrategia.digital@uva.es>
 * @author     3IPUNT <contacte@tresipunt.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_kuet;

use core\invalid_persistent_exception;
use mod_kuet\models\questions;
use mod_kuet\models\sessions;
use mod_kuet\persistents\kuet_sessions;

/**
 * Sessions test class
 *
 * @covers \mod_kuet\models\sessions
 */
final class sessions_test extends \advanced_testcase {
    /**
     * @var array session mockup
     */
    public array $sessionmock = [
        'name' => 'Session Test',
        'kuetid' => 0,
        'anonymousanswer' => 0,
        'sessionmode' => sessions::PODIUM_MANUAL,
        'sgrade' => 0,
        'countdown' => 0,
        'showgraderanking' => 0,
        'randomquestions' => 0,
        'randomanswers' => 0,
        'showfeedback' => 0,
        'showfinalgrade' => 0,
        'startdate' => 1680534000,
        'enddate' => 1683133200,
        'automaticstart' => 0,
        'timemode' => 0,
        'sessiontime' => 0,
        'questiontime' => 10,
        'groupings' => 0,
        'status' => 1,
        'sessionid' => 0,
        'submitbutton' => 0,
    ];
    /**
     * @var sessions
     */
    public sessions $sessions;

    /**
     * Save session test
     *
     * @return bool
     * @throws invalid_persistent_exception
     * @throws \coding_exception
     */
    public function test_save_session(): void {
        $this->resetAfterTest(true);
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $this->sessionmock['kuetid'] = $kuet->id;

        $generator = $this->getDataGenerator()->get_plugin_generator('mod_kuet');
        $createdsid = $generator->create_session($kuet, (object) $this->sessionmock);
        $this->assertIsInt($createdsid);
        $this->assertNotFalse($createdsid);
    }

    /**
     * The shared session description identifies winner-normalised podium grading only when active.
     *
     * @return void
     */
    public function test_session_config_podium_first_place(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $this->sessionmock['sgrade'] = 1;
        $this->sessionmock['podiumfirst100'] = 1;
        $generator = self::getDataGenerator()->get_plugin_generator('mod_kuet');
        $sid = $generator->create_session($kuet, (object) $this->sessionmock);
        $session = new kuet_sessions($sid);

        foreach (
            [
            [sessions::PODIUM_MANUAL, 1, 1, get_string('yes') . ' (' . get_string('podium100label', 'mod_kuet') . ')'],
            [sessions::PODIUM_PROGRAMMED, 1, 1, get_string('yes') . ' (' . get_string('podium100label', 'mod_kuet') . ')'],
            [sessions::PODIUM_MANUAL, 1, 0, get_string('yes')],
            [sessions::PODIUM_MANUAL, 0, 1, get_string('no')],
            [sessions::RACE_MANUAL, 1, 1, get_string('yes')],
            ] as [$mode, $graded, $first100, $expected]
        ) {
            $session->set('sessionmode', $mode);
            $session->set('sgrade', $graded);
            $session->set('podiumfirst100', $first100);
            $session->update();
            $config = sessions::get_session_config($sid, $kuet->cmid);
            $gradeconfig = array_values(array_filter($config, static function ($item) {
                return $item['configname'] === get_string('sgrade', 'mod_kuet');
            }));
            $this->assertCount(1, $gradeconfig);
            $this->assertSame($expected, $gradeconfig[0]['configvalue']);
        }
    }

    /**
     * Delete session test
     *
     * @return bool
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws invalid_persistent_exception
     */
    public function test_delete_session(): bool {
        $this->resetAfterTest(true);
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_kuet');
        $generator->create_session($kuet, (object) $this->sessionmock);
        $this->sessions = new sessions($kuet, $kuet->cmid);
        $list = $this->sessions->get_list();
        $first = reset($list);
        $first::delete_session($first->get('id'));
        $this->sessions->set_list();
        $newlist = $this->sessions->get_list();
        $this->assertCount(0, $newlist);
        return true;
    }

    /**
     * Duplicate session test
     *
     * @return bool
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws invalid_persistent_exception
     */
    public function test_duplicate_session(): bool {
        $this->resetAfterTest(true);
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_kuet');
        $generator->create_session($kuet, (object) $this->sessionmock);
        $this->sessions = new sessions($kuet, $kuet->cmid);
        $list = $this->sessions->get_list();
        $first = reset($list);
        $first::duplicate_session($first->get('id'));
        $this->sessions->set_list();
        $newlist = $this->sessions->get_list();
        $this->assertCount(2, $newlist);
        return true;
    }

    /**
     * Test session
     *
     * @return void
     * @throws \coding_exception
     */
    public function test_session(): void {
        $this->resetAfterTest(true);
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $this->sessions = new sessions($kuet, $kuet->cmid);
        $this->sessionmock['kuetid'] = $kuet->id;
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_kuet');
        $createdsid = $generator->create_session($kuet, (object) $this->sessionmock);
        $expecteds = kuet_sessions::get_record(['kuetid' => $kuet->id]);
        $this->assertSame($expecteds->get('id'), $createdsid);
        $list = $this->sessions->get_list();
        $this->assertIsArray($list);
        $this->assertCount(1, $list);
        $first = reset($list);
        $this->assertIsObject($first);
        $this->assertSame('Session Test', $first->get('name'));
        $this->assertSame((int)$kuet->id, (int)$first->get('kuetid'));
        $session = new kuet_sessions($first->get('id'));
        $this->assertObjectEquals($session, $first);
    }

    /**
     * Breakdown responses for race test
     *
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     * @throws invalid_persistent_exception
     */
    public function test_breakdown_responses_for_race(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'teacher');
        self::setUser($teacher);
        $this->sessionmock['kuetid'] = $kuet->id;
        $generator = self::getDataGenerator()->get_plugin_generator('mod_kuet');
        $sid = $generator->create_session($kuet, (object) $this->sessionmock);

        // Three questions, so that the position of each one within the session is visible.
        $questiongenerator = self::getDataGenerator()->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category();
        $toadd = [];
        for ($i = 0; $i < 3; $i++) {
            $question = $questiongenerator->create_question(questions::TRUE_FALSE, null, ['category' => $category->id]);
            $toadd[] = [
                'questionid' => $question->id,
                'sessionid' => $sid,
                'kuetid' => $kuet->id,
                'qtype' => questions::TRUE_FALSE,
            ];
        }
        $generator->add_questions_to_session($toadd);

        // The breakdown only reads the id of every result row.
        $student = self::getDataGenerator()->create_and_enrol($course);
        $userresults = [(object) ['id' => $student->id]];

        $breakdown = sessions::breakdown_responses_for_race($userresults, $sid, $kuet->cmid, $kuet->id);

        $this->assertCount(3, $breakdown);
        // The questionnum field is the position of the question in the session, 1 to 3, never the id
        // of its record: from Moodle 5.2 persistent::get_records() keys the instances it returns
        // by record id (MDL-79574) instead of numbering them from zero.
        $this->assertSame([1, 2, 3], array_column($breakdown, 'questionnum'));
        foreach ($breakdown as $questiondata) {
            $this->assertCount(1, $questiondata->studentsresponse);
            $this->assertEquals($student->id, $questiondata->studentsresponse[0]->userid);
            $this->assertSame('noresponse', $questiondata->studentsresponse[0]->responseclass);
        }
    }

    /**
     * Breakdown responses for race on group mode test
     *
     * @return void
     */
    public function test_breakdown_responses_for_race_groups(): void {
        // 3IP.
    }

    /**
     * Get provisional rankings test
     *
     * @return void
     */
    public function test_get_provisional_ranking(): void {
        $this->resetAfterTest(true);
        // Create session.
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $student1 = self::getDataGenerator()->create_and_enrol($course);
        $student2 = self::getDataGenerator()->create_and_enrol($course);
        $student3 = self::getDataGenerator()->create_and_enrol($course);
        $student4 = self::getDataGenerator()->create_and_enrol($course);
    }

    /**
     * Get individual provisional ranking test
     *
     * @return void
     */
    public function test_get_provisional_ranking_individual(): void {
        // 3IP.
    }

    /**
     *  Get group provisional ranking test
     *
     * @return void
     */
    public function test_get_provisional_ranking_group(): void {
        // 3IP.
    }

    /**
     * Get final ranking test
     *
     * @return void
     */
    public function test_get_final_ranking(): void {
        // 3IP.
    }

    /**
     * Multiple active enrolments must not duplicate a participant in results or reports.
     */
    public function test_rankings_and_reports_count_multiple_enrolments_once(): void {
        global $DB;

        $this->resetAfterTest(true);
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $kuet = $generator->create_module('kuet', ['course' => $course->id]);
        $first = $generator->create_and_enrol($course);
        $generator->create_and_enrol($course);
        $plugin = enrol_get_plugin('self');
        $instanceid = $plugin->add_instance($course);
        $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
        $plugin->enrol_user($instance, $first->id);
        self::setAdminUser();
        $this->sessionmock['kuetid'] = $kuet->id;
        $kuetgenerator = $generator->get_plugin_generator('mod_kuet');
        $sid = $kuetgenerator->create_session($kuet, (object) $this->sessionmock);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category();
        $question = $questiongenerator->create_question(questions::TRUE_FALSE, null, ['category' => $category->id]);
        $kuetgenerator->add_questions_to_session([
            ['questionid' => $question->id, 'sessionid' => $sid, 'kuetid' => $kuet->id, 'qtype' => questions::TRUE_FALSE],
        ]);
        $kid = \mod_kuet\persistents\kuet_questions::get_record([
            'questionid' => $question->id, 'sessionid' => $sid, 'kuetid' => $kuet->id,
        ])->get('id');
        $results = sessions::get_session_results($sid, $kuet->cmid);
        $this->assertCount(2, $results);
        $this->assertCount(1, array_filter($results, static fn($result) => (int) $result->userid === (int) $first->id));
        $this->assertCount(2, sessions::get_provisional_ranking($sid, $kuet->cmid, $kid));
        $this->assertCount(2, sessions::get_final_ranking($sid, $kuet->cmid));
        $report = \mod_kuet\helpers\reports::get_session_report($kuet->id, $kuet->cmid, $sid);
        $this->assertCount(2, $report->rankingusers);
        $this->assertSame(2, $report->sessionquestions[0]->noresponse);
        $questionreport = \mod_kuet\helpers\reports::get_question_report($kuet->cmid, $sid, $kid);
        $this->assertSame(2, $questionreport->numusers);
        $this->assertCount(2, $questionreport->questionranking);
    }

    /**
     * Anonymous rankings reveal only the current participant's identity.
     */
    public function test_anonymous_individual_rankings_show_only_the_current_user(): void {
        global $PAGE;

        $this->resetAfterTest(true);
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $first = self::getDataGenerator()->create_and_enrol($course, 'student', ['picture' => 1]);
        $second = self::getDataGenerator()->create_and_enrol($course, 'student', ['picture' => 1]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $this->sessionmock['anonymousanswer'] = 1;
        $generator = self::getDataGenerator()->get_plugin_generator('mod_kuet');
        $sid = $generator->create_session($kuet, (object) $this->sessionmock);

        foreach ([$first, $second, $teacher] as $viewer) {
            self::setUser($viewer);
            $generic = $PAGE->get_renderer('core')->image_url('u/f1')->out(false);
            foreach (
                [sessions::get_provisional_ranking($sid, $kuet->cmid, 0),
                    sessions::get_final_ranking($sid, $kuet->cmid)] as $ranking
            ) {
                $this->assertCount(2, $ranking);
                $names = array_column($ranking, 'userfullname');
                $this->assertSame($viewer->id === $teacher->id ? 2 : 1, count(array_filter(
                    $names,
                    static fn($name) => $name === '**********'
                )));
                foreach ($ranking as $entry) {
                    if ($entry->userfullname === '**********') {
                        $this->assertSame($generic, $entry->userimageurl);
                    } else {
                        $this->assertSame($viewer->firstname . ' ' . $viewer->lastname, $entry->userfullname);
                        $this->assertNotSame($generic, $entry->userimageurl);
                    }
                }
            }
        }
    }

    /**
     * Each participant sees their own group, including in the podium payload.
     */
    public function test_anonymous_group_rankings_show_the_current_group(): void {
        global $PAGE;

        $this->resetAfterTest(true);
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $kuet = $generator->create_module('kuet', ['course' => $course->id]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $first = $generator->create_and_enrol($course, 'student', ['picture' => 1]);
        $teammate = $generator->create_and_enrol($course, 'student', ['picture' => 1]);
        $second = $generator->create_and_enrol($course, 'student', ['picture' => 1]);
        $grouping = $generator->create_grouping(['courseid' => $course->id]);
        $group1 = $generator->create_group(['courseid' => $course->id]);
        $group2 = $generator->create_group(['courseid' => $course->id]);
        foreach ([$group1, $group2] as $group) {
            $generator->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $group->id]);
        }
        foreach ([$first, $teammate, $teacher] as $member) {
            $generator->create_group_member(['groupid' => $group1->id, 'userid' => $member->id]);
        }
        $generator->create_group_member(['groupid' => $group2->id, 'userid' => $second->id]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $this->sessionmock['anonymousanswer'] = 1;
        $this->sessionmock['groupings'] = $grouping->id;
        $sid = $generator->get_plugin_generator('mod_kuet')->create_session($kuet, (object) $this->sessionmock);
        // Existing installations may already have the old root-relative paths cached.
        $cache = \cache::make('mod_kuet', 'groupimages');
        $cache->set('groupid_' . $group1->id . '_sid_' . $sid, '/mod/kuet/pix/pattern_01.png');

        foreach ([$first, $teammate, $second, $teacher] as $viewer) {
            self::setUser($viewer);
            $generic = $PAGE->get_renderer('core')->image_url('u/f1')->out(false);
            $provisional = \mod_kuet\external\getprovisionalranking_external::getprovisionalranking($sid, $kuet->cmid, 0);
            $this->assertTrue($provisional['groupmode']);
            $final = \mod_kuet\external\getfinalranking_external::getfinalranking($sid, $kuet->cmid);
            $finalnames = [$final['firstuserfullname'], $final['seconduserfullname']];
            $finalimages = [$final['firstuserimageurl'], $final['seconduserimageurl']];
            $provisionalnames = array_column($provisional['provisionalranking'], 'userfullname');
            $provisionalimages = array_column($provisional['provisionalranking'], 'userimageurl');
            foreach ([[$provisionalnames, $provisionalimages], [$finalnames, $finalimages]] as [$names, $images]) {
                $this->assertSame($viewer->id === $teacher->id ? 2 : 1, count(array_keys($names, '**********', true)));
                $this->assertSame($generic, $images[array_search('**********', $names, true)]);
                if ($viewer->id !== $teacher->id) {
                    $own = array_search($viewer->id === $second->id ? $group2->name : $group1->name, $names, true);
                    $this->assertNotFalse($own);
                    $pattern = $viewer->id === $second->id ? 'pattern_02.png' : 'pattern_01.png';
                    $this->assertSame((new \moodle_url('/mod/kuet/pix/' . $pattern))->out(false), $images[$own]);
                }
            }
        }
    }

    /**
     * The waiting room receives private identity separately from the anonymised socket identity.
     */
    public function test_anonymous_waiting_room_exports_own_identity(): void {
        global $PAGE;

        $this->resetAfterTest(true);
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $kuet = $generator->create_module('kuet', ['course' => $course->id]);
        $student = $generator->create_and_enrol($course, 'student', ['picture' => 1]);
        $grouping = $generator->create_grouping(['courseid' => $course->id]);
        $group = $generator->create_group(['courseid' => $course->id]);
        $generator->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $group->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $student->id]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $this->sessionmock['anonymousanswer'] = 1;
        $this->sessionmock['status'] = sessions::SESSION_STARTED;
        $kuetgenerator = $generator->get_plugin_generator('mod_kuet');
        $individualsid = $kuetgenerator->create_session($kuet, (object) $this->sessionmock);
        $this->sessionmock['groupings'] = $grouping->id;
        $groupsid = $kuetgenerator->create_session($kuet, (object) $this->sessionmock);
        self::setUser($student);
        $PAGE->set_url('/mod/kuet/session.php');
        $PAGE->set_context(\context_module::instance($kuet->cmid));
        $previousget = $_GET;
        try {
            $_GET['cmid'] = $kuet->cmid;
            $_GET['sid'] = $individualsid;
            $view = new \mod_kuet\output\views\student_session_view();
            $individual = $view->export_for_template($PAGE->get_renderer('core'));
            $this->assertSame('**********', $individual->userfullname);
            $this->assertEmpty($individual->userimage ?? '');
            $this->assertSame(fullname($student), $individual->ownname);
            $picture = new \user_picture($student);
            $picture->size = 1;
            $this->assertSame($picture->get_url($PAGE)->out(false), $individual->ownimage);

            $_GET['sid'] = $groupsid;
            $groupdata = $view->export_for_template($PAGE->get_renderer('core'));
            $this->assertSame('**********', $groupdata->groupname);
            $this->assertEmpty($groupdata->groupimage ?? '');
            $this->assertSame($group->name, $groupdata->ownname);
            $this->assertSame(\mod_kuet\api\groupmode::get_group_image($group, $groupsid), $groupdata->ownimage);
        } finally {
            $_GET = $previousget;
        }
    }

    /**
     * Ranking, race and question report labels follow the session's grouping mode.
     */
    public function test_group_mode_result_labels(): void {
        global $PAGE;

        $this->resetAfterTest(true);
        self::setAdminUser();
        $output = $PAGE->get_renderer('core');
        $teams = get_string('groups', 'mod_kuet');
        $students = get_string('students', 'mod_kuet');
        foreach (['mod_kuet/session/raceresults', 'mod_kuet/ranking/provisional'] as $template) {
            $html = $output->render_from_template($template, ['groupmode' => true]);
            $this->assertStringContainsString($teams, $html);
        }
        $html = $output->render_from_template('mod_kuet/session/raceresults', ['groupmode' => false]);
        $this->assertStringContainsString($students, $html);
        $html = $output->render_from_template('mod_kuet/reports/question', ['groupmode' => true, 'numgroups' => 3]);
        $this->assertStringContainsString(get_string('group_number', 'mod_kuet') . ': 3', $html);
    }

    /**
     * A participant who scored zero is shown a zero, not an empty box.
     *
     * Regression for KUET-036: the points of the podium and of the rest of the final
     * ranking were blanked with a truth test, so anyone on 0 - which is most of a class
     * after a hard question - reached the template as an empty string and got a pill
     * with the star and no number in it.
     *
     * @return void
     */
    public function test_the_final_ranking_shows_a_score_of_zero(): void {
        $this->resetAfterTest(true);
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $this->sessionmock['status'] = sessions::SESSION_ACTIVE;
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'teacher');
        $right = self::getDataGenerator()->create_and_enrol($course);
        $wrong = self::getDataGenerator()->create_and_enrol($course);

        self::setUser($teacher);
        $generator = self::getDataGenerator()->get_plugin_generator('mod_kuet');
        $sid = $generator->create_session($kuet, (object) $this->sessionmock);
        $questiongenerator = self::getDataGenerator()->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category();
        $question = $questiongenerator->create_question(questions::TRUE_FALSE, null, ['category' => $category->id]);
        $generator->add_questions_to_session([
            ['questionid' => $question->id, 'sessionid' => $sid, 'kuetid' => $kuet->id, 'qtype' => questions::TRUE_FALSE],
        ]);
        \mod_kuet\external\startsession_external::startsession($kuet->cmid, $sid);

        $definition = \question_bank::load_question($question->id);
        $kid = \mod_kuet\persistents\kuet_questions::get_record(
            ['questionid' => $question->id, 'sessionid' => $sid, 'kuetid' => $kuet->id, 'qtype' => questions::TRUE_FALSE]
        )->get('id');
        foreach ([[$right, $definition->trueanswerid], [$wrong, $definition->falseanswerid]] as [$user, $answerid]) {
            self::setUser($user);
            \mod_kuet\external\truefalse_external::truefalse(
                $answerid,
                $sid,
                $kuet->id,
                $kuet->cmid,
                $question->id,
                $kid,
                10,
                false
            );
        }

        self::setUser($teacher);
        $data = sessions::get_final_ranking_data($sid, $kuet->cmid);

        $this->assertNotSame('', $data['firstuserpoints'], 'The winner has no points.');
        $this->assertSame('0', $data['seconduserpoints'], 'A score of zero must reach the template as a zero.');
        // Nobody else took part, so the two places left on the podium stay empty.
        $this->assertSame('', $data['thirduserpoints']);
    }

    /**
     * End session test
     *
     * @return void
     * @throws \coding_exception
     * @throws \moodle_exception
     */
    public function test_export_endsession(): void {
        $this->resetAfterTest(true);
        // Create session.
        $course = self::getDataGenerator()->create_course();
        $kuet = self::getDataGenerator()->create_module('kuet', ['course' => $course->id]);
        $this->sessionmock['kuetid'] = $kuet->id;
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_kuet');
        $createdsid = $generator->create_session($kuet, (object) $this->sessionmock);

        $data = sessions::export_endsession($kuet->cmid, $createdsid);
        $this->assertIsObject($data);
        $this->assertTrue(property_exists($data, 'endsession'));
        $this->assertSame($data->endsession, true);
    }
}
