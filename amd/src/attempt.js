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
 * Quiz attempt controller of qtype_controllab: mounts the interactive workspace and writes only the program JSON into
 * the hidden answer field on every change. The grade is computed by the server, never by this script.
 *
 * @module     qtype_controllab/attempt
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load} from 'filter_controllab/ui/langload';

const EMPTY_MODEL = {
    schema: 'controllab-v1', meta: {dtMs: 10, durationMs: 10000}, plant: {type: 'integrator', gain: '1'}, blocks: [], links: [],
};

/**
 * Parse a program JSON string; null when empty or invalid.
 *
 * @param {string} text JSON text
 * @param {Function} validate model validator
 * @returns {(object|null)}
 */
function parseProgram(text, validate) {
    if (!text) {
        return null;
    }
    try {
        const program = JSON.parse(text);
        return validate(program) === null ? program : null;
    } catch (e) {
        return null;
    }
}

/**
 * Mount the workspace of one question.
 *
 * @param {{containerId: string, inputId: string, startProgram: string, readOnly: boolean, monitor: boolean}} config
 */
export async function init(config) {
    const container = document.getElementById(config.containerId);
    const input = document.getElementById(config.inputId);
    if (!container || !input) {
        return;
    }
    const [, {Workspace}, {validate}] = await Promise.all([
        load(),
        import('filter_controllab/ui/workspace-lazy'),
        import('filter_controllab/engine/model-lazy'),
    ]);
    const startProgram = parseProgram(config.startProgram, validate) || EMPTY_MODEL;
    const program = parseProgram(input.value, validate) || startProgram;
    const workspace = new Workspace(container, {
        program,
        originalProgram: startProgram,
        showPresets: false,
        showAnalyzer: Boolean(config.monitor),
        showReport: false,
        showClassLive: false,
        mode: config.readOnly ? 'readonly' : undefined,
    });
    if (!config.readOnly) {
        workspace.changeCallback = () => {
            const current = workspace.getProgram();
            if (current) {
                input.value = JSON.stringify(current);
            }
        };
    }
    await workspace.ready;
    if (!config.readOnly && !input.value) {
        input.value = JSON.stringify(program);
    }
}
