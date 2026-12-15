<?php

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://github.com/symmetria-doo
 * @since      1.0.0
 *
 * @package    Woo_KigoCloud
 * @subpackage Woo_KigoCloud/includes
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Woo_KigoCloud
 * @subpackage Woo_KigoCloud/includes
 * @author     Dejan Potocic <dpotocic@gmail.com>
 */
class Woo_KigoCloud {

    /**
     * Plugin name
     *
     * @since 1.0.0
     */
    const PLUGIN_NAME = 'kigocloud-for-woocommerce';

    /**
     * Plugin version
     *
     * @since 1.0.0
     */
    const PLUGIN_VERSION = '2.4.1';

    /**
     * Is WooCommerce active? Without it the plugin only publishes the price
     * list ([kigo_cjenik]) on the site. Plugins load in alphabetical order and
     * kigocloud- comes before woocommerce, so this is meaningful only from
     * `plugins_loaded` on (admin_menu, admin_init, rendering), never while the
     * plugin file itself loads.
     *
     * @return bool
     */
    public static function has_woocommerce()
    {
        return class_exists('WooCommerce');
    }

    /**
     * Admin notices of the plugin appear only on the Dashboard, the Plugins
     * screen and the plugin's own page, never on every admin screen.
     *
     * @return bool
     */
    public static function is_notice_screen()
    {
        if (!function_exists('get_current_screen')) {
            return false;
        }
        $screen = get_current_screen();
        return $screen && in_array($screen->id, array('dashboard', 'plugins', 'toplevel_page_kigocloud'), true);
    }

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Woo_KigoCloud_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'WOO_KIGOCLOUD_PLUGIN_NAME_VERSION' ) ) {
			$this->version = WOO_KIGOCLOUD_PLUGIN_NAME_VERSION;
		} else {
			$this->version = self::PLUGIN_VERSION;
		}
		$this->plugin_name = 'kigocloud-for-woocommerce';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Woo_KigoCloud_Loader. Orchestrates the hooks of the plugin.
	 * - Woo_KigoCloud_i18n. Defines internationalization functionality.
	 * - Woo_KigoCloud_Admin. Defines all hooks for the admin area.
	 * - Woo_KigoCloud_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-i18n.php';

        /**
         * The class responsible for API calls.
         */
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-rules.php';
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-request.php';
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-licence.php';

        /**
         * The class responsible for custom REST API endpoints.
         */
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-rest.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-woo-kigocloud-admin.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-woo-kigocloud-admin-page.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-woo-kigocloud-public.php';

		/**
		 * Runs data migrations on version bump. Not the auto-updater
		 * (that lives in the main plugin file).
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-migrator.php';

		/**
		 * R1 customer fields (classic + block checkout).
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-r1.php';

		/**
		 * Takes over from the older KigoKasa API for WooCommerce plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-kigokasa-switch.php';

		/**
		 * Price list published on the shop's own domain (anchor price decision).
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-pricelist.php';
		Woo_KigoCloud_Pricelist::init();
		Woo_KigoCloud_Request::init_login_check();
		Woo_KigoCloud_Licence::init();

		/**
		 * Kigo.Cloud gift vouchers in the cart.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-gift-voucher.php';

		/**
		 * Deposit on beverage packaging (povratna naknada) on the product.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-woo-kigocloud-deposit.php';


		$this->loader = new Woo_KigoCloud_Loader();

	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Woo_KigoCloud_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {

		$plugin_i18n = new Woo_KigoCloud_i18n();

		$this->loader->add_action( 'init', $plugin_i18n, 'load_bundled_translations', 0 );

	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$plugin_admin = new Woo_KigoCloud_Admin($this->get_plugin_name(), $this->get_version());
        $plugin_admin_page = new Woo_KigoCloud_Admin_Page();
        $plugin_public = new Woo_KigoCloud_Public($this->get_plugin_name(), $this->get_version());
        $plugin_request = new Woo_KigoCloud_Request();
        $plugin_rest = new Woo_KigoCloud_Rest();
		$plugin_migrator = new Woo_KigoCloud_Migrator();
		$plugin_r1 = new Woo_KigoCloud_R1();

		// Modern KigoCloud admin page (top-level menu, tabs).
		$this->loader->add_action( 'admin_menu', $plugin_admin_page, 'register_menu' );
		$this->loader->add_action( 'admin_init', $plugin_admin_page, 'register_settings' );
		$this->loader->add_action( 'admin_init', $plugin_admin_page, 'maybe_clear_logs' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin_page, 'enqueue_admin_css' );
		$this->loader->add_action( 'wp_ajax_kigocloud_test_push', $plugin_admin_page, 'ajax_test_push' );
		$this->loader->add_action( 'wp_ajax_kigocloud_check_login', $plugin_admin_page, 'ajax_check_login' );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );

        $this->loader->add_action('woocommerce_order_status_changed', $plugin_request, 'on_order_status_change',14,3);
        $this->loader->add_action('woocommerce_order_status_changed', $plugin_request, 'on_order_cancelled', 15, 3);
        // order screen: send an order without a document again (since 2.3.8)
        $this->loader->add_filter('woocommerce_order_actions', $plugin_request, 'order_actions', 10, 2);
        $this->loader->add_action('woocommerce_order_action_' . Woo_KigoCloud_Request::ORDER_ACTION, $plugin_request, 'on_order_action_send', 10, 1);

        // Kigo.Cloud gift voucher typed in the coupon field
        $plugin_gift_voucher = new Woo_KigoCloud_Gift_Voucher();
        $this->loader->add_filter('woocommerce_get_shop_coupon_data', $plugin_gift_voucher, 'virtual_coupon', 10, 3);
        $this->loader->add_action('woocommerce_checkout_create_order_coupon_item', $plugin_gift_voucher, 'mark_order_coupon', 10, 3);
        $this->loader->add_filter('woocommerce_cart_totals_coupon_label', $plugin_gift_voucher, 'coupon_label', 10, 2);
        // multi-purpose voucher: a payment row of the whole order, without tax (since 2.3.6)
        $this->loader->add_action('woocommerce_cart_calculate_fees', $plugin_gift_voucher, 'cart_payment', 1000);
        $this->loader->add_filter('woocommerce_cart_totals_get_fees_from_cart_taxes', $plugin_gift_voucher, 'fee_taxes', 10, 3);
        $this->loader->add_filter('woocommerce_cart_totals_coupon_html', $plugin_gift_voucher, 'coupon_html', 10, 3);
        $this->loader->add_action('woocommerce_checkout_create_order_fee_item', $plugin_gift_voucher, 'mark_order_fee', 10, 3);
        $this->loader->add_action('woocommerce_order_item_fee_after_calculate_taxes', $plugin_gift_voucher, 'order_fee_taxes', 10, 1);
        $this->loader->add_action('woocommerce_order_after_calculate_totals', $plugin_gift_voucher, 'order_totals', 10, 2);

        // Deposit (povratna naknada) field on the product and the variation
        $plugin_deposit = new Woo_KigoCloud_Deposit();
        // General tab, own group: the pricing group is hidden for a variable product, whose variations take its deposit
        $this->loader->add_action('woocommerce_product_options_general_product_data', $plugin_deposit, 'product_field');
        $this->loader->add_action('woocommerce_admin_process_product_object', $plugin_deposit, 'save_product');
        $this->loader->add_action('woocommerce_variation_options_pricing', $plugin_deposit, 'variation_field', 10, 3);
        $this->loader->add_action('woocommerce_admin_process_variation_object', $plugin_deposit, 'save_variation', 10, 2);
        // In the cart the deposit leaves the line price for its own row without VAT (VAT as on the Kigo.Cloud invoice)
        $this->loader->add_action('woocommerce_before_calculate_totals', $plugin_deposit, 'cart_take_out', 999);
        $this->loader->add_action('woocommerce_cart_calculate_fees', $plugin_deposit, 'cart_fee');
        $this->loader->add_action('woocommerce_checkout_create_order_line_item', $plugin_deposit, 'order_line_meta', 10, 3);
        $this->loader->add_action('woocommerce_checkout_create_order_fee_item', $plugin_deposit, 'order_fee_meta', 10, 3);

        $r1_mode = Woo_KigoCloud_R1::mode();
        if ($r1_mode > 0) {
            // Admin warning for block checkout on WC versions that lack the field API.
            $this->loader->add_action('admin_notices', $plugin_admin, 'checkout_block_admin_notice');

            // Classic checkout hooks.
            if ($r1_mode === 2) {
                $this->loader->add_action('woocommerce_after_checkout_billing_form', $plugin_r1, 'classic_render_full');
                $this->loader->add_action('woocommerce_checkout_process', $plugin_r1, 'classic_validate_full');
                $this->loader->add_action('woocommerce_checkout_update_order_meta', $plugin_r1, 'classic_save_full');
                $this->loader->add_filter('woocommerce_checkout_fields', $plugin_r1, 'classic_override_fields');
            } else {
                $this->loader->add_filter('woocommerce_checkout_fields', $plugin_r1, 'classic_add_vat_field');
            }

            // Block checkout (WC 8.6+) via Additional Checkout Fields API.
            // The hook is registered UNCONDITIONALLY because plugins are
            // loaded alphabetically and `kigocloud-` < `woocommerce-`,
            // which means WC_VERSION is not yet defined at this point.
            // The handler itself does the function_exists / mode check
            // at fire time when WC is guaranteed to be loaded.
            $this->loader->add_action('woocommerce_init', $plugin_r1, 'register_block_fields', 20);
            // sanitize IS a filter: apply_filters($value, $key) -> returns value (CheckoutFields.php:865)
            $this->loader->add_filter('woocommerce_sanitize_additional_field', $plugin_r1, 'sanitize_block_additional_field', 10, 2);
            // validate IS an action: do_action($errors, $field_id, $field_value) - WP_Error mutated in place (CheckoutFields.php:924)
            $this->loader->add_action('woocommerce_validate_additional_field', $plugin_r1, 'validate_block_additional_field', 10, 3);
            // store_api: do_action($order, $request) (CheckoutTrait.php:202)
            $this->loader->add_action('woocommerce_store_api_checkout_update_order_from_request', $plugin_r1, 'sync_block_meta_to_legacy', 10, 2);

            // Optional: force the standard billing.company field to be
            // required on both classic and block checkouts.
            if ('1' === (string) get_option('kigocloud_require_billing_company', '0')) {
                $this->loader->add_filter('woocommerce_default_address_fields', $plugin_r1, 'force_company_required');
                $this->loader->add_filter('woocommerce_billing_fields', $plugin_r1, 'force_classic_billing_company_required');
            }
        }

        $this->loader->add_action('woocommerce_admin_order_data_after_shipping_address', $plugin_admin, 'display_admin_order_meta');
        $this->loader->add_action('woocommerce_admin_order_data_after_order_details', $plugin_admin, 'display_admin_order_kigocloud');


        // Settings live on the standalone KigoCloud admin page (see
        // Woo_KigoCloud_Admin_Page). The WooCommerce settings tab is
        // intentionally not registered, so the only configuration
        // surface is `WP Admin > KigoCloud`.

        $this->loader->add_filter( 'woocommerce_email_attachments', $plugin_request, 'add_pdf_attachment', 10, 3 );

        $this->loader->add_filter( 'wp_mail_from', $plugin_admin, 'change_wp_email_from');
        $this->loader->add_filter( 'wp_mail_from_name', $plugin_admin, 'change_wp_email_from_name');

		// Switch from the KigoKasa plugin: settings import, notice with the switch button.
		add_action( 'admin_init', array( 'Woo_KigoCloud_KigoKasa_Switch', 'maybe_import' ) );
		add_action( 'admin_notices', array( 'Woo_KigoCloud_KigoKasa_Switch', 'admin_notice' ) );
		add_action( 'admin_post_' . Woo_KigoCloud_KigoKasa_Switch::ACTION, array( 'Woo_KigoCloud_KigoKasa_Switch', 'handle_switch' ) );
		// Copy of the KigoKasa order meta once that plugin is off.
		add_action( 'admin_init', array( 'Woo_KigoCloud_KigoKasa_Switch', 'maybe_copy_order_meta' ) );
		add_action( 'deactivated_plugin', array( 'Woo_KigoCloud_KigoKasa_Switch', 'on_plugin_deactivated' ) );
		add_action( Woo_KigoCloud_KigoKasa_Switch::META_CRON, array( 'Woo_KigoCloud_KigoKasa_Switch', 'run_order_meta_copy' ) );

		$this->loader->add_action( 'init', $plugin_migrator, 'check_for_updates' );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'show_admin_notice' );

        $this->loader->add_action('rest_api_init', $plugin_rest, 'register_sku_endpoint');
		$this->loader->add_action('rest_api_init', $plugin_rest, 'register_product_sku_endpoint');

		// Plugins list helpers (Settings link + GitHub link).
		if ( defined( 'WOO_KIGOCLOUD_PLUGIN_FILE' ) ) {
			$basename = plugin_basename( WOO_KIGOCLOUD_PLUGIN_FILE );
			$this->loader->add_filter( 'plugin_action_links_' . $basename, $plugin_admin, 'plugin_action_links' );
			$this->loader->add_filter( 'plugin_row_meta', $plugin_admin, 'plugin_row_meta', 10, 2 );
		}
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$plugin_public = new Woo_KigoCloud_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
		// Anchor price under the product price (_kigo_anchor_price meta from KigoCloud).
		$this->loader->add_filter( 'woocommerce_get_price_html', $plugin_public, 'anchor_price_html', 20, 2 );
		// The selected variation shows its own base price day when the variations show different days.
		$this->loader->add_filter( 'woocommerce_show_variation_price', $plugin_public, 'show_variation_price', 20, 3 );

	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Woo_KigoCloud_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

}
