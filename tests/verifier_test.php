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
use qtype_controllab\local\sensors;
use qtype_controllab\local\simulator;
use qtype_controllab\local\verifier;

/**
 * Unit tests for the model validation, topology analysis, simulator, sensors and verifier of qtype_controllab.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_controllab\local\program
 * @covers     \qtype_controllab\local\sensors
 * @covers     \qtype_controllab\local\simulator
 * @covers     \qtype_controllab\local\verifier
 */
final class verifier_test extends \advanced_testcase {
    /**
     * A small valid open-loop model.
     *
     * @return array
     */
    private function sample(): array {
        return [
            'schema' => 'controllab-v1',
            'meta' => ['dtMs' => 10, 'durationMs' => 10000],
            'plant' => ['type' => 'first_order', 'gain' => '2', 'tauMs' => 5000],
            'blocks' => [['id' => 'sp', 'type' => 'step', 'from' => '0', 'to' => '1', 'atMs' => 1000]],
            'links' => [['sp', 'plant', 'u(t)']],
            'classification' => ['loop' => 'open', 'domain' => 'analog', 'signal' => 'continuous'],
        ];
    }

    /**
     * A closed-loop model with negative feedback and custom student block IDs.
     *
     * @return array
     */
    private function closed_sample(): array {
        return [
            'schema' => 'controllab-v1',
            'meta' => ['dtMs' => 10, 'durationMs' => 30000],
            'plant' => ['type' => 'first_order', 'gain' => '2', 'tauMs' => 6000],
            'blocks' => [
                ['id' => 'sp', 'type' => 'step', 'from' => '0', 'to' => '40', 'atMs' => 1000],
                ['id' => 's1', 'type' => 'sum', 'signs' => '+-'],
                ['id' => 'g1', 'type' => 'gain', 'k' => '2'],
                ['id' => 'pv1', 'type' => 'sensor', 'kind' => 'linear'],
            ],
            'links' => [
                ['sp', 's1.1', 'w(t)'],
                ['pv1', 's1.2', 'ym(t)'],
                ['s1', 'g1', 'e(t)'],
                ['g1', 'plant', 'u(t)'],
                ['plant', 'pv1', 'y(t)'],
            ],
            'classification' => ['loop' => 'closed', 'domain' => 'analog', 'signal' => 'continuous'],
        ];
    }

    /**
     * The validation gives the same answer as the JavaScript model for every golden case.
     */
    public function test_model_cases_match_javascript(): void {
        $cases = json_decode(file_get_contents(__DIR__ . '/fixtures/model-cases.json'), true);
        $this->assertGreaterThan(35, count($cases));
        foreach ($cases as $i => $case) {
            $this->assertSame(
                $case['error'],
                program::validate($case['model']),
                'case ' . $i . ' ' . json_encode($case['model'])
            );
        }
    }

