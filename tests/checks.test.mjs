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
 * Node unit tests for qtype_controllab/checks-lazy.
 *
 * @module     qtype_controllab/tests/checks.test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import {CHECK_TYPES, makeCheckTemplate, evaluateCheck} from '../amd/src/checks-lazy.js';

const parseQ = (v) => (typeof v === 'string' ? Math.trunc(Number(v) * 65536) : null);

const stubEngines = {
    parseQ,
    ONE: 65536,
    subq: (a, b) => a - b,
    mulq: (a, b) => a * b / 65536,
    divq: (a, b) => a * 65536 / b,
    SENSOR_CATALOG: {linear: {min: '0', max: '100'}},
    evalSensor: (sensor, x) => x,
    endpoint: (text) => {
        const [id, port] = text.split('.');
        return {id, port: Number(port || 0)};
    },
    analyzeTopology: (p) => ({
        closedLoop: Boolean(p._closed),
        negativeFeedback: Boolean(p._neg),
        hasSourceToPlant: true,
    }),
    checkWiring: (w) => (w.ok ? {ok: true, issues: []} : {ok: false, issues: ['open_loop']}),
    simulate: (p) => ({
        metrics: {
            saturated: Boolean(p._saturated),
            maxAbsY: parseQ('95'),
            tailBand: parseQ(p._tail ?? '1'),
            overshootPct: parseQ(p._overshoot ?? '10'),
            steadyStateError: parseQ(p._sse ?? '1'),
            iae: parseQ('50'),
            maxAbsU: parseQ('80'),
            finalY: parseQ(p._finalY ?? '50'),
            riseTimeMs: 400,
            settling2Ms: 1200,
            settling5Ms: 900,
        },
        samples: [
            {tMs: 0, y: parseQ('0')},
            {tMs: 4500, y: parseQ(p._finalY ?? '90')},
            {tMs: 5000, y: parseQ(p._finalY ?? '90')},
        ],
    }),
};

test('makeCheckTemplate generates valid defaults for all 9 check types', () => {
    assert.equal(CHECK_TYPES.length, 9);
    const prog = {
        meta: {durationMs: 6000},
        classification: {loop: 'open', domain: 'digital', signal: 'discrete'},
        blocks: [
            {id: 'sp', type: 'step', to: '120'},
            {id: 'pv', type: 'sensor', fault: {type: 'drift'}},
        ],
        wiring: {standard: '0-10V'},
    };
    for (const type of CHECK_TYPES) {
        const chk = makeCheckTemplate(type, 'Check ' + type, 2, prog);
        assert.equal(chk.type, type);
        assert.equal(chk.weight, 2);
        assert.equal(chk.label, 'Check ' + type);
    }
    assert.equal(makeCheckTemplate('classify', '', 1, prog).expected.loop, 'open');
    assert.equal(makeCheckTemplate('fault_id', '', 1, prog).expectedFault, 'drift');
    assert.equal(makeCheckTemplate('servo_target', '', 1, prog).target, '120');
    assert.equal(makeCheckTemplate('wiring', '', 1, prog).standard, '0-10V');
});

test('evaluateCheck evaluates topology, classify, wiring, fault_id and characteristic', () => {
    const prog = {
        _closed: true,
        _neg: true,
        blocks: [{id: 'pid', type: 'pid'}, {id: 'sum', type: 'sum'}, {id: 'pv', type: 'sensor'}],
        classification: {loop: 'closed', domain: 'analog', signal: 'continuous'},
        links: [['sum', 'pid'], ['plant', 'sum.2']],
        wiring: {standard: '4-20mA', ok: true},
        sensorbench: {
            faultGuess: 'offset', replaced: true, selectedKind: 'linear',
            samples: ['0', '30', '60', '100'].map((x) => ({x, y: x})),
        },
    };
    assert.equal(evaluateCheck({type: 'topology', closedLoop: true, negativeFeedback: true}, prog, stubEngines).passed, true);
    assert.equal(evaluateCheck({type: 'topology', requiredTypes: ['fuzzy']}, prog, stubEngines).passed, false);
    assert.equal(evaluateCheck({type: 'classify', expected: {loop: 'closed', domain: 'analog'}}, prog, stubEngines).passed, true);
    assert.equal(evaluateCheck({type: 'wiring', standard: '4-20mA'}, prog, stubEngines).passed, true);
    assert.equal(evaluateCheck({type: 'fault_id', expectedFault: 'offset', requireReplaced: true}, prog, stubEngines).passed, true);
    assert.equal(evaluateCheck({type: 'characteristic', minPoints: 4, minSpanPct: 90}, prog, stubEngines).passed, true);
});

