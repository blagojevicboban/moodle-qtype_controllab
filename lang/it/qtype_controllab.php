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
 * Strings for component 'qtype_controllab', language 'it'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Suggerimenti Lab Tutor';
$string['aihints_desc'] = 'Consenti agli studenti di chiedere suggerimenti progressivi a Lab Tutor per questa domanda';
$string['aihints_help'] = 'Quando è attivo e il plugin facoltativo Lab Tutor (local_labtutor) è abilitato sul sito, gli studenti possono chiedere suggerimenti progressivi senza vedere la soluzione.';
$string['blocks_used'] = 'Blocchi nel modello: {$a}.';
$string['builder_addcheck'] = 'Aggiungi controllo';
$string['builder_checktype'] = 'Tipo di controllo';
$string['builder_label'] = 'Etichetta (facoltativa)';
$string['builder_nochecks'] = 'Nessun controllo ancora. Scegli un tipo sopra e fai clic su Aggiungi controllo.';
$string['builder_remove'] = 'Rimuovi';
$string['builder_testchecks'] = 'Testa i controlli';
$string['builder_title'] = 'Editor visuale di modello e controlli';
$string['builder_weight'] = 'Peso';
$string['check_characteristic'] = 'Caratteristica del trasduttore';
$string['check_classify'] = 'Classificazione del sistema';
$string['check_fail'] = 'Non superato';
$string['check_fault_id'] = 'Diagnosi dei guasti';
$string['check_pass'] = 'Superato';
$string['check_servo_target'] = 'Posizione/velocità target del servo';
$string['check_stable'] = 'Stabilità';
$string['check_step_response'] = 'Risposta al gradino';
$string['check_topology'] = 'Topologia dello schema a blocchi';
$string['check_tune'] = 'Taratura del regolatore';
$string['check_wiring'] = 'Cablaggio della catena di misura';
$string['checks'] = 'Controlli (JSON)';
$string['checks_help'] = 'Un array JSON di controlli ponderati valutati sul server. Tipi di controllo supportati: "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target" e "wiring".';
$string['controllabheader'] = 'Modello ControlLab';
$string['error_answer_size'] = 'La risposta è troppo grande.';
$string['error_checks'] = 'I controlli non sono validi: {$a}';
$string['error_program'] = 'Il modello non è valido: {$a}';
$string['noresponse'] = 'Nessun modello inviato';
$string['pleasewriteprogram'] = 'Imposta il sistema di controllo.';
$string['pluginname'] = 'Sistema di controllo ControlLab';
$string['pluginname_help'] = 'Lo studente costruisce, completa o classifica un sistema di controllo: uno schema a blocchi, i parametri di un regolatore o la classificazione del sistema. Il server verifica e valuta la risposta tramite controlli.';
$string['pluginnameadding'] = 'Aggiunta di una domanda di sistema di controllo ControlLab';
$string['pluginnameediting'] = 'Modifica di una domanda di sistema di controllo ControlLab';
$string['pluginnamesummary'] = 'Una domanda sui sistemi di controllo valutata sul server tramite controlli di topologia, classificazione e simulazione della risposta al gradino.';
$string['privacy:metadata'] = 'Il tipo di domanda ControlLab non memorizza alcun dato personale oltre al motore delle domande di base di Moodle.';
$string['showmonitor'] = 'Mostra l\'oscilloscopio';
$string['showmonitor_help'] = 'Gli studenti vedono l\'oscilloscopio con la risposta mentre lavorano.';
$string['startprogram'] = 'Modello iniziale (JSON)';
$string['startprogram_help'] = 'Il modello controllab-v1 da cui parte lo studente. Usalo per fornire un sistema parziale o bloccare alcune parti.';
$string['summary'] = '{$a->blocks} blocchi, punteggio {$a->percent}%';
