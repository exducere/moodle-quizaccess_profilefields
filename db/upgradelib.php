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
 * Upgrade helpers for the quizaccess_profilefields plugin.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Casen Xu <casenxu@exducereonline.com>
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Convert a condition created with the legacy operators to the per field type operators.
 *
 * Legacy conditions BLOCKED the user when the operator matched, so they are converted to
 * conditions with the 'deny' action that keep the same meaning. Legacy 'missingfield' was
 * 'include' (allow users without data) or 'exclude' (deny them); it becomes 'exclude' (skip
 * the condition) or 'empty' (evaluate the condition with an empty value).
 *
 * @param stdClass $condition legacy condition record (operator, value, missingfield).
 * @param stdClass|null $field the profile field (datatype, param1), null if it no longer exists.
 * @return stdClass the fields to update (operator, value, accessaction, missingfield, ignorecase, ignorespaces).
 */
function quizaccess_profilefields_convert_legacy_condition(stdClass $condition, ?stdClass $field): stdClass {
    $datatype = $field ? $field->datatype : 'text';
    $op = $condition->operator;
    $value = (string) $condition->value;
    $result = new stdClass();
    $result->accessaction = 'deny';
    $result->ignorecase = in_array($op, ['containsi', 'notcontainsi']) ? 1 : 0;
    $result->ignorespaces = 0;
    $result->missingfield = ($condition->missingfield === 'include') ? 'exclude' : 'empty';
    $values = [];

    if ($datatype === 'checkbox') {
        // Legacy operators compared the stored '1' / '0'; empty('0') was true.
        if ($op === 'isempty') {
            $blockschecked = false;
        } else if ($op === 'isnotempty') {
            $blockschecked = true;
        } else if (in_array($op, ['equals', 'contains', 'containsi'])) {
            $blockschecked = (trim($value) === '1');
        } else {
            $blockschecked = (trim($value) !== '1');
        }
        $result->operator = $blockschecked ? 'checked' : 'notchecked';
    } else if ($datatype === 'menu' && $op === 'isempty') {
        $result->operator = 'notselected';
    } else if ($datatype === 'menu' && $op === 'isnotempty') {
        // Blocked any selected option: allow only users without a selection.
        $result->operator = 'notselected';
        $result->accessaction = 'allow';
    } else if ($datatype === 'datetime' && in_array($op, ['isempty', 'isnotempty'])) {
        // A date is set when it is after the epoch.
        $result->operator = 'after';
        $values = [0];
        $result->accessaction = ($op === 'isempty') ? 'allow' : 'deny';
    } else if ($op === 'isempty') {
        $result->operator = 'empty';
    } else if ($op === 'isnotempty') {
        $result->operator = 'notempty';
    } else if (in_array($op, ['equals', 'contains', 'containsi'])) {
        // There is no 'contains' operator any more: the closest one compares the whole value.
        $result->operator = 'equals';
        $values = [$value];
    } else {
        $result->operator = 'notequals';
        $values = [$value];
    }

    $result->value = empty($values) ? '' : json_encode(array_values($values));
    return $result;
}
