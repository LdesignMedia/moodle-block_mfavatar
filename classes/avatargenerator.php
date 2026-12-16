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
 * Generate avatars
 *
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @package   block_mfavatar
 * @copyright 2018 MFreak.nl | LdesignMedia.nl
 * @author    Luuk Verhoeven
 **/

namespace block_mfavatar;

use context_user;
use core_text;
use stdClass;

/**
 * Class avatargenerator
 *
 * @package   block_mfavatar
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @copyright 2018 MFreak.nl | LdesignMedia.nl
 */
class avatargenerator {
    /** @var int[] Original background palette, indexed by the sum of the name bytes. */
    private const BACKGROUNDS = [
        0xf44336, 0xe91e63, 0x9c27b0, 0x673ab7, 0x3f51b5,
        0x2196f3, 0x03a9f4, 0x00bcd4, 0x009688, 0x4caf50,
        0x8bc34a, 0xcddc39, 0xffc107, 0xff9800, 0xff5722,
    ];

    /**
     * Allow overriding user picture.
     * @var bool
     */
    protected $overrideavatar = false;

    /**
     * Avatargenerator constructor.
     *
     * @throws \dml_exception
     */
    public function __construct() {
        global $CFG;
        require_once("$CFG->libdir/gdlib.php");

        $override = get_config('block_mfavatar', 'avatar_initials_forced');
        $this->overrideavatar = !empty($override);
    }

    /**
     * Set new avatar for a single user.
     *
     * @param stdClass $user
     * @param string   $parts
     *
     * @throws \dml_exception
     */
    public function set_avatar_single_user($user, $parts = 'fullname'): void {
        $this->save($user);
    }

    /**
     * Set new avatar for all users.
     *
     * @param string $parts
     *
     * @throws \dml_exception
     */
    public function set_avatar_for_all_users($parts = 'fullname'): void {

        global $DB;
        $params = [
            'deleted' => 0,
        ];

        if (!$this->overrideavatar) {
            $params['picture'] = 0;
        }

        $fields = 'id,picture,email,' . implode(',', \core_user\fields::get_name_fields());
        $rs = $DB->get_recordset('user', $params, '', $fields);
        try {
            foreach ($rs as $user) {
                $this->set_avatar_single_user($user, $parts);
            }
        } finally {
            $rs->close();
        }
    }

    /**
     * Use the first two words, or two letters for a single name.
     *
     * @param string $name Formatted Moodle name
     * @return string Initials suitable for the bundled font
     */
    protected function initials(string $name): string {
        $words = preg_split('/\s+/', trim(core_text::specialtoascii($name)), 3, PREG_SPLIT_NO_EMPTY);
        if (isset($words[1])) {
            return strtoupper($words[0][0] . $words[1][0]);
        }
        return strtoupper(substr($words[0] ?? '?', 0, 2));
    }

    /**
     * Render a circular PNG using the GD extension already used by Moodle.
     *
     * @param string $name Formatted Moodle name
     * @param string $path Temporary output file
     * @return bool Whether the PNG was written
     */
    private function render_avatar(string $name, string $path): bool {
        $image = imagecreatetruecolor(100, 100);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        $index = array_sum(unpack('C*', $name)) % count(self::BACKGROUNDS);
        imagefilledellipse($image, 50, 50, 99, 99, self::BACKGROUNDS[$index]);

        $text = $this->initials($name);
        $font = __DIR__ . '/../fonts/OpenSans-Bold.ttf';
        $white = imagecolorallocate($image, 255, 255, 255);
        if (function_exists('imagettftext')) {
            // Fit wide pairs such as WW within the circle.
            $size = 36;
            $bounds = imagettfbbox($size, 0, $font, $text);
            if ($bounds[2] - $bounds[0] > 84) {
                $size = floor($size * 84 / ($bounds[2] - $bounds[0]));
                $bounds = imagettfbbox($size, 0, $font, $text);
            }
            $x = (int)round(50 - ($bounds[0] + $bounds[2]) / 2);
            $y = (int)round(50 - ($bounds[1] + $bounds[7]) / 2);
            imagettftext($image, $size, 0, $x, $y, $white, $font, $text);
        } else {
            $x = (int)round(50 - imagefontwidth(5) * strlen($text) / 2);
            imagestring($image, 5, $x, 50 - intdiv(imagefontheight(5), 2), $text, $white);
        }
        return imagepng($image, $path);
    }

    /**
     * Save the generated image as a Moodle profile picture.
     *
     * @param stdClass $user User record
     */
    protected function save(stdClass $user): void {
        global $DB;

        // Skip if Gravatar is enabled and user has a Gravatar.
        if (
            $this->gravatar_enabled() &&
            $this->user_has_gravatar($user) &&
            !$this->overrideavatar
        ) {
            return;
        }

        $context = context_user::instance($user->id, MUST_EXIST);
        $tempfile = tempnam(make_temp_directory('block_mfavatar'), 'avatar');
        if (!$tempfile) {
            return;
        }
        try {
            if (!$this->render_avatar(fullname($user), $tempfile)) {
                return;
            }
            $newpicture = process_new_icon($context, 'user', 'icon', 0, $tempfile, true);
            if ($newpicture && $newpicture != $user->picture) {
                $DB->set_field('user', 'picture', $newpicture, ['id' => $user->id]);
            }
        } finally {
            unlink($tempfile);
        }
    }

    /**
     * Check if Gravatar is enabled in Moodle.
     *
     * @return bool
     */
    private function gravatar_enabled(): bool {
        global $CFG;

        return !empty($CFG->enablegravatar);
    }

    /**
     * Check if user has a Gravatar.
     *
     * @param stdClass $user
     *
     * @return bool
     */
    private function user_has_gravatar(stdClass $user): bool {
        $hash = md5(strtolower(trim($user->email)));
        $uri = 'https://www.gravatar.com/avatar/' . $hash . '?d=404';
        $headers = @get_headers($uri);
        if (!preg_match("|200|", $headers[0])) {
            return false;
        }

        return true;
    }
}
