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
 * Pure check template factory and local check evaluator for qtype_controllab's visual Test Builder.
 *
 * @module     qtype_controllab/checks-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export const CHECK_TYPES = [
    'topology', 'classify', 'step_response', 'stable', 'tune',
    'characteristic', 'fault_id', 'servo_target', 'wiring',
];

const TEMPLATE_DEFAULTS = {
    topology: () => ({closedLoop: true, negativeFeedback: true}),
    classify: (program) => {
        const cls = program?.classification || {};
        return {
            loop: cls.loop || 'closed',
            domain: cls.domain || 'analog',
            signal: cls.signal || 'continuous',
        };
    },
    'step_response': () => ({maxOvershootPct: '20', maxSteadyStateError: '5'}),
    tune: () => ({maxOvershootPct: '20', maxSteadyStateError: '5'}),
    stable: () => ({maxAbs: '1000', maxTailBand: '5'}),
    characteristic: () => ({minPoints: 4, tolerance: '1'}),
    'fault_id': (program) => {
        const sensor = program?.blocks?.find((b) => b.type === 'sensor');
        const fault = sensor?.fault?.type && sensor.fault.type !== 'none' ? sensor.fault.type : 'offset';
        return {expectedFault: fault, requireReplaced: true};
    },
    'servo_target': (program) => {
        const step = program?.blocks?.find((b) => b.type === 'step');
        const duration = program?.meta?.durationMs || 5000;
        return {
            target: step?.to || '90',
            window: '3',
            atMs: Math.max(0, duration - 500),
        };
    },
    wiring: (program) => ({standard: program?.wiring?.standard || '4-20mA'}),
};

/**
 * Build a valid default check definition for the given type, using hints from the current model when present.
 *
 * @param {string} type check type
 * @param {string} label optional display label
 * @param {number} weight positive weight
 * @param {(object|null)} [program=null] current controllab-v1 model
 * @returns {object}
 */
export function makeCheckTemplate(type, label, weight, program = null) {
    const base = {type, weight: Number(weight) > 0 ? Number(weight) : 1};
    if (label && label.trim() !== '') {
        base.label = label.trim();
    }
    const extra = TEMPLATE_DEFAULTS[type];
    return extra ? Object.assign(base, extra(program)) : base;
}

/**
 * Evaluate a topology check against a model.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @returns {{passed: boolean, reason: string}}
 */
function evalTopology(check, program, engines) {
    const topo = engines.analyzeTopology(program);
    if (check.closedLoop !== undefined && topo.closedLoop !== Boolean(check.closedLoop)) {
        return {passed: false, reason: 'closedLoop'};
    }
    if (check.negativeFeedback !== undefined && topo.negativeFeedback !== Boolean(check.negativeFeedback)) {
        return {passed: false, reason: 'negativeFeedback'};
    }
    if (Array.isArray(check.requiredTypes)) {
        const present = new Set((program.blocks || []).map((b) => b.type));
        for (const req of check.requiredTypes) {
            if (!present.has(req)) {
                return {passed: false, reason: 'missing ' + req};
            }
        }
    }
    return {passed: true, reason: ''};
}

/**
 * Evaluate a classification check.
 *
 * @param {object} check
 * @param {object} program
 * @returns {{passed: boolean, reason: string}}
 */
function evalClassify(check, program) {
    const cls = program.classification || {};
    for (const k of ['loop', 'domain', 'signal']) {
        if (check[k] !== undefined && cls[k] !== check[k]) {
            return {passed: false, reason: k};
        }
    }
    return {passed: true, reason: ''};
}

/**
 * Evaluate a measuring-chain wiring check.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @returns {{passed: boolean, reason: string}}
 */
function evalWiring(check, program, engines) {
    const res = engines.checkWiring(program);
    if (check.standard && program.wiring?.standard !== check.standard) {
        return {passed: false, reason: 'standard'};
    }
    return res.ok ? {passed: true, reason: ''} : {passed: false, reason: (res.issues || []).join(', ') || 'wiring'};
}

/**
 * Evaluate a fault_id check.
 *
 * @param {object} check
 * @param {object} program
 * @returns {{passed: boolean, reason: string}}
 */
