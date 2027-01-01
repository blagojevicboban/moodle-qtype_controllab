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
 * Editing form for ControlLab questions.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_controllab\local\program;
use qtype_controllab\local\verifier;

/**
 * ControlLab question editing form: the starting program and the checks.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_controllab_edit_form extends question_edit_form {
    /**
     * Add the ControlLab fields.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_inner($mform) {
        global $PAGE;
        $mform->addElement('header', 'controllabheader', get_string('controllabheader', 'qtype_controllab'));
        $mform->setExpanded('controllabheader');
        $mform->addElement(
            'static',
            'controllabbuilder',
            '',
            html_writer::div('', 'qtype-controllab-builder-host', ['id' => 'qtype-controllab-builder'])
        );
        $PAGE->requires->js_call_amd('qtype_controllab/edit', 'init', [[
            'containerId' => 'qtype-controllab-builder',
            'startId' => 'id_startprogram',
            'checksId' => 'id_checks',
        ]]);
        $mform->addElement(
            'textarea',
            'startprogram',
            get_string('startprogram', 'qtype_controllab'),
            ['rows' => 8, 'cols' => 70, 'class' => 'text-monospace']
        );
        $mform->setType('startprogram', PARAM_RAW);
        $mform->addHelpButton('startprogram', 'startprogram', 'qtype_controllab');
        $mform->addElement(
            'textarea',
            'checks',
            get_string('checks', 'qtype_controllab'),
            ['rows' => 10, 'cols' => 70, 'class' => 'text-monospace']
        );
        $mform->setType('checks', PARAM_RAW);
        $mform->setDefault('checks', '[]');
        $mform->addHelpButton('checks', 'checks', 'qtype_controllab');
        $mform->addElement('advcheckbox', 'showmonitor', get_string('showmonitor', 'qtype_controllab'));
        $mform->addHelpButton('showmonitor', 'showmonitor', 'qtype_controllab');

        $mform->addElement(
            'advcheckbox',
            'aihints',
            get_string('aihints', 'qtype_controllab'),
            get_string('aihints_desc', 'qtype_controllab')
        );
        $mform->addHelpButton('aihints', 'aihints', 'qtype_controllab');
        $mform->setDefault('aihints', 0);

        $this->add_combined_feedback_fields(true);
        $this->add_interactive_settings(true, true);
    }

    /**
     * Fill the feedback and hint editors with the saved texts.
     *
     * @param object $question
     * @return object
     */
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        $question = $this->data_preprocessing_combined_feedback($question, true);
        return $this->data_preprocessing_hints($question, true, true);
    }

    /**
     * Validate the program and the checks.
     *
     * @param array $fromform
     * @param array $files
     * @return array errors by field
     */
    public function validation($fromform, $files) {
        $errors = parent::validation($fromform, $files);
        $start = json_decode($fromform['startprogram'] ?? '', true);
        $code = program::validate($start);
        if (strlen($fromform['startprogram'] ?? '') > program::MAX_BYTES) {
            $errors['startprogram'] = get_string('error_answer_size', 'qtype_controllab');
        } else if ($code !== null) {
            $errors['startprogram'] = get_string('error_program', 'qtype_controllab', $code);
        }
        $checks = json_decode($fromform['checks'] ?? '', true);
        $error = verifier::validate_checks($checks, is_array($start) ? $start : null);
        if ($error !== null) {
            $errors['checks'] = get_string($error['key'], 'qtype_controllab', $error['a']);
        }
        return $errors;
    }

    /**
     * Question type identifier.
     *
     * @return string
     */
    public function qtype(): string {
        return 'controllab';
    }
}
