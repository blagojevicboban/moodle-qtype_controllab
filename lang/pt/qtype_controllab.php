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
 * Strings for component 'qtype_controllab', language 'pt'.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aihints'] = 'Dicas do Lab Tutor';
$string['aihints_desc'] = 'Permitir que os estudantes peçam dicas progressivas ao Lab Tutor nesta questão';
$string['aihints_help'] = 'Quando ativado e o plugin opcional Lab Tutor (local_labtutor) estiver ativo no site, os estudantes podem pedir dicas progressivas sem ver a solução.';
$string['blocks_used'] = 'Blocos no modelo: {$a}.';
$string['builder_addcheck'] = 'Adicionar verificação';
$string['builder_checktype'] = 'Tipo de verificação';
$string['builder_label'] = 'Rótulo (opcional)';
$string['builder_nochecks'] = 'Nenhuma verificação ainda. Escolha um tipo acima e clique em Adicionar verificação.';
$string['builder_remove'] = 'Remover';
$string['builder_testchecks'] = 'Testar verificações';
$string['builder_title'] = 'Editor visual de modelo e verificações';
$string['builder_weight'] = 'Peso';
$string['check_characteristic'] = 'Característica do transdutor';
$string['check_classify'] = 'Classificação do sistema';
$string['check_fail'] = 'Reprovado';
$string['check_fault_id'] = 'Diagnóstico de falhas';
$string['check_pass'] = 'Aprovado';
$string['check_servo_target'] = 'Posição/velocidade alvo do servo';
$string['check_stable'] = 'Estabilidade';
$string['check_step_response'] = 'Resposta ao degrau';
$string['check_topology'] = 'Topologia do diagrama de blocos';
$string['check_tune'] = 'Sintonia do controlador';
$string['check_wiring'] = 'Fiação da cadeia de medição';
$string['checks'] = 'Verificações (JSON)';
$string['checks_help'] = 'Um array JSON de verificações ponderadas avaliadas no servidor. Tipos de verificação suportados: "topology", "classify", "step_response", "stable", "tune", "characteristic", "fault_id", "servo_target" e "wiring".';
$string['controllabheader'] = 'Modelo ControlLab';
$string['error_answer_size'] = 'A resposta é grande demais.';
$string['error_checks'] = 'As verificações não são válidas: {$a}';
$string['error_program'] = 'O modelo não é válido: {$a}';
$string['noresponse'] = 'Nenhum modelo enviado';
$string['pleasewriteprogram'] = 'Por favor, configure o sistema de controle.';
$string['pluginname'] = 'Sistema de controle ControlLab';
$string['pluginname_help'] = 'O estudante constrói, completa ou classifica um sistema de controle: um diagrama de blocos, os parâmetros de um regulador ou a classificação do sistema. O servidor verifica e avalia a resposta por meio de verificações.';
$string['pluginnameadding'] = 'Adicionando uma questão de sistema de controle ControlLab';
$string['pluginnameediting'] = 'Editando uma questão de sistema de controle ControlLab';
$string['pluginnamesummary'] = 'Uma questão de sistemas de controle avaliada no servidor por verificações de topologia, classificação e simulação de resposta ao degrau.';
$string['privacy:metadata'] = 'O tipo de questão ControlLab não armazena nenhum dado pessoal além do mecanismo principal de questões do Moodle.';
$string['showmonitor'] = 'Mostrar o osciloscópio';
$string['showmonitor_help'] = 'Os estudantes veem o osciloscópio com a resposta enquanto trabalham.';
$string['startprogram'] = 'Modelo inicial (JSON)';
$string['startprogram_help'] = 'O modelo controllab-v1 do qual o estudante parte. Use-o para fornecer um sistema parcial ou bloquear partes.';
$string['summary'] = '{$a->blocks} blocos, pontuação {$a->percent}%';
