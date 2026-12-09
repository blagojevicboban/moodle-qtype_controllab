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
 * Fixed-point arithmetic of ControlLab: Q16 integers (value * 65536) in the range of a signed 32-bit integer.
 * The twin of amd/src/engine/fixed.js in filter_controllab; both run tests/fixtures/fixed-cases.json.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_controllab\local;

/**
 * Q16 helpers. Products and quotients truncate toward zero, results outside the range saturate.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fixed {
    /** The value 1.0. */
    public const ONE = 65536;

    /** Largest magnitude of a Q16 value. */
    public const SAT = 2147483647;

    /**
     * Saturate an integer to the Q16 range.
     *
     * @param int $value
     * @return int
     */
    public static function sat(int $value): int {
        return $value > self::SAT ? self::SAT : ($value < -self::SAT ? -self::SAT : $value);
    }

    /**
     * Parse a decimal string such as "-1.5" into Q16: at most 5 integer and 6 fraction digits, truncated toward zero.
     *
     * @param mixed $text
     * @return int|null null when the text is not a number in range
     */
    public static function parse($text): ?int {
        if (!is_string($text) || !preg_match('/^(-?)(\d{1,5})(?:\.(\d{1,6}))?$/D', $text, $m)) {
            return null;
        }
        $value = (int) $m[2] * self::ONE;
        if (isset($m[3]) && $m[3] !== '') {
            $value += intdiv((int) $m[3] * self::ONE, 10 ** strlen($m[3]));
        }
        if ($value > self::SAT) {
            return null;
        }
        return ($m[1] === '-' && $value !== 0) ? -$value : $value;
    }

    /**
     * Format a Q16 value as decimal text, rounded half away from zero to the given digits.
     *
     * @param int $q
     * @param int $digits fraction digits, 0 to 6
     * @return string
     */
    public static function format(int $q, int $digits = 3): string {
        $scale = 10 ** $digits;
        $n = intdiv(abs($q) * $scale + intdiv(self::ONE, 2), self::ONE);
        $sign = ($q < 0 && $n !== 0) ? '-' : '';
        $text = (string) intdiv($n, $scale);
        if ($digits > 0) {
            $text .= '.' . str_pad((string) ($n % $scale), $digits, '0', STR_PAD_LEFT);
        }
        return $sign . $text;
    }

    /**
     * Sum, saturated.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    public static function add(int $a, int $b): int {
        return self::sat($a + $b);
    }

    /**
     * Difference, saturated.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    public static function sub(int $a, int $b): int {
        return self::sat($a - $b);
    }

    /**
     * Product, truncated toward zero, saturated.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    public static function mul(int $a, int $b): int {
        return self::sat(intdiv($a * $b, self::ONE));
    }

    /**
     * Quotient, truncated toward zero, saturated.
     *
     * @param int $a
     * @param int $b
     * @return int
     * @throws \RangeException when $b is zero
     */
    public static function div(int $a, int $b): int {
        if ($b === 0) {
            throw new \RangeException('division by zero');
        }
        return self::sat(intdiv($a * self::ONE, $b));
    }

    /**
     * Exact ratio num / den as Q16, truncated toward zero, saturated.
     *
     * @param int $num integer numerator
     * @param int $den non-zero integer denominator
     * @return int
     * @throws \RangeException when $den is zero
     */
    public static function ratio(int $num, int $den): int {
        if ($den === 0) {
            throw new \RangeException('division by zero');
        }
        return self::sat(intdiv($num * self::ONE, $den));
    }

    /**
     * Limit a value to [lo, hi].
     *
     * @param int $value
     * @param int $lo
     * @param int $hi
     * @return int
     */
    public static function clamp(int $value, int $lo, int $hi): int {
        return $value < $lo ? $lo : ($value > $hi ? $hi : $value);
    }
}
