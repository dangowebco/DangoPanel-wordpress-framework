<?php
defined('ABSPATH') || exit();

/**
 * Form fields renderer for the DWCO settings framework.
 *
 * @package DWCOFramework
 */

if (class_exists('DWCOFields')) {
    return;
}

class DWCOFields
{
    /** @var string */
    private static $textdomain = 'dango-panel';

    /** @var string */
    private static $optionName = 'settings';

    /**
     * Set the textdomain used for translations.
     *
     * Kept for backward compatibility only: translation functions now always
     * use the framework's own text domain literal ('dango-panel') as required
     * by the WordPress coding standards (translatable strings must carry a
     * literal domain so tools can extract them).
     *
     * @param string $textdomain
     */
    public static function setTextdomain($textdomain)
    {
        self::$textdomain = $textdomain;
    }

    /**
     * Set the option name used in field name attributes.
     *
     * @param string $optionName
     */
    public static function setOptionName($optionName)
    {
        self::$optionName = $optionName;
    }

    /**
     * Print conditional-logic data attributes for a field wrapper.
     *
     * Supports two shapes:
     *   - Single: array('field' => ..., 'operator' => ..., 'value' => ...)
     *   - Multi:  array('logic' => 'AND'|'OR', 'rules' => array(...))
     *
     * @param array $args Field arguments.
     */
    private static function printConditionalAttributes($args)
    {
        $condition = $args['condition'] ?? array();
        if (empty($condition)) {
            return;
        }

        $json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

        if (isset($condition['field'])) {
            $value = $condition['value'] ?? '';
            if (is_array($value)) {
                $value = wp_json_encode($value, $json_flags);
            }
            echo ' data-condition-field="' . esc_attr($condition['field']) . '"';
            echo ' data-condition-operator="' . esc_attr($condition['operator'] ?? '==') . '"';
            echo ' data-condition-value="' . esc_attr($value) . '"';
        } elseif (isset($condition['rules']) && is_array($condition['rules'])) {
            echo ' data-condition-logic="' . esc_attr($condition['logic'] ?? 'AND') . '"';
            echo ' data-condition-rules="' . esc_attr(wp_json_encode($condition['rules'], $json_flags)) . '"';
        }
    }

    /**
     * Print an icon from the framework's own DWCOIcons library.
     *
     * The icons are static SVG snippets shipped with the framework (never user
     * input), and wp_kses() would lowercase the case-sensitive viewBox
     * attribute they rely on, so the markup is printed as is.
     *
     * @param string $name Icon name.
     */
    private static function printIcon($name)
    {
        echo DWCOIcons::getIcon($name); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted static SVG from the DWCOIcons library; wp_kses() would break the case-sensitive viewBox attribute.
    }

    /**
     * Open a field wrapper div with conditional/required attributes.
     *
     * @param array  $args
     * @param string $extraClass
     */
    private static function openFieldWrapper($args, $extraClass = '')
    {
        $class = 'dwco-field' . ($extraClass ? ' ' . $extraClass : '');

        echo '<div class="' . esc_attr($class) . '" data-searchable-field';
        self::printConditionalAttributes($args);
        if (!empty($args['required'])) {
            echo ' data-required="true"';
        }
        echo '>';
    }

    /**
     * Render a field label with optional required marker.
     *
     * @param string $label
     * @param array  $args
     * @param string $for
     */
    private static function renderLabel($label, $args = array(), $for = '')
    {
        echo '<label class="dwco-label"';
        if ($for !== '') {
            echo ' for="' . esc_attr($for) . '"';
        }
        echo '>' . esc_html($label);
        if (!empty($args['required'])) {
            echo ' <span class="dwco-required">*</span>';
        }
        echo '</label>';
    }

    /**
     * Render a note/callout below the field description.
     *
     * @param array|string $note Either array('text' => ..., 'style' => ...) or plain text.
     */
    public static function renderNote($note)
    {
        if (empty($note)) {
            return;
        }

        if (is_string($note)) {
            $note = array('text' => $note);
        }

        if (empty($note['text'])) {
            return;
        }

        $style = $note['style'] ?? 'warning';
        $icons = array(
            'warning' => 'alert',
            'error'   => 'x',
            'info'    => 'info',
            'success' => 'check',
        );
        $icon = $icons[$style] ?? 'alert';

        echo '<div class="dwco-field-note dwco-note-' . esc_attr($style) . '">';
        echo '<span class="dwco-note-icon">';
        self::printIcon($icon);
        echo '</span>';
        echo '<span class="dwco-note-text">' . wp_kses_post($note['text']) . '</span>';
        echo '</div>';
    }

    /**
     * Print validation data attributes from a field's validate array.
     *
     * @param array $args
     */
    private static function printValidationAttributes($args)
    {
        $validate = $args['validate'] ?? array();

        if (!empty($validate['required'])) {
            echo ' required';
        }
        if (!empty($validate['type'])) {
            echo ' data-validation="' . esc_attr($validate['type']) . '"';
        }
        if (!empty($validate['pattern'])) {
            echo ' pattern="' . esc_attr($validate['pattern']) . '"';
        }
        if (!empty($validate['message'])) {
            echo ' data-validation-message="' . esc_attr($validate['message']) . '"';
        }
    }

    /**
     * Render a text input.
     */
    public static function text($args, $value = '')
    {
        self::renderTextLike($args, $value, 'text');
    }

    /**
     * Render a URL input.
     */
    public static function url($args, $value = '')
    {
        self::renderTextLike($args, $value, 'url');
    }

    /**
     * Render a number input.
     */
    public static function number($args, $value = '')
    {
        self::renderTextLike($args, $value, 'number');
    }

