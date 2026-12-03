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
// Córdoba, Extremadura, Vigo, Las Palmas de Gran Canaria y Burgos.

/**
 * Get session resume API
 *
 * @package    mod_kuet
 * @copyright  2023 Proyecto UNIMOODLE {@link https://unimoodle.github.io}
 * @author     UNIMOODLE Group (Coordinator) <direccion.area.estrategia.digital@uva.es>
 * @author     3IPUNT <contacte@tresipunt.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_kuet\external;

use coding_exception;
use mod_kuet\helpers\modcontext;
use dml_exception;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use invalid_parameter_exception;
use mod_kuet\models\sessions;
use moodle_exception;



/**
 * Get session resume class
 */
class getsessionresume_external extends external_api {
    /**
     * Get session resume parameter validation
     *
     * @return external_function_parameters
     */
    public static function getsessionresume_parameters(): external_function_parameters {
        return new external_function_parameters(
            [
                'sid' => new external_value(PARAM_INT, 'sessionid id'),
                'cmid' => new external_value(PARAM_INT, 'course module id'),
            ]
        );
    }

    /**
     * Get session resume
     *
     * @param int $sid
     * @param int $cmid
     * @return array
     * @throws dml_exception
     * @throws moodle_exception
     * @throws coding_exception
     * @throws invalid_parameter_exception
     */
    public static function getsessionresume(int $sid, int $cmid): array {
        self::validate_parameters(
            self::getsessionresume_parameters(),
            ['sid' => $sid, 'cmid' => $cmid]
        );

        $context = modcontext::from_cmid($cmid);
        self::validate_context($context);
        require_capability('mod/kuet:managesessions', $context);
        modcontext::require_session_in_cm($sid, $cmid);
        return ['config' => sessions::get_session_config($sid, $cmid)];
    }

    /**
     * Get session resume return
     *
     * @return external_single_structure
     */
    public static function getsessionresume_returns(): external_single_structure {
        return new external_single_structure([
            'config' => new external_multiple_structure(
                new external_single_structure(
                    [
                        'iconconfig'   => new external_value(PARAM_RAW, 'Name of icon'),
                        'configname' => new external_value(PARAM_RAW, 'Num of config'),
                        'configvalue' => new external_value(PARAM_RAW, 'HTML for config value'),
                        'grouperror' => new external_value(PARAM_TEXT, 'Grouping validation error', VALUE_OPTIONAL),
                    ],
                    ''
                ),
                ''
            ),
        ]);
    }
}
