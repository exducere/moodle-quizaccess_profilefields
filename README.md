# Quiz access rule: Profile field conditions #

This plugin adds an access rule to the Moodle quiz module that restricts quiz
access based on custom user profile field values. Administrators define reusable
conditions globally, and teachers assign those conditions to individual quizzes.
When a student attempts to open the quiz, the plugin evaluates the conditions
against that student's profile and either grants or blocks access, displaying a
configurable message when access is denied.

## Features ##

- Define **reusable conditions** at the site level (no per-quiz duplication).
- Each condition **allows or denies access** when it is met.
- **Operators depend on the profile field type** (see the table below).
- Text comparisons can **ignore uppercase/lowercase** and **ignore spaces**.
- Configurable behaviour when the user has **no record for the profile field**
  ("field not created"): consider it empty, or exclude it from the validation.
- **Custom block message** per condition, shown with contextual details
  (username, quiz name, course, condition, current value, and date).
- Plugin can be **enabled or disabled globally** from Site Administration.
- **Default conditions** can be pre-selected for all new quizzes.
- Multiple conditions can be assigned to a single quiz; all must be met
  for access to be granted.

## Requirements ##

- Moodle 4.3 or later (developed and tested on Moodle 4.5).
- At least one custom user profile field must exist
  (_Site administration > Users > User profile fields_) before creating
  conditions.

---

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can also be installed by putting the contents of this directory to:

    {your/moodle/dirroot}/mod/quiz/accessrule/profilefields

Afterwards, log in to your Moodle site as an admin and go to _Site
administration > Notifications_ to complete the installation.

Alternatively, you can run:

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

---

## Configuration ##

### Step 1 — Enable the plugin ###

Go to _Site administration > Plugins > Activity modules > Quiz > Profile field
conditions_ and make sure **Enable profile condition** is checked.

### Step 2 — Create conditions ###

In the same settings page, click **Manage profile conditions > Add condition**
and fill in the form. The condition and value inputs change with the type of the
selected profile field.

| Field | Description |
|---|---|
| **Name** | A descriptive label for the condition (e.g. "No debt"). |
| **Profile field** | The custom user profile field to evaluate, shown with its type. |
| **Condition** | How to compare the field value (see table below). |
| **Values** | Text fields: one value per line. Drop-down menus: one or more of the menu options. Dates: a date, or two for *Is between*. |
| **Ignore uppercase and lowercase / Ignore spaces** | Text fields only: options for *Is equal to* and *Is different from*. |
| **Include empty values** | Text fields only: an empty value counts as one more value of the list (e.g. debt `0`, `0.00` or empty). |
| **Field not created** | What to do when the user has no record for this field: **Consider fields not created as empty** or **Exclude fields not created from the validation** (the condition is skipped and does not block the user). |
| **When the condition is met** | **Allow access** (the user can access only if the condition is met) or **Deny access** (the user can not access if the condition is met). |
| **Custom message** | Message displayed when this condition blocks access. Leave empty to use the default message. |

**Conditions by profile field type:**

| Field type | Conditions |
|---|---|
| Checkbox | Is checked, Is not checked |
| Date/Time | Is after, Is before, Is equal to (same day), Is between (inclusive) |
| Drop-down menu | Is equal to (any of the selected options), Is different from (none of them), Not selected |
| Text input, Social | Is empty, Is not empty, Is equal to (any of the values), Is different from (none of the values) |
| Text area | Is empty, Is not empty |

Values are always compared as text: `0` and `0.00` are different values, so list
both when both can appear. Only blank text is empty: `0` is not empty.

### Step 3 — Assign conditions to a quiz ###

Open a quiz in edit mode (_Settings > Extra restrictions on attempts_). Under
**Profile field conditions**, check one or more of the conditions you created.
Save the quiz. The rule is now active for that quiz.

---

## Practical example ##

**Scenario:** Your institution uses a custom profile field called **Department**
(shortname: `department`). You want to restrict a quiz titled "HR Compliance
Test" so that only users from the Human Resources department can access it.
Everyone else should see a clear explanation.

### 1. Create the profile field (if not yet done) ###

_Site administration > Users > User profile fields > Create a new profile
field_ — choose **Text input**, name it `Department`, shortname `department`.

### 2. Create the condition ###

```
Name:               "Allowed: HR department only"
Profile field:      Department (department) - Text input
Condition:          Is equal to
Values:             HR
Ignore uppercase and lowercase: checked
Field not created:  Consider fields not created as empty
When the condition is met: Allow access
Custom message:     "Access to this quiz is restricted to HR staff."
```

### 3. Assign to the quiz ###

Open **HR Compliance Test > Settings > Extra restrictions on attempts**.
Under **Profile field conditions**, check **Allowed: HR department only** and
save.

### 4. Student experience ###

| Student profile `department` value | Result |
|---|---|
| `HR` or `hr` | Access granted. |
| `Finance` | Access blocked — the custom message is shown with the student's name, quiz, course, condition name, actual field value, and date. |
| *(no record for the field)* | Access blocked (treated as empty). With **Exclude fields not created from the validation**, access is granted. |

---

## Privacy ##

This plugin does not store any personal data. It reads existing Moodle user
profile data only at the moment of access evaluation and does not persist or
transmit that data elsewhere.

## License ##

2025 Exducere Online <https://exducereonline.com>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE. See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program. If not, see <https://www.gnu.org/licenses/>.
