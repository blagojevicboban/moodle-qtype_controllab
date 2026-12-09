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
 * The controllab-v1 model on the server: validation. The twin of amd/src/engine/model.js in filter_controllab; both
 * run tests/fixtures/model-cases.json and must give the same text for the first problem.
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

    /** Parameters of every plant type: q = decimal strings, ms = integer milliseconds. */
    public const PLANTS = [
        'first_order' => ['q' => ['gain'], 'ms' => ['tauMs']],
        'first_order_dead' => ['q' => ['gain'], 'ms' => ['tauMs', 'deadMs']],
        'second_order' => ['q' => ['gain'], 'ms' => ['tau1Ms', 'tau2Ms']],
        'integrator' => ['q' => ['gain'], 'ms' => []],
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
        'sensor' => ['q' => [], 'ms' => [], 'source' => false],
    ];

    /** Sensor kinds known to the current phase. */
    public const SENSOR_KINDS = ['linear'];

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
        return self::has_algebraic_loop($links) ? 'algebraic loop' : null;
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
     * True for an integer number of milliseconds in range.
     *
     * @param mixed $value
     * @return bool
     */
    private static function is_ms($value): bool {
        return is_int($value) && $value >= 0 && $value <= self::MAX_MS;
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
        if ($type === 'sensor' && array_key_exists('kind', $block) && !in_array($block['kind'], self::SENSOR_KINDS, true)) {
            return 'kind';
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
        $plant = $model['plant'] ?? null;
        if (!is_array($plant) || !is_string($plant['type'] ?? null) || !isset(self::PLANTS[$plant['type']])) {
            return 'plant type';
        }
        $spec = self::PLANTS[$plant['type']];
        $bad = self::bad_param($plant, $spec);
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
            $from = (is_array($link) && array_is_list($link) && count($link) === 2) ? self::endpoint($link[0]) : null;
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
