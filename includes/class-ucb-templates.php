<?php

if (!defined('ABSPATH')) {
    exit;
}

class UCB_Templates {

    public static function init() {
        add_action('admin_notices', array(__CLASS__, 'render_install_notice'));
        add_action('admin_post_ucb_install_samples', array(__CLASS__, 'handle_install_samples'));
    }

    public static function get_samples() {
        return array(
            array(
                'title'  => 'Simple Currency Converter',
                'config' => array(
                    'inputs_heading'  => 'Conversion Inputs',
                    'outputs_heading' => 'Converted Results',
                    'inputs'          => array(
                        array('key' => 'amount', 'label' => 'Amount', 'unit' => 'Base', 'default' => '100'),
                        array('key' => 'rate',   'label' => 'Exchange Rate', 'unit' => '1 Base =', 'default' => '1.52'),
                        array('key' => 'fee',    'label' => 'Bank / FX Fee', 'unit' => '%', 'default' => '2.5'),
                    ),
                    'outputs' => array(
                        array('key' => 'converted',     'label' => 'Converted Amount',       'formula' => 'amount * rate',                         'url' => '', 'decimals' => 2),
                        array('key' => 'fee_amount',    'label' => 'Estimated FX Fee',       'formula' => 'converted * (fee / 100)',               'url' => '', 'decimals' => 2),
                        array('key' => 'net_converted', 'label' => 'Net Amount After Fee',   'formula' => 'converted - fee_amount',                'url' => '', 'decimals' => 2),
                    ),
                    'style' => array(
                        'bg_color'      => '#ffffff',
                        'heading_color' => '#0f334b',
                        'accent_color'  => '#2b6d9a',
                        'max_width'     => '680',
                    ),
                ),
            ),
            array(
                'title'  => 'Agency Project Quote Estimator',
                'config' => array(
                    'inputs_heading'  => 'Project Scope',
                    'outputs_heading' => 'Estimated Quote',
                    'inputs'          => array(
                        array('key' => 'hours',       'label' => 'Estimated Hours',  'unit' => 'hrs', 'default' => '40'),
                        array('key' => 'hourly_rate', 'label' => 'Hourly Rate',      'unit' => '$',   'default' => '150'),
                        array('key' => 'expenses',    'label' => 'Fixed Costs / Licenses', 'unit' => '$', 'default' => '250'),
                        array('key' => 'buffer',      'label' => 'Contingency Buffer', 'unit' => '%', 'default' => '15'),
                    ),
                    'outputs' => array(
                        array('key' => 'labor',       'label' => 'Labor Subtotal ($)',       'formula' => 'hours * hourly_rate',                   'url' => '', 'decimals' => 2),
                        array('key' => 'contingency', 'label' => 'Contingency Amount ($)',   'formula' => '(labor + expenses) * (buffer / 100)',   'url' => '', 'decimals' => 2),
                        array('key' => 'total_quote', 'label' => 'Total Project Quote ($)',  'formula' => 'labor + expenses + contingency',        'url' => '', 'decimals' => 2),
                        array('key' => 'deposit',     'label' => '50% Deposit Required ($)', 'formula' => 'total_quote * 0.5',                     'url' => '', 'decimals' => 2),
                    ),
                    'style' => array(
                        'bg_color'      => '#fffcf7',
                        'heading_color' => '#0f334b',
                        'accent_color'  => '#2b6d9a',
                        'max_width'     => '720',
                    ),
                ),
            ),
            array(
                'title'  => 'Marketing ROI & Lead Value Calculator',
                'config' => array(
                    'inputs_heading'  => 'Campaign Metrics',
                    'outputs_heading' => 'Projected Return',
                    'inputs'          => array(
                        array('key' => 'ad_spend',   'label' => 'Monthly Ad Spend',   'unit' => '$', 'default' => '2000'),
                        array('key' => 'cpl',        'label' => 'Cost Per Lead',      'unit' => '$', 'default' => '40'),
                        array('key' => 'close_rate', 'label' => 'Lead-to-Client Rate','unit' => '%', 'default' => '20'),
                        array('key' => 'deal_value', 'label' => 'Average Deal Value', 'unit' => '$', 'default' => '1200'),
                    ),
                    'outputs' => array(
                        array('key' => 'leads',     'label' => 'Estimated Monthly Leads', 'formula' => 'floor(ad_spend / cpl)',                       'url' => '', 'decimals' => 0),
                        array('key' => 'clients',   'label' => 'Projected New Clients',   'formula' => 'round(leads * (close_rate / 100))',           'url' => '', 'decimals' => 0),
                        array('key' => 'revenue',   'label' => 'Projected Revenue ($)',   'formula' => 'clients * deal_value',                        'url' => '', 'decimals' => 2),
                        array('key' => 'roi_pct',   'label' => 'Estimated ROI (%)',       'formula' => '((revenue - ad_spend) / ad_spend) * 100',     'url' => '', 'decimals' => 1),
                    ),
                    'style' => array(
                        'bg_color'      => '#ffffff',
                        'heading_color' => '#0f334b',
                        'accent_color'  => '#2b6d9a',
                        'max_width'     => '720',
                    ),
                ),
            ),
        );
    }

    public static function install_samples() {
        $created = 0;
        foreach (self::get_samples() as $sample) {
            $existing = get_posts(array(
                'post_type'      => UCB_CPT::POST_TYPE,
                'title'          => $sample['title'],
                'posts_per_page' => 1,
                'post_status'    => 'any',
                'fields'         => 'ids',
            ));
            if (!empty($existing)) {
                continue;
            }
            $post_id = wp_insert_post(array(
                'post_type'   => UCB_CPT::POST_TYPE,
                'post_title'  => $sample['title'],
                'post_status' => 'publish',
            ));
            if ($post_id && !is_wp_error($post_id)) {
                update_post_meta($post_id, UCB_CPT::META_KEY, $sample['config']);
                $created++;
            }
        }
        return $created;
    }

    public static function on_activate() {
        UCB_CPT::register_post_type();
        $existing = get_posts(array(
            'post_type'      => UCB_CPT::POST_TYPE,
            'posts_per_page' => 1,
            'post_status'    => 'any',
            'fields'         => 'ids',
        ));
        if (empty($existing)) {
            self::install_samples();
        }
    }

    public static function render_install_notice() {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== UCB_CPT::POST_TYPE || $screen->base !== 'edit') {
            return;
        }
        $url = wp_nonce_url(admin_url('admin-post.php?action=ucb_install_samples'), 'ucb_install_samples');
        echo '<div class="notice notice-info is-dismissible"><p>';
        echo '<strong>Shanuman Calculator Builder:</strong> ';
        echo esc_html__('Want starter templates? ', 'shanuman-calculator-builder');
        echo '<a href="' . esc_url($url) . '" class="button button-secondary" style="margin-left:8px;">' . esc_html__('Install 3 Sample Calculators', 'shanuman-calculator-builder') . '</a>';
        echo '</p></div>';
    }

    public static function handle_install_samples() {
        if (!current_user_can('edit_posts') || !check_admin_referer('ucb_install_samples')) {
            wp_die(esc_html__('Unauthorized request.', 'shanuman-calculator-builder'));
        }
        self::install_samples();
        wp_safe_redirect(admin_url('edit.php?post_type=' . UCB_CPT::POST_TYPE));
        exit;
    }
}
