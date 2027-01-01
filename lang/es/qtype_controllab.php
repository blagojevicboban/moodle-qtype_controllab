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
 * Strings for component 'qtype_controllab', language 'es'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Pistas de Lab Tutor';
$string['aihints_desc'] = 'Permitir que los estudiantes pidan pistas progresivas a Lab Tutor en esta pregunta';
$string['aihints_help'] = 'Cuando está activado y la extensión opcional Lab Tutor (local_labtutor) está activa en el sitio, los estudiantes pueden pedir pistas progresivas sin ver la solución.';
$string['blocks_used'] = 'Bloques en el modelo: {$a}.';
$string['builder_addcheck'] = 'Añadir comprobación';
$string['builder_checktype'] = 'Tipo de comprobación';
$string['builder_label'] = 'Etiqueta (opcional)';
$string['builder_nochecks'] = 'Todavía no hay comprobaciones. Elija un tipo arriba y pulse Añadir comprobación.';
$string['builder_remove'] = 'Eliminar';
$string['builder_testchecks'] = 'Probar comprobaciones';
$string['builder_title'] = 'Editor visual de modelos y comprobaciones';
$string['builder_weight'] = 'Peso';
$string['check_characteristic'] = 'Característica del transductor';
$string['check_classify'] = 'Clasificación del sistema';
$string['check_fail'] = 'No superada';
$string['check_fault_id'] = 'Diagnóstico de fallos';
$string['check_pass'] = 'Superada';
$string['check_servo_target'] = 'Posición/velocidad objetivo del servo';
$string['check_stable'] = 'Estabilidad';
$string['check_step_response'] = 'Respuesta al escalón';
$string['check_topology'] = 'Topología del diagrama de bloques';
$string['check_tune'] = 'Sintonización del controlador';
$string['check_wiring'] = 'Cableado de la cadena de medida';
$string['checks'] = 'Comprobaciones (JSON)';
$string['checks_help'] = 'Un vector JSON de comprobaciones ponderadas evaluadas en el servidor. Tipos de comprobación admitidos: "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target" y "wiring".';
$string['controllabheader'] = 'Modelo ControlLab';
$string['error_answer_size'] = 'La respuesta es demasiado grande.';
$string['error_checks'] = 'Las comprobaciones no son válidas: {$a}';
$string['error_program'] = 'El modelo no es válido: {$a}';
$string['noresponse'] = 'No se envió ningún modelo';
$string['pleasewriteprogram'] = 'Por favor, configure el sistema de control.';
$string['pluginname'] = 'Sistema de control ControlLab';
$string['pluginname_help'] = 'El estudiante construye, completa o clasifica un sistema de control: un diagrama de bloques, los parámetros de un regulador o la clasificación del sistema. El servidor verifica y califica la respuesta mediante comprobaciones.';
$string['pluginnameadding'] = 'Añadir una pregunta de sistema de control ControlLab';
$string['pluginnameediting'] = 'Editar una pregunta de sistema de control ControlLab';
$string['pluginnamesummary'] = 'Una pregunta de sistemas de control calificada en el servidor mediante comprobaciones de topología, clasificación y simulación de respuesta al escalón.';
$string['privacy:metadata'] = 'El tipo de pregunta ControlLab no almacena ningún dato personal más allá del motor de preguntas principal de Moodle.';
$string['showmonitor'] = 'Mostrar el osciloscopio';
$string['showmonitor_help'] = 'Los estudiantes ven el osciloscopio con la respuesta mientras trabajan.';
$string['startprogram'] = 'Modelo inicial (JSON)';
$string['startprogram_help'] = 'El modelo controllab-v1 del que parte el estudiante. Úselo para dar un sistema parcial o bloquear partes.';
$string['summary'] = '{$a->blocks} bloques, puntuación {$a->percent}%';
