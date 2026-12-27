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
 * Lazy-loaded visual model editor and Test Builder for qtype_controllab question editing.
 *
 * @module     qtype_controllab/edit-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import {getString} from 'core/str';
import {load as loadFilterStrings} from 'filter_controllab/ui/langload';
import {CHECK_TYPES, makeCheckTemplate, evaluateCheck} from './checks-lazy';

/**
 * Parse a JSON array of checks from the textarea, or return an empty array.
 *
 * @param {string} raw
 * @returns {Array<object>}
 */
function parseChecks(raw) {
    try {
        const parsed = JSON.parse(raw || '[]');
        return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
        return [];
    }
}

/**
 * Does the textarea hold something else than a JSON array?
 *
 * @param {string} raw
 * @returns {boolean}
 */
function isBroken(raw) {
    try {
        return !Array.isArray(JSON.parse(raw.trim() || '[]'));
    } catch (e) {
        return true;
    }
}

/**
 * Mount the visual model editor and Test Builder inside the question editing form.
 *
 * @param {{containerId: string, startId: string, checksId: string}} config
 * @returns {Promise<void>}
 */
export async function init(config) {
    const host = document.getElementById(config.containerId);
    const startInput = document.getElementById(config.startId);
    const checksInput = document.getElementById(config.checksId);
    if (!host || !startInput || !checksInput) {
        return;
    }

    const [
        ,
        {Workspace},
        {analyzeTopology, endpoint, validate},
        {simulate},
        {parseQ, subq, mulq, divq, ONE},
        {checkWiring},
        {evalSensor, SENSOR_CATALOG},
        typeLabels,
        noChecksText,
        removeText,
        passText,
        failText,
        brokenText,
    ] = await Promise.all([
        loadFilterStrings(),
        import('filter_controllab/ui/workspace-lazy'),
        import('filter_controllab/engine/model-lazy'),
        import('filter_controllab/engine/sim-lazy'),
        import('filter_controllab/engine/fixed-lazy'),
        import('filter_controllab/engine/wiringcheck-lazy'),
        import('filter_controllab/engine/sensors-lazy'),
        Promise.all(CHECK_TYPES.map((type) => getString('check_' + type, 'qtype_controllab'))),
        getString('builder_nochecks', 'qtype_controllab'),
        getString('builder_remove', 'qtype_controllab'),
        getString('check_pass', 'qtype_controllab'),
        getString('check_fail', 'qtype_controllab'),
        getString('error_checks', 'qtype_controllab', 'JSON'),
    ]);

    const engines = {
        analyzeTopology, endpoint, simulate, checkWiring, evalSensor, SENSOR_CATALOG, parseQ, subq, mulq, divq, ONE,
    };
    const labelByType = Object.fromEntries(CHECK_TYPES.map((type, i) => [type, typeLabels[i]]));
    const types = CHECK_TYPES.map((value, i) => ({value, label: typeLabels[i]}));

    const {html, js} = await Templates.renderForPromise('qtype_controllab/builder', {types});
    Templates.replaceNodeContents(host, html, js);

    const mountEl = host.querySelector('[data-region="workspace"]');
    const typeSel = host.querySelector('[data-region="checktype"]');
    const labelIn = host.querySelector('[data-region="checklabel"]');
    const weightIn = host.querySelector('[data-region="checkweight"]');
    const listEl = host.querySelector('[data-region="checklist"]');
    const resEl = host.querySelector('[data-region="testresults"]');

    const readStart = () => {
        try {
            const parsed = JSON.parse(startInput.value);
            return validate(parsed) === null ? parsed : null;
        } catch (e) {
            return null;
        }
    };
    const initial = readStart();
    const keepText = !initial && startInput.value.trim() !== '';

    const workspace = new Workspace(mountEl, {
        program: initial,
        preset: initial ? undefined : 'p02_closed_p',
        showPresets: true,
        showAnalyzer: true,
        showReport: false,
        showClassLive: false,
    });
    await workspace.ready;
    workspace.changeCallback = () => {
        const cur = workspace.getProgram();
        if (cur) {
            startInput.value = JSON.stringify(cur, null, 2);
        }
    };
    // A text that is not a valid model stays for the teacher to correct, until the diagram is edited.
    if (!keepText) {
        workspace.changeCallback();
    }
    startInput.addEventListener('change', () => {
        const typed = readStart();
        if (typed) {
            workspace.load(typed);
        }
    });

    const renderList = () => {
        if (isBroken(checksInput.value)) {
            const warn = document.createElement('div');
            warn.className = 'alert alert-warning py-1 mb-0 small';
            warn.textContent = brokenText;
            listEl.replaceChildren(warn);
            return;
        }
        const checks = parseChecks(checksInput.value);
        if (!checks.length) {
            const empty = document.createElement('div');
            empty.className = 'text-muted small';
            empty.textContent = noChecksText;
            listEl.replaceChildren(empty);
            return;
        }
        const ul = document.createElement('ul');
        ul.className = 'list-group list-group-flush';
        checks.forEach((chk, idx) => {
            const li = document.createElement('li');
            li.className = 'list-group-item py-1 px-2 d-flex justify-content-between align-items-center small';
            const text = document.createElement('span');
            const title = chk.label || labelByType[chk.type] || chk.type;
            text.textContent = `${idx + 1}. ${title} (${chk.type}, w=${chk.weight ?? 1})`;
            const rm = document.createElement('button');
            rm.type = 'button';
            rm.className = 'btn btn-sm btn-outline-danger py-0 px-1';
            rm.textContent = removeText;
            rm.addEventListener('click', () => {
                const next = parseChecks(checksInput.value);
                next.splice(idx, 1);
                checksInput.value = JSON.stringify(next, null, 2);
                renderList();
            });
            li.append(text, rm);
            ul.appendChild(li);
        });
        listEl.replaceChildren(ul);
    };

    host.querySelector('[data-action="addcheck"]')?.addEventListener('click', () => {
        if (isBroken(checksInput.value)) {
            renderList();
            return;
        }
        const checks = parseChecks(checksInput.value);
        checks.push(makeCheckTemplate(typeSel.value, labelIn.value, Number(weightIn.value), workspace.getProgram()));
        checksInput.value = JSON.stringify(checks, null, 2);
        labelIn.value = '';
        renderList();
    });

    host.querySelector('[data-action="testchecks"]')?.addEventListener('click', () => {
        if (isBroken(checksInput.value)) {
            renderList();
            return;
        }
        const prog = workspace.getProgram();
        const checks = parseChecks(checksInput.value);
        if (!prog || !checks.length) {
            resEl.replaceChildren();
            return;
        }
        const ul = document.createElement('ul');
        ul.className = 'list-group mt-2';
        checks.forEach((chk) => {
            const out = evaluateCheck(chk, prog, engines);
            const li = document.createElement('li');
            li.className = 'list-group-item py-1 small ' + (out.passed ? 'list-group-item-success' : 'list-group-item-danger');
            const title = chk.label || labelByType[chk.type] || chk.type;
            const detail = !out.passed && out.reason ? ` (${out.reason})` : '';
            li.textContent = `${title}: ${out.passed ? passText : failText}${detail}`;
            ul.appendChild(li);
        });
        resEl.replaceChildren(ul);
    });

    checksInput.addEventListener('change', renderList);
    renderList();
}
