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
 * Colour presets for live and saved profile pictures.
 *
 * @module     block_mfavatar/photoeffects
 * @copyright  2026 Ldesign Media
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const PRESETS = {
    softlight: {sepia: 0, saturation: 1.04, brightness: 1.12, contrast: 0.94},
    warm: {sepia: 0.24, saturation: 1.12, brightness: 1.04, contrast: 1},
    mono: {sepia: 0, saturation: 0, brightness: 1.05, contrast: 1.08},
};

/**
 * Return the CSS filter for the selected preset.
 *
 * @param {string} effect Preset name.
 * @returns {string} Colour filter for the live camera and review canvas.
 */
export const getFilter = (effect) => {
    const preset = PRESETS[effect];
    if (!preset) {
        return 'none';
    }

    return `sepia(${preset.sepia}) saturate(${preset.saturation}) brightness(${preset.brightness}) contrast(${preset.contrast})`;
};

/**
 * Apply the CSS filter operations to pixels when Canvas filters are unavailable.
 *
 * @param {CanvasRenderingContext2D} context Target canvas context.
 * @param {number} width Image width.
 * @param {number} height Image height.
 * @param {Object} preset Preset settings.
 * @param {number} preset.sepia Sepia amount.
 * @param {number} preset.saturation Colour saturation.
 * @param {number} preset.brightness Image brightness.
 * @param {number} preset.contrast Image contrast.
 */
const applyPixels = (context, width, height, {sepia, saturation, brightness, contrast}) => {
    const image = context.getImageData(0, 0, width, height);
    const pixels = image.data;

    for (let i = 0; i < pixels.length; i += 4) {
        const red = pixels[i];
        const green = pixels[i + 1];
        const blue = pixels[i + 2];
        const r = red * (1 - sepia) + (0.393 * red + 0.769 * green + 0.189 * blue) * sepia;
        const g = green * (1 - sepia) + (0.349 * red + 0.686 * green + 0.168 * blue) * sepia;
        const b = blue * (1 - sepia) + (0.272 * red + 0.534 * green + 0.131 * blue) * sepia;
        const luminance = 0.213 * r + 0.715 * g + 0.072 * b;

        pixels[i] = ((luminance + (r - luminance) * saturation) * brightness - 127.5) * contrast + 127.5;
        pixels[i + 1] = ((luminance + (g - luminance) * saturation) * brightness - 127.5) * contrast + 127.5;
        pixels[i + 2] = ((luminance + (b - luminance) * saturation) * brightness - 127.5) * contrast + 127.5;
    }

    context.putImageData(image, 0, 0);
};

/**
 * Encode the selected effect into a PNG without modifying the original preview pixels.
 *
 * @param {HTMLCanvasElement} preview Unfiltered crop.
 * @param {string} effect Selected preset.
 * @returns {string} PNG data URL ready for upload.
 */
export const encodePhoto = (preview, effect) => {
    const preset = PRESETS[effect];
    if (!preset) {
        return preview.toDataURL('image/png');
    }

    const canvas = document.createElement('canvas');
    canvas.width = preview.width;
    canvas.height = preview.height;
    const context = canvas.getContext('2d');
    const supportsFilter = typeof context.filter === 'string';
    if (supportsFilter) {
        context.filter = getFilter(effect);
    }

    context.drawImage(preview, 0, 0);
    if (!supportsFilter) {
        applyPixels(context, canvas.width, canvas.height, preset);
    }
    return canvas.toDataURL('image/png');
};
