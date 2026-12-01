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

/**
 * Unit tests for the condition evaluator.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quizaccess_profilefields\condition_evaluator
 */
final class condition_evaluator_test extends \advanced_testcase {
    /**
     * Build a condition record.
     *
     * @param string $operator
     * @param array $values
     * @param string $missing
     * @param int $ignorecase
     * @param int $ignorespaces
     * @param int $includeempty
     * @return \stdClass
     */
    protected static function condition(
        string $operator,
        array $values = [],
        string $missing = 'empty',
        int $ignorecase = 0,
        int $ignorespaces = 0,
        int $includeempty = 0
    ): \stdClass {
        return (object) [
            'operator' => $operator,
            'value' => empty($values) ? '' : json_encode($values),
            'missingfield' => $missing,
            'ignorecase' => $ignorecase,
            'ignorespaces' => $ignorespaces,
            'includeempty' => $includeempty,
        ];
    }

    /**
     * Data provider for test_evaluate.
     *
     * @return array
     */
    public static function evaluate_provider(): array {
        $debt = ['0', '0.00'];
        return [
            // Text (deudor): values compared as text, never as numbers.
            'text equals 0, user 0' => ['text', self::condition('equals', $debt), '0', true],
            'text equals 0, user 0.00' => ['text', self::condition('equals', $debt), '0.00', true],
            'text equals 0, user 140.00' => ['text', self::condition('equals', $debt), '140.00', false],
            'text equals 0, no record, as empty' => ['text', self::condition('equals', $debt), null, false],
            'text equals 0, no record, excluded' => ['text', self::condition('equals', $debt, 'exclude'), null, true],
            'text equals, only 0 listed, user 0.00' => ['text', self::condition('equals', ['0']), '0.00', false],
            'text notequals 0, user 140.00' => ['text', self::condition('notequals', $debt), '140.00', true],
            'text notequals 0, user 0' => ['text', self::condition('notequals', $debt), '0', false],
            'text empty, user 0 is not empty' => ['text', self::condition('empty'), '0', false],
            'text empty, user blank' => ['text', self::condition('empty'), '  ', true],
            'text empty, no record, as empty' => ['text', self::condition('empty'), null, true],
            'text notempty, user 0' => ['text', self::condition('notempty'), '0', true],
            'text notempty, no record, as empty' => ['text', self::condition('notempty'), null, false],
            'text case sensitive' => ['text', self::condition('equals', ['HR']), 'hr', false],
            'text ignore case' => ['text', self::condition('equals', ['HR'], 'empty', 1), 'hr', true],
            'text spaces sensitive' => ['text', self::condition('equals', ['HR']), ' H R ', false],
            'text ignore spaces' => ['text', self::condition('equals', ['HR'], 'empty', 0, 1), ' H R ', true],
            'text equals, include empty, user blank' => ['text', self::condition('equals', $debt, 'empty', 0, 0, 1), ' ', true],
            'text equals, include empty, no record' => ['text', self::condition('equals', $debt, 'empty', 0, 0, 1), null, true],
            'text equals, include empty, user 0' => ['text', self::condition('equals', $debt, 'empty', 0, 0, 1), '0', true],
            'text equals, include empty, user 140' => ['text', self::condition('equals', $debt, 'empty', 0, 0, 1), '140.00', false],
            'text equals, no include empty, blank' => ['text', self::condition('equals', $debt), '', false],
            'text notequals, include empty, blank' => ['text', self::condition('notequals', $debt, 'empty', 0, 0, 1), '', false],
            'text notequals, include empty, 140' => ['text', self::condition('notequals', $debt, 'empty', 0, 0, 1), '140.00', true],
            'text ignore both' => ['text', self::condition('equals', ['HR'], 'empty', 1, 1), ' h r ', true],
            // Social fields behave as text.
            'social equals' => ['social', self::condition('equals', ['@exducere']), '@exducere', true],
            // Checkbox.
            'checkbox checked, user 1' => ['checkbox', self::condition('checked'), '1', true],
            'checkbox checked, user 0' => ['checkbox', self::condition('checked'), '0', false],
            'checkbox notchecked, user 0' => ['checkbox', self::condition('notchecked'), '0', true],
            'checkbox notchecked, no record, as empty' => ['checkbox', self::condition('notchecked'), null, true],
            'checkbox checked, no record, as empty' => ['checkbox', self::condition('checked'), null, false],
            // Drop-down menu.
            'menu equals any' => ['menu', self::condition('equals', ['Física', 'Visual']), 'Visual', true],
            'menu equals none' => ['menu', self::condition('equals', ['Física', 'Visual']), 'Ninguna', false],
            'menu notequals' => ['menu', self::condition('notequals', ['Física', 'Visual']), 'Ninguna', true],
            'menu notselected, empty' => ['menu', self::condition('notselected'), '', true],
            'menu notselected, selected' => ['menu', self::condition('notselected'), 'Ninguna', false],
            'menu notselected, no record' => ['menu', self::condition('notselected'), null, true],
            // Text area.
            'textarea empty html' => ['textarea', self::condition('empty'), '<p>&nbsp;</p>', true],
            'textarea notempty' => ['textarea', self::condition('notempty'), '<p>Hola</p>', true],
            // Date/time.
            'date after' => ['datetime', self::condition('after', [1000]), '2000', true],
            'date after, equal' => ['datetime', self::condition('after', [2000]), '2000', false],
            'date before' => ['datetime', self::condition('before', [3000]), '2000', true],
            'date between' => ['datetime', self::condition('between', [1000, 3000]), '2000', true],
            'date between, outside' => ['datetime', self::condition('between', [1000, 1500]), '2000', false],
            'date sameday' => ['datetime', self::condition('sameday', [1767225600]), '1767229200', true],
            'date not set' => ['datetime', self::condition('before', [3000]), '0', false],
            'date no record, excluded' => ['datetime', self::condition('before', [3000], 'exclude'), null, true],
        ];
    }

