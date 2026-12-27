<?php
/**
 * Standalone KigoCloud admin page.
 *
 * Registered as a top-level menu item with a dashicons-cloud icon and
 * laid out as a tabbed Settings page using WordPress native nav-tab
 * styling. No React, no build step, works on WP 5.5+.
 *
 * Each tab renders into the same wrap; navigation is via ?tab= query
 * param and the form posts to options.php through the Settings API.
 *
 * @package Woo_KigoCloud
 * @since   2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Woo_KigoCloud_Admin_Page
{
    const PAGE_SLUG  = 'kigocloud';
    const CAPABILITY = 'manage_woocommerce';
    const NONCE      = 'kigocloud_settings_nonce';

    /**
     * manage_woocommerce exists only with WooCommerce; on a site without it
     * the page is for whoever manages the site's settings.
     *
     * @return string
     */
    public static function capability()
    {
        return Woo_KigoCloud::has_woocommerce() ? self::CAPABILITY : 'manage_options';
    }

    public function register_menu()
    {
        add_menu_page(
            __('KigoCloud', 'kigocloud-for-woocommerce'),
            __('KigoCloud', 'kigocloud-for-woocommerce'),
            self::capability(),
            self::PAGE_SLUG,
            array($this, 'render_page'),
            'dashicons-cloud',
            56
        );
    }

    public function register_settings()
    {
        // Everything lives under a single option group so the whole
        // admin page is a single form with one Save button and one
        // POST to options.php that saves every option in one shot.
        $opts_by_group = $this->settings_map();
        if (!Woo_KigoCloud::has_woocommerce()) {
            // Only the login is on the page. options.php empties every registered
            // option missing from the form, so the shop settings are not registered:
            // they stay as they are for the day WooCommerce is switched on.
            $opts_by_group = array(
                'kigocloud_connection' => array_diff($opts_by_group['kigocloud_connection'], array('kigocloud_pin')),
                'kigocloud_pricelist'  => $opts_by_group['kigocloud_pricelist'],
            );
        }
        $sanitizers    = $this->sanitizers();
        foreach ($opts_by_group as $opts) {
            foreach ($opts as $opt) {
                // Every option is a string; sanitizers() names the ones that need more than sanitize_text_field.
                $sanitize_callback = isset($sanitizers[$opt]) ? $sanitizers[$opt] : 'sanitize_text_field';
                register_setting('kigocloud_settings', $opt, array(
                    'type'              => 'string',
                    'sanitize_callback' => $sanitize_callback,
                ));
            }
        }

        if (function_exists('WC') && WC()->payment_gateways) {
            foreach (WC()->payment_gateways->payment_gateways() as $gateway) {
                if ('yes' !== $gateway->enabled) {
                    continue;
                }
                $gid = esc_attr($gateway->id);
                register_setting('kigocloud_settings', 'kigocloud_payment_type-' . $gid, array(
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ));
                // Since 2.4.0 the rules replace the document type, Trigger on and Send PDF of the method.
                // Those are no longer on the form and no longer registered, so saving leaves them as they
                // are: the rules are read from them until the first save, and an older version still works.
                $rulesOption = Woo_KigoCloud_Rules::OPTION . $gid;
                register_setting('kigocloud_settings', $rulesOption, array(
                    'type'              => 'string',
                    // WordPress passes the callback only the value
                    'sanitize_callback' => function ($value) use ($rulesOption) {
                        return Woo_KigoCloud_Rules::sanitize($value, $rulesOption);
                    },
                ));
            }
        }
    }

    /**
     * Options that need more than sanitize_text_field.
     *
     * @return array option name => callback
     */
    private function sanitizers()
    {
        return array(
            // Kept as typed: a password may contain characters sanitize_text_field would strip.
            'kigocloud_password'                => array(__CLASS__, 'sanitize_password'),
            'kigocloud_api_key'                 => array(__CLASS__, 'sanitize_api_key'),
            'kigocloud_email_from'              => 'sanitize_email',
            'kigocloud_reply_to'                => 'sanitize_email',
            'kigocloud_custom_mapping'          => 'sanitize_textarea_field',
            'kigocloud_pricelist_credit'        => array(__CLASS__, 'sanitize_yes_no'),
        );
    }

    /**
     * A checkbox: '1' when ticked, '0' otherwise (an unticked box is not in the POST).
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitize_yes_no($value)
    {
        return ('1' === (string) $value) ? '1' : '0';
    }

    /**
     * @param mixed $value
     * @return string
     */
    public static function sanitize_password($value)
    {
        if (!is_scalar($value)) {
            return '';
        }
        // Control characters and line breaks cannot be part of a password typed into a single-line field.
        return trim(preg_replace('/[\x00-\x1F\x7F]/', '', (string) $value));
    }

    /**
     * The key field is shown empty (the page never prints the key), so an empty
     * field on Save keeps the saved key; "Remove the saved key" clears it.
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitize_api_key($value)
    {
        $value = is_scalar($value) ? preg_replace('/[\x00-\x20\x7F]/', '', (string) $value) : '';
        if ($value !== '' || !Woo_KigoCloud_Request::is_settings_save()) {
            return $value;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php checks the nonce
        if (!empty($_POST['kigocloud_api_key_remove'])) {
            return '';
        }

        return (string) get_option('kigocloud_api_key', '');
    }

    /**
     * @param string $key
     * @return string the start of the key and an ellipsis, as Kigo.Cloud lists keys
     */
    public static function mask_api_key($key)
    {
        $key = (string) $key;

        return $key === '' ? '' : substr($key, 0, 12) . '…';
    }

    public function enqueue_admin_css($hook)
    {
        if (strpos($hook, self::PAGE_SLUG) === false) {
            return;
        }
        $inline = '
            .kigocloud-admin .nav-tab-wrapper { margin-bottom: 1.5em; }
            .kigocloud-admin .kc-card {
                background: #fff;
                border: 1px solid #c3c4c7;
                border-radius: 4px;
                padding: 16px 20px;
                margin-bottom: 16px;
                box-shadow: 0 1px 1px rgba(0,0,0,.04);
            }
            .kigocloud-admin .kc-card h2 {
                margin-top: 0;
                padding-bottom: 8px;
                border-bottom: 1px solid #f0f0f1;
                font-size: 14px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: .04em;
                color: #50575e;
            }
            .kigocloud-admin .kc-card p.kc-desc { color: #50575e; margin: 0 0 1em; }
            .kigocloud-admin .kc-or td { padding: 18px 0 6px; }
            .kigocloud-admin .kc-or-line {
                display: flex; align-items: center; gap: 12px;
                color: #50575e; font-weight: 600; text-transform: uppercase; letter-spacing: .04em;
            }
            .kigocloud-admin .kc-or-line::before,
            .kigocloud-admin .kc-or-line::after { content: ""; flex: 1; border-top: 2px solid #c3c4c7; }
            .kigocloud-admin .kc-legacy-title td { padding: 6px 0 0; }
            .kigocloud-admin .kc-legacy-title strong { font-size: 14px; }
            .kigocloud-admin .kc-legacy-title p { color: #50575e; margin: 4px 0 0; }
            .kigocloud-admin .kc-key-saved {
                display: flex; align-items: flex-start; gap: 10px; max-width: 480px;
                padding: 12px 14px; background: #edfaef; border: 1px solid #b8e6bf;
                border-left: 4px solid #00a32a; border-radius: 4px;
            }
            .kigocloud-admin .kc-key-saved .dashicons { color: #00a32a; font-size: 24px; width: 24px; height: 24px; }
            .kigocloud-admin .kc-key-saved strong { font-size: 14px; color: #1d2327; }
            .kigocloud-admin .kc-key-saved-code { margin-top: 4px; color: #50575e; }
            .kigocloud-admin .kc-key-saved code { background: #fff; }
            .kigocloud-admin details.kc-key-change { margin-top: 10px; }
            .kigocloud-admin details.kc-key-change > summary,
            .kigocloud-admin details.kc-legacy > summary { cursor: pointer; color: #2271b1; }
            .kigocloud-admin details.kc-key-change[open] > summary { margin-bottom: 8px; }
            .kigocloud-admin details.kc-legacy {
                margin-top: 16px; padding-top: 14px; border-top: 1px solid #f0f0f1;
            }
            .kigocloud-admin details.kc-legacy > summary strong { color: #50575e; font-weight: 600; }
            .kigocloud-admin details.kc-legacy > summary span { color: #646970; margin-left: 6px; }
            .kigocloud-admin .form-table th { padding: 14px 10px 14px 0; width: 220px; }
            .kigocloud-admin .form-table td input[type=text],
            .kigocloud-admin .form-table td input[type=email],
            .kigocloud-admin .form-table td input[type=password],
            .kigocloud-admin .form-table td input[type=url],
            .kigocloud-admin .form-table td textarea {
                width: 100%; max-width: 480px;
            }
            .kigocloud-admin .form-table td textarea { min-height: 120px; font-family: Consolas, monospace; }
            .kigocloud-admin .kc-status-ok { color: #00a32a; font-weight: 600; }
            .kigocloud-admin .kc-status-bad { color: #d63638; font-weight: 600; }
            .kigocloud-admin .kc-gateway-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
            .kigocloud-admin .kc-gateway-table th,
            .kigocloud-admin .kc-gateway-table td {
                padding: 10px; border-bottom: 1px solid #f0f0f1; text-align: left; vertical-align: middle;
            }
            .kigocloud-admin .kc-gateway-table th { background: #f6f7f7; }
            .kigocloud-admin .kc-gateway-table select { width: 100%; }
            /* Payment method: as wide as its longest option (Transaction account), never cut */
            .kigocloud-admin .kc-gateway-table .kc-col-payment { width: 1%; white-space: nowrap; }
            .kigocloud-admin .kc-gateway-table td.kc-col-payment select { width: auto; min-width: 100%; }
            .kigocloud-admin .kc-gateway-table td { vertical-align: top; }
            .kigocloud-admin .kc-gateway-table td.kc-rules { background: #f6fbff; }
            .kigocloud-admin .kc-rule { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; }
            .kigocloud-admin .kc-rule .kc-rule-when { color: #50575e; white-space: nowrap; }
            .kigocloud-admin .kc-gateway-table .kc-rule select { width: auto; min-width: 0; flex: 1 1 auto; max-width: 220px; }
            .kigocloud-admin .kc-rule .kc-rule-arrow { color: #2271b1; font-weight: 600; }
            .kigocloud-admin .kc-rule .kc-rule-remove { border: 0; background: none; color: #b32d2e; font-size: 18px; line-height: 1; cursor: pointer; padding: 0 4px; }
            .kigocloud-admin .kc-rules-none { color: #646970; margin: 0 0 6px; }
            .kigocloud-admin .kc-logs { width: 100%; border-collapse: collapse; font-size: 12px; }
            .kigocloud-admin .kc-logs th, .kigocloud-admin .kc-logs td { padding: 6px 8px; border-bottom: 1px solid #f0f0f1; vertical-align: top; }
            .kigocloud-admin .kc-logs th { background: #f6f7f7; text-align: left; }
            .kigocloud-admin .kc-logs .kc-method { font-family: Consolas, monospace; color: #2271b1; }
            .kigocloud-admin .kc-empty { color: #8c8f94; padding: 1em 0; font-style: italic; }
            .kigocloud-admin .kc-version-pill {
                display: inline-block; background: #f0f0f1; color: #50575e;
                padding: 2px 8px; border-radius: 10px; font-size: 11px;
                font-weight: 600; vertical-align: middle; margin-left: 6px;
            }
            .kigocloud-admin .kc-preview {
                border: 1px solid #dcdcde; border-radius: 6px;
                background: #f6f7f7; padding: 18px 20px; margin-top: 8px;
                max-width: 520px;
            }
            .kigocloud-admin .kc-preview-label {
                font-size: 11px; text-transform: uppercase;
                color: #8c8f94; font-weight: 600; letter-spacing: .04em;
                margin-bottom: 8px;
            }
            .kigocloud-admin .kc-preview-field {
                background: #fff; border: 1px solid #c3c4c7;
                border-radius: 4px; padding: 8px 10px;
                margin-bottom: 10px; font-size: 13px;
                display: flex; flex-direction: column;
            }
            .kigocloud-admin .kc-preview-field strong {
                font-size: 11px; color: #50575e;
                font-weight: 500; margin-bottom: 2px;
            }
            .kigocloud-admin .kc-preview-field .kc-placeholder {
                color: #a7aaad; font-style: italic;
            }
            .kigocloud-admin .kc-preview-field.kc-req strong::after {
                content: " *"; color: #d63638;
            }
            .kigocloud-admin .kc-preview-toggle {
                background: #fff; border: 1px solid #c3c4c7;
                border-radius: 4px; padding: 10px;
                margin-bottom: 10px; font-size: 13px;
                display: flex; align-items: center; gap: 8px;
            }
            .kigocloud-admin .kc-preview-toggle::before {
                content: ""; width: 16px; height: 16px;
                border: 1px solid #8c8f94; border-radius: 3px;
                display: inline-block; background: #fff;
            }
            .kigocloud-admin .kc-test-result {
                margin-top: 10px; padding: 8px 12px; border-radius: 4px;
                font-size: 13px; max-width: 520px;
            }
            .kigocloud-admin .kc-test-running { background: #f0f6fc; color: #2271b1; border: 1px solid #2271b1; }
            .kigocloud-admin .kc-test-ok      { background: #edfaef; color: #00a32a; border: 1px solid #00a32a; }
            .kigocloud-admin .kc-test-bad     { background: #fcf0f1; color: #d63638; border: 1px solid #d63638; }
            .kigocloud-admin .kigocloud-save-row {
                position: sticky; bottom: 0; z-index: 5;
                background: rgba(240, 240, 241, .92); backdrop-filter: blur(6px);
                margin: 0 -20px -20px;
                padding: 12px 20px;
                border-top: 1px solid #c3c4c7;
                display: flex; align-items: center; gap: 14px;
            }
            .kigocloud-admin .kigocloud-save-hint { color: #50575e; font-size: 12px; }
            .kigocloud-admin .nav-tab { cursor: pointer; }
            .kigocloud-admin .kigocloud-tab-pane[hidden] { display: none; }
        ';
        wp_register_style('kigocloud-admin', false, array(), Woo_KigoCloud::PLUGIN_VERSION);
        wp_enqueue_style('kigocloud-admin');
        wp_add_inline_style('kigocloud-admin', $inline);

        wp_enqueue_script(
            'kigocloud-admin',
            WOO_KIGOCLOUD_PLUGIN_URL . 'admin/js/kigocloud-admin.js',
            array(),
            Woo_KigoCloud::PLUGIN_VERSION,
            true
        );
    }

    public function render_page()
    {
        if (!current_user_can(self::capability())) {
            return;
        }
        // Right after an update nothing has read the licence yet: read it now,
        // so the tabs show what it allows without a Save first.
        Woo_KigoCloud_Licence::maybe_refresh();
        $tabs = $this->tabs();
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- only picks the visible tab and the saved notice.
        $current = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'connection';
        if (!isset($tabs[$current])) {
            $current = 'connection';
        }

        // settings-updated message (options.php redirects with ?settings-updated=true)
        $settings_saved = isset($_GET['settings-updated']) && sanitize_key(wp_unslash($_GET['settings-updated'])) === 'true';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        ?>
        <div class="wrap kigocloud-admin">
            <h1>
                <?php echo esc_html__('KigoCloud for WooCommerce', 'kigocloud-for-woocommerce'); ?>
                <span class="kc-version-pill">v<?php echo esc_html(Woo_KigoCloud::PLUGIN_VERSION); ?></span>
            </h1>

            <?php if ($settings_saved): ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong><?php esc_html_e('Settings saved.', 'kigocloud-for-woocommerce'); ?></strong></p>
                </div>
            <?php endif; ?>

            <nav class="nav-tab-wrapper">
                <?php foreach ($tabs as $slug => $label): ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE_SLUG . '&tab=' . $slug)); ?>"
                       class="nav-tab <?php echo $current === $slug ? 'nav-tab-active' : ''; ?>"
                       data-tab-target="<?php echo esc_attr($slug); ?>">
                        <?php echo esc_html($label); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>" class="kigocloud-form">
                <?php settings_fields('kigocloud_settings'); ?>
                <input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr(admin_url('admin.php?page=' . self::PAGE_SLUG)); ?>" />

                <div class="kigocloud-tab-content">
                    <?php foreach ($tabs as $slug => $label):
                        $method = 'render_tab_' . $slug;
                        if (!method_exists($this, $method)) {
                            continue;
                        }
                    ?>
                        <div class="kigocloud-tab-pane" data-tab="<?php echo esc_attr($slug); ?>"<?php echo ($slug === $current) ? '' : ' style="display:none;"'; ?>>
                            <?php $this->{$method}(); ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="kigocloud-save-row">
                    <?php submit_button(__('Save all settings', 'kigocloud-for-woocommerce'), 'primary', 'submit', false); ?>
                    <span class="kigocloud-save-hint"><?php esc_html_e('One Save covers every tab.', 'kigocloud-for-woocommerce'); ?></span>
                </p>
            </form>
        </div>
        <?php
    }

    // ---------- helpers ----------

    private function tabs()
    {
        if (!Woo_KigoCloud::has_woocommerce()) {
            // A site without a shop: login and the price list on the site.
            return array(
                'connection' => __('Connection', 'kigocloud-for-woocommerce'),
                'pricelist'  => __('Price list', 'kigocloud-for-woocommerce'),
                'logs'       => __('Logs', 'kigocloud-for-woocommerce'),
                'about'      => __('About', 'kigocloud-for-woocommerce'),
            );
        }

        return array(
            'connection' => __('Connection', 'kigocloud-for-woocommerce'),
            'orders'     => __('Orders', 'kigocloud-for-woocommerce'),
            'prices'     => __('Prices', 'kigocloud-for-woocommerce'),
            'pricelist'  => __('Price list', 'kigocloud-for-woocommerce'),
            'r1'         => __('R1', 'kigocloud-for-woocommerce'),
            'email'      => __('Email', 'kigocloud-for-woocommerce'),
            'mapping'    => __('Mapping', 'kigocloud-for-woocommerce'),
            'logs'       => __('Logs', 'kigocloud-for-woocommerce'),
            'about'      => __('About', 'kigocloud-for-woocommerce'),
        );
    }

    private function settings_map()
    {
        return array(
            // kigocloud_api_url is deliberately absent: the endpoint is not editable
            // from the admin screen, see Woo_KigoCloud_Request::resolveApiUrl().
            'kigocloud_connection' => array(
                'kigocloud_api_key',
                'kigocloud_username',
                'kigocloud_password',
                'kigocloud_pin',
            ),
            'kigocloud_orders' => array(
                'kigocloud_shipping_reference',
                'kigocloud_fill_empty_sku',
                'kigocloud_english_for_foreign',
            ),
            'kigocloud_prices' => array(
                'kigocloud_show_anchor_price',
            ),
            'kigocloud_r1' => array(
                'kigocloud_vat_invoices',
                'kigocloud_require_billing_company',
            ),
            'kigocloud_email' => array(
                'kigocloud_email_from_name',
                'kigocloud_email_from',
                'kigocloud_reply_to',
            ),
            'kigocloud_mapping' => array(
                'kigocloud_custom_mapping',
            ),
            'kigocloud_pricelist' => array(
                'kigocloud_pricelist_credit',
            ),
        );
    }

    /**
     * No-op helpers. The whole admin page is now a single form rendered
     * once in render_page(); per-tab open_form / close_form would produce
     * nested forms which break submit. Keep the methods so the rest of
     * the file can call them without if-checks.
     */
    private function open_form($option_group) {}
    private function close_form($submit_label = null) {}

    private function text_field($key, $label, $args = array())
    {
        $defaults = array(
            'type'        => 'text',
            'placeholder' => '',
            'description' => '',
            'default'     => '',
        );
        $args  = array_merge($defaults, $args);
        $value = get_option($key, $args['default']);
        ?>
        <tr>
            <th scope="row"><label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
            <td>
                <input type="<?php echo esc_attr($args['type']); ?>"
                       id="<?php echo esc_attr($key); ?>"
                       name="<?php echo esc_attr($key); ?>"
                       value="<?php echo esc_attr($value); ?>"
                       placeholder="<?php echo esc_attr($args['placeholder']); ?>" />
                <?php if ($args['description'] !== ''): ?>
                    <p class="description"><?php echo wp_kses_post($args['description']); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    private function select_field($key, $label, $options, $args = array())
    {
        $defaults = array('description' => '', 'default' => '');
        $args  = array_merge($defaults, $args);
        $value = (string) get_option($key, $args['default']);
        ?>
        <tr>
            <th scope="row"><label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
            <td>
                <select id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>">
                    <?php foreach ($options as $val => $opt_label): ?>
                        <option value="<?php echo esc_attr($val); ?>"<?php selected((string) $val, $value); ?>>
                            <?php echo esc_html($opt_label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($args['description'] !== ''): ?>
                    <p class="description"><?php echo wp_kses_post($args['description']); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    private function textarea_field($key, $label, $args = array())
    {
        $defaults = array('description' => '', 'default' => '', 'placeholder' => '');
        $args  = array_merge($defaults, $args);
        $value = get_option($key, $args['default']);
        ?>
        <tr>
            <th scope="row"><label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
            <td>
                <textarea id="<?php echo esc_attr($key); ?>"
                          name="<?php echo esc_attr($key); ?>"
                          placeholder="<?php echo esc_attr($args['placeholder']); ?>"><?php echo esc_textarea($value); ?></textarea>
                <?php if ($args['description'] !== ''): ?>
                    <p class="description"><?php echo wp_kses_post($args['description']); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    // ---------- tabs ----------

    private function render_tab_connection()
    {
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('API credentials', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc"><?php esc_html_e('Login used to talk to KigoCloud. The endpoint is fixed and shown on the About tab.', 'kigocloud-for-woocommerce'); ?></p>
            <?php if (Woo_KigoCloud::has_woocommerce()): ?>
            <p class="kc-desc"><?php esc_html_e('Nothing is sent to KigoCloud until an API key, or a username and a password, are saved here and a payment method has a document type on the Orders tab.', 'kigocloud-for-woocommerce'); ?></p>
            <?php else: ?>
            <p class="kc-desc"><?php esc_html_e('WooCommerce is not active, so the plugin only publishes your Kigo.Cloud price list on this site (Price list tab). The login is used to read the price list address from your Kigo.Cloud licence; nothing is sent to Kigo.Cloud.', 'kigocloud-for-woocommerce'); ?></p>
            <?php endif; ?>
            <?php $this->open_form('kigocloud_connection'); ?>
            <table class="form-table" role="presentation">
                <?php
                $accepts_key = Woo_KigoCloud_Request::accepts_api_key();
                $saved_key   = '';
                if ($accepts_key) {
                    $saved_key = trim((string) get_option('kigocloud_api_key', ''));
                    ?>
                    <tr>
                        <th scope="row"><label for="kigocloud_api_key"><?php esc_html_e('API key', 'kigocloud-for-woocommerce'); ?></label></th>
                        <td>
                            <?php if ($saved_key !== ''): ?>
                                <?php
                                // A saved key is never shown back, so an empty field looked like
                                // no key at all: the box says plainly that one is saved and in use,
                                // and the field to replace it stays folded away.
                                ?>
                                <div class="kc-key-saved">
                                    <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
                                    <div>
                                        <strong><?php esc_html_e('The API key is saved and used to log in.', 'kigocloud-for-woocommerce'); ?></strong>
                                        <div class="kc-key-saved-code"><?php
                                            printf(
                                                /* translators: %s: start of the saved key, e.g. kgc_7097c7d7… */
                                                esc_html__('Key: %s', 'kigocloud-for-woocommerce'),
                                                '<code>' . esc_html(self::mask_api_key($saved_key)) . '</code>'
                                            );
                                        ?></div>
                                    </div>
                                </div>
                                <details class="kc-key-change">
                                    <summary><?php esc_html_e('Replace or remove the key', 'kigocloud-for-woocommerce'); ?></summary>
                                    <input type="password" id="kigocloud_api_key" name="kigocloud_api_key" value="" autocomplete="new-password"
                                           placeholder="<?php esc_attr_e('New key (leave empty to keep the saved one)', 'kigocloud-for-woocommerce'); ?>" />
                                    <p><label><input type="checkbox" id="kigocloud_api_key_remove" name="kigocloud_api_key_remove" value="1" />
                                        <?php esc_html_e('Remove', 'kigocloud-for-woocommerce'); ?></label></p>
                                    <p class="description"><?php esc_html_e('Recommended. Create the key in Kigo.Cloud under Opcije > Integracije > API ključevi with the permissions Čitanje i pisanje (a read-only key cannot send orders), and choose API ključ under Postavke on the same screen. When a key is saved, the username and password below are not used.', 'kigocloud-for-woocommerce'); ?></p>
                                </details>
                            <?php else: ?>
                            <input type="password" id="kigocloud_api_key" name="kigocloud_api_key" value="" autocomplete="new-password" placeholder="kgc_..." />
                            <p class="description"><?php esc_html_e('Recommended. Create the key in Kigo.Cloud under Opcije > Integracije > API ključevi with the permissions Čitanje i pisanje (a read-only key cannot send orders), and choose API ključ under Postavke on the same screen. When a key is saved, the username and password below are not used.', 'kigocloud-for-woocommerce'); ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php
                    if ($saved_key !== '') {
                        // With a key saved the username and password are not used: they fold
                        // away under one line instead of looking like fields still to fill.
                        ?>
            </table>
            <details class="kc-legacy">
                <summary>
                    <strong><?php esc_html_e('Legacy login: username and password', 'kigocloud-for-woocommerce'); ?></strong>
                    <span><?php esc_html_e('Not used while an API key is saved.', 'kigocloud-for-woocommerce'); ?></span>
                </summary>
            <table class="form-table" role="presentation">
                        <?php
                    } else {
                    // The key and the username + password are two ways to log in, not
                    // three fields to fill: the line makes that visible.
                    ?>
                    <tr class="kc-or">
                        <td colspan="2"><div class="kc-or-line"><?php esc_html_e('or', 'kigocloud-for-woocommerce'); ?></div></td>
                    </tr>
                    <tr class="kc-legacy-title">
                        <td colspan="2">
                            <strong><?php esc_html_e('Legacy login: username and password', 'kigocloud-for-woocommerce'); ?></strong>
                            <p><?php esc_html_e('Only without an API key. Leave both empty when you use an API key.', 'kigocloud-for-woocommerce'); ?></p>
                        </td>
                    </tr>
                    <?php
                    }
                }
                $this->text_field('kigocloud_username', __('API username', 'kigocloud-for-woocommerce'), array(
                    'description' => sprintf(
                        /* translators: %s: link to the Kigo.Cloud website */
                        __('No account yet? See %s.', 'kigocloud-for-woocommerce'),
                        '<a href="https://www.kigocloud.com/fiskalizacija-web-trgovine/" target="_blank" rel="noopener">www.kigocloud.com</a>'
                    ),
                ));
                $this->text_field('kigocloud_password', __('API password', 'kigocloud-for-woocommerce'), array(
                    'type' => 'password',
                ));
                ?>
            </table>
            <?php if ($saved_key !== ''): ?>
            </details>
            <?php endif; ?>
            <?php $this->close_form(); ?>
        </div>
        <?php $this->render_login_check(); ?>
        <?php if (!Woo_KigoCloud::has_woocommerce()) {
            // The demo card is about test orders.
            return;
        } ?>
        <div class="kc-card">
            <h2><?php esc_html_e('Try it with the demo account', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc"><?php esc_html_e('The public Kigo.Cloud demo account shows the whole flow before you have your own account: the order becomes an invoice with a ZKI and a JIR, signed with a test certificate, so it is not a real fiscalized invoice.', 'kigocloud-for-woocommerce'); ?></p>
            <p class="kc-desc"><strong><?php esc_html_e('Anyone can log in to the demo account, so everything sent there, including the name, address and e-mail of the customer, is visible to others. Use it only with test orders and switch to your own account before taking real orders.', 'kigocloud-for-woocommerce'); ?></strong></p>
            <p>
                <button type="button" class="button button-secondary" id="kigocloud-use-demo"
                        data-username="admin_demo" data-password="admin_demo" data-pin="1">
                    <?php esc_html_e('Try with the demo account', 'kigocloud-for-woocommerce'); ?>
                </button>
                <span id="kigocloud-use-demo-hint" style="display:none;">
                    <?php esc_html_e('Demo login filled in. Click Save all settings to use it.', 'kigocloud-for-woocommerce'); ?>
                </span>
            </p>
            <p class="description">
                <?php
                printf(
                    /* translators: %s: link to the Kigo.Cloud login page */
                    esc_html__('The documents can be seen in the demo at %s (username and password admin_demo).', 'kigocloud-for-woocommerce'),
                    '<a href="https://app.kigo.cloud/hr/site/login" target="_blank" rel="noopener">app.kigo.cloud</a>'
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * Whether Kigo.Cloud took the saved login at the last Save.
     */
    private function render_login_check()
    {
        if (!Woo_KigoCloud_Request::has_credentials()) {
            return;
        }
        $check = Woo_KigoCloud_Request::login_check();
        $when = isset($check['time']) ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), (int) $check['time']) : '';
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('Connection check', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc"><?php esc_html_e('Checks the saved login, whichever it is: the API key, or the username and password.', 'kigocloud-for-woocommerce'); ?></p>
            <div id="kigocloud-login-status">
                <?php if (empty($check)): ?>
                    <p><?php esc_html_e('Not checked yet.', 'kigocloud-for-woocommerce'); ?></p>
                <?php elseif (!empty($check['ok'])): ?>
                    <p><span class="kc-status-ok"><?php
                        echo esc_html(sprintf(
                            /* translators: %s: date and time */
                            !empty($check['key']) ? __('Kigo.Cloud accepted the API key on %s.', 'kigocloud-for-woocommerce') : __('Kigo.Cloud accepted the username and password on %s.', 'kigocloud-for-woocommerce'),
                            $when
                        ));
                    ?></span></p>
                <?php else: ?>
                    <p><span class="kc-status-bad"><?php
                        echo esc_html(sprintf(
                            /* translators: %s: date and time */
                            __('Kigo.Cloud refused the login on %s. Orders are not sent until this is fixed.', 'kigocloud-for-woocommerce'),
                            $when
                        ));
                    ?></span></p>
                    <p><strong><?php echo esc_html(Woo_KigoCloud_Request::describe_error(isset($check['message']) ? $check['message'] : '')); ?></strong></p>
                <?php endif; ?>
            </div>
            <p>
                <button type="button" class="button button-secondary" id="kigocloud-check-login"
                        data-nonce="<?php echo esc_attr(wp_create_nonce('kigocloud_check_login')); ?>"
                        data-running-label="<?php esc_attr_e('Asking Kigo.Cloud...', 'kigocloud-for-woocommerce'); ?>">
                    <?php esc_html_e('Test connection', 'kigocloud-for-woocommerce'); ?>
                </button>
            </p>
            <div id="kigocloud-check-login-result" class="kc-test-result" style="display:none;"></div>
            <?php if (Woo_KigoCloud::has_woocommerce()): ?>
            <p class="description"><?php esc_html_e('A new login is checked after Save all settings. The plugin also checks it when this page opens and at every save. Whether the key may send orders shows the test on the R1 tab, which sends a test offer.', 'kigocloud-for-woocommerce'); ?></p>
            <?php else: ?>
            <p class="description"><?php esc_html_e('A new login is checked after Save all settings. The plugin also checks it when this page opens and at every save.', 'kigocloud-for-woocommerce'); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_tab_prices()
    {
        ?>
        <h2><?php esc_html_e('Prices', 'kigocloud-for-woocommerce'); ?></h2>
        <table class="form-table" role="presentation">
            <?php
            $this->select_field('kigocloud_show_anchor_price', __('Base price (anchor price)', 'kigocloud-for-woocommerce'), array(
                '0' => __('Do not show', 'kigocloud-for-woocommerce'),
                '1' => __('Show below the product price', 'kigocloud-for-woocommerce'),
            ), array(
                'default'     => '0',
                'description' => __('Pravilnik o isticanju bazne cijene proizvoda (NN 132/2026): the base price (bazna cijena, also called anchor price), the price that applied on the reference day, is shown under the retail price as "Bazna cijena (10. 9. 2026.): 12,00 €". The plugin reads it from Kigo.Cloud (Sidrene cijene, newest reference day) every morning, by itself.', 'kigocloud-for-woocommerce'),
            ));
            $this->render_anchor_source();
            ?>
        </table>
        <?php
    }

    /**
     * Where the anchor prices come from, or why Kigo.Cloud gave none (package,
     * publication off, anchor prices not in use).
     */
    private function render_anchor_source()
    {
        if ('1' !== (string) get_option('kigocloud_show_anchor_price', '0')) {
            return;
        }
        $source = Woo_KigoCloud_Pricelist::anchor_source();
        $reason = isset($source['reason']) ? (string) $source['reason'] : 'never';
        if (!Woo_KigoCloud_Licence::allows_anchor()) {
            $source = array();
            $reason = 'licence';
        }
        $reasons = array(
            'empty'         => __('Kigo.Cloud has no anchor prices: switch on a reference day in Opcije > Šifrarnici > Sidrene cijene and fill in its prices.', 'kigocloud-for-woocommerce'),
            'never'         => __('Save the settings: the plugin then reads the anchor prices from Kigo.Cloud.', 'kigocloud-for-woocommerce'),
            'licence'       => __('Anchor prices are not switched on in Kigo.Cloud (Moduli > Sidrene cijene), so the shop shows none.', 'kigocloud-for-woocommerce'),
        );
        ?>
        <tr>
            <th scope="row"><?php esc_html_e('Base prices (anchor prices)', 'kigocloud-for-woocommerce'); ?></th>
            <td>
                <?php if ($reason === '' && !empty($source['pushed'])): ?>
                    <p><span class="kc-status-ok"><?php
                        echo esc_html(sprintf(
                            /* translators: 1: number of products, 2: date and time */
                            __('%1$d products have the base price that Kigo.Cloud writes to them with the product sync, checked on %2$s.', 'kigocloud-for-woocommerce'),
                            isset($source['count']) ? (int) $source['count'] : 0,
                            wp_date(get_option('date_format') . ' ' . get_option('time_format'), isset($source['time']) ? (int) $source['time'] : time())
                        ));
                    ?></span></p>
                    <p class="description"><?php esc_html_e('The plugin then does not read the item list from Kigo.Cloud every hour. When a product without a base price from Kigo.Cloud appears, it reads the base price by the product SKU again.', 'kigocloud-for-woocommerce'); ?></p>
                <?php elseif ($reason === ''): ?>
                    <?php $stale = isset($source['time']) && (time() - (int) $source['time']) > Woo_KigoCloud_Pricelist::STALE_AFTER; ?>
                    <p><span class="<?php echo $stale ? 'kc-status-bad' : 'kc-status-ok'; ?>"><?php
                        echo esc_html(sprintf(
                            /* translators: 1: number of items, 2: date and time */
                            __('%1$d items, read from Kigo.Cloud (Sidrene cijene, newest reference day) on %2$s.', 'kigocloud-for-woocommerce'),
                            isset($source['count']) ? (int) $source['count'] : 0,
                            wp_date(get_option('date_format') . ' ' . get_option('time_format'), isset($source['time']) ? (int) $source['time'] : time())
                        ));
                    ?></span></p>
                    <p class="description"><?php esc_html_e('Read again every hour, for its SKU when a product is saved, and when these settings are saved. The shop shows the base price of the Kigo.Cloud item whose code (šifra) is the same as the product SKU; the product edit screen shows it under the price.', 'kigocloud-for-woocommerce'); ?></p>
                <?php elseif (isset($reasons[$reason])): ?>
                    <p><span class="kc-status-bad"><?php echo esc_html($reasons[$reason]); ?></span></p>
                <?php else: ?>
                    <p><span class="kc-status-bad"><?php esc_html_e('The anchor prices could not be read from Kigo.Cloud.', 'kigocloud-for-woocommerce'); ?></span>
                        <?php echo esc_html(Woo_KigoCloud_Request::describe_error(isset($source['message']) ? $source['message'] : '')); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    private function render_tab_pricelist()
    {
        $base = Woo_KigoCloud_Pricelist::base_url();
        $status = Woo_KigoCloud_Pricelist::status();
        $checked = Woo_KigoCloud_Pricelist::checked();
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('Price list on your own website', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc"><?php esc_html_e('Croatian law requires the price list to be published on your own website: a price list of goods and, if you sell services, a price list of services, and a changed price list by 11:00 on the day of the change. The plugin takes the price list addresses from your Kigo.Cloud licence, checks them every hour, downloads a price list as soon as Kigo.Cloud publishes a changed one, and keeps every replaced price list for 30 days. Put the [kigo_cjenik] shortcode on your page to show it.', 'kigocloud-for-woocommerce'); ?></p>
            <table class="form-table" role="presentation">
                <?php
                $licence_url = Woo_KigoCloud_Licence::price_list_url();
                $allowed     = Woo_KigoCloud_Licence::allows_price_list();
                if ($licence_url === '') {
                    $reasons = array(
                        'package'       => __('The price list on your own website is part of the Standard package and above. Your Kigo.Cloud package does not have it.', 'kigocloud-for-woocommerce'),
                        'not_in_use'    => __('Anchor prices are not switched on in Kigo.Cloud (Moduli > Sidrene cijene).', 'kigocloud-for-woocommerce'),
                        'not_published' => __('Kigo.Cloud does not publish the price list yet: in Kigo.Cloud, Sidrene cijene > Cjenik za objavu, switch on the publication, then click Save all settings here.', 'kigocloud-for-woocommerce'),
                    );
                    $reason = Woo_KigoCloud_Licence::price_list_reason();
                    if ($allowed === null) {
                        $read = Woo_KigoCloud_Licence::get();
                        $text = !Woo_KigoCloud_Request::has_credentials()
                            ? __('Enter the API key on the Connection tab and save: the plugin then reads the price list from your Kigo.Cloud licence.', 'kigocloud-for-woocommerce')
                            : trim(__('The Kigo.Cloud licence could not be read.', 'kigocloud-for-woocommerce') . ' ' . (isset($read['message']) ? Woo_KigoCloud_Request::describe_error($read['message']) : ''));
                    } else {
                        $text = isset($reasons[$reason]) ? $reasons[$reason] : __('Kigo.Cloud gives no price list address.', 'kigocloud-for-woocommerce');
                    }
                    ?>
                    <tr>
                        <th scope="row"><?php esc_html_e('Price list', 'kigocloud-for-woocommerce'); ?></th>
                        <td><p><span class="kc-status-bad"><?php echo esc_html($text); ?></span></p></td>
                    </tr>
                    <?php
                }
                ?>
                <tr>
                    <th scope="row"><?php esc_html_e('Link to Kigo.Cloud', 'kigocloud-for-woocommerce'); ?></th>
                    <td>
                        <input type="hidden" name="kigocloud_pricelist_credit" value="0" />
                        <label for="kigocloud_pricelist_credit">
                            <input type="checkbox" id="kigocloud_pricelist_credit" name="kigocloud_pricelist_credit" value="1"<?php checked('1', (string) get_option('kigocloud_pricelist_credit', '0')); ?> />
                            <?php esc_html_e('Show "Price list made with Kigo.Cloud" with a link to kigocloud.com below the price list', 'kigocloud-for-woocommerce'); ?>
                        </label>
                        <p class="description"><?php esc_html_e('Off by default. When ticked, a small line with a link to www.kigocloud.com appears under the [kigo_cjenik] price list on your public page. The price list works the same either way.', 'kigocloud-for-woocommerce'); ?></p>
                    </td>
                </tr>
            </table>
            <?php if ($base !== ''): ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Shortcode', 'kigocloud-for-woocommerce'); ?></th>
                        <td>
                            <p><code>[kigo_cjenik]</code></p>
                            <p class="description"><?php esc_html_e('Options, all optional: header="no", logo="no", current="no", archive="no", note="no" hide that part; title="..." own title; limit="7" at most 7 rows of published price lists; style="none" leaves the look to the theme; class="..." own CSS class. Example: [kigo_cjenik logo="no" limit="7"]', 'kigocloud-for-woocommerce'); ?></p>
                            <p class="description"><?php esc_html_e('Every part has its own CSS class, so the theme can hide or restyle it: .kc-head (company heading), .kc-logo, .kc-doc-title, .kc-current (current price list), .kc-archive (published price lists), .kc-note. Example: .kigo-cjenik .kc-logo { display: none; }', 'kigocloud-for-woocommerce'); ?></p>
                            <p class="description"><?php esc_html_e('Put it on the page of your site where the price list belongs (for example a page Cjenik linked from the footer). It shows the current price lists of goods and services and those replaced in the last 30 days.', 'kigocloud-for-woocommerce'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Files', 'kigocloud-for-woocommerce'); ?></th>
                        <td>
                            <?php if (Woo_KigoCloud_Pricelist::current_kinds()): ?>
                                <?php foreach (Woo_KigoCloud_Pricelist::current_kinds() as $kind): ?>
                                    <p><strong><?php echo esc_html($kind === 'usluge' ? __('Price list of services', 'kigocloud-for-woocommerce') : __('Price list of goods', 'kigocloud-for-woocommerce')); ?></strong></p>
                                    <?php foreach (array('csv', 'xml') as $format): ?>
                                        <?php if (Woo_KigoCloud_Pricelist::url($format, $kind) !== ''): ?>
                                            <p><a href="<?php echo esc_url(Woo_KigoCloud_Pricelist::url($format, $kind)); ?>" target="_blank" rel="noopener"><code><?php echo esc_html(basename(Woo_KigoCloud_Pricelist::path($format, $kind))); ?></code></a></p>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p><span class="kc-status-bad"><?php esc_html_e('not downloaded yet', 'kigocloud-for-woocommerce'); ?></span></p>
                            <?php endif; ?>
                            <p class="description"><?php esc_html_e('The current files, each under the name the Pravilnik prescribes. The page with [kigo_cjenik] is the place of the price list on your site: give its address to inspectors and price crawlers, a changed price list always comes to that page.', 'kigocloud-for-woocommerce'); ?></p>
                            <p class="description"><?php esc_html_e('A new file only when Kigo.Cloud publishes a changed price list, under the name the Pravilnik prescribes. A replaced file stays available for 30 days (the Pravilnik asks for 15) and is then deleted by the plugin.', 'kigocloud-for-woocommerce'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Last check', 'kigocloud-for-woocommerce'); ?></th>
                        <td>
                            <?php if ($checked > 0 && Woo_KigoCloud_Pricelist::has_files()): ?>
                                <span class="<?php echo Woo_KigoCloud_Pricelist::is_current(Woo_KigoCloud_Pricelist::STALE_AFTER) ? 'kc-status-ok' : 'kc-status-bad'; ?>"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $checked)); ?></span>
                            <?php else: ?>
                                <span class="kc-status-bad"><?php esc_html_e('not downloaded yet', 'kigocloud-for-woocommerce'); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($status['message'])): ?>
                                <p class="description"><?php echo esc_html($status['message']); ?></p>
                            <?php endif; ?>
                            <p class="description"><?php esc_html_e('Checked with Kigo.Cloud automatically every hour, and on a visit to the price list page after an hour without a check. Save the settings to check right away.', 'kigocloud-for-woocommerce'); ?></p>
                        </td>
                    </tr>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_tab_orders()
    {
        $this->render_tax_rounding_warning();
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('Order options', 'kigocloud-for-woocommerce'); ?></h2>
            <?php $this->open_form('kigocloud_orders'); ?>
            <table class="form-table" role="presentation">
                <?php
                // Not part of the login: the employee the documents are issued under.
                $this->text_field('kigocloud_pin', __('Employee PIN', 'kigocloud-for-woocommerce'), array(
                    'default'     => '1',
                    'description' => __('PIN of the KigoCloud employee the invoices and offers for the orders are issued under.', 'kigocloud-for-woocommerce'),
                ));
                $this->text_field('kigocloud_shipping_reference', __('Shipping reference', 'kigocloud-for-woocommerce'), array(
                    'placeholder' => 'shipping',
                    'description' => __('KigoCloud service code (Šifra) for the shipping line of every order, whatever the shipping method. Leave blank for "shipping". The price is always the order\'s.', 'kigocloud-for-woocommerce'),
                ));
                $this->select_field('kigocloud_fill_empty_sku', __('Fill empty SKU', 'kigocloud-for-woocommerce'), array(
                    '0' => __('No', 'kigocloud-for-woocommerce'),
                    '1' => __('Yes - use product ID', 'kigocloud-for-woocommerce'),
                ), array(
                    'default'     => '0',
                    'description' => __('When enabled, products with missing SKU are sent as sku- followed by the item ID, to avoid KigoCloud lookup failures.', 'kigocloud-for-woocommerce'),
                ));
                $this->select_field('kigocloud_english_for_foreign', __('Language for foreign customers', 'kigocloud-for-woocommerce'), array(
                    '0' => __('No', 'kigocloud-for-woocommerce'),
                    '1' => __('English', 'kigocloud-for-woocommerce'),
                    '2' => __('By country - German for Germany, Austria, Switzerland and Liechtenstein, English for the rest', 'kigocloud-for-woocommerce'),
                ), array(
                    'default'     => '0',
                    'description' => __('Customers whose country on the order is not Croatia get the invoice PDF and the e-mail in that language. Nothing changes for customers from Croatia.', 'kigocloud-for-woocommerce'),
                ));
                ?>
            </table>
            <?php $this->close_form(); ?>
        </div>

        <div class="kc-card">
            <h2><?php esc_html_e('Payment gateways', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc">
                <?php esc_html_e('For each enabled gateway, choose the payment method in KigoCloud and add rules: when the order reaches a status, the chosen document is made in KigoCloud.', 'kigocloud-for-woocommerce'); ?>
            </p>
            <p class="kc-desc">
                <?php esc_html_e('Each document type is made at most once per order, never two of the same. A document made after another one of the order is made from it in KigoCloud (offer, then customer order or work order, then invoice), as on the KigoCloud screen. Placed means the first time the order is on hold, processing or completed. Statuses of other plugins are on the list too.', 'kigocloud-for-woocommerce'); ?>
            </p>
            <?php $this->render_gateways_table(); ?>
        </div>
        <?php
    }

    /**
     * Prices entered without tax and the tax rounded on each line: WooCommerce rounds the tax of every
     * order line to the cent, so a line can be a fraction of a cent above the price with tax the buyer
     * sees (23.992 + 6.00 = 29.992 for 29.99). The line goes to Kigo.Cloud as it is and the invoice shows
     * the difference as a discount of -0.01 %. Rounding at the subtotal keeps the tax of the line
     * unrounded, so the line is the price with tax. Shown only for that pair of settings.
     */
    private function render_tax_rounding_warning()
    {
        if (!function_exists('wc_tax_enabled') || !wc_tax_enabled()) {
            return;
        }
        if (get_option('woocommerce_prices_include_tax') === 'yes' || get_option('woocommerce_tax_round_at_subtotal') === 'yes') {
            return;
        }
        ?>
        <div class="notice notice-warning inline">
            <p><strong><?php esc_html_e('Prices are entered without tax and the tax is rounded on each line', 'kigocloud-for-woocommerce'); ?></strong></p>
            <p><?php esc_html_e('WooCommerce rounds the tax on each order line, so a line can be a fraction of a cent above the price with tax the customer sees (for example 23.992 + 6.00 = 29.992 instead of 29.99). The KigoCloud invoice then shows the difference as a discount of -0.01 %.', 'kigocloud-for-woocommerce'); ?></p>
            <p><?php esc_html_e('In WooCommerce tax settings, turn on Rounding: "Round tax at subtotal level, instead of rounding per line". Prices and tax rates stay the same.', 'kigocloud-for-woocommerce'); ?></p>
            <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=tax')); ?>"><?php esc_html_e('Open tax settings', 'kigocloud-for-woocommerce'); ?></a></p>
        </div>
        <?php
    }

    private function render_gateways_table()
    {
        if (!function_exists('WC') || !WC()->payment_gateways) {
            echo '<p class="kc-empty">' . esc_html__('WooCommerce is not active.', 'kigocloud-for-woocommerce') . '</p>';
            return;
        }
        $gateways = array();
        foreach (WC()->payment_gateways->payment_gateways() as $gw) {
            if ('yes' === $gw->enabled) {
                $gateways[] = $gw;
            }
        }
        if (empty($gateways)) {
            echo '<p class="kc-empty">' . esc_html__('No payment gateways are currently enabled in WooCommerce.', 'kigocloud-for-woocommerce') . '</p>';
            return;
        }

        $this->open_form('kigocloud_orders');
        $statuses = Woo_KigoCloud_Rules::statuses();
        $types    = Woo_KigoCloud_Rules::document_types();
        ?>
        <table class="kc-gateway-table">
            <thead>
                <tr>
                    <th style="width:18%;"><?php esc_html_e('Gateway', 'kigocloud-for-woocommerce'); ?></th>
                    <th class="kc-col-payment"><?php esc_html_e('Payment method', 'kigocloud-for-woocommerce'); ?></th>
                    <th><?php esc_html_e('Rules', 'kigocloud-for-woocommerce'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($gateways as $gw):
                    $gid = esc_attr($gw->id);
                    $payment_type  = (string) get_option('kigocloud_payment_type-' . $gid, 'T');
                    if ($payment_type === 'C') { // Cheque is no longer offered, the order is sent as Other
                        $payment_type = 'O';
                    }
                    $rules = Woo_KigoCloud_Rules::for_method($gid);
                    $name  = Woo_KigoCloud_Rules::OPTION . $gid;
                ?>
                <tr>
                    <td><strong><?php echo esc_html($gw->title); ?></strong><br><small><code><?php echo esc_html($gid); ?></code></small></td>
                    <td class="kc-col-payment">
                        <select name="kigocloud_payment_type-<?php echo esc_attr($gid); ?>">
                            <option value="T"<?php selected($payment_type, 'T'); ?>><?php esc_html_e('Transaction account', 'kigocloud-for-woocommerce'); ?></option>
                            <option value="K"<?php selected($payment_type, 'K'); ?>><?php esc_html_e('Card', 'kigocloud-for-woocommerce'); ?></option>
                            <option value="G"<?php selected($payment_type, 'G'); ?>><?php esc_html_e('Cash', 'kigocloud-for-woocommerce'); ?></option>
                            <option value="O"<?php selected($payment_type, 'O'); ?>><?php esc_html_e('Other', 'kigocloud-for-woocommerce'); ?></option>
                        </select>
                    </td>
                    <td class="kc-rules" data-name="<?php echo esc_attr($name); ?>">
                        <?php // always posted, so a method with every rule removed saves no rules ?>
                        <input type="hidden" name="<?php echo esc_attr($name); ?>[present]" value="1" />
                        <p class="kc-rules-none"<?php echo empty($rules) ? '' : ' style="display:none;"'; ?>><?php esc_html_e('Nothing is sent to KigoCloud for this gateway.', 'kigocloud-for-woocommerce'); ?></p>
                        <?php foreach ($rules as $rule) {
                            $this->render_rule_row($name, $statuses, $types, $rule);
                        } ?>
                        <button type="button" class="button kc-rule-add"><?php esc_html_e('+ Add rule', 'kigocloud-for-woocommerce'); ?></button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <template id="kc-rule-template"><?php
            $this->render_rule_row('__NAME__', $statuses, $types, array('status' => 'completed', 'type' => Woo_KigoCloud_Rules::TYPE_INVOICE, 'pdf' => false));
        ?></template>
        <?php
        $this->close_form(__('Save gateways', 'kigocloud-for-woocommerce'));
    }

    /**
     * One rule of a gateway: when the order reaches [status] -> [document], PDF to the customer.
     *
     * @param string $name     option name (or __NAME__ in the template)
     * @param array  $statuses Woo_KigoCloud_Rules::statuses()
     * @param array  $types    Woo_KigoCloud_Rules::document_types()
     * @param array  $rule
     */
    private function render_rule_row($name, $statuses, $types, $rule)
    {
        if (!isset($types[$rule['type']])) {
            // saved before 2.4.0 with an empty document type: Kigo.Cloud makes an offer of it
            $rule['type'] = Woo_KigoCloud_Rules::TYPE_OFFER;
        }
        if (!isset($statuses[$rule['status']])) {
            // a status of a plugin that is switched off: kept, so saving does not drop the rule
            $statuses[$rule['status']] = $rule['status'];
        }
        ?>
        <div class="kc-rule">
            <span class="kc-rule-when"><?php esc_html_e('When the order is', 'kigocloud-for-woocommerce'); ?></span>
            <select name="<?php echo esc_attr($name); ?>[status][]" aria-label="<?php esc_attr_e('Order status', 'kigocloud-for-woocommerce'); ?>">
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?php echo esc_attr($value); ?>"<?php selected($rule['status'], $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
            <span class="kc-rule-arrow" aria-hidden="true">&rarr;</span>
            <select name="<?php echo esc_attr($name); ?>[type][]" aria-label="<?php esc_attr_e('Document in KigoCloud', 'kigocloud-for-woocommerce'); ?>">
                <?php foreach ($types as $value => $label): ?>
                    <option value="<?php echo esc_attr($value); ?>"<?php selected($rule['type'], (string) $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="<?php echo esc_attr($name); ?>[pdf][]" aria-label="<?php esc_attr_e('Send PDF', 'kigocloud-for-woocommerce'); ?>">
                <option value="0"<?php selected(!empty($rule['pdf']), false); ?>><?php esc_html_e('No PDF to the customer', 'kigocloud-for-woocommerce'); ?></option>
                <option value="1"<?php selected(!empty($rule['pdf']), true); ?>><?php esc_html_e('PDF to the customer', 'kigocloud-for-woocommerce'); ?></option>
            </select>
            <button type="button" class="kc-rule-remove" title="<?php esc_attr_e('Remove rule', 'kigocloud-for-woocommerce'); ?>" aria-label="<?php esc_attr_e('Remove rule', 'kigocloud-for-woocommerce'); ?>">&times;</button>
        </div>
        <?php
    }

    private function render_tab_r1()
    {
        $wc_supports_block_r1 = defined('WC_VERSION') && version_compare(WC_VERSION, '8.6.0', '>=');
        $mode = (int) get_option('kigocloud_vat_invoices', 0);
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('R1 customer fields', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc">
                <?php esc_html_e('Adds company fields to the checkout for B2B invoicing: company name, address, OIB. Works on both classic and block checkout.', 'kigocloud-for-woocommerce'); ?>
            </p>
            <p>
                <strong><?php esc_html_e('Block checkout support:', 'kigocloud-for-woocommerce'); ?></strong>
                <?php if ($wc_supports_block_r1): ?>
                    <span class="kc-status-ok"><?php esc_html_e('Active (WC 8.6+)', 'kigocloud-for-woocommerce'); ?></span>
                <?php else: ?>
                    <span class="kc-status-bad"><?php esc_html_e('Requires WC 8.6+', 'kigocloud-for-woocommerce'); ?></span>
                <?php endif; ?>
            </p>
            <?php $this->open_form('kigocloud_r1'); ?>
            <table class="form-table" role="presentation">
                <?php
                $this->select_field('kigocloud_vat_invoices', __('Mode', 'kigocloud-for-woocommerce'), array(
                    '0' => __('Off', 'kigocloud-for-woocommerce'),
                    '1' => __('Show OIB / VAT field only', 'kigocloud-for-woocommerce'),
                    '2' => __('Show full R1 block (company, address, city, postcode, OIB)', 'kigocloud-for-woocommerce'),
                ), array('default' => '0'));

                $this->select_field('kigocloud_require_billing_company', __('Force billing company required', 'kigocloud-for-woocommerce'), array(
                    '0' => __('No (use WooCommerce default)', 'kigocloud-for-woocommerce'),
                    '1' => __('Yes (make billing.company a required field)', 'kigocloud-for-woocommerce'),
                ), array(
                    'default'     => '0',
                    'description' => __('When R1 mode 2 is on, customers must enter a company name. Enabling this option marks the standard WooCommerce billing.company field as required so the block checkout enforces it everywhere.', 'kigocloud-for-woocommerce'),
                ));
                ?>
            </table>
            <?php $this->close_form(); ?>
        </div>

        <div class="kc-card">
            <h2><?php esc_html_e('Preview - what the customer will see', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc">
                <?php esc_html_e('Live preview of the R1 fields that appear on the checkout based on the current mode. Asterisk marks required fields.', 'kigocloud-for-woocommerce'); ?>
            </p>
            <?php $this->render_r1_preview($mode); ?>
        </div>

        <div class="kc-card">
            <h2><?php esc_html_e('Block checkout diagnostics', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc"><?php esc_html_e('Live status of the Additional Checkout Fields integration for the WooCommerce block checkout. If the R1 fields are missing from the checkout, the row that is red below points to the cause.', 'kigocloud-for-woocommerce'); ?></p>
            <?php $this->render_r1_diagnostics(); ?>
        </div>

        <div class="kc-card">
            <h2><?php esc_html_e('Test KigoCloud connection', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc">
                <?php esc_html_e('Sends a test R1 offer to KigoCloud using the saved API credentials and a sample OIB. No order is created and no invoice is issued; the offer appears among the offers in KigoCloud. Shows the KigoCloud response so you can verify credentials, network and endpoint before going live.', 'kigocloud-for-woocommerce'); ?>
            </p>
            <p>
                <button type="button" class="button button-secondary" id="kigocloud-test-push"
                        data-nonce="<?php echo esc_attr(wp_create_nonce('kigocloud_test_push')); ?>"
                        data-running-label="<?php esc_attr_e('Sending test offer to KigoCloud...', 'kigocloud-for-woocommerce'); ?>">
                    <?php esc_html_e('Send test R1 offer', 'kigocloud-for-woocommerce'); ?>
                </button>
            </p>
            <div id="kigocloud-test-push-result" class="kc-test-result" style="display:none;"></div>
        </div>
        <?php
    }

    private function render_r1_diagnostics()
    {
        $wc_version            = defined('WC_VERSION') ? WC_VERSION : null;
        $wp_version            = get_bloginfo('version');
        $php_version           = PHP_VERSION;
        $fn_exists             = function_exists('woocommerce_register_additional_checkout_field');
        $mode                  = Woo_KigoCloud_R1::mode();
        $block_supported       = Woo_KigoCloud_R1::block_supported();
        $checkout_uses_block   = Woo_KigoCloud_R1::checkout_uses_block();
        $register_attempted    = Woo_KigoCloud_R1::$register_attempted;
        $register_status       = Woo_KigoCloud_R1::$register_status;
        $checkout_page_id      = function_exists('wc_get_page_id') ? wc_get_page_id('checkout') : 0;
        $checkout_edit_link    = $checkout_page_id ? get_edit_post_link($checkout_page_id) : '';

        $checkout_blocks = array();
        if ($checkout_page_id && function_exists('parse_blocks')) {
            $content = get_post_field('post_content', $checkout_page_id);
            $parsed  = parse_blocks($content);
            $stack   = $parsed;
            while (!empty($stack)) {
                $b = array_shift($stack);
                if (!empty($b['blockName'])) {
                    $checkout_blocks[] = $b['blockName'];
                }
                if (!empty($b['innerBlocks'])) {
                    foreach ($b['innerBlocks'] as $ib) {
                        $stack[] = $ib;
                    }
                }
            }
        }
        $checkout_blocks = array_unique(array_filter($checkout_blocks));

        $rows = array(
            array(
                'label'   => __('WordPress version', 'kigocloud-for-woocommerce'),
                'ok'      => version_compare($wp_version, '6.4', '>='),
                'value'   => $wp_version,
                'hint'    => __('Block checkout works best on WP 6.4+. Older WP may render Gutenberg blocks unreliably.', 'kigocloud-for-woocommerce'),
            ),
            array(
                'label'   => __('PHP version', 'kigocloud-for-woocommerce'),
                'ok'      => version_compare($php_version, '7.2', '>='),
                'value'   => $php_version,
                'hint'    => __('Plugin requires PHP 7.2 minimum.', 'kigocloud-for-woocommerce'),
            ),
            array(
                'label'   => __('WooCommerce version', 'kigocloud-for-woocommerce'),
                'ok'      => $wc_version && version_compare($wc_version, '8.9', '>='),
                'value'   => $wc_version ? $wc_version : __('not detected', 'kigocloud-for-woocommerce'),
                'hint'    => __('Additional Checkout Fields API was officially shipped in WooCommerce 8.9. On 8.6-8.8 the function exists but may not render fields reliably; upgrading WC is the fix.', 'kigocloud-for-woocommerce'),
            ),
            array(
                'label'   => __('Field API function available', 'kigocloud-for-woocommerce'),
                'ok'      => $fn_exists,
                'value'   => $fn_exists ? 'woocommerce_register_additional_checkout_field()' : __('missing', 'kigocloud-for-woocommerce'),
                'hint'    => __('If missing, WooCommerce is too old to register checkout fields via PHP; upgrade WC.', 'kigocloud-for-woocommerce'),
            ),
            array(
                'label'   => __('R1 mode', 'kigocloud-for-woocommerce'),
                'ok'      => $mode > 0,
                'value'   => $mode === 0 ? __('Off', 'kigocloud-for-woocommerce') : ($mode === 1 ? __('OIB only', 'kigocloud-for-woocommerce') : __('Full R1 block', 'kigocloud-for-woocommerce')),
                'hint'    => __('When set to Off the plugin registers nothing on the checkout.', 'kigocloud-for-woocommerce'),
            ),
            array(
                'label'   => __('Checkout page uses block', 'kigocloud-for-woocommerce'),
                // The classic checkout is not a fault: the R1 fields reach it
                // through the classic hooks, in both modes.
                'ok'      => true,
                'value'   => $checkout_uses_block ? __('Yes', 'kigocloud-for-woocommerce') : __('No (classic [woocommerce_checkout] shortcode)', 'kigocloud-for-woocommerce'),
                'note'    => $checkout_uses_block ? '' : __('Fine: on the classic checkout the plugin adds the R1 fields itself, in both modes (OIB only and the full R1 block). The rows below are about the block checkout only.', 'kigocloud-for-woocommerce'),
                'hint'    => $checkout_edit_link
                    /* translators: %s: link to edit the checkout page */
                    ? sprintf(__('Block checkout fields only appear if the Checkout page actually contains the WooCommerce checkout block. <a href="%s">Edit checkout page</a>.', 'kigocloud-for-woocommerce'), esc_url($checkout_edit_link))
                    : __('Block checkout fields only appear if the Checkout page actually contains the WooCommerce checkout block.', 'kigocloud-for-woocommerce'),
            ),
            array(
                'label'   => __('Hook fired this request', 'kigocloud-for-woocommerce'),
                'ok'      => $register_attempted,
                'value'   => $register_attempted ? __('Yes, register_block_fields() was called', 'kigocloud-for-woocommerce') : __('No - woocommerce_init never reached our handler', 'kigocloud-for-woocommerce'),
                'hint'    => __('If No, another plugin or fatal error is preventing woocommerce_init from running through to our handler. Check the WP debug.log.', 'kigocloud-for-woocommerce'),
            ),
            array(
                'label'   => __('Registration status', 'kigocloud-for-woocommerce'),
                'ok'      => $register_status === 'ok',
                'value'   => $register_status === '' ? __('not yet attempted', 'kigocloud-for-woocommerce') : $register_status,
                'hint'    => __('"ok" means WC accepted both field registrations. Any other value points to the rejection reason.', 'kigocloud-for-woocommerce'),
            ),
        );
        ?>
        <table class="kc-gateway-table" style="margin-top:6px;">
            <thead>
                <tr>
                    <th style="width:280px;"><?php esc_html_e('Check', 'kigocloud-for-woocommerce'); ?></th>
                    <th><?php esc_html_e('Result', 'kigocloud-for-woocommerce'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><strong><?php echo esc_html($r['label']); ?></strong></td>
                        <td>
                            <span class="<?php echo $r['ok'] ? 'kc-status-ok' : 'kc-status-bad'; ?>">
                                <?php echo $r['ok'] ? 'OK' : '!'; ?>
                            </span>
                            &nbsp;<?php echo esc_html($r['value']); ?>
                            <?php if (!empty($r['hint']) && !$r['ok']): ?>
                                <div style="color:#50575e;font-size:12px;margin-top:4px;"><?php echo wp_kses_post($r['hint']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($r['note'])): ?>
                                <div style="color:#50575e;font-size:12px;margin-top:4px;"><?php echo esc_html($r['note']); ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td><strong><?php esc_html_e('Field IDs registered', 'kigocloud-for-woocommerce'); ?></strong></td>
                    <td>
                        <code><?php echo esc_html(Woo_KigoCloud_R1::FIELD_R1_VAT_NUMBER); ?></code>
                        <?php if (Woo_KigoCloud_R1::mode() === 2): ?>
                            <br><code><?php echo esc_html(Woo_KigoCloud_R1::FIELD_R1_COMPANY); ?></code>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('Blocks on checkout page', 'kigocloud-for-woocommerce'); ?></strong></td>
                    <td>
                        <?php if (empty($checkout_blocks)): ?>
                            <?php esc_html_e('No Gutenberg blocks detected on the checkout page. The page is likely using the classic [woocommerce_checkout] shortcode.', 'kigocloud-for-woocommerce'); ?>
                        <?php else: ?>
                            <?php foreach ($checkout_blocks as $bn): ?>
                                <?php $is_target = ($bn === 'woocommerce/checkout'); ?>
                                <span class="<?php echo $is_target ? 'kc-status-ok' : ''; ?>">
                                    <code><?php echo esc_html($bn); ?></code>
                                </span><br>
                            <?php endforeach; ?>
                            <?php if (!in_array('woocommerce/checkout', $checkout_blocks, true) && $checkout_uses_block): ?>
                                <div style="color:#d63638;font-size:12px;margin-top:6px;">
                                    <?php esc_html_e('The page has blocks but none of them is woocommerce/checkout. Additional Checkout Fields are rendered only by the canonical checkout block - swap the current block for woocommerce/checkout.', 'kigocloud-for-woocommerce'); ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
        <?php
    }

    private function render_r1_preview($mode)
    {
        if ($mode === 0) {
            echo '<p class="kc-empty">' . esc_html__('R1 mode is off. No extra fields are added to the checkout.', 'kigocloud-for-woocommerce') . '</p>';
            return;
        }
        ?>
        <div class="kc-preview">
            <div class="kc-preview-label"><?php esc_html_e('On the checkout, inside the billing address block:', 'kigocloud-for-woocommerce'); ?></div>

            <?php if ($mode === 2): ?>
                <div class="kc-preview-field kc-req">
                    <strong><?php esc_html_e('Company name (for invoice)', 'kigocloud-for-woocommerce'); ?></strong>
                    <span class="kc-placeholder">Symmetria d.o.o.</span>
                </div>
            <?php endif; ?>

            <div class="kc-preview-field <?php echo $mode === 2 ? 'kc-req' : ''; ?>">
                <strong><?php esc_html_e('OIB / VAT number', 'kigocloud-for-woocommerce'); ?></strong>
                <span class="kc-placeholder">11 digits, e.g. 49942588956</span>
            </div>

            <?php if ($mode === 2): ?>
                <div class="kc-preview-label" style="margin-top:14px;">
                    <?php esc_html_e('The standard WooCommerce billing address (address, city, postcode, country) is shown above these fields and is used as the company address.', 'kigocloud-for-woocommerce'); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * AJAX handler for the "Send test R1 offer" button. Builds a
     * minimal synthetic payload and pushes it to the configured
     * KigoCloud endpoint using the saved credentials. Returns a
     * human-readable summary suitable for inline display.
     */
    /**
     * "Test connection" on the Connection tab: one read call with the saved login.
     */
    public function ajax_check_login()
    {
        if (!current_user_can(self::capability())) {
            wp_send_json_error(array('message' => __('Permission denied.', 'kigocloud-for-woocommerce')), 403);
        }
        check_ajax_referer('kigocloud_check_login', 'nonce');
        $check = Woo_KigoCloud_Request::check_login();
        if ($check === null) {
            wp_send_json_error(array('message' => __('Enter the API key, or the API username and password, and save them first.', 'kigocloud-for-woocommerce')));
        }
        if (!empty($check['ok'])) {
            wp_send_json_success(array('message' => !empty($check['key'])
                ? __('Kigo.Cloud accepted the API key.', 'kigocloud-for-woocommerce')
                : __('Kigo.Cloud accepted the username and password.', 'kigocloud-for-woocommerce')));
        }
        wp_send_json_error(array('message' => Woo_KigoCloud_Request::describe_error($check['message'])));
    }

    public function ajax_test_push()
    {
        if (!current_user_can(self::capability())) {
            wp_send_json_error(array('message' => __('Permission denied.', 'kigocloud-for-woocommerce')), 403);
        }
        check_ajax_referer('kigocloud_test_push', 'nonce');

        // Nothing goes out before the shop has entered a login.
        if (!Woo_KigoCloud_Request::has_credentials()) {
            wp_send_json_error(array('message' => __('Enter the API key, or the API username and password, on the Connection tab and save them first.', 'kigocloud-for-woocommerce')));
        }

        $url = Woo_KigoCloud_Request::resolveApiUrl() . 'invoice/create';

        $body = new stdClass();
        $body->pin             = get_option('kigocloud_pin', '1');
        $body->pos_type        = 2; // Offer: a test must never issue (and fiscalise) an invoice
        $body->payment         = 'T'; // Transaction account
        $body->note            = 'KigoCloud admin test push at ' . current_time('mysql');
        $body->internal_number = 'test-' . wp_rand(1000, 9999);

        $item              = new stdClass();
        $item->reference   = 'kigocloud-test';
        $item->item_name   = 'KigoCloud test item';
        $item->quantity    = 1;
        $item->price       = 1.25;
        $item->vat_percent = 25;
        $body->items       = array($item);

        $client                  = new stdClass();
        $client->oib             = '49942588956'; // valid sample OIB
        $client->company_name    = 'KigoCloud test buyer';
        $client->street          = 'Test 1';
        $client->city            = 'Zagreb';
        $client->zip             = '10000';
        $client->email           = '';
        $client->phone           = '';
        $client->contact_person  = 'KigoCloud test buyer';
        $client->country_iso     = 'HR';
        $client->client_vat_type = 0;
        $body->client            = $client;

        $response = wp_remote_post($url, array(
            'method'      => 'POST',
            'timeout'     => 20,
            'redirection' => 0,
            'blocking'    => true,
            'data_format' => 'body',
            'headers'     => array_merge(Woo_KigoCloud_Request::auth_headers(), array(
                'Content-Type'    => 'application/json',
                'Accept'          => 'application/json',
            )),
            'body'        => wp_json_encode($body),
        ));

        if (is_wp_error($response)) {
            Woo_KigoCloud_Request::log_call(0, 'invoice/create (test)', false, $response->get_error_message());
            wp_send_json_error(array('message' => sprintf(
                /* translators: %s: error message */
                __('Network error: %s', 'kigocloud-for-woocommerce'),
                $response->get_error_message()
            )));
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $raw  = wp_remote_retrieve_body($response);
        $json = json_decode($raw);

        if ($code >= 200 && $code < 300 && is_object($json) && !empty($json->pos_number)) {
            $msg = sprintf(
                /* translators: 1: doc number, 2: place short, 3: pos number */
                __('OK. KigoCloud accepted the test offer: %1$s/%2$s/%3$s', 'kigocloud-for-woocommerce'),
                $json->pos_number,
                isset($json->fina_data_place_short) ? $json->fina_data_place_short : '',
                isset($json->fina_data_place_pos) ? $json->fina_data_place_pos : ''
            ) . ' ' . (Woo_KigoCloud_Request::api_key() !== ''
                ? __('Login: API key.', 'kigocloud-for-woocommerce')
                : __('Login: username and password.', 'kigocloud-for-woocommerce'));
            Woo_KigoCloud_Request::log_call(0, 'invoice/create (test)', true, $msg);
            wp_send_json_success(array('message' => $msg));
        }

        $hint = '';
        if (is_object($json) && !empty($json->error)) {
            $hint = (string) $json->error;
        } elseif (is_object($json) && !empty($json->message)) {
            $hint = (string) $json->message;
        }
        $message = sprintf(
            /* translators: 1: http status, 2: response body */
            __('KigoCloud returned HTTP %1$d. %2$s', 'kigocloud-for-woocommerce'),
            $code,
            $hint !== '' ? $hint : wp_trim_words(wp_strip_all_tags((string) $raw), 30, '...')
        );
        Woo_KigoCloud_Request::log_call(0, 'invoice/create (test)', false, $message);
        wp_send_json_error(array('message' => $message));
    }

    private function render_tab_email()
    {
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('Outgoing mail', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc"><?php esc_html_e('Overrides the From and Reply-To headers on outgoing WordPress mail. Global, not just KigoCloud emails.', 'kigocloud-for-woocommerce'); ?></p>
            <?php $this->open_form('kigocloud_email'); ?>
            <table class="form-table" role="presentation">
                <?php
                $this->text_field('kigocloud_email_from_name', __('From name', 'kigocloud-for-woocommerce'));
                $this->text_field('kigocloud_email_from', __('From email', 'kigocloud-for-woocommerce'), array('type' => 'email'));
                $this->text_field('kigocloud_reply_to', __('Reply-To email', 'kigocloud-for-woocommerce'), array('type' => 'email'));
                ?>
            </table>
            <?php $this->close_form(); ?>
        </div>
        <?php
    }

    private function render_tab_mapping()
    {
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('Custom meta mapping', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc">
                <?php esc_html_e('Override billing data with values from other order meta keys. Useful when another plugin already stores R1 data under its own meta names.', 'kigocloud-for-woocommerce'); ?>
                <br>
                <?php esc_html_e('Format: source_meta:target.field, comma-separated.', 'kigocloud-for-woocommerce'); ?>
            </p>
            <?php $this->open_form('kigocloud_mapping'); ?>
            <table class="form-table" role="presentation">
                <?php
                $this->textarea_field('kigocloud_custom_mapping', __('Mapping rules', 'kigocloud-for-woocommerce'), array(
                    'placeholder' => 'r1_oib_tvrtke:_billing_vat_number, r1_ime_tvrtke:billing.company',
                    'description' => __('Example: r1_oib_tvrtke:_billing_vat_number, r1_ime_tvrtke:billing.company, r1_adresa_tvrtke:billing.address_1', 'kigocloud-for-woocommerce'),
                ));
                ?>
            </table>
            <?php $this->close_form(); ?>
        </div>
        <?php
    }

    private function render_tab_logs()
    {
        $logs = (array) get_option('kigocloud_recent_logs', array());
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('Recent API calls', 'kigocloud-for-woocommerce'); ?></h2>
            <p class="kc-desc"><?php esc_html_e('Last 50 KigoCloud API calls. Useful for debugging order push failures.', 'kigocloud-for-woocommerce'); ?></p>
            <?php if (empty($logs)): ?>
                <p class="kc-empty"><?php esc_html_e('No API calls have been logged yet. Once an order triggers KigoCloud, recent attempts will show up here.', 'kigocloud-for-woocommerce'); ?></p>
            <?php else: ?>
                <table class="kc-logs">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('When', 'kigocloud-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Order', 'kigocloud-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Endpoint', 'kigocloud-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Result', 'kigocloud-for-woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice(array_reverse($logs), 0, 50) as $entry): ?>
                            <?php $entry = (array) $entry; ?>
                            <tr>
                                <td><?php echo esc_html(isset($entry['time']) ? $entry['time'] : '-'); ?></td>
                                <td>
                                    <?php if (!empty($entry['order_id'])): ?>
                                        <a href="<?php echo esc_url(admin_url('post.php?action=edit&post=' . (int) $entry['order_id'])); ?>">#<?php echo (int) $entry['order_id']; ?></a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><span class="kc-method"><?php echo esc_html(isset($entry['endpoint']) ? $entry['endpoint'] : '-'); ?></span></td>
                                <td>
                                    <?php
                                    $ok = !empty($entry['ok']);
                                    $cls = $ok ? 'kc-status-ok' : 'kc-status-bad';
                                    $txt = isset($entry['message']) && $entry['message'] !== '' ? $entry['message'] : ($ok ? __('OK', 'kigocloud-for-woocommerce') : __('Error', 'kigocloud-for-woocommerce'));
                                    echo '<span class="' . esc_attr($cls) . '">' . esc_html($txt) . '</span>';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p>
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . self::PAGE_SLUG . '&tab=logs&kigocloud_clear_logs=1'), 'kigocloud_clear_logs')); ?>"
                       class="button"><?php esc_html_e('Clear logs', 'kigocloud-for-woocommerce'); ?></a>
                </p>
            <?php endif; ?>
        </div>
        <?php
    }

    public function maybe_clear_logs()
    {
        if (!isset($_GET['page']) || $_GET['page'] !== self::PAGE_SLUG) {
            return;
        }
        if (empty($_GET['kigocloud_clear_logs'])) {
            return;
        }
        if (!current_user_can(self::capability())) {
            return;
        }
        check_admin_referer('kigocloud_clear_logs');
        delete_option('kigocloud_recent_logs');
        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . '&tab=logs'));
        exit;
    }

    /**
     * Kigo.Cloud licence on the About tab: package, expiry and what it allows.
     */
    private function render_licence_rows()
    {
        if (!Woo_KigoCloud_Request::has_credentials()) {
            return;
        }
        $read = Woo_KigoCloud_Licence::get();
        $data = Woo_KigoCloud_Licence::data();
        $yes  = __('yes', 'kigocloud-for-woocommerce');
        $no   = __('no', 'kigocloud-for-woocommerce');
        ?>
        <tr>
            <th><?php esc_html_e('Kigo.Cloud licence', 'kigocloud-for-woocommerce'); ?></th>
            <td>
                <?php if ($data === null): ?>
                    <p><?php echo esc_html(!empty($read['message']) ? $read['message'] : __('Not read yet: click Save all settings.', 'kigocloud-for-woocommerce')); ?></p>
                <?php else: ?>
                    <p><strong><?php echo esc_html(isset($data['package']) ? $data['package'] : ''); ?></strong>
                        <?php if (!empty($data['expires'])): ?>
                            &middot; <?php echo esc_html(sprintf(
                                /* translators: %s: date */
                                __('valid until %s', 'kigocloud-for-woocommerce'),
                                date_i18n(get_option('date_format'), strtotime($data['expires']))
                            )); ?>
                        <?php endif; ?>
                        <?php if (isset($data['active']) && !$data['active']): ?>
                            <span class="kc-status-bad"><?php esc_html_e('expired', 'kigocloud-for-woocommerce'); ?></span>
                        <?php endif; ?></p>
                    <p><?php esc_html_e('Base prices (anchor prices):', 'kigocloud-for-woocommerce'); ?> <?php echo esc_html(Woo_KigoCloud_Licence::allows_anchor() ? $yes : $no); ?>
                        &middot; <?php esc_html_e('Price list on your own website:', 'kigocloud-for-woocommerce'); ?> <?php echo esc_html(Woo_KigoCloud_Licence::allows_price_list() ? $yes : $no); ?></p>
                    <p class="description"><?php
                        echo esc_html(sprintf(
                            /* translators: %s: date and time */
                            __('Read from Kigo.Cloud on %s; again every morning and when the settings are saved.', 'kigocloud-for-woocommerce'),
                            date_i18n(get_option('date_format') . ' ' . get_option('time_format'), isset($read['time']) ? (int) $read['time'] : time())
                        ));
                    ?></p>
                    <?php if (isset($read['ok']) && !$read['ok'] && !empty($read['message'])): ?>
                        <p class="description"><?php echo esc_html(sprintf(
                            /* translators: %s: error message */
                            __('The last read failed: %s', 'kigocloud-for-woocommerce'),
                            $read['message']
                        )); ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    private function render_tab_about()
    {
        ?>
        <div class="kc-card">
            <h2><?php esc_html_e('About', 'kigocloud-for-woocommerce'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th><?php esc_html_e('Version', 'kigocloud-for-woocommerce'); ?></th>
                    <td><code><?php echo esc_html(Woo_KigoCloud::PLUGIN_VERSION); ?></code></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Source', 'kigocloud-for-woocommerce'); ?></th>
                    <td><a href="https://github.com/symmetria-doo/kigocloud-for-woocommerce" target="_blank" rel="noopener">github.com/symmetria-doo/kigocloud-for-woocommerce</a></td>
                </tr>
                <?php if (defined('WOO_KIGOCLOUD_GITHUB_UPDATES')): ?>
                <tr>
                    <th><?php esc_html_e('Releases', 'kigocloud-for-woocommerce'); ?></th>
                    <td><a href="https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases" target="_blank" rel="noopener">github.com/symmetria-doo/kigocloud-for-woocommerce/releases</a></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <th><?php esc_html_e('Website', 'kigocloud-for-woocommerce'); ?></th>
                    <td><a href="https://www.kigocloud.com/fiskalizacija-web-trgovine/" target="_blank" rel="noopener">www.kigocloud.com</a></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('Changelog', 'kigocloud-for-woocommerce'); ?></th>
                    <td><a href="https://github.com/symmetria-doo/kigocloud-for-woocommerce/blob/main/CHANGELOG.md" target="_blank" rel="noopener">CHANGELOG.md</a></td>
                </tr>
                <?php $this->render_licence_rows(); ?>
                <tr>
                    <th><?php esc_html_e('API endpoint', 'kigocloud-for-woocommerce'); ?></th>
                    <td><code><?php echo esc_html(Woo_KigoCloud_Request::resolveApiUrl()); ?></code></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('WooCommerce', 'kigocloud-for-woocommerce'); ?></th>
                    <td><?php echo defined('WC_VERSION') ? esc_html(WC_VERSION) : esc_html__('not detected', 'kigocloud-for-woocommerce'); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('PHP', 'kigocloud-for-woocommerce'); ?></th>
                    <td><?php echo esc_html(PHP_VERSION); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e('WordPress', 'kigocloud-for-woocommerce'); ?></th>
                    <td><?php echo esc_html(get_bloginfo('version')); ?></td>
                </tr>
            </table>
        </div>
        <?php
    }
}
