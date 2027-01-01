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
 * ControlLab question type class.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

/**
 * The ControlLab program question type.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_controllab extends question_type {
    /**
     * Extra database fields stored in qtype_controllab_options.
     *
     * @return array
     */
    public function extra_question_fields(): array {
        return [
            'qtype_controllab_options',
            'startprogram',
            'checks',
            'showmonitor',
            'correctfeedback',
            'correctfeedbackformat',
            'partiallycorrectfeedback',
            'partiallycorrectfeedbackformat',
            'incorrectfeedback',
            'incorrectfeedbackformat',
            'shownumcorrect',
            'aihints',
        ];
    }

    /**
     * Save question options including combined feedback.
     *
     * @param object $question
     * @return object
     */
    public function save_question_options($question) {
        global $DB;
        $context = $question->context;
        $options = $DB->get_record('qtype_controllab_options', ['questionid' => $question->id]);
        if (!$options) {
            $options = new stdClass();
            $options->questionid = $question->id;
            $options->id = $DB->insert_record('qtype_controllab_options', $options);
        }

        $options->startprogram = $question->startprogram ?? '';
        $options->checks = $question->checks ?? '[]';
        $options->showmonitor = !empty($question->showmonitor) ? 1 : 0;
        $options->aihints = !empty($question->aihints) ? 1 : 0;
        $options = $this->save_combined_feedback_helper($options, $question, $context, true);
        $DB->update_record('qtype_controllab_options', $options);
        $this->save_hints($question, true);
        return $options;
    }

    /**
     * Populate question instance fields from question data.
     *
     * @param question_definition $question
     * @param object $questiondata
     */
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $this->initialise_combined_feedback($question, $questiondata, true);
    }

    /**
     * Export a question to Moodle XML.
     *
     * The method of the base class writes the combined feedback as plain fields, which cannot be imported again.
     *
     * @param object $question
     * @param qformat_xml $format
     * @param mixed $extra
     * @return string
     */
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $xml = '';
        foreach (['startprogram', 'checks', 'showmonitor', 'aihints'] as $field) {
            $xml .= "    <{$field}>" . $format->xml_escape($question->options->$field) . "</{$field}>\n";
        }
        return $xml . $format->write_combined_feedback($question->options, $question->id, $question->contextid);
    }

    /**
     * Import a question from Moodle XML.
     *
     * @param array $data
     * @param object $question
     * @param qformat_xml $format
     * @param mixed $extra
     * @return object|bool the question, or false when it is of another type
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        // The method of the base class expects answers, which this type does not have.
        if (($data['@']['type'] ?? '') !== $this->name()) {
            return false;
        }
        $imported = $format->import_headers($data);
        $imported->qtype = $this->name();
        $imported->startprogram = $format->getpath($data, ['#', 'startprogram', 0, '#'], '');
        $imported->checks = $format->getpath($data, ['#', 'checks', 0, '#'], '[]');
        $imported->showmonitor = (int) $format->getpath($data, ['#', 'showmonitor', 0, '#'], 0);
        $imported->aihints = (int) $format->getpath($data, ['#', 'aihints', 0, '#'], 0);
        $format->import_combined_feedback($imported, $data, true);
        $format->import_hints($imported, $data, true, false, $format->get_format($imported->questiontextformat));
        return $imported;
    }

    /**
     * Move the files of the question to another context.
     *
     * @param int $questionid questionid
     * @param int $oldcontextid oldcontextid
     * @param int $newcontextid newcontextid
     */
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_combined_feedback($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    /**
     * Delete the files of the question.
     *
     * @param int $questionid questionid
     * @param int $contextid contextid
     */
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        $this->delete_files_in_combined_feedback($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }
}
