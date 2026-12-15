<?php
/**
 * Rules of a payment method: when an order reaches a status, a KigoCloud document of a type is made.
 *
 * Since 2.4.0. A payment method saved before keeps its two settings (document type and Trigger on),
 * read here as one rule with exactly the old meaning, until the Orders tab is saved again:
 *   - Order created   -> rule "placed": the first time the order is on hold, processing or completed;
 *   - Order completed -> rule "completed".
 * Those settings are left in the database, so a shop that goes back to an older version sends as before.
 *
 * Every document type is made at most once per order. A document made after another one of the
 * order is made from it in Kigo.Cloud (from_pos_type), as on the Kigo.Cloud screen.
 *
 * @package Woo_KigoCloud
 */

if (!defined('WPINC')) {
    die;
}

class Woo_KigoCloud_Rules
{
    /** Rule status: the first time the order is on hold, processing or completed (the old "Order created"). */
    const PLACED = 'placed';

    /** Statuses that count as placed. */
    const PLACED_STATUSES = array('on-hold', 'processing', 'completed');

    /** Kigo.Cloud document types the rules can make: pos_type. */
    const TYPE_INVOICE = '1';
    const TYPE_OFFER = '2';
    const TYPE_WORK_ORDER = '3';
    const TYPE_CUSTOMER_ORDER = '5';

    /** Order meta: the documents made for the order, in order: list of {type, id_pos, number}. */
    const DOCS_META = '_kigocloud_docs';

    /** Option of a payment method: JSON list of {status, type, pdf}. */
    const OPTION = 'kigocloud_rules-';

    /** Kigo.Cloud makes these from those (as the screen): from type => types. */
    const MADE_FROM = array(
        '2' => array('1', '5', '3'),
        '5' => array('1', '3'),
        '3' => array('1'),
    );

    /**
     * @return array pos_type => label
     */
    public static function document_types()
    {
        return array(
            self::TYPE_OFFER          => __('Offer', 'kigocloud-for-woocommerce'),
            self::TYPE_CUSTOMER_ORDER => __('Customer order', 'kigocloud-for-woocommerce'),
            self::TYPE_WORK_ORDER     => __('Work order', 'kigocloud-for-woocommerce'),
            self::TYPE_INVOICE        => __('Invoice', 'kigocloud-for-woocommerce'),
        );
    }

    /**
     * Statuses a rule can use: placed, then the WooCommerce statuses (also those of other plugins)
     * except the ones of an unpaid, failed or undone order.
     *
     * @return array status without "wc-" => label
     */
    public static function statuses()
    {
        $list = array(self::PLACED => __('Placed', 'kigocloud-for-woocommerce'));
        $skip = array('pending', 'failed', 'cancelled', 'refunded', 'checkout-draft');
        if (function_exists('wc_get_order_statuses')) {
            foreach (wc_get_order_statuses() as $key => $label) {
                $status = (strpos($key, 'wc-') === 0) ? substr($key, 3) : $key;
                if (!in_array($status, $skip, true)) {
                    $list[$status] = $label;
                }
            }
        }
        return $list;
    }

    /**
     * Rules of a payment method: the saved ones, or the old two settings as one rule.
     *
     * @param string $method payment method id
     * @return array list of array('status' => string, 'type' => string, 'pdf' => bool)
     */
    public static function for_method($method)
    {
        $method = esc_attr($method);
        $saved = get_option(self::OPTION . $method, null);
        if (is_string($saved) && $saved !== '') {
            $decoded = json_decode($saved, true);
            if (is_array($decoded)) {
                return self::clean($decoded);
            }
        }

        // Saved before 2.4.0: the document type and Trigger on, read with exactly the comparisons of
        // 2.3.9, so a shop that has not saved the Orders tab sends exactly what it sent before: any
        // document type but '0' is sent as it is (an empty one makes an offer in Kigo.Cloud), Trigger on
        // never saved is Order created, and a value that is neither 0 nor 1 sends nothing.
        $type = get_option('kigocloud_pos_type-' . $method, '0');
        if ($type === '0') {
            return array();
        }
        $onStatus = get_option('kigocloud_on_status-' . $method, 0);
        if ($onStatus == 0) { // phpcs:ignore Universal.Operators.StrictComparisons -- as 2.3.9
            $status = self::PLACED;
        } elseif ($onStatus == 1) { // phpcs:ignore Universal.Operators.StrictComparisons -- as 2.3.9
            $status = 'completed';
        } else {
            return array();
        }
        return array(array(
            'status' => $status,
            'type'   => is_scalar($type) ? (string) $type : '',
            'pdf'    => get_option('kigocloud_pdf_payment_type-' . $method) === '1',
        ));
    }

    /**
     * @param array $rules
     * @return array the rules with a known type and a status, each pair once
     */
    public static function clean($rules)
    {
        $types = array(self::TYPE_INVOICE, self::TYPE_OFFER, self::TYPE_WORK_ORDER, self::TYPE_CUSTOMER_ORDER);
        $out = array();
        $seen = array();
        foreach ($rules as $rule) {
            if (!is_array($rule) || !isset($rule['status'], $rule['type'])) {
                continue;
            }
            $status = sanitize_key((string) $rule['status']);
            $type = (string) $rule['type'];
            if ($status === '' || !in_array($type, $types, true) || isset($seen[$status . '|' . $type])) {
                continue;
            }
            $seen[$status . '|' . $type] = true;
            $out[] = array('status' => $status, 'type' => $type, 'pdf' => !empty($rule['pdf']));
        }
        return $out;
    }

