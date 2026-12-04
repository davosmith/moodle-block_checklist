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
 * Separate groups handling of the mobile block view.
 *
 * @package   block_checklist
 * @copyright 2026 ISB Bayern
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(mobile::class)]
final class mobile_groups_test extends \advanced_testcase {
    /**
     * Create a separate groups checklist block with one student in each of two groups and a report viewer.
     *
     * @return array [block instance, report viewer, student in group 1, student in group 2, group 1]
     */
    private function create_separate_groups_block(): array {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS]);
        $checklist = $generator->create_module('checklist', ['course' => $course->id, 'groupmode' => SEPARATEGROUPS]);
        $DB->insert_record('checklist_item', ['checklist' => $checklist->id, 'displaytext' => 'Item', 'position' => 1]);
        $group1 = $generator->create_group(['courseid' => $course->id]);
        $group2 = $generator->create_group(['courseid' => $course->id]);
        $student1 = $generator->create_and_enrol($course, 'student', ['firstname' => 'Groupone']);
        $student2 = $generator->create_and_enrol($course, 'student', ['firstname' => 'Grouptwo']);
        $generator->create_group_member(['groupid' => $group1->id, 'userid' => $student1->id]);
        $generator->create_group_member(['groupid' => $group2->id, 'userid' => $student2->id]);

        // Report access without moodle/site:accessallgroups.
        $roleid = $generator->create_role();
        assign_capability('mod/checklist:viewreports', CAP_ALLOW, $roleid, \context_system::instance());
        $viewer = $generator->create_and_enrol($course, 'student');
        role_assign($roleid, $viewer->id, \context_course::instance($course->id));

        $block = $generator->create_block('checklist', [
            'parentcontextid' => \context_course::instance($course->id)->id,
            'configdata' => base64_encode(serialize((object)['checklistid' => $checklist->id])),
        ]);
        return [$block, $viewer, $student1, $student2, $group1];
    }

    /**
     * A report viewer who is in no group must not see any users under separate groups.
     */
    public function test_mobile_view_separate_groups_viewer_without_group(): void {
        $this->resetAfterTest();
        [$block, $viewer, $student1, $student2] = $this->create_separate_groups_block();
        $this->setUser($viewer);

        $result = mobile::mobile_view(['blockid' => $block->id, 'contextlevel' => 'course', 'instanceid' => 0]);

        $this->assertStringNotContainsString('Groupone', $result['otherdata']['groupsusers']);
        $this->assertStringNotContainsString('Grouptwo', $result['otherdata']['groupsusers']);
    }

    /**
     * A report viewer in a group still sees the members of that group only.
     */
    public function test_mobile_view_separate_groups_viewer_in_group(): void {
        $this->resetAfterTest();
        [$block, $viewer, $student1, $student2, $group1] = $this->create_separate_groups_block();
        $this->getDataGenerator()->create_group_member(['groupid' => $group1->id, 'userid' => $viewer->id]);
        $this->setUser($viewer);

        $result = mobile::mobile_view(['blockid' => $block->id, 'contextlevel' => 'course', 'instanceid' => 0]);

        $this->assertStringContainsString('Groupone', $result['otherdata']['groupsusers']);
        $this->assertStringNotContainsString('Grouptwo', $result['otherdata']['groupsusers']);
    }
}