function evalFaultId(check, program) {
    const sb = program.sensorbench || {};
    if (sb.faultGuess !== check.expectedFault) {
        return {passed: false, reason: 'faultGuess'};
    }
    if (check.requireReplaced && !sb.replaced) {
        return {passed: false, reason: 'replaced'};
    }
    return {passed: true, reason: ''};
}

/**
 * Evaluate a transducer characteristic check.
 *
 * @param {object} check
 * @param {object} program
 * @returns {{passed: boolean, reason: string}}
 */
function evalCharacteristic(check, program) {
    const pts = program.sensorbench?.samples || [];
    if (check.minPoints && pts.length < check.minPoints) {
        return {passed: false, reason: 'minPoints'};
    }
    if (check.expectedKind && program.sensorbench?.selectedKind !== check.expectedKind) {
        return {passed: false, reason: 'expectedKind'};
    }
    return {passed: true, reason: ''};
}

/**
 * Evaluate a step_response or tune check against a simulation result.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @returns {{passed: boolean, reason: string}}
 */
function evalStepMetrics(check, program, engines) {
    const {metrics} = engines.simulate(program);
    const {parseQ} = engines;
    const maxQ = [
        ['maxOvershootPct', metrics.overshootPct],
        ['maxSteadyStateError', metrics.steadyStateError],
        ['maxIae', metrics.iae],
        ['maxControl', metrics.maxAbsU],
    ];
    for (const [key, actual] of maxQ) {
        if (check[key] !== undefined && actual > parseQ(check[key])) {
            return {passed: false, reason: key};
        }
    }
    if (check.minFinalY !== undefined && metrics.finalY < parseQ(check.minFinalY)) {
        return {passed: false, reason: 'minFinalY'};
    }
    if (check.maxFinalY !== undefined && metrics.finalY > parseQ(check.maxFinalY)) {
        return {passed: false, reason: 'maxFinalY'};
    }
    const maxMs = [
        ['maxRiseTimeMs', metrics.riseTimeMs],
        ['maxSettling2Ms', metrics.settling2Ms],
        ['maxSettling5Ms', metrics.settling5Ms],
    ];
    for (const [key, actual] of maxMs) {
        if (check[key] !== undefined && (actual === null || actual > check[key])) {
            return {passed: false, reason: key};
        }
    }
    return {passed: true, reason: ''};
}

/**
 * Evaluate a stability check.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @returns {{passed: boolean, reason: string}}
 */
function evalStable(check, program, engines) {
    const sim = engines.simulate(program);
    const maxAbs = check.maxAbs !== undefined ? engines.parseQ(check.maxAbs) : null;
    if (maxAbs !== null && sim.samples.some((s) => Math.abs(s.y) > maxAbs)) {
        return {passed: false, reason: 'maxAbs'};
    }
    return {passed: true, reason: ''};
}

/**
 * Evaluate a servo_target check.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @returns {{passed: boolean, reason: string}}
 */
function evalServoTarget(check, program, engines) {
    const sim = engines.simulate(program);
    const target = engines.parseQ(check.target);
    const win = engines.parseQ(check.window);
    const tail = sim.samples.filter((s) => s.tMs >= check.atMs);
    if (!tail.length || tail.some((s) => Math.abs(s.y - target) > win)) {
        return {passed: false, reason: 'window'};
    }
    return {passed: true, reason: ''};
}

const EVALUATORS = {
    topology: evalTopology,
    classify: evalClassify,
    wiring: evalWiring,
    'fault_id': evalFaultId,
    characteristic: evalCharacteristic,
    'step_response': evalStepMetrics,
    tune: evalStepMetrics,
    stable: evalStable,
    'servo_target': evalServoTarget,
};

/**
 * Evaluate a single check locally against the current model using the Q16 JS engines.
 *
 * @param {object} check check definition
 * @param {object} program valid controllab-v1 model
 * @param {{analyzeTopology: Function, simulate: Function, parseQ: Function, checkWiring: Function}} engines
 * @returns {{passed: boolean, reason: string}}
 */
export function evaluateCheck(check, program, engines) {
    if (!check || typeof check !== 'object' || !program) {
        return {passed: false, reason: 'invalid'};
    }
    const fn = EVALUATORS[check.type];
    return fn ? fn(check, program, engines) : {passed: false, reason: 'unknown'};
}