    /**
     * Render a password input with visibility toggle.
     */
    public static function password($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $placeholder = $args['placeholder'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '';
        $required    = !empty($args['required']) ? 'required' : '';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<div class="dwco-password-field">';
        echo '<input class="dwco-input" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="password" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '" ' . esc_attr($required) . ' ';
        self::printValidationAttributes($args);
        echo ' autocomplete="off">';
        echo '<button type="button" class="dwco-password-toggle" tabindex="-1" title="' . esc_attr__('Show/Hide password', 'dango-panel') . '">';
        echo '<span class="dwco-password-show">';
        self::printIcon('eye');
        echo '</span>';
        echo '<span class="dwco-password-hide">';
        self::printIcon('eye-off');
        echo '</span>';
        echo '</button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Shared renderer for text-like inputs.
     *
     * @param array  $args
     * @param mixed  $value
     * @param string $type One of text|url|number.
     */
    private static function renderTextLike($args, $value, $type)
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $placeholder = $args['placeholder'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '';
        $required    = !empty($args['required']) ? 'required' : '';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<input class="dwco-input' . esc_attr($type === 'url' ? ' dwco-input-url' : '') . '" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="' . esc_attr($type) . '" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '" ' . esc_attr($required) . ' ';
        self::printValidationAttributes($args);
        if ($type === 'url') {
            echo ' dir="ltr" autocomplete="off"';
        } elseif ($type === 'number') {
            echo ' min="' . esc_attr($args['min'] ?? '') . '"';
            echo ' max="' . esc_attr($args['max'] ?? '') . '"';
            echo ' step="' . esc_attr($args['step'] ?? '1') . '"';
        }
        echo '>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a textarea.
     */
    public static function textarea($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $placeholder = $args['placeholder'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '';
        $required    = !empty($args['required']) ? 'required' : '';
        $rows        = $args['rows'] ?? 3;

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<textarea class="dwco-textarea" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" rows="' . esc_attr($rows) . '" placeholder="' . esc_attr($placeholder) . '" ' . esc_attr($required) . '>' . esc_textarea($value) . '</textarea>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a toggle switch.
     */
    public static function switch_field($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '';

        if ($value === '' || $value === null) {
            $value = $default;
        }
        $checked = ((string) $value === '1') ? 'checked' : '';
        $name    = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        echo '<div class="dwco-switch-container">';
        echo '<div class="dwco-switch-info">';
        if ($label) {
            echo '<span class="dwco-switch-label">' . esc_html($label) . '</span>';
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }
        echo '</div>';
        echo '<label class="dwco-switch">';
        echo '<input id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="checkbox" value="1" ' . esc_attr($checked) . '>';
        echo '<span class="dwco-switch-slider"></span>';
        echo '</label>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a color picker input.
     */
    public static function color($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        echo '<div class="dwco-color-container">';
        echo '<div class="dwco-color-info">';
        if ($label) {
            echo '<label class="dwco-switch-label" for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }
        echo '</div>';
        echo '<div class="dwco-color-picker-wrapper">';
        echo '<input class="dwco-color-picker" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="text" value="' . esc_attr($value) . '" data-default-color="' . esc_attr($default) . '">';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a checkbox group.
     */
    public static function checkbox($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $options     = $args['options'] ?? array();
        $default     = $args['default'] ?? array();

        // Only fall back to defaults when nothing at all was stored.
        $current_value = $value;
        if ($current_value === '' || $current_value === null) {
            $current_value = $default;
        }
        if (!is_array($current_value)) {
            $current_value = array($current_value);
        }
        $current_value = array_map('strval', $current_value);

        $name = self::$optionName . '[' . $id . '][]';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        foreach ($options as $option_value => $option_label) {
            $checked   = in_array((string) $option_value, $current_value, true) ? 'checked' : '';
            $option_id = $id . '-' . $option_value;
            echo '<label class="dwco-checkbox-label">';
            echo '<input class="dwco-checkbox" type="checkbox" id="' . esc_attr($option_id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($option_value) . '" ' . esc_attr($checked) . '>';
            echo '<span>' . esc_html($option_label) . '</span>';
            echo '</label>';
        }
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a radio group.
     */
    public static function radio($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $options     = $args['options'] ?? array();
        $default     = $args['default'] ?? '';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        foreach ($options as $option_value => $option_label) {
            $checked   = ((string) $value === (string) $option_value) ? 'checked' : '';
            $option_id = $id . '-' . $option_value;
            echo '<label class="dwco-radio-label">';
            echo '<input class="dwco-radio" type="radio" id="' . esc_attr($option_id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($option_value) . '" ' . esc_attr($checked) . '>';
            echo '<span>' . esc_html($option_label) . '</span>';
            echo '</label>';
        }
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a select dropdown.
     */
    public static function select($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $options     = $args['options'] ?? array();
        $default     = $args['default'] ?? '';
        $required    = !empty($args['required']) ? 'required' : '';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<select class="dwco-select" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" ' . esc_attr($required) . '>';
        foreach ($options as $option_value => $option_label) {
            $selected = ((string) $value === (string) $option_value) ? 'selected' : '';
            echo '<option value="' . esc_attr($option_value) . '" ' . esc_attr($selected) . '>' . esc_html($option_label) . '</option>';
        }
        echo '</select>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render an icon picker field.
     */
    public static function icon($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? 'settings';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        // Per-instance IDs to avoid collisions when multiple icon fields are on the page.
        $preview_id = 'dwco-icon-preview-' . sanitize_html_class($id);
        $input_id   = 'dwco-icon-input-' . sanitize_html_class($id);

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<div class="dwco-icon-field">';
        echo '<div class="dwco-icon-preview" id="' . esc_attr($preview_id) . '">';
        if ($value === ' ' || $value === '') {
            echo '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="8" y1="12" x2="16" y2="12"/></svg>';
        } else {
            self::printIcon($value);
        }
        echo '</div>';
        echo '<div class="dwco-icon-actions">';
        echo '<button type="button" class="dwco-btn dwco-btn-primary dwco-icon-btn-choose" onclick="dwcoOpenModal(\'dwco-icon-modal\', \'#' . esc_attr($preview_id) . '\')">';
        echo esc_html__('Choose Icon', 'dango-panel');
        echo '</button>';
        echo '<button type="button" class="dwco-btn dwco-icon-btn-remove" onclick="clearIcon(\'#' . esc_attr($preview_id) . '\')">';
        self::printIcon('x');
        echo '</button>';
        echo '</div>';
        echo '<input type="hidden" id="' . esc_attr($input_id) . '" class="dwco-icon-input" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render an image upload field.
     */
    public static function image($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        $image_url = '';
        $has_image = false;
        if (!empty($value) && is_numeric($value)) {
            $image_src = wp_get_attachment_image_src(absint($value), 'thumbnail');
            if ($image_src) {
                $image_url = $image_src[0];
                $has_image = true;
            }
        }

        // Drop stale IDs so a deleted attachment does not silently persist.
        if (!$has_image && !empty($value)) {
            $value = '';
        }

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<div class="dwco-image-field">';
        echo '<div class="dwco-image-preview">';
        if ($has_image) {
            echo '<img src="' . esc_url($image_url) . '" alt="">';
        } else {
            echo '<div class="dwco-image-placeholder"><span>' . esc_html__('No image selected', 'dango-panel') . '</span></div>';
        }
        echo '</div>';
        echo '<div class="dwco-image-actions">';
        echo '<button type="button" class="dwco-btn dwco-btn-primary dwco-image-upload-btn">' . esc_html__('Upload Image', 'dango-panel') . '</button>';
        echo '<button type="button" class="dwco-btn dwco-image-remove-btn ' . esc_attr($has_image ? '' : 'dwco-hidden') . '">' . esc_html__('Remove', 'dango-panel') . '</button>';
        echo '</div>';
        echo '<input type="hidden" class="dwco-image-input" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a WYSIWYG editor.
     */
    public static function editor($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '';
        $rows        = $args['rows'] ?? 8;

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';

        // TinyMCE does not accept brackets in its id; append a short hash to avoid
        // collisions between distinct field ids that normalize to the same string.
        $editor_id = 'dwco_editor_' . preg_replace('/[\[\]]+/', '_', $id) . '_' . substr(md5($id), 0, 6);
        $editor_id = trim($editor_id, '_');

        wp_editor(
            $value,
            $editor_id,
            array(
                'textarea_name' => $name,
                'textarea_rows' => $rows,
                'media_buttons' => true,
                'teeny'         => false,
                'quicktags'     => true,
            )
        );

        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a repeater (sortable list of items).
     */
    public static function repeater($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $fields      = $args['fields'] ?? array();
        $add_text    = $args['add_text'] ?? __('Add Item', 'dango-panel');
        $min         = $args['min'] ?? 0;
        $max         = $args['max'] ?? 999;

        $values = is_array($value) ? $value : array();

        echo '<div class="dwco-field" data-searchable-field';
        self::printConditionalAttributes($args);
        echo '>';
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<div class="dwco-repeater" data-repeater-id="' . esc_attr($id) . '" data-min="' . esc_attr($min) . '" data-max="' . esc_attr($max) . '">';
        echo '<ul class="dwco-sortable-list" id="dwco-sortable-' . esc_attr($id) . '">';

        if (!empty($values)) {
            $counter = 1;
            foreach ($values as $item) {
                self::renderRepeaterItem($id, $counter, $fields, $item, $add_text);
                $counter++;
            }
        }

        echo '</ul>';
        echo '<button type="button" class="dwco-btn dwco-repeater-add-btn">';
        echo '<span class="dwco-btn-icon">';
        self::printIcon('plus');
        echo '</span>';
        echo esc_html($add_text);
        echo '</button>';

        $json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        echo '<div class="dwco-repeater-fields" style="display:none;" data-fields="' . esc_attr(wp_json_encode($fields, $json_flags)) . '"></div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a single repeater item.
     *
     * @param string $repeater_id
     * @param int    $index
     * @param array  $fields
     * @param array  $values
     * @param string $add_text
     */
    private static function renderRepeaterItem($repeater_id, $index, $fields, $values, $add_text)
    {
        $display_title = $add_text;
        foreach ($fields as $field) {
            $field_id = $field['id'] ?? '';
            if (!empty($field['live_title']) && isset($values[$field_id]) && $values[$field_id] !== '') {
                $display_title = $values[$field_id];
                break;
            }
        }

        echo '<li class="dwco-sortable-item">';
        echo '<div class="dwco-sortable-card dwco-sortable-collapsed">';
        echo '<div class="dwco-sortable-header" style="cursor:pointer;">';
        echo '<span class="dwco-sortable-handle">';
        self::printIcon('menu');
        echo '</span>';
        echo '<span class="dwco-sortable-arrow">▼</span>';
        echo '<h4 class="dwco-sortable-title"><span class="dwco-item-title">' . esc_html($display_title) . ' <span class="dwco-item-number">' . (int) $index . '</span></span></h4>';
        echo '<button type="button" class="dwco-sortable-delete">';
        self::printIcon('x');
        echo '</button>';
        echo '</div>';
        echo '<div class="dwco-sortable-body">';

        foreach ($fields as $field) {
            self::renderRepeaterField($repeater_id, $index, $field, $values);
        }

        echo '</div>';
        echo '</div>';
        echo '</li>';
    }

    /**
     * Render one field inside a repeater item.
     *
     * @param string $repeater_id
     * @param int    $index
     * @param array  $field
     * @param array  $values
     */
    private static function renderRepeaterField($repeater_id, $index, $field, $values)
    {
        $field_id    = $field['id'] ?? '';
        $field_type  = $field['type'] ?? 'text';
        $field_value = $values[$field_id] ?? ($field['default'] ?? '');
        $field_name  = self::$optionName . '[' . $repeater_id . '][' . $index . '][' . $field_id . ']';

        // Conditional visibility based on sibling values.
        $hidden_class = '';
        $condition    = $field['condition'] ?? array();
        if (!empty($condition) && isset($condition['field'])) {
            $source_value = $values[$condition['field']] ?? '';
            $operator     = $condition['operator'] ?? '==';
            $expected     = $condition['value'] ?? '';
            if ($operator === '==' && (string) $source_value !== (string) $expected) {
                $hidden_class = ' dwco-conditional-hidden';
            } elseif ($operator === '!=' && (string) $source_value === (string) $expected) {
                $hidden_class = ' dwco-conditional-hidden';
            }
        }

        echo '<div class="dwco-field';
        if ($hidden_class !== '') {
            echo esc_attr($hidden_class);
        }
        echo '"';
        self::printConditionalAttributes($field);
        echo '>';

        if (!empty($field['label']) && $field_type !== 'switch' && $field_type !== 'color') {
            self::renderLabel($field['label'], $field);
        }
        if (!empty($field['description'])) {
            echo '<p class="dwco-description">' . esc_html($field['description']) . '</p>';
        }
        if (!empty($field['note'])) {
            self::renderNote($field['note']);
        }

        if ($field_type === 'repeater') {
            self::renderNestedRepeater($repeater_id, $index, $field, $field_value);
            echo '</div>';
            return;
        }

        echo '<div class="dwco-control">';

        if ($field_type === 'text') {
            $req = !empty($field['required']) ? ' required' : '';
            if (!empty($field['live_title'])) {
                echo '<input class="dwco-input dwco-live-title-input" data-live-title="true" type="text" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" placeholder="' . esc_attr($field['placeholder'] ?? '') . '"' . esc_attr($req) . '>';
            } else {
                echo '<input class="dwco-input" type="text" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" placeholder="' . esc_attr($field['placeholder'] ?? '') . '"' . esc_attr($req) . '>';
            }
        } elseif ($field_type === 'url') {
            $req = !empty($field['required']) ? ' required' : '';
            echo '<input class="dwco-input dwco-input-url" type="url" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" placeholder="' . esc_attr($field['placeholder'] ?? '') . '" dir="ltr" autocomplete="off"' . esc_attr($req) . '>';
        } elseif ($field_type === 'number') {
            $req  = !empty($field['required']) ? ' required' : '';
            $min  = isset($field['min']) ? ' min="' . esc_attr($field['min']) . '"' : '';
            $max  = isset($field['max']) ? ' max="' . esc_attr($field['max']) . '"' : '';
            $step = isset($field['step']) ? ' step="' . esc_attr($field['step']) . '"' : ' step="1"';
            echo '<input class="dwco-input" type="number" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" placeholder="' . esc_attr($field['placeholder'] ?? '') . '"' . esc_attr($min) . esc_attr($max) . esc_attr($step) . esc_attr($req) . '>';
        } elseif ($field_type === 'date') {
            $req         = !empty($field['required']) ? ' required' : '';
            $date_format = $field['date_format'] ?? 'Y/m/d';
            $calendar    = $field['calendar'] ?? 'gregorian';
            echo '<div class="dwco-date-field">';
            echo '<input class="dwco-input dwco-datepicker" type="text" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" placeholder="' . esc_attr($field['placeholder'] ?? '') . '" data-date-format="' . esc_attr($date_format) . '" data-calendar="' . esc_attr($calendar) . '" data-min-date="' . esc_attr($field['min_date'] ?? '') . '" data-max-date="' . esc_attr($field['max_date'] ?? '') . '" autocomplete="off"' . esc_attr($req) . '>';
            echo '<span class="dwco-date-icon">';
            self::printIcon('calendar');
            echo '</span>';
            echo '</div>';
        } elseif ($field_type === 'textarea') {
            $req = !empty($field['required']) ? ' required' : '';
            echo '<textarea class="dwco-textarea" name="' . esc_attr($field_name) . '" rows="' . esc_attr($field['rows'] ?? 3) . '" placeholder="' . esc_attr($field['placeholder'] ?? '') . '"' . esc_attr($req) . '>' . esc_textarea($field_value) . '</textarea>';
        } elseif ($field_type === 'switch') {
            $checked = ((string) $field_value === '1') ? 'checked' : '';
            echo '<div class="dwco-switch-container">';
            echo '<div class="dwco-switch-info"><span class="dwco-switch-label">' . esc_html($field['label'] ?? '') . '</span>';
            if (!empty($field['description'])) {
                echo '<p class="dwco-description">' . esc_html($field['description']) . '</p>';
            }
            if (!empty($field['note'])) {
                self::renderNote($field['note']);
            }
            echo '</div>';
            echo '<label class="dwco-switch">';
            echo '<input type="checkbox" name="' . esc_attr($field_name) . '" value="1" ' . esc_attr($checked) . '>';
            echo '<span class="dwco-switch-slider"></span>';
            echo '</label>';
            echo '</div>';
        } elseif ($field_type === 'select') {
            $req  = !empty($field['required']) ? ' required' : '';
            $opts = $field['options'] ?? array();
            echo '<select class="dwco-select" name="' . esc_attr($field_name) . '"' . esc_attr($req) . '>';
            if (array_key_exists('', $opts)) {
                $sel = ((string) $field_value === '') ? 'selected' : '';
                echo '<option value="" ' . esc_attr($sel) . '>' . esc_html($opts['']) . '</option>';
                unset($opts['']);
            }
            foreach ($opts as $opt_value => $opt_label) {
                $selected = ((string) $field_value === (string) $opt_value) ? 'selected' : '';
                echo '<option value="' . esc_attr($opt_value) . '" ' . esc_attr($selected) . '>' . esc_html($opt_label) . '</option>';
            }
            echo '</select>';
        } elseif ($field_type === 'radio') {
            foreach (($field['options'] ?? array()) as $opt_value => $opt_label) {
                $checked   = ((string) $field_value === (string) $opt_value) ? 'checked' : '';
                $option_id = $field_id . '-' . $index . '-' . $opt_value;
                echo '<label class="dwco-radio-label">';
                echo '<input class="dwco-radio" type="radio" id="' . esc_attr($option_id) . '" name="' . esc_attr($field_name) . '" value="' . esc_attr($opt_value) . '" ' . esc_attr($checked) . '>';
                echo '<span>' . esc_html($opt_label) . '</span>';
                echo '</label>';
            }
        } elseif ($field_type === 'checkbox') {
            $current = is_array($field_value) ? array_map('strval', $field_value) : array((string) $field_value);
            foreach (($field['options'] ?? array()) as $opt_value => $opt_label) {
                $checked   = in_array((string) $opt_value, $current, true) ? 'checked' : '';
                $option_id = $field_id . '-' . $index . '-' . $opt_value;
                echo '<label class="dwco-checkbox-label">';
                echo '<input class="dwco-checkbox" type="checkbox" id="' . esc_attr($option_id) . '" name="' . esc_attr($field_name) . '[]" value="' . esc_attr($opt_value) . '" ' . esc_attr($checked) . '>';
                echo '<span>' . esc_html($opt_label) . '</span>';
                echo '</label>';
            }
        } elseif ($field_type === 'color') {
            $color_default = $field['default'] ?? '#0071e3';
            echo '<div class="dwco-color-container">';
            echo '<div class="dwco-color-info"><span class="dwco-switch-label">' . esc_html($field['label'] ?? '') . '</span></div>';
            echo '<div class="dwco-color-picker-wrapper">';
            echo '<input class="dwco-color-picker" type="text" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" data-default-color="' . esc_attr($color_default) . '">';
            echo '</div>';
            echo '</div>';
        } elseif ($field_type === 'image') {
            $image_url = '';
            $has_image = false;
            if (!empty($field_value) && is_numeric($field_value)) {
                $image_src = wp_get_attachment_image_src(absint($field_value), 'thumbnail');
                if ($image_src) {
                    $image_url = $image_src[0];
                    $has_image = true;
                }
            }
            echo '<div class="dwco-image-field">';
            echo '<div class="dwco-image-preview">';
            if ($has_image) {
                echo '<img src="' . esc_url($image_url) . '" alt="">';
            } else {
                echo '<div class="dwco-image-placeholder"><span>' . esc_html__('No image selected', 'dango-panel') . '</span></div>';
            }
            echo '</div>';
            echo '<div class="dwco-image-actions">';
            echo '<button type="button" class="dwco-btn dwco-btn-primary dwco-image-upload-btn">' . esc_html__('Upload Image', 'dango-panel') . '</button>';
            echo '<button type="button" class="dwco-btn dwco-image-remove-btn ' . esc_attr($has_image ? '' : 'dwco-hidden') . '">' . esc_html__('Remove', 'dango-panel') . '</button>';
            echo '</div>';
            echo '<input type="hidden" class="dwco-image-input" name="' . esc_attr($field_name) . '" value="' . esc_attr($has_image ? $field_value : '') . '">';
            echo '</div>';
        } elseif ($field_type === 'icon') {
            $icon_default = $field['default'] ?? 'circle';
            $icon_value   = ($field_value === '' || $field_value === null) ? $icon_default : $field_value;
            $unique_id    = 'dwco-icon-' . $field_id . '-' . $index . '-' . $repeater_id;

            echo '<div class="dwco-icon-field" id="' . esc_attr($unique_id) . '">';
            echo '<div class="dwco-icon-preview">';
            self::printIcon($icon_value);
            echo '</div>';
            echo '<div class="dwco-icon-actions">';
            echo '<button type="button" class="dwco-btn dwco-btn-primary dwco-icon-btn-choose" onclick="dwcoOpenModal(\'dwco-icon-modal\', \'#' . esc_attr($unique_id) . '\')">' . esc_html__('Choose Icon', 'dango-panel') . '</button>';
            echo '<button type="button" class="dwco-btn dwco-icon-btn-remove" onclick="clearIcon(\'#' . esc_attr($unique_id) . '\')">';
            self::printIcon('x');
            echo '</button>';
            echo '</div>';
            echo '<input type="hidden" class="dwco-icon-input" name="' . esc_attr($field_name) . '" value="' . esc_attr($icon_value) . '">';
            echo '</div>';
        } elseif ($field_type === 'multiselect') {
            self::renderMultiselectInline($field, $field_value, $field_name, $field_id . '_' . $index);
        } elseif ($field_type === 'gallery') {
            self::renderGalleryInline($field, $field_value, $field_name, $field_id . '_' . $index);
        } elseif ($field_type === 'range') {
            $min     = $field['min'] ?? 0;
            $max     = $field['max'] ?? 100;
            $step    = $field['step'] ?? 1;
            $unit    = $field['unit'] ?? '';
            $percent = ($max - $min) > 0 ? ((($field_value - $min) / ($max - $min)) * 100) : 0;
            $percent = max(0, min(100, $percent));
            $percent = round($percent, 2);
            echo '<div class="dwco-range-field"><div class="dwco-range-slider-wrapper">';
            echo '<input class="dwco-range-slider" type="range" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '" data-unit="' . esc_attr($unit) . '" style="--dwco-range-percent: ' . esc_attr($percent) . '%;">';
            echo '<div class="dwco-range-track"><div class="dwco-range-fill" style="width: ' . esc_attr($percent) . '%;"></div><div class="dwco-range-thumb" style="left: ' . esc_attr($percent) . '%;"></div></div></div>';
            echo '<div class="dwco-range-value"><span class="dwco-range-number">' . esc_html($field_value) . '</span>' . ($unit ? '<span class="dwco-range-unit">' . esc_html($unit) . '</span>' : '') . '</div></div>';
        } elseif ($field_type === 'password') {
            $req = !empty($field['required']) ? ' required' : '';
            echo '<div class="dwco-password-field">';
            echo '<input class="dwco-input" type="password" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" placeholder="' . esc_attr($field['placeholder'] ?? '') . '" autocomplete="off"' . esc_attr($req) . '>';
            echo '<button type="button" class="dwco-password-toggle" tabindex="-1"><span class="dwco-password-show">';
            self::printIcon('eye');
            echo '</span><span class="dwco-password-hide">';
            self::printIcon('eye-off');
            echo '</span></button>';
            echo '</div>';
        } elseif ($field_type === 'code') {
            $rows     = $field['rows'] ?? 6;
            $language = $field['language'] ?? 'css';
            echo '<div class="dwco-code-editor" data-language="' . esc_attr($language) . '">';
            echo '<div class="dwco-code-header"><span class="dwco-code-language">' . esc_html(strtoupper($language)) . '</span><button type="button" class="dwco-code-copy" title="' . esc_attr__('Copy code', 'dango-panel') . '">';
            self::printIcon('copy');
            echo '</button></div>';
            echo '<div class="dwco-code-body"><div class="dwco-code-lines"><span>1</span></div><div class="dwco-code-textarea-wrapper">';
            echo '<textarea class="dwco-code-textarea" name="' . esc_attr($field_name) . '" rows="' . esc_attr($rows) . '" spellcheck="false">' . esc_textarea($field_value) . '</textarea>';
            echo '</div></div></div>';
        } elseif ($field_type === 'time') {
            $req = !empty($field['required']) ? ' required' : '';
            echo '<div class="dwco-time-field">';
            echo '<input class="dwco-input dwco-timepicker" type="time" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" placeholder="' . esc_attr($field['placeholder'] ?? '') . '"' . esc_attr($req) . '>';
            echo '<span class="dwco-time-icon">';
            self::printIcon('clock');
            echo '</span>';
            echo '</div>';
        } elseif ($field_type === 'editor') {
            $editor_id = 'dwco_rep_' . preg_replace('/[\[\]]+/', '_', $field_id . '_' . $index) . '_' . substr(md5($field_id . $index), 0, 6);
            wp_editor($field_value, $editor_id, array(
                'textarea_name' => $field_name,
                'textarea_rows' => $field['rows'] ?? 8,
                'media_buttons' => true,
                'teeny'         => false,
                'quicktags'     => true,
            ));
        }

        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a nested repeater inside a repeater item.
     *
     * @param string $parent_id
     * @param int    $parent_index
     * @param array  $field
     * @param mixed  $field_value
     */
    private static function renderNestedRepeater($parent_id, $parent_index, $field, $field_value)
    {
        $nested_id       = $field['id'] ?? '';
        $nested_fields   = $field['fields'] ?? array();
        $nested_add_text = $field['add_text'] ?? __('Add Item', 'dango-panel');
        $nested_min      = $field['min'] ?? 0;
        $nested_max      = $field['max'] ?? 999;
        $nested_values   = is_array($field_value) ? array_values($field_value) : array();

        echo '<div class="dwco-control">';
        echo '<div class="dwco-repeater"';
        self::printConditionalAttributes($field);
        echo ' data-repeater-id="' . esc_attr($nested_id) . '" data-min="' . esc_attr($nested_min) . '" data-max="' . esc_attr($nested_max) . '" data-parent-id="' . esc_attr($parent_id) . '" data-parent-index="' . esc_attr($parent_index) . '">';
        echo '<ul class="dwco-sortable-list">';

        if (!empty($nested_values)) {
            foreach ($nested_values as $nested_index => $nested_item) {
                $display_number = $nested_index + 1;
                echo '<li class="dwco-sortable-item">';
                echo '<div class="dwco-sortable-card dwco-sortable-collapsed">';
                echo '<div class="dwco-sortable-header" style="cursor:pointer;">';
                echo '<span class="dwco-sortable-handle">';
                self::printIcon('menu');
                echo '</span>';
                echo '<span class="dwco-sortable-arrow">▼</span>';
                echo '<h4 class="dwco-sortable-title"><span class="dwco-item-title">' . esc_html($nested_add_text) . ' <span class="dwco-item-number">' . (int) $display_number . '</span></span></h4>';
                echo '<button type="button" class="dwco-sortable-delete">';
                self::printIcon('x');
                echo '</button>';
                echo '</div>';
                echo '<div class="dwco-sortable-body">';
                foreach ($nested_fields as $nested_field) {
                    self::renderNestedRepeaterField($parent_id, $parent_index, $nested_id, $nested_index, $nested_field, $nested_item);
                }
                echo '</div>';
                echo '</div>';
                echo '</li>';
            }
        }

        echo '</ul>';
        echo '<button type="button" class="dwco-btn dwco-repeater-add-btn">';
        echo '<span class="dwco-btn-icon">';
        self::printIcon('plus');
        echo '</span>';
        echo esc_html($nested_add_text);
        echo '</button>';

        $json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        echo '<div class="dwco-repeater-fields" style="display:none;" data-fields="' . esc_attr(wp_json_encode($nested_fields, $json_flags)) . '"></div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a field inside a nested repeater item.
     */
    private static function renderNestedRepeaterField($parent_id, $parent_index, $nested_id, $nested_index, $field, $values)
    {
        $field_id    = $field['id'] ?? '';
        $field_type  = $field['type'] ?? 'text';
        $field_value = $values[$field_id] ?? ($field['default'] ?? '');
        $field_name  = self::$optionName . '[' . $parent_id . '][' . $parent_index . '][' . $nested_id . '][' . $nested_index . '][' . $field_id . ']';

        echo '<div class="dwco-field"';
        self::printConditionalAttributes($field);
        echo '>';
        if (!empty($field['label']) && $field_type !== 'switch' && $field_type !== 'color') {
            self::renderLabel($field['label'], $field);
        }
        echo '<div class="dwco-control">';

        if ($field_type === 'text') {
            echo '<input class="dwco-input" type="text" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '">';
        } elseif ($field_type === 'url') {
            echo '<input class="dwco-input dwco-input-url" type="url" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" dir="ltr" autocomplete="off">';
        } elseif ($field_type === 'number') {
            echo '<input class="dwco-input" type="number" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '">';
        } elseif ($field_type === 'switch') {
            $checked = ((string) $field_value === '1') ? 'checked' : '';
            echo '<label class="dwco-switch"><input type="checkbox" name="' . esc_attr($field_name) . '" value="1" ' . esc_attr($checked) . '><span class="dwco-switch-slider"></span></label>';
        } elseif ($field_type === 'select' && !empty($field['options'])) {
            echo '<select class="dwco-select" name="' . esc_attr($field_name) . '">';
            foreach ($field['options'] as $ov => $ol) {
                echo '<option value="' . esc_attr($ov) . '" ' . selected($field_value, $ov, false) . '>' . esc_html($ol) . '</option>';
            }
            echo '</select>';
        } elseif ($field_type === 'icon') {
            $icon_default = $field['default'] ?? 'circle';
            $icon_value   = ($field_value === '' || $field_value === null) ? $icon_default : $field_value;
            $unique_id    = 'dwco-icon-' . $field_id . '-' . $parent_id . '-' . $parent_index . '-' . $nested_id . '-' . $nested_index;

            echo '<div class="dwco-icon-field" id="' . esc_attr($unique_id) . '">';
            echo '<div class="dwco-icon-preview">';
            self::printIcon($icon_value);
            echo '</div>';
            echo '<div class="dwco-icon-actions">';
            echo '<button type="button" class="dwco-btn dwco-btn-primary dwco-icon-btn-choose" onclick="dwcoOpenModal(\'dwco-icon-modal\', \'#' . esc_attr($unique_id) . '\')">' . esc_html__('Choose Icon', 'dango-panel') . '</button>';
            echo '<button type="button" class="dwco-btn dwco-icon-btn-remove" onclick="clearIcon(\'#' . esc_attr($unique_id) . '\')">';
            self::printIcon('x');
            echo '</button>';
            echo '</div>';
            echo '<input type="hidden" class="dwco-icon-input" name="' . esc_attr($field_name) . '" value="' . esc_attr($icon_value) . '">';
            echo '</div>';
        } elseif ($field_type === 'checkbox' && !empty($field['options'])) {
            $current = is_array($field_value) ? array_map('strval', $field_value) : array();
            foreach ($field['options'] as $ov => $ol) {
                $checked = in_array((string) $ov, $current, true) ? 'checked' : '';
                echo '<label class="dwco-checkbox-label">';
                echo '<input class="dwco-checkbox" type="checkbox" name="' . esc_attr($field_name) . '[]" value="' . esc_attr($ov) . '" ' . esc_attr($checked) . '>';
                echo '<span>' . esc_html($ol) . '</span>';
                echo '</label>';
            }
        } elseif ($field_type === 'color') {
            $color_default = $field['default'] ?? '#0071e3';
            echo '<div class="dwco-color-container">';
            echo '<div class="dwco-color-info"><span class="dwco-switch-label">' . esc_html($field['label'] ?? '') . '</span></div>';
            echo '<div class="dwco-color-picker-wrapper">';
            echo '<input class="dwco-color-picker" type="text" name="' . esc_attr($field_name) . '" value="' . esc_attr($field_value) . '" data-default-color="' . esc_attr($color_default) . '">';
            echo '</div></div>';
        } elseif ($field_type === 'image') {
            $image_url = '';
            $has_image = false;
            if (!empty($field_value) && is_numeric($field_value)) {
                $image_src = wp_get_attachment_image_src(absint($field_value), 'thumbnail');
                if ($image_src) {
                    $image_url = $image_src[0];
                    $has_image = true;
                }
            }
            echo '<div class="dwco-image-field"><div class="dwco-image-preview">';
            if ($has_image) {
                echo '<img src="' . esc_url($image_url) . '" alt="">';
            } else {
                echo '<div class="dwco-image-placeholder"><span>' . esc_html__('No image selected', 'dango-panel') . '</span></div>';
            }
            echo '</div><div class="dwco-image-actions">';
            echo '<button type="button" class="dwco-btn dwco-btn-primary dwco-image-upload-btn">' . esc_html__('Upload Image', 'dango-panel') . '</button>';
            echo '<button type="button" class="dwco-btn dwco-image-remove-btn ' . esc_attr($has_image ? '' : 'dwco-hidden') . '">' . esc_html__('Remove', 'dango-panel') . '</button>';
            echo '</div><input type="hidden" class="dwco-image-input" name="' . esc_attr($field_name) . '" value="' . esc_attr($has_image ? $field_value : '') . '">';
            echo '</div>';
        }

        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a multiselect inline (used inside repeater items).
     */
    private static function renderMultiselectInline($field, $field_value, $field_name, $instance_id)
    {
        $options       = $field['options'] ?? array();
        $current       = is_array($field_value) ? array_map('strval', $field_value) : array();
        $placeholder   = $field['placeholder'] ?? __('Select options...', 'dango-panel');

        echo '<div class="dwco-multiselect" data-multiselect-id="' . esc_attr($instance_id) . '">';
        echo '<div class="dwco-multiselect-tags">';
        foreach ($current as $val) {
            if (isset($options[$val])) {
                echo '<span class="dwco-multiselect-tag" data-value="' . esc_attr($val) . '">' . esc_html($options[$val]) . '<button type="button" class="dwco-multiselect-tag-remove">×</button></span>';
            }
        }
        echo '</div>';
        echo '<div class="dwco-multiselect-dropdown">';
        echo '<div class="dwco-multiselect-search"><input type="text" class="dwco-multiselect-search-input" placeholder="' . esc_attr($placeholder) . '" autocomplete="off"><span class="dwco-multiselect-arrow">▼</span></div>';
        echo '<div class="dwco-multiselect-options">';
        foreach ($options as $opt_value => $opt_label) {
            $selected = in_array((string) $opt_value, $current, true);
            echo '<div class="dwco-multiselect-option ' . esc_attr($selected ? 'dwco-multiselect-option-selected' : '') . '" data-value="' . esc_attr($opt_value) . '"><span class="dwco-multiselect-checkbox">';
            if ($selected) {
                self::printIcon('check');
            }
            echo '</span><span class="dwco-multiselect-option-label">' . esc_html($opt_label) . '</span></div>';
        }
        echo '</div></div>';
        foreach ($current as $val) {
            echo '<input type="hidden" name="' . esc_attr($field_name) . '[]" value="' . esc_attr($val) . '" class="dwco-multiselect-input">';
        }
        echo '</div>';
    }

    /**
     * Render a gallery inline (used inside repeater items).
     */
    private static function renderGalleryInline($field, $field_value, $field_name, $instance_id)
    {
        $image_ids = is_array($field_value) ? $field_value : array();
        $add_text  = $field['add_text'] ?? __('Add Images', 'dango-panel');
        $max       = $field['max'] ?? 999;

        echo '<div class="dwco-gallery" data-gallery-id="' . esc_attr($instance_id) . '" data-max="' . esc_attr($max) . '">';
        echo '<div class="dwco-gallery-grid">';
        foreach ($image_ids as $image_id) {
            if (!is_numeric($image_id)) {
                continue;
            }
            $image_src = wp_get_attachment_image_src(absint($image_id), 'thumbnail');
            if (!$image_src) {
                continue;
            }
            echo '<div class="dwco-gallery-item" data-attachment-id="' . esc_attr($image_id) . '"><div class="dwco-gallery-item-inner"><img src="' . esc_url($image_src[0]) . '" alt=""><button type="button" class="dwco-gallery-item-remove">';
            self::printIcon('x');
            echo '</button><div class="dwco-gallery-item-overlay"><span class="dwco-gallery-item-edit">';
            self::printIcon('edit');
            echo '</span></div></div><input type="hidden" name="' . esc_attr($field_name) . '[]" value="' . esc_attr($image_id) . '"></div>';
        }
        echo '<div class="dwco-gallery-item dwco-gallery-add"><div class="dwco-gallery-add-inner"><span class="dwco-gallery-add-icon">';
        self::printIcon('plus');
        echo '</span><span class="dwco-gallery-add-text">' . esc_html($add_text) . '</span></div></div>';
        echo '</div></div>';
    }

    /**
     * Render a multiselect field with tag-style display.
     */
    public static function multiselect($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $options     = $args['options'] ?? array();
        $default     = $args['default'] ?? array();
        $placeholder = $args['placeholder'] ?? __('Select options...', 'dango-panel');

        // Only fall back to defaults when nothing was stored at all.
        $current = $value;
        if ($current === '' || $current === null) {
            $current = $default;
        }
        if (!is_array($current)) {
            $current = array($current);
        }
        $current = array_map('strval', $current);

        $name = self::$optionName . '[' . $id . '][]';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        self::renderMultiselectInline(
            array('options' => $options, 'placeholder' => $placeholder),
            $current,
            rtrim($name, '[]'),
            $id
        );
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a gallery/image gallery field.
     */
    public static function gallery($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? array();
        $add_text    = $args['add_text'] ?? __('Add Images', 'dango-panel');
        $max         = $args['max'] ?? 999;

        $current = $value;
        if ($current === '' || $current === null) {
            $current = $default;
        }
        if (!is_array($current)) {
            $current = array($current);
        }

        $name = self::$optionName . '[' . $id . '][]';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        self::renderGalleryInline(
            array('add_text' => $add_text, 'max' => $max),
            $current,
            rtrim($name, '[]'),
            $id
        );
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a range slider field.
     */
    public static function range($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '50';
        $min         = $args['min'] ?? 0;
        $max         = $args['max'] ?? 100;
        $step        = $args['step'] ?? 1;
        $unit        = $args['unit'] ?? '';
        $show_value  = $args['show_value'] ?? true;

        $value   = ($value === '' || $value === null) ? $default : $value;
        $name    = self::$optionName . '[' . $id . ']';
        $percent = ($max - $min) > 0 ? ((($value - $min) / ($max - $min)) * 100) : 0;
        $percent = max(0, min(100, $percent));
        $percent = round($percent, 2);

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<div class="dwco-range-field">';
        echo '<div class="dwco-range-slider-wrapper">';
        echo '<input class="dwco-range-slider" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="range" value="' . esc_attr($value) . '" min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '" data-unit="' . esc_attr($unit) . '" style="--dwco-range-percent: ' . esc_attr($percent) . '%;">';
        echo '<div class="dwco-range-track"><div class="dwco-range-fill" style="width: ' . esc_attr($percent) . '%;"></div><div class="dwco-range-thumb" style="left: ' . esc_attr($percent) . '%;"></div></div>';
        echo '</div>';
        if ($show_value) {
            echo '<div class="dwco-range-value">';
            echo '<span class="dwco-range-number">' . esc_html($value) . '</span>';
            if ($unit) {
                echo '<span class="dwco-range-unit">' . esc_html($unit) . '</span>';
            }
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a date picker field.
     */
    public static function date($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $placeholder = $args['placeholder'] ?? '';
        $default     = $args['default'] ?? '';
        $required    = !empty($args['required']) ? 'required' : '';
        $min_date    = $args['min_date'] ?? '';
        $max_date    = $args['max_date'] ?? '';
        $date_format = $args['date_format'] ?? 'Y/m/d';
        $calendar    = $args['calendar'] ?? 'gregorian';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<div class="dwco-date-field">';
        echo '<input class="dwco-input dwco-datepicker" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="text" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '" ' . esc_attr($required) . ' data-date-format="' . esc_attr($date_format) . '" data-calendar="' . esc_attr($calendar) . '" data-min-date="' . esc_attr($min_date) . '" data-max-date="' . esc_attr($max_date) . '" autocomplete="off">';
        echo '<span class="dwco-date-icon">';
        self::printIcon('calendar');
        echo '</span>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a time picker field.
     */
    public static function time($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $placeholder = $args['placeholder'] ?? '';
        $default     = $args['default'] ?? '';
        $required    = !empty($args['required']) ? 'required' : '';
        $format      = $args['time_format'] ?? '24';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        // Normalize to HH:MM for the browser's native time input.
        if ($value !== '' && preg_match('/^(\d{1,2}):(\d{2})/', (string) $value, $m)) {
            $value = str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2];
        }

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<div class="dwco-time-field">';
        echo '<input class="dwco-input dwco-timepicker" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="time" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '" ' . esc_attr($required) . ' data-format="' . esc_attr($format) . '">';
        echo '<span class="dwco-time-icon">';
        self::printIcon('clock');
        echo '</span>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a heading/section title (display only).
     */
    public static function heading($args, $value = '')
    {
        $title       = $args['title'] ?? '';
        $description = $args['description'] ?? '';

        self::openFieldWrapper($args, 'dwco-field-heading');
        if ($title) {
            echo '<h3 class="dwco-heading-title">' . esc_html($title) . '</h3>';
        }
        if ($description) {
            echo '<p class="dwco-heading-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }
        echo '</div>';
    }

    /**
     * Render a custom button field.
     */
    public static function button($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $button_text = $args['button_text'] ?? __('Click Me', 'dango-panel');
        $button_type = $args['button_type'] ?? 'primary';
        $action      = $args['action'] ?? '';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<button type="button" class="dwco-btn dwco-btn-' . esc_attr($button_type) . ' dwco-custom-button" data-action="' . esc_attr($action) . '" data-field-id="' . esc_attr($id) . '">';
        echo esc_html($button_text);
        echo '</button>';
        echo '<span class="dwco-button-result"></span>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render an info/message box.
     */
    public static function info($args, $value = '')
    {
        $style   = $args['style'] ?? 'info';
        $title   = $args['title'] ?? '';
        $content = $args['content'] ?? '';
        $buttons = $args['buttons'] ?? array();

        $icon_map = array(
            'info'    => 'info',
            'success' => 'check',
            'warning' => 'alert',
            'error'   => 'x',
        );
        $icon = $icon_map[$style] ?? 'info';

        self::openFieldWrapper($args, 'dwco-field-info');
        echo '<div class="dwco-info-message dwco-info-' . esc_attr($style) . '">';
        echo '<div class="dwco-info-icon">';
        self::printIcon($icon);
        echo '</div>';
        echo '<div class="dwco-info-body">';
        if ($title) {
            echo '<h4 class="dwco-info-title">' . wp_kses_post($title) . '</h4>';
        }
        if ($content) {
            echo '<p class="dwco-info-content">' . wp_kses_post($content) . '</p>';
        }
        echo '</div>';

        if (!empty($buttons)) {
            echo '<div class="dwco-info-actions">';
            foreach ($buttons as $btn) {
                $btn_text = $btn['text'] ?? '';
                $btn_type = $btn['type'] ?? 'link';

                if ($btn_type === 'copy') {
                    echo '<button type="button" class="dwco-info-btn dwco-info-copy-btn" data-copy="' . esc_attr($btn['copy_text'] ?? '') . '">' . esc_html($btn_text) . '</button>';
                } else {
                    $url    = $btn['url'] ?? '#';
                    $target = $btn['target'] ?? '_blank';
                    echo '<a href="' . esc_url($url) . '" target="' . esc_attr($target) . '" rel="noopener noreferrer" class="dwco-info-btn dwco-info-link-btn">' . esc_html($btn_text) . '</a>';
                }
            }
            echo '</div>';
        }

        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a code editor field.
     */
    public static function code($args, $value = '')
    {
        $id          = $args['id'] ?? '';
        $label       = $args['label'] ?? '';
        $description = $args['description'] ?? '';
        $default     = $args['default'] ?? '';
        $rows        = $args['rows'] ?? 12;
        $language    = $args['language'] ?? 'css';
        $placeholder = $args['placeholder'] ?? '';

        $value = ($value === '' || $value === null) ? $default : $value;
        $name  = self::$optionName . '[' . $id . ']';

        self::openFieldWrapper($args);
        if ($label) {
            self::renderLabel($label, $args, $id);
        }
        if ($description) {
            echo '<p class="dwco-description">' . esc_html($description) . '</p>';
        }
        if (!empty($args['note'])) {
            self::renderNote($args['note']);
        }

        echo '<div class="dwco-control">';
        echo '<div class="dwco-code-editor" data-language="' . esc_attr($language) . '">';
        echo '<div class="dwco-code-header">';
        echo '<span class="dwco-code-language">' . esc_html(strtoupper($language)) . '</span>';
        echo '<button type="button" class="dwco-code-copy" title="' . esc_attr__('Copy code', 'dango-panel') . '">';
        self::printIcon('copy');
        echo '</button>';
        echo '</div>';
        echo '<div class="dwco-code-body">';
        echo '<div class="dwco-code-lines" id="' . esc_attr($id) . '-lines"><span>1</span></div>';
        echo '<div class="dwco-code-textarea-wrapper">';
        echo '<textarea class="dwco-code-textarea" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" rows="' . esc_attr($rows) . '" placeholder="' . esc_attr($placeholder) . '" spellcheck="false">' . esc_textarea($value) . '</textarea>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a banner image with optional link.
     */
    public static function banner($args, $value = '')
    {
        $image_url = $args['image_url'] ?? '';
        $link_url  = $args['link_url'] ?? '';
        $alt       = $args['alt'] ?? '';
        $width     = $args['width'] ?? '';
        $height    = $args['height'] ?? '';

        self::openFieldWrapper($args, 'dwco-field-banner');
        echo '<div class="dwco-banner">';

        if ($link_url) {
            echo '<a href="' . esc_url($link_url) . '" target="_blank" rel="noopener noreferrer nofollow">';
        }
        echo '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($alt) . '"';
        if ($width !== '') {
            echo ' width="' . esc_attr($width) . '"';
        }
        if ($height !== '') {
            echo ' height="' . esc_attr($height) . '"';
        }
        echo ' style="max-width:100%;height:auto;">';
        if ($link_url) {
            echo '</a>';
        }

        echo '</div>';
        echo '</div>';
    }

    /**
     * Render raw HTML (opt-in; callers are responsible for escaping).
     */
    public static function html($args, $value = '')
    {
        $content = $args['content'] ?? '';
        $content = apply_filters('dwco_html_content', $content, $args);

        self::openFieldWrapper($args, 'dwco-field-html');
        echo '<div class="dwco-raw-html">';
        echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentional opt-in raw HTML field: callers and the dwco_html_content filter are responsible for the markup they pass in.
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a system information panel.
     */
    public static function system_info($args, $value = '')
    {
        global $wpdb;

        $framework_version       = defined('DWCO_PANEL_VERSION') ? DWCO_PANEL_VERSION : '1.0.0';
        $php_version             = phpversion();
        $php_memory_limit        = ini_get('memory_limit');
        $php_max_execution_time  = ini_get('max_execution_time');
        $php_post_max_size       = ini_get('post_max_size');
        $php_upload_max_filesize = ini_get('upload_max_filesize');

        $wp_version    = get_bloginfo('version');
        $wp_debug      = defined('WP_DEBUG') && WP_DEBUG ? __('Enabled', 'dango-panel') : __('Disabled', 'dango-panel');
        $wp_language   = get_locale();
        $wp_multisite  = is_multisite() ? __('Yes', 'dango-panel') : __('No', 'dango-panel');
        $wp_timezone   = wp_timezone_string();

        $theme         = wp_get_theme();
        $theme_name    = $theme->get('Name');
        $theme_version = $theme->get('Version');

        $server_software = isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : __('Unknown', 'dango-panel');
        $mysql_version   = $wpdb->db_version();
        $plugins_count   = count((array) get_option('active_plugins', array()));

        echo '<div class="dwco-field">';
        echo '<div class="dwco-system-info">';

        // Database tables status
        $tables = $args['tables'] ?? array();
        if (!empty($tables)) {
            $like            = $wpdb->esc_like($wpdb->prefix) . '%';
            $existing_tables = (array) $wpdb->get_col($wpdb->prepare('SHOW TABLES LIKE %s', $like));

            $table_status_list = array();
            $existing_count    = 0;
            foreach ($tables as $table_name) {
                $full_name = $wpdb->prefix . $table_name;
                $exists    = in_array($full_name, $existing_tables, true);
                $table_status_list[] = array('name' => $full_name, 'exists' => $exists);
                if ($exists) {
                    $existing_count++;
                }
            }

            $total_count   = count($tables);
            $missing_count = $total_count - $existing_count;

            echo '<div class="dwco-info-section">';
            echo '<h4 class="dwco-info-section-title">' . esc_html__('Database Tables Status', 'dango-panel') . '</h4>';

            echo '<div class="dwco-db-stats">';
            echo '<div class="dwco-db-stat-card"><span class="dwco-db-stat-number dwco-text-success">' . esc_html($existing_count) . '</span><span class="dwco-db-stat-label">' . esc_html__('Existing', 'dango-panel') . '</span></div>';
            echo '<div class="dwco-db-stat-card"><span class="dwco-db-stat-number dwco-text-danger">' . esc_html($missing_count) . '</span><span class="dwco-db-stat-label">' . esc_html__('Missing', 'dango-panel') . '</span></div>';
            echo '<div class="dwco-db-stat-card"><span class="dwco-db-stat-number">' . esc_html($total_count) . '</span><span class="dwco-db-stat-label">' . esc_html__('Total', 'dango-panel') . '</span></div>';
            echo '</div>';

            if ($missing_count > 0) {
                echo '<div class="dwco-db-message dwco-db-message-warning">';
                echo '<div class="dwco-db-message-icon">';
                self::printIcon('alert');
                echo '</div>';
                echo '<div class="dwco-db-message-text"><strong>' . esc_html__('Warning: Some tables are missing', 'dango-panel') . '</strong>';
                /* translators: 1: number of missing tables, 2: total number of required tables. */
                echo '<p>' . esc_html(sprintf(__('%1$d out of %2$d required tables were not found in the database.', 'dango-panel'), $missing_count, $total_count)) . '</p></div>';
                echo '</div>';
            } else {
                echo '<div class="dwco-db-message dwco-db-message-success">';
                echo '<div class="dwco-db-message-icon">';
                self::printIcon('check');
                echo '</div>';
                /* translators: %d: number of required tables. */
                echo '<div class="dwco-db-message-text"><p>' . esc_html(sprintf(__('All %d required tables are properly created in the database.', 'dango-panel'), $total_count)) . '</p></div>';
                echo '</div>';
            }

            echo '<div class="dwco-db-table-wrapper"><table class="dwco-info-table"><thead><tr><th>' . esc_html__('Table Name', 'dango-panel') . '</th><th class="dwco-text-center">' . esc_html__('Status', 'dango-panel') . '</th></tr></thead><tbody>';
            foreach ($table_status_list as $info) {
                $row_class = $info['exists'] ? 'dwco-db-row-exists' : 'dwco-db-row-missing';
                echo '<tr class="' . esc_attr($row_class) . '">';
                echo '<td class="dwco-info-label dwco-font-mono">' . esc_html($info['name']) . '</td>';
                echo '<td class="dwco-info-value dwco-text-center">';
                if ($info['exists']) {
                    echo '<span class="dwco-db-badge dwco-db-badge-exists">';
                    self::printIcon('check');
                    echo ' ' . esc_html__('Exists', 'dango-panel') . '</span>';
                } else {
                    echo '<span class="dwco-db-badge dwco-db-badge-missing">';
                    self::printIcon('x');
                    echo ' ' . esc_html__('Missing', 'dango-panel') . '</span>';
                }
                echo '</td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
            echo '</div>';
        }

        // PHP
        echo '<div class="dwco-info-section"><h4 class="dwco-info-section-title">' . esc_html__('PHP Configuration', 'dango-panel') . '</h4><table class="dwco-info-table">';
        self::renderInfoRow(__('PHP Version', 'dango-panel'), $php_version);
        self::renderInfoRow(__('Memory Limit', 'dango-panel'), $php_memory_limit);
        self::renderInfoRow(__('Max Execution Time', 'dango-panel'), $php_max_execution_time . 's');
        self::renderInfoRow(__('Post Max Size', 'dango-panel'), $php_post_max_size);
        self::renderInfoRow(__('Upload Max Filesize', 'dango-panel'), $php_upload_max_filesize);
        echo '</table></div>';

        // WordPress
        echo '<div class="dwco-info-section"><h4 class="dwco-info-section-title">' . esc_html__('WordPress', 'dango-panel') . '</h4><table class="dwco-info-table">';
        self::renderInfoRow(__('WordPress Version', 'dango-panel'), $wp_version);
        self::renderInfoRow(__('Debug Mode', 'dango-panel'), $wp_debug);
        self::renderInfoRow(__('Language', 'dango-panel'), $wp_language);
        self::renderInfoRow(__('Multisite', 'dango-panel'), $wp_multisite);
        self::renderInfoRow(__('Timezone', 'dango-panel'), $wp_timezone);
        echo '</table></div>';

        // Theme
        echo '<div class="dwco-info-section"><h4 class="dwco-info-section-title">' . esc_html__('Theme', 'dango-panel') . '</h4><table class="dwco-info-table">';
        self::renderInfoRow(__('Theme Name', 'dango-panel'), $theme_name);
        self::renderInfoRow(__('Theme Version', 'dango-panel'), $theme_version);
        echo '</table></div>';

        // Server
        echo '<div class="dwco-info-section"><h4 class="dwco-info-section-title">' . esc_html__('Server', 'dango-panel') . '</h4><table class="dwco-info-table">';
        self::renderInfoRow(__('Server Software', 'dango-panel'), $server_software);
        self::renderInfoRow(__('MySQL Version', 'dango-panel'), $mysql_version);
        self::renderInfoRow(__('Active Plugins', 'dango-panel'), $plugins_count);
        echo '</table></div>';

        // Framework
        echo '<div class="dwco-info-section"><h4 class="dwco-info-section-title">' . esc_html__('Framework', 'dango-panel') . '</h4><table class="dwco-info-table">';
        self::renderInfoRow(__('DangoPanel Framework Version', 'dango-panel'), $framework_version);
        echo '</table></div>';

        // PHP extensions in two columns
        echo '<div class="dwco-info-section"><h4 class="dwco-info-section-title">' . esc_html__('PHP Extensions', 'dango-panel') . '</h4><table class="dwco-info-table">';
        $php_extensions = get_loaded_extensions();
        sort($php_extensions);
        $total = count($php_extensions);
        $half  = (int) ceil($total / 2);
        for ($i = 0; $i < $half; $i++) {
            echo '<tr>';
            $ext1 = $php_extensions[$i];
            echo '<td class="dwco-info-label">' . esc_html($ext1) . '</td>';
            echo '<td class="dwco-info-value">' . esc_html(phpversion($ext1) ?: __('Enabled', 'dango-panel')) . '</td>';
            $index2 = $i + $half;
            if ($index2 < $total) {
                $ext2 = $php_extensions[$index2];
                echo '<td class="dwco-info-label">' . esc_html($ext2) . '</td>';
                echo '<td class="dwco-info-value">' . esc_html(phpversion($ext2) ?: __('Enabled', 'dango-panel')) . '</td>';
            } else {
                echo '<td class="dwco-info-label"></td><td class="dwco-info-value"></td>';
            }
            echo '</tr>';
        }
        echo '</table></div>';

        echo '</div>';
        echo '</div>';
    }

    /**
     * Render a single info row.
     *
     * @param string $label
     * @param string $value
     */
    private static function renderInfoRow($label, $value)
    {
        echo '<tr>';
        echo '<td class="dwco-info-label">' . esc_html($label) . '</td>';
        echo '<td class="dwco-info-value">' . esc_html($value) . '</td>';
        echo '</tr>';
    }
}
