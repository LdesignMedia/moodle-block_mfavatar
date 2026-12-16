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
 * Tests for initials avatars generated without bundled libraries.
 *
 * @package block_mfavatar
 * @copyright 2026 Ldesign Media
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class avatargenerator_test extends \advanced_testcase {
    /**
     * Test two words, a single name, transliteration and the empty placeholder.
     */
    public function test_initials(): void {
        $generator = new class extends avatargenerator {
            /**
             * Expose the initials for testing.
             *
             * @param string $name Formatted name
             * @return string Initials
             */
            public function extract_initials(string $name): string {
                return parent::initials($name);
            }
        };
        $this->assertSame('AL', $generator->extract_initials('  Ada   Lovelace  '));
        $this->assertSame('LI', $generator->extract_initials('Lin'));
        $this->assertSame('EG', $generator->extract_initials('Émile García'));
        $this->assertSame('?', $generator->extract_initials(' '));
    }

    /**
     * Check the PNG, including the transparent corners and the foreground text.
     */
    public function test_profile_icon(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Wendy', 'lastname' => 'Wu']);
        (new avatargenerator())->set_avatar_single_user($user);
        $context = \context_user::instance($user->id);
        $file = get_file_storage()->get_file($context->id, 'user', 'icon', 0, '/', 'f1.png');
        $this->assertNotFalse($file);
        $this->assertEquals($file->get_id(), $DB->get_field('user', 'picture', ['id' => $user->id]));
        $image = imagecreatefromstring($file->get_content());
        $this->assertSame(100, imagesx($image));
        $this->assertSame(100, imagesy($image));
        $this->assertSame(127, imagecolorat($image, 0, 0) >> 24);
        $this->assertSame(0, imagecolorat($image, 50, 8) >> 24);
        $row = [];
        for ($x = 0; $x < 100; $x++) {
            $row[] = imagecolorat($image, $x, 50);
        }
        $this->assertContains(0xffffff, $row);
    }

    /**
     * A scheduled run uses the same full name and respects pictures already set.
     */
    public function test_scheduled_avatars(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $generator = new avatargenerator();
        $generator->set_avatar_for_all_users();
        $picture = $DB->get_field('user', 'picture', ['id' => $user->id]);
        $this->assertGreaterThan(0, $picture);
        $hash = get_file_storage()->get_file_by_id($picture)->get_contenthash();
        $generator->set_avatar_for_all_users();
        $this->assertEquals($picture, $DB->get_field('user', 'picture', ['id' => $user->id]));
        $generator->set_avatar_single_user($user);
        $newpicture = $DB->get_field('user', 'picture', ['id' => $user->id]);
        $this->assertSame($hash, get_file_storage()->get_file_by_id($newpicture)->get_contenthash());
    }
}
