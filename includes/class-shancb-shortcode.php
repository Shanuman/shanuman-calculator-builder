<?php

if (!defined('ABSPATH')) {
    exit;
}

class SHANCB_Shortcode {

    public static function init() {
        add_shortcode('shanuman_calculator', array(__CLASS__, 'render'));
    }

    public static function render($atts) {
        $atts = shortcode_atts(array(
            'id'         => 0,
            'show_title' => '',
        ), $atts, 'shanuman_calculator');

        $post_id = intval($atts['id']);
        if ($post_id <= 0 || get_post_type($post_id) !== SHANCB_CPT::POST_TYPE) {
            return '';
        }

        wp_enqueue_style('shancb-calculator');
        wp_enqueue_script('shancb-calculator');

        $config   = apply_filters('shancb_calculator_config', SHANCB_CPT::get_config($post_id), $post_id);
        $style    = $config['style'];
        $controls = $config['controls'];

        if ($atts['show_title'] !== '') {
            $show_title = filter_var($atts['show_title'], FILTER_VALIDATE_BOOLEAN);
        } else {
            $show_title = !empty($controls['show_title']);
        }
        $unit = (isset($style['max_width_unit']) && $style['max_width_unit'] === '%') ? '%' : 'px';

        $css_vars = sprintf(
            '--shancb-bg:%s;--shancb-heading:%s;--shancb-accent:%s;--shancb-max-width:%s%s;',
            esc_attr($style['bg_color']),
            esc_attr($style['heading_color']),
            esc_attr($style['accent_color']),
            esc_attr($style['max_width']),
            esc_attr($unit)
        );
        if (!empty($style['btn_bg_color'])) {
            $css_vars .= '--shancb-btn-bg:' . esc_attr($style['btn_bg_color']) . ';';
        }
        if (!empty($style['btn_text_color'])) {
            $css_vars .= '--shancb-btn-text:' . esc_attr($style['btn_text_color']) . ';';
        }
        if (!empty($style['reset_bg_color'])) {
            $css_vars .= '--shancb-reset-bg:' . esc_attr($style['reset_bg_color']) . ';';
        }
        if (!empty($style['reset_text_color'])) {
            $css_vars .= '--shancb-reset-text:' . esc_attr($style['reset_text_color']) . ';';
        }

        ob_start();
        do_action('shancb_before_calculator', $post_id, $config);
        ?>
        <div class="shancb-calculator" data-shancb-id="<?php echo esc_attr($post_id); ?>" style="<?php echo esc_attr($css_vars); ?>">
            <?php if ($show_title) : ?>
                <h3 class="shancb-title"><?php echo esc_html(get_the_title($post_id)); ?></h3>
            <?php endif; ?>
            <div class="shancb-table">
                <?php if (!empty($config['inputs_heading'])) : ?>
                    <div class="shancb-row shancb-heading"><?php echo esc_html($config['inputs_heading']); ?></div>
                <?php endif; ?>

                <?php foreach ($config['inputs'] as $input) :
                    if (isset($input['type']) && $input['type'] === 'heading') : ?>
                        <div class="shancb-row shancb-heading"><?php echo esc_html($input['label']); ?></div>
                    <?php continue; endif; ?>
                    <div class="shancb-row">
                        <div class="shancb-col shancb-col-label">
                            <?php echo esc_html($input['label']); ?>
                            <?php if (!empty($input['unit'])) : ?>
                                <span class="shancb-unit">(<?php echo esc_html($input['unit']); ?>)</span>
                            <?php endif; ?>
                        </div>
                        <div class="shancb-col shancb-col-field">
                            <?php
                            $raw_unit          = isset($input['unit']) ? (string) $input['unit'] : '';
                            $raw_label         = isset($input['label']) ? (string) $input['label'] : '';
                            $is_currency_input = (bool) preg_match(
                                '/\$|\b(?:dollar|dollars|aud|usd|nzd|cad|sgd|hkd)\b/i',
                                $raw_unit . ' ' . $raw_label
                            );
                            $display_default = (string) $input['default'];
                            if ($is_currency_input && is_numeric($display_default)) {
                                $def_parts       = explode('.', $display_default, 2);
                                $fmt_int         = number_format((float) $def_parts[0], 0, '.', ',');
                                $display_default = isset($def_parts[1]) ? $fmt_int . '.' . $def_parts[1] : $fmt_int;
                            }
                            ?>
                            <input
                                type="<?php echo $is_currency_input ? 'text' : 'number'; ?>"
                                <?php echo $is_currency_input ? 'inputmode="decimal" data-shancb-currency="1"' : 'step="any"'; ?>
                                class="shancb-input"
                                data-shancb-key="<?php echo esc_attr($input['key']); ?>"
                                data-shancb-default="<?php echo esc_attr($input['default']); ?>"
                                value="<?php echo esc_attr($display_default); ?>"
                            >
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($controls['show_update']) || !empty($controls['show_reset'])) : ?>
                    <div class="shancb-row shancb-actions">
                        <?php if (!empty($controls['show_update'])) : ?>
                            <button type="button" class="shancb-btn shancb-btn-primary shancb-btn-update"><?php echo esc_html($controls['update_label']); ?></button>
                        <?php endif; ?>
                        <?php if (!empty($controls['show_reset'])) : ?>
                            <button type="button" class="shancb-btn shancb-btn-secondary shancb-btn-reset"><?php echo esc_html($controls['reset_label']); ?></button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($config['outputs_heading'])) : ?>
                    <div class="shancb-row shancb-heading"><?php echo esc_html($config['outputs_heading']); ?></div>
                <?php endif; ?>

                <?php foreach ($config['outputs'] as $output) :
                    if (isset($output['type']) && $output['type'] === 'heading') : ?>
                        <div class="shancb-row shancb-heading"><?php echo esc_html($output['label']); ?></div>
                    <?php continue; endif; ?>
                    <div class="shancb-row">
                        <div class="shancb-col shancb-col-label">
                            <?php if (!empty($output['url'])) : ?>
                                <a href="<?php echo esc_url($output['url']); ?>"><?php echo esc_html($output['label']); ?></a>
                            <?php else : ?>
                                <?php echo esc_html($output['label']); ?>
                            <?php endif; ?>
                        </div>
                        <div class="shancb-col shancb-col-field">
                            <input
                                type="text"
                                class="shancb-output"
                                data-shancb-key="<?php echo esc_attr($output['key']); ?>"
                                data-shancb-formula="<?php echo esc_attr($output['formula']); ?>"
                                data-shancb-decimals="<?php echo esc_attr($output['decimals']); ?>"
                                value="0"
                                readonly
                            >
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        do_action('shancb_after_calculator', $post_id, $config);
        return ob_get_clean();
    }
}
