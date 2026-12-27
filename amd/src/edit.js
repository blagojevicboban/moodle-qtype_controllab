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
 * Thin non-lazy entry point for the ControlLab question edit form builder.
 *
 * @module     qtype_controllab/edit
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Lazily load and initialize the visual model and check builder.
 *
 * @param {{containerId: string, startId: string, checksId: string}} config
 * @returns {Promise<void>}
 */
export async function init(config) {
    if (!document.getElementById(config.containerId)) {
        return;
    }
    const {init: mount} = await import('qtype_controllab/edit-lazy');
    await mount(config);
}
