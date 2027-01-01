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
 * Strings for component 'qtype_controllab', language 'de'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab-Tutor-Hinweise';
$string['aihints_desc'] = 'Lernenden erlauben, bei dieser Frage schrittweise Hinweise vom Lab Tutor anzufordern';
$string['aihints_help'] = 'Wenn aktiviert und das optionale Plugin Lab Tutor (local_labtutor) auf der Website aktiv ist, können Lernende schrittweise Hinweise anfordern, ohne die Lösung zu sehen.';
$string['blocks_used'] = 'Blöcke im Modell: {$a}.';
$string['builder_addcheck'] = 'Prüfung hinzufügen';
$string['builder_checktype'] = 'Prüfungstyp';
$string['builder_label'] = 'Bezeichnung (optional)';
$string['builder_nochecks'] = 'Noch keine Prüfungen. Wählen Sie oben einen Prüfungstyp und klicken Sie auf Prüfung hinzufügen.';
$string['builder_remove'] = 'Entfernen';
$string['builder_testchecks'] = 'Prüfungen testen';
$string['builder_title'] = 'Visueller Modelleditor und Prüfungseditor';
$string['builder_weight'] = 'Gewichtung';
$string['check_characteristic'] = 'Kennlinie des Messumformers';
$string['check_classify'] = 'Systemklassifikation';
$string['check_fail'] = 'Nicht bestanden';
$string['check_fault_id'] = 'Fehlerdiagnose';
$string['check_pass'] = 'Bestanden';
$string['check_servo_target'] = 'Servo-Sollposition/-drehzahl';
$string['check_stable'] = 'Stabilität';
$string['check_step_response'] = 'Sprungantwort';
$string['check_topology'] = 'Blockdiagramm-Topologie';
$string['check_tune'] = 'Reglereinstellung';
$string['check_wiring'] = 'Verdrahtung der Messkette';
$string['checks'] = 'Prüfungen (JSON)';
$string['checks_help'] = 'Ein JSON-Array gewichteter Prüfungen, die auf dem Server ausgewertet werden. Unterstützte Prüfungstypen: "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target" und "wiring".';
$string['controllabheader'] = 'ControlLab-Modell';
$string['error_answer_size'] = 'Die Antwort ist zu groß.';
$string['error_checks'] = 'Die Prüfungen sind ungültig: {$a}';
$string['error_program'] = 'Das Modell ist ungültig: {$a}';
$string['noresponse'] = 'Kein Modell eingereicht';
$string['pleasewriteprogram'] = 'Bitte richten Sie das Regelungssystem ein.';
$string['pluginname'] = 'ControlLab-Regelungssystem';
$string['pluginname_help'] = 'Die Lernenden erstellen, vervollständigen oder klassifizieren ein Regelungssystem: ein Blockdiagramm, die Parameter eines Reglers oder die Systemklassifikation. Der Server prüft und bewertet die Antwort anhand von Prüfungen.';
$string['pluginnameadding'] = 'ControlLab-Regelungssystemfrage hinzufügen';
$string['pluginnameediting'] = 'ControlLab-Regelungssystemfrage bearbeiten';
$string['pluginnamesummary'] = 'Eine Regelungstechnik-Frage, die auf dem Server durch Topologie-, Klassifikations- und Sprungantwort-Simulationsprüfungen bewertet wird.';
$string['privacy:metadata'] = 'Der Fragetyp ControlLab speichert über die Moodle-Kern-Frage-Engine hinaus keine personenbezogenen Daten.';
$string['showmonitor'] = 'Oszilloskop anzeigen';
$string['showmonitor_help'] = 'Lernende sehen während der Arbeit das Oszilloskop mit dem Zeitverlauf.';
$string['startprogram'] = 'Startmodell (JSON)';
$string['startprogram_help'] = 'Das controllab-v1-Modell, mit dem die Lernenden beginnen. Nutzen Sie es, um ein Teilsystem vorzugeben oder Teile zu sperren.';
$string['summary'] = '{$a->blocks} Blöcke, Ergebnis {$a->percent}%';
