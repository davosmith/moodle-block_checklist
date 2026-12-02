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

namespace block_checklist;

use block_checklist\output\mobile;

/**
 * Access checks of the mobile block view.
 *
 * @package   block_checklist
 * @copyright 2026 ISB Bayern
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(mobile::class)]
final class mobile_view_access_test extends \advanced_testcase {
    /**
     * Create a course with an overview block and a student enrolled in it.
     *
     * @return array [course, block instance, student]
     */
    private function create_overview_block(): array {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $checklist = $generator->create_module('checklist', ['course' => $course->id, 'name' => 'Own checklist']);
        $DB->insert_record('checklist_item', ['checklist' => $checklist->id, 'displaytext' => 'Item', 'position' => 1]);
        $student = $generator->create_and_enrol($course, 'student');
        $block = $generator->create_block('checklist', [
            'parentcontextid' => \context_course::instance($course->id)->id,
            'configdata' => base64_encode(serialize((object)['checklistoverview' => 1])),
        ]);
        return [$course, $block, $student];
    }

    /**
     * The overview must not list checklists of a course the user is not enrolled in.
     */
    public function test_mobile_view_overview_rejects_foreign_course(): void {
        $this->resetAfterTest();
        [, $block, $student] = $this->create_overview_block();
        $othercourse = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_module('checklist', ['course' => $othercourse->id, 'name' => 'Foreign checklist']);
        $this->setUser($student);

        $this->expectException(\require_login_exception::class);
        mobile::mobile_view(['blockid' => $block->id, 'contextlevel' => 'course', 'instanceid' => $othercourse->id]);
    }

    /**
     * An enrolled user still gets the overview of their own course.
     */
    public function test_mobile_view_overview_own_course(): void {
        $this->resetAfterTest();
        [$course, $block, $student] = $this->create_overview_block();
        $this->setUser($student);

        $result = mobile::mobile_view(['blockid' => $block->id, 'contextlevel' => 'course', 'instanceid' => $course->id]);

        $this->assertStringContainsString('Own checklist', $result['templates'][0]['html']);
    }
}
