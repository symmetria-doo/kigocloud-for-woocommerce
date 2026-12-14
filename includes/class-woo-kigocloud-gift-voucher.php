<?php
/**
 * Kigo.Cloud gift vouchers in the cart.
 *
 * The voucher lives in Kigo.Cloud only, as with Shopify: the buyer types its number in the coupon field,
 * the plugin checks it in Kigo.Cloud (giftVoucher/check) and WooCommerce takes it as a coupon of what is
 * left on the voucher. The order sends Kigo.Cloud the item prices before the voucher and the number and
 * amount of the voucher (gift_vouchers); Kigo.Cloud puts the used voucher on the invoice.
 *
 * A multi-purpose voucher (since 2.3.6) is a payment, not a discount: it pays the whole order, goods,
 * deposit (povratna naknada), shipping and VAT, and the order keeps its full VAT. In the cart it is a row
 * "Paid with gift voucher" under the items (a fee without tax, for the whole amount due); its coupon in the
 * coupon field takes nothing off. Kigo.Cloud records it as a payment of the invoice.
 *
 * A gift voucher bought in the shop is a product with the SKU KIGO-BON-<amount>, Kigo.Cloud issues it
 * with the invoice; nothing in the plugin is needed for that.
 *
 * @since 2.2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Woo_KigoCloud_Gift_Voucher')) {
    class Woo_KigoCloud_Gift_Voucher
    {
        /** Order coupon item meta: number of the Kigo.Cloud voucher */
        const META_CODE = '_kigocloud_gift_voucher';

        /** Order fee item meta: number of the multi-purpose voucher this row was paid with */
        const FEE_META = '_kigocloud_gift_voucher_payment';

        /** Cart fee id of a multi-purpose voucher payment: prefix + voucher number */
        const FEE_ID_PREFIX = 'kigocloud-gift-voucher-';

        /** Order fee meta: what the voucher paid at checkout, the most it pays on a recalculation (since 2.3.6) */
        const FEE_WANTED_META = '_kigocloud_gift_voucher_wanted';

        /** How long a checked balance is reused in the cart, in seconds */
        const CACHE_SECONDS = 120;

        /** @var array code => array(balance, multi), checked in this request */
        private static $balances = array();

        /**
         * A voucher number: XXXX-XXXX, with or without the dash.
         *
         * @param string $code
         * @return bool
         */
        public static function looks_like_code($code)
        {
            return (bool) preg_match('/^[a-z0-9]{4}-?[a-z0-9]{4}$/i', trim((string) $code));
        }

        /**
         * @param string $code
         * @return string XXXX-XXXX
         */
        public static function format_code($code)
        {
            $code = strtoupper(str_replace('-', '', trim((string) $code)));
            return substr($code, 0, 4) . '-' . substr($code, 4);
        }

        /**
         * What is left on an active voucher, 0 when there is no such active voucher (or Kigo.Cloud could not be asked).
         *
         * @param string $code
         * @return float
         */
        public static function balance($code)
        {
            $voucher = self::voucher($code);
            return $voucher[0];
        }

        /**
         * A multi-purpose voucher: a payment of the whole order (Kigo.Cloud before 14.12.2026 does not say, then single-purpose).
         *
         * @param string $code
         * @return bool
         */
        public static function is_multi($code)
        {
            $voucher = self::voucher($code);
            return $voucher[1];
        }

        /**
         * @param string $code
         * @return array balance (float), multi-purpose (bool)
         */
        private static function voucher($code)
        {
            $code = self::format_code($code);
            if (isset(self::$balances[$code])) {
                return self::$balances[$code];
            }
            $cacheKey = 'kigocloud_gv_' . md5($code);
            $cached   = get_transient($cacheKey);
            if ($cached !== false) {
                // "balance|m" (multi-purpose) or "balance" (single-purpose, also a value cached by 2.3.5)
                $parts = explode('|', (string) $cached);
                return self::$balances[$code] = array((float) $parts[0], isset($parts[1]) && $parts[1] === 'm');
            }

            $balance = 0.0;
            $multi   = false;
            $body    = Woo_KigoCloud_Request::call('GET', 'giftVoucher/check?code=' . rawurlencode($code));
            if (!is_wp_error($body) && is_object($body) && isset($body->state) && $body->state === 'active' && isset($body->balance)) {
                $balance = max(0.0, (float) $body->balance);
                $multi   = isset($body->purpose) && $body->purpose === 'multi';
            }
            set_transient($cacheKey, (string) $balance . ($multi ? '|m' : ''), self::CACHE_SECONDS);
            return self::$balances[$code] = array($balance, $multi);
        }

        /**
         * Orders go to Kigo.Cloud only from this plugin, not while the KigoKasa plugin still sends them.
         *
         * @return bool
         */
        private static function in_use()
        {
            return Woo_KigoCloud_Request::has_credentials() && !Woo_KigoCloud_KigoKasa_Switch::is_kigokasa_active();
        }

        /**
         * A Kigo.Cloud multi-purpose voucher in the coupon field (not a real coupon with the same code).
         *
         * @param string $code
         * @return bool
         */
        private static function is_multi_code($code)
        {
            return is_string($code) && self::looks_like_code($code) && !wc_get_coupon_id_by_code($code) && self::is_multi($code);
        }

        /**
         * The order changed what is left on its vouchers (sent or cancelled): the next cart asks Kigo.Cloud again.
         *
         * @param WC_Order $order
         */
        public static function forget_order_vouchers($order)
        {
            $codes = array();
            foreach ($order->get_items('coupon') as $couponItem) {
                $codes[] = $couponItem->get_meta(self::META_CODE);
            }
            foreach ($order->get_fees() as $feeItem) {
                $codes[] = $feeItem->get_meta(self::FEE_META);
            }
            foreach ($codes as $code) {
                if (!empty($code)) {
                    delete_transient('kigocloud_gv_' . md5(self::format_code($code)));
                    unset(self::$balances[self::format_code($code)]);
                }
            }
        }

        /**
         * woocommerce_get_shop_coupon_data: a voucher number in the coupon field becomes a coupon of what is
         * left on the voucher, tax included. A real coupon with the same code wins.
         *
         * @param mixed $data
         * @param mixed $code
         * @param mixed $coupon
         * @return mixed
         */
        public function virtual_coupon($data, $code, $coupon = null)
        {
            if ($data !== false || !is_string($code) || !self::looks_like_code($code) || !self::in_use()) {
                return $data;
            }
            if (wc_get_coupon_id_by_code($code)) {
                return $data;
            }
            $balance = self::balance($code);
            if ($balance <= 0) {
                return $data;
            }
            return array(
                'code'          => $code,
                'discount_type' => 'fixed_cart',
                // a multi-purpose voucher takes nothing off the goods: it pays the order in its own row (cart_payment)
                'amount'        => self::is_multi($code) ? 0 : self::coupon_amount($balance),
                'virtual'       => true,
            );
        }

        /**
         * woocommerce_cart_calculate_fees (late, after the deposit row): a row "Paid with gift voucher" for each
         * multi-purpose voucher in the coupon field, of what is left on it. fee_taxes makes it pay the whole
         * amount due, tax included, and leaves the VAT of the order as it is.
         *
         * @param WC_Cart $cart
         */
        public function cart_payment($cart)
        {
            if (!self::in_use() || !$cart) {
                return;
            }
            foreach ($cart->get_applied_coupons() as $code) {
                if (!self::is_multi_code($code)) {
                    continue;
                }
                $balance = self::balance($code);
                if ($balance <= 0) {
                    continue;
                }
                $cart->fees_api()->add_fee(array(
                    'id'      => self::FEE_ID_PREFIX . strtolower(self::format_code($code)),
                    'name'    => self::payment_label($code),
                    'amount'  => -1 * $balance,
                    'taxable' => false,
                ));
            }
        }

        /**
         * @param string $code
         * @return string
         */
        private static function payment_label($code)
        {
            return sprintf(
                /* translators: %s: gift voucher number */
                __('Paid with gift voucher %s', 'kigocloud-for-woocommerce'),
                self::format_code($code)
            );
        }

        /**
         * woocommerce_cart_totals_get_fees_from_cart_taxes: the payment row of a multi-purpose voucher. WooCommerce
         * splits the tax of a negative fee over the items (a discount) and caps it at the total without tax; a
         * voucher payment takes no VAT off and may pay the tax too. So the row gets no tax and pays what is
         * left on the voucher, at most what is due so far (items, shipping, the fees before it, all with tax).
         *
         * @param array          $taxes
         * @param object         $fee   WC_Cart_Totals fee (total in cents)
         * @param WC_Cart_Totals $totals
         * @return array
         */
        public function fee_taxes($taxes, $fee, $totals)
        {
            if (!is_object($fee) || empty($fee->object) || empty($fee->object->id)
                || strpos((string) $fee->object->id, self::FEE_ID_PREFIX) !== 0 || !is_object($totals)) {
                return $taxes;
            }
            $due = $totals->get_total('items_total', true) + $totals->get_total('items_total_tax', true)
                + $totals->get_total('shipping_total', true) + $totals->get_total('shipping_tax_total', true);
            foreach (WC()->cart->get_fees() as $other) {
                if ($other === $fee->object) {
                    break;
                }
                $due += wc_add_number_precision((float) $other->total + (float) $other->tax);
            }
            $wanted     = wc_add_number_precision(-1 * (float) $fee->object->amount);
            $fee->total = -1 * round(max(0, min($wanted, $due)));
            return array();
        }

        /**
         * woocommerce_cart_totals_coupon_html: the coupon of a multi-purpose voucher takes nothing off the goods,
         * so no "-0,00" beside it; it pays in its own row below (the remove link stays).
         *
         * @param string    $html
         * @param WC_Coupon $coupon
         * @param string    $discountHtml
         * @return string
         */
        public function coupon_html($html, $coupon, $discountHtml = '')
        {
            if ($coupon && $coupon->get_virtual() && $discountHtml !== '' && self::is_multi_code($coupon->get_code())) {
                return str_replace($discountHtml, '', $html);
            }
            return $html;
        }

        /**
         * woocommerce_checkout_create_order_fee_item: the payment row on the order keeps the voucher number.
         *
         * @param WC_Order_Item_Fee $item
         * @param string            $feeKey
         * @param object            $fee
         */
        public function mark_order_fee($item, $feeKey, $fee)
        {
            if (is_object($fee) && !empty($fee->id) && strpos((string) $fee->id, self::FEE_ID_PREFIX) === 0) {
                $item->add_meta_data(self::FEE_META, self::format_code(substr((string) $fee->id, strlen(self::FEE_ID_PREFIX))), true);
                // what the voucher paid at checkout; a later recalculation pays at most this
                $item->add_meta_data(self::FEE_WANTED_META, wc_format_decimal(-1 * (float) $fee->total), true);
            }
        }

        /**
         * woocommerce_order_after_calculate_totals: WC_Abstract_Order::calculate_totals caps a negative fee at
         * the total without tax (checkout, "Recalculate"), so the VAT would stay to pay. The voucher payment row
         * pays the whole amount due, tax included, at most what it paid at checkout.
         *
         * @param bool     $andTaxes
         * @param WC_Order $order
         */
        public function order_totals($andTaxes, $order)
        {
            if (!$order || !is_callable(array($order, 'get_fees'))) {
                return;
            }
            $decimals = wc_get_price_decimals();
            $total    = (float) $order->get_total();
            foreach ($order->get_fees() as $item) {
                if (!$item->get_meta(self::FEE_META)) {
                    continue;
                }
                $current = (float) $item->get_total();
                $wanted  = (float) $item->get_meta(self::FEE_WANTED_META);
                if ($wanted <= 0) {
                    continue;
                }
                $due  = $total - $current;
                $paid = round(max(0, min($wanted, $due)), $decimals);
                if (abs($paid + $current) < 0.001) {
                    continue;
                }
                $item->set_total(-1 * $paid);
                $item->set_taxes(false);
                $total = $due - $paid;
            }
            $order->set_total(round($total, $decimals));
        }

        /**
         * woocommerce_order_item_fee_after_calculate_taxes: "Recalculate" on the order splits the tax of a
         * negative fee over the items; the voucher payment row stays without tax.
         *
         * @param WC_Order_Item_Fee $item
         */
        public function order_fee_taxes($item)
        {
            if ($item && $item->get_meta(self::FEE_META)) {
                $item->set_taxes(false);
            }
        }

        /**
         * The voucher pays what the buyer sees, tax included. With prices entered without tax WooCommerce
         * takes a fixed coupon before tax, so the amount is brought back to the cart's prices without tax.
         *
         * @param float $balance
         * @return float
         */
        private static function coupon_amount($balance)
        {
            if (wc_prices_include_tax() || !wc_tax_enabled() || !function_exists('WC') || !WC()->cart) {
                return $balance;
            }
            $net = (float) WC()->cart->get_subtotal();
            $tax = (float) WC()->cart->get_subtotal_tax();
            return $net > 0 ? round($balance * $net / ($net + $tax), wc_get_price_decimals()) : $balance;
        }

        /**
         * woocommerce_checkout_create_order_coupon_item: the order coupon line keeps the voucher number.
         *
         * @param WC_Order_Item_Coupon $item
         * @param string               $code
         * @param WC_Coupon            $coupon
         */
        public function mark_order_coupon($item, $code, $coupon)
        {
            if ($coupon && $coupon->get_virtual() && self::looks_like_code($code) && !wc_get_coupon_id_by_code($code)) {
                $item->add_meta_data(self::META_CODE, self::format_code($code), true);
            }
        }

        /**
         * woocommerce_cart_totals_coupon_label: the voucher row is named as a voucher.
         *
         * @param string    $label
         * @param WC_Coupon $coupon
         * @return string
         */
        public function coupon_label($label, $coupon)
        {
            if ($coupon && $coupon->get_virtual() && self::looks_like_code($coupon->get_code())) {
                return sprintf(
                    /* translators: %s: gift voucher number */
                    __('Gift voucher %s', 'kigocloud-for-woocommerce'),
                    self::format_code($coupon->get_code())
                );
            }
            return $label;
        }

        /**
         * Vouchers the order was paid with, for the gift_vouchers field of invoice/create, and what they took
         * off each item (tax included), so the items go to Kigo.Cloud at their price before the voucher.
         *
         * @param WC_Order $order
         * @return array vouchers: list of code, amount; by_item: order item id => amount
         */
        public static function from_order($order)
        {
            $vouchers  = array();
            $voucherTotal = 0.0;
            $allTotal  = 0.0;
            foreach ($order->get_items('coupon') as $couponItem) {
                $amount = (float) $couponItem->get_discount() + (float) $couponItem->get_discount_tax();
                $allTotal += $amount;
                $code = $couponItem->get_meta(self::META_CODE);
                if (!empty($code) && $amount > 0) {
                    $vouchers[] = array('code' => (string) $code, 'amount' => round($amount, 2));
                    $voucherTotal += $amount;
                }
            }
            $byItem = array();
            if ($voucherTotal > 0) {
                // each item's discount, split between the vouchers and other coupons as the order totals are
                $share = $allTotal > 0 ? $voucherTotal / $allTotal : 0;
                foreach ($order->get_items() as $itemId => $item) {
                    $discount = ((float) $item->get_subtotal() + (float) $item->get_subtotal_tax()) - ((float) $item->get_total() + (float) $item->get_total_tax());
                    if ($discount > 0) {
                        $byItem[$itemId] = $discount * $share;
                    }
                }
            }
            // multi-purpose vouchers: a payment row each, the items keep their price
            foreach ($order->get_fees() as $feeItem) {
                $code   = $feeItem->get_meta(self::FEE_META);
                $amount = -1 * ((float) $feeItem->get_total() + (float) $feeItem->get_total_tax());
                if (!empty($code) && $amount > 0) {
                    $vouchers[] = array('code' => (string) $code, 'amount' => round($amount, 2));
                }
            }
            return array('vouchers' => $vouchers, 'by_item' => $byItem);
        }

        /**
         * The payment row of a multi-purpose voucher on an order (not an item of the invoice).
         *
         * @param WC_Order_Item_Fee $feeItem
         * @return bool
         */
        public static function is_payment_fee($feeItem)
        {
            return (bool) $feeItem->get_meta(self::FEE_META);
        }
    }
}
