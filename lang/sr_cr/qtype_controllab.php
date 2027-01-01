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
 * Strings for component 'qtype_controllab', language 'sr_cr'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab Tutor наговештаји';
$string['aihints_desc'] = 'Дозволи ученицима да траже постепене наговештаје од Lab Tutor-а на овом питању';
$string['aihints_help'] = 'Када је укључено и опциони додатак Lab Tutor (local_labtutor) је активан на сајту, ученици могу тражити постепене наговештаје без готовог решења.';
$string['blocks_used'] = 'Блокова у моделу: {$a}.';
$string['builder_addcheck'] = 'Додај проверу';
$string['builder_checktype'] = 'Тип провере';
$string['builder_label'] = 'Назив (опционо)';
$string['builder_nochecks'] = 'Још нема провера. Изаберите тип провере изнад и кликните Додај проверу.';
$string['builder_remove'] = 'Уклони';
$string['builder_testchecks'] = 'Тестирај провере';
$string['builder_title'] = 'Визуелни уређивач модела и провера';
$string['builder_weight'] = 'Тежина';
$string['check_characteristic'] = 'Карактеристика претварача';
$string['check_classify'] = 'Класификација система';
$string['check_fail'] = 'Није прошло';
$string['check_fault_id'] = 'Дијагноза квара';
$string['check_pass'] = 'Прошло';
$string['check_servo_target'] = 'Циљна позиција/брзина сервосистема';
$string['check_stable'] = 'Стабилност';
$string['check_step_response'] = 'Одзив на скок';
$string['check_topology'] = 'Топологија блок-шеме';
$string['check_tune'] = 'Подешавање регулатора';
$string['check_wiring'] = 'Повезивање мерне вериге';
$string['checks'] = 'Провере (JSON)';
$string['checks_help'] = 'JSON низ пондерисаних провера које сервер извршава над послатим моделом. Подржани типови провера: "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target" и "wiring".';
$string['controllabheader'] = 'ControlLab модел';
$string['error_answer_size'] = 'Одговор је превелик.';
$string['error_checks'] = 'Провере нису исправне: {$a}';
$string['error_program'] = 'Модел није исправан: {$a}';
$string['noresponse'] = 'Није послат модел';
$string['pleasewriteprogram'] = 'Подесите систем управљања.';
$string['pluginname'] = 'ControlLab систем управљања';
$string['pluginname_help'] = 'Ученик гради, допуњује или разврстава систем управљања: блок-шему, параметре регулатора или класификацију система. Сервер проверава и оцењује одговор помоћу провера.';
$string['pluginnameadding'] = 'Додавање питања ControlLab систем управљања';
$string['pluginnameediting'] = 'Измена питања ControlLab систем управљања';
$string['pluginnamesummary'] = 'Питање из система управљања које сервер оцењује проверама топологије, класификације и симулације одзива.';
$string['privacy:metadata'] = 'ControlLab тип питања не чува личне податке осим оних у Moodle језгру питања.';
$string['showmonitor'] = 'Прикажи осцилоскоп';
$string['showmonitor_help'] = 'Ученици виде осцилоскоп са одзивом док раде.';
$string['startprogram'] = 'Почетни модел (JSON)';
$string['startprogram_help'] = 'controllab-v1 модел од ког ученик полази. Користите га да задате делимичан систем или да закључате делове.';
$string['summary'] = '{$a->blocks} блокова, оцена {$a->percent}%';