test('evaluateCheck evaluates step_response, stable and servo_target', () => {
    const prog = {_overshoot: '12', _sse: '2', _finalY: '90'};
    assert.equal(evaluateCheck({type: 'step_response', maxOvershootPct: '20', maxSteadyStateError: '5'}, prog, stubEngines).passed,
        true);
    assert.equal(evaluateCheck({type: 'step_response', maxOvershootPct: '5'}, prog, stubEngines).passed, false);
    assert.equal(evaluateCheck({type: 'stable', maxAbs: '100'}, prog, stubEngines).passed, true);
    assert.equal(evaluateCheck({type: 'servo_target', target: '90', window: '2', atMs: 4500}, prog, stubEngines).passed, true);
    assert.equal(evaluateCheck({type: 'servo_target', target: '50', window: '2', atMs: 4500}, prog, stubEngines).passed, false);
});

test('evaluateCheck applies the same rules as the server', () => {
    const reason = (check, prog, template) => evaluateCheck(check, prog, stubEngines, template).reason;
    const prog = {
        blocks: [{id: 'pid', type: 'pid', kp: '2', x: 5}, {id: 'sum', type: 'sum'}, {id: 'pv', type: 'sensor'}],
        links: [['sum', 'pid'], ['plant', 'sum.2']],
        sensorbench: {samples: [{x: '0', y: '0'}, {x: '10', y: '10'}, {x: '20', y: '29'}]},
    };
    const template = {...prog, constraints: {locked: ['pid']}, blocks: [{id: 'pid', type: 'pid', kp: '2', x: 90}]};
    const changed = {...template, blocks: [{id: 'pid', type: 'pid', kp: '3'}]};
    assert.equal(reason({type: 'tune', maxOvershootPct: '20'}, prog, template), '');
    assert.equal(reason({type: 'tune', maxOvershootPct: '20'}, prog, changed), 'lockedIntact');
    assert.equal(reason({type: 'topology', connectedToPlant: true}, prog, changed), 'lockedIntact');
    assert.equal(reason({type: 'topology', requiredLinks: [['plant', '@sum.2'], ['@sum', 'pid']]}, prog), '');
    assert.equal(reason({type: 'topology', requiredLinks: [['plant', '@sum.1']]}, prog), 'requiredLinks');
    assert.equal(reason({type: 'topology', requiredTypes: [{type: 'pid', max: 0}]}, prog), 'requiredTypes');
    assert.equal(reason({type: 'characteristic', tolerance: '10'}, prog), '');
    assert.equal(reason({type: 'characteristic', tolerance: '1'}, prog), 'tolerance');
    assert.equal(reason({type: 'characteristic', tolerance: '10', minSpanPct: 50}, prog), 'minSpanPct');
    assert.equal(reason({type: 'wiring'}, prog), 'wiring');
    assert.equal(reason({type: 'classify', loop: 'closed'}, prog), 'expected');
    assert.equal(reason({type: 'stable', maxTailBand: '2'}, {...prog, _tail: '4'}), 'maxTailBand');
    assert.equal(reason({type: 'step_response', maxIae: '100'}, {...prog, _saturated: true}), 'saturated');
    assert.equal(reason({type: 'stable', maxAbs: 100}, prog), 'maxAbs');
});
