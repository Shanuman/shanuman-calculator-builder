<?php

if (!defined('ABSPATH')) {
    exit;
}

class UCB_Shortcode {

    public static function init() {
        add_shortcode('universal_calculator', array(__CLASS__, 'render'));
        add_shortcode('shanuman_calculator', array(__CLASS__, 'render'));
    }

    public static function render($atts) {
        $atts = shortcode_atts(array(
            'id'         => 0,
            'show_title' => '',
        ), $atts, 'shanuman_calculator');

        $post_id = intval($atts['id']);
        if ($post_id <= 0 || get_post_type($post_id) !== UCB_CPT::POST_TYPE) {
            return '';
        }

        wp_enqueue_style('ucb-calculator');
        wp_enqueue_script('ucb-calculator');

        $config   = apply_filters('ucb_calculator_config', UCB_CPT::get_config($post_id), $post_id);
        $style    = $config['style'];
        $controls = $config['controls'];

        if ($atts['show_title'] !== '') {
            $show_title = filter_var($atts['show_title'], FILTER_VALIDATE_BOOLEAN);
        } else {
            $show_title = !empty($controls['show_title']);
        }
        $unit     = (isset($style['max_width_unit']) && $style['max_width_unit'] === '%') ? '%' : 'px';

        $css_vars = sprintf(
            '--ucb-bg:%s;--ucb-heading:%s;--ucb-accent:%s;--ucb-max-width:%s%s;',
            esc_attr($style['bg_color']),
            esc_attr($style['heading_color']),
            esc_attr($style['accent_color']),
            esc_attr($style['max_width']),
            esc_attr($unit)
        );
        if (!empty($style['btn_bg_color'])) {
            $css_vars .= '--ucb-btn-bg:' . esc_attr($style['btn_bg_color']) . ';';
        }
        if (!empty($style['btn_text_color'])) {
            $css_vars .= '--ucb-btn-text:' . esc_attr($style['btn_text_color']) . ';';
        }
        if (!empty($style['reset_bg_color'])) {
            $css_vars .= '--ucb-reset-bg:' . esc_attr($style['reset_bg_color']) . ';';
        }
        if (!empty($style['reset_text_color'])) {
            $css_vars .= '--ucb-reset-text:' . esc_attr($style['reset_text_color']) . ';';
        }

        ob_start();
        do_action('ucb_before_calculator', $post_id, $config);
        ?>
        <div class="ucb-calculator" data-ucb-id="<?php echo esc_attr($post_id); ?>" style="<?php echo esc_attr($css_vars); ?>">
            <?php if ($show_title) : ?>
                <h3 class="ucb-title"><?php echo esc_html(get_the_title($post_id)); ?></h3>
            <?php endif; ?>
            <div class="ucb-table">
                <?php if (!empty($config['inputs_heading'])) : ?>
                    <div class="ucb-row ucb-heading"><?php echo esc_html($config['inputs_heading']); ?></div>
                <?php endif; ?>

                <?php foreach ($config['inputs'] as $input) :
                    if (isset($input['type']) && $input['type'] === 'heading') : ?>
                        <div class="ucb-row ucb-heading"><?php echo esc_html($input['label']); ?></div>
                    <?php continue; endif; ?>
                    <div class="ucb-row">
                        <div class="ucb-col ucb-col-label">
                            <?php echo esc_html($input['label']); ?>
                            <?php if (!empty($input['unit'])) : ?>
                                <span class="ucb-unit">(<?php echo esc_html($input['unit']); ?>)</span>
                            <?php endif; ?>
                        </div>
                        <div class="ucb-col ucb-col-field">
                            <?php
                            $is_currency_input = (bool) preg_match(
                                '/\$|\b(?:dollar|dollars|aud|usd|nzd|cad|sgd|hkd)\b/i',
                                (string) ($input['unit'] ?? '') . ' ' . (string) ($input['label'] ?? '')
                            );
                            $display_default = (string) $input['default'];
                            if ($is_currency_input && is_numeric($display_default)) {
                                $def_parts = explode('.', $display_default, 2);
                                $fmt_int   = number_format((float) $def_parts[0], 0, '.', ',');
                                $display_default = isset($def_parts[1]) ? $fmt_int . '.' . $def_parts[1] : $fmt_int;
                            }
                            ?>
                            <input
                                type="<?php echo $is_currency_input ? 'text' : 'number'; ?>"
                                <?php echo $is_currency_input ? 'inputmode="decimal" data-ucb-currency="1"' : 'step="any"'; ?>
                                class="ucb-input"
                                data-ucb-key="<?php echo esc_attr($input['key']); ?>"
                                data-ucb-default="<?php echo esc_attr($input['default']); ?>"
                                value="<?php echo esc_attr($display_default); ?>"
                            >
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($controls['show_update']) || !empty($controls['show_reset'])) : ?>
                    <div class="ucb-row ucb-actions">
                        <?php if (!empty($controls['show_update'])) : ?>
                            <button type="button" class="ucb-btn ucb-btn-primary ucb-btn-update"><?php echo esc_html($controls['update_label']); ?></button>
                        <?php endif; ?>
                        <?php if (!empty($controls['show_reset'])) : ?>
                            <button type="button" class="ucb-btn ucb-btn-secondary ucb-btn-reset"><?php echo esc_html($controls['reset_label']); ?></button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($config['outputs_heading'])) : ?>
                    <div class="ucb-row ucb-heading"><?php echo esc_html($config['outputs_heading']); ?></div>
                <?php endif; ?>

                <?php foreach ($config['outputs'] as $output) :
                    if (isset($output['type']) && $output['type'] === 'heading') : ?>
                        <div class="ucb-row ucb-heading"><?php echo esc_html($output['label']); ?></div>
                    <?php continue; endif; ?>
                    <div class="ucb-row">
                        <div class="ucb-col ucb-col-label">
                            <?php if (!empty($output['url'])) : ?>
                                <a href="<?php echo esc_url($output['url']); ?>"><?php echo esc_html($output['label']); ?></a>
                            <?php else : ?>
                                <?php echo esc_html($output['label']); ?>
                            <?php endif; ?>
                        </div>
                        <div class="ucb-col ucb-col-field">
                            <input
                                type="text"
                                class="ucb-output"
                                data-ucb-key="<?php echo esc_attr($output['key']); ?>"
                                data-ucb-formula="<?php echo esc_attr($output['formula']); ?>"
                                data-ucb-decimals="<?php echo esc_attr($output['decimals']); ?>"
                                value="0"
                                readonly
                            >
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        do_action('ucb_after_calculator', $post_id, $config);
        return ob_get_clean();
    }
}
