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

declare(strict_types=1);

namespace bbbext_bnx_datahub\reportbuilder\datasource;

use bbbext_bnx\hook\filter_report_courses;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder_generator;
use core_reportbuilder_testcase;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("{$CFG->dirroot}/reportbuilder/tests/helpers.php");

/**
 * Tests that the reports of DataHub keep to the courses other plugins allow.
 *
 * @package   bbbext_bnx_datahub
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
#[\PHPUnit\Framework\Attributes\CoversClass(rooms::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\bbbext_bnx_datahub\local\services\meeting_service::class)]
final class report_course_filter_test extends core_reportbuilder_testcase {
    /**
     * Create a custom report on the rooms source and return the names of the rooms it shows.
     *
     * @return string[]
     */
    protected function get_room_names(): array {
        /** @var core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Rooms', 'source' => rooms::class, 'default' => false]);
        $generator->create_column(['reportid' => $report->get('id'), 'uniqueidentifier' => 'room:name']);
        $names = array_column($this->get_custom_report_content($report->get('id')), 'c0_name');
        sort($names);
        return $names;
    }

    /**
     * Rooms of every course are shown when no plugin limits the courses.
     */
    public function test_rooms_without_conditions(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $othercourse = $generator->create_course();
        $generator->create_module('bigbluebuttonbn', ['course' => $course->id, 'name' => 'Room A']);
        $generator->create_module('bigbluebuttonbn', ['course' => $othercourse->id, 'name' => 'Room B']);

        $this->redirectHook(filter_report_courses::class, static function (): void {
        });

        $this->assertSame(['Room A', 'Room B'], $this->get_room_names());
    }

    /**
     * Only the rooms of the courses a plugin allows are shown, even to a site administrator.
     */
    public function test_rooms_with_condition(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $othercourse = $generator->create_course();
        $generator->create_module('bigbluebuttonbn', ['course' => $course->id, 'name' => 'Room A']);
        $generator->create_module('bigbluebuttonbn', ['course' => $othercourse->id, 'name' => 'Room B']);

        $this->redirectHook(filter_report_courses::class, static function (filter_report_courses $hook) use ($course): void {
            $param = database::generate_param_name();
            $hook->add_condition("{$hook->coursefield} = :{$param}", [$param => $course->id]);
        });

        $this->assertSame(['Room A'], $this->get_room_names());
    }
}
