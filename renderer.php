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
 * ControlLab question renderer class.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Renders the ControlLab workspace in a quiz attempt, and the server-side result in the review.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_controllab_renderer extends qtype_with_combined_feedback_renderer {
    /**
     * The question text, the workspace and, in the review, the result of the grading.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options): string {
        if (class_exists('\\local_labtutor\\local\\question')) {
            \local_labtutor\local\question::mount($this->page, $qa, $options, 'controllab');
        }
        $question = $qa->get_question();
        $inputname = $qa->get_qt_field_name('answer');
        $current = $qa->get_last_qt_var('answer', '');
        $containerid = 'qtype-controllab-' . $qa->get_outer_question_div_unique_id();
        $output = html_writer::tag('div', $question->format_questiontext($qa), ['class' => 'qtext']);
        $output .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => $inputname,
            'id' => $containerid . '-input',
            'value' => $current,
        ]);
        $output .= html_writer::tag('div', '', ['id' => $containerid, 'class' => 'qtype-controllab-mount']);
        $this->page->requires->js_call_amd('qtype_controllab/attempt', 'init', [[
            'containerId' => $containerid,
            'inputId' => $containerid . '-input',
            'startProgram' => $question->startprogram,
            'readOnly' => !empty($options->readonly),
            'monitor' => !empty($question->showmonitor),
        ]]);
        if ($options->feedback && $current !== '' && $question->is_complete_response(['answer' => $current])) {
            $output .= $this->render_report($question->verify($current));
        }
        return $output;
    }

    /**
     * The result of the grading, built from the server-side report.
     *
     * @param array $report verifier report
     * @return string
     */
    protected function render_report(array $report): string {
        if ($report['error'] !== null) {
            return html_writer::div(
                get_string($report['error']['key'], 'qtype_controllab', $report['error']['a']),
                'alert alert-danger mt-2'
            );
        }
        if (empty($report['results'])) {
            return html_writer::div(
                get_string('blocks_used', 'qtype_controllab', $report['blocks']),
                'alert alert-info mt-2'
            );
        }
        $items = [];
        foreach ($report['results'] as $res) {
            $label = $res['label'] !== '' ? $res['label'] : get_string('check_' . $res['type'], 'qtype_controllab');
            $badge = get_string($res['passed'] ? 'check_pass' : 'check_fail', 'qtype_controllab');
            $cls = $res['passed'] ? 'list-group-item list-group-item-success' : 'list-group-item list-group-item-danger';
            $items[] = html_writer::tag('li', s($label) . ': ' . s($badge), ['class' => $cls]);
        }
        return html_writer::tag('ul', implode('', $items), ['class' => 'list-group mt-2 qtype-controllab-results']);
    }
}
