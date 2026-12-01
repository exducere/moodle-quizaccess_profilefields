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
 * Upgrade steps for the quizaccess_profilefields plugin.
 *
 * @package    quizaccess_profilefields
 * @copyright  2025 Casen Xu <casenxu@exducereonline.com>
 * @copyright  2025 Exducere Online {@link https://exducereonline.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/upgradelib.php');

/**
 * Execute the quizaccess_profilefields upgrade steps.
 *
 * @param int $oldversion the version we are upgrading from.
 * @return bool
 */
function xmldb_quizaccess_profilefields_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026070100) {
        // Rename the tables so they start with the full Frankenstyle component name.
        $oldconditions = new xmldb_table('quizaccess_profile_condition');
        if ($dbman->table_exists($oldconditions)) {
            $dbman->rename_table($oldconditions, 'quizaccess_profilefields_conditions');
        }

        $oldquizzes = new xmldb_table('quizaccess_profile_fields');
        if ($dbman->table_exists($oldquizzes)) {
            $dbman->rename_table($oldquizzes, 'quizaccess_profilefields_quizzes');
        }

        // Profilefields savepoint reached.
        upgrade_plugin_savepoint(true, 2026070100, 'quizaccess', 'profilefields');
    }

    if ($oldversion < 2026120100) {
        $table = new xmldb_table('quizaccess_profilefields_conditions');

        // Versions for Moodle 4.2 named the column 'missingaction': the table rename above kept that name.
        $legacyfield = new xmldb_field('missingaction', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'exclude', 'message');
        if ($dbman->field_exists($table, $legacyfield)) {
            $dbman->rename_field($table, $legacyfield, 'missingfield');
        }

        // New default: treat users without a profile data record as having an empty value.
        $field = new xmldb_field('missingfield', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'empty', 'message');
        $dbman->change_field_default($table, $field);

        $field = new xmldb_field('accessaction', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'allow', 'missingfield');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('ignorecase', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'accessaction');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('ignorespaces', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'ignorecase');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Convert the existing conditions to the operators per profile field type.
        $profilefields = $DB->get_records('user_info_field', null, '', 'id, datatype, param1');
        $conditions = $DB->get_recordset('quizaccess_profilefields_conditions');
        foreach ($conditions as $condition) {
            $update = quizaccess_profilefields_convert_legacy_condition(
                $condition,
                $profilefields[$condition->fieldid] ?? null
            );
            $update->id = $condition->id;
            $DB->update_record('quizaccess_profilefields_conditions', $update);
        }
        $conditions->close();

        // Profilefields savepoint reached.
        upgrade_plugin_savepoint(true, 2026120100, 'quizaccess', 'profilefields');
    }

    if ($oldversion < 2026120101) {
        // Option to also match empty values in text comparisons.
        $table = new xmldb_table('quizaccess_profilefields_conditions');
        $field = new xmldb_field('includeempty', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'ignorespaces');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Profilefields savepoint reached.
        upgrade_plugin_savepoint(true, 2026120101, 'quizaccess', 'profilefields');
    }

    return true;
}
