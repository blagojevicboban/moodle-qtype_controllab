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
 * Default checks and the local evaluator of the visual Test Builder of qtype_controllab.
 *
 * The rules are the same as in classes/local/verifier.php, which grades the attempts: change both together.
 *
 * @module     qtype_controllab/checks-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export const CHECK_TYPES = [
    'topology', 'classify', 'step_response', 'stable', 'tune',
    'characteristic', 'fault_id', 'servo_target', 'wiring',
];

const ENDPOINT = /^(@)?([A-Za-z][A-Za-z0-9_]*)(?:\.([1-4]))?$/;

/** Decimal-string (Q16) fields of the checks. */
const Q_KEYS = [
    'maxOvershootPct', 'maxSteadyStateError', 'maxIae', 'minFinalY', 'maxFinalY', 'maxControl',
    'maxAbs', 'maxTailBand', 'tolerance', 'target', 'window', 'maxOscillation',
];

const TEMPLATE_DEFAULTS = {
    topology: () => ({closedLoop: true, negativeFeedback: true}),
    classify: (program) => {
        const cls = program?.classification || {};
        return {
            expected: {
                loop: cls.loop || 'closed',
                domain: cls.domain || 'analog',
                signal: cls.signal || 'continuous',
            },
        };
    },
    'step_response': () => ({maxOvershootPct: '20', maxSteadyStateError: '5'}),
    tune: () => ({maxOvershootPct: '20', maxSteadyStateError: '5'}),
    stable: () => ({maxAbs: '1000', maxTailBand: '5'}),
    characteristic: () => ({minPoints: 4, tolerance: '1'}),
    'fault_id': (program) => {
        const sensor = findSensor(program);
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
 * Is the key given in the check?
 *
 * @param {object} check
 * @param {string} key
 * @returns {boolean}
 */
function has(check, key) {
    return Object.prototype.hasOwnProperty.call(check, key);
}

/**
 * The first sensor block of a model.
 *
 * @param {(object|null)} model
 * @returns {(object|null)}
 */
function findSensor(model) {
    return (model?.blocks || []).find((b) => b.type === 'sensor') || null;
}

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
 * Text of a node without the layout coordinates, for a comparison.
 *
 * @param {object} node block or plant
 * @returns {string}
 */
function nodeText(node) {
    return JSON.stringify(Object.keys(node).filter((key) => key !== 'x' && key !== 'y').sort().map((key) => [key, node[key]]));
}

/**
 * Is every locked block of the starting model unchanged?
 *
 * @param {object} program
 * @param {object} template
 * @returns {boolean}
 */
function lockedIntact(program, template) {
    return (template.constraints?.locked || []).every((id) => {
        if (id === 'plant') {
            return nodeText(template.plant || {}) === nodeText(program.plant);
        }
        const before = (template.blocks || []).find((b) => b.id === id);
        const after = program.blocks.find((b) => b.id === id);
        return !before || (Boolean(after) && nodeText(before) === nodeText(after));
    });
}

/**
 * Does the check ask for unchanged locked blocks and are they changed?
 *
 * @param {object} check
 * @param {object} program
 * @param {object} template
 * @returns {boolean}
 */
function locksBroken(check, program, template) {
    const wanted = check.lockedIntact ?? (template.constraints?.locked || []).length > 0;
    return wanted && !lockedIntact(program, template);
}

/**
 * Does one entry of requiredTypes hold?
 *
 * @param {object} program
 * @param {(string|object)} req type name or {type, min, max}
 * @returns {boolean}
 */
function typeHolds(program, req) {
    const {type, min, max} = typeof req === 'string' ? {type: req} : req;
    const count = program.blocks.filter((b) => b.type === type).length;
    return count >= (min ?? 1) && (max === undefined || max === null || count <= max);
}

/**
 * Does an endpoint match the "id", "id.port", "@type" or "@type.port" spec?
 *
 * @param {object} program
 * @param {string} text endpoint of a link
 * @param {string} spec
 * @param {object} engines
 * @returns {boolean}
 */
function endpointMatches(program, text, spec, engines) {
    const m = ENDPOINT.exec(spec);
    if (!m) {
        return false;
    }
    const {id, port} = engines.endpoint(text);
    const name = m[1] ? program.blocks.find((b) => b.id === id)?.type : id;
    return name === m[2] && (!m[3] || port === Number(m[3]));
}

/**
 * Evaluate a topology check; returns the failed criterion or ''.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @param {object} template
 * @returns {string}
 */
function evalTopology(check, program, engines, template) {
    const topo = engines.analyzeTopology(program);
    const flags = {closedLoop: 'closedLoop', negativeFeedback: 'negativeFeedback', connectedToPlant: 'hasSourceToPlant'};
    const flag = Object.keys(flags).find((key) => has(check, key) && topo[flags[key]] !== check[key]);
    if (flag) {
        return flag;
    }
    if (locksBroken(check, program, template)) {
        return 'lockedIntact';
    }
    if ((check.requiredTypes || []).some((req) => !typeHolds(program, req))) {
        return 'requiredTypes';
    }
    const missing = (check.requiredLinks || []).some(([from, to]) => !program.links.some((link) =>
        endpointMatches(program, link[0], from, engines) && endpointMatches(program, link[1], to, engines)));
    return missing ? 'requiredLinks' : '';
}

/**
 * Evaluate a classification check; returns the failed criterion or ''.
 *
 * @param {object} check
 * @param {object} program
 * @returns {string}
 */
function evalClassify(check, program) {
    if (!check.expected || typeof check.expected !== 'object') {
        return 'expected';
    }
    const cls = program.classification || {};
    return Object.keys(check.expected).find((key) => cls[key] !== check.expected[key]) || '';
}

/**
 * Evaluate a measuring-chain wiring check; returns the problems or ''.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @returns {string}
 */
function evalWiring(check, program, engines) {
    if (!program.wiring) {
        return 'wiring';
    }
    const standard = check.standard ?? program.wiring.standard;
    return engines.checkWiring({...program.wiring, standard}).issues.join(', ');
}

/**
 * Evaluate a fault_id check; returns the failed criterion or ''.
 *
 * @param {object} check
 * @param {object} program
 * @returns {string}
 */
function evalFaultId(check, program) {
    const bench = program.sensorbench || {};
    if (bench.faultGuess !== check.expectedFault) {
        return 'expectedFault';
    }
    const fault = findSensor(program)?.fault?.type ?? 'none';
    return check.requireReplaced && (!bench.replaced || fault !== 'none') ? 'requireReplaced' : '';
}

/**
 * Compare the recorded points with the characteristic of the sensor; returns the failed criterion or ''.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @param {object} template
 * @returns {string}
 */
function evalSamples(check, program, engines, template) {
    const samples = program.sensorbench?.samples || [];
    if (samples.length < (check.minPoints ?? 3)) {
        return 'minPoints';
    }
    const sensor = findSensor(template) || findSensor(program);
    if (!sensor) {
        return 'sensor';
    }
    const {parseQ, subq, mulq, divq, ONE} = engines;
    const tolerance = parseQ(check.tolerance ?? '0.2');
    const wrong = samples.some((s, i) =>
        Math.abs(subq(parseQ(s.y), engines.evalSensor(sensor, parseQ(s.x), s.dir ?? 'up', i))) > tolerance);
    if (wrong) {
        return 'tolerance';
    }
    if (check.minSpanPct > 0) {
        const xs = samples.map((s) => parseQ(s.x));
        const spec = engines.SENSOR_CATALOG[sensor.kind ?? 'linear'] || engines.SENSOR_CATALOG.linear;
        const full = subq(parseQ(spec.max), parseQ(spec.min));
        if (subq(Math.max(...xs), Math.min(...xs)) < divq(mulq(full, check.minSpanPct * ONE), 100 * ONE)) {
            return 'minSpanPct';
        }
    }
    return '';
}

/**
 * Evaluate a transducer characteristic check; returns the failed criterion or ''.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @param {object} template
 * @returns {string}
 */
function evalCharacteristic(check, program, engines, template) {
    const bench = program.sensorbench || {};
    if (check.expectedKind && bench.selectedKind !== check.expectedKind) {
        return 'expectedKind';
    }
    const {parseQ, subq} = engines;
    const fields = {checkSensitivity: 'sensitivity', checkHysteresis: 'hysteresis'};
    const failed = Object.keys(fields).find((key) => {
        if (!check[key]) {
            return false;
        }
        const got = parseQ(bench[fields[key]]);
        return got === null || Math.abs(subq(got, parseQ(check[key].expected))) > parseQ(check[key].tolerance);
    });
    if (failed) {
        return failed;
    }
    const wantsSamples = ['minPoints', 'tolerance', 'minSpanPct'].some((key) => has(check, key));
    const wantsOther = check.expectedKind || check.checkSensitivity || check.checkHysteresis;
    return wantsSamples || !wantsOther ? evalSamples(check, program, engines, template) : '';
}

/**
 * Evaluate step_response thresholds against a simulation; returns the failed criterion or ''.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @returns {string}
 */
function evalStepResponse(check, program, engines) {
    const {metrics} = engines.simulate(program);
    if (metrics.saturated) {
        return 'saturated';
    }
    const highest = {
        maxOvershootPct: metrics.overshootPct,
        maxSteadyStateError: metrics.steadyStateError,
        maxIae: metrics.iae,
        maxFinalY: metrics.finalY,
        maxControl: metrics.maxAbsU,
    };
    const over = Object.keys(highest).find((key) => has(check, key) && highest[key] > engines.parseQ(check[key]));
    if (over) {
        return over;
    }
    if (has(check, 'minFinalY') && metrics.finalY < engines.parseQ(check.minFinalY)) {
        return 'minFinalY';
    }
    const times = {
        maxRiseTimeMs: metrics.riseTimeMs,
        maxSettling2Ms: metrics.settling2Ms,
        maxSettling5Ms: metrics.settling5Ms,
    };
    return Object.keys(times).find((key) => has(check, key) && (times[key] === null || times[key] > check[key])) || '';
}

/**
 * Evaluate a tune check: the thresholds of step_response with unchanged locked blocks.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @param {object} template
 * @returns {string}
 */
function evalTune(check, program, engines, template) {
    return lockedIntact(program, template) ? evalStepResponse(check, program, engines) : 'lockedIntact';
}

/**
 * Evaluate a stability check; returns the failed criterion or ''.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @returns {string}
 */
function evalStable(check, program, engines) {
    const {metrics} = engines.simulate(program);
    if (metrics.saturated) {
        return 'saturated';
    }
    if (metrics.maxAbsY > engines.parseQ(check.maxAbs ?? '10000')) {
        return 'maxAbs';
    }
    return metrics.tailBand > engines.parseQ(check.maxTailBand ?? '2') ? 'maxTailBand' : '';
}

/**
 * Evaluate a servo_target check; returns the failed criterion or ''.
 *
 * @param {object} check
 * @param {object} program
 * @param {object} engines
 * @param {object} template
 * @returns {string}
 */
function evalServoTarget(check, program, engines, template) {
    const {parseQ, subq} = engines;
    const {metrics, samples} = engines.simulate(program);
    if (metrics.saturated) {
        return 'saturated';
    }
    if (locksBroken(check, program, template)) {
        return 'lockedIntact';
    }
    if (has(check, 'maxOvershootPct') && metrics.overshootPct > parseQ(check.maxOvershootPct)) {
        return 'maxOvershootPct';
    }
    const target = parseQ(check.target);
    const win = parseQ(check.window);
    const tail = samples.filter((s) => s.tMs >= check.atMs).map((s) => s.y);
    if (!tail.length) {
        return 'atMs';
    }
    if (tail.some((y) => Math.abs(subq(y, target)) > win)) {
        return 'window';
    }
    const swing = subq(tail.reduce((a, b) => Math.max(a, b)), tail.reduce((a, b) => Math.min(a, b)));
    return has(check, 'maxOscillation') && swing > parseQ(check.maxOscillation) ? 'maxOscillation' : '';
}

const EVALUATORS = {
    topology: evalTopology,
    classify: evalClassify,
    wiring: evalWiring,
    'fault_id': evalFaultId,
    characteristic: evalCharacteristic,
    'step_response': evalStepResponse,
    tune: evalTune,
    stable: evalStable,
    'servo_target': evalServoTarget,
};

/**
 * Evaluate a single check locally against the current model using the Q16 JS engines.
 *
 * @param {object} check check definition
 * @param {object} program valid controllab-v1 model
 * @param {object} engines analyzeTopology, endpoint, simulate, checkWiring, evalSensor, SENSOR_CATALOG and the Q16 functions
 * @param {object} [template=program] the starting model of the question, for the locked blocks
 * @returns {{passed: boolean, reason: string}}
 */
export function evaluateCheck(check, program, engines, template = program) {
    if (!check || typeof check !== 'object' || !program) {
        return {passed: false, reason: 'invalid'};
    }
    const fn = EVALUATORS[check.type];
    if (!fn) {
        return {passed: false, reason: 'type'};
    }
    const badNumber = Q_KEYS.find((key) => has(check, key) && engines.parseQ(check[key]) === null);
    const reason = badNumber || fn(check, program, engines, template);
    return {passed: reason === '', reason};
}
