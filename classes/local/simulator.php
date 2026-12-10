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
 * Deterministic Q16 time-domain simulation engine for ControlLab (server-side PHP twin of filter_controllab/engine/sim).
 *
 * Every arithmetic operation goes through fixed.php so JavaScript and PHP produce bit-identical traces and metrics.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_controllab\local;

/**
 * Runs a controllab-v1 simulation and computes step-response metrics in Q16.
 *
 * @package    qtype_controllab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class simulator {
    /**
     * Run a deterministic Q16 simulation of a valid controllab-v1 model.
     *
     * @param array $model valid decoded controllab-v1 model
     * @return array ['samples' => [...], 'metrics' => [...]]
     */
    public static function run(array $model): array {
        $dtms = $model['meta']['dtMs'];
        $steps = intdiv($model['meta']['durationMs'], $dtms);
        $dtsecq = fixed::ratio($dtms, 1000);
        $dig = $model['meta']['digital'] ?? null;
        $samplems = is_array($dig) ? $dig['sampleMs'] : $dtms;
        $dtctrlq = fixed::ratio($samplems, 1000);
        $adcbits = (is_array($dig) && isset($dig['adcBits'])) ? $dig['adcBits'] : 0;
        $adcmin = (is_array($dig) && isset($dig['adcMin'])) ? fixed::parse($dig['adcMin']) : fixed::parse('0');
        $adcmax = (is_array($dig) && isset($dig['adcMax'])) ? fixed::parse($dig['adcMax']) : fixed::parse('100');

        $order = self::topo_order($model);
        $compiled = [];
        foreach ($model['blocks'] as $block) {
            $compiled[$block['id']] = self::compile_block($block, $dtctrlq);
        }
        $inputs = [];
        foreach ($model['links'] as $link) {
            $fromid = program::endpoint($link[0])[0];
            $toep = program::endpoint($link[1]);
            $inputs[$toep[0] . '.' . max($toep[1], 1)] = $fromid;
        }
        $plant = self::compile_plant($model['plant'], $dtms, $dtsecq);
        $plantinsrc = $inputs[program::PLANT_ID . '.1'] ?? null;
        $spid = null;
        foreach ($model['blocks'] as $block) {
            if (!empty(program::BLOCKS[$block['type']]['source'])) {
                $spid = $block['id'];
                break;
            }
        }

        $samples = [];
        $vals = [];
        $heldu = 0;
        $heldsp = 0;
        $ctrlstep = 0;
        for ($k = 0; $k <= $steps; $k++) {
            $tms = $k * $dtms;
            $y = ($plant['type'] === 'second_order' || $plant['type'] === 'dc_position') ? $plant['x2'] : $plant['x1'];
            if ($tms % $samplems === 0) {
                $vals[program::PLANT_ID] = self::quantize_adc($y, $adcbits, $adcmin, $adcmax);
                foreach ($order as $id) {
                    $vals[$id] = self::eval_block($compiled[$id], $tms, $ctrlstep, $dtctrlq, $vals, $inputs);
                }
                $heldu = $plantinsrc !== null ? $vals[$plantinsrc] : 0;
                $heldsp = $spid !== null ? $vals[$spid] : 0;
                $ctrlstep++;
            }
            $samples[] = ['tMs' => $tms, 'sp' => $heldsp, 'y' => $y, 'u' => $heldu];
            if ($k < $steps) {
                self::step_plant($plant, $heldu, $tms);
            }
        }
        return ['samples' => $samples, 'metrics' => self::compute_metrics($model, $samples, $dtsecq)];
    }

    /**
     * Quantize a Q16 value through an N-bit uniform A/D converter on [loQ, hiQ].
     *
     * @param int $val Q16 input
     * @param int $bits ADC resolution (0 = disabled)
     * @param int $loq range min (Q16)
     * @param int $hiq range max (Q16)
     * @return int
     */
    private static function quantize_adc(int $val, int $bits, int $loq, int $hiq): int {
        if ($bits <= 0) {
            return $val;
        }
        $levels = (1 << $bits) - 1;
        $clamped = fixed::clamp($val, $loq, $hiq);
        $stepq = fixed::div(fixed::sub($hiq, $loq), $levels * fixed::ONE);
        if ($stepq <= 0) {
            return $clamped;
        }
        $offset = fixed::sub($clamped, $loq);
        $qidx = min($levels, max(0, intdiv($offset + intdiv($stepq, 2), $stepq)));
        return fixed::add($loq, fixed::mul($qidx * fixed::ONE, $stepq));
    }

    /**
     * Deterministic topological order of model blocks (breaking loops at PLANT_ID; ties follow model.blocks order).
     *
     * @param array $model valid model
     * @return string[]
     */
    private static function topo_order(array $model): array {
        $ids = [];
        $indeg = [];
        $next = [];
        foreach ($model['blocks'] as $block) {
            $id = $block['id'];
            $ids[] = $id;
            $indeg[$id] = 0;
            $next[$id] = [];
        }
        foreach ($model['links'] as $link) {
            $a = program::endpoint($link[0])[0];
            $b = program::endpoint($link[1])[0];
            if ($a !== program::PLANT_ID && $b !== program::PLANT_ID) {
                $next[$a][] = $b;
                $indeg[$b]++;
            }
        }
        $order = [];
        $remaining = array_fill_keys($ids, true);
        while (!empty($remaining)) {
            $picked = null;
            foreach ($ids as $id) {
                if (isset($remaining[$id]) && $indeg[$id] === 0) {
                    $picked = $id;
                    break;
                }
            }
            if ($picked === null) {
                break;
            }
            unset($remaining[$picked]);
            $order[] = $picked;
            foreach ($next[$picked] as $to) {
                $indeg[$to]--;
            }
        }
        return $order;
    }

    /**
     * Pre-parse block parameters into Q16 and initialize per-block runtime state.
     *
     * @param array $block model block
     * @param int $dtsecq step size in seconds (Q16)
     * @return array
     */
    private static function compile_block(array $block, int $dtsecq): array {
        $c = ['id' => $block['id'], 'type' => $block['type']];
        switch ($block['type']) {
            case 'const':
                $c['value'] = fixed::parse($block['value']);
                break;
            case 'step':
                $c['from'] = fixed::parse($block['from']);
                $c['to'] = fixed::parse($block['to']);
                $c['atMs'] = $block['atMs'];
                break;
            case 'ramp':
                $c['from'] = fixed::parse($block['from']);
                $c['to'] = fixed::parse($block['to']);
                $c['atMs'] = $block['atMs'];
                $c['durMs'] = $block['durMs'];
                break;
            case 'sum':
                $c['signs'] = $block['signs'];
                break;
            case 'gain':
                $c['k'] = fixed::parse($block['k']);
                break;
            case 'saturation':
                $c['lo'] = fixed::parse($block['lo']);
                $c['hi'] = fixed::parse($block['hi']);
                break;
            case 'relay':
                $c['low'] = fixed::parse($block['low']);
                $c['high'] = fixed::parse($block['high']);
                $c['on'] = fixed::parse($block['on']);
                $c['off'] = fixed::parse($block['off']);
                $c['state'] = $c['low'];
                break;
            case 'pid':
                $c['kp'] = fixed::parse($block['kp']);
                $c['ti'] = fixed::parse($block['ti']);
                $c['td'] = fixed::parse($block['td']);
                $c['hasLimits'] = isset($block['limits']) && is_array($block['limits']);
                $c['lo'] = $c['hasLimits'] ? fixed::parse($block['limits'][0]) : -fixed::SAT;
                $c['hi'] = $c['hasLimits'] ? fixed::parse($block['limits'][1]) : fixed::SAT;
                $c['antiWindup'] = ($block['antiWindup'] ?? true) !== false;
                $c['alphaD'] = $c['td'] > 0
                    ? fixed::div($dtsecq, fixed::add(fixed::div($c['td'], 10 * fixed::ONE), $dtsecq))
                    : 0;
                $c['integral'] = 0;
                $c['prevE'] = 0;
                $c['filtD'] = 0;
                break;
            case 'sensor':
                $c['raw'] = $block;
                $c['prevX'] = 0;
                break;
            case 'fuzzy':
                $c['eMax'] = fixed::parse($block['eMax']);
                $c['deMax'] = fixed::parse($block['deMax']);
                $c['uMax'] = fixed::parse($block['uMax']);
                $c['size'] = $block['size'];
                $c['rules'] = $block['rules'];
                $c['prevE'] = 0;
                break;
        }
        return $c;
    }

    /**
     * Evaluate a fuzzy controller at Q16 (eQ, deQ).
     *
     * @param int $emaxq positive Q16 error scale
     * @param int $demaxq positive Q16 error-rate scale
     * @param int $umaxq positive Q16 output scale
     * @param int $size 3 or 5
     * @param array $rules size*size output levels
     * @param int $eq error (Q16)
     * @param int $deq error rate (Q16)
     * @return int control output (Q16)
     */
    private static function eval_fuzzy_point(
        int $emaxq,
        int $demaxq,
        int $umaxq,
        int $size,
        array $rules,
        int $eq,
        int $deq
    ): int {
        $enorm = fixed::clamp(fixed::div($eq, $emaxq), -fixed::ONE, fixed::ONE);
        $denorm = fixed::clamp(fixed::div($deq, $demaxq), -fixed::ONE, fixed::ONE);
        $maxl = intdiv($size - 1, 2);
        $width = intdiv(fixed::ONE, $maxl);
        $mue = [];
        $mude = [];
        for ($i = 0; $i < $size; $i++) {
            $c = -fixed::ONE + $i * $width;
            $me = fixed::ONE - fixed::div(abs(fixed::sub($enorm, $c)), $width);
            $md = fixed::ONE - fixed::div(abs(fixed::sub($denorm, $c)), $width);
            $mue[] = $me > 0 ? $me : 0;
            $mude[] = $md > 0 ? $md : 0;
        }
        $num = 0;
        $den = 0;
        for ($i = 0; $i < $size; $i++) {
            if ($mue[$i] === 0) {
                continue;
            }
            for ($j = 0; $j < $size; $j++) {
                $w = $mue[$i] < $mude[$j] ? $mue[$i] : $mude[$j];
                if ($w <= 0) {
                    continue;
                }
                $outq = fixed::div(fixed::mul($rules[$i * $size + $j] * fixed::ONE, $umaxq), $maxl * fixed::ONE);
                $num = fixed::add($num, fixed::mul($w, $outq));
                $den = fixed::add($den, $w);
            }
        }
        return $den > 0 ? fixed::div($num, $den) : 0;
    }

    /**
     * Evaluate a PID block for one step (ISA form with filtered derivative and clamping anti-windup).
     *
     * @param array $b compiled PID block (mutated in place)
     * @param int $e error input (Q16)
     * @param int $step step index k
     * @param int $dtsecq dt in seconds (Q16)
     * @return int control output (Q16)
     */
    private static function eval_pid(array &$b, int $e, int $step, int $dtsecq): int {
        if ($step > 0 && $b['td'] > 0) {
            $de = fixed::div(fixed::sub($e, $b['prevE']), $dtsecq);
            $rawd = fixed::mul($b['td'], $de);
            $b['filtD'] = fixed::add($b['filtD'], fixed::mul($b['alphaD'], fixed::sub($rawd, $b['filtD'])));
        } else {
            $b['filtD'] = 0;
        }
        $di = $b['ti'] > 0 ? fixed::div(fixed::mul($e, $dtsecq), $b['ti']) : 0;
        $nexti = fixed::add($b['integral'], $di);
        $uraw = fixed::mul($b['kp'], fixed::add(fixed::add($e, $nexti), $b['filtD']));
        $uout = $uraw;
        if ($b['hasLimits']) {
            $uout = fixed::clamp($uraw, $b['lo'], $b['hi']);
            $satwindup = $b['antiWindup'] && $uraw !== $uout
                && (($uraw > $b['hi'] && $e > 0) || ($uraw < $b['lo'] && $e < 0));
            if ($satwindup) {
                $uout = fixed::clamp(
                    fixed::mul($b['kp'], fixed::add(fixed::add($e, $b['integral']), $b['filtD'])),
                    $b['lo'],
                    $b['hi']
                );
            } else {
                $b['integral'] = $nexti;
            }
        } else {
            $b['integral'] = $nexti;
        }
        $b['prevE'] = $e;
        return $uout;
    }

    /**
     * Evaluate one compiled block at step k.
     *
     * @param array $b compiled block
     * @param int $tms current time in ms
     * @param int $step step index k
     * @param int $dtsecq dt in seconds (Q16)
     * @param array $vals node output map
     * @param array $inputs map "id.port" => source node id
     * @return int Q16 output
     */
    private static function eval_block(array &$b, int $tms, int $step, int $dtsecq, array $vals, array $inputs): int {
        $readin = static function (int $port = 1) use ($b, $vals, $inputs): int {
            $src = $inputs[$b['id'] . '.' . $port] ?? null;
            return $src !== null ? $vals[$src] : 0;
        };
        if ($b['type'] === 'const') {
            return $b['value'];
        }
        if ($b['type'] === 'step') {
            return $tms >= $b['atMs'] ? $b['to'] : $b['from'];
        }
        if ($b['type'] === 'ramp') {
            if ($tms <= $b['atMs']) {
                return $b['from'];
            }
            if ($b['durMs'] === 0 || $tms >= $b['atMs'] + $b['durMs']) {
                return $b['to'];
            }
            $frac = fixed::ratio($tms - $b['atMs'], $b['durMs']);
            return fixed::add($b['from'], fixed::mul(fixed::sub($b['to'], $b['from']), $frac));
        }
        if ($b['type'] === 'sum') {
            $acc = 0;
            $len = strlen($b['signs']);
            for ($p = 1; $p <= $len; $p++) {
                $v = $readin($p);
                $acc = $b['signs'][$p - 1] === '+' ? fixed::add($acc, $v) : fixed::sub($acc, $v);
            }
            return $acc;
        }
        $x = $readin(1);
        if ($b['type'] === 'gain') {
            return fixed::mul($x, $b['k']);
        }
        if ($b['type'] === 'saturation') {
            return fixed::clamp($x, $b['lo'], $b['hi']);
        }
        if ($b['type'] === 'relay') {
            if ($x >= $b['on']) {
                $b['state'] = $b['high'];
            } else if ($x <= $b['off']) {
                $b['state'] = $b['low'];
            }
            return $b['state'];
        }
        if ($b['type'] === 'pid') {
            return self::eval_pid($b, $x, $step, $dtsecq);
        }
        if ($b['type'] === 'fuzzy') {
            $de = $step > 0 ? fixed::div(fixed::sub($x, $b['prevE']), $dtsecq) : 0;
            $b['prevE'] = $x;
            return self::eval_fuzzy_point($b['eMax'], $b['deMax'], $b['uMax'], $b['size'], $b['rules'], $x, $de);
        }
        if ($b['type'] === 'sensor') {
            $dir = $x >= $b['prevX'] ? 'up' : 'down';
            $b['prevX'] = $x;
            return sensors::eval_sensor($b['raw'], $x, $dir, intdiv($tms, 10000));
        }
        return $x;
    }

    /**
     * Compile plant state for Q16 Euler stepping.
     *
     * @param array $plant model plant
     * @param int $dtms step ms
     * @param int $dtsecq dt in seconds (Q16)
     * @return array
     */
    private static function compile_plant(array $plant, int $dtms, int $dtsecq): array {
        $p = [
            'type' => $plant['type'],
            'gain' => fixed::parse($plant['gain']),
            'dtSecQ' => $dtsecq,
            'x1' => 0,
            'x2' => 0,
            'alpha1' => 0,
            'alpha2' => 0,
            'delayLen' => 0,
            'delayBuf' => [],
            'delayHead' => 0,
            'loadAtMs' => isset($plant['load']) ? $plant['load']['atMs'] : null,
            'loadVal' => isset($plant['load']) ? fixed::parse($plant['load']['value']) : 0,
            'kv' => isset($plant['kv']) ? fixed::parse($plant['kv']) : 0,
            'uMax' => isset($plant['uMax']) ? fixed::parse($plant['uMax']) : 0,
        ];
        if (
            $plant['type'] === 'first_order' || $plant['type'] === 'first_order_dead'
            || $plant['type'] === 'dc_speed' || $plant['type'] === 'dc_position'
        ) {
            $p['alpha1'] = fixed::ratio($dtms, $plant['tauMs']);
        }
        if ($plant['type'] === 'first_order_dead') {
            $p['delayLen'] = intdiv($plant['deadMs'], $dtms);
            $p['delayBuf'] = $p['delayLen'] > 0 ? array_fill(0, $p['delayLen'], 0) : [];
        }
        if ($plant['type'] === 'second_order') {
            $p['alpha1'] = fixed::ratio($dtms, $plant['tau1Ms']);
            $p['alpha2'] = fixed::ratio($dtms, $plant['tau2Ms']);
        }
        return $p;
    }

    /**
     * Advance the plant by one explicit Euler step.
     *
     * @param array $p compiled plant (mutated in place)
     * @param int $u input (Q16)
     * @param int $tms current time in ms
     */
    private static function step_plant(array &$p, int $u, int $tms): void {
        $ueff = $p['uMax'] > 0 ? fixed::clamp($u, -$p['uMax'], $p['uMax']) : $u;
        $loadq = ($p['loadAtMs'] !== null && $tms >= $p['loadAtMs']) ? $p['loadVal'] : 0;
        if ($p['type'] === 'integrator') {
            $p['x1'] = fixed::add($p['x1'], fixed::mul(fixed::sub(fixed::mul($p['gain'], $ueff), $loadq), $p['dtSecQ']));
            return;
        }
        if ($p['type'] === 'first_order' || $p['type'] === 'dc_speed') {
            $dx = fixed::mul(fixed::sub(fixed::sub(fixed::mul($p['gain'], $ueff), $loadq), $p['x1']), $p['alpha1']);
            $p['x1'] = fixed::add($p['x1'], $dx);
            return;
        }
        if ($p['type'] === 'dc_position') {
            if ($p['kv'] > 0) {
                $ueff = fixed::sub($ueff, fixed::mul($p['kv'], $p['x1']));
                if ($p['uMax'] > 0) {
                    $ueff = fixed::clamp($ueff, -$p['uMax'], $p['uMax']);
                }
            }
            $dx1 = fixed::mul(fixed::sub(fixed::sub(fixed::mul($p['gain'], $ueff), $loadq), $p['x1']), $p['alpha1']);
            $dx2 = fixed::mul($p['x1'], $p['dtSecQ']);
            $p['x1'] = fixed::add($p['x1'], $dx1);
            $p['x2'] = fixed::add($p['x2'], $dx2);
            return;
        }
        if ($p['type'] === 'first_order_dead') {
            $udel = $ueff;
            if ($p['delayLen'] > 0) {
                $udel = $p['delayBuf'][$p['delayHead']];
                $p['delayBuf'][$p['delayHead']] = $ueff;
                $p['delayHead'] = ($p['delayHead'] + 1) % $p['delayLen'];
            }
            $dx = fixed::mul(fixed::sub(fixed::sub(fixed::mul($p['gain'], $udel), $loadq), $p['x1']), $p['alpha1']);
            $p['x1'] = fixed::add($p['x1'], $dx);
            return;
        }
        if ($p['type'] === 'second_order') {
            $dx1 = fixed::mul(fixed::sub(fixed::sub(fixed::mul($p['gain'], $ueff), $loadq), $p['x1']), $p['alpha1']);
            $dx2 = fixed::mul(fixed::sub($p['x1'], $p['x2']), $p['alpha2']);
            $p['x1'] = fixed::add($p['x1'], $dx1);
            $p['x2'] = fixed::add($p['x2'], $dx2);
        }
    }

    /**
     * Compute settling time for a given relative percentage band (2% or 5%).
     *
     * @param array $samples trace samples
     * @param int $startidx index of t0
     * @param int $finaly final output (Q16)
     * @param int $absdelta |finalY - y0| (Q16)
     * @param int $pct band percent (2 or 5)
     * @param int $dtms step ms
     * @return int|null
     */
    private static function settling_time(array $samples, int $startidx, int $finaly, int $absdelta, int $pct, int $dtms): ?int {
        if ($absdelta === 0) {
            return null;
        }
        $band = fixed::div(fixed::mul($absdelta, $pct * fixed::ONE), 100 * fixed::ONE);
        $lastout = -1;
        $count = count($samples);
        for ($i = $startidx; $i < $count; $i++) {
            if (abs(fixed::sub($samples[$i]['y'], $finaly)) > $band) {
                $lastout = $i;
            }
        }
        if ($lastout === -1) {
            return 0;
        }
        if ($lastout === $count - 1) {
            return null;
        }
        return $samples[$lastout]['tMs'] - $samples[$startidx]['tMs'] + $dtms;
    }

    /**
     * Compute step-response metrics in Q16 / integer ms.
     *
     * @param array $model valid model
     * @param array $samples trace samples
     * @param int $dtsecq dt in seconds (Q16)
     * @return array
     */
    private static function compute_metrics(array $model, array $samples, int $dtsecq): array {
        $dtms = $model['meta']['dtMs'];
        $t0 = 0;
        foreach ($model['blocks'] as $block) {
            if ($block['type'] === 'step') {
                $t0 = $block['atMs'];
                break;
            }
        }
        $count = count($samples);
        $startidx = min($count - 1, intdiv($t0, $dtms));
        $y0 = $samples[$startidx]['y'];
        $last = $samples[$count - 1];
        $finaly = $last['y'];
        $spfinal = $last['sp'];
        $delta = fixed::sub($finaly, $y0);
        $dir = $delta !== 0 ? $delta : fixed::sub($spfinal, $y0);

        $peaky = $y0;
        $peaktimems = $samples[$startidx]['tMs'];
        $iae = 0;
        $maxabsy = 0;
        $maxabsu = 0;
        for ($i = 0; $i < $count; $i++) {
            $s = $samples[$i];
            $maxabsy = max($maxabsy, abs($s['y']));
            $maxabsu = max($maxabsu, abs($s['u']));
            if ($i >= $startidx) {
                $iae = fixed::add($iae, fixed::mul(abs(fixed::sub($s['sp'], $s['y'])), $dtsecq));
                $better = $dir >= 0 ? $s['y'] > $peaky : $s['y'] < $peaky;
                if ($better) {
                    $peaky = $s['y'];
                    $peaktimems = $s['tMs'];
                }
            }
        }

        $absdelta = abs($delta);
        $overshootpct = 0;
        $risetimems = null;
        if ($absdelta > 0) {
            $excess = $delta > 0 ? max(0, fixed::sub($peaky, $finaly)) : max(0, fixed::sub($finaly, $peaky));
            $overshootpct = fixed::div(fixed::mul($excess, 100 * fixed::ONE), $absdelta);
            $y10 = fixed::add($y0, fixed::div(fixed::mul($delta, 10 * fixed::ONE), 100 * fixed::ONE));
            $y90 = fixed::add($y0, fixed::div(fixed::mul($delta, 90 * fixed::ONE), 100 * fixed::ONE));
            $t10 = null;
            $t90 = null;
            for ($i = $startidx; $i < $count; $i++) {
                $y = $samples[$i]['y'];
                if ($t10 === null && ($delta > 0 ? $y >= $y10 : $y <= $y10)) {
                    $t10 = $samples[$i]['tMs'];
                }
                if ($t10 !== null && $t90 === null && ($delta > 0 ? $y >= $y90 : $y <= $y90)) {
                    $t90 = $samples[$i]['tMs'];
                    break;
                }
            }
            if ($t10 !== null && $t90 !== null) {
                $risetimems = $t90 - $t10;
            }
        }

        $tailstart = intdiv(($count - 1) * 4, 5);
        $tailmin = $samples[$tailstart]['y'];
        $tailmax = $tailmin;
        for ($i = $tailstart + 1; $i < $count; $i++) {
            $tailmin = min($tailmin, $samples[$i]['y']);
            $tailmax = max($tailmax, $samples[$i]['y']);
        }

        return [
            't0Ms' => $samples[$startidx]['tMs'],
            'y0' => $y0,
            'finalY' => $finaly,
            'spFinal' => $spfinal,
            'peakY' => $peaky,
            'peakTimeMs' => $peaktimems,
            'overshootPct' => $overshootpct,
            'riseTimeMs' => $risetimems,
            'settling2Ms' => self::settling_time($samples, $startidx, $finaly, $absdelta, 2, $dtms),
            'settling5Ms' => self::settling_time($samples, $startidx, $finaly, $absdelta, 5, $dtms),
            'steadyStateError' => abs(fixed::sub($spfinal, $finaly)),
            'iae' => $iae,
            'maxAbsY' => $maxabsy,
            'maxAbsU' => $maxabsu,
            'tailBand' => fixed::sub($tailmax, $tailmin),
            'saturated' => $maxabsy >= fixed::SAT,
        ];
    }
}
