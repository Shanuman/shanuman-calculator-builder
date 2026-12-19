<?php

if (!defined('ABSPATH')) {
    exit;
}

class SHANCB_Templates {

    public static function init() {
        add_action('admin_notices', array(__CLASS__, 'render_install_notice'));
        add_action('admin_post_shancb_install_samples', array(__CLASS__, 'handle_install_samples'));
    }

    /**
     * 6 most common starter calculators bundled with Free Core (and shared with Pro).
     */
    public static function get_samples() {
        return array(
            array(
                'title'  => 'Mortgage & Loan Repayment Calculator',
                'config' => array(
                    'inputs_heading'  => 'Loan Details',
                    'outputs_heading' => 'Estimated Repayments',
                    'inputs'          => array(
                        array('type' => 'field', 'key' => 'principal', 'label' => 'Loan Amount',          'unit' => '$',     'default' => '500000'),
                        array('type' => 'field', 'key' => 'rate',      'label' => 'Annual Interest Rate', 'unit' => '%',     'default' => '6.25'),
                        array('type' => 'field', 'key' => 'years',     'label' => 'Loan Term',            'unit' => 'years', 'default' => '30'),
                    ),
                    'outputs' => array(
                        array('type' => 'output', 'key' => 'monthly_payment', 'label' => 'Monthly Repayment ($)',   'formula' => 'principal * ((rate / 100) / 12) / (1 - pow(1 + (rate / 100) / 12, -(years * 12)))', 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'total_repaid',    'label' => 'Total Amount Repaid ($)', 'formula' => 'monthly_payment * years * 12', 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'total_interest',  'label' => 'Total Interest Paid ($)', 'formula' => 'max(0, total_repaid - principal)', 'url' => '', 'decimals' => 2),
                    ),
                    'controls' => array(
                        'show_update'  => true,
                        'update_label' => 'Calculate Repayment',
                        'show_reset'   => true,
                        'reset_label'  => 'Reset',
                    ),
                    'style' => array(
                        'bg_color'       => '#ffffff',
                        'heading_color'  => '#115e59',
                        'accent_color'   => '#0f766e',
                        'max_width'      => '720',
                        'max_width_unit' => 'px',
                    ),
                ),
            ),
            array(
                'title'  => 'Compound Interest & Savings Calculator',
                'config' => array(
                    'inputs_heading'  => 'Investment Setup',
                    'outputs_heading' => 'Projected Growth',
                    'inputs'          => array(
                        array('type' => 'field', 'key' => 'initial',   'label' => 'Initial Deposit',      'unit' => '$',     'default' => '10000'),
                        array('type' => 'field', 'key' => 'monthly',   'label' => 'Monthly Contribution', 'unit' => '$',     'default' => '300'),
                        array('type' => 'field', 'key' => 'rate',      'label' => 'Annual Return',        'unit' => '%',     'default' => '7.5'),
                        array('type' => 'field', 'key' => 'years',     'label' => 'Investment Period',    'unit' => 'years', 'default' => '10'),
                    ),
                    'outputs' => array(
                        array('type' => 'output', 'key' => 'total_contrib', 'label' => 'Total Contributed ($)',     'formula' => 'initial + (monthly * 12 * years)', 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'final_balance', 'label' => 'Projected Balance ($)',     'formula' => 'initial * pow(1 + (rate / 100) / 12, 12 * years) + monthly * ((pow(1 + (rate / 100) / 12, 12 * years) - 1) / ((rate / 100) / 12))', 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'interest_gain', 'label' => 'Total Interest Earned ($)', 'formula' => 'max(0, final_balance - total_contrib)', 'url' => '', 'decimals' => 2),
                    ),
                    'controls' => array(
                        'show_update'  => true,
                        'update_label' => 'Calculate Growth',
                        'show_reset'   => true,
                        'reset_label'  => 'Reset',
                    ),
                    'style' => array(
                        'bg_color'       => '#ffffff',
                        'heading_color'  => '#115e59',
                        'accent_color'   => '#0f766e',
                        'max_width'      => '720',
                        'max_width_unit' => 'px',
                    ),
                ),
            ),
            array(
                'title'  => 'GST / VAT & Sales Tax Calculator',
                'config' => array(
                    'inputs_heading'  => 'Tax Inputs',
                    'outputs_heading' => 'Tax Breakdown',
                    'inputs'          => array(
                        array('type' => 'field', 'key' => 'amount',   'label' => 'Amount',   'unit' => '$', 'default' => '1000'),
                        array('type' => 'field', 'key' => 'tax_rate', 'label' => 'Tax Rate', 'unit' => '%', 'default' => '10'),
                    ),
                    'outputs' => array(
                        array('type' => 'output', 'key' => 'tax_added',    'label' => 'Tax to Add ($)',                'formula' => 'amount * (tax_rate / 100)', 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'gross_total',  'label' => 'Total Including Tax ($)',       'formula' => 'amount + tax_added', 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'tax_included', 'label' => 'Tax Component if Inc. Tax ($)', 'formula' => 'amount - (amount / (1 + (tax_rate / 100)))', 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'net_ex_tax',   'label' => 'Net Price Excluding Tax ($)',   'formula' => 'amount / (1 + (tax_rate / 100))', 'url' => '', 'decimals' => 2),
                    ),
                    'controls' => array(
                        'show_update'  => true,
                        'update_label' => 'Calculate Tax',
                        'show_reset'   => true,
                        'reset_label'  => 'Reset',
                    ),
                    'style' => array(
                        'bg_color'       => '#ffffff',
                        'heading_color'  => '#115e59',
                        'accent_color'   => '#0f766e',
                        'max_width'      => '680',
                        'max_width_unit' => 'px',
                    ),
                ),
            ),
            array(
                'title'  => 'Agency Project Quote Estimator',
                'config' => array(
                    'inputs_heading'  => 'Project Scope',
                    'outputs_heading' => 'Estimated Quote',
                    'inputs'          => array(
                        array('type' => 'field', 'key' => 'hours',       'label' => 'Estimated Hours',        'unit' => 'hrs', 'default' => '40'),
                        array('type' => 'field', 'key' => 'hourly_rate', 'label' => 'Hourly Rate',            'unit' => '$',   'default' => '150'),
                        array('type' => 'field', 'key' => 'expenses',    'label' => 'Fixed Costs / Licences', 'unit' => '$',   'default' => '250'),
                        array('type' => 'field', 'key' => 'buffer',      'label' => 'Contingency Buffer',     'unit' => '%',   'default' => '15'),
                    ),
                    'outputs' => array(
                        array('type' => 'output', 'key' => 'labor',       'label' => 'Labour Subtotal ($)',      'formula' => 'hours * hourly_rate',                 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'contingency', 'label' => 'Contingency Amount ($)',   'formula' => '(labor + expenses) * (buffer / 100)', 'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'total_quote', 'label' => 'Total Project Quote ($)',  'formula' => 'labor + expenses + contingency',      'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'deposit',     'label' => '50% Deposit Required ($)', 'formula' => 'total_quote * 0.5',                   'url' => '', 'decimals' => 2),
                    ),
                    'controls' => array(
                        'show_update'  => true,
                        'update_label' => 'Calculate Quote',
                        'show_reset'   => true,
                        'reset_label'  => 'Reset',
                    ),
                    'style' => array(
                        'bg_color'       => '#fffcf7',
                        'heading_color'  => '#115e59',
                        'accent_color'   => '#0f766e',
                        'max_width'      => '720',
                        'max_width_unit' => 'px',
                    ),
                ),
            ),
            array(
                'title'  => 'Marketing ROI & Lead Value Calculator',
                'config' => array(
                    'inputs_heading'  => 'Campaign Metrics',
                    'outputs_heading' => 'Projected Return',
                    'inputs'          => array(
                        array('type' => 'field', 'key' => 'ad_spend',   'label' => 'Monthly Ad Spend',    'unit' => '$', 'default' => '2000'),
                        array('type' => 'field', 'key' => 'cpl',        'label' => 'Cost Per Lead',       'unit' => '$', 'default' => '40'),
                        array('type' => 'field', 'key' => 'close_rate', 'label' => 'Lead-to-Client Rate', 'unit' => '%', 'default' => '20'),
                        array('type' => 'field', 'key' => 'deal_value', 'label' => 'Average Deal Value',  'unit' => '$', 'default' => '1200'),
                    ),
                    'outputs' => array(
                        array('type' => 'output', 'key' => 'leads',   'label' => 'Estimated Monthly Leads', 'formula' => 'floor(ad_spend / cpl)',                   'url' => '', 'decimals' => 0),
                        array('type' => 'output', 'key' => 'clients', 'label' => 'Projected New Clients',   'formula' => 'round(leads * (close_rate / 100))',       'url' => '', 'decimals' => 0),
                        array('type' => 'output', 'key' => 'revenue', 'label' => 'Projected Revenue ($)',   'formula' => 'clients * deal_value',                    'url' => '', 'decimals' => 2),
                        array('type' => 'output', 'key' => 'roi_pct', 'label' => 'Estimated ROI (%)',       'formula' => '((revenue - ad_spend) / ad_spend) * 100', 'url' => '', 'decimals' => 1),
                    ),
                    'controls' => array(
                        'show_update'  => true,
                        'update_label' => 'Calculate ROI',
                        'show_reset'   => true,
                        'reset_label'  => 'Reset',
                    ),
                    'style' => array(
                        'bg_color'       => '#ffffff',
                        'heading_color'  => '#115e59',
                        'accent_color'   => '#0f766e',
                        'max_width'      => '720',
                        'max_width_unit' => 'px',
                    ),
                ),
            ),
            array(
                'title'  => 'BMI & Healthy Weight Calculator',
                'config' => array(
                    'inputs_heading'  => 'Body Measurements',
                    'outputs_heading' => 'Health Summary',
                    'inputs'          => array(
                        array('type' => 'field', 'key' => 'weight_kg', 'label' => 'Body Weight', 'unit' => 'kg', 'default' => '75'),
                        array('type' => 'field', 'key' => 'height_cm', 'label' => 'Height',      'unit' => 'cm', 'default' => '175'),
                    ),
                    'outputs' => array(
                        array('type' => 'output', 'key' => 'bmi',         'label' => 'Body Mass Index (BMI)',   'formula' => 'weight_kg / pow(height_cm / 100, 2)', 'url' => '', 'decimals' => 1),
                        array('type' => 'output', 'key' => 'healthy_min', 'label' => 'Healthy Weight Min (kg)', 'formula' => '18.5 * pow(height_cm / 100, 2)',      'url' => '', 'decimals' => 1),
                        array('type' => 'output', 'key' => 'healthy_max', 'label' => 'Healthy Weight Max (kg)', 'formula' => '24.9 * pow(height_cm / 100, 2)',      'url' => '', 'decimals' => 1),
                    ),
                    'controls' => array(
                        'show_update'  => true,
                        'update_label' => 'Calculate BMI',
                        'show_reset'   => true,
                        'reset_label'  => 'Reset',
                    ),
                    'style' => array(
                        'bg_color'       => '#ffffff',
                        'heading_color'  => '#115e59',
                        'accent_color'   => '#0f766e',
                        'max_width'      => '680',
                        'max_width_unit' => 'px',
                    ),
                ),
            ),
        );
    }

