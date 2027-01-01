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
 * Strings for component 'qtype_controllab', language 'fr'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Indices Lab Tutor';
$string['aihints_desc'] = 'Autoriser les étudiants à demander des indices progressifs à Lab Tutor sur cette question';
$string['aihints_help'] = 'Lorsque cette option est activée et que le plugin facultatif Lab Tutor (local_labtutor) est actif sur le site, les étudiants peuvent demander des indices progressifs sans voir la solution.';
$string['blocks_used'] = 'Blocs dans le modèle : {$a}.';
$string['builder_addcheck'] = 'Ajouter une vérification';
$string['builder_checktype'] = 'Type de vérification';
$string['builder_label'] = 'Libellé (facultatif)';
$string['builder_nochecks'] = 'Aucune vérification pour le moment. Choisissez un type ci-dessus et cliquez sur Ajouter une vérification.';
$string['builder_remove'] = 'Supprimer';
$string['builder_testchecks'] = 'Tester les vérifications';
$string['builder_title'] = 'Éditeur visuel de modèle et de vérifications';
$string['builder_weight'] = 'Coefficient';
$string['check_characteristic'] = 'Caractéristique du transducteur';
$string['check_classify'] = 'Classification du système';
$string['check_fail'] = 'Échec';
$string['check_fault_id'] = 'Diagnostic de panne';
$string['check_pass'] = 'Réussi';
$string['check_servo_target'] = 'Position/vitesse cible du servomoteur';
$string['check_stable'] = 'Stabilité';
$string['check_step_response'] = 'Réponse indicielle';
$string['check_topology'] = 'Topologie du schéma-bloc';
$string['check_tune'] = 'Réglage du régulateur';
$string['check_wiring'] = 'Câblage de la chaîne de mesure';
$string['checks'] = 'Vérifications (JSON)';
$string['checks_help'] = 'Un tableau JSON de vérifications pondérées évaluées sur le serveur. Types de vérifications pris en charge : "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target" et "wiring".';
$string['controllabheader'] = 'Modèle ControlLab';
$string['error_answer_size'] = 'La réponse est trop volumineuse.';
$string['error_checks'] = 'Les vérifications ne sont pas valides : {$a}';
$string['error_program'] = 'Le modèle n\'est pas valide : {$a}';
$string['noresponse'] = 'Aucun modèle soumis';
$string['pleasewriteprogram'] = 'Veuillez configurer le système de commande.';
$string['pluginname'] = 'Système de commande ControlLab';
$string['pluginname_help'] = 'L\'étudiant construit, complète ou classifie un système de commande : un schéma-bloc, les paramètres d\'un régulateur ou la classification du système. Le serveur vérifie et note la réponse par des vérifications.';
$string['pluginnameadding'] = 'Ajout d\'une question de système de commande ControlLab';
$string['pluginnameediting'] = 'Modification d\'une question de système de commande ControlLab';
$string['pluginnamesummary'] = 'Une question d\'automatique évaluée sur le serveur par des vérifications de topologie, de classification et de simulation de réponse indicielle.';
$string['privacy:metadata'] = 'Le type de question ControlLab ne stocke aucune donnée personnelle au-delà du moteur de questions principal de Moodle.';
$string['showmonitor'] = 'Afficher l\'oscilloscope';
$string['showmonitor_help'] = 'Les étudiants voient l\'oscilloscope avec la réponse pendant qu\'ils travaillent.';
$string['startprogram'] = 'Modèle de départ (JSON)';
$string['startprogram_help'] = 'Le modèle controllab-v1 dont part l\'étudiant. Utilisez-le pour fournir un système partiel ou verrouiller certaines parties.';
$string['summary'] = '{$a->blocks} blocs, note {$a->percent}%';
