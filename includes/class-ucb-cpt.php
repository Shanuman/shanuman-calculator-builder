<?php

if (!defined('ABSPATH')) {
    exit;
}

class UCB_CPT {

    const POST_TYPE = 'ucb_calculator';
    const META_KEY  = '_ucb_config';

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
        if ($hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== self::POST_TYPE) {
            return;
        }

        $css_ver = file_exists(UCB_PATH . 'assets/css/admin-builder.css') ? (string) filemtime(UCB_PATH . 'assets/css/admin-builder.css') : UCB_VERSION;
        $js_ver  = file_exists(UCB_PATH . 'assets/js/admin-builder.js') ? (string) filemtime(UCB_PATH . 'assets/js/admin-builder.js') : UCB_VERSION;

        wp_enqueue_style(
            'ucb-admin-builder',
            UCB_URL . 'assets/css/admin-builder.css',
            array(),
            $css_ver
        );

        wp_enqueue_script(
            'ucb-admin-builder',
            UCB_URL . 'assets/js/admin-builder.js',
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
                $new['ucb_shortcode'] = __('Shortcode', 'shanuman-calculator-builder');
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
        if ($column === 'ucb_shortcode') {
            $code = self::get_shortcode_string($post_id);
            echo '<code class="ucb-shortcode-chip" style="cursor:pointer;" title="Click to copy shortcode" onclick="if(navigator.clipboard){navigator.clipboard.writeText(this.dataset.code);var el=this;var orig=el.textContent;el.textContent=\'Copied!\';setTimeout(function(){el.textContent=orig;},1300);}" data-code="' . esc_attr($code) . '">' . esc_html($code) . '</code>';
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
                'accent_color'   => '#2b6d9a',
                'heading_color'  => '#0f334b',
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
            'ucb_builder_box',
            __('Calculator Configuration', 'shanuman-calculator-builder'),
            array(__CLASS__, 'render_builder_meta_box'),
            self::POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'ucb_shortcode_box',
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
        echo '<input type="text" id="ucb-embed-shortcode-input" readonly class="widefat" data-post-id="' . (int) $post->ID . '" value="' . esc_attr($code) . '" onclick="this.select();">';
        echo '<p style="margin-top:8px;"><button type="button" id="ucb-copy-shortcode-btn" class="button button-secondary" style="width:100%;">' . esc_html__('Copy Shortcode', 'shanuman-calculator-builder') . '</button></p>';
        echo '<p class="description" style="margin-top:6px;">' . esc_html__('Updates automatically when you toggle "Show Calculator Title" under Buttons & Controls.', 'shanuman-calculator-builder') . '</p>';
    }

    public static function render_builder_meta_box($post) {
        wp_nonce_field('ucb_save_config', 'ucb_nonce');
        $config   = self::get_config($post->ID);
        $controls = $config['controls'];
        $style    = $config['style'];
        $ver_text = defined('UCB_PRO_VERSION') ? 'Core v' . UCB_VERSION . ' + Pro Active' : 'Core v' . UCB_VERSION;
        ?>
        <div class="ucb-admin-header" style="margin-top: 0;">
            <div class="ucb-admin-header-brand">
                <span class="ucb-admin-header-icon dashicons dashicons-calculator" aria-hidden="true"></span>
                <div>
                    <h2><?php esc_html_e('Shanuman Calculator Builder', 'shanuman-calculator-builder'); ?></h2>
                    <p><?php esc_html_e('Configure inputs, formulas, section headings, controls, and theme styling—zero jQuery.', 'shanuman-calculator-builder'); ?></p>
                </div>
            </div>
            <span class="ucb-version-pill">
                <span class="ucb-version-dot"></span>
                <?php echo esc_html($ver_text); ?>
            </span>
        </div>

        <div class="ucb-section-card">
            <h3><?php esc_html_e('1. Input Fields & Section Headings', 'shanuman-calculator-builder'); ?></h3>
            <p>
                <label><strong><?php esc_html_e('Top Inputs Heading:', 'shanuman-calculator-builder'); ?></strong></label><br>
                <input type="text" name="ucb_inputs_heading" value="<?php echo esc_attr($config['inputs_heading']); ?>" class="regular-text">
            </p>
            <table class="widefat striped ucb-table" id="ucb-inputs-table">
                <thead>
                    <tr>
                        <th style="width:12%;">Type</th>
                        <th style="width:16%;">Variable Key</th>
                        <th style="width:30%;">Label / Heading Text</th>
                        <th style="width:14%;">Unit</th>
                        <th style="width:14%;">Default</th>
                        <th style="width:90px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($config['inputs'] as $input) :
                        $row_type = isset($input['type']) && $input['type'] === 'heading' ? 'heading' : 'field';
                        ?>
                        <tr class="<?php echo $row_type === 'heading' ? 'ucb-heading-row' : ''; ?>">
                            <td>
                                <input type="hidden" name="ucb_in_type[]" value="<?php echo esc_attr($row_type); ?>">
                                <strong><?php echo $row_type === 'heading' ? 'Heading' : 'Input'; ?></strong>
                            </td>
                            <?php if ($row_type === 'heading') : ?>
                                <td colspan="4">
                                    <input type="hidden" name="ucb_in_key[]" value="">
                                    <input type="text" name="ucb_in_label[]" value="<?php echo esc_attr($input['label']); ?>" placeholder="Section heading text..." required>
                                    <input type="hidden" name="ucb_in_unit[]" value="">
                                    <input type="hidden" name="ucb_in_default[]" value="0">
                                </td>
                            <?php else : ?>
                                <td><input type="text" name="ucb_in_key[]" value="<?php echo esc_attr($input['key']); ?>" placeholder="e.g. length" required></td>
                                <td><input type="text" name="ucb_in_label[]" value="<?php echo esc_attr($input['label']); ?>" placeholder="e.g. Length" required></td>
                                <td><input type="text" name="ucb_in_unit[]" value="<?php echo esc_attr($input['unit']); ?>" placeholder="cm"></td>
                                <td><input type="number" step="any" name="ucb_in_default[]" value="<?php echo esc_attr($input['default']); ?>"></td>
                            <?php endif; ?>
                            <td><button type="button" class="button ucb-remove-row">Remove</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="ucb-btn-row">
                <button type="button" class="button ucb-add-input">+ Add Input Field</button>
                <button type="button" class="button ucb-add-input-heading">+ Add Section Heading</button>
            </div>
        </div>

        <div class="ucb-section-card">
            <h3><?php esc_html_e('2. Formulas, Output Rows & Section Headings', 'shanuman-calculator-builder'); ?></h3>
            <p class="description"><?php esc_html_e('Reference any Input Key or earlier Output Key. Supported: + - * / ^ ( ) and round(), ceil(), floor(), min(), max(), abs(), pow(), sqrt().', 'shanuman-calculator-builder'); ?></p>
            <p>
                <label><strong><?php esc_html_e('Top Outputs Heading:', 'shanuman-calculator-builder'); ?></strong></label><br>
                <input type="text" name="ucb_outputs_heading" value="<?php echo esc_attr($config['outputs_heading']); ?>" class="regular-text">
            </p>
            <table class="widefat striped ucb-table" id="ucb-outputs-table">
                <thead>
                    <tr>
                        <th style="width:10%;">Type</th>
                        <th style="width:13%;">Key</th>
                        <th style="width:20%;">Label / Heading</th>
                        <th style="width:25%;">Formula</th>
                        <th style="width:16%;">Optional Link URL</th>
                        <th style="width:8%;">Decimals</th>
                        <th style="width:80px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($config['outputs'] as $out) :
                        $row_type = isset($out['type']) && $out['type'] === 'heading' ? 'heading' : 'output';
                        ?>
                        <tr class="<?php echo $row_type === 'heading' ? 'ucb-heading-row' : ''; ?>">
                            <td>
                                <input type="hidden" name="ucb_out_type[]" value="<?php echo esc_attr($row_type); ?>">
                                <strong><?php echo $row_type === 'heading' ? 'Heading' : 'Output'; ?></strong>
                            </td>
                            <?php if ($row_type === 'heading') : ?>
                                <td colspan="5">
                                    <input type="hidden" name="ucb_out_key[]" value="">
                                    <input type="text" name="ucb_out_label[]" value="<?php echo esc_attr($out['label']); ?>" placeholder="Section heading text..." required>
                                    <input type="hidden" name="ucb_out_formula[]" value="">
                                    <input type="hidden" name="ucb_out_url[]" value="">
                                    <input type="hidden" name="ucb_out_decimals[]" value="0">
                                </td>
                            <?php else : ?>
                                <td><input type="text" name="ucb_out_key[]" value="<?php echo esc_attr($out['key']); ?>" placeholder="e.g. volume" required></td>
                                <td><input type="text" name="ucb_out_label[]" value="<?php echo esc_attr($out['label']); ?>" placeholder="e.g. Volume (L)" required></td>
                                <td><input type="text" name="ucb_out_formula[]" value="<?php echo esc_attr($out['formula']); ?>" placeholder="(length * width * height) / 1000" required></td>
                                <td><input type="url" name="ucb_out_url[]" value="<?php echo esc_attr($out['url']); ?>" placeholder="https://..."></td>
                                <td><input type="number" min="0" max="6" name="ucb_out_decimals[]" value="<?php echo esc_attr($out['decimals']); ?>"></td>
                            <?php endif; ?>
                            <td><button type="button" class="button ucb-remove-row">Remove</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="ucb-btn-row">
                <button type="button" class="button ucb-add-output">+ Add Output Row</button>
                <button type="button" class="button ucb-add-output-heading">+ Add Section Heading</button>
            </div>
        </div>

        <div class="ucb-section-card">
            <h3><?php esc_html_e('3. Buttons & Controls', 'shanuman-calculator-builder'); ?></h3>
            <div class="ucb-control-card" style="margin-bottom:14px;">
                <label for="ucb_show_title">
                    <input type="checkbox" id="ucb_show_title" name="ucb_show_title" value="1" <?php checked(!empty($controls['show_title'])); ?>>
                    <strong><?php esc_html_e('Show Calculator Title', 'shanuman-calculator-builder'); ?></strong>
                </label>
                <p class="description" style="margin:6px 0 0;">
                    <?php esc_html_e('Displays the calculator title above the form and includes show_title="true" in the copyable shortcode.', 'shanuman-calculator-builder'); ?>
                </p>
            </div>
            <div class="ucb-controls-grid">
                <div class="ucb-control-card">
                    <label>
                        <input type="checkbox" name="ucb_show_update" value="1" <?php checked(!empty($controls['show_update'])); ?>>
                        <strong><?php esc_html_e('Show Update / Calculate Button', 'shanuman-calculator-builder'); ?></strong>
                    </label>
                    <p style="margin:8px 0 0;">
                        <label for="ucb_update_label"><?php esc_html_e('Button Label:', 'shanuman-calculator-builder'); ?></label>
                        <input type="text" id="ucb_update_label" name="ucb_update_label" value="<?php echo esc_attr($controls['update_label']); ?>" class="regular-text" style="width:100%;margin-top:4px;">
                    </p>
                </div>
                <div class="ucb-control-card">
                    <label>
                        <input type="checkbox" name="ucb_show_reset" value="1" <?php checked(!empty($controls['show_reset'])); ?>>
                        <strong><?php esc_html_e('Show Reset Button', 'shanuman-calculator-builder'); ?></strong>
                    </label>
                    <p style="margin:8px 0 0;">
                        <label for="ucb_reset_label"><?php esc_html_e('Button Label:', 'shanuman-calculator-builder'); ?></label>
                        <input type="text" id="ucb_reset_label" name="ucb_reset_label" value="<?php echo esc_attr($controls['reset_label']); ?>" class="regular-text" style="width:100%;margin-top:4px;">
                    </p>
                </div>
            </div>
        </div>

        <div class="ucb-section-card">
            <h3><?php esc_html_e('4. Styling', 'shanuman-calculator-builder'); ?></h3>
            <div class="ucb-style-grid">
                <div class="ucb-style-tile">
                    <label for="ucb_bg_color">Card Background</label>
                    <input type="color" id="ucb_bg_color" name="ucb_bg_color" value="<?php echo esc_attr($style['bg_color']); ?>">
                </div>
                <div class="ucb-style-tile">
                    <label for="ucb_heading_color">Heading &amp; Label Color</label>
                    <input type="color" id="ucb_heading_color" name="ucb_heading_color" value="<?php echo esc_attr($style['heading_color']); ?>">
                </div>
                <div class="ucb-style-tile">
                    <label for="ucb_accent_color">Accent &amp; Link Color</label>
                    <input type="color" id="ucb_accent_color" name="ucb_accent_color" value="<?php echo esc_attr($style['accent_color']); ?>">
                </div>
                <div class="ucb-style-tile">
                    <label for="ucb_max_width">Max Width</label>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <input type="number" id="ucb_max_width" name="ucb_max_width" min="10" max="2000" value="<?php echo esc_attr($style['max_width']); ?>" class="small-text" style="width:80px;">
                        <select name="ucb_max_width_unit" id="ucb_max_width_unit">
                            <option value="px" <?php selected($style['max_width_unit'], 'px'); ?>>px</option>
                            <option value="%" <?php selected($style['max_width_unit'], '%'); ?>>%</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <?php
        do_action('ucb_after_builder_meta_box', $post, $config);
    }

    public static function save_meta_box($post_id) {
        if (!isset($_POST['ucb_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ucb_nonce'])), 'ucb_save_config')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $inputs = array();
        if (!empty($_POST['ucb_in_label']) && is_array($_POST['ucb_in_label'])) {
            $types    = isset($_POST['ucb_in_type']) && is_array($_POST['ucb_in_type']) ? array_map('sanitize_text_field', wp_unslash($_POST['ucb_in_type'])) : array();
            $keys     = isset($_POST['ucb_in_key']) && is_array($_POST['ucb_in_key']) ? array_map('sanitize_text_field', wp_unslash($_POST['ucb_in_key'])) : array();
            $labels   = array_map('sanitize_text_field', wp_unslash($_POST['ucb_in_label']));
            $units    = isset($_POST['ucb_in_unit']) && is_array($_POST['ucb_in_unit']) ? array_map('sanitize_text_field', wp_unslash($_POST['ucb_in_unit'])) : array();
            $defaults = isset($_POST['ucb_in_default']) && is_array($_POST['ucb_in_default']) ? array_map('sanitize_text_field', wp_unslash($_POST['ucb_in_default'])) : array();

            foreach ($labels as $i => $raw_label) {
                $type  = (($types[$i] ?? 'field') === 'heading') ? 'heading' : 'field';
                $label = sanitize_text_field($raw_label);
                if ($label === '') continue;

                if ($type === 'heading') {
                    $inputs[] = array('type' => 'heading', 'key' => '', 'label' => $label, 'unit' => '', 'default' => '0');
                } else {
                    $key = preg_replace('/[^a-zA-Z0-9_]/', '', sanitize_text_field($keys[$i] ?? ''));
                    if ($key !== '') {
                        $inputs[] = array(
                            'type'    => 'field',
                            'key'     => $key,
                            'label'   => $label,
                            'unit'    => sanitize_text_field($units[$i] ?? ''),
                            'default' => is_numeric($defaults[$i] ?? '') ? (string) floatval($defaults[$i]) : '0',
                        );
                    }
                }
            }
        }

        $outputs = array();
        if (!empty($_POST['ucb_out_label']) && is_array($_POST['ucb_out_label'])) {
            $types    = isset($_POST['ucb_out_type']) && is_array($_POST['ucb_out_type']) ? array_map('sanitize_text_field', wp_unslash($_POST['ucb_out_type'])) : array();
            $keys     = isset($_POST['ucb_out_key']) && is_array($_POST['ucb_out_key']) ? array_map('sanitize_text_field', wp_unslash($_POST['ucb_out_key'])) : array();
            $labels   = array_map('sanitize_text_field', wp_unslash($_POST['ucb_out_label']));
            $formulas = isset($_POST['ucb_out_formula']) && is_array($_POST['ucb_out_formula']) ? array_map('sanitize_text_field', wp_unslash($_POST['ucb_out_formula'])) : array();
            $urls     = isset($_POST['ucb_out_url']) && is_array($_POST['ucb_out_url']) ? array_map('esc_url_raw', wp_unslash($_POST['ucb_out_url'])) : array();
            $decimals = isset($_POST['ucb_out_decimals']) && is_array($_POST['ucb_out_decimals']) ? array_map('intval', wp_unslash($_POST['ucb_out_decimals'])) : array();

            foreach ($labels as $i => $raw_label) {
                $type  = (($types[$i] ?? 'output') === 'heading') ? 'heading' : 'output';
                $label = sanitize_text_field($raw_label);
                if ($label === '') continue;

                if ($type === 'heading') {
                    $outputs[] = array('type' => 'heading', 'key' => '', 'label' => $label, 'formula' => '', 'url' => '', 'decimals' => 0);
                } else {
                    $key     = preg_replace('/[^a-zA-Z0-9_]/', '', sanitize_text_field($keys[$i] ?? ''));
                    $formula = sanitize_text_field($formulas[$i] ?? '');
                    if ($key !== '' && $formula !== '') {
                        $outputs[] = array(
                            'type'     => 'output',
                            'key'      => $key,
                            'label'    => $label,
                            'formula'  => $formula,
                            'url'      => esc_url_raw($urls[$i] ?? ''),
                            'decimals' => max(0, min(6, intval($decimals[$i] ?? 2))),
                        );
                    }
                }
            }
        }

        $width_unit = (sanitize_text_field(wp_unslash($_POST['ucb_max_width_unit'] ?? 'px')) === '%') ? '%' : 'px';
        $max_width  = intval($_POST['ucb_max_width'] ?? 720);
        if ($width_unit === '%') {
            $max_width = max(10, min(100, $max_width));
        } else {
            $max_width = max(280, min(2000, $max_width));
        }

        $config = array(
            'inputs_heading'  => sanitize_text_field(wp_unslash($_POST['ucb_inputs_heading'] ?? 'Dimensions')),
            'outputs_heading' => sanitize_text_field(wp_unslash($_POST['ucb_outputs_heading'] ?? 'Results')),
            'inputs'          => $inputs,
            'outputs'         => $outputs,
            'controls'        => array(
                'show_title'   => !empty($_POST['ucb_show_title']),
                'show_update'  => !empty($_POST['ucb_show_update']),
                'update_label' => sanitize_text_field(wp_unslash($_POST['ucb_update_label'] ?? 'Calculate')) ?: 'Calculate',
                'show_reset'   => !empty($_POST['ucb_show_reset']),
                'reset_label'  => sanitize_text_field(wp_unslash($_POST['ucb_reset_label'] ?? 'Reset')) ?: 'Reset',
            ),
            'style'           => array(
                'bg_color'       => sanitize_hex_color(wp_unslash($_POST['ucb_bg_color'] ?? '#ffffff')) ?: '#ffffff',
                'heading_color'  => sanitize_hex_color(wp_unslash($_POST['ucb_heading_color'] ?? '#0f334b')) ?: '#0f334b',
                'accent_color'   => sanitize_hex_color(wp_unslash($_POST['ucb_accent_color'] ?? '#2b6d9a')) ?: '#2b6d9a',
                'max_width'      => (string) $max_width,
                'max_width_unit' => $width_unit,
            ),
        );

        $config = apply_filters('ucb_save_calculator_config', $config, $post_id);
        update_post_meta($post_id, self::META_KEY, $config);
    }
}
