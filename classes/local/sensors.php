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
 * Q16 measuring transducer models and fault injection for ControlLab (server-side twin of engine/sensors.js).
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_controllab\local;

/**
 * Evaluates static characteristics and faults of all 10 ControlLab transducers in Q16.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sensors {
    /** Allowed fault types. */
    public const FAULT_TYPES = ['none', 'offset', 'drift', 'stuck', 'open'];

    /** Transducer catalog metadata. */
    public const CATALOG = [
        'linear' => ['min' => '0', 'max' => '100', 'inUnit' => '%', 'outUnit' => '%', 'linear' => true],
        'pt100' => ['min' => '-50', 'max' => '300', 'inUnit' => '°C', 'outUnit' => 'Ω', 'linear' => true],
        'ntc' => ['min' => '0', 'max' => '100', 'inUnit' => '°C', 'outUnit' => 'kΩ', 'linear' => false],
        'thermocouple' => ['min' => '0', 'max' => '800', 'inUnit' => '°C', 'outUnit' => 'mV', 'linear' => true],
        'potentiometer' => ['min' => '0', 'max' => '270', 'inUnit' => '°', 'outUnit' => 'V', 'linear' => true],
        'encoder' => ['min' => '0', 'max' => '360', 'inUnit' => '°', 'outUnit' => 'imp', 'linear' => true],
        'tachogenerator' => ['min' => '0', 'max' => '3000', 'inUnit' => 'rpm', 'outUnit' => 'V', 'linear' => true],
        'pressure' => ['min' => '0', 'max' => '10', 'inUnit' => 'bar', 'outUnit' => 'mA', 'linear' => true],
        'level' => ['min' => '0', 'max' => '5', 'inUnit' => 'm', 'outUnit' => 'mA', 'linear' => true],
        'flow' => ['min' => '0', 'max' => '100', 'inUnit' => 'L/min', 'outUnit' => 'mA', 'linear' => false],
    ];

    /** NTC 10k thermistor lookup table [T_C, R_kOhm]. */
    private const NTC_TABLE = [
        ['0', '32.65'], ['10', '19.90'], ['20', '12.49'], ['25', '10.00'],
        ['30', '8.057'], ['40', '5.327'], ['50', '3.603'], ['60', '2.488'],
        ['70', '1.752'], ['80', '1.255'], ['90', '0.916'], ['100', '0.680'],
    ];

    /** Type-K thermocouple lookup table [T_C, V_mV]. */
    private const TC_TABLE = [
        ['0', '0'], ['100', '4.096'], ['200', '8.138'], ['300', '12.209'],
        ['400', '16.397'], ['500', '20.644'], ['600', '24.905'], ['700', '29.129'], ['800', '33.275'],
    ];

    /**
     * Piecewise-linear interpolation over a sorted decimal-string lookup table.
     *
     * @param array $table [[xStr, yStr], ...]
     * @param int $xq input Q16
     * @return int output Q16
     */
    private static function interp_table(array $table, int $xq): int {
        $firstx = fixed::parse($table[0][0]);
        if ($xq <= $firstx) {
            return fixed::parse($table[0][1]);
        }
        $last = $table[count($table) - 1];
        if ($xq >= fixed::parse($last[0])) {
            return fixed::parse($last[1]);
        }
        $n = count($table);
        for ($i = 1; $i < $n; $i++) {
            $x0 = fixed::parse($table[$i - 1][0]);
            $y0 = fixed::parse($table[$i - 1][1]);
            $x1 = fixed::parse($table[$i][0]);
            $y1 = fixed::parse($table[$i][1]);
            if ($xq <= $x1) {
                $frac = fixed::div(fixed::sub($xq, $x0), fixed::sub($x1, $x0));
                return fixed::add($y0, fixed::mul(fixed::sub($y1, $y0), $frac));
            }
        }
        return fixed::parse($last[1]);
    }

    /**
     * Ideal Q16 static characteristic of a transducer kind.
     *
     * @param string $kind sensor kind
     * @param int $xq physical input Q16
     * @return int ideal output Q16
     */
    public static function eval_ideal(string $kind, int $xq): int {
        $spec = self::CATALOG[$kind] ?? self::CATALOG['linear'];
        if ($kind === 'linear') {
            return $xq;
        }
        $cx = fixed::clamp($xq, fixed::parse($spec['min']), fixed::parse($spec['max']));
        switch ($kind) {
            case 'pt100':
                return fixed::add(fixed::parse('100'), fixed::mul($cx, fixed::parse('0.385')));
            case 'ntc':
                return self::interp_table(self::NTC_TABLE, $cx);
            case 'thermocouple':
                return self::interp_table(self::TC_TABLE, $cx);
            case 'potentiometer':
                return fixed::div(fixed::mul($cx, fixed::parse('10')), fixed::parse('270'));
            case 'encoder':
                $pulses = intdiv($cx, fixed::parse('5'));
                return $pulses * fixed::ONE;
            case 'tachogenerator':
                return fixed::mul($cx, fixed::parse('0.005'));
            case 'pressure':
                return fixed::add(fixed::parse('4'), fixed::mul($cx, fixed::parse('1.6')));
            case 'level':
                return fixed::add(fixed::parse('4'), fixed::mul($cx, fixed::parse('3.2')));
            case 'flow':
                $norm = fixed::div($cx, fixed::parse('100'));
                return fixed::add(fixed::parse('4'), fixed::mul(fixed::parse('16'), fixed::mul($norm, $norm)));
            default:
                return $xq;
        }
    }

    /**
     * Evaluate a sensor block at physical input xQ with direction and reading index.
     *
     * @param array $sensor sensor block
     * @param int $xq input Q16
     * @param string $dir 'up' or 'down'
     * @param int $stepindex non-negative reading index for drift
     * @return int output Q16
     */
    public static function eval_sensor(array $sensor, int $xq, string $dir = 'up', int $stepindex = 0): int {
        $kind = $sensor['kind'] ?? 'linear';
        $fault = (isset($sensor['fault']) && is_array($sensor['fault'])) ? $sensor['fault'] : null;
        $ftype = $fault['type'] ?? 'none';
        if ($ftype === 'open') {
            return 0;
        }
        if ($ftype === 'stuck') {
            return isset($fault['value']) ? fixed::parse($fault['value']) : 0;
        }
        $y = self::eval_ideal($kind, $xq);
        if (isset($sensor['offset'])) {
            $y = fixed::add($y, fixed::parse($sensor['offset']));
        }
        if (isset($sensor['hysteresis'])) {
            $half = intdiv(fixed::parse($sensor['hysteresis']), 2);
            $y = $dir === 'down' ? fixed::add($y, $half) : fixed::sub($y, $half);
        }
        if (isset($sensor['drift']) && $stepindex > 0) {
            $y = fixed::add($y, fixed::mul(fixed::parse($sensor['drift']), $stepindex * fixed::ONE));
        }
        if ($ftype === 'offset') {
            $shift = isset($fault['value']) ? fixed::parse($fault['value']) : fixed::parse('5');
            $y = fixed::add($y, $shift);
        } else if ($ftype === 'drift' && $stepindex > 0) {
            $rate = isset($fault['value']) ? fixed::parse($fault['value']) : fixed::parse('0.5');
            $y = fixed::add($y, fixed::mul($rate, $stepindex * fixed::ONE));
        }
        return $y;
    }
}
