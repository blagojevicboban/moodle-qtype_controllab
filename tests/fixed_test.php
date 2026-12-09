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

use qtype_controllab\local\fixed;

/**
 * The Q16 arithmetic gives the same results as the JavaScript engine: both run tests/fixtures/fixed-cases.json.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_controllab\local\fixed
 */
final class fixed_test extends \advanced_testcase {
    /**
     * Load the golden cases.
     *
     * @return array
     */
    private function cases(): array {
        return json_decode(file_get_contents(__DIR__ . '/fixtures/fixed-cases.json'), true);
    }

    /**
     * Parsing decimal text.
     */
    public function test_parse(): void {
        $cases = $this->cases();
        $this->assertGreaterThan(20, count($cases['parse']));
        foreach ($cases['parse'] as [$text, $expected]) {
            $this->assertSame($expected, fixed::parse($text), 'parse ' . $text);
        }
        $this->assertNull(fixed::parse(1.5));
        $this->assertNull(fixed::parse(null));
    }

    /**
     * Multiplication truncates toward zero and saturates.
     */
    public function test_mul(): void {
        $cases = $this->cases();
        $this->assertGreaterThan(100, count($cases['mul']));
        foreach ($cases['mul'] as [$a, $b, $expected]) {
            $this->assertSame($expected, fixed::mul($a, $b), "$a * $b");
        }
    }

    /**
     * Division truncates toward zero, saturates and refuses zero.
     */
    public function test_div(): void {
        $cases = $this->cases();
        foreach ($cases['div'] as [$a, $b, $expected]) {
            if ($expected === null) {
                $this->assert_division_by_zero($a, $b);
                continue;
            }
            $this->assertSame($expected, fixed::div($a, $b), "$a / $b");
        }
    }

    /**
     * Dividing by zero throws a RangeException.
     *
     * @param int $a
     * @param int $b
     */
    private function assert_division_by_zero(int $a, int $b): void {
        try {
            fixed::div($a, $b);
            $this->fail('Division by zero did not throw');
        } catch (\RangeException $e) {
            $this->assertSame('division by zero', $e->getMessage());
        }
    }

    /**
     * Formatting rounds half away from zero.
     */
    public function test_format(): void {
        $cases = $this->cases();
        foreach ($cases['format'] as [$q, $digits, $expected]) {
            $this->assertSame($expected, fixed::format($q, $digits), "$q with $digits digits");
        }
    }

    /**
     * Hand-checked values, independent of the golden file.
     */
    public function test_known_values(): void {
        $this->assertSame(98304, fixed::parse('1.5'));
        $this->assertSame(3 * fixed::ONE, fixed::mul(98304, 2 * fixed::ONE));
        $this->assertSame(-21845, fixed::div(-fixed::ONE, 3 * fixed::ONE));
        $this->assertSame(fixed::SAT, fixed::mul(30000 * fixed::ONE, 30000 * fixed::ONE));
        $this->assertSame(fixed::SAT, fixed::add(fixed::SAT, 1));
        $this->assertSame(3, fixed::clamp(5, 0, 3));
    }
}
