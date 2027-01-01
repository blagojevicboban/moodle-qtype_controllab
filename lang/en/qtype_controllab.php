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
 * Strings for component 'qtype_controllab', language 'en'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab Tutor hints';
$string['aihints_desc'] = 'Allow students to ask Lab Tutor for progressive hints on this question';
$string['aihints_help'] = 'When enabled and the optional Lab Tutor plugin (local_labtutor) is active on the site, students may ask for progressive hints without seeing the solution.';
$string['blocks_used'] = 'Blocks in the model: {$a}.';
$string['builder_addcheck'] = 'Add check';
$string['builder_checktype'] = 'Check type';
$string['builder_label'] = 'Label (optional)';
$string['builder_nochecks'] = 'No checks yet. Choose a check type above and click Add check.';
$string['builder_remove'] = 'Remove';
$string['builder_testchecks'] = 'Test checks';
$string['builder_title'] = 'Visual model editor and check builder';
$string['builder_weight'] = 'Weight';
$string['check_characteristic'] = 'Transducer characteristic';
$string['check_classify'] = 'System classification';
$string['check_fail'] = 'Failed';
$string['check_fault_id'] = 'Fault diagnosis';
$string['check_pass'] = 'Passed';
$string['check_servo_target'] = 'Servo target position/speed';
$string['check_stable'] = 'Stability';
$string['check_step_response'] = 'Step response';
$string['check_topology'] = 'Block diagram topology';
$string['check_tune'] = 'Controller tuning';
$string['check_wiring'] = 'Measuring-chain wiring';
$string['checks'] = 'Checks (JSON)';
$string['checks_help'] = 'A JSON array of weighted checks evaluated on the server. Supported check types: "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target", and "wiring".';
$string['controllabheader'] = 'ControlLab model';
$string['error_answer_size'] = 'The answer is too large.';
$string['error_checks'] = 'The checks are not valid: {$a}';
$string['error_program'] = 'The model is not valid: {$a}';
$string['noresponse'] = 'No model submitted';
$string['pleasewriteprogram'] = 'Please set up the control system.';
$string['pluginname'] = 'ControlLab control system';
$string['pluginname_help'] = 'The student builds, completes or classifies a control system: a block diagram, the parameters of a regulator, or the system classification. The server verifies and grades the response by checks.';
$string['pluginnameadding'] = 'Adding a ControlLab control system question';
$string['pluginnameediting'] = 'Editing a ControlLab control system question';
$string['pluginnamesummary'] = 'A control systems question graded on the server by topology, classification and step-response simulation checks.';
$string['privacy:metadata'] = 'The ControlLab question type does not store any personal data beyond the core question engine of Moodle.';
$string['showmonitor'] = 'Show the oscilloscope';
$string['showmonitor_help'] = 'Students see the oscilloscope with the response while they work.';
$string['startprogram'] = 'Starting model (JSON)';
$string['startprogram_help'] = 'The controllab-v1 model the student starts from. Use it to give a partial system or to lock parts.';
$string['summary'] = '{$a->blocks} blocks, score {$a->percent}%';
