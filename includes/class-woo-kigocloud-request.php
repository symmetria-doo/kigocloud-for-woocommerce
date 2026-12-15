<?php
/**
 * @author    Dejan Potocic <dpotocic@gmail.com>
 * @since     24.2.2020.
 * @copyright Symmetria d.o.o. Zagreb 2020
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Woo_KigoCloud_Request')) {
    class Woo_KigoCloud_Request
    {
        const DEFAULT_API_URL = 'https://app.kigo.cloud/hr/api/v1/';

        public $apiURL;

        public function __construct()
        {
            $this->apiURL = self::resolveApiUrl();
        }

        /**
         * The endpoint is no longer editable from the admin screen. Pointing the
         * integration at another host would send the API credentials and the order
         * data there, so that switch does not belong in a screen every shop admin
         * can open. Support can still override it, but only from code the shop
         * owner controls:
         *
         *   define( 'WOO_KIGOCLOUD_API_URL', 'https://…/hr/api/v1/' );  // wp-config.php
         *   add_filter( 'kigocloud_api_url', function () { return '…'; } );
         *
         * A value stored by an earlier version is still honoured so shops that talk
         * to a non-default instance keep working after the update, except the KigoKasa
         * server: 2.1.19 - 2.2.2 stored it when copying the KigoKasa settings, and
         * KigoCloud sends nothing there.
         */
        public static function resolveApiUrl()
        {
            $configured = '';
            if (defined('WOO_KIGOCLOUD_API_URL')) {
                $configured = (string) WOO_KIGOCLOUD_API_URL;
            }
            if ($configured === '') {
                $stored = (string) get_option('kigocloud_api_url', '');
                if (!self::is_kigokasa_url($stored)) {
                    $configured = $stored;
                }
            }
            $configured = trim((string) apply_filters('kigocloud_api_url', $configured));
            if ($configured !== '') {
                return rtrim($configured, '/') . '/';
            }
            return self::DEFAULT_API_URL;
        }

        /**
         * Kigo.Cloud item reference for a shipping line: the one set for that
         * One code for every shipping method (the price is the order's): the
         * shipping reference, else "shipping". $instanceId is kept for callers.
         *
         * @param int|string $instanceId shipping method instance id from the order line
         * @return string
         */
        public static function shipping_reference($instanceId)
        {
            // One code for every shipping method: the price comes from the order.
            $general = trim((string) get_option('kigocloud_shipping_reference', 'shipping'));

            return $general === '' ? 'shipping' : $general;
        }

        /**
         * @param string $url
         * @return bool True for an address on the KigoKasa server (kigoserver.com).
         */
        public static function is_kigokasa_url($url)
        {
            $host = strtolower((string) wp_parse_url((string) $url, PHP_URL_HOST));
            return $host === 'kigoserver.com' || substr($host, -15) === '.kigoserver.com';
        }

        /**
         * API keys exist only on the Kigo.Cloud address; an endpoint set in code
         * (constant or filter) to another host takes only username and password.
         *
         * @return bool
         */
        public static function accepts_api_key()
        {
            return strpos((string) wp_parse_url(self::resolveApiUrl(), PHP_URL_HOST), 'kigo.cloud') !== false;
        }

        /**
         * @return string The saved API key, empty when there is none or the address takes no keys.
         */
        public static function api_key()
        {
            return self::accepts_api_key() ? trim((string) get_option('kigocloud_api_key', '')) : '';
        }

        /**
         * @return bool True once the shop has entered an API key, or an API username and password.
         */
        public static function has_credentials()
        {
            return self::api_key() !== ''
                || (trim((string) get_option('kigocloud_username', '')) !== ''
                    && (string) get_option('kigocloud_password', '') !== '');
        }

        /** Last login check: array('time', 'ok', 'message'). Not autoloaded. */
        const OPTION_LOGIN_CHECK = 'kigocloud_login_check';

        /**
         * Every save of the settings form asks Kigo.Cloud once whether it takes
         * the saved login, so the Connection tab says so at once instead of the
         * first order failing.
         */
        public static function init_login_check()
        {
            add_action('admin_init', array(__CLASS__, 'on_settings_form'));
        }

        /**
         * @return bool this request saves the plugin's settings form
         */
        public static function is_settings_save()
        {
            return isset($GLOBALS['pagenow'], $_POST['option_page'])
                && $GLOBALS['pagenow'] === 'options.php'
                && 'kigocloud_settings' === sanitize_key(wp_unslash($_POST['option_page'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php checks the nonce
        }

        /**
         * Hooked on `admin_init`: the check runs at the end of the save, with the
         * login just saved.
         */
        public static function on_settings_form()
        {
            if (self::is_settings_save()) {
                // The "updated, review and save your settings" notice is done once they are saved.
                delete_option('kigocloud_show_migration_notice');
            }
            if (self::is_settings_save() && !has_action('shutdown', array(__CLASS__, 'check_login'))) {
                add_action('shutdown', array(__CLASS__, 'check_login'), 5);
            }
        }

        /**
         * Asks Kigo.Cloud for one item with the saved login and stores the answer.
         *
         * @return array|null the stored check, null without a login
         */
        public static function check_login()
        {
            if (!self::has_credentials()) {
                delete_option(self::OPTION_LOGIN_CHECK);
                return null;
            }
            $answer = self::call('GET', 'item/list?pageSize=1');
            $check = array(
                'time'    => time(),
                'ok'      => !is_wp_error($answer),
                'message' => is_wp_error($answer) ? $answer->get_error_message() : '',
                'key'     => self::api_key() !== '',
            );
            update_option(self::OPTION_LOGIN_CHECK, $check, false);

            return $check;
        }

        /**
         * @return array the last login check, array() before the first one
         */
        public static function login_check()
        {
            $check = get_option(self::OPTION_LOGIN_CHECK, array());

            return is_array($check) ? $check : array();
        }

        /**
         * What to do about a login Kigo.Cloud refused, from its error message.
         *
         * @param string $message
         * @return string empty when there is nothing more to say
         */
        public static function login_hint($message)
        {
            $message = (string) $message;
            if (strpos($message, 'legacy way') !== false) {
                return __('Kigo.Cloud refused the API key from the Connection tab: the Kigo.Cloud account is set to take only the username and password. In Kigo.Cloud, Opcije > Integracije > API ključevi > Postavke, choose API ključ, then click Save all settings here again.', 'kigocloud-for-woocommerce');
            }
            if (strpos($message, 'API keys only') !== false) {
                return __('Kigo.Cloud refused the username and password from the Connection tab: the Kigo.Cloud account takes API keys only. Enter an API key on the Connection tab.', 'kigocloud-for-woocommerce');
            }
            if (strpos($message, 'Wrong API key') !== false || strpos($message, 'revoked') !== false) {
                return __('Kigo.Cloud does not know the API key from the Connection tab, or it was revoked. Create a new key in Kigo.Cloud under Opcije > Integracije > API ključevi and paste it on the Connection tab.', 'kigocloud-for-woocommerce');
            }
            if (strpos($message, 'does not allow this action') !== false) {
                return __('The API key from the Connection tab may only read. Create a key with the permissions Čitanje i pisanje in Kigo.Cloud under Opcije > Integracije > API ključevi and paste it on the Connection tab.', 'kigocloud-for-woocommerce');
            }
            if (strpos($message, 'Wrong credentials') !== false) {
                return __('Kigo.Cloud refused the username and password from the Connection tab: they must be those of the Kigo.Cloud administrator.', 'kigocloud-for-woocommerce');
            }

            return '';
        }

        /**
         * What the shop owner reads about a refused call: the plain explanation of
         * a known refusal, otherwise Kigo.Cloud's own message.
         *
         * @param string $message
         * @return string
         */
        public static function describe_error($message)
        {
            $hint = self::login_hint($message);

            return $hint !== '' ? $hint : (string) $message;
        }

        /**
         * Login headers of every API call: the API key when one is saved, otherwise the
         * username and the md5 of the password.
         *
         * KigoCloud reads the literal header names "HTTP_X_USERNAME" / "HTTP_X_PASSWORD"
         * (protected/modules/v1/components/RestController.php). Do NOT change these to
         * the more standard "X-Username" form.
         *
         * @return array
         */
        public static function auth_headers()
        {
            $key = self::api_key();
            if ($key !== '') {
                return array('Authorization' => 'Bearer ' . $key);
            }

            $username = (string) get_option('kigocloud_username', '');
            $password = (string) get_option('kigocloud_password', '');
            if ($username !== 'admin_demo') { // the demo account takes the password as it is
                $password = md5($password);
            }

            return array(
                'HTTP_X_USERNAME' => $username,
                'HTTP_X_PASSWORD' => $password,
            );
        }

        /**
         * Name of the document type, as in the order note and the e-mail.
         *
         * @param string  $documentType '1' invoice, '2' offer, '3' work order, '5' customer order
         * @param MO|null $translations From language_translations(); null = the shop's language.
         * @return string
         */
        public static function document_type_title($documentType, $translations = null)
        {
            if ((string) $documentType === '2') {
                return $translations ? $translations->translate('Offer') : __('Offer', 'kigocloud-for-woocommerce');
            }
            if ((string) $documentType === '5') {
                return $translations ? $translations->translate('Customer order') : __('Customer order', 'kigocloud-for-woocommerce');
            }
            if ((string) $documentType === '3') {
                return $translations ? $translations->translate('Work order') : __('Work order', 'kigocloud-for-woocommerce');
            }
            return $translations ? $translations->translate('Invoice') : __('Invoice', 'kigocloud-for-woocommerce');
        }

        /** Countries whose customers get German with the "by country" setting. */
        const GERMAN_COUNTRIES = array('DE', 'AT', 'CH', 'LI');

        /** Locale of the plugin's own translation file for each document language. */
        const MAIL_LOCALES = array('en' => 'en_US', 'de' => 'de_DE');

        /**
         * Language of the document and the e-mail for a customer, by the
         * "Language for foreign customers" option (kigocloud_english_for_foreign:
         * 0 = off, 1 = English, 2 = by country). A customer from Croatia, or
         * one without a country on the order, always gets Croatian. The plugin
         * is the one deciding: it asks KigoCloud for the language by calling
         * the API under /en/ or /de/ instead of /hr/, and KigoCloud takes the
         * language from the address.
         *
         * @param string $country Two-letter country code from the order.
         * @return string 'hr', 'en' or 'de'
         */
        public static function document_language($country)
        {
            $mode    = (string) get_option('kigocloud_english_for_foreign', '0');
            $country = strtoupper(trim((string) $country));
            if (($mode !== '1' && $mode !== '2') || $country === '' || $country === 'HR') {
                return 'hr';
            }
            if ($mode === '2' && in_array($country, self::GERMAN_COUNTRIES, true)) {
                return 'de';
            }
            return 'en';
        }

        /**
         * @param string $apiUrl
         * @param string $language 'hr', 'en' or 'de'
         * @return string The same endpoint with the language part set to $language.
         */
        public static function language_api_url($apiUrl, $language)
        {
            if ($language === 'hr') {
                return $apiUrl;
            }
            return str_replace('/hr/api/v1/', '/' . $language . '/api/v1/', $apiUrl);
        }

        /**
         * Hooked on `woocommerce_order_status_changed` (4 args, but we
         * pull the order via wc_get_order for HPOS compatibility, so the
         * 4th `$order` arg is intentionally unused).
         *
         * @param int    $order_id
         * @param string $old_status
         * @param string $new_status
         */
        public function on_order_status_change($order_id, $old_status, $new_status)
        {
            // The KigoKasa plugin keeps sending until the shop switches over.
            if (Woo_KigoCloud_KigoKasa_Switch::is_kigokasa_active()) {
                return;
            }

            // Nothing is sent to KigoCloud until the shop has entered an API login.
            if (!self::has_credentials()) {
                return;
            }

            $order = wc_get_order($order_id);
            if (!$order) {
                return;
            }

            $rules = self::order_rules($order);
            if (empty($rules)) {
                return;
            }
            foreach (Woo_KigoCloud_Rules::started_by($rules, $old_status, $new_status) as $rule) {
                $this->send_once($order, $rule, $rules);
            }
        }

        /**
         * Rules for the order's payment method (Orders tab). An order paid in full with a gift voucher has no
         * payment method: it gets an invoice as soon as it is placed.
         *
         * @param WC_Order $order
         * @return array
         */
        private static function order_rules($order)
        {
            if (self::is_voucher_only($order)) {
                return array(array(
                    'status' => Woo_KigoCloud_Rules::PLACED,
                    'type'   => Woo_KigoCloud_Rules::TYPE_INVOICE,
                    'pdf'    => get_option('kigocloud_pdf_payment_type-' . esc_attr($order->get_payment_method())) === '1',
                ));
            }
            $rules = Woo_KigoCloud_Rules::for_method($order->get_payment_method());
            // only for a payment method WooCommerce still knows
            if (empty($rules) || !wc_get_payment_gateway_by_order($order)) {
                return array();
            }
            return $rules;
        }

        /** Order action on the order screen that sends an order without a document again (since 2.3.8). */
        const ORDER_ACTION = 'kigocloud_send_order';

        /**
         * Rules that the order's status asks for and that have not made their document (the sending failed:
         * KigoCloud did not answer or refused the order).
         *
         * @param WC_Order $order
         * @return array
         */
        private static function rules_left($order)
        {
            if (!$order || Woo_KigoCloud_KigoKasa_Switch::is_kigokasa_active() || !self::has_credentials()) {
                return array();
            }
            $rules = self::order_rules($order);
            $documents = Woo_KigoCloud_Rules::documents($order);
            $status = $order->get_status();
            if (count($rules) === 1) {
                // one document per order (every shop before 2.4.0): as 2.3.9, an order that is placed and
                // has no document can be sent, whatever status its rule waits for
                $placed = in_array($status, Woo_KigoCloud_Rules::PLACED_STATUSES, true) || $status === $rules[0]['status'];
                return ($placed && empty($documents)) ? $rules : array();
            }
            $left = array();
            foreach (Woo_KigoCloud_Rules::due_at($rules, $status) as $rule) {
                if (Woo_KigoCloud_Rules::may_make($documents, $rules, $rule['type'])) {
                    $left[] = $rule;
                }
            }
            return $left;
        }

        /**
         * Filter `woocommerce_order_actions`: "Send to KigoCloud" for an order whose sending failed
         * (KigoCloud did not answer, refused the order), so it is sent without changing its status.
         *
         * @param array         $actions
         * @param WC_Order|null $order
         * @return array
         */
        public function order_actions($actions, $order = null)
        {
            if (!$order) {
                global $theorder;
                $order = $theorder;
            }
            if ($order instanceof WC_Order && self::rules_left($order)) {
                $actions[self::ORDER_ACTION] = __('Send to KigoCloud', 'kigocloud-for-woocommerce');
            }
            return $actions;
        }

        /**
         * Action `woocommerce_order_action_kigocloud_send_order`: makes what the order's status asks for and
         * is missing, as a status change would, once each (send_once). The answer goes to the order notes:
         * the document number on success (as always), the reason from the log otherwise.
         *
         * @param WC_Order $order
         */
        public function on_order_action_send($order)
        {
            $rules = self::order_rules($order);
            foreach (self::rules_left($order) as $rule) {
                $this->send_once($order, $rule, $rules);
                $order->read_meta_data(true);
                if (Woo_KigoCloud_Rules::has_type(Woo_KigoCloud_Rules::documents($order), $rule['type'])) {
                    continue;
                }
                $reason = '';
                foreach (array_reverse((array) get_option('kigocloud_recent_logs', array())) as $log) {
                    if (isset($log['order_id']) && (int) $log['order_id'] === (int) $order->get_id()) {
                        $reason = isset($log['message']) ? (string) $log['message'] : '';
                        break;
                    }
                }
                /* translators: %s: the reason KigoCloud gave */
                $order->add_order_note(sprintf(__('KigoCloud: the document was not created. %s', 'kigocloud-for-woocommerce'), $reason));
                return;
            }
        }

        /**
         * Sends the order while holding a database lock, so two status changes
         * arriving together (payment callback and the customer's return) cannot
         * both create a document.
         *
         * Every document type at most once per order: the documents of the order are read again under the
         * lock, and Kigo.Cloud refuses a second one with the same internal_number and type.
         *
         * @param WC_Order $order
         * @param array    $rule  array('type' => pos_type, 'pdf' => bool)
         * @param array    $rules all rules of the payment method
         */
        private function send_once($order, $rule, $rules)
        {
            global $wpdb;

            $lock   = 'kigocloud_order_' . $order->get_id();
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a MySQL named lock, nothing to cache.
            $locked = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock));
            if ($locked !== null && (int) $locked === 0) {
                return; // another request is sending this order right now
            }
            // NULL means the database could not give a lock at all: send as before rather than not at all.

            try {
                // The other request may have finished between the check above and the lock.
                $order->read_meta_data(true);
                $documents = Woo_KigoCloud_Rules::documents($order);
                if (Woo_KigoCloud_Rules::may_make($documents, $rules, $rule['type'])) {
                    $this->execute_api_call('invoice/create', $order, $rule, Woo_KigoCloud_Rules::made_from($documents, $rule['type']));
                }
            } finally {
                if ((int) $locked === 1) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- releases the lock taken above.
                    $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
                }
            }
        }

        /**
         * @param string      $command
         * @param WC_Order    $order
         * @param array       $rule     array('type' => pos_type, 'pdf' => bool)
         * @param string|null $fromType pos_type of the order's document the new one is made from
         * @return WP_Error
         */
        private function execute_api_call($command, $order, $rule, $fromType = null)
        {
            $orderData         = $order->get_data();
            $documentType      = (string) $rule['type'];
            $voucherOnly       = self::is_voucher_only($order);

            $documentTypeTitle = self::document_type_title($documentType);

            $invoiceNote = '';
            $customerNote = $order->get_customer_note();
            if ($customerNote !== '') {
                $invoiceNote = $customerNote . "\r\n";
            }

            $mainBody           = new stdClass();
            $mainBody->pin      = get_option('kigocloud_pin');
            $mainBody->pos_type = $documentType;
            $mainBody->payment  = $voucherOnly ? 'T' : get_option('kigocloud_payment_type' . '-' . esc_attr($orderData['payment_method']));
            // Cheque was offered until 2.1.28, but KigoCloud rejects it: a gateway still saved with it goes as Other
            if ($mainBody->payment === 'C') {
                $mainBody->payment = 'O';
            }
            $mainBody->note     = $invoiceNote . __('Web Order #', 'kigocloud-for-woocommerce') . $order->get_order_number();
            $mainBody->internal_number = 'web' . $order->get_order_number();
            if ($fromType !== null) {
                // Kigo.Cloud makes it from the order's earlier document with this internal_number
                $mainBody->from_pos_type = (int) $fromType;
            }

			$fillMissingSKU = get_option('kigocloud_fill_empty_sku', 0);

            // With taxes switched off in WooCommerce the order carries no tax at all, which says nothing
            // about the real rate: then no rate is sent and the document uses the rate of the item itself.
            $sendVatPercent = wc_tax_enabled();

            // paid with a Kigo.Cloud gift voucher: the items go at their price before the voucher,
            // Kigo.Cloud puts the used voucher on the invoice
            $voucherPaid = Woo_KigoCloud_Gift_Voucher::from_order($order);

            $items = array();
            $depositOn = Woo_KigoCloud_Licence::allows_deposit(); // povratna naknada switched on in Kigo.Cloud
            foreach (array_unique($order->get_items()) as $itemKey => $itemValue) { // this includes any coupons or discounts
                $itemName = $itemValue->get_name();
                $itemData = $itemValue->get_data();
                $product  = $itemValue->get_product();
                $itemSku  = $product ? $product->get_sku() : ''; // the product may be deleted since the order

                $taxRate = $this->get_lines_tax_rate($order, array($itemValue));

                $quantity    = (float)($itemData['quantity'] !== 0) ? $itemData['quantity'] : 1;
                // what the buyer paid for one piece, tax included, as on the order
                $voucherPart  = isset($voucherPaid['by_item'][$itemKey]) ? $voucherPaid['by_item'][$itemKey] : 0;
                $currentPrice = round(((float)$itemValue->get_total() + (float)$itemValue->get_total_tax() + $voucherPart) / $quantity, 4);

				if (empty($itemSku) && $fillMissingSKU == 1) {
					// from the product (or its variation), so the same product gets the same SKU on every order;
					// the order line id is used only when the line has no product at all
					$skuSource = $itemValue->get_variation_id() ? $itemValue->get_variation_id() : $itemValue->get_product_id();
					$itemSku = 'sku-' . ($skuSource ? $skuSource : $itemValue->get_id());
				}

                $item            = new stdClass();
                $item->reference = $itemSku;
                $item->quantity  = $quantity;
                $item->price     = $currentPrice;
                $item->item_name    = $itemName; // set name and tax rate for those items that not exist in kigocloud or not found by reference/sku
                if ($sendVatPercent) {
                    $item->vat_percent = $taxRate;
                }
                // deposit (povratna naknada) per piece from the product field, part of the price; only for a
                // product that has it, so other orders go as before. A coupon may take the paid price under the
                // deposit: then the deposit is what the buyer paid for the piece. A deposit above the price of
                // the piece before the coupon is a wrong field and goes as it is, so Kigo.Cloud refuses it with
                // a message on the order instead of an invoice with the whole price as the deposit.
                // Since 2.3.1 the cart takes the deposit out of the line into its own row and the order line keeps
                // the deposit per piece: the line goes to Kigo.Cloud with the deposit back in its price, as sold
                // (the deposit row is not sent as an item, see the fees below).
                $lineDeposit = (float) $itemValue->get_meta(Woo_KigoCloud_Deposit::LINE_META, true);
                $deposit = ($lineDeposit <= 0 && $depositOn) ? Woo_KigoCloud_Deposit::for_product($product) : 0.0;
                if ($lineDeposit > 0) {
                    $item->price = round($currentPrice + $lineDeposit, 4);
                    $item->pet   = round($lineDeposit, 4);
                } elseif ($deposit > 0) {
                    // an order without the deposit row (made in the admin, or before 2.3.1): the price includes it
                    $listPrice = round(((float)$itemValue->get_subtotal() + (float)$itemValue->get_subtotal_tax()) / $quantity, 4);
                    $item->pet = round($deposit <= $listPrice ? min($deposit, max(0.0, $currentPrice)) : $deposit, 4);
                }
                // $item->discount_percent = 0.00; TODO add option for this

                $items[] = $item;
            }

            // Get all fees in the order
            foreach ($order->get_fees() as $fee) {
                if ($fee->get_meta(Woo_KigoCloud_Deposit::FEE_META, true)) {
                    continue; // the deposit row: already in the lines as pet
                }
                if (Woo_KigoCloud_Gift_Voucher::is_payment_fee($fee)) {
                    continue; // paid with a multi-purpose voucher: goes in gift_vouchers, not as an item
                }
                $fee_name = $fee->get_name(); // Fee name
                $fee_total = $fee->get_total(); // Fee amount
                $fee_tax = $fee->get_total_tax(); // Fee tax

                $item                   = new stdClass();
                $item->item_type        = 2; // service
                $item->reference        = 'fee-' . sanitize_title($fee_name);
                $item->item_name        = $fee_name;
                $item->price            = (float)$fee_total + (float)$fee_tax;
                if ($sendVatPercent) {
                    $item->vat_percent  = $this->get_lines_tax_rate($order, array($fee));
                }
                $item->discount_percent = 0.00; // This could be done without discount_percent set, because fees are Services not Articles.
                $item->quantity         = 1;
                $items[]                = $item;
            }

            // Shipping: one line per shipping method on the order, each with the
            // Kigo.Cloud reference set for that method on the Orders tab, or the
            // general shipping reference when the method has none.
            $shippingItems = array();
            foreach ($order->get_items('shipping') as $shippingLine) {
                $lineShipping = (float)$shippingLine->get_total() + (float)$shippingLine->get_total_tax(); // base + tax
                if ($lineShipping <= 0) {
                    continue;
                }
                $item                   = new stdClass();
                $shippingItems[]        = $item;
                $item->reference        = self::shipping_reference($shippingLine->get_instance_id());
                $item->item_name        = __('Dostava', 'kigocloud-for-woocommerce');
                $item->price            = $lineShipping;
                if ($sendVatPercent) {
                    $item->vat_percent  = $this->get_lines_tax_rate($order, array($shippingLine));
                }
                $item->discount_percent = 0.00; // This could be done without discount_percent set, because shipping should be Service not Article.
                $item->quantity         = 1; //always one
                $item->item_type        = 2; // service
                $items[]                = $item;
            }

            $mainBody->items = $items;
            if (!empty($voucherPaid['vouchers'])) {
                $mainBody->gift_vouchers = $voucherPaid['vouchers'];
            }

            $client   = new stdClass();
            $vatField = 'shipping';
            $vat_number = null;

            if ((isset($orderData['billing']['first_name']) && $orderData['billing']['first_name'] !== '')) {
                $vatField = 'billing';
            }
            $vat_number_field = '_' . $vatField . '_vat_number';

            // Retrieve the custom mapping configuration from plugin settings
            $customMapping = get_option('kigocloud_custom_mapping', '');

            // Convert mapping string to an associative array.
            // Skip any pair that does not contain a colon to avoid
            // PHP undefined-index notices on malformed input.
            $mappingRules = array();
            if (!empty($customMapping)) {
                foreach (explode(',', $customMapping) as $pair) {
                    $parts = explode(':', trim($pair), 2);
                    if (count($parts) !== 2) {
                        continue;
                    }
                    $key = trim($parts[0]);
                    $val = trim($parts[1]);
                    if ($key === '' || $val === '') {
                        continue;
                    }
                    $mappingRules[$key] = $val;
                }
            }

            $show_vat_invoice = get_option('kigocloud_vat_invoices', 0);
            if ($show_vat_invoice == 2) {
                // Add custom mapping rules for VAT number fields: kigocloud_vat_invoices_company, kigocloud_vat_invoices_address, kigocloud_vat_invoices_city, kigocloud_vat_invoices_zip, kigocloud_vat_invoices_vat_number
                $mappingRules['kigocloud_vat_invoices_company'] = $vatField . '.company';
                $mappingRules['kigocloud_vat_invoices_address'] = $vatField . '.address_1';
                $mappingRules['kigocloud_vat_invoices_city'] = $vatField . '.city';
                $mappingRules['kigocloud_vat_invoices_zip'] = $vatField . '.postcode';
                $mappingRules['kigocloud_vat_invoices_vat_number'] = $vat_number_field;

                // R1 data on orders placed while the KigoKasa plugin was active.
                $mappingRules['woo_kigokasa_api_vat_invoices_company'] = $vatField . '.company';
                $mappingRules['woo_kigokasa_api_vat_invoices_address'] = $vatField . '.address_1';
                $mappingRules['woo_kigokasa_api_vat_invoices_city'] = $vatField . '.city';
                $mappingRules['woo_kigokasa_api_vat_invoices_zip'] = $vatField . '.postcode';
                $mappingRules['woo_kigokasa_api_vat_invoices_vat_number'] = $vat_number_field;
            }

            $meta_data = $orderData['meta_data'];
            foreach ( $meta_data as $data => $meta_value ) {
                $data = $meta_value->get_data();
                if ( $data['key'] === $vat_number_field ) {
                    $vat_number = ( isset( $data['value'] ) && $data['value'] !== '' ) ? $data['value'] : '';
                }
                // Iterate through meta_data and apply mapping if applicable
                // An empty source field is skipped: with the full R1 block on the classic checkout the hidden
                // company fields are saved empty when the buyer does not ask for R1, and they must not
                // wipe the buyer's own address.
                if (!empty($data['key']) && isset($mappingRules[$data['key']]) && isset($data['value']) && $data['value'] !== '') {
                    $wooKey = $mappingRules[$data['key']];

                    // Check if the WooCommerce key is a nested key like "billing.company" or "shipping.address_1"
                    if (strpos($wooKey, '.') !== false) {
                        $keyParts = explode('.', $wooKey);
                        if (isset($keyParts[0]) && isset($keyParts[1])) {
                            $section = $keyParts[0]; // billing, shipping, etc.
                            $field   = $keyParts[1]; // actual field (e.g., company, vat_number)

                            // Ensure the section exists in orderData before assigning
                            if (isset($orderData[$section])) {
                                $orderData[$section][$field] = $data['value'];
                            }
                        }
                    } else {
                        // If it's a direct key, just assign normally
                        $orderData[$wooKey] = $data['value'];
                    }

                    // Special case: If it's a VAT number, store it separately
                    if ($wooKey === $vat_number_field) {
                        $vat_number = !empty($data['value']) ? $data['value'] : '';
                    }
                }
            }

            $first_name = ( isset( $orderData[ $vatField ]['first_name'] ) && $orderData[ $vatField ]['first_name'] !== '' ) ? $orderData[ $vatField ]['first_name'] : '';
            $last_name  = ( isset( $orderData[ $vatField ]['last_name'] ) && $orderData[ $vatField ]['last_name'] !== '' ) ? $orderData[ $vatField ]['last_name'] : '';
            $address_1  = ( isset( $orderData[ $vatField ]['address_1'] ) && $orderData[ $vatField ]['address_1'] !== '' ) ? $orderData[ $vatField ]['address_1'] : '';
            //$address_2  = ( isset( $orderData[ $vatField ]['address_2'] ) && $orderData[ $vatField ]['address_2'] !== '' ) ? $orderData[ $vatField ]['address_2'] : '';
            $city       = ( isset( $orderData[ $vatField ]['city'] ) && $orderData[ $vatField ]['city'] !== '' ) ? $orderData[ $vatField ]['city'] : '';
            //$state      = ( isset( $orderData[ $vatField ]['state'] ) && $orderData[ $vatField ]['state'] !== '' ) ? $orderData[ $vatField ]['state'] : '';
            $country    = ( isset( $orderData[ $vatField ]['country'] ) && $orderData[ $vatField ]['country'] !== '' ) ? $orderData[ $vatField ]['country'] : '';
            $postcode   = ( isset( $orderData[ $vatField ]['postcode'] ) && $orderData[ $vatField ]['postcode'] !== '' ) ? $orderData[ $vatField ]['postcode'] : '';
            $email      = ( isset( $orderData[ $vatField ]['email'] ) && $orderData[ $vatField ]['email'] !== '' ) ? $orderData[ $vatField ]['email'] : '';
            $phone      = ( isset( $orderData[ $vatField ]['phone'] ) && $orderData[ $vatField ]['phone'] !== '' ) ? $orderData[ $vatField ]['phone'] : '';
            $company    = ( isset( $orderData[ $vatField ]['company'] ) && $orderData[ $vatField ]['company'] !== '' ) ? $orderData[ $vatField ]['company'] : '';

            $fullName = $first_name . ' ' . $last_name;

            $client->oib            = $vat_number ? $vat_number : '-ORDER-' . $order->get_order_number(); // It tells API to add new client but not to render OIB
            $client->company_name   = $company ? $company : $fullName;
            $client->street         = $address_1;
            $client->city           = $city;
            $client->zip            = $postcode;
            $client->email          = $email;
            $client->phone          = $phone;
            $client->contact_person = $fullName;
            $client->country_iso    = $country; // 2-letter country code
	        $client->client_vat_type = $vat_number ? 0 : 1; // 0 - B2B with VAT number, 1 - B2C with or without VAT number

            $mainBody->client = $client;

            // Country the goods are shipped to: Kigo.Cloud places an EU distance sale (OSS) there.
            // An order without shipping (virtual goods) goes where the buyer is.
            $shippingCountry = $order->get_shipping_country();
            $mainBody->delivery_country_iso = $shippingCountry ? $shippingCountry : $country;

            $language = self::document_language($country);
            $apiUrl   = self::language_api_url($this->apiURL, $language);

            // The plugin's own texts on the document follow the document's language.
            $translations = self::language_translations($language);
            if ($translations) {
                $mainBody->note = $invoiceNote . $translations->translate('Web Order #') . $order->get_order_number();
                foreach ($shippingItems as $shippingItem) {
                    $shippingItem->item_name = $translations->translate('Dostava');
                }
            }

            $postURL = esc_url_raw($apiUrl . $command);
            $payload = array(
                'method'      => 'POST',
                'timeout'     => 30,
                'redirection' => 0,
                'blocking'    => true,
                'httpversion' => '1.0',
                'data_format' => 'body',
                'headers'     => array_merge(self::auth_headers(), array(
                    'Expect'          => '',
                    'Content-Type'    => 'application/json',
                    'Charset'         => 'utf-8',
                    'Accept'          => 'application/json',
                )),
                'body'        => wp_json_encode($mainBody),
            );

            $response = wp_remote_post($postURL, $payload);

            if (is_wp_error($response)) {
                $error_code    = $response->get_error_code();
                $error_message = $response->get_error_message();
                self::log_call($order->get_id(), $command, false, $error_code . ': ' . $error_message);
                return new \WP_Error($error_code, $error_message);
            }

            $rawBody = wp_remote_retrieve_body($response);
            $body    = json_decode($rawBody);

            if (!is_object($body)) {
                $excerpt = wp_strip_all_tags((string) $rawBody);
                $excerpt = function_exists('mb_substr') ? mb_substr($excerpt, 0, 200) : substr($excerpt, 0, 200);
                self::log_call($order->get_id(), $command, false, 'Invalid JSON: ' . $excerpt);
                return;
            }

            if (empty($body->pos_number) && isset($body->data->existing) && is_object($body->data->existing) && !empty($body->data->existing->pos_number)) {
                // KigoCloud already has a document for this order: link it instead of leaving the order without one.
                $body = $body->data->existing;
            }

            if (!empty($body->pos_number)) {
                $formattedPosNumber = $body->pos_number
                    . '/' . (isset($body->fina_data_place_short) ? $body->fina_data_place_short : '')
                    . '/' . (isset($body->fina_data_place_pos) ? $body->fina_data_place_pos : '');
                $paymentLabel = isset($body->payment_label) ? $body->payment_label : '';
                /* translators: 1: document type (Invoice or Offer), 2: document number, 3: payment type */
                $note = __('KigoCloud %1$s created with document number %2$s and payment type %3$s', 'kigocloud-for-woocommerce');
                $order->add_order_note(sprintf($note, $documentTypeTitle, $formattedPosNumber, $paymentLabel));

                // HPOS-compatible meta storage. update_post_meta would
                // bypass the HPOS orders table on stores that have
                // migrated away from CPT order storage.
                // the order's documents, and the last one in the meta the shop screens read
                $documents = Woo_KigoCloud_Rules::documents($order);
                $documents[] = array('type' => $documentType, 'id_pos' => isset($body->id_pos) ? (string) $body->id_pos : '', 'number' => $formattedPosNumber);
                $order->update_meta_data(Woo_KigoCloud_Rules::DOCS_META, wp_json_encode($documents));
                $order->update_meta_data('_kigocloud_id_pos', isset($body->id_pos) ? $body->id_pos : '');
                $order->update_meta_data('_kigocloud_pos_number', $formattedPosNumber);
                $order->update_meta_data('_kigocloud_doc_type', $documentTypeTitle);
                $order->save();

                self::log_call($order->get_id(), $command, true, $documentTypeTitle . ' ' . $formattedPosNumber);
                Woo_KigoCloud_Gift_Voucher::forget_order_vouchers($order);

                if (!empty($rule['pdf'])) {
                    // The order note above stays in the shop's language, the
                    // e-mail to a foreign customer goes out in the document's language.
                    $mailTitle = self::document_type_title($documentType, $translations);
                    $this->send_invoice_email($order, $body, sanitize_email($email), $mailTitle, $formattedPosNumber, $fullName, $apiUrl, $translations);
                }
            } else {
                $msg = isset($body->error) ? $body->error : (isset($body->message) ? $body->message : __('No document number returned', 'kigocloud-for-woocommerce'));
                self::log_call($order->get_id(), $command, false, is_scalar($msg) ? (string) $msg : wp_json_encode($msg));
            }
        }

        /**
         * Order with nothing left to pay because a Kigo.Cloud gift voucher paid it (WooCommerce then
         * keeps no payment method).
         *
         * @param WC_Order $order
         * @return bool
         */
        private static function is_voucher_only($order)
        {
            if ($order->get_payment_method() !== '' || (float) $order->get_total() > 0) {
                return false;
            }
            $paid = Woo_KigoCloud_Gift_Voucher::from_order($order);
            return !empty($paid['vouchers']);
        }

        /**
         * Order cancelled or refunded in the shop: Kigo.Cloud cancels the invoice of the order (storno),
         * or, when the order has only an offer so far, releases the gift vouchers reserved for it.
         * Once per order.
         *
         * @param int    $order_id
         * @param string $old_status
         * @param string $new_status
         */
        public function on_order_cancelled($order_id, $old_status, $new_status)
        {
            if (!in_array($new_status, array('cancelled', 'refunded'), true) || !self::has_credentials()) {
                return;
            }
            $order = wc_get_order($order_id);
            if (!$order || empty($order->get_meta('_kigocloud_id_pos')) || $order->get_meta('_kigocloud_cancelled')) {
                return;
            }

            $command = 'invoice/cancelOrder';
            $body    = self::call('POST', $command, array(
                'pin'             => get_option('kigocloud_pin'),
                'internal_number' => 'web' . $order->get_order_number(),
            ));
            if (is_wp_error($body)) {
                self::log_call($order->get_id(), $command, false, $body->get_error_message());
                return;
            }
            if (!is_object($body) || empty($body->result)) {
                $msg = (is_object($body) && isset($body->message)) ? $body->message : __('No answer from KigoCloud', 'kigocloud-for-woocommerce');
                self::log_call($order->get_id(), $command, false, is_scalar($msg) ? (string) $msg : wp_json_encode($msg));
                return;
            }

            if ($body->result === 'storno') {
                $stornoNumber = $body->pos_number
                    . '/' . (isset($body->fina_data_place_short) ? $body->fina_data_place_short : '')
                    . '/' . (isset($body->fina_data_place_pos) ? $body->fina_data_place_pos : '');
                /* translators: 1: number of the invoice, 2: number of the cancellation (storno) invoice */
                $note = sprintf(__('KigoCloud invoice %1$s cancelled with %2$s', 'kigocloud-for-woocommerce'), $order->get_meta('_kigocloud_pos_number'), $stornoNumber);
            } elseif ($body->result === 'already_cancelled') {
                $note = __('KigoCloud invoice of this order was already cancelled', 'kigocloud-for-woocommerce');
            } elseif ($body->result === 'released') {
                $note = __('No KigoCloud invoice for this order yet: the reserved gift voucher was released', 'kigocloud-for-woocommerce');
            } else {
                $note = __('No KigoCloud invoice for this order yet: nothing to cancel', 'kigocloud-for-woocommerce');
            }
            $order->add_order_note($note);
            $order->update_meta_data('_kigocloud_cancelled', $body->result);
            $order->save();
            Woo_KigoCloud_Gift_Voucher::forget_order_vouchers($order);
            self::log_call($order->get_id(), $command, true, $note);
        }

        /**
         * One KigoCloud API call with the shop's login, outside of sending an order.
         *
         * @param string     $method  GET or POST
         * @param string     $command e.g. 'giftVoucher/check?code=XXXX-XXXX'
         * @param array|null $data    JSON body of a POST
         * @return object|WP_Error The answer, or the error of the connection or of KigoCloud
         */
        public static function call($method, $command, $data = null)
        {
            $args = array(
                'method'      => $method,
                'timeout'     => 15,
                'redirection' => 0,
                'headers'     => array_merge(self::auth_headers(), array(
                    'Expect'       => '',
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                )),
            );
            if ($data !== null) {
                $args['body'] = wp_json_encode($data);
            }
            $response = wp_remote_request(esc_url_raw(self::resolveApiUrl() . $command), $args);
            if (is_wp_error($response)) {
                return $response;
            }
            $body = json_decode(wp_remote_retrieve_body($response));
            if (!is_object($body)) {
                return new \WP_Error('kigocloud_invalid_json', 'Invalid JSON');
            }
            $code = (int) wp_remote_retrieve_response_code($response);
            if ($code >= 400) {
                $msg = isset($body->message) ? $body->message : ('HTTP ' . $code);
                return new \WP_Error('kigocloud_' . $code, is_scalar($msg) ? (string) $msg : wp_json_encode($msg));
            }
            return $body;
        }

        /**
         * Appends a single entry to the kigocloud_recent_logs option,
         * trimmed to the last 50 entries. Shown on the Logs tab in the
         * KigoCloud admin page.
         *
         * @param int    $order_id
         * @param string $endpoint
         * @param bool   $ok
         * @param string $message
         */
        public static function log_call($order_id, $endpoint, $ok, $message = '')
        {
            $logs = (array) get_option('kigocloud_recent_logs', array());
            $logs[] = array(
                'time'     => current_time('mysql'),
                'order_id' => (int) $order_id,
                'endpoint' => (string) $endpoint,
                'ok'       => (bool) $ok,
                'message'  => (string) $message,
            );
            if (count($logs) > 50) {
                $logs = array_slice($logs, -50);
            }
            update_option('kigocloud_recent_logs', $logs, false);
        }

        /**
         * The plugin's own translation file for the texts a foreign customer
         * gets (the note and the shipping line on the document, the e-mail),
         * read directly. switch_to_locale() works only for a
         * language installed on the site, and a shop in Croatian seldom
         * has German installed.
         *
         * @param string $language 'hr', 'en' or 'de'
         * @return MO|null Null for the shop's own language, or when the file is missing.
         */
        private static function language_translations($language)
        {
            $locales = self::MAIL_LOCALES;
            if (!isset($locales[$language])) {
                return null;
            }
            $file = dirname(__DIR__) . '/languages/kigocloud-for-woocommerce-' . $locales[$language] . '.mo';
            if (!is_readable($file)) {
                return null;
            }
            require_once ABSPATH . WPINC . '/pomo/mo.php';
            $translations = new MO();
            return $translations->import_from_file($file) ? $translations : null;
        }

        /**
         * Tax rate of order lines as set in WooCommerce: the order keeps the percent of every tax rate it
         * charged. A rate worked out from the amounts goes wrong on low prices, because the tax is rounded
         * to the cent (0.19 / 0.776 gives 24 % for a 25 % product), and Porezna refuses a receipt with
         * such a rate. The amounts are used only when the lines carry no rate the order knows.
         *
         * @param WC_Order        $order
         * @param WC_Order_Item[] $lines
         * @return float
         */
        private function get_lines_tax_rate($order, $lines)
        {
            $ratePercents = array();
            foreach ($order->get_items('tax') as $taxItem) {
                if (is_callable(array($taxItem, 'get_rate_percent')) && $taxItem->get_rate_percent() !== null && $taxItem->get_rate_percent() !== '') {
                    $ratePercents[$taxItem->get_rate_id()] = (float)$taxItem->get_rate_percent();
                }
            }

            $linePercents = array();
            $total        = 0;
            $tax          = 0;
            foreach ($lines as $line) {
                $total += (float)$line->get_total();
                $tax   += (float)$line->get_total_tax();
                $taxes  = $line->get_taxes();
                if (empty($taxes['total']) || !is_array($taxes['total'])) {
                    continue;
                }
                $percent = 0;
                foreach ($taxes['total'] as $rateId => $amount) {
                    if ($amount === '') {
                        continue;
                    }
                    if (!isset($ratePercents[$rateId])) {
                        $percent = null;
                        break;
                    }
                    $percent += $ratePercents[$rateId];
                }
                if ($percent === null) {
                    $linePercents = array();
                    break;
                }
                $linePercents[(string)round($percent, 2)] = round($percent, 2);
            }

            if (count($linePercents) === 1) {
                return reset($linePercents);
            }

            return ($tax > 0 && $total != 0) ? round(($tax / $total) * 100) : 0;
        }

        public function add_pdf_attachment($attachments, $email_id, $email_object){
            return $attachments;
        }

        /**
         * @param string|null $apiUrl           Endpoint used for the order, in the document's language.
         * @param MO|null     $translations E-mail strings in the document's language; null = the shop's language.
         */
        public function send_invoice_email($order, $body, $email, $documentTypeTitle, $formattedPosNumber, $fullName, $apiUrl = null, $translations = null){
            global $wp_filesystem;

            if ( empty( $wp_filesystem ) ) {
                require_once ABSPATH . '/wp-admin/includes/file.php';
            }

            $pdfFilename = $body->pos_number . '_' . $body->fina_data_place_short . '_' . $body->fina_data_place_pos;

            $checkout_url = \wc_get_checkout_url();
            $url          = wp_nonce_url($checkout_url, '_wpnonce', '_wpnonce');
            $credentials  = \request_filesystem_credentials($url, '', false, false, null);

            if ($credentials === false) {
                return;
            }

            $mailSubject = sprintf(
                $translations
                    ? $translations->translate('%1$s sending you %2$s no. %3$s')
                    /* translators: 1: shop name, 2: document type (Invoice/Offer), 3: document number */
                    : __('%1$s sending you %2$s no. %3$s', 'kigocloud-for-woocommerce'),
                get_bloginfo('name'),
                $documentTypeTitle,
                $formattedPosNumber
            );
            $mailText =
                sprintf(
                    $translations
                        ? $translations->translate('Hi %1$s,<br /><br />Thank you for your order.<br /><br />Your %2$s with number <b>%3$s</b> is in the attachment.<br /><br />We look forward to fulfilling your order soon.')
                        /* translators: 1: customer name, 2: document type (Invoice/Offer), 3: document number */
                        : __('Hi %1$s,<br /><br />Thank you for your order.<br /><br />Your %2$s with number <b>%3$s</b> is in the attachment.<br /><br />We look forward to fulfilling your order soon.', 'kigocloud-for-woocommerce'),
                    $fullName,
                    $documentTypeTitle,
                    $formattedPosNumber
                );

            // Get PDF from API
            $replyTo = get_option('kigocloud_reply_to');

            $postURL = esc_url_raw(($apiUrl ? $apiUrl : $this->apiURL) . 'invoice/getAsPdf/' . $body->id_pos);
            $payload = array(
                'method'      => 'GET',
                'timeout'     => 30,
                'redirection' => 0,
                'blocking'    => true,
                'httpversion' => '1.0',
                'headers'     => self::auth_headers(),
            );

            $response = wp_remote_post($postURL, $payload);

            if (is_wp_error($response)) {
                $error_code    = wp_remote_retrieve_response_code($response);
                $error_message = wp_remote_retrieve_response_message($response);
                self::log_call($order->get_id(), 'invoice/getAsPdf', false, 'HTTP ' . $error_code . ': ' . $error_message);
                return new \WP_Error($error_code, $error_message);
            }

            $pdfContent = wp_remote_retrieve_body($response);
            if ($pdfContent === '' || strpos($pdfContent, '%PDF') !== 0) {
                self::log_call($order->get_id(), 'invoice/getAsPdf', false, 'PDF download returned no usable body');
                return;
            }

            if (!WP_Filesystem($credentials)) {
                \request_filesystem_credentials($url, '', true, false, null);
                return true;
            }

            $uploadDir = wp_upload_dir();
            $tmpDir    = $uploadDir['basedir'] . '/kigocloud-tmp';
            if (!file_exists($tmpDir)) {
                wp_mkdir_p($tmpDir);
            }

            $attachmentFilePath = $tmpDir . '/' . $pdfFilename . '.pdf';
            if (file_exists($attachmentFilePath)) {
                $attachmentFilePath = $tmpDir . '/' . $pdfFilename . '_' . wp_rand() . '.pdf';
            }

            $wp_filesystem->put_contents($attachmentFilePath, $pdfContent, FS_CHMOD_FILE);

            $headers  = 'MIME-Version: 1.0' . "\r\n";
            $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
            if (!empty($replyTo)) {
                $headers .= 'Reply-to: ' . $replyTo . "\r\n";
            }

            wp_mail($email, $mailSubject, $mailText, $headers, array($attachmentFilePath));

            // Delete the temporary PDF straight off disk. The previous
            // implementation registered the file as a WP Attachment and
            // then tried to delete by attachment id - but the cleanup
            // branch called file_exists() / unlink() on the integer id,
            // which always fails. We never need the Attachment row, so
            // skip it entirely and just unlink the file.
            wp_delete_file($attachmentFilePath);
        }

    }
}