    /**
     * Sanitize callback of the rules option: the rows of the Orders tab to a JSON list. The form always
     * posts the rows of an enabled payment method (with an empty marker), so no rows saves no rules.
     *
     * @param mixed  $value  array('status' => [], 'type' => [], 'pdf' => [])
     * @param string $option the option name (WordPress passes it)
     * @return string|false
     */
    public static function sanitize($value, $option = '')
    {
        if (is_string($value)) {
            return $value; // already JSON (update_option from code)
        }
        if (!is_array($value)) {
            // not on the posted form (the method was not on the Orders tab): what is saved stays,
            // and a method never saved keeps reading its old settings
            return $option !== '' ? get_option($option, false) : false;
        }
        $rules = array();
        if (is_array($value) && isset($value['status'], $value['type']) && is_array($value['status'])) {
            foreach ($value['status'] as $i => $status) {
                $rules[] = array(
                    'status' => $status,
                    'type'   => isset($value['type'][$i]) ? $value['type'][$i] : '',
                    'pdf'    => isset($value['pdf'][$i]) && (string) $value['pdf'][$i] === '1',
                );
            }
        }
        return wp_json_encode(self::clean($rules));
    }

    /**
     * Rules that the status change starts.
     *
     * @param array  $rules
     * @param string $old
     * @param string $new
     * @return array
     */
    public static function started_by($rules, $old, $new)
    {
        $out = array();
        foreach ($rules as $rule) {
            if ($rule['status'] === self::PLACED) {
                // the first time the order enters one of these statuses, whatever it was before (a failed
                // payment paid on the second try, a block checkout draft, a virtual order that goes straight
                // to completed); moving between them does not start it again
                $hit = in_array($new, self::PLACED_STATUSES, true) && !in_array($old, self::PLACED_STATUSES, true);
            } else {
                $hit = ($new === $rule['status'] && $old !== $new);
            }
            if ($hit) {
                $out[] = $rule;
            }
        }
        return $out;
    }

    /**
     * Rules that the order's current status asks for (the order action sends what they have not made).
     *
     * @param array  $rules
     * @param string $status
     * @return array
     */
    public static function due_at($rules, $status)
    {
        $out = array();
        foreach ($rules as $rule) {
            if ($rule['status'] === $status || ($rule['status'] === self::PLACED && in_array($status, self::PLACED_STATUSES, true))) {
                $out[] = $rule;
            }
        }
        return $out;
    }

    /**
     * Documents made for the order. An order sent before 2.4.0 has only the meta of its one document:
     * its type is read from the title in the order meta, and an order whose type is not known (or that has
     * only a KigoKasa document) gets type "?", so no other document is made for it.
     *
     * @param WC_Order $order
     * @return array list of array('type' => string, 'id_pos' => string, 'number' => string)
     */
    public static function documents($order)
    {
        $saved = $order->get_meta(self::DOCS_META);
        if (is_string($saved) && $saved !== '') {
            $decoded = json_decode($saved, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        $idPos = (string) $order->get_meta('_kigocloud_id_pos');
        if ($idPos === '') {
            return (string) $order->get_meta('_kigokasa_id_pos') !== '' ? array(array('type' => '?', 'id_pos' => '', 'number' => '')) : array();
        }
        $title = (string) $order->get_meta('_kigocloud_doc_type');
        $type = '?';
        if (in_array($title, array('Invoice', 'Račun', 'Rechnung', __('Invoice', 'kigocloud-for-woocommerce')), true)) {
            $type = self::TYPE_INVOICE;
        } elseif (in_array($title, array('Offer', 'Ponuda', 'Angebot', __('Offer', 'kigocloud-for-woocommerce')), true)) {
            $type = self::TYPE_OFFER;
        }
        return array(array('type' => $type, 'id_pos' => $idPos, 'number' => (string) $order->get_meta('_kigocloud_pos_number')));
    }

    /**
     * @param array  $documents of documents()
     * @param string $type
     * @return bool a document of this type exists, or one of a type not known
     */
    public static function has_type($documents, $type)
    {
        foreach ($documents as $doc) {
            if ($doc['type'] === $type || $doc['type'] === '?') {
                return true;
            }
        }
        return false;
    }

    /**
     * May the order get a document of this type? Not when it has one of that type, and not when it has
     * a document of a type the rules do not make (one made before the rules changed, by KigoKasa, or one
     * not known): an order gets more than one document only through rules that make each of them, so a
     * payment method with one rule makes one document per order, as before 2.4.0.
     *
     * @param array  $documents of documents()
     * @param array  $rules     of the payment method
     * @param string $type
     * @return bool
     */
    public static function may_make($documents, $rules, $type)
    {
        if (self::has_type($documents, $type)) {
            return false;
        }
        $ruleTypes = array();
        foreach ($rules as $rule) {
            $ruleTypes[] = (string) $rule['type'];
        }
        foreach ($documents as $doc) {
            if (!in_array((string) $doc['type'], $ruleTypes, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * The document the new one is made from: the last one of the order, when Kigo.Cloud makes the new
     * type from its type.
     *
     * @param array  $documents
     * @param string $type
     * @return string|null pos_type of it
     */
    public static function made_from($documents, $type)
    {
        for ($i = count($documents) - 1; $i >= 0; $i--) {
            $from = $documents[$i]['type'];
            if (isset(self::MADE_FROM[$from]) && in_array($type, self::MADE_FROM[$from], true)) {
                return $from;
            }
        }
        return null;
    }
}
