# Changelog

All notable changes to KigoCloud for WooCommerce are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.4.3] - 2026-12-27

### Changed
- Anchor prices: `Woo_KigoCloud_Licence::kigo_pushes_anchor()` is true when `licence/info` answers `anchor_prices.pushed` with `pushed_shop` equal to the host of `home_url()` (lowercase, without www). Kigo.Cloud from 27.12.2026 then writes `_kigo_anchor_price` itself with the product sync. The hourly `refresh_anchor_prices` then counts the published, priced products and variations (variable and grouped parents left out) and, when every one has `_kigo_anchor_price`, skips the `item/list` pull and records the source as `pushed`. One product without it brings the pull back, so products not linked by the sync keep their anchor price by SKU or GTIN.
- The Price list tab says how many products have the base price Kigo.Cloud writes and when that was checked.

### Unchanged
- Against a Kigo.Cloud without `anchor_prices.pushed`, or for another shop, the plugin reads the item list every hour as in 2.4.2.

## [2.4.2] - 2026-12-15

### Fixed
- Orders tab: the Payment method column (`.kc-col-payment`) takes the width of its longest option instead of 14 %, so "Transaction account" (Transakcijski račun) is no longer cut off. wordpress.org screenshot 2 retaken.

## [2.4.1] - 2026-12-15

### Changed
- readme.txt, README.md and the wordpress.org screenshots 1 (Connection tab with the API key) and 2 (Orders tab with rules) describe the rules per payment method of 2.4.0. No change in the code.

## [2.4.0] - 2026-12-15

### Added
- Rules per payment method (`kigocloud_rules-{gateway}`, JSON list of status, document type and PDF; `Woo_KigoCloud_Rules`): when the order reaches a status, a Kigo.Cloud document of a type is made (offer, customer order, work order, invoice). Status `placed` is the first time the order is on hold, processing or completed (the old "Order created"); any WooCommerce status, also of other plugins.
- A document made after another one of the order is sent with `from_pos_type` (Kigo.Cloud from 15.12.2026): Kigo.Cloud makes it from the order's earlier document with the same internal number, as on its screen, and answers a repeated one with the existing document. The order keeps its documents in `_kigocloud_docs`; `_kigocloud_id_pos`, `_kigocloud_pos_number` and `_kigocloud_doc_type` hold the last one.

### Changed
- The Orders tab shows the rules instead of Document type, Trigger on and Send PDF. Those options are no longer registered, so saving leaves them for an older version.

### Unchanged
- Until the Orders tab is saved the rules are read from the old options with the comparisons of 2.3.9. An existing document blocks a new one unless the rules of the method make its type too; with one rule "Send to KigoCloud" works as in 2.3.9.

## [2.3.6] - 2026-12-14

