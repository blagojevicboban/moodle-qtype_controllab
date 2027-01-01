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
 * Strings for component 'qtype_controllab', language 'sr_lt'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Lab Tutor nagoveštaji';
$string['aihints_desc'] = 'Dozvoli učenicima da traže postepene nagoveštaje od Lab Tutora na ovom pitanju';
$string['aihints_help'] = 'Kada je uključeno i opcioni plugin Lab Tutor (local_labtutor) je aktivan na sajtu, učenici mogu tražiti postepene nagoveštaje bez gotovog rešenja.';
$string['blocks_used'] = 'Blokova u modelu: {$a}.';
$string['builder_addcheck'] = 'Dodaj proveru';
$string['builder_checktype'] = 'Tip provere';
$string['builder_label'] = 'Naziv (opciono)';
$string['builder_nochecks'] = 'Još nema provera. Izaberite tip provere iznad i kliknite Dodaj proveru.';
$string['builder_remove'] = 'Ukloni';
$string['builder_testchecks'] = 'Testiraj provere';
$string['builder_title'] = 'Vizuelni uređivač modela i provera';
$string['builder_weight'] = 'Težina';
$string['check_characteristic'] = 'Karakteristika pretvarača';
$string['check_classify'] = 'Klasifikacija sistema';
$string['check_fail'] = 'Nije prošlo';
$string['check_fault_id'] = 'Dijagnoza kvara';
$string['check_pass'] = 'Prošlo';
$string['check_servo_target'] = 'Ciljna pozicija/brzina servosistema';
$string['check_stable'] = 'Stabilnost';
$string['check_step_response'] = 'Odziv na skok';
$string['check_topology'] = 'Topologija blok-šeme';
$string['check_tune'] = 'Podešavanje regulatora';
$string['check_wiring'] = 'Povezivanje merne verige';
$string['checks'] = 'Provere (JSON)';
$string['checks_help'] = 'JSON niz ponderisanih provera koje server izvršava nad poslatim modelom. Podržani tipovi provera: "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target" i "wiring".';
$string['controllabheader'] = 'ControlLab model';
$string['error_answer_size'] = 'Odgovor je prevelik.';
$string['error_checks'] = 'Provere nisu ispravne: {$a}';
$string['error_program'] = 'Model nije ispravan: {$a}';
$string['noresponse'] = 'Nije poslat model';
$string['pleasewriteprogram'] = 'Podesite sistem upravljanja.';
$string['pluginname'] = 'ControlLab sistem upravljanja';
$string['pluginname_help'] = 'Učenik gradi, dopunjuje ili razvrstava sistem upravljanja: blok-šemu, parametre regulatora ili klasifikaciju sistema. Server proverava i ocenjuje odgovor pomoću provera.';
$string['pluginnameadding'] = 'Dodavanje pitanja ControlLab sistem upravljanja';
$string['pluginnameediting'] = 'Izmena pitanja ControlLab sistem upravljanja';
$string['pluginnamesummary'] = 'Pitanje iz sistema upravljanja koje server ocenjuje proverama topologije, klasifikacije i simulacije odziva.';
$string['privacy:metadata'] = 'ControlLab tip pitanja ne čuva lične podatke osim onih u Moodle jezgru pitanja.';
$string['showmonitor'] = 'Prikaži osciloskop';
$string['showmonitor_help'] = 'Učenici vide osciloskop sa odzivom dok rade.';
$string['startprogram'] = 'Početni model (JSON)';
$string['startprogram_help'] = 'controllab-v1 model od kog učenik polazi. Koristite ga da zadate delimičan sistem ili da zaključate delove.';
$string['summary'] = '{$a->blocks} blokova, ocena {$a->percent}%';
