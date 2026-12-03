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
 * Kuet Observers
 *
 * @package    mod_kuet
 * @copyright  2023 Proyecto UNIMOODLE {@link https://unimoodle.github.io}
 * @author     UNIMOODLE Group (Coordinator) <direccion.area.estrategia.digital@uva.es>
 * @author     3IPUNT <contacte@tresipunt.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_kuet;

use coding_exception;
use context_module;
use core\invalid_persistent_exception;
use dml_exception;
use mod_kuet\api\grade;
use mod_kuet\event\session_ended;
use mod_kuet\models\sessions;
use mod_kuet\persistents\kuet_sessions;
use mod_kuet\persistents\kuet_sessions_grades;
use moodle_exception;

/**
 * Kuet observers class
 */
class observer {
    /**
     * Kuet session ended
     * Before calculate and save session grade, check:
     * - mod_kuet->grademethod != 0
     * - session is gradeable too.
     *
     * @param session_ended $event The event.
     * @return void
     * @throws coding_exception
     * @throws dml_exception
     * @throws invalid_persistent_exception
     * @throws moodle_exception
     */
    public static function session_ended(session_ended $event): void {

        global $PAGE;

        $data = $event->get_data();
        $context = context_module::instance((int) $data['contextinstanceid']);
        $PAGE->set_context($context);
        $kuet = \mod_kuet\persistents\kuet::get_kuet_from_cmid((int) $data['contextinstanceid']);
        if (!$kuet || (int)$kuet->get('grademethod') === grade::MOD_OPTION_NO_GRADE) {
            return;
        }
        $session = kuet_sessions::get_record(['id' => $data['objectid']]);
        if (!$session || (int)$session->get('sgrade') === sessions::GM_DISABLED) {
            return;
        }
        $grouping = is_null($session->get('groupings')) ? 0 : (int) $session->get('groupings');
        $relativepodium = grade::uses_podium_winner($session);
        $participants = self::get_course_students($data, $grouping);
        foreach ($participants as $participant) {
            if (is_null($participant->{'id'})) {
                continue;
            }
            $params = [
                'kuet' => $kuet->get('id'),
                'session' => $data['objectid'],
                'userid' => $participant->{'id'},
            ];
            // If attendance is not mandatory and the user did not attend, the
            // session must not count for them: drop any stored session grade and
            // let the recalculation exclude it from the activity grade
            // (KUETEDUCAM-72).
            if (!grade::session_counts_for_user($participant->{'id'}, $data['objectid'], $kuet->get('id'))) {
                $jgrade = kuet_sessions_grades::get_record($params);
                if ($jgrade) {
                    $jgrade->delete();
                }
                grade::recalculate_mod_mark_by_userid($participant->{'id'}, $kuet->get('id'));
                continue;
            }
            // Get session grade normalised to the activity's per-session max (KUETEDUCAM-67).
            $sessiongrade = $relativepodium ? 0.0 :
                grade::get_normalized_session_grade($participant->{'id'}, $data['objectid'], $kuet->get('id'));
             // Save grade on db.
            $jgrade = kuet_sessions_grades::get_record($params);
            if (!$jgrade) {
                $params['grade'] = $sessiongrade;
                $jsg = new kuet_sessions_grades(0, (object) $params);
                $jsg->create();
            } else {
                $jgrade->set('grade', $sessiongrade);
                $jgrade->update();
            }
            if (!$relativepodium) {
                grade::recalculate_mod_mark_by_userid($participant->{'id'}, $kuet->get('id'));
            }
        }
        if ($relativepodium) {
            grade::recalculate_session_participants((int) $data['objectid'], (int) $kuet->get('id'));
        }
    }

    /**
     * Get course students
     *
     * @param array $data
     * @param int $grouping
     * @return array
     * @throws moodle_exception
     * @throws coding_exception
     */
    private static function get_course_students(array $data, int $grouping = 0): array {
        // Check if userid is teacher or student.
        $students = [(object) ['id' => $data['userid']]];
        $context = context_module::instance($data['contextinstanceid']);
        $isteacher = has_capability('mod/kuet:startsession', $context, $data['userid']);
        if ($isteacher) {
            $students = kuet::get_students($data['contextinstanceid'], $grouping);
        }
        return $students;
    }
}
