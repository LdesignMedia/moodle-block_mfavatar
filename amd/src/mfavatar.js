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
 * Capture, crop and save an avatar.
 *
 * @module     block_mfavatar/mfavatar
 * @copyright  2026 Ldesign Media
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getFilter, encodePhoto} from 'block_mfavatar/photoeffects';

const MAX_PHOTO_BYTES = 10 * 1024 * 1024;
const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/**
 * Draw a centred square crop matching the live preview.
 *
 * @param {HTMLCanvasElement} canvas Target preview.
 * @param {CanvasImageSource} source Photo or video frame.
 * @param {number} width Source width.
 * @param {number} height Source height.
 * @param {boolean} mirrored Whether the preview is mirrored.
 */
const drawPhoto = (canvas, source, width, height, mirrored = false) => {
    const size = Math.min(width, height);
    const context = canvas.getContext('2d');
    context.clearRect(0, 0, canvas.width, canvas.height);
    context.save();
    if (mirrored) {
        context.translate(canvas.width, 0);
        context.scale(-1, 1);
    }
    context.drawImage(source, (width - size) / 2, (height - size) / 2, size, size, 0, 0, canvas.width, canvas.height);
    context.restore();
};

/**
 * Initialise the capture screen.
 *
 * @param {Object} options Plugin configuration.
 * @param {string} options.sessionid Moodle session key.
 * @param {string} options.uploadPath Profile picture upload URL.
 * @param {Object} options.strings Translated status messages.
 */
export const init = ({sessionid, uploadPath, strings}) => {
    const studio = document.querySelector('[data-region="mfavatar-studio"]');
    if (!studio) {
        return;
    }

    const region = (name) => studio.querySelector(`[data-region="${name}"]`);
    const action = (name) => studio.querySelector(`[data-action="${name}"]`);
    const video = region('camera');
    const canvas = region('preview');
    const file = region('file');
    const status = region('status');
    const effects = region('effects');
    const cameraButton = action('camera');
    const browseButton = action('browse');
    const saveButton = action('save');
    const stages = studio.querySelectorAll('[data-stage]');
    let stream;
    let cameraRequest = 0;
    let currentStage;
    let effect = 'original';

    const showStatus = (message = '', isError = false) => {
        status.textContent = message;
        status.classList.toggle('text-danger', isError);
    };

    const showStage = (stage, focus) => {
        currentStage = stage;
        stages.forEach((element) => {
            element.hidden = element.dataset.stage !== stage;
        });
        video.hidden = stage !== 'camera';
        canvas.hidden = stage === 'choose' || stage === 'camera';
        effects.hidden = stage !== 'camera' && stage !== 'review';
        region('placeholder').hidden = stage !== 'choose';
        region('back').hidden = stage === 'saved';
        if (focus) {
            action(focus).focus();
        }
    };

    const stopCamera = () => {
        cameraRequest++;
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.srcObject = null;
        cameraButton.disabled = false;
    };

    const reset = () => {
        stopCamera();
        showStatus();
        showStage('choose', 'camera');
    };

    cameraButton.disabled = false;
    browseButton.disabled = false;
    showStage('choose');

    effects.addEventListener('change', (event) => {
        effect = event.target.value;
        const filter = getFilter(effect);
        video.style.filter = filter;
        canvas.style.filter = filter;
    });

    cameraButton.addEventListener('click', async() => {
        if (!navigator.mediaDevices?.getUserMedia) {
            showStatus(strings.cameraunavailable, true);
            return;
        }

        const request = ++cameraRequest;
        cameraButton.disabled = true;
        showStatus(strings.camerawaiting);
        try {
            const media = await navigator.mediaDevices.getUserMedia({
                video: {facingMode: 'user', width: {ideal: 960}, height: {ideal: 960}},
                audio: false,
            });

            if (request !== cameraRequest) {
                media.getTracks().forEach((track) => track.stop());
                return;
            }

            stream = media;
            const track = media.getVideoTracks()[0];
            video.classList.toggle('mfavatar-mirrored', track.getSettings().facingMode !== 'environment');
            video.srcObject = stream;
            showStage('camera');
            action('capture').disabled = true;
            await video.play();
            if (request === cameraRequest) {
                showStatus();
                action('capture').disabled = false;
                action('capture').focus();
            }
            track.addEventListener('ended', () => {
                if (stream === media) {
                    reset();
                    showStatus(strings.cameraunavailable, true);
                }
            });
        } catch {
            if (request === cameraRequest) {
                reset();
                showStatus(strings.cameraunavailable, true);
            }
        }
    });

    action('capture').addEventListener('click', () => {
        if (!video.videoWidth || !video.videoHeight) {
            return;
        }

        drawPhoto(canvas, video, video.videoWidth, video.videoHeight, video.classList.contains('mfavatar-mirrored'));
        stopCamera();
        showStage('review', 'save');
    });

    browseButton.addEventListener('click', () => file.click());
    file.addEventListener('change', async() => {
        const photo = file.files[0];
        file.value = '';
        if (!photo) {
            return;
        }

        stopCamera();
        if (!PHOTO_TYPES.includes(photo.type) || photo.size > MAX_PHOTO_BYTES) {
            showStatus(strings.invalidphoto, true);
            return;
        }

        cameraButton.disabled = true;
        browseButton.disabled = true;
        showStatus(strings.photoloading);
        const url = URL.createObjectURL(photo);
        try {
            const image = new Image();
            image.src = url;
            await image.decode();
            drawPhoto(canvas, image, image.naturalWidth, image.naturalHeight);
            showStatus();
            showStage('review', 'save');
        } catch {
            showStatus(strings.invalidphoto, true);
        } finally {
            URL.revokeObjectURL(url);
            cameraButton.disabled = false;
            browseButton.disabled = false;
        }
    });

    saveButton.addEventListener('click', async() => {
        saveButton.disabled = true;
        action('reset-review').disabled = true;
        effects.disabled = true;
        showStatus(strings.photosaving);
        try {
            const body = new FormData();
            body.append('sesskey', sessionid);
            body.append('file', encodePhoto(canvas, effect));
            const response = await fetch(uploadPath, {method: 'POST', body});
            const data = await response.json();

            if (!response.ok || !data.status) {
                showStatus(data.errors?.join(' ') || strings.failed, true);
                return;
            }

            document.querySelectorAll('.usermenu img.userpicture, .mfavatar-placeholder img.userpicture').forEach((image) => {
                image.src = data.img;
            });
            showStatus(strings.photosaved);
            showStage('saved', 'profile');
        } catch {
            showStatus(strings.failed, true);
        } finally {
            saveButton.disabled = false;
            action('reset-review').disabled = false;
            effects.disabled = false;
            if (currentStage === 'review') {
                saveButton.focus();
            }
        }
    });

    ['reset-camera', 'reset-review', 'reset-saved'].forEach((name) => action(name).addEventListener('click', reset));
    window.addEventListener('pagehide', () => {
        if (currentStage === 'camera') {
            showStage('choose');
        }
        stopCamera();
    });
};
