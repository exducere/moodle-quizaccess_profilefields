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
 * Strings for the quizaccess_profilefields plugin.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Casen Xu <casenxu@exducereonline.com>
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['accessaction'] = 'When the condition is met';
$string['accessaction_allow'] = 'Allow access';
$string['accessaction_deny'] = 'Deny access';
$string['accessaction_help'] = 'What happens when the user meets this condition.

* **Allow access**: the user can access the quiz only if the condition is met.
* **Deny access**: the user can not access the quiz if the condition is met.';
$string['allowedconditions'] = 'Profile field conditions';
$string['allowedconditions_help'] = 'Select the profile field conditions that will be applied to this quiz. Each condition allows or denies access according to its settings; if any of them blocks the user, the user can not access the quiz.';
$string['condition'] = 'Condition';
$string['custommessage'] = 'Custom message';
$string['custommessage_help'] = 'This message will be displayed to the user when this condition blocks access. If empty, a default message will be shown.';
$string['dateto'] = 'End date';
$string['default_block_text'] = 'You do not have permission to access this quiz due to the conditions set for your profile.';
$string['defaultconditions'] = 'Default conditions';
$string['defaultconditions_desc'] = 'Default conditions to apply to new quizzes.';
$string['editcondition'] = 'Edit profile condition';
$string['enabled'] = 'Enable profile condition';
$string['enabled_desc'] = 'If enabled, access to quizzes can be restricted based on user profile fields.';
$string['error_invalidfield'] = 'Invalid profile field';
$string['error_novalue'] = 'You must enter at least one value';
$string['fieldnotcreated'] = 'Field not created';
$string['idvalue'] = '({$a})';
$string['ignorecase'] = 'Ignore uppercase and lowercase';
$string['ignorespaces'] = 'Ignore spaces';
$string['includeempty'] = 'Include empty values';
$string['includeempty_help'] = 'When checked, an empty value (blank or only spaces) counts as one more value of the list: "Is equal to" is also met when the user value is empty, and "Is different from" is not. Combined with "Consider fields not created as empty", users without a record for the field are also treated as empty.';
$string['manageconditions'] = 'Manage profile conditions';
$string['missingfield_action'] = 'Field not created';
$string['missingfield_action_help'] = 'What to do when the user has no record for this profile field (the field was never saved for the user).

* **Consider fields not created as empty**: the condition is evaluated as if the value were empty.
* **Exclude fields not created from the validation**: the condition is ignored for that user, so it does not block access.';
$string['missingfield_empty'] = 'Consider fields not created as empty';
$string['missingfield_exclude'] = 'Exclude fields not created from the validation';
$string['noprofilefields_desc'] = 'To use this plugin, you need to create custom profile fields first.';
$string['operator'] = 'Condition';
$string['operator_after'] = 'Is after';
$string['operator_before'] = 'Is before';
$string['operator_between'] = 'Is between';
$string['operator_checked'] = 'Is checked';
$string['operator_empty'] = 'Is empty';
$string['operator_equals'] = 'Is equal to';
$string['operator_notchecked'] = 'Is not checked';
$string['operator_notempty'] = 'Is not empty';
$string['operator_notequals'] = 'Is different from';
$string['operator_notselected'] = 'Not selected';
$string['operator_sameday'] = 'Is equal to (same day)';
$string['pluginname'] = 'Profile field condition quiz access rule';
$string['privacy:metadata'] = 'The Profile field condition quiz access rule plugin does not store any personal data.';
$string['profilefield'] = 'Profile field';
$string['profilefields_quiz_info'] = 'Profile field validation is enabled. Access to this quiz depends on your profile data.';
$string['unknownfield'] = 'Unknown field';
$string['value'] = 'Value';
$string['values'] = 'Values';
$string['values_help'] = 'The values to compare with. For text fields enter one value per line; for drop-down menus select one or more options. The condition "Is equal to" is met when the user value matches any of them, and "Is different from" when it matches none of them.';
