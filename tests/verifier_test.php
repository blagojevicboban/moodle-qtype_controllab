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

namespace qtype_controllab;

use qtype_controllab\local\program;
use qtype_controllab\local\verifier;

/**
 * Unit tests for the model validation and the verifier of qtype_controllab.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_controllab\local\program
 * @covers     \qtype_controllab\local\verifier
 */
final class verifier_test extends \advanced_testcase {
    /**
     * A small valid model.
     *
     * @return array
     */
    private function sample(): array {
        return [
            'schema' => 'controllab-v1',
            'meta' => ['dtMs' => 10, 'durationMs' => 10000],
            'plant' => ['type' => 'first_order', 'gain' => '2', 'tauMs' => 5000],
            'blocks' => [['id' => 'sp', 'type' => 'step', 'from' => '0', 'to' => '1', 'atMs' => 1000]],
            'links' => [['sp', 'plant']],
        ];
    }

    /**
     * The validation gives the same answer as the JavaScript model for every golden case.
     */
    public function test_model_cases_match_javascript(): void {
        $cases = json_decode(file_get_contents(__DIR__ . '/fixtures/model-cases.json'), true);
        $this->assertGreaterThan(30, count($cases));
        foreach ($cases as $i => $case) {
            $this->assertSame($case['error'], program::validate($case['model']), 'case ' . $i . ' ' . json_encode($case['model']));
        }
    }

    /**
     * A valid model passes.
     */
    public function test_valid_model(): void {
        $this->assertNull(program::validate($this->sample()));
    }

    /**
     * Some of the problems, with the same text as the JavaScript model.
     */
    public function test_invalid_models(): void {
        $this->assertSame('schema', program::validate(null));
        $this->assertSame('structure', program::validate(['schema' => 'controllab-v1']));
        $bad = $this->sample();
        $bad['plant']['tauMs'] = 40;
        $this->assertSame('plant tauMs', program::validate($bad));
        $bad = $this->sample();
        $bad['links'] = [['sp', 'nobody']];
        $this->assertSame('link 1', program::validate($bad));
    }

    /**
     * Phase 0: a valid answer is reported with its block count and scores 0, a bad one is an error.
     */
    public function test_grade_reports_blocks_and_error(): void {
        $report = verifier::grade([], [], json_encode($this->sample()));
        $this->assertNull($report['error']);
        $this->assertSame(1, $report['blocks']);
        $this->assertSame(0.0, $report['fraction']);
        $report = verifier::grade([], [], '{"schema":"x"}');
        $this->assertSame('error_program', $report['error']['key']);
        $report = verifier::grade([], [], str_repeat('x', program::MAX_BYTES + 1));
        $this->assertSame('error_answer_size', $report['error']['key']);
    }

    /**
     * Only an empty list of checks is valid until the check types exist.
     */
    public function test_validate_checks(): void {
        $this->assertNull(verifier::validate_checks([]));
        $this->assertNotNull(verifier::validate_checks('x'));
        $this->assertNotNull(verifier::validate_checks([['type' => 'step_response']]));
    }
}
