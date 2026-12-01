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

namespace quizaccess_profilefields;

use mod_quiz\quiz_settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/profilefields/rule.php');
require_once($CFG->dirroot . '/mod/quiz/accessrule/profilefields/db/upgradelib.php');

/**
 * Tests for the quizaccess_profilefields access rule and the upgrade of legacy conditions.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_profilefields
 */
final class rule_test extends \advanced_testcase {
    /**
     * Create a condition and assign it to a quiz.
     *
     * @param int $quizid
     * @param int $fieldid
     * @param string $operator
     * @param array $values
     * @param string $missing
     * @param string $message
     * @param string $action
     * @return int condition id
     */
    protected function add_condition(
        int $quizid,
        int $fieldid,
        string $operator,
        array $values,
        string $missing,
        string $message = '',
        string $action = 'allow'
    ): int {
        global $DB;
        $id = $DB->insert_record('quizaccess_profilefields_conditions', (object) [
            'name' => 'Condición <b>' . $operator . '</b>',
            'fieldid' => $fieldid,
            'operator' => $operator,
            'value' => $values ? json_encode($values) : '',
            'message' => json_encode(['text' => $message, 'format' => FORMAT_HTML]),
            'missingfield' => $missing,
            'accessaction' => $action,
            'ignorecase' => 0,
            'ignorespaces' => 0,
            'sortorder' => 1,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $DB->insert_record('quizaccess_profilefields_quizzes', (object) ['quizid' => $quizid, 'conditions' => $id]);
        return $id;
    }

    /**
     * Evaluate the rule for a user.
     *
     * @param int $quizid
     * @param \stdClass $user
     * @return string|false
     */
    protected function prevent_access(int $quizid, \stdClass $user) {
        $this->setUser($user);
        $rule = \quizaccess_profilefields::make(quiz_settings::create($quizid, $user->id), time(), false);
        $this->assertNotNull($rule);
        return $rule->prevent_access();
    }

    /**
     * Allow / block for the debt (deudor) scenarios, including users without a data record.
     */
    public function test_prevent_access_debt(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $field = $gen->create_custom_profile_field(['shortname' => 'deudor', 'name' => 'Deudor', 'datatype' => 'text']);
        $course = $gen->create_course();
        $quiz = $gen->create_module('quiz', ['course' => $course->id]);

        $users = [];
        foreach (['norecord' => null, 'zero' => '0', 'zerodec' => '0.00', 'debt' => '140.00', 'xss' => '<b>1</b>'] as $k => $v) {
            $users[$k] = $gen->create_user();
            if ($v !== null) {
                $DB->insert_record('user_info_data', (object) ['userid' => $users[$k]->id, 'fieldid' => $field->id,
                    'data' => $v, 'dataformat' => 0]);
            }
        }

        // Only users without debt can access; users without record are evaluated as empty.
        $cid = $this->add_condition($quiz->id, $field->id, 'equals', ['0', '0.00'], 'empty', '<p>Tiene deuda</p>');
        $this->assertFalse($this->prevent_access($quiz->id, $users['zero']));
        $this->assertFalse($this->prevent_access($quiz->id, $users['zerodec']));
        $message = $this->prevent_access($quiz->id, $users['debt']);
        $this->assertStringContainsString('Tiene deuda', $message);
        $this->assertStringContainsString('140.00', $message);
        $this->assertStringContainsString('<strong>(' . $users['debt']->id . ')</strong>', $message);
        $this->assertStringContainsString('<strong>(' . $quiz->id . ')</strong>', $message);
        $this->assertStringContainsString('<strong>(' . $course->id . ')</strong>', $message);
        $this->assertStringContainsString('<strong>(' . $cid . ')</strong>', $message);
        $message = $this->prevent_access($quiz->id, $users['norecord']);
        $this->assertStringContainsString(get_string('fieldnotcreated', 'quizaccess_profilefields'), $message);

        // The user value is escaped in the message.
        $message = $this->prevent_access($quiz->id, $users['xss']);
        $this->assertStringContainsString('&lt;b&gt;1&lt;/b&gt;', $message);
        $this->assertStringNotContainsString('<b>1</b>', $message);

        // Excluding users without record from the validation lets them in.
        $DB->set_field('quizaccess_profilefields_conditions', 'missingfield', 'exclude', ['id' => $cid]);
        $this->assertFalse($this->prevent_access($quiz->id, $users['norecord']));
    }

    /**
     * All the conditions of a quiz must be met.
     */
    public function test_prevent_access_all_conditions(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $debt = $gen->create_custom_profile_field(['shortname' => 'deudor', 'name' => 'Deudor', 'datatype' => 'text']);
        $ppl = $gen->create_custom_profile_field(['shortname' => 'ppl', 'name' => 'PPL', 'datatype' => 'checkbox']);
        $course = $gen->create_course();
        $quiz = $gen->create_module('quiz', ['course' => $course->id]);
        $this->add_condition($quiz->id, $debt->id, 'equals', ['0'], 'empty');
        $this->add_condition($quiz->id, $ppl->id, 'notchecked', [], 'empty');

        $user = $gen->create_user();
        $DB->insert_record('user_info_data', (object) ['userid' => $user->id, 'fieldid' => $debt->id, 'data' => '0']);
        $this->assertFalse($this->prevent_access($quiz->id, $user));

        $DB->insert_record('user_info_data', (object) ['userid' => $user->id, 'fieldid' => $ppl->id, 'data' => '1']);
        $this->assertIsString($this->prevent_access($quiz->id, $user));
    }

    /**
     * A 'deny' condition blocks the users that meet it.
     */
    public function test_prevent_access_deny_action(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $field = $gen->create_custom_profile_field(['shortname' => 'deudor', 'name' => 'Deudor', 'datatype' => 'text']);
        $course = $gen->create_course();
        $quiz = $gen->create_module('quiz', ['course' => $course->id]);

        // Deny access to users with a debt: anything that is not 0 / 0.00.
        $cid = $this->add_condition($quiz->id, $field->id, 'notequals', ['0', '0.00'], 'exclude', '', 'deny');
        $users = [];
        foreach (['norecord' => null, 'zero' => '0', 'debt' => '154.53'] as $k => $v) {
            $users[$k] = $gen->create_user();
            if ($v !== null) {
                $DB->insert_record('user_info_data', (object) ['userid' => $users[$k]->id, 'fieldid' => $field->id,
                    'data' => $v, 'dataformat' => 0]);
            }
        }
        $this->assertFalse($this->prevent_access($quiz->id, $users['zero']));
        $this->assertIsString($this->prevent_access($quiz->id, $users['debt']));
        $this->assertFalse($this->prevent_access($quiz->id, $users['norecord']));

        // Treated as empty, '' is different from 0, so the user without record is denied.
        $DB->set_field('quizaccess_profilefields_conditions', 'missingfield', 'empty', ['id' => $cid]);
        $this->assertIsString($this->prevent_access($quiz->id, $users['norecord']));
    }

    /**
     * Data provider for test_convert_legacy_condition.
     *
     * @return array
     */
    public static function convert_legacy_provider(): array {
        return [
            'text equals' => ['text', 'equals', 'HR', 'exclude', 'equals', ['HR'], 'deny', 'empty', 0],
            'text notcontains' => ['text', 'notcontains', 'HR', 'include', 'notequals', ['HR'], 'deny', 'exclude', 0],
            'text containsi' => ['text', 'containsi', 'hr', 'include', 'equals', ['hr'], 'deny', 'exclude', 1],
            'text isempty' => ['text', 'isempty', '', 'exclude', 'empty', [], 'deny', 'empty', 0],
            'text isnotempty' => ['text', 'isnotempty', '', 'exclude', 'notempty', [], 'deny', 'empty', 0],
            'checkbox equals 1' => ['checkbox', 'equals', '1', 'exclude', 'checked', [], 'deny', 'empty', 0],
            'checkbox equals 0' => ['checkbox', 'equals', '0', 'exclude', 'notchecked', [], 'deny', 'empty', 0],
            'menu isempty' => ['menu', 'isempty', '', 'exclude', 'notselected', [], 'deny', 'empty', 0],
            'menu isnotempty' => ['menu', 'isnotempty', '', 'exclude', 'notselected', [], 'allow', 'empty', 0],
            'datetime isempty' => ['datetime', 'isempty', '', 'exclude', 'after', [0], 'allow', 'empty', 0],
        ];
    }

    /**
     * Test converting legacy conditions on upgrade.
     *
     * @dataProvider convert_legacy_provider
     * @param string $datatype
     * @param string $operator
     * @param string $value
     * @param string $missing
     * @param string $newoperator
     * @param array $newvalues
     * @param string $newaction
     * @param string $newmissing
     * @param int $ignorecase
     */
    public function test_convert_legacy_condition(
        string $datatype,
        string $operator,
        string $value,
        string $missing,
        string $newoperator,
        array $newvalues,
        string $newaction,
        string $newmissing,
        int $ignorecase
    ): void {
        $condition = (object) ['operator' => $operator, 'value' => $value, 'missingfield' => $missing];
        $field = (object) ['datatype' => $datatype, 'param1' => "A\nB"];
        $result = quizaccess_profilefields_convert_legacy_condition($condition, $field);
        $this->assertSame($newoperator, $result->operator);
        $this->assertSame($newvalues, condition_evaluator::decode_values($result->value));
        $this->assertSame($newaction, $result->accessaction);
        $this->assertSame($newmissing, $result->missingfield);
        $this->assertSame($ignorecase, $result->ignorecase);
    }
}