    /**
     * A valid model passes.
     */
    public function test_valid_model(): void {
        $this->assertNull(program::validate($this->sample()));
        $this->assertNull(program::validate($this->closed_sample()));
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
     * Topology analysis detects open loop, closed loop and negative feedback.
     */
    public function test_analyze_topology(): void {
        $this->assertSame(
            ['closedLoop' => false, 'negativeFeedback' => false, 'hasSourceToPlant' => true],
            program::analyze_topology($this->sample())
        );
        $this->assertSame(
            ['closedLoop' => true, 'negativeFeedback' => true, 'hasSourceToPlant' => true],
            program::analyze_topology($this->closed_sample())
        );
        $pos = $this->closed_sample();
        $pos['blocks'][1]['signs'] = '++';
        $this->assertSame(
            ['closedLoop' => true, 'negativeFeedback' => false, 'hasSourceToPlant' => true],
            program::analyze_topology($pos)
        );
    }

    /**
     * Validate checks accepts topology and classify checks and rejects invalid ones.
     */
    public function test_validate_checks(): void {
        $this->assertNull(verifier::validate_checks([]));
        $this->assertNull(verifier::validate_checks([
            ['type' => 'topology', 'closedLoop' => true, 'negativeFeedback' => true, 'weight' => 2],
            ['type' => 'classify', 'expected' => ['loop' => 'closed', 'domain' => 'analog']],
        ]));
        $this->assertNotNull(verifier::validate_checks('x'));
        $this->assertNotNull(verifier::validate_checks([['type' => 'unknown_type']]));
        $this->assertNotNull(verifier::validate_checks([['type' => 'step_response']]));
        $this->assertNull(verifier::validate_checks([
            ['type' => 'step_response', 'maxOvershootPct' => '15', 'maxSteadyStateError' => '2'],
            ['type' => 'stable', 'maxTailBand' => '1'],
            ['type' => 'tune', 'maxSettling2Ms' => 25000],
        ]));
        $this->assertNotNull(verifier::validate_checks([['type' => 'topology']]));
        $this->assertNotNull(verifier::validate_checks([['type' => 'classify', 'expected' => []]]));
        $this->assertNotNull(verifier::validate_checks([['type' => 'classify', 'expected' => ['loop' => 'maybe']]]));
        $this->assertNotNull(verifier::validate_checks([['type' => 'topology', 'closedLoop' => true, 'weight' => 0]]));
    }

    /**
     * Grading topology checks supports exact ids, @type equivalence, locked blocks and partial credit.
     */
    public function test_grade_topology_and_classify(): void {
        $template = [
            'schema' => 'controllab-v1',
            'meta' => ['dtMs' => 10, 'durationMs' => 30000],
            'plant' => ['type' => 'first_order', 'gain' => '2', 'tauMs' => 6000],
            'blocks' => [['id' => 'sp', 'type' => 'step', 'from' => '0', 'to' => '40', 'atMs' => 1000]],
            'links' => [],
            'constraints' => ['locked' => ['sp', 'plant']],
        ];
        $checks = [
            [
                'type' => 'topology',
                'label' => 'Closed negative feedback loop',
                'weight' => 3,
                'closedLoop' => true,
                'negativeFeedback' => true,
                'connectedToPlant' => true,
                'requiredTypes' => ['sum', 'gain', 'sensor'],
                'requiredLinks' => [
                    ['sp', '@sum'],
                    ['@sum', '@gain'],
                    ['@gain', 'plant'],
                    ['plant', '@sensor'],
                    ['@sensor', '@sum'],
                ],
            ],
            [
                'type' => 'classify',
                'label' => 'System classification',
                'weight' => 1,
                'expected' => ['loop' => 'closed', 'domain' => 'analog'],
            ],
        ];

        // Full pass.
        $report = verifier::grade($template, $checks, json_encode($this->closed_sample()));
        $this->assertNull($report['error']);
        $this->assertSame(4, $report['blocks']);
        $this->assertSame(1.0, $report['fraction']);
        $this->assertCount(2, $report['results']);
        $this->assertTrue($report['results'][0]['passed']);
        $this->assertTrue($report['results'][1]['passed']);

        // Partial credit: topology passes (weight 3), classification fails (weight 1) -> 0.75.
        $wrongcls = $this->closed_sample();
        $wrongcls['classification']['loop'] = 'open';
        $partial = verifier::grade($template, $checks, json_encode($wrongcls));
        $this->assertEqualsWithDelta(0.75, $partial['fraction'], 1e-9);
        $this->assertTrue($partial['results'][0]['passed']);
        $this->assertFalse($partial['results'][1]['passed']);

        // Tampering with locked plant fails topology check -> only classify passes (0.25).
        $tampered = $this->closed_sample();
        $tampered['plant']['gain'] = '99';
        $badlock = verifier::grade($template, $checks, json_encode($tampered));
        $this->assertEqualsWithDelta(0.25, $badlock['fraction'], 1e-9);
        $this->assertFalse($badlock['results'][0]['passed']);

        // Invalid model and oversized answer.
        $report = verifier::grade([], [], '{"schema":"x"}');
        $this->assertSame('error_program', $report['error']['key']);
        $report = verifier::grade([], [], str_repeat('x', program::MAX_BYTES + 1));
        $this->assertSame('error_answer_size', $report['error']['key']);
    }

    /**
     * The PHP simulation engine is bit-identical to JavaScript across all golden simulation cases.
     */
    public function test_sim_cases_match_javascript(): void {
        $cases = json_decode(file_get_contents(__DIR__ . '/fixtures/sim-cases.json'), true);
        $this->assertGreaterThanOrEqual(5, count($cases));
        foreach ($cases as $case) {
            $res = simulator::run($case['model']);
            foreach ($case['picks'] as $pick) {
                $this->assertSame($pick['sample'], $res['samples'][$pick['idx']], $case['name'] . ' #' . $pick['idx']);
            }
            $this->assertSame($case['metrics'], $res['metrics'], $case['name'] . ' metrics');
        }
    }

    /**
     * Grading step_response, stable and tune checks on a PID loop.
     */
    public function test_grade_step_response_stable_and_tune(): void {
        $pid = [
            'schema' => 'controllab-v1',
            'meta' => ['dtMs' => 20, 'durationMs' => 20000],
            'plant' => ['type' => 'first_order', 'gain' => '1', 'tauMs' => 2000],
            'blocks' => [
                ['id' => 'sp', 'type' => 'step', 'from' => '0', 'to' => '50', 'atMs' => 500],
                ['id' => 'sum', 'type' => 'sum', 'signs' => '+-'],
                [
                    'id' => 'reg', 'type' => 'pid', 'kp' => '2', 'ti' => '2', 'td' => '0',
                    'limits' => ['0', '100'], 'antiWindup' => true,
                ],
                ['id' => 'pv', 'type' => 'sensor', 'kind' => 'linear'],
            ],
            'links' => [['sp', 'sum.1'], ['pv', 'sum.2'], ['sum', 'reg'], ['reg', 'plant'], ['plant', 'pv']],
            'constraints' => ['locked' => ['sp', 'plant']],
        ];
        $checks = [
            ['type' => 'stable', 'maxTailBand' => '1'],
            ['type' => 'step_response', 'maxSteadyStateError' => '1', 'maxOvershootPct' => '25'],
            ['type' => 'tune', 'maxSteadyStateError' => '1', 'maxControl' => '100'],
        ];
        $r = verifier::grade($pid, $checks, json_encode($pid));
        $this->assertNull($r['error']);
        $this->assertSame(1.0, $r['fraction']);

        // Tampering with locked plant fails tune check while stable & step_response still evaluate.
        $tampered = $pid;
        $tampered['plant']['gain'] = '2';
        $r2 = verifier::grade($pid, $checks, json_encode($tampered));
        $this->assertFalse($r2['results'][2]['passed']);
    }

    /**
     * PHP transducer evaluation is bit-identical to JavaScript across all golden sensor cases.
     */
    public function test_sensor_cases_match_javascript(): void {
        $cases = json_decode(file_get_contents(__DIR__ . '/fixtures/sensor-cases.json'), true);
        $this->assertGreaterThan(30, count($cases));
        foreach ($cases as $i => $case) {
            $got = sensors::eval_sensor(
                $case['sensor'],
                \qtype_controllab\local\fixed::parse($case['x']),
                $case['dir'],
                $case['step']
            );
            $this->assertSame($case['y'], $got, 'sensor case ' . $i);
        }
    }

    /**
     * Grading characteristic and fault_id checks.
     */
    public function test_grade_characteristic_and_fault_id(): void {
        $tpl = [
            'schema' => 'controllab-v1',
            'meta' => ['dtMs' => 20, 'durationMs' => 10000],
            'plant' => ['type' => 'first_order', 'gain' => '1', 'tauMs' => 2000],
            'blocks' => [
                ['id' => 'sp', 'type' => 'const', 'value' => '5'],
                ['id' => 'pv', 'type' => 'sensor', 'kind' => 'pressure', 'hysteresis' => '0.8'],
            ],
            'links' => [['sp', 'plant'], ['plant', 'pv']],
        ];
        $sub = $tpl;
        $sub['sensorbench'] = [
            'samples' => [
                ['x' => '0', 'y' => '3.6', 'dir' => 'up'],
                ['x' => '5', 'y' => '11.6', 'dir' => 'up'],
                ['x' => '10', 'y' => '19.6', 'dir' => 'up'],
                ['x' => '5', 'y' => '12.4', 'dir' => 'down'],
            ],
            'sensitivity' => '1.6',
            'hysteresis' => '0.8',
            'selectedKind' => 'pressure',
        ];
        $checks = [[
            'type' => 'characteristic',
            'minPoints' => 4,
            'tolerance' => '0.1',
            'minSpanPct' => 80,
            'checkSensitivity' => ['expected' => '1.6', 'tolerance' => '0.05'],
            'checkHysteresis' => ['expected' => '0.8', 'tolerance' => '0.05'],
            'expectedKind' => 'pressure',
        ]];
        $this->assertNull(verifier::validate_checks($checks));
        $r = verifier::grade($tpl, $checks, json_encode($sub));
        $this->assertSame(1.0, $r['fraction']);

        // Fault diagnosis + replacement check.
        $faultchecks = [['type' => 'fault_id', 'expectedFault' => 'open', 'requireReplaced' => true]];
        $this->assertNull(verifier::validate_checks($faultchecks));
        $sub['sensorbench']['faultGuess'] = 'open';
        $sub['sensorbench']['replaced'] = true;
        $r2 = verifier::grade($tpl, $faultchecks, json_encode($sub));
        $this->assertSame(1.0, $r2['fraction']);
    }

    /**
     * Grading servo_target check on a cascade DC position servo with load disturbance.
     */
    public function test_grade_servo_target(): void {
        $servo = [
            'schema' => 'controllab-v1',
            'meta' => ['dtMs' => 20, 'durationMs' => 6000],
            'plant' => [
                'type' => 'dc_position', 'gain' => '15', 'tauMs' => 400,
                'kv' => '0.08', 'uMax' => '24', 'load' => ['atMs' => 3000, 'value' => '12'],
            ],
            'blocks' => [
                ['id' => 'sp', 'type' => 'step', 'from' => '0', 'to' => '90', 'atMs' => 200],
                ['id' => 'sum', 'type' => 'sum', 'signs' => '+-'],
                [
                    'id' => 'reg', 'type' => 'pid', 'kp' => '0.8', 'ti' => '2', 'td' => '0.1',
                    'limits' => ['-24', '24'], 'antiWindup' => true,
                ],
            ],
            'links' => [['sp', 'sum.1'], ['plant', 'sum.2'], ['sum', 'reg'], ['reg', 'plant']],
            'constraints' => ['locked' => ['sp', 'plant']],
        ];
        $checks = [[
            'type' => 'servo_target',
            'target' => '90',
            'window' => '5',
            'atMs' => 4500,
            'maxOvershootPct' => '35',
            'maxOscillation' => '5',
        ]];
        $this->assertNull(verifier::validate_checks($checks));
        $r = verifier::grade($servo, $checks, json_encode($servo));
        $this->assertSame(1.0, $r['fraction']);

        // Impossible window fails.
        $tight = [['type' => 'servo_target', 'target' => '90', 'window' => '0.01', 'atMs' => 1000]];
        $r2 = verifier::grade($servo, $tight, json_encode($servo));
        $this->assertSame(0.0, $r2['fraction']);
    }

    /**
     * Grading measuring-chain wiring check (4-20 mA loop).
     */
    public function test_grade_wiring(): void {
        $model = [
            'schema' => 'controllab-v1',
            'meta' => ['dtMs' => 20, 'durationMs' => 10000],
            'plant' => ['type' => 'first_order', 'gain' => '1', 'tauMs' => 2000],
            'blocks' => [['id' => 'sp', 'type' => 'const', 'value' => '50']],
            'links' => [['sp', 'plant']],
            'wiring' => [
                'standard' => '4-20mA',
                'supplyV' => 24,
                'selectedRange' => '4-20mA',
                'connections' => [['psu.+', 'tx.+'], ['tx.-', 'ctrl.in+'], ['ctrl.in-', 'psu.-']],
            ],
        ];
        $checks = [['type' => 'wiring', 'standard' => '4-20mA']];
        $this->assertNull(verifier::validate_checks($checks));
        $this->assertSame(1.0, verifier::grade($model, $checks, json_encode($model))['fraction']);

        $bad = $model;
        $bad['wiring']['selectedRange'] = '0-10V';
        $this->assertSame(0.0, verifier::grade($model, $checks, json_encode($bad))['fraction']);
    }
}
