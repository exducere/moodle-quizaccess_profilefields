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
 * Implementation of the quizaccess_profilefields plugin.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Casen Xu <casenxu@exducereonline.com>
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\local\access_rule_base;
use quizaccess_profilefields\condition_evaluator;
use mod_quiz\quiz_settings;

/**
 * Class that implements the access rule based on profile fields.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Casen Xu <casenxu@exducereonline.com>
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_profilefields extends access_rule_base {
    /**
     * Return an appropriately configured instance of this rule if it is applicable
     * to the given quiz, otherwise return null.
     *
     * @param quiz_settings $quizobj information about the quiz in question.
     * @param int $timenow the time that should be considered as 'now'.
     * @param bool $canignoretimelimits whether the current user is exempt from time limits.
     *
     * @return self|null the rule, if applicable, else null.
     */
    public static function make($quizobj, $timenow, $canignoretimelimits) {
        if (
            !empty($quizobj->get_quiz()->profilefieldslistconditionsarray) &&
            $quizobj->get_quiz()->enable_quizaccess_profilefields
        ) {
            return new self($quizobj, $timenow);
        } else {
            return null;
        }
    }

    /**
     * Whether the user should be blocked from starting a new attempt or continuing
     * an attempt now.
     *
     * @return string|false false if access should be allowed, a message explaining the
     *      reason if access should be prevented.
     */
    public function prevent_access() {
        global $DB, $USER;

        // Get conditions from the database.
        [$inorequal, $params] = $DB->get_in_or_equal($this->quiz->profilefieldslistconditionsarray);
        $conditions = $DB->get_records_select(
            'quizaccess_profilefields_conditions',
            'id ' . $inorequal,
            $params,
            'sortorder ASC, name ASC'
        );
        if (empty($conditions)) {
            return false;
        }

        // Preload the profile fields and this user's data in bulk.
        $fieldids = array_unique(array_column($conditions, 'fieldid'));
        [$fieldinsql, $fieldparams] = $DB->get_in_or_equal($fieldids);
        $fields = $DB->get_records_select('user_info_field', 'id ' . $fieldinsql, $fieldparams, '', 'id, datatype');
        $userdatarecords = $DB->get_records_sql(
            'SELECT fieldid, data FROM {user_info_data} WHERE userid = ? AND fieldid ' . $fieldinsql,
            array_merge([$USER->id], $fieldparams)
        );

        // The first condition that blocks the user (an 'allow' condition not met, or a 'deny' condition met)
        // prevents access.
        foreach ($conditions as $condition) {
            if (!isset($fields[$condition->fieldid])) {
                // The profile field was deleted: the condition can not be evaluated.
                continue;
            }
            $userdata = isset($userdatarecords[$condition->fieldid]) ?
                (string) $userdatarecords[$condition->fieldid]->data : null;
            if (!condition_evaluator::is_blocked($condition, $fields[$condition->fieldid]->datatype, $userdata)) {
                continue;
            }
            return $this->get_block_message($condition, $fields[$condition->fieldid]->datatype, $userdata);
        }

        return false;
    }

    /**
     * Build the message displayed when a condition blocks access.
     *
     * @param \stdClass $condition the condition not met.
     * @param string $datatype datatype of the profile field.
     * @param string|null $userdata the user value, null when the user has no record.
     * @return string HTML.
     */
    protected function get_block_message(\stdClass $condition, string $datatype, ?string $userdata): string {
        global $DB, $USER;

        $message = json_decode((string) $condition->message);
        if (!empty($message->text) && !condition_evaluator::is_empty($message->text, true)) {
            $blocktext = format_text(
                $message->text,
                $message->format ?? FORMAT_HTML,
                ['context' => $this->quizobj->get_context()]
            );
        } else {
            $blocktext = get_string('default_block_text', 'quizaccess_profilefields');
        }

        if ($userdata === null) {
            $uservalue = get_string('fieldnotcreated', 'quizaccess_profilefields');
        } else if ($datatype === 'datetime' && is_numeric($userdata) && (int) $userdata > 0) {
            $uservalue = userdate((int) $userdata, get_string('strftimedatefullshort', 'langconfig'));
        } else if ($datatype === 'textarea') {
            $uservalue = shorten_text(html_to_text($userdata, 0, false), 100);
        } else {
            $uservalue = $userdata;
        }

        $coursename = $DB->get_field('course', 'fullname', ['id' => $this->quiz->course]);
        $context = $this->quizobj->get_context();
        $items = [];
        $items[] = html_writer::tag('strong', get_string('user') . ': ') .
            s('(' . $USER->username . ') ' . fullname($USER) . ' - ' . $USER->email) . ' ' .
            html_writer::tag('strong', get_string('idvalue', 'quizaccess_profilefields', (int) $USER->id));
        $items[] = html_writer::tag('strong', get_string('quizname', 'quiz_statistics') . ': ') .
            format_string($this->quiz->name, true, ['context' => $context]) . ' ' .
            html_writer::tag('strong', get_string('idvalue', 'quizaccess_profilefields', (int) $this->quiz->id));
        $items[] = html_writer::tag('strong', get_string('coursename', 'quiz_statistics') . ': ') .
            format_string($coursename, true, ['context' => $context]) . ' ' .
            html_writer::tag('strong', get_string('idvalue', 'quizaccess_profilefields', (int) $this->quiz->course));
        $items[] = html_writer::tag('strong', get_string('condition', 'quizaccess_profilefields') . ': ') .
            format_string($condition->name, true, ['context' => $context]) . ' ' .
            html_writer::tag('strong', get_string('idvalue', 'quizaccess_profilefields', (int) $condition->id));
        $items[] = html_writer::tag('strong', get_string('value', 'quizaccess_profilefields') . ': ') .
            s($uservalue);
        $items[] = html_writer::tag('strong', get_string('date') . ': ') .
            userdate(time(), get_string('strftimedatetime', 'langconfig'));

        $blockicon = html_writer::tag('i', '', ['class' => 'fa fa-user-check']);
        $infotext = html_writer::div(html_writer::span($blockicon, 'mr-2 me-2') . html_writer::div($blocktext), 'd-flex');
        $loginfo = html_writer::div(html_writer::alist($items), 'flex flex-row');

        return html_writer::div($infotext . $loginfo, 'alert alert-danger text-left');
    }

    /**
     * Information, such as might be shown on the quiz view page, relating to this restriction.
     * There is no obligation to return anything. If it is not appropriate to tell students
     * about this rule, then just return ''.
     *
     * @return mixed a message, or array of messages, explaining the restriction
     *         (maybe '' if no message is appropriate).
     */
    public function description() {
        $infoicon = html_writer::tag('i', '', ['class' => 'fa fa-user-check']);
        $infotext = get_string('profilefields_quiz_info', 'quizaccess_profilefields');
        $messages[] = html_writer::tag(
            'div',
            "<span>$infoicon</span> <span>$infotext</span>",
            ['class' => 'alert alert-info text-left']
        );
        return $messages;
    }

    /**
     * Add any fields that this rule requires to the quiz settings form. This
     * method is called from {@see mod_quiz_mod_form::definition()}, while the
     * security section is being built.
     *
     * @param mod_quiz_mod_form $quizform the quiz settings form that is being built.
     * @param MoodleQuickForm $mform the wrapped MoodleQuickForm.
     */
    public static function add_settings_form_fields(
        mod_quiz_mod_form $quizform,
        MoodleQuickForm $mform
    ) {
        global $DB;

        $pluginconfig = get_config('quizaccess_profilefields');

        $conditions = $DB->get_records_menu('quizaccess_profilefields_conditions', [], 'sortorder ASC, name ASC', 'id, name');
        if (empty($conditions) || !$pluginconfig->enable_quizaccess_profilefields) {
            return;
        }

        $group = [];
        foreach ($conditions as $conditionid => $conditionname) {
            $group[] = $mform->createElement('checkbox', "profilefieldslistconditions[$conditionid]", '', $conditionname);
        }
        $mform->addGroup(
            $group,
            'profilefieldslistconditions',
            get_string('allowedconditions', 'quizaccess_profilefields'),
            '',
            false
        );
        $mform->addHelpButton('profilefieldslistconditions', 'allowedconditions', 'quizaccess_profilefields');

        if (!empty($pluginconfig->defaultconditions)) {
            $defaultconditions = explode(',', $pluginconfig->defaultconditions);
        } else {
            $defaultconditions = [];
        }
        foreach ($defaultconditions as $conditionid) {
            $mform->setDefault("profilefieldslistconditions[$conditionid]", 1);
        }
    }

    /**
     * Save any submitted settings when the quiz settings form is submitted. This
     * is called from {@see quiz_after_add_or_update()} in lib.php.
     *
     * @param object $quiz the data from the quiz form, including $quiz->id
     *      which is the id of the quiz being saved.
     */
    public static function save_settings($quiz) {
        global $DB;

        $DB->delete_records('quizaccess_profilefields_quizzes', ['quizid' => $quiz->id]);
        if (!empty($quiz->profilefieldslistconditions)) {
            foreach ($quiz->profilefieldslistconditions as $conditionids => $unused) {
                $record = new stdClass();
                $record->quizid = $quiz->id;
                $record->conditions = $conditionids;
                $DB->insert_record('quizaccess_profilefields_quizzes', $record);
            }
        }
    }

    /**
     * Delete any rule-specific settings when the quiz is deleted. This is called
     * from {@see quiz_delete_instance()} in lib.php.
     *
     * @param object $quiz the data from the database, including $quiz->id
     *       which is the id of the quiz being deleted.
     */
    public static function delete_settings($quiz) {
        global $DB;

        $DB->delete_records('quizaccess_profilefields_quizzes', ['quizid' => $quiz->id]);
    }

    /**
     * You can use this method to load any extra settings your plugin has that
     * cannot be loaded efficiently with get_settings_sql().
     *
     * @param int $quizid the quiz id.
     * @return array setting value name => value. The value names should all
     *      start with the name of your plugin to avoid collisions.
     */
    public static function get_extra_settings($quizid) {
        global $DB;

        $conditions = [];
        $allconditions = $DB->get_records('quizaccess_profilefields_conditions');
        $usedconditions = $DB->get_records_menu('quizaccess_profilefields_quizzes', ['quizid' => $quizid], '', 'id, conditions');
        foreach ($allconditions as $conditionid => $condition) {
            if (in_array($conditionid, $usedconditions)) {
                $conditions["profilefieldslistconditions[$conditionid]"] = 1;
            } else {
                $conditions["profilefieldslistconditions[$conditionid]"] = 0;
            }
        }
        $conditions['profilefieldslistconditionsarray'] = $usedconditions;
        $conditions['enable_quizaccess_profilefields'] = get_config('quizaccess_profilefields', 'enable_quizaccess_profilefields');
        return $conditions;
    }
}
