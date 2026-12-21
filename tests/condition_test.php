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

namespace availability_courseprogress;

/**
 * Unit tests for the course progress condition.
 *
 * @package    availability_courseprogress
 * @copyright  2026 Kelson da Costa Medeiros
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \availability_courseprogress\condition
 */
final class condition_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private $course;

    /** @var \stdClass Student. */
    private $student;

    /** @var array Course modules with completion tracking. */
    private array $tracked = [];

    /** @var \stdClass Restricted course module (the "certificate"), without completion tracking. */
    private $restricted;

    /**
     * Creates a course with four tracked pages, one restricted page and an enrolled student.
     *
     * @param bool $completion Whether completion is enabled in the course
     */
    private function create_course(bool $completion = true): void {
        global $DB;
        $this->resetAfterTest();
        set_config('enablecompletion', 1);
        set_config('enableavailability', 1);
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['enablecompletion' => 1]);
        for ($i = 0; $i < 4; $i++) {
            $this->tracked[] = $generator->create_module('page', [
                'course' => $this->course->id,
                'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
        }
        $this->restricted = $generator->create_module('page', ['course' => $this->course->id]);
        if (!$completion) {
            // Disabled after the modules are created: the generator warns about tracked modules in such a course.
            $DB->set_field('course', 'enablecompletion', 0, ['id' => $this->course->id]);
            rebuild_course_cache($this->course->id, true);
        }
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $this->setUser($this->student);
    }

    /**
     * Marks the first $count tracked pages as complete for the student.
     *
     * @param int $count
     */
    private function complete(int $count): void {
        global $DB;
        $DB->delete_records('course_modules_completion', ['userid' => $this->student->id]);
        for ($i = 0; $i < $count; $i++) {
            $DB->insert_record('course_modules_completion', (object) [
                'coursemoduleid' => $this->tracked[$i]->cmid,
                'userid' => $this->student->id,
                'completionstate' => COMPLETION_COMPLETE,
                'timemodified' => time(),
            ]);
        }
        \cache::make('core', 'completion')->purge();
    }

    /**
     * Whether the restricted page is available to the student with the given availability tree.
     *
     * @param string $json Availability tree
     * @return bool
     */
    private function available(string $json): bool {
        global $DB;
        $DB->set_field('course_modules', 'availability', $json, ['id' => $this->restricted->cmid]);
        rebuild_course_cache($this->course->id, true);
        $cm = get_fast_modinfo($this->course->id, $this->student->id)->get_cm($this->restricted->cmid);
        $information = '';
        return (new \core_availability\info_module($cm))->is_available($information, false, $this->student->id);
    }

    /**
     * Availability tree requiring (or, with $not, forbidding) at least $percent of the course.
     *
     * @param int $percent
     * @param bool $not
     * @return string
     */
    private static function tree(int $percent, bool $not = false): string {
        $condition = ['type' => 'courseprogress', 'courseprogress' => (string) $percent];
        $tree = $not ? ['op' => '!&', 'c' => [$condition], 'show' => true] : ['op' => '&', 'c' => [$condition],
            'showc' => [true]];
        return json_encode($tree);
    }

    public function test_requires_the_percentage(): void {
        $this->create_course();
        $this->complete(2);
        $this->assertFalse($this->available(self::tree(75)), '50% is less than 75%');
        $this->complete(3);
        $this->assertTrue($this->available(self::tree(75)), '75% is enough');
        $this->assertTrue($this->available(self::tree(0)), '0% is always enough');
    }

    public function test_negation(): void {
        $this->create_course();
        $this->complete(2);
        $this->assertTrue($this->available(self::tree(75, true)), 'NOT 75% with 50%');
        $this->complete(3);
        $this->assertFalse($this->available(self::tree(75, true)), 'NOT 75% with 75%');
        $this->complete(4);
        $this->assertFalse($this->available(self::tree(75, true)), 'NOT 75% with 100%');
    }

    public function test_course_completion_counts_as_full_progress(): void {
        global $DB;
        $this->create_course();
        $this->complete(1);
        $DB->insert_record('course_completions', (object) [
            'course' => $this->course->id,
            'userid' => $this->student->id,
            'timeenrolled' => time(),
            'timestarted' => time(),
            'timecompleted' => time(),
        ]);
        $this->assertTrue($this->available(self::tree(100)));
    }

    public function test_completion_disabled_never_allows(): void {
        $this->create_course(false);
        $this->assertFalse($this->available(self::tree(0)));
        $this->assertFalse($this->available(self::tree(50, true)));
    }

    public function test_structure_and_description(): void {
        global $CFG;
        require_once($CFG->dirroot . '/availability/tests/fixtures/mock_info.php');
        $this->resetAfterTest();
        $condition = new condition((object) ['type' => 'courseprogress', 'courseprogress' => '70']);
        $this->assertSame('{"type":"courseprogress","courseprogress":70}', json_encode($condition->save()));
        $this->assertSame('{courseprogress:>= 70%}', (string) $condition);
        $this->assertEquals((object) ['type' => 'courseprogress', 'courseprogress' => 70], condition::get_json(70));

        $course = $this->getDataGenerator()->create_course();
        $info = new \core_availability\mock_info($course);
        $this->assertStringContainsString('70%', $condition->get_description(false, false, $info));
        $this->assertStringContainsString('70%', $condition->get_description(false, true, $info));
    }

    /**
     * Invalid values for the constructor.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'missing' => [(object) ['type' => 'courseprogress']],
            'text' => [(object) ['type' => 'courseprogress', 'courseprogress' => 'abc']],
            'negative' => [(object) ['type' => 'courseprogress', 'courseprogress' => -1]],
            'above 100' => [(object) ['type' => 'courseprogress', 'courseprogress' => 101]],
            'fraction' => [(object) ['type' => 'courseprogress', 'courseprogress' => 70.5]],
        ];
    }

    /**
     * The constructor refuses invalid values.
     *
     * @dataProvider invalid_provider
     * @param \stdClass $structure
     */
    public function test_invalid_structure(\stdClass $structure): void {
        $this->expectException(\coding_exception::class);
        new condition($structure);
    }
}
