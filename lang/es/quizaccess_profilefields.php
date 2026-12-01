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

$string['accessaction'] = 'Si se cumple la condición';
$string['accessaction_allow'] = 'Habilitar acceso';
$string['accessaction_deny'] = 'Negar acceso';
$string['accessaction_help'] = 'Qué sucede cuando el usuario cumple esta condición.

* **Habilitar acceso**: el usuario solo puede acceder al cuestionario si cumple la condición.
* **Negar acceso**: el usuario no puede acceder al cuestionario si cumple la condición.';
$string['allowedconditions'] = 'Condiciones de campos de perfil';
$string['allowedconditions_help'] = 'Seleccione las condiciones de campos de perfil que se aplicarán a este cuestionario. Cada condición habilita o niega el acceso según su configuración; si alguna de ellas bloquea al usuario, no podrá acceder al cuestionario.';
$string['condition'] = 'Condición';
$string['custommessage'] = 'Mensaje personalizado';
$string['custommessage_help'] = 'Este mensaje se mostrará al usuario cuando esta condición le bloquee el acceso. Si está vacío, se mostrará un mensaje predeterminado.';
$string['dateto'] = 'Fecha final';
$string['default_block_text'] = 'No tiene permiso para acceder a este cuestionario debido a las condiciones establecidas para su perfil.';
$string['defaultconditions'] = 'Condiciones predeterminadas';
$string['defaultconditions_desc'] = 'Condiciones predeterminadas para aplicar a nuevos cuestionarios.';
$string['editcondition'] = 'Editar condición de perfil';
$string['enabled'] = 'Habilitar condición de perfil';
$string['enabled_desc'] = 'Si está habilitado, el acceso a los cuestionarios puede restringirse según los campos de perfil del usuario.';
$string['error_invalidfield'] = 'Campo de perfil no válido';
$string['error_novalue'] = 'Debe ingresar al menos un valor';
$string['fieldnotcreated'] = 'Campo no creado';
$string['idvalue'] = '({$a})';
$string['ignorecase'] = 'Ignorar mayúsculas y minúsculas';
$string['ignorespaces'] = 'Ignorar espacios';
$string['includeempty'] = 'Incluir valores vacíos';
$string['includeempty_help'] = 'Si se marca, un valor vacío (en blanco o solo con espacios) cuenta como uno más de la lista: «Es igual a» también se cumple cuando el valor del usuario está vacío, y «Es diferente de» no se cumple. Junto con «Considerar los campos no creados como vacíos», los usuarios sin registro para el campo también se tratan como vacíos.';
$string['manageconditions'] = 'Administrar condiciones de perfil';
$string['missingfield_action'] = 'Campo no creado';
$string['missingfield_action_help'] = 'Qué hacer cuando el usuario no tiene registro para este campo de perfil (el campo nunca se guardó para el usuario).

* **Considerar los campos no creados como vacíos**: la condición se evalúa como si el valor estuviera vacío.
* **Excluir los campos no creados de la validación**: la condición se pasa por alto para ese usuario, por lo que no le bloquea el acceso.';
$string['missingfield_empty'] = 'Considerar los campos no creados como vacíos';
$string['missingfield_exclude'] = 'Excluir los campos no creados de la validación';
$string['noprofilefields_desc'] = 'Para usar este plugin, primero debe crear campos de perfil personalizados.';
$string['operator'] = 'Condición';
$string['operator_after'] = 'Es mayor que';
$string['operator_before'] = 'Es menor que';
$string['operator_between'] = 'Está entre';
$string['operator_checked'] = 'Está marcado';
$string['operator_empty'] = 'Está vacío';
$string['operator_equals'] = 'Es igual a';
$string['operator_notchecked'] = 'No está marcado';
$string['operator_notempty'] = 'No está vacío';
$string['operator_notequals'] = 'Es diferente de';
$string['operator_notselected'] = 'No seleccionado';
$string['operator_sameday'] = 'Es igual a (mismo día)';
$string['pluginname'] = 'Regla de acceso por campo de perfil';
$string['privacy:metadata'] = 'El plugin de regla de acceso a cuestionarios por campo de perfil no almacena ningún dato personal.';
$string['profilefield'] = 'Campo de perfil';
$string['profilefields_quiz_info'] = 'La <strong>validación por campos de perfil</strong> está habilitada. El acceso a este cuestionario depende de los datos de su perfil.';
$string['unknownfield'] = 'Campo desconocido';
$string['value'] = 'Valor';
$string['values'] = 'Valores';
$string['values_help'] = 'Los valores con los que se compara. En los campos de texto escriba un valor por línea; en los menús desplegables seleccione una o varias opciones. La condición «Es igual a» se cumple cuando el valor del usuario coincide con alguno de ellos, y «Es diferente de» cuando no coincide con ninguno.';
