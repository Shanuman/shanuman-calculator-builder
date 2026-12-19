<?php

if (!defined('ABSPATH')) {
    exit;
}

class SHANCB_CPT {

    const POST_TYPE = 'shancb_calculator';
    const META_KEY  = '_shancb_config';

    public static function init() {
        add_action('init', array(__CLASS__, 'register_post_type'));
        add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));
        add_action('save_post_' . self::POST_TYPE, array(__CLASS__, 'save_meta_box'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_assets'));
        add_filter('manage_' . self::POST_TYPE . '_posts_columns', array(__CLASS__, 'add_shortcode_column'));
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', array(__CLASS__, 'render_shortcode_column'), 10, 2);
    }

    public static function register_post_type() {
        register_post_type(self::POST_TYPE, array(
            'labels' => array(
                'name'          => __('Calculators', 'shanuman-calculator-builder'),
                'singular_name' => __('Calculator', 'shanuman-calculator-builder'),
                'add_new_item'  => __('Add New Calculator', 'shanuman-calculator-builder'),
                'edit_item'     => __('Edit Calculator', 'shanuman-calculator-builder'),
                'new_item'      => __('New Calculator', 'shanuman-calculator-builder'),
                'view_item'     => __('View Calculator', 'shanuman-calculator-builder'),
                'search_items'  => __('Search Calculators', 'shanuman-calculator-builder'),
                'not_found'     => __('No calculators found.', 'shanuman-calculator-builder'),
                'menu_name'     => __('Calculator Builder', 'shanuman-calculator-builder'),
            ),
            'public'          => false,
            'show_ui'         => true,
            'show_in_menu'    => true,
            'menu_icon'       => 'dashicons-calculator',
            'supports'        => array('title'),
            'capability_type' => 'post',
        ));
    }

    public static function enqueue_admin_assets($hook) {
        if ($hook !== 'post.php' && $hook !== 'post-new.php' && $hook !== 'edit.php') {
            return;
        }
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== self::POST_TYPE) {
            return;
        }

        $css_ver = file_exists(SHANCB_PATH . 'assets/css/admin-builder.css') ? (string) filemtime(SHANCB_PATH . 'assets/css/admin-builder.css') : SHANCB_VERSION;
        $js_ver  = file_exists(SHANCB_PATH . 'assets/js/admin-builder.js') ? (string) filemtime(SHANCB_PATH . 'assets/js/admin-builder.js') : SHANCB_VERSION;

        wp_enqueue_style(
            'shancb-admin-builder',
            SHANCB_URL . 'assets/css/admin-builder.css',
            array(),
            $css_ver
        );

        wp_enqueue_script(
            'shancb-admin-builder',
            SHANCB_URL . 'assets/js/admin-builder.js',
            array(),
            $js_ver,
            true
        );
    }

    public static function add_shortcode_column($columns) {
        $new = array();
        foreach ($columns as $key => $label) {
            $new[$key] = $label;
            if ($key === 'title') {
                $new['shancb_shortcode'] = __('Shortcode', 'shanuman-calculator-builder');
            }
        }
        return $new;
    }

    public static function get_shortcode_string($post_id, $show_title = null) {
        $post_id = intval($post_id);
        if ($show_title === null) {
            $config     = self::get_config($post_id);
            $show_title = !empty($config['controls']['show_title']);
        }
        return $show_title
            ? '[shanuman_calculator id="' . $post_id . '" show_title="true"]'
            : '[shanuman_calculator id="' . $post_id . '"]';
    }

    public static function render_shortcode_column($column, $post_id) {
        if ($column === 'shancb_shortcode') {
            $code = self::get_shortcode_string($post_id);
            echo '<code class="shancb-shortcode-chip" title="' . esc_attr__('Click to copy shortcode', 'shanuman-calculator-builder') . '" data-shancb-code="' . esc_attr($code) . '">' . esc_html($code) . '</code>';
        }
    }

    public static function get_default_config() {
        return array(
            'inputs_heading'  => 'Dimensions',
            'outputs_heading' => 'Results',
            'inputs'          => array(
                array('type' => 'field', 'key' => 'length', 'label' => 'Length', 'unit' => 'cm', 'default' => '0'),
                array('type' => 'field', 'key' => 'width',  'label' => 'Width',  'unit' => 'cm', 'default' => '0'),
                array('type' => 'field', 'key' => 'height', 'label' => 'Height', 'unit' => 'cm', 'default' => '0'),
            ),
            'outputs' => array(
                array('type' => 'output', 'key' => 'volume', 'label' => 'Volume (litres)', 'formula' => '(length * width * height) / 1000', 'url' => '', 'decimals' => 2),
            ),
            'controls' => array(
                'show_title'   => false,
                'show_reset'   => false,
                'reset_label'  => 'Reset',
                'show_update'  => false,
                'update_label' => 'Calculate',
            ),
            'style' => array(
                'bg_color'       => '#ffffff',
                'accent_color'   => '#0f766e',
                'heading_color'  => '#115e59',
                'max_width'      => '720',
                'max_width_unit' => 'px',
            ),
        );
    }

    public static function get_config($post_id) {
        $saved    = get_post_meta($post_id, self::META_KEY, true);
        $defaults = self::get_default_config();
        if (!is_array($saved)) {
            return $defaults;
        }
        return array(
            'inputs_heading'  => isset($saved['inputs_heading']) ? $saved['inputs_heading'] : $defaults['inputs_heading'],
            'outputs_heading' => isset($saved['outputs_heading']) ? $saved['outputs_heading'] : $defaults['outputs_heading'],
            'inputs'          => !empty($saved['inputs']) && is_array($saved['inputs']) ? $saved['inputs'] : $defaults['inputs'],
            'outputs'         => !empty($saved['outputs']) && is_array($saved['outputs']) ? $saved['outputs'] : $defaults['outputs'],
            'controls'        => array_merge($defaults['controls'], isset($saved['controls']) && is_array($saved['controls']) ? $saved['controls'] : array()),
            'style'           => array_merge($defaults['style'], isset($saved['style']) && is_array($saved['style']) ? $saved['style'] : array()),
        );
    }

    public static function add_meta_boxes() {
        add_meta_box(
            'shancb_builder_box',
            __('Calculator Configuration', 'shanuman-calculator-builder'),
            array(__CLASS__, 'render_builder_meta_box'),
            self::POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'shancb_shortcode_box',
            __('Embed Shortcode', 'shanuman-calculator-builder'),
            array(__CLASS__, 'render_shortcode_meta_box'),
            self::POST_TYPE,
            'side',
            'high'
        );
    }

    public static function render_shortcode_meta_box($post) {
        if ($post->post_status === 'auto-draft') {
            echo '<p>' . esc_html__('Save or publish this calculator to generate its shortcode.', 'shanuman-calculator-builder') . '</p>';
            return;
        }
        $code = self::get_shortcode_string($post->ID);
        echo '<p>' . esc_html__('Copy and paste this shortcode into any page, post, or Divi module:', 'shanuman-calculator-builder') . '</p>';
        echo '<input type="text" id="shancb-embed-shortcode-input" readonly class="widefat" data-post-id="' . (int) $post->ID . '" value="' . esc_attr($code) . '">';
        echo '<p class="shancb-shortcode-btn-wrap"><button type="button" id="shancb-copy-shortcode-btn" class="button button-secondary shancb-full-btn">' . esc_html__('Copy Shortcode', 'shanuman-calculator-builder') . '</button></p>';
        echo '<p class="description shancb-shortcode-help">' . esc_html__('Updates automatically when you toggle "Show Calculator Title" under Buttons & Controls.', 'shanuman-calculator-builder') . '</p>';
    }

    public static function render_builder_meta_box($post) {
        wp_nonce_field('shancb_save_config', 'shancb_nonce');
        $config   = self::get_config($post->ID);
        $controls = $config['controls'];
        $style    = $config['style'];
        $ver_text = defined('SHANCB_PRO_VERSION') ? 'Core v' . SHANCB_VERSION . ' + Pro Active' : 'Core v' . SHANCB_VERSION;
        ?>
        <div class="shancb-admin-header shancb-mt-0">
            <div class="shancb-admin-header-brand">
                <span class="shancb-admin-header-icon dashicons dashicons-calculator" aria-hidden="true"></span>
                <div>
                    <h2><?php esc_html_e('Shanuman Calculator Builder', 'shanuman-calculator-builder'); ?></h2>
                    <p><?php esc_html_e('Configure inputs, formulas, section headings, controls, and theme styling—zero jQuery.', 'shanuman-calculator-builder'); ?></p>
                </div>
            </div>
            <span class="shancb-version-pill">
                <span class="shancb-version-dot"></span>
                <?php echo esc_html($ver_text); ?>
            </span>
        </div>

        <div class="shancb-section-card">
            <h3><?php esc_html_e('1. Input Fields & Section Headings', 'shanuman-calculator-builder'); ?></h3>
            <p>
                <label for="shancb_inputs_heading"><strong><?php esc_html_e('Top Inputs Heading:', 'shanuman-calculator-builder'); ?></strong></label><br>
                <input type="text" id="shancb_inputs_heading" name="shancb_inputs_heading" value="<?php echo esc_attr($config['inputs_heading']); ?>" class="regular-text">
            </p>
            <table class="widefat striped shancb-table" id="shancb-inputs-table">
                <thead>
                    <tr>
                        <th class="shancb-col-w12"><?php esc_html_e('Type', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w16"><?php esc_html_e('Variable Key', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w30"><?php esc_html_e('Label / Heading Text', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w14"><?php esc_html_e('Unit', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w14"><?php esc_html_e('Default', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-act90"><?php esc_html_e('Action', 'shanuman-calculator-builder'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($config['inputs'] as $input) :
                        $row_type = isset($input['type']) && $input['type'] === 'heading' ? 'heading' : 'field';
                        ?>
                        <tr class="<?php echo $row_type === 'heading' ? 'shancb-heading-row' : ''; ?>">
                            <td>
                                <input type="hidden" name="shancb_in_type[]" value="<?php echo esc_attr($row_type); ?>">
                                <strong><?php echo $row_type === 'heading' ? esc_html__('Heading', 'shanuman-calculator-builder') : esc_html__('Input', 'shanuman-calculator-builder'); ?></strong>
                            </td>
                            <?php if ($row_type === 'heading') : ?>
                                <td colspan="4">
                                    <input type="hidden" name="shancb_in_key[]" value="">
                                    <input type="text" name="shancb_in_label[]" value="<?php echo esc_attr($input['label']); ?>" placeholder="<?php esc_attr_e('Section heading text...', 'shanuman-calculator-builder'); ?>" required>
                                    <input type="hidden" name="shancb_in_unit[]" value="">
                                    <input type="hidden" name="shancb_in_default[]" value="0">
                                </td>
                            <?php else : ?>
                                <td><input type="text" name="shancb_in_key[]" value="<?php echo esc_attr($input['key']); ?>" placeholder="e.g. length" required></td>
                                <td><input type="text" name="shancb_in_label[]" value="<?php echo esc_attr($input['label']); ?>" placeholder="e.g. Length" required></td>
                                <td><input type="text" name="shancb_in_unit[]" value="<?php echo esc_attr($input['unit']); ?>" placeholder="cm"></td>
                                <td><input type="number" step="any" name="shancb_in_default[]" value="<?php echo esc_attr($input['default']); ?>"></td>
                            <?php endif; ?>
                            <td><button type="button" class="button shancb-remove-row"><?php esc_html_e('Remove', 'shanuman-calculator-builder'); ?></button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="shancb-btn-row">
                <button type="button" class="button shancb-add-input"><?php esc_html_e('+ Add Input Field', 'shanuman-calculator-builder'); ?></button>
                <button type="button" class="button shancb-add-input-heading"><?php esc_html_e('+ Add Section Heading', 'shanuman-calculator-builder'); ?></button>
            </div>
        </div>

        <div class="shancb-section-card">
            <h3><?php esc_html_e('2. Formulas, Output Rows & Section Headings', 'shanuman-calculator-builder'); ?></h3>
            <p class="description"><?php esc_html_e('Reference any Input Key or earlier Output Key. Supported: + - * / ^ ( ) and round(), ceil(), floor(), min(), max(), abs(), pow(), sqrt().', 'shanuman-calculator-builder'); ?></p>
            <p>
                <label for="shancb_outputs_heading"><strong><?php esc_html_e('Top Outputs Heading:', 'shanuman-calculator-builder'); ?></strong></label><br>
                <input type="text" id="shancb_outputs_heading" name="shancb_outputs_heading" value="<?php echo esc_attr($config['outputs_heading']); ?>" class="regular-text">
            </p>
            <table class="widefat striped shancb-table" id="shancb-outputs-table">
                <thead>
                    <tr>
                        <th class="shancb-col-w10"><?php esc_html_e('Type', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w13"><?php esc_html_e('Key', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w20"><?php esc_html_e('Label / Heading', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w25"><?php esc_html_e('Formula', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w16"><?php esc_html_e('Optional Link URL', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-w8"><?php esc_html_e('Decimals', 'shanuman-calculator-builder'); ?></th>
                        <th class="shancb-col-act80"><?php esc_html_e('Action', 'shanuman-calculator-builder'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($config['outputs'] as $out) :
                        $row_type = isset($out['type']) && $out['type'] === 'heading' ? 'heading' : 'output';
                        ?>
                        <tr class="<?php echo $row_type === 'heading' ? 'shancb-heading-row' : ''; ?>">
                            <td>
                                <input type="hidden" name="shancb_out_type[]" value="<?php echo esc_attr($row_type); ?>">
                                <strong><?php echo $row_type === 'heading' ? esc_html__('Heading', 'shanuman-calculator-builder') : esc_html__('Output', 'shanuman-calculator-builder'); ?></strong>
                            </td>
                            <?php if ($row_type === 'heading') : ?>
                                <td colspan="5">
                                    <input type="hidden" name="shancb_out_key[]" value="">
                                    <input type="text" name="shancb_out_label[]" value="<?php echo esc_attr($out['label']); ?>" placeholder="<?php esc_attr_e('Section heading text...', 'shanuman-calculator-builder'); ?>" required>
                                    <input type="hidden" name="shancb_out_formula[]" value="">
                                    <input type="hidden" name="shancb_out_url[]" value="">
                                    <input type="hidden" name="shancb_out_decimals[]" value="0">
                                </td>
                            <?php else : ?>
                                <td><input type="text" name="shancb_out_key[]" value="<?php echo esc_attr($out['key']); ?>" placeholder="e.g. volume" required></td>
                                <td><input type="text" name="shancb_out_label[]" value="<?php echo esc_attr($out['label']); ?>" placeholder="e.g. Volume (L)" required></td>
                                <td><input type="text" name="shancb_out_formula[]" value="<?php echo esc_attr($out['formula']); ?>" placeholder="(length * width * height) / 1000" required></td>
                                <td><input type="url" name="shancb_out_url[]" value="<?php echo esc_attr($out['url']); ?>" placeholder="https://..."></td>
                                <td><input type="number" min="0" max="6" name="shancb_out_decimals[]" value="<?php echo esc_attr($out['decimals']); ?>"></td>
                            <?php endif; ?>
                            <td><button type="button" class="button shancb-remove-row"><?php esc_html_e('Remove', 'shanuman-calculator-builder'); ?></button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="shancb-btn-row">
                <button type="button" class="button shancb-add-output"><?php esc_html_e('+ Add Output Row', 'shanuman-calculator-builder'); ?></button>
                <button type="button" class="button shancb-add-output-heading"><?php esc_html_e('+ Add Section Heading', 'shanuman-calculator-builder'); ?></button>
            </div>
        </div>

        <div class="shancb-section-card">
            <h3><?php esc_html_e('3. Buttons & Controls', 'shanuman-calculator-builder'); ?></h3>
            <div class="shancb-control-card shancb-mb-14">
                <label for="shancb_show_title">
                    <input type="checkbox" id="shancb_show_title" name="shancb_show_title" value="1" <?php checked(!empty($controls['show_title'])); ?>>
                    <strong><?php esc_html_e('Show Calculator Title', 'shanuman-calculator-builder'); ?></strong>
                </label>
                <p class="description shancb-mt-6">
                    <?php esc_html_e('Displays the calculator title above the form and includes show_title="true" in the copyable shortcode.', 'shanuman-calculator-builder'); ?>
                </p>
            </div>
            <div class="shancb-controls-grid">
                <div class="shancb-control-card">
                    <label>
                        <input type="checkbox" name="shancb_show_update" value="1" <?php checked(!empty($controls['show_update'])); ?>>
                        <strong><?php esc_html_e('Show Update / Calculate Button', 'shanuman-calculator-builder'); ?></strong>
                    </label>
                    <p class="shancb-mt-8">
                        <label for="shancb_update_label"><?php esc_html_e('Button Label:', 'shanuman-calculator-builder'); ?></label>
                        <input type="text" id="shancb_update_label" name="shancb_update_label" value="<?php echo esc_attr($controls['update_label']); ?>" class="regular-text shancb-full-input">
                    </p>
                </div>
                <div class="shancb-control-card">
                    <label>
                        <input type="checkbox" name="shancb_show_reset" value="1" <?php checked(!empty($controls['show_reset'])); ?>>
                        <strong><?php esc_html_e('Show Reset Button', 'shanuman-calculator-builder'); ?></strong>
                    </label>
                    <p class="shancb-mt-8">
                        <label for="shancb_reset_label"><?php esc_html_e('Button Label:', 'shanuman-calculator-builder'); ?></label>
                        <input type="text" id="shancb_reset_label" name="shancb_reset_label" value="<?php echo esc_attr($controls['reset_label']); ?>" class="regular-text shancb-full-input">
                    </p>
                </div>
            </div>
        </div>

        <div class="shancb-section-card">
            <h3><?php esc_html_e('4. Styling', 'shanuman-calculator-builder'); ?></h3>
            <div class="shancb-style-grid">
                <div class="shancb-style-tile">
                    <label for="shancb_bg_color"><?php esc_html_e('Card Background', 'shanuman-calculator-builder'); ?></label>
                    <input type="color" id="shancb_bg_color" name="shancb_bg_color" value="<?php echo esc_attr($style['bg_color']); ?>">
                </div>
                <div class="shancb-style-tile">
                    <label for="shancb_heading_color"><?php esc_html_e('Heading & Label Color', 'shanuman-calculator-builder'); ?></label>
                    <input type="color" id="shancb_heading_color" name="shancb_heading_color" value="<?php echo esc_attr($style['heading_color']); ?>">
                </div>
                <div class="shancb-style-tile">
                    <label for="shancb_accent_color"><?php esc_html_e('Accent & Link Color', 'shanuman-calculator-builder'); ?></label>
                    <input type="color" id="shancb_accent_color" name="shancb_accent_color" value="<?php echo esc_attr($style['accent_color']); ?>">
                </div>
                <div class="shancb-style-tile">
                    <label for="shancb_max_width"><?php esc_html_e('Max Width', 'shanuman-calculator-builder'); ?></label>
                    <div class="shancb-width-row">
                        <input type="number" id="shancb_max_width" name="shancb_max_width" min="10" max="2000" value="<?php echo esc_attr($style['max_width']); ?>" class="small-text shancb-width-input">
                        <select name="shancb_max_width_unit" id="shancb_max_width_unit">
                            <option value="px" <?php selected($style['max_width_unit'], 'px'); ?>>px</option>
                            <option value="%" <?php selected($style['max_width_unit'], '%'); ?>>%</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <?php
        do_action('shancb_after_builder_meta_box', $post, $config);
    }

    public static function save_meta_box($post_id) {
        if (!isset($_POST['shancb_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['shancb_nonce'])), 'shancb_save_config')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $inputs = array();
        if (!empty($_POST['shancb_in_label']) && is_array($_POST['shancb_in_label'])) {
            $types    = isset($_POST['shancb_in_type']) && is_array($_POST['shancb_in_type']) ? array_map('sanitize_text_field', wp_unslash($_POST['shancb_in_type'])) : array();
            $keys     = isset($_POST['shancb_in_key']) && is_array($_POST['shancb_in_key']) ? array_map('sanitize_text_field', wp_unslash($_POST['shancb_in_key'])) : array();
            $labels   = array_map('sanitize_text_field', wp_unslash($_POST['shancb_in_label']));
            $units    = isset($_POST['shancb_in_unit']) && is_array($_POST['shancb_in_unit']) ? array_map('sanitize_text_field', wp_unslash($_POST['shancb_in_unit'])) : array();
            $defaults = isset($_POST['shancb_in_default']) && is_array($_POST['shancb_in_default']) ? array_map('sanitize_text_field', wp_unslash($_POST['shancb_in_default'])) : array();

            foreach ($labels as $i => $raw_label) {
                $type  = (isset($types[$i]) && $types[$i] === 'heading') ? 'heading' : 'field';
                $label = sanitize_text_field($raw_label);
                if ($label === '') {
                    continue;
                }

                if ($type === 'heading') {
                    $inputs[] = array('type' => 'heading', 'key' => '', 'label' => $label, 'unit' => '', 'default' => '0');
                } else {
                    $key = preg_replace('/[^a-zA-Z0-9_]/', '', sanitize_text_field(isset($keys[$i]) ? $keys[$i] : ''));
                    if ($key !== '') {
                        $raw_default = isset($defaults[$i]) ? $defaults[$i] : '';
                        $inputs[]    = array(
                            'type'    => 'field',
                            'key'     => $key,
                            'label'   => $label,
                            'unit'    => sanitize_text_field(isset($units[$i]) ? $units[$i] : ''),
                            'default' => is_numeric($raw_default) ? (string) floatval($raw_default) : '0',
                        );
                    }
                }
            }
        }

        $outputs = array();
        if (!empty($_POST['shancb_out_label']) && is_array($_POST['shancb_out_label'])) {
            $types    = isset($_POST['shancb_out_type']) && is_array($_POST['shancb_out_type']) ? array_map('sanitize_text_field', wp_unslash($_POST['shancb_out_type'])) : array();
            $keys     = isset($_POST['shancb_out_key']) && is_array($_POST['shancb_out_key']) ? array_map('sanitize_text_field', wp_unslash($_POST['shancb_out_key'])) : array();
            $labels   = array_map('sanitize_text_field', wp_unslash($_POST['shancb_out_label']));
            $formulas = isset($_POST['shancb_out_formula']) && is_array($_POST['shancb_out_formula']) ? array_map('sanitize_text_field', wp_unslash($_POST['shancb_out_formula'])) : array();
            $urls     = isset($_POST['shancb_out_url']) && is_array($_POST['shancb_out_url']) ? array_map('esc_url_raw', wp_unslash($_POST['shancb_out_url'])) : array();
            $decimals = isset($_POST['shancb_out_decimals']) && is_array($_POST['shancb_out_decimals']) ? array_map('intval', wp_unslash($_POST['shancb_out_decimals'])) : array();

            foreach ($labels as $i => $raw_label) {
                $type  = (isset($types[$i]) && $types[$i] === 'heading') ? 'heading' : 'output';
                $label = sanitize_text_field($raw_label);
                if ($label === '') {
                    continue;
                }

                if ($type === 'heading') {
                    $outputs[] = array('type' => 'heading', 'key' => '', 'label' => $label, 'formula' => '', 'url' => '', 'decimals' => 0);
                } else {
                    $key     = preg_replace('/[^a-zA-Z0-9_]/', '', sanitize_text_field(isset($keys[$i]) ? $keys[$i] : ''));
                    $formula = sanitize_text_field(isset($formulas[$i]) ? $formulas[$i] : '');
                    if ($key !== '' && $formula !== '') {
                        $outputs[] = array(
                            'type'     => 'output',
                            'key'      => $key,
                            'label'    => $label,
                            'formula'  => $formula,
                            'url'      => esc_url_raw(isset($urls[$i]) ? $urls[$i] : ''),
                            'decimals' => max(0, min(6, intval(isset($decimals[$i]) ? $decimals[$i] : 2))),
                        );
                    }
                }
            }
        }

        $width_unit = (isset($_POST['shancb_max_width_unit']) && sanitize_text_field(wp_unslash($_POST['shancb_max_width_unit'])) === '%') ? '%' : 'px';
        $max_width  = isset($_POST['shancb_max_width']) ? intval(wp_unslash($_POST['shancb_max_width'])) : 720;
        if ($width_unit === '%') {
            $max_width = max(10, min(100, $max_width));
        } else {
            $max_width = max(280, min(2000, $max_width));
        }

        $inputs_heading  = isset($_POST['shancb_inputs_heading']) ? sanitize_text_field(wp_unslash($_POST['shancb_inputs_heading'])) : 'Dimensions';
        $outputs_heading = isset($_POST['shancb_outputs_heading']) ? sanitize_text_field(wp_unslash($_POST['shancb_outputs_heading'])) : 'Results';
        $update_label    = isset($_POST['shancb_update_label']) ? sanitize_text_field(wp_unslash($_POST['shancb_update_label'])) : 'Calculate';
        $reset_label     = isset($_POST['shancb_reset_label']) ? sanitize_text_field(wp_unslash($_POST['shancb_reset_label'])) : 'Reset';
        $bg_color        = isset($_POST['shancb_bg_color']) ? sanitize_hex_color(wp_unslash($_POST['shancb_bg_color'])) : '';
        $heading_color   = isset($_POST['shancb_heading_color']) ? sanitize_hex_color(wp_unslash($_POST['shancb_heading_color'])) : '';
        $accent_color    = isset($_POST['shancb_accent_color']) ? sanitize_hex_color(wp_unslash($_POST['shancb_accent_color'])) : '';

        $config = array(
            'inputs_heading'  => $inputs_heading,
            'outputs_heading' => $outputs_heading,
            'inputs'          => $inputs,
            'outputs'         => $outputs,
            'controls'        => array(
                'show_title'   => !empty($_POST['shancb_show_title']),
                'show_update'  => !empty($_POST['shancb_show_update']),
                'update_label' => $update_label !== '' ? $update_label : 'Calculate',
                'show_reset'   => !empty($_POST['shancb_show_reset']),
                'reset_label'  => $reset_label !== '' ? $reset_label : 'Reset',
            ),
            'style'           => array(
                'bg_color'       => $bg_color ? $bg_color : '#ffffff',
                'heading_color'  => $heading_color ? $heading_color : '#115e59',
                'accent_color'   => $accent_color ? $accent_color : '#0f766e',
                'max_width'      => (string) $max_width,
                'max_width_unit' => $width_unit,
            ),
        );

        $config = apply_filters('shancb_save_calculator_config', $config, $post_id);
        update_post_meta($post_id, self::META_KEY, $config);
    }
}