    /**
     * Test evaluating conditions.
     *
     * @dataProvider evaluate_provider
     * @param string $datatype
     * @param \stdClass $condition
     * @param string|null $userdata
     * @param bool $expected
     */
    public function test_evaluate(string $datatype, \stdClass $condition, ?string $userdata, bool $expected): void {
        $this->resetAfterTest();
        $this->setTimezone('UTC');
        $this->assertSame($expected, condition_evaluator::evaluate($condition, $datatype, $userdata));
    }

    /**
     * Test the action of a condition and the 'field not created' option.
     */
    public function test_is_blocked(): void {
        $allow = self::condition('equals', ['0']);
        $deny = self::condition('equals', ['0']);
        $deny->accessaction = 'deny';
        $this->assertFalse(condition_evaluator::is_blocked($allow, 'text', '0'));
        $this->assertTrue(condition_evaluator::is_blocked($allow, 'text', '5'));
        $this->assertTrue(condition_evaluator::is_blocked($deny, 'text', '0'));
        $this->assertFalse(condition_evaluator::is_blocked($deny, 'text', '5'));
        // Without record, treated as empty.
        $this->assertTrue(condition_evaluator::is_blocked($allow, 'text', null));
        $this->assertFalse(condition_evaluator::is_blocked($deny, 'text', null));
        // Without record, excluded: never blocked whatever the action.
        $allow->missingfield = 'exclude';
        $deny->missingfield = 'exclude';
        $deny->operator = 'notequals';
        $this->assertFalse(condition_evaluator::is_blocked($allow, 'text', null));
        $this->assertFalse(condition_evaluator::is_blocked($deny, 'text', null));
    }

    /**
     * Test the operators offered per field type.
     */
    public function test_get_operators(): void {
        $this->assertSame(['checked', 'notchecked'], array_keys(condition_evaluator::get_operators('checkbox')));
        $this->assertSame(
            ['after', 'before', 'sameday', 'between'],
            array_keys(condition_evaluator::get_operators('datetime'))
        );
        $this->assertSame(['equals', 'notequals', 'notselected'], array_keys(condition_evaluator::get_operators('menu')));
        $this->assertSame(
            ['empty', 'notempty', 'equals', 'notequals'],
            array_keys(condition_evaluator::get_operators('text'))
        );
        $this->assertSame(
            ['empty', 'notempty', 'equals', 'notequals'],
            array_keys(condition_evaluator::get_operators('social'))
        );
        $this->assertSame(['empty', 'notempty'], array_keys(condition_evaluator::get_operators('textarea')));
    }
}
