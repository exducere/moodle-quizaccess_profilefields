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

use core_text;

/**
 * Operators available per profile field type and evaluation of a condition against a user value.
 *
 * evaluate() tells whether the user meets a condition; is_blocked() applies the action of the
 * condition (allow or deny access when the condition is met) and the 'field not created' option.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Casen Xu <casenxu@exducereonline.com>
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class condition_evaluator {
    /** @var string Treat a user without a user_info_data record as having an empty value. */
    public const MISSING_EMPTY = 'empty';

    /** @var string Skip the condition for a user without a user_info_data record. */
    public const MISSING_EXCLUDE = 'exclude';

    /** @var string Access is allowed when the condition is met (and blocked when it is not). */
    public const ACTION_ALLOW = 'allow';

    /** @var string Access is denied when the condition is met. */
    public const ACTION_DENY = 'deny';

    /** @var array Operators grouped by operator group. */
    public const OPERATORS = [
        'checkbox' => ['checked', 'notchecked'],
        'datetime' => ['after', 'before', 'sameday', 'between'],
        'menu' => ['equals', 'notequals', 'notselected'],
        'text' => ['empty', 'notempty', 'equals', 'notequals'],
        'textarea' => ['empty', 'notempty'],
    ];

    /**
     * Return the operator group used for a profile field datatype.
     *
     * Text input, social and any other (third party) field types are handled as plain text.
     *
     * @param string $datatype profile field datatype.
     * @return string one of the keys of self::OPERATORS.
     */
    public static function get_group(string $datatype): string {
        if (in_array($datatype, ['checkbox', 'datetime', 'menu', 'textarea'])) {
            return $datatype;
        }
        return 'text';
    }

    /**
     * Operators valid for a profile field datatype, as operator => localised name.
     *
     * @param string $datatype profile field datatype.
     * @return array
     */
    public static function get_operators(string $datatype): array {
        $operators = [];
        foreach (self::OPERATORS[self::get_group($datatype)] as $operator) {
            $operators[$operator] = get_string('operator_' . $operator, 'quizaccess_profilefields');
        }
        return $operators;
    }

    /**
     * Whether the operator needs values to compare with.
     *
     * @param string $operator
     * @return bool
     */
    public static function operator_has_values(string $operator): bool {
        return in_array($operator, ['equals', 'notequals', 'after', 'before', 'sameday', 'between']);
    }

    /**
     * Decode the values stored for a condition.
     *
     * @param string|null $value JSON encoded list of values.
     * @return array
     */
    public static function decode_values(?string $value): array {
        if ($value === null || $value === '') {
            return [];
        }
        $values = json_decode($value, true);
        return is_array($values) ? array_values($values) : [(string) $value];
    }

    /**
     * Whether a user value is considered empty. Only blank text is empty: '0' is a value.
     *
     * @param string $value
     * @param bool $html whether the value may contain HTML (text areas).
     * @return bool
     */
    public static function is_empty(string $value, bool $html = false): bool {
        if ($html) {
            $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return trim(str_replace("\u{00A0}", ' ', $value)) === '';
    }

    /**
     * Normalise a text for comparison according to the condition options.
     *
     * @param string $text
     * @param bool $ignorecase compare without taking case into account.
     * @param bool $ignorespaces compare without taking any whitespace into account.
     * @return string
     */
    public static function normalise(string $text, bool $ignorecase, bool $ignorespaces): string {
        if ($ignorespaces) {
            $text = preg_replace('/\s+/u', '', $text);
        }
        if ($ignorecase) {
            $text = core_text::strtolower($text);
        }
        return $text;
    }

    /**
     * Whether a condition blocks the access of a user.
     *
     * @param \stdClass $condition condition record (operator, value, missingfield, accessaction, ...).
     * @param string $datatype datatype of the profile field the condition refers to.
     * @param string|null $userdata the user_info_data value, or null when the user has no record.
     * @return bool true when access must be blocked.
     */
    public static function is_blocked(\stdClass $condition, string $datatype, ?string $userdata): bool {
        if ($userdata === null && ($condition->missingfield ?? self::MISSING_EMPTY) === self::MISSING_EXCLUDE) {
            // Users without a record are excluded from this condition.
            return false;
        }
        $met = self::evaluate($condition, $datatype, $userdata);
        if (($condition->accessaction ?? self::ACTION_ALLOW) === self::ACTION_DENY) {
            return $met;
        }
        return !$met;
    }

    /**
     * Evaluate a condition for a user.
     *
     * @param \stdClass $condition condition record (operator, value, missingfield, ignorecase, ignorespaces).
     * @param string $datatype datatype of the profile field the condition refers to.
     * @param string|null $userdata the user_info_data value, or null when the user has no record.
     * @return bool true when the user meets the condition (always true for excluded users without record).
     */
    public static function evaluate(\stdClass $condition, string $datatype, ?string $userdata): bool {
        if ($userdata === null) {
            if (($condition->missingfield ?? self::MISSING_EMPTY) === self::MISSING_EXCLUDE) {
                return true;
            }
            $userdata = '';
        }

        $values = self::decode_values($condition->value ?? null);
        $ignorecase = !empty($condition->ignorecase);
        $ignorespaces = !empty($condition->ignorespaces);
        $includeempty = !empty($condition->includeempty);

        switch ($condition->operator) {
            case 'checked':
                return $userdata === '1';
            case 'notchecked':
                return $userdata !== '1';

            case 'empty':
            case 'notselected':
                return self::is_empty($userdata, $datatype === 'textarea');
            case 'notempty':
                return !self::is_empty($userdata, $datatype === 'textarea');

            case 'equals':
            case 'notequals':
                $needle = self::normalise($userdata, $ignorecase, $ignorespaces);
                $found = $includeempty && self::is_empty($userdata);
                foreach ($values as $value) {
                    if ($needle === self::normalise((string) $value, $ignorecase, $ignorespaces)) {
                        $found = true;
                        break;
                    }
                }
                return $condition->operator === 'equals' ? $found : !$found;

            case 'after':
            case 'before':
            case 'sameday':
            case 'between':
                return self::evaluate_date($condition->operator, $values, $userdata);
        }

        // Unknown operator: do not block.
        debugging('Unknown quizaccess_profilefields operator ' . $condition->operator, DEBUG_DEVELOPER);
        return true;
    }

    /**
     * Evaluate a date operator. A user without a date never meets a date comparison.
     *
     * @param string $operator
     * @param array $values timestamps: [date] or [from, to] for 'between'.
     * @param string $userdata timestamp stored for the user.
     * @return bool
     */
    protected static function evaluate_date(string $operator, array $values, string $userdata): bool {
        if (!is_numeric($userdata) || (int) $userdata === 0 || empty($values)) {
            return false;
        }
        $date = (int) $userdata;
        $from = (int) $values[0];

        switch ($operator) {
            case 'after':
                return $date > $from;
            case 'before':
                return $date < $from;
            case 'sameday':
                return userdate($date, '%Y-%m-%d', 99, false, false) === userdate($from, '%Y-%m-%d', 99, false, false);
            case 'between':
                $to = isset($values[1]) ? (int) $values[1] : $from;
                return $date >= min($from, $to) && $date <= max($from, $to);
        }
        return false;
    }

    /**
     * Human readable representation of the values of a condition.
     *
     * @param \stdClass $condition
     * @return string plain text (not escaped).
     */
    public static function format_values(\stdClass $condition): string {
        if (!self::operator_has_values($condition->operator)) {
            return '';
        }
        $values = self::decode_values($condition->value ?? null);
        if (in_array($condition->operator, ['after', 'before', 'sameday', 'between'])) {
            $format = get_string('strftimedatetimeshort', 'langconfig');
            $values = array_map(fn($v) => userdate((int) $v, $format), $values);
            return implode(' - ', $values);
        }
        return implode(', ', array_map(fn($v) => '"' . $v . '"', $values));
    }
}