    public static function find_installed_id($title) {
        $needle = trim(html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8'));
        $posts  = get_posts(array(
            'post_type'      => SHANCB_CPT::POST_TYPE,
            'posts_per_page' => 200,
            'post_status'    => array('publish', 'draft', 'pending', 'private'),
        ));
        foreach ($posts as $p) {
            $haystack = trim(html_entity_decode((string) $p->post_title, ENT_QUOTES, 'UTF-8'));
            if (strcasecmp($haystack, $needle) === 0) {
                return (int) $p->ID;
            }
        }
        return 0;
    }

    public static function install_samples() {
        $created = 0;
        foreach (self::get_samples() as $sample) {
            if (self::find_installed_id($sample['title']) > 0) {
                continue;
            }
            $post_id = wp_insert_post(array(
                'post_type'   => SHANCB_CPT::POST_TYPE,
                'post_title'  => $sample['title'],
                'post_status' => 'publish',
            ));
            if ($post_id && !is_wp_error($post_id)) {
                update_post_meta($post_id, SHANCB_CPT::META_KEY, $sample['config']);
                $created++;
            }
        }
        return $created;
    }

    public static function on_activate() {
        SHANCB_CPT::register_post_type();
        $existing = get_posts(array(
            'post_type'      => SHANCB_CPT::POST_TYPE,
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
        if (!$screen || $screen->post_type !== SHANCB_CPT::POST_TYPE || $screen->base !== 'edit') {
            return;
        }
        $url = wp_nonce_url(admin_url('admin-post.php?action=shancb_install_samples'), 'shancb_install_samples');
        echo '<div class="notice notice-info is-dismissible"><p>';
        echo '<strong>' . esc_html__('Shanuman Calculator Builder:', 'shanuman-calculator-builder') . '</strong> ';
        echo esc_html__('Want starter templates?', 'shanuman-calculator-builder') . ' ';
        echo '<a href="' . esc_url($url) . '" class="button button-secondary shancb-notice-btn">' . esc_html__('Install 6 Starter Calculators', 'shanuman-calculator-builder') . '</a>';
        echo '</p></div>';
    }

    public static function handle_install_samples() {
        if (!current_user_can('edit_posts') || !check_admin_referer('shancb_install_samples')) {
            wp_die(esc_html__('Unauthorized request.', 'shanuman-calculator-builder'));
        }
        self::install_samples();
        wp_safe_redirect(admin_url('edit.php?post_type=' . SHANCB_CPT::POST_TYPE));
        exit;
    }
}