### Added
- Multi-purpose gift vouchers of Kigo.Cloud (`purpose: multi` in `giftVoucher/check`, Kigo.Cloud from 14.12.2026) are a payment, not a discount: VAT was not charged when the voucher was sold, so it pays the goods, the deposit (povratna naknada) and the delivery, and the order keeps the full amount and the full VAT. The voucher still goes in the coupon field; the coupon takes nothing off (amount 0, no "-0,00" beside it) and a fee row "Paid with gift voucher K4A9-HVB8" (`kigocloud-gift-voucher-<code>`, not taxable) pays what is left on the voucher, at most what is due. The cart tax WooCommerce gives a negative fee is taken off it (`woocommerce_cart_totals_get_fees_from_cart_taxes`), so the row pays the tax as well and the VAT of the goods stays as it is. Before, a WooCommerce coupon never covered the deposit and the delivery, so a buyer whose voucher covered the goods still paid them (Beeraj, order #2437: 0,61 EUR).
- The fee row on the order keeps the voucher number (`_kigocloud_gift_voucher_payment`) and the amount it paid at checkout (`_kigocloud_gift_voucher_wanted`). `WC_Abstract_Order::calculate_totals` (checkout, Recalculate in the admin) caps a negative fee at the total without tax; after it (`woocommerce_order_after_calculate_totals`) the row pays the amount due with tax again, at most the amount of checkout, and its tax stays empty (`woocommerce_order_item_fee_after_calculate_taxes`).
- The invoice request sends the voucher in `gift_vouchers` with the amount of the row and leaves the row out of the lines; Kigo.Cloud records it as payment "Ostalo" and the payment method of the order for the rest, as at the shop's own POS.

### Unchanged
- Single-purpose vouchers (VAT charged when sold, `purpose: single`, or a Kigo.Cloud that does not send `purpose` yet) work as before: a discount on the goods.

## [2.3.5] - 2026-11-24

### Fixed
- A variation without its own SKU was matched with the price list by its product's SKU (`WC_Product_Variation::get_sku()` falls back to the parent), so all variations of a product showed the base price of the one item coded like the product: at Gea Data the 16 variations of Roland MO-180, the 8 of ORIC DTF 60 and the 7 of Roland BT-12 (filter 40 EUR with the base price 1.299 EUR of a heat press coded 015-8), and Roland BD-12 with the base price of an ink coded like the product. `Woo_KigoCloud_Pricelist::sku_of()` takes the product's SKU only for its only published variation; `anchor_for()`, `variations_anchor()`, the base price field of a variation, the reading of a saved variation and the missing list use it. A variable product without base prices of its variations no longer falls back to its own SKU (only its own meta).
- Variable products whose variations show different days: the line names them, `Bazna cijena: 349,00 EUR (25. 9. 2026.) - 899,00 EUR (2. 10. 2026.)` with the days of the lowest and the highest amount, or `Bazna cijena (5. 11. 2026., 13. 11. 2026.): 314,00 EUR` when they cost the same. Before, the line had no date.
- When such variations cost the same, WooCommerce left out the price of the selected variation, so the product page never showed a variation's own day; `woocommerce_show_variation_price` now shows it then.

### Added
- Warning on the admin screens (Dashboard, Plugins, Kigo.Cloud) with the number of published products that have a price but no base price, the first five by name with their SKU or "variation without its own SKU" and a link to edit them. Made after each reading of the base prices (`refresh_anchor_prices`, `read_skus`) and kept in the option `kigocloud_anchor_missing`; not made after a failed reading.

## [2.3.4] - 2026-11-24

### Fixed
- Variable products: the date of the base price on the product card and product page is compared after the same `offered_since()` each variation goes through, so variations that came into Kigo.Cloud on different days (`_kigo_anchor_price_date` 2026-09-10 and 2026-10-06) but whose product was in the shop on the reference day show that day, as each variation does. Before, the raw dates differed and the line had no date. Variations that show different days still give the line without a date.

## [2.3.3] - 2026-11-21

### Changed
- `uninstall.php` removes only the plugin settings: options and transients named `kigocloud_*` (and site transients). Post meta, HPOS order meta and order item meta are kept: `_kigocloud_deposit` on products and variations, `_kigocloud_id_pos`, `_kigocloud_pos_number`, `_kigocloud_doc_type`, `_kigocloud_cancelled` and `kigocloud_vat_invoices_*` on orders. Without `_kigocloud_id_pos` an order that reaches the invoice status again after the plugin is installed again got a second fiscal invoice, and cancelling or refunding it no longer cancelled the first one.

### Fixed
- Deleting one of two installed copies of the plugin (the old version in a folder of another name after a zip was installed by hand) removed the settings, deposits and invoice links of the copy that stays active. `uninstall.php` now removes nothing while another copy (Text Domain `kigocloud-for-woocommerce` or main file `kigocloud-for-woocommerce.php` in another folder) is installed; the copy being deleted is found by its own folder, because WordPress keeps `WP_UNINSTALL_PLUGIN` from the first plugin when several are deleted in one request. Copies of 2.3.2 and earlier still run their own uninstall when they are deleted.

## [2.3.2] - 2026-11-20

### Changed
- Base prices are read every hour (`kigocloud_anchor_refresh` hourly, the daily 08:15 event of 2.3.1 and earlier is replaced) instead of once a day.

### Added
- Saving a product (`woocommerce_process_product_meta`) reads its base price from Kigo.Cloud by its SKU (`item/getByReference`) before the edit screen opens again; saved variations are read once at the end of the request, more than five SKUs read the whole list. An SKU Kigo.Cloud does not know loses its base price; a failed call keeps what was read before (`Woo_KigoCloud_Pricelist::read_skus()`).
- `on_shutdown()`: a page view reads the base prices and checks the published price list when they are more than an hour old, so a site where WP-Cron does not run (DISABLE_WP_CRON, page cache) still gets them; one request at a time (`kigocloud_anchor_lock`), after the answer where PHP-FPM allows it. Found on a shop whose last read was three days old.
- Product and variation edit screen: a Base price line under the prices with the amount, the date, the Kigo.Cloud item code and the time of the read, or what is missing (no SKU, no Kigo.Cloud item with that code or no base price on it).
- Dashboard notice when the base prices were last read more than three hours ago, or could not be read.

### Fixed
- The time of the last read on the settings page is in the site time zone (`wp_date()`), not UTC.

## [2.3.1] - 2026-11-19

### Changed
- The deposit leaves the cart line for its own fee row without VAT (`Woo_KigoCloud_Deposit::cart_take_out()` on `woocommerce_before_calculate_totals` priority 999, price, regular and sale price less the deposit once per product object, so the cart does not show it as a discount; `cart_fee()` on `woocommerce_cart_calculate_fees`, not taxable). WooCommerce now charges VAT on the price without the deposit, as Kigo.Cloud does on the invoice; the catalogue price and the total paid stay the same, a percentage coupon does not apply to the deposit. The checkout keeps the deposit per piece on the order line (`_kigocloud_deposit`, classic and block checkout) and marks the fee (`_kigocloud_deposit_fee`); the request sends the line price with the deposit back in it and pet, and does not send the deposit fee as an item. Orders without the line meta (admin orders, orders before 2.3.1) are sent as in 2.3.0.

## [2.3.0] - 2026-11-18

### Added
- Deposit (povratna naknada) per piece on the product and the variation (`Woo_KigoCloud_Deposit`, meta `_kigocloud_deposit`): shown and sent only while `licence/info` returns `deposit.available` and `deposit.enabled` (`Woo_KigoCloud_Licence::allows_deposit()`, off while unknown, so older Kigo.Cloud and shops without the deposit see nothing). The order line sends `pet` (deposit per piece, part of the price) to `invoice/create`; a variation without its own amount takes that of the parent. 0,10 and 0.10 are both read as ten cents whatever the decimal separator of the shop (`parse_amount()`). A coupon that takes the paid price under the deposit sends the paid price as the deposit; a deposit above the price before the coupon is sent as it is, so Kigo.Cloud refuses it and the error is in the plugin log instead of an invoice with the whole price as the deposit.

## [2.2.23] - 2026-11-17

### Fixed
- `shop_suffix()` leaves out the shop price suffix (for example "+ PDV") for a product that is not taxable, the parent deciding for a variation, as WooCommerce does in `get_price_suffix()`. A product with tax status none showed "Bazna cijena: 37,50 € + PDV" under a price without the suffix.

## [2.2.22] - 2026-11-17

### Fixed
- Classic checkout (`classic_render_full()`): `#kigocloud_vat_invoices_fields` is rendered hidden unless the R1 checkbox is ticked and a small footer script shows or hides it when the checkbox changes, so the R1 fields and their required asterisks appear only for a customer who wants an R1 invoice. Validation on submit already applied only with the checkbox and is unchanged.

## [2.2.21] - 2026-11-17

### Fixed
- `shop_amount()` takes VAT out only for a taxable product (for a variation the parent decides, `is_taxable()`): a product with tax status none was shown below its base price in a shop that shows prices without VAT.

## [2.2.20] - 2026-11-17

### Fixed
- Base price amount on shops that show prices without VAT: Kigo.Cloud sends the base price with VAT (retail price), so a shop showing "30,00 € + PDV" showed "Bazna cijena: 37,50 €" for the same price. `shop_amount()` takes VAT out at the product tax class rate of the shop base location (`WC_Tax::get_base_tax_rates`, `calc_tax` inclusive) when `woocommerce_tax_display_shop` is `excl`, and `shop_suffix()` adds the shop price suffix (plain text, without placeholders).
- Base price date for products that were in the shop before Kigo.Cloud had them: Kigo.Cloud dates an item it got after the reference day with the day it got it (for example 7. 11. 2026. for a product the shop had sold for years). Kigo.Cloud now sends `reference_date` with every entry of `anchor_prices` (and in `_kigo_anchor_prices`); `offered_since()` uses the day the product (the parent for a variation) was created in the shop when that is earlier, and the reference day when the product was in the shop on that day. Without `reference_date` (older Kigo.Cloud) such a date is left out instead of shown wrong. `own_anchor()`, `variations_anchor()` and `Woo_KigoCloud_Pricelist::newest_anchor()` carry the reference day as a further element.

## [2.2.19] - 2026-11-17

### Fixed
- Bazna cijena on variable products. A variable product has no `_kigo_anchor_price` of its own and its SKU is usually not in the price list, and when all variations have the same price WooCommerce shows no variation price, so the base price appeared nowhere on the page. `anchor_price_html()` now reads the visible variations (`variations_anchor()`: meta, then the price list by the variation's SKU, the parent's SKU when the variation has none, or GTIN, one meta cache query) and prints one amount or lowest – highest, with the reference day when all variations share it; otherwise the product's own base price as before (`own_anchor()`). New `Woo_KigoCloud_Pricelist::anchor_for_codes($sku, $gtin)`, which `anchor_for()` uses.

## [2.2.18] - 2026-11-17

### Changed
- Published files only under their prescribed names (Pravilnik o načinu objave cjenika proizvoda, cl. 6 st. 3). The copies `cjenik-roba.csv`, `cjenik-roba.xml`, `cjenik-usluge.csv`, `cjenik-usluge.xml` that 2.2.17 kept next to the named files are no longer made; `remove_stable()` deletes them on every check (it replaces `sync_stable()`), `purge()` keeps only the current files, and `stable_url()` is gone. The same place for a changed price list (cl. 6 st. 2) is the page with `[kigo_cjenik]`: its current-card buttons link `url()` (the named file) and the Price list tab lists the current files as links under their names.

## [2.2.17] - 2026-11-16

### Changed
- Price list for the Pravilnik o načinu objave cjenika proizvoda (NN 132/2026-1584, in force 17 November 2026). Kigo.Cloud publishes a price list of goods (ROBA) and, when the sales point has services, one of services (USLUGE), each as CSV and XML, and lists them in `licence/info` `price_list.files` (`[{kind, format, url}]`). `Woo_KigoCloud_Licence::price_list_files()` reads that list and falls back to `url/csv` and `url/xml` (as the goods) against a Kigo.Cloud that does not send it; a changed list fetches at once, as a changed address did. `Woo_KigoCloud_Pricelist::fetch()` downloads every file, stores it under its Content-Disposition name and keeps the current file per kind and format (`kigocloud_pricelist_current` `files`; the 2.2.16 layout is read as the goods). A kind Kigo.Cloud no longer lists, or a services file answered with 404, stops being current. `path()` and `url()` take the kind (`roba` by default); `current_kinds()`, `has_files()`, `checked()` are new.
- Freshness: a changed price list must be on the site by 11:00 on the day of the change (cl. 3 st. 5), and Kigo.Cloud publishes a new file only when the price list changed. The WP-Cron event `kigocloud_pricelist_fetch` runs every hour at :50 instead of daily at 07:00 (the daily event is replaced on the next page load), and a page with `[kigo_cjenik]` checks a copy not checked in the last hour (`CHECK_EVERY`). Every check is conditional: `If-None-Match` with the stored ETag and `If-Modified-Since` with the stored Last-Modified (the file time when none is stored), so Kigo.Cloud answers 304 while nothing changed. The admin notice warns when the last check without an error is older than three hours (`STALE_AFTER`), instead of "not from today".
- Archive: the Pravilnik wants a replaced price list available for 15 days from its replacement (cl. 3 st. 6), and a price list can stay current for months, so `purge()` counts the 30 days from the time a file was replaced (`replaced` in `kigocloud_pricelist_current`), not from its file time. Files replaced before this version count from their file time.
- File names: `publication_facts()` and the new `parse_name()` read both `..._{nnnnnn}_{YYYYMMDD}_{HHMMSS}` (up to 16 November 2026) and `{OIB}_{oblik}_{adresa}_{oznaka}_{ROBA|USLUGE}_{nnnnnn}_{YYYYMMDD_HHMM}`. A ROBA file counts its rows as products and a USLUGE file as services (the new files have no `vrsta` column); an old file is still counted by `vrsta`.
- `[kigo_cjenik]`: the current card shows the goods and the services price list, each with its CSV and XML button ("Price list of goods (CSV)" and so on; an old combined file keeps Download CSV / XML), the products and services counted together. The archive (`archive()`) has one row per publication, the goods and services files of the same storage number together, marked Current while one of its files is current; heading "Published price lists". Note texts say that a changed price list is published on the day of the change and a replaced one stays 30 days. New class `.kc-kind`.
- Base price (Pravilnik o isticanju bazne cijene proizvoda, NN 132/2026-1583): the line under the product price is "Bazna cijena (10. 9. 2026.): 12,00 €" instead of "Sidrena cijena (...)", in English "Base price (...)", in German "Basispreis (...)". Admin texts say "Base price (anchor price)" / "Bazna cijena (sidrena cijena)"; the Kigo.Cloud menu names (Sidrene cijene) stay as they are in Kigo.Cloud.
- Stable addresses (cl. 6 st. 2: a changed price list at the same URL): next to the named files the plugin keeps a copy of the current file of each kind and format as `cjenik-roba.csv`, `cjenik-roba.xml`, `cjenik-usluge.csv`, `cjenik-usluge.xml` in `uploads/kigo-cjenik` (`sync_stable()` after every fetch: written aside and renamed, only when the content differs; the services copies are removed when Kigo.Cloud no longer lists services; the legacy single file is `cjenik-roba.*`). `stable_name()`, `stable_url()`. `purge()` never removes them and `archive()` leaves them out. The `[kigo_cjenik]` current-card buttons link the stable addresses with `download` set to the prescribed name; the archive rows keep linking the named files. The Price list tab lists the stable addresses as the ones to give to the inspection and price crawlers, with the prescribed name of the current file.
- Price list tab: the current files of goods and services, "Last check" with the time of the last check without an error, and the texts on the hourly check and the 30 days from replacement instead of "every morning at 7" and "files older than 30 days".

## [2.2.16] - 2026-11-16

### Added
- Optional credit line under the `[kigo_cjenik]` price list: "Price list made with Kigo.Cloud", linking to https://www.kigocloud.com/sidrene-cijene-woocommerce/. Option `kigocloud_pricelist_credit` (checkbox "Link to Kigo.Cloud" on the Price list tab), off by default, as WordPress.org plugin guideline 10 requires (no credits or links on the public site without the user's explicit opt-in). Registered with and without WooCommerce; the checkbox is on the tab whatever the licence says, so saving never clears it. Class `.kc-credit`.

## [2.2.15] - 2026-11-15

### Changed
- WooCommerce is no longer required. A WordPress site without a web shop must publish its price list too (Ministry of Economy: every trader and service provider with a website, also a presentation site), so the plugin activates without WooCommerce and then only publishes the Kigo.Cloud price list. The `Requires Plugins: woocommerce` header and the activation check are gone. `Woo_KigoCloud::has_woocommerce()`; without WooCommerce the KigoCloud page shows Connection, Price list, Logs and About, needs `manage_options` instead of `manage_woocommerce` (that capability exists only with WooCommerce), registers only the login options (options.php empties every registered option missing from the form, so the shop settings stay untouched) and hides the demo account card, which is about test orders. With WooCommerce nothing changes.

## [2.2.14] - 2026-11-15

### Changed
- WordPress.org listing: name "KigoCloud for WooCommerce: fiskalizacija i sidrene cijene" (readme and the Plugin Name header), tags `fiskalizacija, sidrena cijena, cjenik, croatia, fiscalization`, short description and a description paragraph and FAQ answer on the anchor price (sidrena / bazna cijena) and the daily CSV/XML price list, so the plugin is found when a shop searches for them. The anchor price obligation date in the readme is 17 November 2026 (the Government moved it from 1 October). No code change.

## [2.2.13] - 2026-11-13

### Changed
- `[kigo_cjenik]` looks like Kigo.Cloud's public price list page instead of a table of all items: the heading (company, address, OIB, logo, title, sales point from `licence/info` `company` and `sales_point`), the current price list card (published, storage number, products, services, Download CSV / XML) and the publications of the last 30 days (with the counts read from each CSV, kept per file). Every part has its own class (`.kc-head`, `.kc-logo`, `.kc-doc-title`, `.kc-current`, `.kc-archive`, `.kc-note`) for the theme's CSS; attributes `header`, `logo`, `current`, `archive`, `note` (="no" hides), `title`, `limit`, `style="none"`, `class`. The heading needs Kigo.Cloud with the company fields in `licence/info`; without them only the title shows.
- Employee PIN moved from the Connection tab to the Orders tab: it is not part of the login, it names the employee the documents are issued under.

### Fixed
- The "has been updated to version, review and save your settings" notice stayed after every Save: nothing cleared `kigocloud_show_migration_notice`. `Woo_KigoCloud_Request::on_settings_form()` deletes it when the settings form is saved.

### Removed
- The shipping code per shipping method (Orders tab table, `kigocloud_shipping_reference-<instance>` options, added in 2.2.6). One shipping code is enough: the plugin sends the order's shipping amount as the price with no discount, so Kigo.Cloud never uses the service's own price or type. Saved per-method codes are ignored.

## [2.2.12] - 2026-11-13

### Changed
- R1 tab, block checkout diagnostics: a classic checkout ([woocommerce_checkout] shortcode) is no longer marked as a fault ("!" and red text). It says that the plugin adds the R1 fields on the classic checkout itself, in both modes, and that the other rows are about the block checkout only.
- Connection tab: "Provjera veze" is a card of its own under the login card (it sat as a row under the PIN, so it read as a test of the username and password only). The status line is in `#kigocloud-login-status`; Test connection hides it and shows its own answer, so "not checked yet" no longer stands next to "accepted".
- `Woo_KigoCloud_Licence::maybe_refresh()` also checks the login when the page opens and it was never checked (right after an update).

## [2.2.11] - 2026-11-13

### Fixed
- A Croatian shop that installed the plugin from wordpress.org saw everything in English: that build dropped the languages folder (translate.wordpress.org has no Croatian for the plugin). `bin/build-wporg.sh` now compiles `languages/*.po` into `.mo` files in the build (`.po`/`.pot` stay out) and fails without `-hr.mo`. The Croatian translation is complete (152 missing strings added).
- Right after an update the licence was unknown until a Save, so the Price list tab showed the old address field. `Woo_KigoCloud_Licence::maybe_refresh()` reads it when the KigoCloud page opens (never read, or older than 12 hours; once a minute at most).

### Removed
- The typed price list address (`kigocloud_pricelist_url` is no longer a setting and is not read): the address comes only from the licence. Without it the tab says why (no login, licence not readable, package, module off, publication off).
- The folding "Today's files" toggle on the Price list tab: the CSV and XML addresses are shown plainly.
- "Create the Cjenik page" (`Woo_KigoCloud_Pricelist::page_id()`, `create_page_action()`, `admin-post.php?action=kigocloud_pricelist_page`). The Price list tab shows the `[kigo_cjenik]` shortcode and where to put it; the shop places it on its own page. A page made with 2.2.10 stays as it is.

### Changed
- `[kigo_cjenik]`: the table sits in a box that scrolls sideways (`.kigo-cjenik-scroll`, overflow-x auto) and every cell keeps one line (inline nowrap, 14px, padding), so a narrow theme content column no longer breaks the 19 columns of the decision's price list letter by letter. The Naziv column wraps (220-360px), so one long name does not stretch the table.

## [2.2.10] - 2026-11-13

### Added
- `Woo_KigoCloud_Licence` reads `GET licence/info` (Kigo.Cloud) daily at 06:45 and at the end of every Save (after the login check, before the anchor prices) into `kigocloud_licence`. The About tab shows the package, valid until, and whether anchor prices and the price list on the own website are allowed. Anchor prices are read only while the licence has them and the Sidrene cijene module is on; the price list address comes from the licence (`price_list.url`, Standard and above, publication on) and a changed address fetches at once. With the licence known the typed address no longer counts and the field is gone; the tab says why there is no price list (package, module off, publication off). Before the first read, or against a Kigo.Cloud without `licence/info`, nothing changes.
- Price list tab: "Cjenik page" row. `Woo_KigoCloud_Pricelist::page_id()` returns the published page with `[kigo_cjenik]` (the one in `kigocloud_pricelist_page`, otherwise the first page found by search), and `create_page_action()` (`admin-post.php?action=kigocloud_pricelist_page`, nonce) creates a published page "Cjenik" (slug cjenik) with the shortcode. With a page the row shows its link and says to link it from the footer.

### Changed
- Price list tab text says what the shop does (paste the address, create the page) and what the plugin does by itself (daily download, page, deleting files older than 30 days). The CSV/XML addresses are in a folded "Files" row.

## [2.2.9] - 2026-11-13

### Added
- Connection tab: "Kigo.Cloud login" row with a "Test connection" button (`wp_ajax_kigocloud_check_login`). `Woo_KigoCloud_Request::check_login()` calls `GET item/list?pageSize=1` with the saved login and stores the answer in `kigocloud_login_check`; it also runs at the end of every Save of the settings form. `login_hint()` turns Kigo.Cloud's refusals into what to do: account set to the legacy login while a key is saved (switch to API ključ under API ključevi > Postavke), account on keys only, wrong or revoked key, read-only key, wrong username or password. The Prices tab shows the same hint.

### Changed
- The API key is no longer printed into the page: the field is empty, the saved key is shown above it by its first 12 characters (as Kigo.Cloud lists keys) with a Remove box. An empty field on Save keeps the saved key.
- The daily anchor price refresh is skipped while the last login check was refused, so Kigo.Cloud does not log a refused login every morning. A Save with a refused login does not call item/list a second time.
- The anchor price line reads "Sidrena cijena (10. 9. 2026.): 12,00 €", as Kigo.Cloud prints it on shelf labels and declarations (`ItemAnchorDate::getLabelWithDate`), on the product page and on product cards alike (before: "· referentni dan" on the product page, the day only in the tooltip on cards).
- Every Save of the settings form reads the anchor prices again (before only when the anchor setting or the login changed), so a login switched in Kigo.Cloud is picked up with one Save.

## [2.2.8] - 2026-11-12

### Changed
- Anchor prices come from Kigo.Cloud's Sidrene cijene through the API, not from the price list. `Woo_KigoCloud_Pricelist::refresh_anchor_prices()` reads `GET item/list?pageSize=3000` page by page; every row carries `anchor_prices` (switched-on reference days of the item with a price, oldest first) and the plugin keeps the newest one per item, by `reference` and `barcode`, in `kigocloud_anchor_index`. `kigocloud_anchor_source` keeps the time, the number of items or the error. It runs daily at 08:15 (`kigocloud_anchor_refresh`) while "Anchor price" is set to show and there is a login, and at the end of the request that saves the anchor setting, the API key, username or password. A failed read keeps the anchor prices read before. Works in every package (anchor prices are in all of them).
- The Price list tab (publication on the shop's own domain) no longer has anything to do with the anchor prices; the 2.2.6 reading of anchor prices from the downloaded price list CSV is removed.
- The Prices tab shows how many items have an anchor price and when they were read, or why not.

## [2.2.7] - 2026-11-12

### Changed
- Anchor price look. `anchor_price_html()` stacks the price and the anchor price in a column of their own (`.kigo-price`, inline-flex, column), because themes often make the price element a flex row (on Glosson it ended up next to the price). The line carries its own inline style with `!important` (13px, grey, normal weight) and a plain-text amount, so the theme's `.price` / `.amount` colours and sizes do not reach it; that also holds in the variation price WooCommerce inserts with JavaScript.
- Product page (the page's product or its variations, and `wc-ajax=get_variation`): "Sidrena cijena: 12,00 € · referentni dan 2. 9. 2026.". Product cards and widgets: "Sidrena cijena: 12,00 €" at 12px, the reference day in the tooltip.
- A small inline footer script (`kigocloud-anchor-price`, only while the anchor price setting is on) moves the anchor price right under the card's price box when that box hides it (`overflow: hidden`, as in themes that swap the price for the cart button on hover).
- Filter `kigocloud_anchor_price_html` for themes that want their own markup.

## [2.2.6] - 2026-11-12

### Added
- Anchor price from the price list. `Woo_KigoCloud_Pricelist::build_anchor_index()` reads `sifra`, `sidrena_cijena`, `referentni_dan` and `barkod` from the current CSV (found by column name; BOM, `;` and decimal comma as Kigo.Cloud writes them) into the non-autoloaded option `kigocloud_anchor_index`, after every fetch and once for a CSV fetched before this version. `anchor_price_html()` keeps `_kigo_anchor_price` / `_kigo_anchor_price_date` first and otherwise uses `anchor_for()`: product or variation SKU against `sifra` (trimmed, case-insensitive), then `get_global_unique_id()` against `barkod`. Shops whose products Kigo.Cloud does not sync now show the anchor price once the price list address is set.
- Shipping reference per shipping method. The Orders tab lists every shipping method instance (all zones and zone 0) with an option `kigocloud_shipping_reference-<instance id>`. `invoice/create` sends one shipping line per order shipping item, each with `Woo_KigoCloud_Request::shipping_reference()`: the method's own reference, else `kigocloud_shipping_reference`, else `shipping`. The VAT rate is taken per line.

## [2.2.5] - 2026-11-12

### Changed
- Connection tab: the API key and the username and password are shown as two ways to log in, not three fields to fill. A line with "or" separates them, the username and password sit under "Legacy login: username and password" (only without an API key), and a second line sets the employee PIN apart, as it is used with both. Shown only where the address takes API keys.

## [2.2.4] - 2026-11-12

### Fixed
- Saving the price list address (Price list tab) ended in a fatal error, `Undefined constant "FS_CHMOD_FILE"`, on sites where nothing had called `WP_Filesystem()` in that request. `Woo_KigoCloud_Pricelist::filesystem()` now defines `FS_CHMOD_FILE` and `FS_CHMOD_DIR` the way `WP_Filesystem()` does when they are not defined yet. The same fetch from WP-Cron and from the shortcode had the same problem.

## [2.2.3] - 2026-11-12

### Fixed
- KigoCloud no longer sends anything to the KigoKasa server (`https://trgovina.kigoserver.com`). Versions 2.1.19 - 2.2.2 stored it as `kigocloud_api_url` when they copied the KigoKasa settings, so a shop that switched from KigoKasa kept sending orders there and the About tab showed it as the API endpoint. The settings copy no longer touches the endpoint, `Woo_KigoCloud_Request::resolveApiUrl()` ignores a stored `kigoserver.com` address and uses `https://app.kigo.cloud/hr/api/v1/`, and `admin_init` deletes that stored value. The `WOO_KIGOCLOUD_API_URL` constant and the `kigocloud_api_url` filter still win.
- Such a shop now logs in to Kigo.Cloud: the API key field shows on the Connection tab, and the copied KigoKasa username and password are sent to Kigo.Cloud until a key is saved.

## [2.2.2] - 2026-11-07

### Changed
- Links to the website (Plugin URI, readme, Connection and About tabs) point to https://www.kigocloud.com instead of www.kigo.cloud.
- wordpress.org icon: the Kigo.Cloud cloud on white instead of a dark square; banner shows www.kigocloud.com.

## [2.2.1] - 2026-11-07

### Changed
- readme.txt, External services: the gift voucher check (`giftVoucher/check`), the cancelled order call (`invoice/cancelOrder`), the API key login and the shipping country and gift vouchers sent with the order, as wordpress.org requires every external call to be described. No code changes.

## [2.2.0] - 2026-11-04

### Added
- Kigo.Cloud gift vouchers in the cart (`Woo_KigoCloud_Gift_Voucher`). A voucher number (XXXX-XXXX) typed in the coupon field is checked in Kigo.Cloud (`giftVoucher/check`) and becomes a virtual `fixed_cart` coupon of what is left on the voucher, tax included (`woocommerce_get_shop_coupon_data`; a real coupon with the same code wins). The checked balance is reused for 120 seconds and forgotten when the order is sent or cancelled. The order coupon line keeps the number in `_kigocloud_gift_voucher`.
- `invoice/create` sends `gift_vouchers` (code and amount taken off, tax included) and the items at their price before the voucher; Kigo.Cloud adds the used voucher line, as with Shopify discount codes. Other coupons still lower the item price as before.
- An order paid in full with a voucher (no payment method, total 0) is sent as an invoice with payment type T when it is placed.
- `on_order_cancelled`: an order moved to cancelled or refunded, that has a Kigo.Cloud document, calls `invoice/cancelOrder` with its `internal_number` once (`_kigocloud_cancelled`). Kigo.Cloud cancels the invoice (storno) or, for an offer, releases the reserved gift vouchers; the answer is an order note and a Logs entry.
- `Woo_KigoCloud_Request::call()` for API calls outside sending an order.

## [2.1.36] - 2026-11-01

### Added
- The invoice request sends `delivery_country_iso`, the order shipping country (`WC_Order::get_shipping_country()`, the buyer country when the order has no shipping). Kigo.Cloud uses it only with the setting Distance sales in the EU (OSS): a B2C sale is placed where the goods are shipped (Porezna, receipts to end consumers, question 8), so an order billed in Croatia and shipped to Austria is issued without fiscalization and one billed in Germany and shipped to Croatia is fiscalized.

## [2.1.35] - 2026-11-01

### Changed
- `mail_text()` removed: the e-mail subject, the e-mail text and `document_type_title()` call `__()` and `MO::translate()` with literal strings, no gettext call takes a variable.

## [2.1.34] - 2026-10-30

### Added
- API key login: new `kigocloud_api_key` option on the Connection tab, sent as `Authorization: Bearer` by every API call (documents, PDF download, test offer) through `Woo_KigoCloud_Request::auth_headers()`. The field is shown only on the Kigo.Cloud address, where keys exist. Without a key the username and password headers are sent exactly as before.
- The test offer says which login it used.

## [2.1.33] - 2026-10-28

### Changed
- REST `wc/v3/kigocloud/products/sku/<sku>` and `.../products/variations/sku/<sku>` require `read_private_products` (what WooCommerce asks for to read products over `wc/v3`) instead of `read`, which every logged-in customer has.
- Admin notices (update review, KigoKasa switch, stale price list, block checkout on old WooCommerce) are shown only on the Dashboard, the Plugins screen and the KigoCloud page (`Woo_KigoCloud::is_notice_screen()`).
- `register_setting()` passes `'type' => 'string'` with the sanitize callback.
- `Woo_KigoCloud_i18n::load_plugin_textdomain()` renamed to `load_bundled_translations()`.
- wordpress.org build: no `languages/` folder and no `Domain Path` header, translate.wordpress.org delivers the language packs; the GitHub release keeps the bundled translations.

## [2.1.32] - 2026-10-27

### Changed
- `Woo_KigoCloud_i18n::load_plugin_textdomain()` loads the bundled `languages/kigocloud-for-woocommerce-<locale>.mo` with `load_textdomain()` on `init` instead of calling `load_plugin_textdomain()` on `plugins_loaded` (discouraged by Plugin Check). Without a bundled file WordPress loads the wordpress.org language pack just in time.
- R1 tab: the inline `<script>` that revealed the test result box is removed; `admin/js/kigocloud-admin.js` already shows it on click.

## [2.1.31] - 2026-10-26

### Fixed
- Tax rate of products, fees and shipping comes from the order's tax items (`WC_Order_Item_Tax::get_rate_percent()` by the rate ids of the line, `get_lines_tax_rate()`), no longer `round(total_tax / total * 100)`: on a low price the tax rounded to the cent gave a rate that does not exist (0.19 / 0.776 = 24 % for a 25 % product) and Porezna refused the receipt (s013/182). The amounts are still used when the line has no rate the order knows.
- The product price sent is (total + total tax) / quantity, what the buyer paid, instead of the net price times the rate worked out above.

## [2.1.30] - 2026-10-25

### Added
- wordpress.org build: `bin/build-wporg.sh` builds the plugin without the GitHub updater (no `vendor/`, no `Update URI` header, the updater bootstrap between the `wporg-strip` markers removed) and checks that the header, the define, `Woo_KigoCloud::PLUGIN_VERSION` and the readme `Stable tag` carry the same version. Workflow `.github/workflows/wporg.yml` builds it on every `v*` tag and commits it to the wordpress.org SVN only when the repository variable `WPORG_DEPLOY` is `true` (secrets `SVN_USERNAME`, `SVN_PASSWORD`).
- Connection tab: "Try with the demo account" fills in the public demo login (admin_demo, PIN 1) in the form, with a warning that the demo is public; nothing is saved or sent until Save.
- readme.txt in the wordpress.org format, with the External services section.

### Changed
- The API username and password start empty (they defaulted to admin_demo in the form). `Woo_KigoCloud_Request::has_credentials()`: no order is sent and the R1 test button refuses until both are saved.
- HTTPS calls to KigoCloud verify the certificate (`sslverify => false` removed). The WP_DEBUG `error_log` of the request and response, which carried the API login, is removed.
- Every setting has a sanitize callback; the price list files are written and moved with `WP_Filesystem_Direct` and read with `SplFileObject`; `wp_delete_file()` instead of `unlink()`; every PHP file stops on direct access.
- Document type in the order note and the e-mail comes from the `Invoice` / `Offer` strings (`document_type_title()`) instead of the dynamic `pos_type_N` msgid; German translations for both added.
- Plugin URI points to https://www.kigo.cloud/fiskalizacija-web-trgovine/, the About tab links the website and shows the GitHub releases only in the GitHub build. `README.txt` renamed to `readme.txt`.

### Fixed
- `Woo_KigoCloud::PLUGIN_VERSION` was left at 2.1.28 in 2.1.29, so the admin page and `kigocloud_version` showed 2.1.28.

## [2.1.29] - 2026-10-14

### Fixed
- The payment type list on the Orders tab no longer offers Cheque (`C`). The KigoCloud API accepts only `T`, `G`, `K` and `O`, so an order from a gateway mapped to Cheque was refused with "Payment mode is not in the list." A gateway that still has `C` saved is shown as Other and its orders are sent with `O`.

### Changed
- Tested up to WordPress 7.1 and WooCommerce 11.2.

## [2.1.28] - 2026-10-12

### Added
- Option `kigocloud_english_for_foreign` (Orders tab) is now "Language for foreign customers" and has a third value, 2 = by country: a customer whose country on the order is Germany, Austria, Switzerland or Liechtenstein gets the invoice PDF and the e-mail in German (the API is called under `/de/api/v1/`), every other customer outside Croatia in English. Values 0 (off) and 1 (English) work as before.
- `languages/kigocloud-for-woocommerce-de_DE.po` with the document type, the e-mail to the customer, the order note and the shipping line in German.
- The note on the document ("Web Order #...") and the name of the shipping line follow the document's language, so an English or German invoice no longer carries them in the shop's language. `en_US` now translates the shipping line ("Shipping").

### Changed
- The e-mail to a foreign customer reads its strings straight from the plugin's own translation file (`Woo_KigoCloud_Request::language_translations()`) instead of `switch_to_locale()`, which works only for a language installed on the site: a shop in Croatian seldom has German installed. `use_english()`, `english_api_url()`, `switch_to_english()`, `restore_language()` and `reload_textdomain()` are replaced by `document_language()`, `language_api_url()`, `language_translations()` and `mail_text()`.

## [2.1.27] - 2026-10-09

### Fixed
- R1 mode "Show full R1 block" on the classic checkout saves the company fields even when the buyer leaves the R1 checkbox off, as empty strings. The field mapping then copied those empty values over `billing.company`, `billing.address_1`, `billing.city` and `billing.postcode`, so the document was created without the buyer's address. Empty source values are now skipped, for the built-in R1 fields and for custom mapping rules alike.

## [2.1.26] - 2026-10-09

### Fixed
- The "Test KigoCloud connection" button sent `pos_type` 1, so every click issued a real (and, with fiscalisation on, fiscalised) invoice in the shop owner's KigoCloud account. It now sends `pos_type` 2, an R1 offer; the button reads "Send test R1 offer".
- "Fill empty SKU" sent `sku-<order line id>`, a different value on every order, so KigoCloud created a new item each time. It now sends `sku-<variation id or product id>`; the order line id is used only for a line without a product.

## [2.1.25] - 2026-10-09

### Changed
- Croatian translation: 13 checkout strings of the R1 class (`includes/class-woo-kigocloud-r1.php`) were missing from `languages/kigocloud-for-woocommerce-hr.po` and showed in English. The VAT field is now labelled "OIB / PDV broj (za R1 račun)". No code change.

## [2.1.24] - 2026-10-08

### Fixed
- Trigger "Order Creation" fired only on `pending -> on-hold` and `pending -> processing`. An order that reached a paid status by another route (`failed -> processing` after a second payment attempt, `checkout-draft -> processing` on block checkout, `pending -> completed` for virtual products) never got a document. It now fires the first time the order enters `on-hold`, `processing` or `completed` from any status outside that set; a move inside the set (`processing -> completed`) does not send, so orders that were already open before the plugin was installed are left alone.
- With taxes disabled in WooCommerce (`wc_tax_enabled()` false) every line was sent with `vat_percent` 0 and the document was created without VAT. `vat_percent` is now left out in that case, for products, fees and shipping, and KigoCloud uses the tax rate of the item.

## [2.1.23] - 2026-10-08

### Fixed
- `client.client_vat_type` is 0 whenever the buyer gave a VAT number, as before 2.1.22. In 2.1.22 it also required a company name; with R1 mode "OIB / VAT field only" the checkout has no company field, so every buyer with an OIB was sent as a private person and KigoCloud did not print the R1 label on the invoice.

## [2.1.22] - 2026-10-08

### Fixed
- `Woo_KigoCloud_Request::send_once()` takes a MySQL advisory lock (`GET_LOCK('kigocloud_order_<id>', 0)`) around the send and re-reads the order meta under it. Two `woocommerce_order_status_changed` calls arriving together (payment callback and the customer's return) both passed the "no document yet" check and could both post the order.
- An order whose first attempt timed out after KigoCloud had created the document stayed without `_kigocloud_id_pos` for good, because every later attempt was answered with "Internal number ... already exists". KigoCloud now returns that document in `data.existing` and the plugin links the order to it.
- SKU lookup routes accept any SKU (`(?P<sku>.+)`, value passed through `rawurldecode`). `[\w-]+` answered `rest_no_route` for a SKU with a dot, a space or a diacritic, so KigoCloud could not match such products.
- `execute_api_call()` no longer calls `get_sku()` on `false` when a product was deleted after the order was placed (fatal error on PHP 8, the status change died and no document was sent).
- A network error is logged with its `WP_Error` code and message; it used to read "HTTP : ".
- An error message that arrives as a list or an object is logged as JSON instead of failing on the string cast.

### Changed
- `client.client_vat_type` was 0 (company) only with both a VAT number and a company name. Taken back in 2.1.23.

## [2.1.21] - 2026-10-02

### Added
- Option `kigocloud_english_for_foreign` (Orders tab, "English for foreign customers", off by default). When it is on and the country on the order is not Croatia, the plugin calls the API under `/en/api/v1/` instead of `/hr/api/v1/` for that order (`invoice/create` and `invoice/getAsPdf`), so KigoCloud returns the invoice PDF in English, and writes the e-mail with the PDF in English (`switch_to_locale('en_US')`). The decision is made only in the plugin; KigoCloud takes the language from the address, as it already does. The KigoKasa switch copies `woo_kigokasa_api_english_for_foreign`.

### Fixed
- The release zip now contains compiled translations. `languages/*.mo` is ignored by git and the release workflow did not build it, so WordPress loaded no translations for the plugin: the e-mail to the customer and the order note showed `pos_type_1` instead of the document type.

## [2.1.20] - 2026-09-24

### Added
- `Woo_KigoCloud_KigoKasa_Switch` copies the KigoKasa order meta (`_kigokasa_id_pos`, `_kigokasa_pos_number`, `_kigokasa_doc_type`, `woo_kigokasa_api_vat_invoices_*`) into the matching KigoCloud keys, filling only keys that are still empty. It starts on `deactivated_plugin` for the KigoKasa plugin, and once on `admin_init` for installs whose KigoKasa plugin is not active. WP-Cron (`kigocloud_copy_kigokasa_order_meta`) works through `wc_get_orders()` in batches of 100 for up to 20 seconds per run, in two passes (orders with a KigoKasa document, then orders with KigoKasa R1 details), and reschedules itself until done. Works on HPOS and on post storage. When it finishes and the KigoKasa plugin is still installed, a one-time notice says it can be deleted.

### Why
- `uninstall.php` of KigoKasa 1.7.3 and 1.7.4 deletes `_kigokasa_*` and `woo_kigokasa_api_vat_invoices_*` order meta. Without a copy, deleting the old plugin would remove the only record that an order already has a fiscalized document. KigoKasa 1.7.5 keeps that meta.

## [2.1.19] - 2026-09-24

### Added
- `Woo_KigoCloud_KigoKasa_Switch`. On activation (and on `admin_init` for installs updated in place) it copies the `woo_kigokasa_api_*` options, including the per-gateway `pos_type`, `payment_type`, `on_status` and `pdf_payment_type`, into the matching `kigocloud_*` options, but only while `kigocloud_username` is empty. The imported credentials keep `https://trgovina.kigoserver.com/hr/api/v1/` as `kigocloud_api_url` unless an endpoint is already set.
- While `kigokasa-api-for-woocommerce` is active, `Woo_KigoCloud_Request::on_order_status_change()` returns early and an admin notice offers **Switch to KigoCloud** (`admin-post.php?action=kigocloud_switch_from_kigokasa`, nonce and `activate_plugins` capability). The handler deactivates the KigoKasa plugin, without deleting it.

### Fixed
- The duplicate guard also reads `_kigokasa_id_pos`, so an order the KigoKasa plugin already sent is not sent again after a status change.
- R1 mode 2 also maps the `woo_kigokasa_api_vat_invoices_*` order meta, and the order screen falls back to `_kigokasa_pos_number` / `_kigokasa_doc_type`.
- `Woo_KigoCloud::PLUGIN_VERSION` was left at 2.1.17 in 2.1.18.

### Changed
- `Author` header is `Symmetria d.o.o.` only.

## [2.1.18] - 2026-09-23

### Changed
- Price list files are stored under the name KigoCloud sends in `Content-Disposition` (form, address and code of the outlet, storage number, date and time), as the decision on price list publication (NN 101/2026, point VI) prescribes. `Woo_KigoCloud_Pricelist::path()` and `url()` return the current file from the `kigocloud_pricelist_current` option; the fixed `cjenik.csv` / `cjenik.xml` of 2.1.17 are removed on the first fetch.
- Every publication stays in `wp-content/uploads/kigo-cjenik/` for 30 days (point II) and `[kigo_cjenik]` lists them under the table (`Woo_KigoCloud_Pricelist::archive()`).
- Freshness is the calendar day (site time zone), not 26 hours: `is_current()` drives the lazy refresh, the fetch and the wp-admin notice.

## [2.1.17] - 2026-09-22

### Added
- Price list published on the shop's own domain (Croatian decision on price list publication, NN 101/2026). `Woo_KigoCloud_Pricelist` pulls the CSV and the XML from the configured KigoCloud address once a day (WP-Cron at 07:00, plus a lazy refresh for low traffic sites) and writes them into `wp-content/uploads/kigo-cjenik/`, where the shop web server serves them statically. Conditional requests (`If-Modified-Since`) keep the daily fetch close to free.
- Admin tab **Price list**: the KigoCloud address, the two published addresses, the last refresh time and the last error. Saving the address fetches immediately.
- Shortcode `[kigo_cjenik]` renders the local CSV as a table with links to both files. No page view reaches KigoCloud.
- An admin notice when the published copy is more than two days old, so a stale price list is not missed.

## [2.1.16] - 2026-09-22

### Changed
- The API endpoint field is removed from the Connection tab. Pointing the integration at another host would send the API credentials and the order data there, so it no longer belongs on a screen every shop administrator can open. The effective endpoint stays visible on the About tab, and `Woo_KigoCloud_Request::resolveApiUrl()` now reads, in order: the `WOO_KIGOCLOUD_API_URL` constant, a value stored by an earlier version, and the `kigocloud_api_url` filter.
- Changelog and source comments for the anchor price are in English.

## [2.1.15] - 2026-09-22

### Added
- Anchor price ("sidrena cijena", Croatian Government decision effective 1 October 2026): the product and variation price HTML can carry a line with the price that applied on the reference day, read from the `_kigo_anchor_price` and `_kigo_anchor_price_date` meta that KigoCloud sends with the product (`woocommerce_get_price_html` filter).
- The display is opt-in: KigoCloud admin, tab **Prices**, option **Anchor price** (default: do not show). Until it is switched on, and for products without that meta, the price HTML is returned unchanged.

## [2.1.14] - 2026-05-29

### Changed
- `Author` plugin header now reads `Symmetria d.o.o. (Dejan Potočić)` with Author URI `https://www.symmetria.hr/` (previously just `Dejan Potočić`). `composer.json` now lists both Symmetria d.o.o. and Dejan Potocic (Developer).
- Registered `woocommerce_validate_additional_field` via `add_action` instead of `add_filter`. It is a `do_action` hook in WooCommerce core (`CheckoutFields.php:924`); the prior filter registration functioned by mutating the shared `WP_Error`, but the action registration is the documented contract.

## [2.1.13] - 2026-05-13

### Fixed
Full code audit. Approximately fifteen bugs fixed across the codebase:

- **Activator**: `deactivate_plugins(plugin_basename(__FILE__))` resolved to the activator class file (not the main plugin file), so both bail-out branches silently failed. Switched to `WOO_KIGOCLOUD_PLUGIN_FILE`. Removed ~40 lines of dead duplicate migration logic that also contained an immediate double-assignment bug.
- **Deactivator**: stopped deleting `kigocloud_version` on deactivate. The migrator would treat the next activation as a fresh install and re-run the pre-1.7.0 per-gateway settings migration, clobbering admin-tuned values. Only the post-update review notice flag is cleared now.
- **Uninstall**: rewrote as a single SQL wipe of every `kigocloud_%` option and `_kigocloud_%` / `kigocloud_vat_invoices_%` post-meta and HPOS order meta. The previous file named a non-existent option (`kigocloud_employee_pin`), skipped most real options, and registered an action filter that would never fire.
- **R1 block-checkout sync**: `get_additional_field_value()` looked under `_wc_other/<id>` only. WooCommerce stores `address`-location fields under `_wc_billing/<id>` and `_wc_shipping/<id>` instead - so OIB and company values entered through the block checkout never landed in the legacy `kigocloud_vat_invoices_*` meta the request builder reads. Now tries all three prefixes.
- **HPOS metadata writes** (`Woo_KigoCloud_Request::execute_api_call`): replaced `update_post_meta` with `$order->update_meta_data` + `$order->save()`. Without this fix the `_kigocloud_id_pos`, `_kigocloud_pos_number` and `_kigocloud_doc_type` meta would have been written only to `wp_postmeta` on stores that have migrated to HPOS order tables - and the duplicate-call guard (`get_meta('_kigocloud_id_pos')`) would never see them, leading to duplicated KigoCloud documents on each status change.
- **HPOS metadata reads** (`display_admin_order_meta`, `display_admin_order_kigocloud`): replaced `get_post_meta` with `$order->get_meta`.
- **JSON safety**: `execute_api_call` accessed `$body->pos_number` even when `json_decode` returned `null`. PHP 8 turns that into a warning and would treat the order as having no document number, double-charging the next status transition. Added an `is_object` guard plus a structured log entry on malformed responses.
- **PDF download**: `send_invoice_email` now uses `wp_remote_retrieve_body()` and checks for the `%PDF` magic header before writing. Removed the broken cleanup branch that called `file_exists()` / `unlink()` on an integer attachment id (always failed silently, left temp files on disk).
- **Customer note suffix**: `"\n\r"` changed to the correct `"\r\n"`.
- **Custom mapping parser**: skips malformed pairs (no colon, empty key, empty value) instead of triggering an undefined-index notice on PHP 8.
- **Dead code removal**: deleted two dead public methods on the request class (`send_api_request`, `send_api_request_on_completed` - the originals from the kigokasa scaffolding, never hooked here), the unused `removeDir` helper, and ~295 lines of dead WooCommerce settings tab code in the admin class that nothing hooks since 2.1.0.

## [2.1.12] - 2026-05-13

### Fixed
- **CRITICAL**: plugin failed to activate on a fresh install with `Call to undefined method YahnisElsts\PluginUpdateChecker\v5p6\Vcs\PluginUpdateChecker::setCheckPeriod()` (PHP fatal). The bug was introduced in 2.1.10. `plugin-update-checker` has no `setCheckPeriod()` setter - the check interval has to be passed as the 4th argument to `PucFactory::buildUpdateChecker()`. Switched to that signature.
- Wrapped optional method calls (`setBranch`, `getVcsApi`, `enableReleaseAssets`) in `method_exists()` guards so any future PUC API change degrades gracefully instead of fatal-erroring.

## [2.1.11] - 2026-05-12

### Changed
- Repository home moved from `github.com/dpotocic` to `github.com/symmetria-doo`. All plugin headers (Plugin URI, Update URI, Author URI, `@link`), About-tab links, README and CHANGELOG release URLs, the `plugin-update-checker` target and `composer.json` package name now point at the `symmetria-doo` organisation. Existing installations keep updating through GitHub's permanent redirect; this release just makes the new home canonical in the code.

## [2.1.10] - 2026-05-12

### Changed
- Auto-update check interval lowered from the `plugin-update-checker` default of 12 hours to 1 hour. This plugin is self-hosted via GitHub Releases (no wordpress.org throttle concerns), so faster propagation of fixes is worth the marginal API traffic. Admins still get the same red badge on the Plugins menu and the "Update available" banner — just within an hour of a new release instead of within a day.

## [2.1.9] - 2026-05-12

### Notes
- Test release to verify the end-to-end auto-update path: tag is pushed, GitHub Actions builds and attaches the zip, `plugin-update-checker` on installed sites picks it up and surfaces "Update available" in the WP Plugins screen. No functional changes.

## [2.1.8] - 2026-05-12

### Added
- GitHub Actions release workflow (`.github/workflows/release.yml`). Every pushed `vX.Y.Z` tag now triggers an automated build that:
  - Produces a clean `kigocloud-for-woocommerce.zip` with the right plugin folder structure WordPress expects (`kigocloud-for-woocommerce/...`, no version suffix).
  - Excludes dev-only files (`.git/`, `.github/`, `.idea/`, `node_modules/`, `.gitignore`, `composer.lock`, `CONTRIBUTING.md`).
  - Creates a fresh GitHub Release for the tag with auto-generated notes.
  - Attaches the zip as a release asset so `plugin-update-checker` on installed sites can pull it directly.
- Releases are now zero-touch: `git tag vX.Y.Z && git push origin vX.Y.Z` is enough.

## [2.1.7] - 2026-05-12

### Added
- Top-level `CHANGELOG.md` (this file), following the Keep-a-Changelog format. Linked from `README.md` and from the admin About tab.

## [2.1.6] - 2026-05-12

### Fixed
- Reverted the `X-Username` / `X-Password` auth header rename. The KigoCloud server reads incoming headers via `apache_request_headers()` and matches the literal keys `HTTP_X_USERNAME` / `HTTP_X_PASSWORD` (see `protected/modules/v1/components/RestController.php` line 102). Switching to the standard `X-Username` form was wrong against this backend - the server did not see those headers and returned `"Unauthorized. No username/password."`. Both real-order push and the Test push button now use the literal `HTTP_X_USERNAME` / `HTTP_X_PASSWORD` header names again.

### Notes
- A companion server-side change in `protected/modules/v1/components/RestController.php` normalizes incoming header names to a single canonical form, so the backend now accepts `HTTP_X_USERNAME`, `http_x_username`, `Http-X-Username` (Cloudflare-rewritten), and `X-Username` interchangeably. This unblocks the path through `app.kigo.cloud` (which routes via Cloudflare and rewrites `_` to `-` on inbound headers).

## [2.1.5] - 2026-05-12

### Fixed
- R1 fields are now actually registered on the block checkout. Root cause: the `woocommerce_init` hook was wrapped in a `Woo_KigoCloud_R1::block_supported()` check that tested `WC_VERSION`. Plugins load alphabetically and `kigocloud-` < `woocommerce-`, so at hook-registration time `WC_VERSION` was not yet defined and the check returned false, silently preventing the hook from being added. The hook is now registered unconditionally; the handler itself validates WC availability when it fires.

## [2.1.4] - 2026-05-12

### Changed
- Admin: every tab is now pre-rendered in the DOM. Switching tabs is an instant show/hide (no fetch, no reload). One **Save All** button at the bottom posts the entire admin in a single `options.php` request, persisting every option across every tab in one go.
- Sticky save bar at the bottom of the form so the Save button is always visible regardless of how far down a long tab the user scrolls.

### Added
- Additional row in the R1 diagnostics panel listing the Gutenberg blocks found on the WooCommerce checkout page, so it is obvious when the page is missing a `woocommerce/checkout` block.

## [2.1.3] - 2026-05-12

### Added
- Block-checkout diagnostics panel on the R1 admin tab. Shows WC version, whether the field API function exists, whether the registration hook fires this request, live registration status, and the registered field IDs. If the fields are missing from the checkout, the red row in this panel points to the cause.

### Changed
- Simplified block-checkout R1 field registration to the documented minimum (`id`, `label`, `location`, `type`, `required`) so WooCommerce can no longer silently reject the registration over an unexpected key.
- Sanitize and validate moved off the closure args and onto the dedicated `woocommerce_sanitize_additional_field` / `woocommerce_validate_additional_field` filters.
- Field IDs renamed from `kigocloud/r1_vat_number` to `kigocloud/r1-vat-number` (hyphens) to match the API's id pattern conservatively.

## [2.1.2] - 2026-05-12

### Added
- AJAX tab switching on the KigoCloud admin page. Clicking a tab fetches the new tab content via XHR, swaps it in place and updates the URL. Browser Back / Forward work via `history.pushState`. No jQuery, no build. (Superseded by the instant pre-render swap in 2.1.4.)
- R1 admin tab now has a **live preview pane** that mirrors what the customer will see on the checkout based on the current mode (optional vs required, OIB only vs full block).
- R1 admin tab has a **Send test R1 invoice** button. Posts a synthetic invoice to KigoCloud with the saved credentials and shows the raw response inline. Test results are also written to the Logs tab.
- R1 admin tab has a **Force billing company required** option. When enabled, marks the standard WooCommerce `billing.company` field as required everywhere (block and classic checkout, Customer Account address forms).

## [2.1.1] - 2026-05-12

### Fixed
- R1 fields (OIB / company) now actually render on the block checkout. The previous registration silently failed because it passed unsupported keys (`show_in_order_confirmation`, `attributes.pattern`) to the Additional Checkout Fields API.
- Validation moved from a separate filter into the `sanitize_callback` / `validate_callback` args so it follows the documented API contract.
- R1 mode 2 now correctly marks OIB and company name fields as **required** on the block checkout (was optional in 2.1.0).

## [2.1.0] - 2026-05-12

### Added
- New dedicated KigoCloud admin page (top-level menu) with proper nav-tab navigation: **Connection / Orders / R1 / Email / Mapping / Logs / About**.
- Per-gateway settings render as a single table instead of a vertical wall of inputs.
- **Logs** tab with the last 50 KigoCloud API calls (success/error indicator, order link, message).

### Changed
- Declares WooCommerce HPOS and cart/checkout block compatibility so WC no longer flags the plugin as incompatible.
- Removed the legacy WooCommerce settings tab; all configuration lives on the standalone KigoCloud page.

## [2.0.0] - 2026-05-11

### Added
- Initial KigoCloud for WooCommerce release, forked from `kigokasa-api-for-woocommerce` 1.7.2.
- Block checkout (Gutenberg) support for R1 fields on WooCommerce 8.6+.
- GitHub Releases auto-update via `plugin-update-checker`.
- Cleaner WooCommerce settings layout with grouped sections.

### Changed
- Default API endpoint switched to `https://app.kigo.cloud/hr/api/v1/`.
- Minimum PHP raised to 7.2.
- Minimum WooCommerce raised to 5.0.

### Notes
- For changes prior to 2.0.0 see the [kigokasa-api-for-woocommerce](https://wordpress.org/plugins/kigokasa-api-for-woocommerce/) history.

[2.1.14]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.14
[2.1.13]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.13
[2.1.12]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.12
[2.1.11]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.11
[2.1.10]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.10
[2.1.9]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.9
[2.1.8]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.8
[2.1.7]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.7
[2.1.6]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.6
[2.1.5]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.5
[2.1.4]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.4
[2.1.3]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.3
[2.1.2]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.2
[2.1.1]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.1
[2.1.0]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.1.0
[2.0.0]: https://github.com/symmetria-doo/kigocloud-for-woocommerce/releases/tag/v2.0.0
