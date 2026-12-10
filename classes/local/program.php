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
 * The controllab-v1 model on the server: validation and topology analysis. The twin of amd/src/engine/model.js in
 * filter_controllab; both run tests/fixtures/model-cases.json and must give the same text for the first problem.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_controllab\local;

/**
 * A controllab-v1 model: meta, one plant, blocks and links.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class program {
    /** Largest accepted model JSON in bytes. */
    public const MAX_BYTES = 65536;

    /** Schema name. */
    public const SCHEMA = 'controllab-v1';

    /** Id of the plant in links. */
    public const PLANT_ID = 'plant';

    /** Largest time in milliseconds. */
    private const MAX_MS = 600000;

    /** Maximum length of a signal label on a link. */
    private const MAX_SIGNAL_LABEL = 32;

    /** Parameters of every plant type: q = decimal strings, ms = integer milliseconds. */
    public const PLANTS = [
        'first_order' => ['q' => ['gain'], 'ms' => ['tauMs']],
        'first_order_dead' => ['q' => ['gain'], 'ms' => ['tauMs', 'deadMs']],
        'second_order' => ['q' => ['gain'], 'ms' => ['tau1Ms', 'tau2Ms']],
        'integrator' => ['q' => ['gain'], 'ms' => []],
        'dc_speed' => ['q' => ['gain'], 'ms' => ['tauMs']],
        'dc_position' => ['q' => ['gain'], 'ms' => ['tauMs']],
    ];

    /** Parameters of every block type. A source block has no input. */
    public const BLOCKS = [
        'step' => ['q' => ['from', 'to'], 'ms' => ['atMs'], 'source' => true],
        'ramp' => ['q' => ['from', 'to'], 'ms' => ['atMs', 'durMs'], 'source' => true],
        'const' => ['q' => ['value'], 'ms' => [], 'source' => true],
        'sum' => ['q' => [], 'ms' => [], 'source' => false],
        'gain' => ['q' => ['k'], 'ms' => [], 'source' => false],
        'saturation' => ['q' => ['lo', 'hi'], 'ms' => [], 'source' => false],
        'pid' => ['q' => ['kp', 'ti', 'td'], 'ms' => [], 'source' => false],
        'relay' => ['q' => ['low', 'high', 'on', 'off'], 'ms' => [], 'source' => false],
        'fuzzy' => ['q' => ['eMax', 'deMax', 'uMax'], 'ms' => [], 'source' => false],
        'sensor' => ['q' => [], 'ms' => [], 'source' => false],
    ];

    /** Sensor kinds known to the current phase. */
    public const SENSOR_KINDS = [
        'linear', 'pt100', 'ntc', 'thermocouple', 'potentiometer',
        'encoder', 'tachogenerator', 'pressure', 'level', 'flow',
    ];

    /** Allowed values of the optional classification object. */
    public const CLASSIFICATION = [
        'loop' => ['open', 'closed'],
        'domain' => ['analog', 'digital'],
        'signal' => ['continuous', 'discrete', 'binary'],
    ];

    /** Allowed editor modes in constraints.mode. */
    public const MODES = ['sandbox', 'readonly', 'classify', 'sensorbench', 'wiring'];

    /** Allowed process scene types in meta.scene. */
    public const SCENES = ['boiler', 'tank', 'flow', 'pressure', 'humidity', 'lighting'];

    /** Allowed wiring standards. */
    public const WIRING_STANDARDS = ['4-20mA', '0-10V'];

    /** Allowed terminals in measuring-chain wiring exercises. */
    public const WIRING_TERMINALS = [
        'psu.+', 'psu.-', 'tx.+', 'tx.-', 'tx.out',
        'amp.in+', 'amp.in-', 'amp.out+', 'amp.out-', 'ctrl.in+', 'ctrl.in-',
    ];

    /**
     * Validate a decoded model.
     *
     * @param mixed $model decoded JSON
     * @return string|null null when valid, otherwise a short English description of the first problem
     */
    public static function validate($model): ?string {
        if (!is_array($model) || ($model['schema'] ?? null) !== self::SCHEMA) {
            return 'schema';
        }
        if (!isset($model['blocks'], $model['links']) || !is_array($model['blocks']) || !is_array($model['links'])) {
            return 'structure';
        }
        $problem = self::bad_head($model);
        if ($problem !== null) {
            return $problem;
        }
        $nodes = [];
        $problem = self::bad_blocks(array_values($model['blocks']), $nodes);
        if ($problem !== null) {
            return $problem;
        }
        $links = array_values($model['links']);
        $problem = self::bad_links($links, $nodes);
        if ($problem !== null) {
            return $problem;
        }
        if (self::has_algebraic_loop($links)) {
            return 'algebraic loop';
        }
        return self::bad_extras($model);
    }

    /**
     * Split a link endpoint "id" or "id.port".
     *
     * @param mixed $text
     * @return array|null [id, port] (port 0 when absent) or null
     */
    public static function endpoint($text): ?array {
        if (!is_string($text) || !preg_match('/^([A-Za-z][A-Za-z0-9_]*)(?:\.([1-4]))?$/D', $text, $m)) {
            return null;
        }
        return [$m[1], isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0];
    }

    /**
     * Structural topology analysis of a valid controllab-v1 model.
     *
     * @param array $model valid decoded model
     * @return array ['closedLoop' => bool, 'negativeFeedback' => bool, 'hasSourceToPlant' => bool]
     */
    public static function analyze_topology(array $model): array {
        $adj = [];
        $edges = [];
        foreach ($model['links'] as $link) {
            $a = self::endpoint($link[0])[0];
            $t = self::endpoint($link[1]);
            $adj[$a][] = $t[0];
            $edges[] = ['from' => $a, 'to' => $t[0], 'port' => max($t[1], 1)];
        }
        $fromplant = self::reachable($adj, self::PLANT_ID, true);
        $closedloop = isset($fromplant[self::PLANT_ID]);
        $byid = [];
        foreach ($model['blocks'] as $block) {
            $byid[$block['id']] = $block;
        }
        $negfb = false;
        if ($closedloop) {
            foreach ($edges as $edge) {
                $target = $byid[$edge['to']] ?? null;
                $isminus = $target !== null && $target['type'] === 'sum'
                    && ($target['signs'][$edge['port'] - 1] ?? '') === '-';
                if ($isminus && ($edge['from'] === self::PLANT_ID || isset($fromplant[$edge['from']]))) {
                    $toplant = self::reachable($adj, $target['id'], true);
                    if (isset($toplant[self::PLANT_ID])) {
                        $negfb = true;
                        break;
                    }
                }
            }
        }
        $hassource = false;
        foreach ($model['blocks'] as $block) {
            if (!empty(self::BLOCKS[$block['type']]['source'])) {
                $reach = self::reachable($adj, $block['id'], true);
                if (isset($reach[self::PLANT_ID])) {
                    $hassource = true;
                    break;
                }
            }
        }
        return [
            'closedLoop' => $closedloop,
            'negativeFeedback' => $negfb,
            'hasSourceToPlant' => $hassource,
        ];
    }

    /**
     * Reachable node ids starting from one node.
     *
     * @param array $adj adjacency list
     * @param string $start starting node id
     * @param bool $stopatplant do not traverse out of PLANT_ID after starting
     * @return array set of reachable ids (id => true)
     */
    private static function reachable(array $adj, string $start, bool $stopatplant): array {
        $seen = [];
        $queue = $adj[$start] ?? [];
        while (!empty($queue)) {
            $cur = array_shift($queue);
            if (isset($seen[$cur])) {
                continue;
            }
            $seen[$cur] = true;
            if (!$stopatplant || $cur !== self::PLANT_ID) {
                foreach ($adj[$cur] ?? [] as $next) {
                    $queue[] = $next;
                }
            }
        }
        return $seen;
    }

    /**
     * True for an integer number of milliseconds in range.
     *
     * @param mixed $value
     * @return bool
     */
    private static function is_ms($value): bool {
        return is_int($value) && $value >= 0 && $value <= self::MAX_MS;
    }

    /**
     * Check optional x/y layout coordinates on a node.
     *
     * @param array $node
     * @return string|null
     */
    private static function bad_coords(array $node): ?string {
        foreach (['x', 'y'] as $key) {
            if (array_key_exists($key, $node)) {
                $val = $node[$key];
                if (!is_int($val) || $val < 0 || $val > 10000) {
                    return $key;
                }
            }
        }
        return null;
    }

    /**
     * The first bad numeric parameter of a plant or a block.
     *
     * @param array $node
     * @param array $spec entry of PLANTS or BLOCKS
     * @return string|null
     */
    private static function bad_param(array $node, array $spec): ?string {
        foreach ($spec['q'] as $key) {
            if (fixed::parse($node[$key] ?? null) === null) {
                return $key;
            }
        }
        foreach ($spec['ms'] as $key) {
            if (!self::is_ms($node[$key] ?? null)) {
                return $key;
            }
        }
        return null;
    }

    /**
     * Check optional sensor-specific fields.
     *
     * @param array $block
     * @return string|null
     */
    private static function bad_sensor(array $block): ?string {
        if (array_key_exists('kind', $block) && !in_array($block['kind'], self::SENSOR_KINDS, true)) {
            return 'kind';
        }
        if (array_key_exists('offset', $block) && fixed::parse($block['offset']) === null) {
            return 'offset';
        }
        if (array_key_exists('hysteresis', $block)) {
            $h = fixed::parse($block['hysteresis']);
            if ($h === null || $h < 0) {
                return 'hysteresis';
            }
        }
        if (array_key_exists('drift', $block) && fixed::parse($block['drift']) === null) {
            return 'drift';
        }
        if (array_key_exists('fault', $block)) {
            $f = $block['fault'];
            if (
                !is_array($f) || (count($f) > 0 && array_is_list($f))
                || !in_array($f['type'] ?? null, sensors::FAULT_TYPES, true)
            ) {
                return 'fault';
            }
            if (array_key_exists('value', $f) && fixed::parse($f['value']) === null) {
                return 'fault';
            }
        }
        return null;
    }

    /**
     * Check fuzzy block fields (positive scales, size 3 or 5, valid rules array).
     *
     * @param array $block
     * @return string|null
     */
    private static function bad_fuzzy(array $block): ?string {
        if (fixed::parse($block['eMax']) <= 0 || fixed::parse($block['deMax']) <= 0 || fixed::parse($block['uMax']) <= 0) {
            return 'eMax';
        }
        $size = $block['size'] ?? null;
        if ($size !== 3 && $size !== 5) {
            return 'size';
        }
        $maxl = intdiv($size - 1, 2);
        $rules = $block['rules'] ?? null;
        if (!is_array($rules) || !array_is_list($rules) || count($rules) !== $size * $size) {
            return 'rules';
        }
        foreach ($rules as $v) {
            if (!is_int($v) || $v < -$maxl || $v > $maxl) {
                return 'rules';
            }
        }
        return null;
    }

    /**
     * Check one block beyond its numeric parameters.
     *
     * @param array $block
     * @return string|null
     */
    private static function bad_block(array $block): ?string {
        $type = $block['type'];
        if ($type === 'sum' && !(is_string($block['signs'] ?? null) && preg_match('/^[+-]{2,4}$/D', $block['signs']))) {
            return 'signs';
        }
        if ($type === 'pid') {
            if (array_key_exists('limits', $block)) {
                $limits = $block['limits'];
                $ok = is_array($limits) && array_is_list($limits);
                $lo = $ok ? fixed::parse($limits[0] ?? null) : null;
                $hi = $ok ? fixed::parse($limits[1] ?? null) : null;
                if ($lo === null || $hi === null || $lo >= $hi) {
                    return 'limits';
                }
            }
            if (array_key_exists('antiWindup', $block) && !is_bool($block['antiWindup'])) {
                return 'antiWindup';
            }
        }
        if ($type === 'relay' && fixed::parse($block['on']) <= fixed::parse($block['off'])) {
            return 'on';
        }
        if ($type === 'saturation' && fixed::parse($block['lo']) >= fixed::parse($block['hi'])) {
            return 'lo';
        }
        if ($type === 'sensor') {
            $serr = self::bad_sensor($block);
            if ($serr !== null) {
                return $serr;
            }
        }
        if ($type === 'fuzzy') {
            $ferr = self::bad_fuzzy($block);
            if ($ferr !== null) {
                return $ferr;
            }
        }
        return self::bad_coords($block);
    }

    /**
     * Check optional plant extras (load disturbance, tachogenerator kv, armature uMax).
     *
     * @param array $plant
     * @return string|null
     */
    private static function bad_plant_extras(array $plant): ?string {
        if (array_key_exists('load', $plant)) {
            $l = $plant['load'];
            if (
                !is_array($l) || (count($l) > 0 && array_is_list($l))
                || !self::is_ms($l['atMs'] ?? null) || fixed::parse($l['value'] ?? null) === null
            ) {
                return 'load';
            }
        }
        if (array_key_exists('kv', $plant)) {
            $kv = fixed::parse($plant['kv']);
            if ($kv === null || $kv < 0) {
                return 'kv';
            }
        }
        if (array_key_exists('uMax', $plant)) {
            $umax = fixed::parse($plant['uMax']);
            if ($umax === null || $umax <= 0) {
                return 'uMax';
            }
        }
        return null;
    }

    /**
     * Check optional meta.digital section.
     *
     * @param mixed $dig
     * @param int $dt
     * @return string|null
     */
    private static function bad_digital($dig, int $dt): ?string {
        if (!is_array($dig) || (count($dig) > 0 && array_is_list($dig))) {
            return 'meta digital';
        }
        $sm = $dig['sampleMs'] ?? null;
        if (!is_int($sm) || $sm < $dt || $sm > 10000 || $sm % $dt !== 0) {
            return 'meta digital sampleMs';
        }
        if (array_key_exists('adcBits', $dig)) {
            $bits = $dig['adcBits'];
            if (!is_int($bits) || ($bits !== 0 && ($bits < 2 || $bits > 16))) {
                return 'meta digital adcBits';
            }
        }
        $lo = array_key_exists('adcMin', $dig) ? fixed::parse($dig['adcMin']) : fixed::parse('0');
        $hi = array_key_exists('adcMax', $dig) ? fixed::parse($dig['adcMax']) : fixed::parse('100');
        if ($lo === null || $hi === null || $lo >= $hi) {
            return 'meta digital adcMin';
        }
        return null;
    }

    /**
     * Check the meta object and the plant.
     *
     * @param array $model
     * @return string|null
     */
    private static function bad_head(array $model): ?string {
        $meta = $model['meta'] ?? null;
        if (!is_array($meta) || !is_int($meta['dtMs'] ?? null) || $meta['dtMs'] < 1 || $meta['dtMs'] > 100) {
            return 'meta dtMs';
        }
        $dt = $meta['dtMs'];
        $duration = $meta['durationMs'] ?? null;
        if (!is_int($duration) || $duration < $dt || $duration > self::MAX_MS) {
            return 'meta durationMs';
        }
        if (array_key_exists('description', $meta) && !is_string($meta['description'])) {
            return 'meta description';
        }
        if (array_key_exists('scene', $meta) && !in_array($meta['scene'], self::SCENES, true)) {
            return 'meta scene';
        }
        if (array_key_exists('digital', $meta)) {
            $derr = self::bad_digital($meta['digital'], $dt);
            if ($derr !== null) {
                return $derr;
            }
        }
        $plant = $model['plant'] ?? null;
        if (!is_array($plant) || !is_string($plant['type'] ?? null) || !isset(self::PLANTS[$plant['type']])) {
            return 'plant type';
        }
        $spec = self::PLANTS[$plant['type']];
        $bad = self::bad_param($plant, $spec) ?? self::bad_plant_extras($plant) ?? self::bad_coords($plant);
        if ($bad !== null) {
            return 'plant ' . $bad;
        }
        foreach ($spec['ms'] as $key) {
            $minimum = $key === 'deadMs' ? 0 : 5 * $dt;
            if ($plant[$key] < $minimum || ($key === 'deadMs' && $plant[$key] % $dt !== 0)) {
                return 'plant ' . $key;
            }
        }
        return null;
    }

    /**
     * Check every block and collect them by id.
     *
     * @param array $blocks
     * @param array $nodes receives id => block
     * @return string|null
     */
    private static function bad_blocks(array $blocks, array &$nodes): ?string {
        foreach ($blocks as $i => $block) {
            $id = is_array($block) ? ($block['id'] ?? null) : null;
            if (!is_string($id) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $id) || $id === self::PLANT_ID || isset($nodes[$id])) {
                return 'block ' . ($i + 1);
            }
            if (!is_string($block['type'] ?? null) || !isset(self::BLOCKS[$block['type']])) {
                return 'block ' . $id . ' type';
            }
            $bad = self::bad_param($block, self::BLOCKS[$block['type']]) ?? self::bad_block($block);
            if ($bad !== null) {
                return 'block ' . $id . ' ' . $bad;
            }
            $nodes[$id] = $block;
        }
        return null;
    }

    /**
     * Check the links.
     *
     * @param array $links
     * @param array $nodes id => block
     * @return string|null
     */
    private static function bad_links(array $links, array $nodes): ?string {
        $used = [];
        foreach ($links as $i => $link) {
            $label = 'link ' . ($i + 1);
            $oklen = is_array($link) && array_is_list($link) && (count($link) === 2 || count($link) === 3);
            if (!$oklen || (count($link) === 3 && (!is_string($link[2]) || strlen($link[2]) > self::MAX_SIGNAL_LABEL))) {
                return $label;
            }
            $from = self::endpoint($link[0]);
            $to = $from ? self::endpoint($link[1]) : null;
            if (!$from || !$to || $from[1] !== 0 || ($from[0] !== self::PLANT_ID && !isset($nodes[$from[0]]))) {
                return $label;
            }
            $target = $nodes[$to[0]] ?? null;
            if ($to[0] !== self::PLANT_ID && !$target) {
                return $label;
            }
            $inputs = $to[0] === self::PLANT_ID ? 1 : ($target['type'] === 'sum' ? strlen($target['signs']) : 1);
            $source = $to[0] !== self::PLANT_ID && self::BLOCKS[$target['type']]['source'];
            if ($source || $to[1] > $inputs || ($to[1] === 0 && $inputs > 1)) {
                return $label . ' target';
            }
            $key = $to[0] . '.' . max($to[1], 1);
            if (isset($used[$key])) {
                return $label . ' duplicate input';
            }
            $used[$key] = true;
        }
        return null;
    }

    /**
     * Check optional sensorbench section.
     *
     * @param mixed $sb
     * @return string|null
     */
    private static function bad_sensorbench($sb): ?string {
        if (!is_array($sb) || (count($sb) > 0 && array_is_list($sb))) {
            return 'sensorbench';
        }
        if (array_key_exists('samples', $sb)) {
            if (!is_array($sb['samples']) || !array_is_list($sb['samples']) || count($sb['samples']) > 200) {
                return 'sensorbench samples';
            }
            foreach ($sb['samples'] as $s) {
                if (!is_array($s) || fixed::parse($s['x'] ?? null) === null || fixed::parse($s['y'] ?? null) === null) {
                    return 'sensorbench samples';
                }
                if (array_key_exists('dir', $s) && $s['dir'] !== 'up' && $s['dir'] !== 'down') {
                    return 'sensorbench samples';
                }
            }
        }
        if (array_key_exists('sensitivity', $sb) && fixed::parse($sb['sensitivity']) === null) {
            return 'sensorbench sensitivity';
        }
        if (array_key_exists('hysteresis', $sb) && fixed::parse($sb['hysteresis']) === null) {
            return 'sensorbench hysteresis';
        }
        if (array_key_exists('selectedKind', $sb) && !in_array($sb['selectedKind'], self::SENSOR_KINDS, true)) {
            return 'sensorbench selectedKind';
        }
        if (array_key_exists('faultGuess', $sb) && !in_array($sb['faultGuess'], sensors::FAULT_TYPES, true)) {
            return 'sensorbench faultGuess';
        }
        if (array_key_exists('replaced', $sb) && !is_bool($sb['replaced'])) {
            return 'sensorbench replaced';
        }
        return null;
    }

    /**
     * Check optional wiring section.
     *
     * @param mixed $w
     * @return string|null
     */
    private static function bad_wiring($w): ?string {
        if (!is_array($w) || (count($w) > 0 && array_is_list($w))) {
            return 'wiring';
        }
        if (!in_array($w['standard'] ?? null, self::WIRING_STANDARDS, true)) {
            return 'wiring standard';
        }
        $sup = $w['supplyV'] ?? null;
        if ($sup !== 12 && $sup !== 24) {
            return 'wiring supplyV';
        }
        if (array_key_exists('selectedRange', $w) && !in_array($w['selectedRange'], self::WIRING_STANDARDS, true)) {
            return 'wiring selectedRange';
        }
        $conns = $w['connections'] ?? null;
        if (!is_array($conns) || !array_is_list($conns) || count($conns) > 20) {
            return 'wiring connections';
        }
        foreach ($conns as $pair) {
            if (
                !is_array($pair) || !array_is_list($pair) || count($pair) !== 2
                || !in_array($pair[0], self::WIRING_TERMINALS, true)
                || !in_array($pair[1], self::WIRING_TERMINALS, true)
                || $pair[0] === $pair[1]
            ) {
                return 'wiring connections';
            }
        }
        return null;
    }

    /**
     * Check optional classification, constraints, sensorbench and wiring sections.
     *
     * @param array $model
     * @return string|null
     */
    private static function bad_extras(array $model): ?string {
        if (array_key_exists('classification', $model)) {
            $cls = $model['classification'];
            if (!is_array($cls) || (count($cls) > 0 && array_is_list($cls))) {
                return 'classification';
            }
            foreach (self::CLASSIFICATION as $key => $allowed) {
                if (array_key_exists($key, $cls) && !in_array($cls[$key], $allowed, true)) {
                    return 'classification ' . $key;
                }
            }
        }
        if (array_key_exists('constraints', $model)) {
            $con = $model['constraints'];
            if (!is_array($con) || (count($con) > 0 && array_is_list($con))) {
                return 'constraints';
            }
            if (array_key_exists('locked', $con)) {
                if (!is_array($con['locked']) || !array_is_list($con['locked'])) {
                    return 'constraints locked';
                }
                foreach ($con['locked'] as $id) {
                    if (!is_string($id)) {
                        return 'constraints locked';
                    }
                }
            }
            if (array_key_exists('mode', $con) && !in_array($con['mode'], self::MODES, true)) {
                return 'constraints mode';
            }
            if (array_key_exists('hideAnalysis', $con) && !is_bool($con['hideAnalysis'])) {
                return 'constraints hideAnalysis';
            }
            if (array_key_exists('hideFault', $con) && !is_bool($con['hideFault'])) {
                return 'constraints hideFault';
            }
        }
        if (array_key_exists('sensorbench', $model)) {
            $serr = self::bad_sensorbench($model['sensorbench']);
            if ($serr !== null) {
                return $serr;
            }
        }
        if (array_key_exists('wiring', $model)) {
            $werr = self::bad_wiring($model['wiring']);
            if ($werr !== null) {
                return $werr;
            }
        }
        if (array_key_exists('report', $model)) {
            $rep = $model['report'];
            if (!is_array($rep) || (count($rep) > 0 && array_is_list($rep))) {
                return 'report';
            }
            if (array_key_exists('conclusion', $rep) && (!is_string($rep['conclusion']) || strlen($rep['conclusion']) > 4000)) {
                return 'report conclusion';
            }
        }
        return null;
    }

    /**
     * True when the links form a loop that does not pass through the plant (the plant is the only block with memory).
     *
     * @param array $links
     * @return bool
     */
    private static function has_algebraic_loop(array $links): bool {
        $next = [];
        foreach ($links as $link) {
            $a = self::endpoint($link[0])[0];
            $b = self::endpoint($link[1])[0];
            if ($a !== self::PLANT_ID && $b !== self::PLANT_ID) {
                $next[$a][] = $b;
            }
        }
        $state = [];
        $visit = function (string $id) use (&$visit, &$state, $next): bool {
            $state[$id] = 1;
            foreach ($next[$id] ?? [] as $to) {
                if (($state[$to] ?? 0) === 1 || (!isset($state[$to]) && $visit($to))) {
                    return true;
                }
            }
            $state[$id] = 2;
            return false;
        };
        foreach (array_keys($next) as $id) {
            if (!isset($state[$id]) && $visit((string) $id)) {
                return true;
            }
        }
        return false;
    }
}
