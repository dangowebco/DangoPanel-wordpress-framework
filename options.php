<?php
defined('ABSPATH') || exit();
/**
 * DangoPanel - Demo settings configuration.
 *
 * Renders every field type, conditional operator, and layout feature supported
 * by the framework. Serves both as a live demo and as a regression test scenario.
 *
 * @package DangoPanel
 * @version 1.0.0
 */

$dwco_settings_fields = array(

    // ---------------------------------------------------------------------
    // Basic input fields, conditional text, and date/time pickers.
    // ---------------------------------------------------------------------
    'basic_fields' => array(
        'menu' => array(
            'title' => __('Basic Fields', 'dango-panel'),
            'icon'  => 'edit',
        ),
        'fields' => array(

            array(
                'id'          => 'heading_basic',
                'type'        => 'heading',
                'title'       => __('Basic Input Fields', 'dango-panel'),
                'description' => __('This heading is for visual organization only.', 'dango-panel'),
            ),

            array(
                'id'          => 'demo_text',
                'type'        => 'text',
                'label'       => __('Text Input', 'dango-panel'),
                'placeholder' => __('Enter your text here...', 'dango-panel'),
                'default'     => 'Default text value',
                'validate'    => array('required' => true, 'message' => __('This field is required.', 'dango-panel')),
            ),

            array(
                'id'          => 'demo_number',
                'type'        => 'number',
                'label'       => __('Number Input', 'dango-panel'),
                'placeholder' => __('Enter a number...', 'dango-panel'),
                'default'     => '42',
                'min'         => 1,
                'max'         => 100,
                'step'        => 1,
            ),

            array(
                'id'          => 'demo_textarea',
                'type'        => 'textarea',
                'label'       => __('Textarea', 'dango-panel'),
                'placeholder' => __('Write your content here...', 'dango-panel'),
                'rows'        => 5,
                'default'     => "Line 1\nLine 2\nLine 3",
            ),

            array(
                'id'          => 'demo_password',
                'type'        => 'password',
                'label'       => __('Password Field', 'dango-panel'),
                'placeholder' => __('Enter password...', 'dango-panel'),
            ),

            array(
                'id'          => 'demo_range',
                'type'        => 'range',
                'label'       => __('Range Slider', 'dango-panel'),
                'min'         => 0,
                'max'         => 100,
                'step'        => 1,
                'default'     => '75',
                'unit'        => '%',
            ),

            array(
                'id'          => 'demo_switch',
                'type'        => 'switch',
                'label'       => __('Switch / Toggle', 'dango-panel'),
                'description' => __('Toggle switch. Acts as a condition trigger for the next field.', 'dango-panel'),
                'default'     => '1',
            ),

            array(
                'id'          => 'demo_conditional_text',
                'type'        => 'text',
                'label'       => __('Conditional Text (==)', 'dango-panel'),
                'description' => __('Appears only when the switch above is ON.', 'dango-panel'),
                'placeholder' => __('I appear when switch is ON...', 'dango-panel'),
                'default'     => 'Switch is ON!',
                'condition'   => array('field' => 'demo_switch', 'operator' => '==', 'value' => '1'),
            ),

            array(
                'id'          => 'demo_select',
                'type'        => 'select',
                'label'       => __('Select / Dropdown', 'dango-panel'),
                'description' => __('Changing this will conditionally show/hide fields below.', 'dango-panel'),
                'options'     => array(
                    ''        => __('--- Select ---', 'dango-panel'),
                    'option1' => __('First Option', 'dango-panel'),
                    'option2' => __('Second Option', 'dango-panel'),
                    'option3' => __('Third Option', 'dango-panel'),
                    'option4' => __('Fourth Option', 'dango-panel'),
                ),
                'default' => 'option2',
            ),

            array(
                'id'          => 'demo_conditional_textarea',
                'type'        => 'textarea',
                'label'       => __('Conditional Textarea (==)', 'dango-panel'),
                'description' => __('Appears only when "Third Option" is selected.', 'dango-panel'),
                'placeholder' => __('Write details for option 3...', 'dango-panel'),
                'rows'        => 3,
                'condition'   => array('field' => 'demo_select', 'operator' => '==', 'value' => 'option3'),
            ),

            array(
                'id'          => 'demo_conditional_number',
                'type'        => 'number',
                'label'       => __('Conditional Number (!=)', 'dango-panel'),
                'description' => __('Appears when NOT "First Option".', 'dango-panel'),
                'min'         => 1,
                'max'         => 50,
                'default'     => 10,
                'condition'   => array('field' => 'demo_select', 'operator' => '!=', 'value' => 'option1'),
            ),

            array(
                'id'          => 'demo_checkbox',
                'type'        => 'checkbox',
                'label'       => __('Checkbox Group', 'dango-panel'),
                'description' => __('Multiple selection checkboxes.', 'dango-panel'),
                'options'     => array('red' => 'Red', 'green' => 'Green', 'blue' => 'Blue', 'yellow' => 'Yellow'),
                'default'     => array('green', 'blue'),
            ),

            array(
                'id'          => 'demo_conditional_checkbox',
                'type'        => 'text',
                'label'       => __('Conditional: in operator', 'dango-panel'),
                'description' => __('Appears when "red" is selected.', 'dango-panel'),
                'condition'   => array('field' => 'demo_checkbox', 'operator' => 'in', 'value' => 'red'),
            ),

            array(
                'id'      => 'demo_radio',
                'type'    => 'radio',
                'label'   => __('Radio Buttons', 'dango-panel'),
                'options' => array('small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'),
                'default' => 'medium',
            ),

            array(
                'id'          => 'demo_conditional_radio',
                'type'        => 'text',
                'label'       => __('Conditional Size Note (==)', 'dango-panel'),
                'description' => __('Appears when "Large" is selected.', 'dango-panel'),
                'condition'   => array('field' => 'demo_radio', 'operator' => '==', 'value' => 'large'),
            ),

            array(
                'id'      => 'demo_color',
                'type'    => 'color',
                'label'   => __('Color Picker', 'dango-panel'),
                'default' => '#0071e3',
            ),

            array(
                'id'          => 'demo_date',
                'type'        => 'date',
                'label'       => __('Date Picker (Gregorian)', 'dango-panel'),
                'date_format' => 'Y/m/d',
                'calendar'    => 'gregorian',
            ),

            array(
                'id'          => 'demo_date_jalali',
                'type'        => 'date',
                'label'       => __('Date Picker (Jalali)', 'dango-panel'),
                'placeholder' => __('Select a date...', 'dango-panel'),
                'date_format' => 'Y/m/d',
                'calendar'    => 'jalali',
                'min_date'    => '1402/01/01',
                'max_date'    => '1404/12/29',
            ),

            array(
                'id'          => 'demo_date_range',
                'type'        => 'date',
                'label'       => __('Date with Range', 'dango-panel'),
                'description' => __('Only dates between 2024-01-01 and 2025-12-31.', 'dango-panel'),
                'date_format' => 'F j, Y',
                'min_date'    => '2024/01/01',
                'max_date'    => '2025/12/31',
            ),

            array(
                'id'      => 'demo_time',
                'type'    => 'time',
                'label'   => __('Time Picker', 'dango-panel'),
                'default' => '14:30',
            ),

        ),
    ),

    // ---------------------------------------------------------------------
    // Advanced field types: media, editor, code, and validations.
    // ---------------------------------------------------------------------
    'advanced_fields' => array(
        'menu' => array(
            'title' => __('Advanced Fields', 'dango-panel'),
            'icon'  => 'star',
        ),
        'fields' => array(

            array(
                'id'    => 'heading_advanced',
                'type'  => 'heading',
                'title' => __('Advanced Field Types', 'dango-panel'),
            ),

            array(
                'id'          => 'demo_icon',
                'type'        => 'icon',
                'label'       => __('Icon Picker', 'dango-panel'),
                'description' => __('Choose from the bundled Tabler SVG icon set.', 'dango-panel'),
                'default'     => 'star',
            ),

            array(
                'id'    => 'demo_image',
                'type'  => 'image',
                'label' => __('Image Upload', 'dango-panel'),
            ),

            array(
                'id'       => 'demo_gallery',
                'type'     => 'gallery',
                'label'    => __('Image Gallery', 'dango-panel'),
                'add_text' => __('Add Images', 'dango-panel'),
                'max'      => 6,
            ),

            array(
                'id'          => 'demo_multiselect',
                'type'        => 'multiselect',
                'label'       => __('Multi Select', 'dango-panel'),
                'placeholder' => __('Select categories...', 'dango-panel'),
                'options'     => array(
                    'web'    => 'Web Development',
                    'mobile' => 'Mobile Apps',
                    'design' => 'UI/UX Design',
                    'seo'    => 'SEO Optimization',
                ),
                'default' => array('web', 'design'),
            ),

            array(
                'id'    => 'demo_editor',
                'type'  => 'editor',
                'label' => __('WYSIWYG Editor', 'dango-panel'),
                'rows'  => 8,
            ),

            array(
                'id'       => 'demo_code_css',
                'type'     => 'code',
                'label'    => __('Code Editor (CSS)', 'dango-panel'),
                'language' => 'css',
                'rows'     => 10,
                'default'  => "/* Custom CSS */\nbody {\n    font-family: 'Estedad', sans-serif;\n    color: #333;\n}",
            ),

            array(
                'id'          => 'demo_code_js',
                'type'        => 'code',
                'label'       => __('Code Editor (JavaScript)', 'dango-panel'),
                'language'    => 'js',
                'rows'        => 8,
                'placeholder' => '// Your JavaScript code here...',
            ),

            array(
                'id'          => 'demo_email',
                'type'        => 'text',
                'label'       => __('Email Validation', 'dango-panel'),
                'placeholder' => 'user@example.com',
                'validate'    => array('type' => 'email', 'message' => __('Please enter a valid email.', 'dango-panel')),
            ),

            array(
                'id'          => 'demo_url',
                'type'        => 'text',
                'label'       => __('URL Validation', 'dango-panel'),
                'placeholder' => 'https://example.com',
                'validate'    => array('type' => 'url', 'message' => __('Please enter a valid URL.', 'dango-panel')),
            ),

            array(
                'id'          => 'demo_button',
                'type'        => 'button',
                'label'       => __('Action Button', 'dango-panel'),
                'button_text' => __('Clear Cache', 'dango-panel'),
                'button_type' => 'primary',
                'action'      => 'my_custom_action',
            ),

            array(
                'id'    => 'heading_new_fields',
                'type'  => 'heading',
                'title' => __('Banners, Info Boxes, and Notes', 'dango-panel'),
            ),

            array(
                'id'        => 'demo_banner',
                'type'      => 'banner',
                'image_url' => DWCO_PANEL_URL . 'assets/images/bnr-1.png',
                'link_url'  => home_url(),
                'alt'       => __('DangoPanel Banner', 'dango-panel'),
                'width'     => '970',
                'height'    => '250',
            ),

            array(
                'id'        => 'demo_conditional_banner',
                'type'      => 'banner',
                'image_url' => DWCO_PANEL_URL . 'assets/images/bnr-2.png',
                'link_url'  => home_url(),
                'alt'       => __('Conditional Banner', 'dango-panel'),
                'condition' => array('field' => 'demo_switch', 'operator' => '==', 'value' => '1'),
            ),

            array(
                'id'      => 'demo_html',
                'type'    => 'html',
                'content' => '<div style="background:linear-gradient(135deg, #0071e3, #005bb5); color:#fff; padding:20px; border-radius:14px; text-align:center; font-family:inherit;"><h3 style="margin:0 0 8px; color:#fff;">' . __('Special Offer!', 'dango-panel') . '</h3><p style="margin:0; opacity:0.9;">' . __('Get 30% off on all products this week.', 'dango-panel') . '</p></div>',
            ),

            array(
                'id'        => 'demo_conditional_html',
                'type'      => 'html',
                'content'   => '<div style="background:#fff3cd; border:1px solid #ffc107; padding:12px 16px; border-radius:8px; color:#856404;"><strong>' . __('Warning:', 'dango-panel') . '</strong> ' . __('This is a conditional HTML block.', 'dango-panel') . '</div>',
                'condition' => array('field' => 'demo_switch', 'operator' => '==', 'value' => '1'),
            ),

            array(
                'id'      => 'demo_info_with_buttons',
                'type'    => 'info',
                'style'   => 'success',
                'title'   => __('Discount Available!', 'dango-panel'),
                'content' => __('Use code <strong>DANGO50</strong> for 50% off your purchase.', 'dango-panel'),
                'buttons' => array(
                    array(
                        'text'      => __('Copy Code', 'dango-panel'),
                        'type'      => 'copy',
                        'copy_text' => 'DANGO50',
                    ),
                ),
            ),

            array(
                'id'      => 'demo_info_with_link',
                'type'    => 'info',
                'style'   => 'info',
                'title'   => __('Need Help?', 'dango-panel'),
                'content' => __('Check our documentation for detailed guides and tutorials.', 'dango-panel'),
                'buttons' => array(
                    array(
                        'text'   => __('View Docs', 'dango-panel'),
                        'type'   => 'link',
                        'url'    => 'https://dangoweb.ir/docs-category/dangopanel/',
                        'target' => '_blank',
                    ),
                ),
            ),

            array(
                'id'      => 'demo_info_with_both_buttons',
                'type'    => 'info',
                'style'   => 'warning',
                'title'   => __('Important Update', 'dango-panel'),
                'content' => __('A new version is available. Update now to get the latest features.', 'dango-panel'),
                'buttons' => array(
                    array(
                        'text'   => __('Update Now', 'dango-panel'),
                        'type'   => 'link',
                        'url'    => '#',
                    ),
                    array(
                        'text'      => __('Copy Changelog URL', 'dango-panel'),
                        'type'      => 'copy',
                        'copy_text' => home_url(),
                    ),
                ),
            ),

            array(
                'id'          => 'demo_text_with_note',
                'type'        => 'text',
                'label'       => __('Text with Note', 'dango-panel'),
                'description' => __('This field has a note below it.', 'dango-panel'),
                'placeholder' => __('Enter value...', 'dango-panel'),
                'note'        => array(
                    'text'  => __('<strong>Tip:</strong> Use English letters and hyphens only.', 'dango-panel'),
                    'style' => 'info',
                ),
            ),

            array(
                'id'          => 'demo_text_with_warning_note',
                'type'        => 'text',
                'label'       => __('Text with Warning Note', 'dango-panel'),
                'description' => __('This field has a warning note.', 'dango-panel'),
                'note'        => array(
                    'text'  => __('<strong>Warning:</strong> Changing this value may break your site.', 'dango-panel'),
                    'style' => 'warning',
                ),
            ),

            array(
                'id'          => 'demo_text_with_error_note',
                'type'        => 'text',
                'label'       => __('Text with Error Note', 'dango-panel'),
                'description' => __('This field has an error note.', 'dango-panel'),
                'note'        => array(
                    'text'  => __('<strong>Attention:</strong> This action is irreversible.', 'dango-panel'),
                    'style' => 'error',
                ),
            ),

            array(
                'id'          => 'demo_text_with_success_note',
                'type'        => 'text',
                'label'       => __('Text with Success Note', 'dango-panel'),
                'description' => __('This field has a success note.', 'dango-panel'),
                'note'        => array(
                    'text'  => __('<strong>Great!</strong> Everything is configured correctly.', 'dango-panel'),
                    'style' => 'success',
                ),
            ),

        ),
    ),

    // ---------------------------------------------------------------------
    // Conditional logic demo: every supported operator and AND/OR rules.
    // ---------------------------------------------------------------------
    'conditional_demo' => array(
        'menu' => array(
            'title' => __('Conditional Logic', 'dango-panel'),
            'icon'  => 'zap',
        ),
        'fields' => array(

            array(
                'id'    => 'heading_conditional',
                'type'  => 'heading',
                'title' => __('All Conditional Operators', 'dango-panel'),
            ),

            array(
                'id'      => 'cond_master_switch',
                'type'    => 'switch',
                'label'   => __('Master Switch', 'dango-panel'),
                'default' => '0',
            ),
            array(
                'id'        => 'cond_equals',
                'type'      => 'text',
                'label'     => __('Operator: ==', 'dango-panel'),
                'condition' => array('field' => 'cond_master_switch', 'operator' => '==', 'value' => '1'),
            ),
            array(
                'id'        => 'cond_not_equals',
                'type'      => 'text',
                'label'     => __('Operator: !=', 'dango-panel'),
                'condition' => array('field' => 'cond_master_switch', 'operator' => '!=', 'value' => '1'),
            ),
            array(
                'id'          => 'cond_source_text',
                'type'        => 'text',
                'label'       => __('Source Text', 'dango-panel'),
                'placeholder' => __('Type something...', 'dango-panel'),
            ),
            array(
                'id'        => 'cond_empty',
                'type'      => 'text',
                'label'     => __('Operator: empty', 'dango-panel'),
                'condition' => array('field' => 'cond_source_text', 'operator' => 'empty', 'value' => ''),
            ),
            array(
                'id'        => 'cond_not_empty',
                'type'      => 'textarea',
                'label'     => __('Operator: not_empty', 'dango-panel'),
                'rows'      => 3,
                'condition' => array('field' => 'cond_source_text', 'operator' => 'not_empty', 'value' => ''),
            ),
            array(
                'id'      => 'cond_source_select',
                'type'    => 'select',
                'label'   => __('Layout Type', 'dango-panel'),
                'options' => array('grid' => 'Grid', 'list' => 'List', 'masonry' => 'Masonry'),
                'default' => 'grid',
            ),
            array(
                'id'        => 'cond_grid_columns',
                'type'      => 'number',
                'label'     => __('Grid Columns', 'dango-panel'),
                'min'       => 1,
                'max'       => 6,
                'default'   => 3,
                'condition' => array('field' => 'cond_source_select', 'operator' => '==', 'value' => 'grid'),
            ),
            array(
                'id'        => 'cond_greater_than',
                'type'      => 'number',
                'label'     => __('> operator', 'dango-panel'),
                'condition' => array('field' => 'cond_grid_columns', 'operator' => '>', 'value' => '2'),
            ),
            array(
                'id'        => 'cond_less_equal',
                'type'      => 'text',
                'label'     => __('<= operator', 'dango-panel'),
                'condition' => array('field' => 'cond_grid_columns', 'operator' => '<=', 'value' => '2'),
            ),
            array(
                'id'        => 'cond_list_style',
                'type'      => 'radio',
                'label'     => __('List Style', 'dango-panel'),
                'options'   => array('compact' => 'Compact', 'spacious' => 'Spacious'),
                'default'   => 'spacious',
                'condition' => array('field' => 'cond_source_select', 'operator' => '==', 'value' => 'list'),
            ),
            array(
                'id'        => 'cond_masonry_gap',
                'type'      => 'range',
                'label'     => __('Masonry Gap', 'dango-panel'),
                'min'       => 0,
                'max'       => 50,
                'unit'      => 'px',
                'condition' => array('field' => 'cond_source_select', 'operator' => '==', 'value' => 'masonry'),
            ),
            array(
                'id'      => 'cond_source_checkbox',
                'type'    => 'checkbox',
                'label'   => __('Features', 'dango-panel'),
                'options' => array('dark_mode' => 'Dark Mode', 'animations' => 'Animations'),
                'default' => array('dark_mode'),
            ),
            array(
                'id'        => 'cond_contains',
                'type'      => 'color',
                'label'     => __('contains operator', 'dango-panel'),
                'condition' => array('field' => 'cond_source_checkbox', 'operator' => 'contains', 'value' => 'dark_mode'),
            ),
            array(
                'id'        => 'cond_in',
                'type'      => 'switch',
                'label'     => __('in operator', 'dango-panel'),
                'condition' => array('field' => 'cond_source_checkbox', 'operator' => 'in', 'value' => 'animations'),
            ),

            array(
                'id'          => 'heading_multi_conditions',
                'type'        => 'heading',
                'title'       => __('Multiple Conditions (AND/OR)', 'dango-panel'),
                'description' => __('This field appears only when Master Switch is ON AND Layout Type is Grid.', 'dango-panel'),
                'condition'   => array(
                    'logic' => 'AND',
                    'rules' => array(
                        array('field' => 'cond_master_switch', 'operator' => '==', 'value' => '1'),
                        array('field' => 'cond_source_select', 'operator' => '==', 'value' => 'grid'),
                    ),
                ),
            ),
            array(
                'id'          => 'cond_multi_and',
                'type'        => 'text',
                'label'       => __('AND Condition', 'dango-panel'),
                'description' => __('Visible when Master Switch ON AND Grid selected.', 'dango-panel'),
                'condition'   => array(
                    'logic' => 'AND',
                    'rules' => array(
                        array('field' => 'cond_master_switch', 'operator' => '==', 'value' => '1'),
                        array('field' => 'cond_source_select', 'operator' => '==', 'value' => 'grid'),
                    ),
                ),
            ),
            array(
                'id'          => 'cond_multi_or',
                'type'        => 'text',
                'label'       => __('OR Condition', 'dango-panel'),
                'description' => __('Visible when Layout is List OR Masonry.', 'dango-panel'),
                'condition'   => array(
                    'logic' => 'OR',
                    'rules' => array(
                        array('field' => 'cond_source_select', 'operator' => '==', 'value' => 'list'),
                        array('field' => 'cond_source_select', 'operator' => '==', 'value' => 'masonry'),
                    ),
                ),
            ),

        ),
    ),

    // ---------------------------------------------------------------------
    // Repeater and nested repeater demos.
    // ---------------------------------------------------------------------
    'repeater_demo' => array(
        'menu' => array(
            'title' => __('Repeater Fields', 'dango-panel'),
            'icon'  => 'list',
        ),
        'fields' => array(

            array(
                'id'    => 'heading_repeater',
                'type'  => 'heading',
                'title' => __('Repeater with Conditional Logic', 'dango-panel'),
            ),

            array(
                'id'       => 'demo_repeater',
                'type'     => 'repeater',
                'label'    => __('Team Members', 'dango-panel'),
                'add_text' => __('Add Member', 'dango-panel'),
                'min'      => 0,
                'max'      => 10,
                'fields'   => array(
                    array('id' => 'name', 'type' => 'text', 'label' => __('Name', 'dango-panel'), 'live_title' => true),
                    array('id' => 'role', 'type' => 'select', 'label' => __('Role', 'dango-panel'), 'options' => array('' => __('--- Select ---', 'dango-panel'), 'developer' => 'Developer', 'designer' => 'Designer', 'manager' => 'Manager'), 'default' => 'developer'),
                    array('id' => 'github_url', 'type' => 'text', 'label' => __('GitHub URL (conditional)', 'dango-panel'), 'condition' => array('field' => 'role', 'operator' => '==', 'value' => 'developer')),
                    array('id' => 'dribbble_url', 'type' => 'text', 'label' => __('Dribbble URL (conditional)', 'dango-panel'), 'condition' => array('field' => 'role', 'operator' => '==', 'value' => 'designer')),
                    array('id' => 'active', 'type' => 'switch', 'label' => __('Active', 'dango-panel'), 'default' => '1'),
                    array('id' => 'avatar', 'type' => 'image', 'label' => __('Avatar', 'dango-panel')),
                    array('id' => 'theme_color', 'type' => 'color', 'label' => __('Theme Color', 'dango-panel'), 'default' => '#0071e3'),
                    array('id' => 'social_icon', 'type' => 'icon', 'label' => __('Social Icon', 'dango-panel'), 'default' => 'user'),
                    array('id' => 'bio', 'type' => 'textarea', 'label' => __('Bio', 'dango-panel'), 'rows' => 2),
                    array('id' => 'note_field', 'type' => 'text', 'label' => __('Field with Note', 'dango-panel'), 'note' => array('text' => __('<strong>Tip:</strong> This is a note inside repeater.', 'dango-panel'), 'style' => 'info')),
                ),
            ),

            array(
                'id'          => 'heading_nested',
                'type'        => 'heading',
                'title'       => __('Nested Repeater', 'dango-panel'),
                'description' => __('Repeater inside repeater.', 'dango-panel'),
            ),

            array(
                'id'       => 'demo_nested_repeater',
                'type'     => 'repeater',
                'label'    => __('Main Menu', 'dango-panel'),
                'add_text' => __('Add Menu Item', 'dango-panel'),
                'max'      => 10,
                'fields'   => array(
                    array('id' => 'menu_title', 'type' => 'text', 'label' => __('Menu Title', 'dango-panel'), 'live_title' => true),
                    array('id' => 'menu_icon', 'type' => 'icon', 'label' => __('Menu Icon', 'dango-panel'), 'default' => 'circle'),
                    array(
                        'id'       => 'sub_items',
                        'type'     => 'repeater',
                        'label'    => __('Sub Menu Items', 'dango-panel'),
                        'add_text' => __('Add Sub Item', 'dango-panel'),
                        'max'      => 5,
                        'fields'   => array(
                            array('id' => 'sub_title', 'type' => 'text', 'label' => __('Sub Title', 'dango-panel'), 'live_title' => true),
                            array('id' => 'sub_url', 'type' => 'text', 'label' => __('Sub URL', 'dango-panel'), 'placeholder' => 'https://example.com'),
                            array('id' => 'sub_icon', 'type' => 'icon', 'label' => __('Sub Icon', 'dango-panel'), 'default' => 'link'),
                        ),
                    ),
                ),
            ),

        ),
    ),

    // ---------------------------------------------------------------------
    // Nested menu (sub_menu) demo.
    // ---------------------------------------------------------------------
    'social_media' => array(
        'menu' => array(
            'title' => __('Social Media', 'dango-panel'),
            'icon'  => 'share',
        ),
        'sub_menu' => array(
            'facebook' => array(
                'menu'   => array('title' => __('Facebook', 'dango-panel'), 'icon' => 'brand-facebook'),
                'fields' => array(
                    array('id' => 'facebook_url', 'type' => 'text', 'label' => __('Facebook URL', 'dango-panel'), 'placeholder' => 'https://facebook.com/...'),
                    array('id' => 'facebook_enabled', 'type' => 'switch', 'label' => __('Show Facebook', 'dango-panel'), 'default' => '1'),
                ),
            ),
            'twitter' => array(
                'menu'   => array('title' => __('Twitter', 'dango-panel'), 'icon' => 'brand-twitter'),
                'fields' => array(
                    array('id' => 'twitter_url', 'type' => 'text', 'label' => __('Twitter URL', 'dango-panel')),
                ),
            ),
            'instagram' => array(
                'menu'   => array('title' => __('Instagram', 'dango-panel'), 'icon' => 'brand-instagram'),
                'fields' => array(
                    array('id' => 'instagram_url', 'type' => 'text', 'label' => __('Instagram URL', 'dango-panel')),
                ),
            ),
            'telegram' => array(
                'menu'   => array('title' => __('Telegram', 'dango-panel'), 'icon' => 'brand-telegram'),
                'fields' => array(
                    array('id' => 'telegram_url', 'type' => 'text', 'label' => __('Telegram URL', 'dango-panel')),
                ),
            ),
            'youtube' => array(
                'menu'   => array('title' => __('YouTube', 'dango-panel'), 'icon' => 'brand-youtube'),
                'fields' => array(
                    array('id' => 'youtube_url', 'type' => 'text', 'label' => __('YouTube URL', 'dango-panel')),
                ),
            ),
        ),
    ),

    // ---------------------------------------------------------------------
    // System information panel with database table checks.
    // ---------------------------------------------------------------------
    'system_info' => array(
        'menu' => array(
            'title' => __('System Info', 'dango-panel'),
            'icon'  => 'info',
        ),
        'fields' => array(
            array(
                'id'      => 'info_system',
                'type'    => 'info',
                'style'   => 'info',
                'title'   => __('System Information', 'dango-panel'),
                'content' => __('Server, PHP, WordPress, active extensions, and database tables details.', 'dango-panel'),
            ),

            array(
                'id'     => 'demo_system_info',
                'type'   => 'system_info',
                'label'  => __('Full System Report', 'dango-panel'),
                'tables' => array(
                    'users',
                    'usermeta',
                    'posts',
                    'postmeta',
                    'options',
                    'comments',
                    'commentmeta',
                    'terms',
                    'termmeta',
                    'term_relationships',
                    'term_taxonomy',
                    'links',
                ),
            ),
        ),
    ),

    // ---------------------------------------------------------------------
    // Content page loaded from contents/ directory.
    // ---------------------------------------------------------------------
    'content_file_demo' => array(
        'menu'         => array(
            'title' => __('Content File Demo', 'dango-panel'),
            'icon'  => 'file',
        ),
        'content_file' => 'demo-content.php',
    ),

);
