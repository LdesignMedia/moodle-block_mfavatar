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

namespace block_mfavatar;

/**
 * Tests for the Webcam Snapshot editor.
 *
 * @covers \block_mfavatar_renderer
 * @package    block_mfavatar
 * @copyright  2026 Ldesign Media
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class snapshot_renderer_test extends \advanced_testcase {
    /**
     * The editor starts with the original effect and requires a separate save action.
     */
    public function test_editor_starts_with_camera_off_and_original_effect(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/blocks/mfavatar/view/view.php', ['courseid' => SITEID]);

        $html = $PAGE->get_renderer('block_mfavatar')->snapshot_tool();

        $this->assertStringContainsString('data-region="camera" autoplay muted playsinline hidden', $html);
        $this->assertStringContainsString('value="original" checked', $html);
        $this->assertStringContainsString('data-stage="review" hidden', $html);
        $this->assertStringContainsString('data-action="save"', $html);
    }
}
