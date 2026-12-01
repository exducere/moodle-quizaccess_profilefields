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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use moodleform;

/**
 * Form for editing profile fields conditions.
 *
 * The operators and value inputs shown depend on the datatype of the selected profile field.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Casen Xu <casenxu@exducereonline.com>
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class form_edit_conditions extends moodleform {
    /**
     * Load the custom profile fields.
     *
     * @return array id => field record.
     */
    public static function get_profile_fields(): array {
        global $DB;
        return $DB->get_records('user_info_field', null, 'name ASC', 'id, name, shortname, datatype, param1');
    }

    /**
     * Options of a drop-down menu profile field.
     *
     * @param \stdClass $field
     * @return array option => option (raw values as stored in user_info_data).
     */
    public static function get_menu_options(\stdClass $field): array {
        $options = [];
        foreach (preg_split('/\R/u', (string) $field->param1) as $option) {
            if (trim($option) !== '') {
                $options[$option] = format_string($option);
            }
        }
        return $options;
    }

    /**
     * Hide an element unless the selected profile field is one of the given ids.
     *
     * @param \MoodleQuickForm $mform
     * @param string $element
     * @param array $fieldids profile field ids for which the element is visible.
     * @param array $allids all profile field ids.
     */
    protected function show_only_for_fields($mform, string $element, array $fieldids, array $allids): void {
        $hidefor = array_diff($allids, $fieldids);
        if (!empty($hidefor)) {
            $mform->hideIf($element, 'fieldid', 'in', implode('|', $hidefor));
        }
    }

    /**
     * Define the form elements
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'header', get_string('editcondition', 'quizaccess_profilefields'));

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('name'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('required'), 'required', null, 'client');

        $fields = self::get_profile_fields();
        if (empty($fields)) {
            $mform->addElement(
                'static',
                'noprofilefields',
                '',
                get_string('noprofilefields_desc', 'quizaccess_profilefields')
            );
            $this->add_action_buttons(true);
            return;
        }

        // Profile fields, labelled with their type using Moodle's own localised name.
        $profilefields = [];
        $datatypenames = [];
        $idsbygroup = array_fill_keys(array_keys(condition_evaluator::OPERATORS), []);
        foreach ($fields as $field) {
            if (!isset($datatypenames[$field->datatype])) {
                $component = 'profilefield_' . $field->datatype;
                $datatypenames[$field->datatype] = get_string_manager()->string_exists('pluginname', $component) ?
                    get_string('pluginname', $component) : $field->datatype;
            }
            $profilefields[$field->id] = format_string($field->name) . ' (' . $field->shortname . ') - ' .
                $datatypenames[$field->datatype];
            $idsbygroup[condition_evaluator::get_group($field->datatype)][] = $field->id;
        }
        $allids = array_keys($fields);
        $mform->addElement('select', 'fieldid', get_string('profilefield', 'quizaccess_profilefields'), $profilefields);
        $mform->addRule('fieldid', get_string('required'), 'required', null, 'client');

        // One operator selector per field type; only the one matching the selected field is shown.
        foreach (condition_evaluator::OPERATORS as $group => $unused) {
            if (empty($idsbygroup[$group])) {
                continue;
            }
            $element = 'operator_' . $group;
            $mform->addElement(
                'select',
                $element,
                get_string('operator', 'quizaccess_profilefields'),
                condition_evaluator::get_operators($group)
            );
            $this->show_only_for_fields($mform, $element, $idsbygroup[$group], $allids);
        }

        // Text input / social: list of values, one per line.
        if (!empty($idsbygroup['text'])) {
            $mform->addElement(
                'textarea',
                'textvalues',
                get_string('values', 'quizaccess_profilefields'),
                ['rows' => 4, 'cols' => 50]
            );
            $mform->setType('textvalues', PARAM_RAW);
            $mform->addHelpButton('textvalues', 'values', 'quizaccess_profilefields');
            $mform->addElement('advcheckbox', 'ignorecase', '', get_string('ignorecase', 'quizaccess_profilefields'));
            $mform->addElement('advcheckbox', 'ignorespaces', '', get_string('ignorespaces', 'quizaccess_profilefields'));
            $mform->addElement('advcheckbox', 'includeempty', '', get_string('includeempty', 'quizaccess_profilefields'));
            $mform->addHelpButton('includeempty', 'includeempty', 'quizaccess_profilefields');
            foreach (['textvalues', 'ignorecase', 'ignorespaces', 'includeempty'] as $element) {
                $this->show_only_for_fields($mform, $element, $idsbygroup['text'], $allids);
                $mform->hideIf($element, 'operator_text', 'in', 'empty|notempty');
            }
        }

        // Drop-down menu: choose among the options of each menu field.
        foreach ($idsbygroup['menu'] as $fieldid) {
            $element = 'menuvalues_' . $fieldid;
            $mform->addElement(
                'autocomplete',
                $element,
                get_string('values', 'quizaccess_profilefields'),
                self::get_menu_options($fields[$fieldid]),
                ['multiple' => true]
            );
            $this->show_only_for_fields($mform, $element, [$fieldid], $allids);
            $mform->hideIf($element, 'operator_menu', 'eq', 'notselected');
        }

        // Date/time: one date, or a range for 'between'.
        if (!empty($idsbygroup['datetime'])) {
            $mform->addElement('date_time_selector', 'datefrom', get_string('date'));
            $mform->addElement('date_time_selector', 'dateto', get_string('dateto', 'quizaccess_profilefields'));
            $this->show_only_for_fields($mform, 'datefrom', $idsbygroup['datetime'], $allids);
            $this->show_only_for_fields($mform, 'dateto', $idsbygroup['datetime'], $allids);
            $mform->hideIf('dateto', 'operator_datetime', 'neq', 'between');
        }

        // What to do when the user has no record for the profile field.
        $missingaction = [
            condition_evaluator::MISSING_EMPTY => get_string('missingfield_empty', 'quizaccess_profilefields'),
            condition_evaluator::MISSING_EXCLUDE => get_string('missingfield_exclude', 'quizaccess_profilefields'),
        ];
        $mform->addElement(
            'select',
            'missingfield',
            get_string('missingfield_action', 'quizaccess_profilefields'),
            $missingaction
        );
        $mform->addHelpButton('missingfield', 'missingfield_action', 'quizaccess_profilefields');
        $mform->setDefault('missingfield', condition_evaluator::MISSING_EMPTY);

        // What happens when the condition is met.
        $actions = [
            condition_evaluator::ACTION_ALLOW => get_string('accessaction_allow', 'quizaccess_profilefields'),
            condition_evaluator::ACTION_DENY => get_string('accessaction_deny', 'quizaccess_profilefields'),
        ];
        $mform->addElement('select', 'accessaction', get_string('accessaction', 'quizaccess_profilefields'), $actions);
        $mform->addHelpButton('accessaction', 'accessaction', 'quizaccess_profilefields');
        $mform->setDefault('accessaction', condition_evaluator::ACTION_ALLOW);

        $editoroptions = [
            'maxfiles' => 0,
            'maxbytes' => 0,
            'trusttext' => true,
            'enable_filemanagement' => false,
        ];
        $mform->addElement('editor', 'message', get_string('custommessage', 'quizaccess_profilefields'), null, $editoroptions);
        $mform->setType('message', PARAM_RAW);
        $mform->addHelpButton('message', 'custommessage', 'quizaccess_profilefields');

        $this->add_action_buttons(true);
    }

    /**
     * Validation method for the form.
     *
     * @param array $data form data.
     * @param array $files form files.
     * @return array validation errors.
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);

        $field = $DB->get_record('user_info_field', ['id' => $data['fieldid'] ?? 0]);
        if (!$field) {
            $errors['fieldid'] = get_string('error_invalidfield', 'quizaccess_profilefields');
            return $errors;
        }

        $group = condition_evaluator::get_group($field->datatype);
        $operator = $data['operator_' . $group] ?? '';
        if (!in_array($operator, condition_evaluator::OPERATORS[$group])) {
            $errors['operator_' . $group] = get_string('required');
            return $errors;
        }

        if (condition_evaluator::operator_has_values($operator)) {
            if ($group === 'text' && empty(self::split_lines($data['textvalues'] ?? '')) && empty($data['includeempty'])) {
                $errors['textvalues'] = get_string('error_novalue', 'quizaccess_profilefields');
            } else if ($group === 'menu' && empty($data['menuvalues_' . $field->id])) {
                $errors['menuvalues_' . $field->id] = get_string('error_novalue', 'quizaccess_profilefields');
            }
        }

        return $errors;
    }

    /**
     * Split a textarea into a list of values, one per line, skipping empty lines.
     *
     * @param string $text
     * @return array
     */
    protected static function split_lines(string $text): array {
        $values = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            if ($line !== '' && trim($line) !== '') {
                $values[] = $line;
            }
        }
        return $values;
    }

    /**
     * Build the database record for a condition from the submitted form data.
     *
     * @param \stdClass $data submitted data.
     * @param \stdClass $field the selected profile field.
     * @return \stdClass condition fields (without id, sortorder or timestamps).
     */
    public static function data_to_record(\stdClass $data, \stdClass $field): \stdClass {
        $group = condition_evaluator::get_group($field->datatype);
        $record = new \stdClass();
        $record->name = $data->name;
        $record->fieldid = $field->id;
        $record->operator = $data->{'operator_' . $group};
        $record->missingfield = $data->missingfield;
        $record->accessaction = $data->accessaction === condition_evaluator::ACTION_DENY ?
            condition_evaluator::ACTION_DENY : condition_evaluator::ACTION_ALLOW;
        $record->message = json_encode($data->message);
        $record->ignorecase = 0;
        $record->ignorespaces = 0;
        $record->includeempty = 0;
        $values = [];

        if (condition_evaluator::operator_has_values($record->operator)) {
            if ($group === 'text') {
                $values = self::split_lines($data->textvalues ?? '');
                $record->ignorecase = empty($data->ignorecase) ? 0 : 1;
                $record->ignorespaces = empty($data->ignorespaces) ? 0 : 1;
                $record->includeempty = empty($data->includeempty) ? 0 : 1;
            } else if ($group === 'menu') {
                $values = array_values((array) ($data->{'menuvalues_' . $field->id} ?? []));
            } else if ($group === 'datetime') {
                $values = [(int) $data->datefrom];
                if ($record->operator === 'between') {
                    $values[] = (int) $data->dateto;
                }
            }
        }
        $record->value = empty($values) ? '' : json_encode(array_values($values));
        return $record;
    }

    /**
     * Convert a stored condition into form data.
     *
     * @param \stdClass $condition condition record.
     * @param \stdClass|null $field the profile field of the condition, if it still exists.
     * @return \stdClass
     */
    public static function record_to_data(\stdClass $condition, ?\stdClass $field): \stdClass {
        $data = new \stdClass();
        $data->id = $condition->id;
        $data->name = $condition->name;
        $data->fieldid = $condition->fieldid;
        $data->missingfield = $condition->missingfield;
        $data->accessaction = $condition->accessaction;
        $data->ignorecase = $condition->ignorecase;
        $data->ignorespaces = $condition->ignorespaces;
        $data->includeempty = $condition->includeempty;
        $message = json_decode((string) $condition->message, true);
        $data->message = is_array($message) ? $message : ['text' => '', 'format' => FORMAT_HTML];

        if ($field) {
            $group = condition_evaluator::get_group($field->datatype);
            $data->{'operator_' . $group} = $condition->operator;
            $values = condition_evaluator::decode_values($condition->value);
            if ($group === 'text') {
                $data->textvalues = implode("\n", $values);
            } else if ($group === 'menu') {
                $data->{'menuvalues_' . $field->id} = $values;
            } else if ($group === 'datetime' && !empty($values)) {
                $data->datefrom = (int) $values[0];
                $data->dateto = (int) ($values[1] ?? $values[0]);
            }
        }
        return $data;
    }
}
