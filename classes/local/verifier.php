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
 * The server-side verifier of ControlLab questions. Phase A: topology and classification checks with weighted partial
 * credit. Time-domain simulation checks arrive in phase B.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_controllab\local;

/**
 * Grades a submitted model against the checks of a question.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class verifier {
    /** Supported check types through phase F. */
    public const CHECK_TYPES = [
        'topology', 'classify', 'step_response', 'stable', 'tune',
        'characteristic', 'fault_id', 'servo_target', 'wiring',
    ];

    /** Decimal-string (Q16) thresholds supported by step_response and tune checks. */
    private const STEP_Q_KEYS = [
        'maxOvershootPct', 'maxSteadyStateError', 'maxIae', 'minFinalY', 'maxFinalY', 'maxControl',
    ];

    /** Integer-ms thresholds supported by step_response and tune checks. */
    private const STEP_MS_KEYS = ['maxRiseTimeMs', 'maxSettling2Ms', 'maxSettling5Ms'];

    /**
     * Validate the checks of a question.
     *
     * @param mixed $checks decoded JSON
     * @param array|null $start the decoded start program
     * @return array|null null when valid, otherwise ['key' => lang string key, 'a' => placeholder]
     */
    public static function validate_checks($checks, ?array $start = null): ?array {
        if (!is_array($checks) || (count($checks) > 0 && !array_is_list($checks))) {
            return ['key' => 'error_checks', 'a' => 'json'];
        }
        foreach ($checks as $i => $check) {
            $err = self::validate_one_check($check, $i + 1);
            if ($err !== null) {
                return ['key' => 'error_checks', 'a' => $err];
            }
        }
        return null;
    }

    /**
     * Validate a single check entry.
     *
     * @param mixed $check check definition
     * @param int $num 1-based check number
     * @return string|null error detail or null
     */
    private static function validate_one_check($check, int $num): ?string {
        $prefix = 'check ' . $num;
        if (!is_array($check) || !is_string($check['type'] ?? null) || !in_array($check['type'], self::CHECK_TYPES, true)) {
            return $prefix . ' type';
        }
        if (array_key_exists('weight', $check)) {
            $w = $check['weight'];
            if ((!is_int($w) && !is_float($w)) || $w <= 0) {
                return $prefix . ' weight';
            }
        }
        if (array_key_exists('label', $check) && !is_string($check['label'])) {
            return $prefix . ' label';
        }
        if ($check['type'] === 'classify') {
            return self::validate_classify($check, $prefix);
        }
        if ($check['type'] === 'topology') {
            return self::validate_topology($check, $prefix);
        }
        if ($check['type'] === 'stable') {
            return self::validate_stable($check, $prefix);
        }
        if ($check['type'] === 'characteristic') {
            return self::validate_characteristic($check, $prefix);
        }
        if ($check['type'] === 'fault_id') {
            return self::validate_fault_id($check, $prefix);
        }
        if ($check['type'] === 'servo_target') {
            return self::validate_servo_target($check, $prefix);
        }
        if ($check['type'] === 'wiring') {
            if (array_key_exists('standard', $check) && !in_array($check['standard'], program::WIRING_STANDARDS, true)) {
                return $prefix . ' standard';
            }
            return null;
        }
        return self::validate_step_response($check, $prefix);
    }

    /**
     * Validate a servo_target check.
     *
     * @param array $check check definition
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_servo_target(array $check, string $prefix): ?string {
        if (fixed::parse($check['target'] ?? null) === null) {
            return $prefix . ' target';
        }
        $win = fixed::parse($check['window'] ?? null);
        if ($win === null || $win < 0) {
            return $prefix . ' window';
        }
        if (!is_int($check['atMs'] ?? null) || $check['atMs'] < 0) {
            return $prefix . ' atMs';
        }
        foreach (['maxOvershootPct', 'maxOscillation'] as $k) {
            if (array_key_exists($k, $check)) {
                $v = fixed::parse($check[$k]);
                if ($v === null || $v < 0) {
                    return $prefix . ' ' . $k;
                }
            }
        }
        if (array_key_exists('lockedIntact', $check) && !is_bool($check['lockedIntact'])) {
            return $prefix . ' lockedIntact';
        }
        return null;
    }

    /**
     * Validate a characteristic check.
     *
     * @param array $check check definition
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_characteristic(array $check, string $prefix): ?string {
        if (array_key_exists('minPoints', $check) && (!is_int($check['minPoints']) || $check['minPoints'] < 1)) {
            return $prefix . ' minPoints';
        }
        if (array_key_exists('tolerance', $check)) {
            $tol = fixed::parse($check['tolerance']);
            if ($tol === null || $tol < 0) {
                return $prefix . ' tolerance';
            }
        }
        if (array_key_exists('minSpanPct', $check)) {
            if (!is_int($check['minSpanPct']) || $check['minSpanPct'] < 0 || $check['minSpanPct'] > 100) {
                return $prefix . ' minSpanPct';
            }
        }
        foreach (['checkSensitivity', 'checkHysteresis'] as $k) {
            if (array_key_exists($k, $check)) {
                $obj = $check[$k];
                $exp = is_array($obj) ? fixed::parse($obj['expected'] ?? null) : null;
                $tol = is_array($obj) ? fixed::parse($obj['tolerance'] ?? null) : null;
                if ($exp === null || $tol === null || $tol < 0) {
                    return $prefix . ' ' . $k;
                }
            }
        }
        if (array_key_exists('expectedKind', $check) && !in_array($check['expectedKind'], program::SENSOR_KINDS, true)) {
            return $prefix . ' expectedKind';
        }
        return null;
    }

    /**
     * Validate a fault_id check.
     *
     * @param array $check check definition
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_fault_id(array $check, string $prefix): ?string {
        if (!in_array($check['expectedFault'] ?? null, sensors::FAULT_TYPES, true)) {
            return $prefix . ' expectedFault';
        }
        if (array_key_exists('requireReplaced', $check) && !is_bool($check['requireReplaced'])) {
            return $prefix . ' requireReplaced';
        }
        return null;
    }

    /**
     * Validate a stable check.
     *
     * @param array $check check definition
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_stable(array $check, string $prefix): ?string {
        foreach (['maxAbs', 'maxTailBand'] as $key) {
            if (array_key_exists($key, $check)) {
                $val = fixed::parse($check[$key]);
                if ($val === null || $val < 0) {
                    return $prefix . ' ' . $key;
                }
            }
        }
        return null;
    }

    /**
     * Validate a step_response or tune check.
     *
     * @param array $check check definition
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_step_response(array $check, string $prefix): ?string {
        $criteria = 0;
        foreach (self::STEP_Q_KEYS as $key) {
            if (array_key_exists($key, $check)) {
                $val = fixed::parse($check[$key]);
                if ($val === null || ($key !== 'minFinalY' && $key !== 'maxFinalY' && $val < 0)) {
                    return $prefix . ' ' . $key;
                }
                $criteria++;
            }
        }
        foreach (self::STEP_MS_KEYS as $key) {
            if (array_key_exists($key, $check)) {
                if (!is_int($check[$key]) || $check[$key] < 0) {
                    return $prefix . ' ' . $key;
                }
                $criteria++;
            }
        }
        return $criteria > 0 ? null : $prefix . ' empty';
    }

    /**
     * Validate a classify check.
     *
     * @param array $check check definition
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_classify(array $check, string $prefix): ?string {
        $exp = $check['expected'] ?? null;
        if (!is_array($exp) || count($exp) === 0 || array_is_list($exp)) {
            return $prefix . ' expected';
        }
        foreach ($exp as $key => $val) {
            if (!isset(program::CLASSIFICATION[$key]) || !in_array($val, program::CLASSIFICATION[$key], true)) {
                return $prefix . ' expected ' . $key;
            }
        }
        return null;
    }

    /**
     * Validate a topology check.
     *
     * @param array $check check definition
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_topology(array $check, string $prefix): ?string {
        $criteria = 0;
        foreach (['closedLoop', 'negativeFeedback', 'connectedToPlant', 'lockedIntact'] as $flag) {
            if (array_key_exists($flag, $check)) {
                if (!is_bool($check[$flag])) {
                    return $prefix . ' ' . $flag;
                }
                $criteria++;
            }
        }
        if (array_key_exists('requiredTypes', $check)) {
            $err = self::validate_required_types($check['requiredTypes'], $prefix);
            if ($err !== null) {
                return $err;
            }
            $criteria++;
        }
        if (array_key_exists('requiredLinks', $check)) {
            $err = self::validate_required_links($check['requiredLinks'], $prefix);
            if ($err !== null) {
                return $err;
            }
            $criteria++;
        }
        return $criteria > 0 ? null : $prefix . ' empty';
    }

    /**
     * Validate requiredTypes list in a topology check.
     *
     * @param mixed $list requiredTypes value
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_required_types($list, string $prefix): ?string {
        if (!is_array($list) || !array_is_list($list)) {
            return $prefix . ' requiredTypes';
        }
        foreach ($list as $item) {
            if (is_string($item)) {
                if (!isset(program::BLOCKS[$item])) {
                    return $prefix . ' requiredTypes';
                }
            } else if (is_array($item) && is_string($item['type'] ?? null) && isset(program::BLOCKS[$item['type']])) {
                if (array_key_exists('min', $item) && (!is_int($item['min']) || $item['min'] < 0)) {
                    return $prefix . ' requiredTypes';
                }
                if (array_key_exists('max', $item) && (!is_int($item['max']) || $item['max'] < 0)) {
                    return $prefix . ' requiredTypes';
                }
            } else {
                return $prefix . ' requiredTypes';
            }
        }
        return null;
    }

    /**
     * Validate requiredLinks list in a topology check.
     *
     * @param mixed $list requiredLinks value
     * @param string $prefix error prefix
     * @return string|null
     */
    private static function validate_required_links($list, string $prefix): ?string {
        if (!is_array($list) || !array_is_list($list)) {
            return $prefix . ' requiredLinks';
        }
        foreach ($list as $pair) {
            if (
                !is_array($pair) || !array_is_list($pair) || count($pair) !== 2
                || self::parse_endpoint_spec($pair[0]) === null
                || self::parse_endpoint_spec($pair[1]) === null
            ) {
                return $prefix . ' requiredLinks';
            }
        }
        return null;
    }

    /**
     * Parse an endpoint matcher spec: "id", "id.port", "@type" or "@type.port".
     *
     * @param mixed $spec endpoint spec
     * @return array|null ['kind' => 'id'|'type', 'name' => string, 'port' => int]
     */
    private static function parse_endpoint_spec($spec): ?array {
        if (!is_string($spec) || !preg_match('/^(@)?([A-Za-z][A-Za-z0-9_]*)(?:\.([1-4]))?$/D', $spec, $m)) {
            return null;
        }
        $istype = $m[1] === '@';
        $name = $m[2];
        if ($istype && !isset(program::BLOCKS[$name])) {
            return null;
        }
        $port = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0;
        return ['kind' => $istype ? 'type' : 'id', 'name' => $name, 'port' => $port];
    }

    /**
     * Grade a submitted program.
     *
     * @param array $template the decoded start program
     * @param array $checks the checks of the question
     * @param string $answer the submitted program JSON
     * @return array report: error (null or ['key', 'a']), blocks, results, fraction
     */
    public static function grade(array $template, array $checks, string $answer): array {
        $report = ['error' => null, 'blocks' => 0, 'results' => [], 'fraction' => 0.0];
        if (strlen($answer) > program::MAX_BYTES) {
            $report['error'] = ['key' => 'error_answer_size', 'a' => ''];
            return $report;
        }
        $program = json_decode($answer, true);
        $problem = program::validate($program);
        if ($problem !== null) {
            $report['error'] = ['key' => 'error_program', 'a' => $problem];
            return $report;
        }
        $report['blocks'] = count($program['blocks']);
        if (empty($checks)) {
            return $report;
        }
        $totalweight = 0.0;
        $earned = 0.0;
        $sim = null;
        foreach ($checks as $check) {
            $weight = (float) ($check['weight'] ?? 1.0);
            $type = $check['type'];
            if ($type === 'classify') {
                $passed = self::eval_classify($program, $check);
            } else if ($type === 'topology') {
                $passed = self::eval_topology($program, $template, $check);
            } else if ($type === 'characteristic') {
                $passed = self::eval_characteristic($program, $template, $check);
            } else if ($type === 'fault_id') {
                $passed = self::eval_fault_id($program, $check);
            } else if ($type === 'wiring') {
                $passed = self::eval_wiring($program, $check);
            } else {
                if ($sim === null) {
                    $sim = simulator::run($program);
                }
                if ($type === 'stable') {
                    $passed = self::eval_stable($sim['metrics'], $check);
                } else if ($type === 'step_response') {
                    $passed = self::eval_step_response($sim['metrics'], $check);
                } else if ($type === 'servo_target') {
                    $passed = self::eval_servo_target($program, $template, $sim, $check);
                } else {
                    $passed = self::locked_intact($program, $template) && self::eval_step_response($sim['metrics'], $check);
                }
            }
            $report['results'][] = [
                'type' => $type,
                'label' => $check['label'] ?? '',
                'passed' => $passed,
                'weight' => $weight,
            ];
            $totalweight += $weight;
            if ($passed) {
                $earned += $weight;
            }
        }
        $report['fraction'] = $totalweight > 0.0 ? $earned / $totalweight : 0.0;
        return $report;
    }

    /**
     * Evaluate a characteristic check (recorded points, span, sensitivity, hysteresis, catalog kind).
     *
     * @param array $program submitted model
     * @param array $template starting model
     * @param array $check check definition
     * @return bool
     */
    private static function eval_characteristic(array $program, array $template, array $check): bool {
        $sb = $program['sensorbench'] ?? [];
        if (!is_array($sb)) {
            return false;
        }
        if (isset($check['expectedKind']) && ($sb['selectedKind'] ?? null) !== $check['expectedKind']) {
            return false;
        }
        foreach (['checkSensitivity' => 'sensitivity', 'checkHysteresis' => 'hysteresis'] as $ck => $field) {
            if (isset($check[$ck])) {
                $got = fixed::parse($sb[$field] ?? null);
                $exp = fixed::parse($check[$ck]['expected']);
                $tol = fixed::parse($check[$ck]['tolerance']);
                if ($got === null || abs(fixed::sub($got, $exp)) > $tol) {
                    return false;
                }
            }
        }
        $needsamples = array_key_exists('minPoints', $check) || array_key_exists('tolerance', $check)
            || array_key_exists('minSpanPct', $check)
            || (!isset($check['expectedKind']) && !isset($check['checkSensitivity']) && !isset($check['checkHysteresis']));
        if (!$needsamples) {
            return true;
        }
        $samples = $sb['samples'] ?? [];
        $minpts = $check['minPoints'] ?? 3;
        if (!is_array($samples) || count($samples) < $minpts) {
            return false;
        }
        $sensor = self::find_sensor($template) ?? self::find_sensor($program);
        if ($sensor === null) {
            return false;
        }
        $tol = fixed::parse($check['tolerance'] ?? '0.2');
        $minx = null;
        $maxx = null;
        foreach ($samples as $idx => $s) {
            $xq = fixed::parse($s['x']);
            $yq = fixed::parse($s['y']);
            $dir = $s['dir'] ?? 'up';
            $expected = sensors::eval_sensor($sensor, $xq, $dir, $idx);
            if (abs(fixed::sub($yq, $expected)) > $tol) {
                return false;
            }
            $minx = $minx === null ? $xq : min($minx, $xq);
            $maxx = $maxx === null ? $xq : max($maxx, $xq);
        }
        if (isset($check['minSpanPct']) && $check['minSpanPct'] > 0) {
            $spec = sensors::CATALOG[$sensor['kind'] ?? 'linear'] ?? sensors::CATALOG['linear'];
            $full = fixed::sub(fixed::parse($spec['max']), fixed::parse($spec['min']));
            $need = fixed::div(fixed::mul($full, $check['minSpanPct'] * fixed::ONE), 100 * fixed::ONE);
            if (fixed::sub($maxx, $minx) < $need) {
                return false;
            }
        }
        return true;
    }

    /**
     * Find the first sensor block in a model.
     *
     * @param array $model decoded model
     * @return array|null
     */
    private static function find_sensor(array $model): ?array {
        foreach ($model['blocks'] ?? [] as $b) {
            if (($b['type'] ?? '') === 'sensor') {
                return $b;
            }
        }
        return null;
    }

    /**
     * Evaluate a measuring-chain wiring check (same rules as filter_controllab/engine/wiringcheck.js).
     *
     * @param array $program submitted model
     * @param array $check check definition
     * @return bool
     */
    private static function eval_wiring(array $program, array $check): bool {
        $w = $program['wiring'] ?? null;
        if (!is_array($w)) {
            return false;
        }
        $std = $check['standard'] ?? ($w['standard'] ?? null);
        if (($w['selectedRange'] ?? null) !== $std) {
            return false;
        }
        $edgekey = static function (string $a, string $b): string {
            return $a < $b ? $a . '|' . $b : $b . '|' . $a;
        };
        $conns = [];
        foreach ($w['connections'] ?? [] as $pair) {
            $conns[$edgekey($pair[0], $pair[1])] = true;
        }
        if (isset($conns[$edgekey('psu.+', 'psu.-')])) {
            return false;
        }
        $reversed = [
            ['psu.+', 'tx.-'], ['psu.+', 'ctrl.in-'], ['psu.-', 'tx.+'],
            ['amp.out+', 'ctrl.in-'], ['amp.out-', 'ctrl.in+'],
        ];
        foreach ($reversed as $pair) {
            if (isset($conns[$edgekey($pair[0], $pair[1])])) {
                return false;
            }
        }
        $required = $std === '0-10V'
            ? [
                ['psu.+', 'tx.+'], ['psu.-', 'tx.-'], ['tx.out', 'amp.in+'],
                ['amp.in-', 'psu.-'], ['amp.out+', 'ctrl.in+'], ['amp.out-', 'ctrl.in-'],
            ]
            : [['psu.+', 'tx.+'], ['tx.-', 'ctrl.in+'], ['ctrl.in-', 'psu.-']];
        foreach ($required as $pair) {
            if (!isset($conns[$edgekey($pair[0], $pair[1])])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Evaluate a servo_target check: output stays inside [target - window, target + window] for t >= atMs,
     * with optional overshoot, oscillation and locked-block constraints.
     *
     * @param array $program submitted model
     * @param array $template starting model
     * @param array $sim result of simulator::run()
     * @param array $check check definition
     * @return bool
     */
    private static function eval_servo_target(array $program, array $template, array $sim, array $check): bool {
        if ($sim['metrics']['saturated']) {
            return false;
        }
        $checklocks = $check['lockedIntact'] ?? (!empty($template['constraints']['locked']));
        if ($checklocks && !self::locked_intact($program, $template)) {
            return false;
        }
        if (
            array_key_exists('maxOvershootPct', $check)
            && $sim['metrics']['overshootPct'] > fixed::parse($check['maxOvershootPct'])
        ) {
            return false;
        }
        $target = fixed::parse($check['target']);
        $win = fixed::parse($check['window']);
        $atms = $check['atMs'];
        $miny = null;
        $maxy = null;
        foreach ($sim['samples'] as $s) {
            if ($s['tMs'] < $atms) {
                continue;
            }
            if (abs(fixed::sub($s['y'], $target)) > $win) {
                return false;
            }
            $miny = $miny === null ? $s['y'] : min($miny, $s['y']);
            $maxy = $maxy === null ? $s['y'] : max($maxy, $s['y']);
        }
        if ($miny === null) {
            return false;
        }
        if (
            array_key_exists('maxOscillation', $check)
            && fixed::sub($maxy, $miny) > fixed::parse($check['maxOscillation'])
        ) {
            return false;
        }
        return true;
    }

    /**
     * Evaluate a fault_id check.
     *
     * @param array $program submitted model
     * @param array $check check definition
     * @return bool
     */
    private static function eval_fault_id(array $program, array $check): bool {
        $sb = $program['sensorbench'] ?? [];
        if (!is_array($sb) || ($sb['faultGuess'] ?? null) !== $check['expectedFault']) {
            return false;
        }
        if (!empty($check['requireReplaced'])) {
            if (empty($sb['replaced'])) {
                return false;
            }
            $sensor = self::find_sensor($program);
            if ($sensor !== null && isset($sensor['fault']) && ($sensor['fault']['type'] ?? 'none') !== 'none') {
                return false;
            }
        }
        return true;
    }

    /**
     * Evaluate a stable check against simulated metrics.
     *
     * @param array $metrics result of simulator::run()['metrics']
     * @param array $check check definition
     * @return bool
     */
    private static function eval_stable(array $metrics, array $check): bool {
        if ($metrics['saturated']) {
            return false;
        }
        $maxabs = fixed::parse($check['maxAbs'] ?? '10000');
        $maxtail = fixed::parse($check['maxTailBand'] ?? '2');
        return $metrics['maxAbsY'] <= $maxabs && $metrics['tailBand'] <= $maxtail;
    }

    /**
     * Evaluate step_response thresholds against simulated metrics.
     *
     * @param array $metrics result of simulator::run()['metrics']
     * @param array $check check definition
     * @return bool
     */
    private static function eval_step_response(array $metrics, array $check): bool {
        if ($metrics['saturated']) {
            return false;
        }
        $maxchecks = [
            'maxOvershootPct' => $metrics['overshootPct'],
            'maxSteadyStateError' => $metrics['steadyStateError'],
            'maxIae' => $metrics['iae'],
            'maxFinalY' => $metrics['finalY'],
            'maxControl' => $metrics['maxAbsU'],
        ];
        foreach ($maxchecks as $key => $actual) {
            if (array_key_exists($key, $check) && $actual > fixed::parse($check[$key])) {
                return false;
            }
        }
        if (array_key_exists('minFinalY', $check) && $metrics['finalY'] < fixed::parse($check['minFinalY'])) {
            return false;
        }
        $mschecks = [
            'maxRiseTimeMs' => $metrics['riseTimeMs'],
            'maxSettling2Ms' => $metrics['settling2Ms'],
            'maxSettling5Ms' => $metrics['settling5Ms'],
        ];
        foreach ($mschecks as $key => $actual) {
            if (array_key_exists($key, $check) && ($actual === null || $actual > $check[$key])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Evaluate a classify check.
     *
     * @param array $program submitted model
     * @param array $check check definition
     * @return bool
     */
    private static function eval_classify(array $program, array $check): bool {
        $cls = $program['classification'] ?? [];
        if (!is_array($cls)) {
            return false;
        }
        foreach ($check['expected'] as $key => $expected) {
            if (($cls[$key] ?? null) !== $expected) {
                return false;
            }
        }
        return true;
    }

    /**
     * Evaluate a topology check.
     *
     * @param array $program submitted model
     * @param array $template starting model
     * @param array $check check definition
     * @return bool
     */
    private static function eval_topology(array $program, array $template, array $check): bool {
        $topo = program::analyze_topology($program);
        if (array_key_exists('closedLoop', $check) && $topo['closedLoop'] !== $check['closedLoop']) {
            return false;
        }
        if (array_key_exists('negativeFeedback', $check) && $topo['negativeFeedback'] !== $check['negativeFeedback']) {
            return false;
        }
        if (array_key_exists('connectedToPlant', $check) && $topo['hasSourceToPlant'] !== $check['connectedToPlant']) {
            return false;
        }
        $checklocks = $check['lockedIntact'] ?? (!empty($template['constraints']['locked']));
        if ($checklocks && !self::locked_intact($program, $template)) {
            return false;
        }
        if (isset($check['requiredTypes']) && !self::matches_types($program, $check['requiredTypes'])) {
            return false;
        }
        if (isset($check['requiredLinks']) && !self::matches_links($program, $check['requiredLinks'])) {
            return false;
        }
        return true;
    }

    /**
     * Check that every locked block (and plant if locked) in the template is preserved in the submitted model.
     *
     * @param array $program submitted model
     * @param array $template starting model
     * @return bool
     */
    private static function locked_intact(array $program, array $template): bool {
        $locked = $template['constraints']['locked'] ?? [];
        if (empty($locked)) {
            return true;
        }
        $subblocks = [];
        foreach ($program['blocks'] as $b) {
            $subblocks[$b['id']] = $b;
        }
        $tplblocks = [];
        foreach ($template['blocks'] ?? [] as $b) {
            $tplblocks[$b['id']] = $b;
        }
        foreach ($locked as $id) {
            if ($id === program::PLANT_ID) {
                if (!self::same_node($template['plant'] ?? [], $program['plant'])) {
                    return false;
                }
            } else if (isset($tplblocks[$id])) {
                if (!isset($subblocks[$id]) || !self::same_node($tplblocks[$id], $subblocks[$id])) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * True when two nodes have the same type and parameters (ignoring layout coordinates x, y).
     *
     * @param array $a template node
     * @param array $b submitted node
     * @return bool
     */
    private static function same_node(array $a, array $b): bool {
        unset($a['x'], $a['y'], $b['x'], $b['y']);
        ksort($a);
        ksort($b);
        return $a === $b;
    }

    /**
     * Check requiredTypes counts against program blocks.
     *
     * @param array $program submitted model
     * @param array $reqs requiredTypes list
     * @return bool
     */
    private static function matches_types(array $program, array $reqs): bool {
        $counts = [];
        foreach ($program['blocks'] as $b) {
            $counts[$b['type']] = ($counts[$b['type']] ?? 0) + 1;
        }
        foreach ($reqs as $req) {
            if (is_string($req)) {
                if (($counts[$req] ?? 0) < 1) {
                    return false;
                }
            } else {
                $c = $counts[$req['type']] ?? 0;
                $min = $req['min'] ?? 1;
                if ($c < $min || (isset($req['max']) && $c > $req['max'])) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Check that every requiredLink pair matches at least one link in the submitted model.
     *
     * @param array $program submitted model
     * @param array $reqs requiredLinks list
     * @return bool
     */
    private static function matches_links(array $program, array $reqs): bool {
        $types = [];
        foreach ($program['blocks'] as $b) {
            $types[$b['id']] = $b['type'];
        }
        foreach ($reqs as $pair) {
            $fromspec = self::parse_endpoint_spec($pair[0]);
            $tospec = self::parse_endpoint_spec($pair[1]);
            $found = false;
            foreach ($program['links'] as $link) {
                $fromep = program::endpoint($link[0]);
                $toep = program::endpoint($link[1]);
                if (
                    self::endpoint_matches($fromep, $fromspec, $types)
                    && self::endpoint_matches($toep, $tospec, $types)
                ) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return false;
            }
        }
        return true;
    }

    /**
     * True when a concrete link endpoint [id, port] matches a parsed spec.
     *
     * @param array $ep [id, port]
     * @param array $spec ['kind' => 'id'|'type', 'name' => string, 'port' => int]
     * @param array $types block id => block type
     * @return bool
     */
    private static function endpoint_matches(array $ep, array $spec, array $types): bool {
        if ($spec['kind'] === 'id') {
            if ($ep[0] !== $spec['name']) {
                return false;
            }
        } else if (($types[$ep[0]] ?? null) !== $spec['name']) {
            return false;
        }
        return $spec['port'] === 0 || $ep[1] === $spec['port'];
    }
}
