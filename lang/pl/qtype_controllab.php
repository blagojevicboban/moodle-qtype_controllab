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
 * Strings for component 'qtype_controllab', language 'pl'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Wskazówki Lab Tutor';
$string['aihints_desc'] = 'Pozwól studentom prosić Lab Tutor o stopniowe wskazówki w tym pytaniu';
$string['aihints_help'] = 'Po włączeniu i gdy opcjonalna wtyczka Lab Tutor (local_labtutor) jest aktywna w witrynie, studenci mogą prosić o stopniowe wskazówki bez oglądania rozwiązania.';
$string['blocks_used'] = 'Bloki w modelu: {$a}.';
$string['builder_addcheck'] = 'Dodaj test';
$string['builder_checktype'] = 'Typ testu';
$string['builder_label'] = 'Etykieta (opcjonalna)';
$string['builder_nochecks'] = 'Brak testów. Wybierz typ testu powyżej i kliknij Dodaj test.';
$string['builder_remove'] = 'Usuń';
$string['builder_testchecks'] = 'Przetestuj testy';
$string['builder_title'] = 'Wizualny edytor modelu i testów';
$string['builder_weight'] = 'Waga';
$string['check_characteristic'] = 'Charakterystyka przetwornika';
$string['check_classify'] = 'Klasyfikacja układu';
$string['check_fail'] = 'Niezaliczony';
$string['check_fault_id'] = 'Diagnostyka usterek';
$string['check_pass'] = 'Zaliczony';
$string['check_servo_target'] = 'Docelowa pozycja/prędkość serwomechanizmu';
$string['check_stable'] = 'Stabilność';
$string['check_step_response'] = 'Odpowiedź skokowa';
$string['check_topology'] = 'Topologia schematu blokowego';
$string['check_tune'] = 'Strojenie regulatora';
$string['check_wiring'] = 'Okablowanie toru pomiarowego';
$string['checks'] = 'Testy (JSON)';
$string['checks_help'] = 'Tablica JSON ważonych testów ocenianych na serwerze. Obsługiwane typy testów: "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target" oraz "wiring".';
$string['controllabheader'] = 'Model ControlLab';
$string['error_answer_size'] = 'Odpowiedź jest zbyt duża.';
$string['error_checks'] = 'Testy są nieprawidłowe: {$a}';
$string['error_program'] = 'Model jest nieprawidłowy: {$a}';
$string['noresponse'] = 'Nie przesłano modelu';
$string['pleasewriteprogram'] = 'Skonfiguruj układ regulacji.';
$string['pluginname'] = 'Układ regulacji ControlLab';
$string['pluginname_help'] = 'Student buduje, uzupełnia lub klasyfikuje układ regulacji: schemat blokowy, parametry regulatora lub klasyfikację układu. Serwer weryfikuje i ocenia odpowiedź na podstawie testów.';
$string['pluginnameadding'] = 'Dodawanie pytania o układ regulacji ControlLab';
$string['pluginnameediting'] = 'Edycja pytania o układ regulacji ControlLab';
$string['pluginnamesummary'] = 'Pytanie z automatyki oceniane na serwerze za pomocą testów topologii, klasyfikacji i symulacji odpowiedzi skokowej.';
$string['privacy:metadata'] = 'Typ pytania ControlLab nie przechowuje żadnych danych osobowych poza podstawowym silnikiem pytań Moodle.';
$string['showmonitor'] = 'Pokaż oscyloskop';
$string['showmonitor_help'] = 'Studenci widzą oscyloskop z odpowiedzią układu podczas pracy.';
$string['startprogram'] = 'Model początkowy (JSON)';
$string['startprogram_help'] = 'Model controllab-v1, od którego student zaczyna. Użyj go, aby podać częściowy układ lub zablokować wybrane elementy.';
$string['summary'] = '{$a->blocks} bloków, wynik {$a->percent}%';
