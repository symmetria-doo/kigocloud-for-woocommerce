=== KigoCloud for WooCommerce: fiskalizacija i sidrene cijene ===
Contributors: symmetriahr, dpotocic
Tags: fiskalizacija, sidrena cijena, cjenik, croatia, fiscalization
Requires at least: 5.5
Tested up to: 7.1
Requires PHP: 7.2
Stable tag: 2.4.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 5.0
WC tested up to: 11.2

Fiskalizacija of WooCommerce orders in Kigo.Cloud: R1 invoices, base price (bazna / sidrena cijena) and the price list (cjenik) in CSV, XML.

== Description ==

**Fiskalizacija web trgovine bez prepisivanja.** KigoCloud for WooCommerce connects your shop to [Kigo.Cloud](https://www.kigocloud.com/fiskalizacija-web-trgovine/), the Croatian invoicing and fiscalization service by Symmetria d.o.o. When a customer orders and pays, the order is sent to Kigo.Cloud, which issues the invoice, fiscalizes it (ZKI and JIR from the Tax Administration) and the plugin e-mails the PDF to the customer.

Croatian law requires every sale paid by card, cash or a similar method to be fiscalized, web shops included. With this plugin there is nothing to retype: the items, prices, VAT, shipping and the customer come from the WooCommerce order.

**Bazna cijena (sidrena cijena) i cjenik za objavu.** From 17 November 2026 Croatian shops show the base price (bazna cijena, also called sidrena cijena or anchor price) next to the retail price, and a shop with a website publishes its price list (cjenik) of goods and of services in a machine readable CSV or XML file, a changed price list by 11:00 on the day of the change, and keeps a replaced price list available for 15 days. Kigo.Cloud calculates the base price from the price history of your items, and this plugin shows it under the product price in WooCommerce and serves the CSV and XML price lists from your own domain, with the `[kigo_cjenik]` shortcode for the page your customers open.

= What it does =

* **Fiscalized invoice for every order.** Per payment method you choose the payment type on the invoice (card, transaction account, cash, other) and add rules "when the order is [status] → [document]": an invoice when the order is placed, an invoice only when it is completed (cash on delivery), or an offer when it is placed and the invoice when it is completed (a card payment that is only authorized and charged when the goods are sent). The invoice is made from the offer of the same order in Kigo.Cloud, and each document type is made only once per order.
* **R1 invoices for companies.** OIB (VAT number) and company fields on the checkout, with the OIB checksum validated. Works with the classic checkout and the block checkout (WooCommerce 8.6+).
* **Invoice PDF to the customer** by e-mail, straight after the document is created.
* **Invoices in the customer's language.** A customer outside Croatia can get the invoice and the e-mail in English, or in German for Germany, Austria, Switzerland and Liechtenstein.
* **Stock and price sync** with Kigo.Cloud (Business plan): Kigo.Cloud finds your products by SKU and keeps the quantities and prices in step.
* **Base price (bazna cijena, sidrena cijena)** under the product price, as "Bazna cijena (10. 9. 2026.): 12,00 €", as the Pravilnik o isticanju bazne cijene proizvoda in force from 17 November 2026 requires, when Kigo.Cloud sends it.
* **Price list (cjenik) of goods and of services in CSV and XML on your own domain.** The plugin checks Kigo.Cloud every hour, downloads a changed price list as soon as Kigo.Cloud publishes it and serves the CSV and XML from your uploads folder under the prescribed file names; the `[kigo_cjenik]` shortcode shows the current files and those replaced in the last 30 days.
* **Price list without a web shop.** A WordPress site without WooCommerce (a company presentation, a craftsman's or a service provider's site) installs the plugin only for the price list: without WooCommerce it shows just the Connection and Price list tabs and publishes the CSV and XML price lists from Kigo.Cloud with the `[kigo_cjenik]` shortcode.
* **Deposit on beverage packaging (povratna naknada).** While the deposit is switched on in Kigo.Cloud, enter it on the product, and on each variation of a variable product (a variation without its own amount takes that of the product), for example 0.10 € for a bottle or a can and 0.60 € for a six-pack. The product price includes the deposit, the same as in Kigo.Cloud. In the cart, the checkout and the order the deposit has its own row without VAT, so WooCommerce charges VAT only on the rest of the price, the same as the Kigo.Cloud invoice; the customer pays the same total. The plugin sends the deposit with each order line, and Kigo.Cloud shows it separately on the invoice and reports it as povratna naknada in fiscalization and on the eRačun. Products without a deposit work as before.
* **Custom field mapping** for shops that already collect R1 data with another plugin.
* **Logs tab** with the last 50 calls, and a test button that sends a test offer (never a real invoice).
* HPOS (custom order tables) compatible.

= About Kigo.Cloud =

Kigo.Cloud is an online program for issuing and fiscalizing invoices, eRačun (Fiscalization 2.0), stock and price lists, developed in Zagreb since 2013. Connecting a web shop and fiscalizing its orders, with the anchor price under the product price in WooCommerce, is available from the Standard plan; two-way sync of items, stock and prices from the Business plan. Registration is free and needs no card. Plans and prices: [www.kigocloud.com](https://www.kigocloud.com/cijene/).

= Live demo =

See the plugin at work in [KigoCloud Demo Webshop](https://webshop.symmetria.hr/), a WooCommerce shop in Croatian connected to the public Kigo.Cloud demo. Order a product and pay with the Stripe test card 4242 4242 4242 4242 (any future expiry date, any CVC): the order becomes an invoice in Kigo.Cloud. To see it, log in at [app.kigo.cloud](https://app.kigo.cloud/hr/site/login) with username and password admin_demo. The shop also shows the anchor price (bazna cijena) under the product price and a [price list page](https://webshop.symmetria.hr/cjenik/) made with the [kigo_cjenik] shortcode. The demo is public, so use made-up customer details.

= Try it without an account =

On the Connection tab, the **Try with the demo account** button fills in the login of the public Kigo.Cloud demo. Orders then become invoices in the demo, signed with a test certificate, so you can see the whole flow before you register. Anyone can log in to the demo, so use it only with test orders.

== Installation ==

1. In WordPress go to Plugins > Add New, search for "KigoCloud" and install and activate **KigoCloud for WooCommerce**. For orders WooCommerce must be active; without it the plugin publishes the price list only.
2. Open **KigoCloud** in the admin menu.
3. On the **Connection** tab enter an API key and the employee PIN, or the username, password and employee PIN of your Kigo.Cloud user, or click **Try with the demo account**.
4. On the **Orders** tab add a rule for each payment method you want fiscalized, for example "When the order is Placed → Invoice" (a payment method without rules is left alone).
5. Optionally set up R1 fields on the **R1** tab and the sender on the **Email** tab, then click **Save all settings**.

Nothing is sent to Kigo.Cloud until an API key, or a username and password, are saved and at least one payment method has a rule.

== Frequently Asked Questions ==

= My site has no web shop. Can I publish the price list with this plugin? =

Yes. From 17 November 2026 every trader and service provider with a website publishes the price list in CSV or XML, also when the site only presents the business. Install the plugin without WooCommerce, enter the Kigo.Cloud API key on the Connection tab, switch on the publication in Kigo.Cloud (Sidrene cijene > Cjenik za objavu) and put the `[kigo_cjenik]` shortcode on a page. The price list on your own website is part of the Standard plan and above.

= Do I need a Kigo.Cloud account? =

Yes, for real invoices. The plugin is the connection between WooCommerce and Kigo.Cloud, which issues and fiscalizes the invoices. Fiscalizing web shop orders is available from the Standard plan. To look around first, use the demo account button.

= Is the invoice really fiscalized? =

Yes. Kigo.Cloud sends the invoice to the Croatian Tax Administration (Porezna uprava) and puts the ZKI and JIR on it, with the certificate you upload to Kigo.Cloud. Invoices in the demo account are signed with a test certificate.

= Can a company get an R1 invoice? =

Yes. Turn on the R1 fields on the R1 tab: the buyer enters the OIB (and, in full mode, the company name and address) on the checkout, and the invoice is issued to the company.

= Does it work with the block checkout? =

Yes, from WooCommerce 8.6, and with the classic `[woocommerce_checkout]` checkout.

= Which payment methods are supported? =

Every payment method active in WooCommerce: bank transfer, cash on delivery, card gateways (Stripe, CorvusPay, Monri, PayPal and others). Each gets its own settings on the Orders tab.

= Can the invoice be in English or German? =

Yes. On the Orders tab, Language for foreign customers: English for everyone outside Croatia, or by country (German for DE, AT, CH and LI).

= I used the KigoKasa API for WooCommerce plugin. What happens? =

KigoCloud copies its settings on activation and does not send orders while the KigoKasa plugin is active, so no order is fiscalized twice. A notice offers a button that deactivates the old plugin; from then on KigoCloud sends the orders.

= Does it show the anchor price (sidrena / bazna cijena) and publish the price list? =

Yes. Kigo.Cloud keeps the anchor price of every item, calculated from its price history or entered by hand, and publishes the price lists of goods and of services in CSV and XML, a changed one on the day of the change. From the Standard plan the plugin serves that price list from your own domain and shows the anchor price under the product price in the shop. More: [Sidrene cijene u Kigo.Cloudu](https://www.kigocloud.com/sidrene-cijene/).

= Which price list address do I give to the inspection or to price crawlers? =

The address of the page where you put the `[kigo_cjenik]` shortcode. That page is the place of the price list on your site, as the Pravilnik o načinu objave cjenika proizvoda requires: it always shows the current price list of goods and, when you sell services, of services, each in CSV and XML under its prescribed name (OIB, sales point, ROBA or USLUGE, storage number, time), and the replaced ones for 30 days. A changed price list always comes to that page. The Price list tab lists the current files.

= Does the plugin put a link to Kigo.Cloud on my site? =

Only if you ask for it. On the Price list tab there is a box "Link to Kigo.Cloud", unticked by default. When you tick it, a small line "Price list made with Kigo.Cloud" with a link to www.kigocloud.com appears under the `[kigo_cjenik]` price list. Untick it and the line is gone. Nothing else on your public pages links to Kigo.Cloud, and the plugin works the same whether the box is ticked or not.

= How do I charge the deposit (povratna naknada) on bottles and cans? =

Switch on the deposit in Kigo.Cloud (Opće postavke, tab Ostalo: Želim koristiti povratnu naknadu, Standard plan or higher), then click Save all settings in the plugin once. The product and each variation then get the field Deposit (povratna naknada); enter the amount per piece, for example 0.10 € per bottle. Keep the deposit in the product price, as in Kigo.Cloud: the customer pays the price shown in the shop. In the cart the deposit moves to its own row "Povratna naknada" without VAT, and Kigo.Cloud shows it on the invoice the same way, VAT only on the rest of the price, and reports it in fiscalization. If you charged the deposit so far with a hidden product or a cart fee, remove it, otherwise the customer pays it twice.

= Where do I get help? =

Write to the support forum here or to the e-mail address on [www.kigocloud.com](https://www.kigocloud.com/).

== External services ==

This plugin connects your shop to Kigo.Cloud (https://app.kigo.cloud), an invoicing and fiscalization service run by Symmetria d.o.o., Zagreb, Croatia. It is needed to issue and fiscalize the invoices; without it the plugin does nothing. Nothing is sent before you save a Kigo.Cloud API key, or a username and password (or the demo login), in the plugin settings.

What is sent, and when:

* **Order to invoice** (`https://app.kigo.cloud/hr/api/v1/invoice/create`, or `/en/` or `/de/` for a foreign customer): when an order reaches a status that has a rule for its payment method (for example placed or completed), or when you choose the order action "Send to KigoCloud" for an order without a document, and only for payment methods that have rules. Sent: the order number, the items (name, SKU, quantity, price, VAT rate, discount), shipping, the payment type, the customer note, the customer's name or company name, OIB, address, city, postcode, country, shipping country, e-mail and phone, the number and amount of any Kigo.Cloud gift voucher used, the employee PIN, and your Kigo.Cloud login for authentication (the API key, or the username and the password as an MD5 hash).
* **Invoice PDF** (`https://app.kigo.cloud/hr/api/v1/invoice/getAsPdf/...`): right after the invoice is created, only for payment methods where sending the PDF to the customer is turned on. Sent: the document id and your Kigo.Cloud login. The PDF is e-mailed to the customer from your site.
* **Gift voucher check** (`https://app.kigo.cloud/hr/api/v1/giftVoucher/check`): when a buyer types something shaped like a voucher number (XXXX-XXXX) in the cart's coupon field and no shop coupon has that code. Sent: the voucher number and your Kigo.Cloud login. No data about the buyer is sent. The answer (what is left on the voucher) is kept for two minutes.
* **Order cancelled** (`https://app.kigo.cloud/hr/api/v1/invoice/cancelOrder`): once, when an order that already has a Kigo.Cloud document is set to cancelled or refunded. Sent: the order number, the employee PIN and your Kigo.Cloud login. Kigo.Cloud cancels the invoice, or releases the gift voucher reserved for an offer.
* **Connection test** (R1 tab button): when you click it. Sends a test offer with made-up buyer data and your Kigo.Cloud login.
* **Licence** (`https://app.kigo.cloud/hr/api/v1/licence/info`): once a day and when the settings are saved. Sent: your Kigo.Cloud login. The answer is the package, its expiry and the price list address.
* **Anchor prices** (`https://app.kigo.cloud/hr/api/v1/item/list`, and `item/getByReference` for the SKU of a saved product): while "Anchor price" is set to show, every hour, on a page view when WP-Cron did not run for an hour, when a product is saved and when the settings are saved. Sent: your Kigo.Cloud login. The answer is your Kigo.Cloud item list with the anchor prices; the plugin keeps the item code, barcode and anchor price. No data about your shop or customers is sent.
* **Price list** (the addresses of the price list files in the Kigo.Cloud licence): every hour, when the settings are saved, and when a page with the `[kigo_cjenik]` shortcode finds a copy not checked in the last hour. Each check is a conditional request; only the CSV and XML files of a changed price list are downloaded; no data about your shop or customers is sent.
* **Demo account**: if you use the demo login, the same order data goes into the public Kigo.Cloud demo, which anyone can open with that login.

In the other direction, Kigo.Cloud reads products from your shop through the WooCommerce REST API (and this plugin's SKU lookup route, `/wp-json/wc/v3/kigocloud/...`) only if you create WooCommerce REST API keys and enter them in Kigo.Cloud.

Kigo.Cloud terms of use: https://www.kigocloud.com/uvjeti-koristenja
Kigo.Cloud privacy policy: https://www.kigocloud.com/zastita-osobnih-podataka

== Screenshots ==

1. Connection tab: your Kigo.Cloud login, or the demo account in one click.
2. Orders tab: rules per payment method, for example an offer when a card payment is placed and the invoice when the order is completed.
3. R1 tab: OIB and company fields on the checkout, with a preview.
4. An order with the fiscalized Kigo.Cloud invoice number.

== Changelog ==

= 2.4.3 =
* Anchor prices: when Kigo.Cloud writes the anchor price to the products of this shop itself with the product sync (Kigo.Cloud from 27.12.2026) and every published product already has it, the plugin no longer reads the item list from Kigo.Cloud every hour. As soon as a product without an anchor price from Kigo.Cloud appears, it reads the anchor prices by the product SKU again. The Price list tab shows which of the two is in use.

= 2.4.2 =
* Orders tab: the Payment method column is as wide as its longest choice, so "Transaction account" (Transakcijski račun) is no longer cut off.

= 2.4.1 =
* Description and screenshots describe the rules per payment method of 2.4.0: the Orders tab with an offer when a card payment is placed and the invoice when the order is completed, and the Connection tab with the API key. No change in the code.

= 2.4.0 =
* Rules per payment method on the Orders tab: "When the order is [status] -> [document]", each with or without the PDF to the customer, added with "+ Add rule" and removed with x. Several rules make one document after another, for example an offer when the order is placed and the invoice when it is completed (card preauthorization), or offer, customer order or work order, then invoice. Statuses of other plugins can be used too.
* A document made after another one of the order is made from it in Kigo.Cloud, as on the Kigo.Cloud screen: it points to it, an offer is closed. Every document type is made at most once per order.
* Nothing changes until the Orders tab is saved: the rules are read from the document type, Trigger on and Send PDF saved before, and orders are sent exactly as in 2.3.9. A payment method with one rule makes one document per order, as before.
* Order notes and e-mails name customer orders and work orders.

= 2.3.9 =
* The Connection tab shows plainly that an API key is saved: a green box says the key is saved and used to log in, with the start of the key. The field for a new key and Remove are under "Replace or remove the key", and the username and password are folded away, as they are not used while a key is saved.

= 2.3.8 =
* New order action "Send to KigoCloud" on the order screen, for an order that has no Kigo.Cloud document because the sending failed (Kigo.Cloud did not answer or refused the order). The order is sent as on its status change, without changing the status and without WooCommerce e-mails to the customer. If the document is not created, the order notes say why. The action shows only for a placed order without a document whose payment method has a document type.

= 2.3.7 =
* The Orders tab warns when prices are entered without tax and WooCommerce rounds the tax on each line. Then an order line can be a fraction of a cent above the price with tax the customer sees (23.992 + 6.00 = 29.992 instead of 29.99) and the Kigo.Cloud invoice shows a discount of -0.01 %. The warning names the setting that fixes it (Rounding: round tax at subtotal level) and links to the tax settings. Nothing else changes.

= 2.3.6 =
* Multi-purpose gift vouchers of Kigo.Cloud pay the whole order: goods, deposit (povratna naknada) and delivery, with VAT. The order shows a row "Paid with gift voucher" and keeps the full amount and the full VAT, as the invoice in Kigo.Cloud does, where the voucher is the payment "Ostalo". Before, a voucher in the coupon field took off only the goods, so the buyer still paid the deposit and the delivery.
* Single-purpose vouchers work as before.

= 2.3.5 =
* A variation without its own SKU no longer takes the base price of the item that has its product's SKU. WooCommerce shows the product's SKU on such a variation, so every variation of a printer (filter, ink, the printer itself) showed the base price of one item, or a printer showed the base price of an ink coded like the product. The product's SKU now counts only for its only variation; other variations need their own SKU, or the link from Kigo.Cloud.
* The admin screens (Dashboard, Plugins, Kigo.Cloud) name the published products that show no base price and why: Kigo.Cloud has no item with their SKU or GTIN, or a variation has no SKU of its own. The list is made after each reading of the base prices.
* A product with variations whose base prices show different dates shows each date: next to the lowest and the highest amount, or next to the one amount when they cost the same. Before, the line had no date. When such variations cost the same, the selected variation now shows its price with its own base price and date.

= 2.3.4 =
* A product with variations shows the date of its base price when every variation shows the same date. Variations that came into Kigo.Cloud on different days but were all in the shop on the reference day showed the base price without a date on the product card, although each variation showed the reference day.

= 2.3.3 =
* Deleting the plugin no longer removes data from products and orders: the deposit (povratna naknada) on products and variations, the link of each order to its Kigo.Cloud invoice and the R1 data stay. Only the plugin settings are removed, so a shop that installs the plugin again does not issue a second invoice for an old order and can still cancel it.
* Deleting one of two installed copies of the plugin (for example the old version left in a folder of another name after a zip was installed by hand) removes nothing, so the copy that stays keeps its settings.

= 2.3.2 =
* Base price of a new or changed product shows at once: saving a product or a variation in WooCommerce reads its base price from Kigo.Cloud by its SKU. All base prices are read every hour instead of once a day.
* Works on sites where WP-Cron does not run (switched off, or blocked by a page cache): a page view reads the base prices and checks the published price list when they are more than an hour old.
* The product edit screen shows under the price which base price the shop shows and from which Kigo.Cloud item, or why there is none (no SKU, or no Kigo.Cloud item with that code). The dashboard warns when the base prices were not read for more than three hours.

= 2.3.1 =
* Deposit (povratna naknada) in the cart: the deposit leaves the line price for its own row "Povratna naknada" without VAT in the cart, the checkout, the order and the order e-mails, so WooCommerce charges VAT on the same amount as the Kigo.Cloud invoice. The catalogue price stays as entered (with the deposit) and the total paid is the same. A percentage coupon no longer applies to the deposit. Orders made in the admin or before 2.3.1 are sent as before.

= 2.3.0 =
* Deposit on beverage packaging (povratna naknada): while it is switched on in Kigo.Cloud (Opcije), a product and a variation get the field "Povratna naknada" with the amount per piece (0,10 EUR for a bottle, 0,60 EUR for a pack of six). The price of the product includes it, and the order sends it with the line, so the Kigo.Cloud invoice shows it as the deposit, without VAT, and fiscalizes it as the deposit. A variation without its own amount takes that of the product. Shops without the deposit in Kigo.Cloud see no field and send orders as before.

= 2.2.23 =
* Base price of a product without tax in a shop that shows prices without VAT: no "+ PDV" after it, as WooCommerce does for the product price.

= 2.2.22 =
* Classic checkout: the R1 invoice fields (company name, address, city, postcode, OIB) and their required marks show only after the customer ticks "Yes", and hide again when it is unticked.

= 2.2.21 =
* A product without tax keeps its full base price in a shop that shows prices without VAT, as WooCommerce shows its price.

= 2.2.20 =
* Bazna cijena is shown the way the shop shows its prices: a shop that shows prices without VAT gets the base price without VAT and with the same suffix (for example "+ PDV"), so the two are no longer 25 % apart for the same price.
* The date next to Bazna cijena: for a product that was in the shop before it came into Kigo.Cloud, the date is the day it was created in the shop, or the reference day (10. 9. 2026.) when it was already in the shop then, instead of the day it was entered into Kigo.Cloud.

= 2.2.19 =
* Bazna cijena on variable products. When all variations had the same price, WooCommerce showed no variation price, so the base price appeared nowhere on the product page. The price of a variable product now carries the base prices of its variations: one amount when they are the same, otherwise the lowest and the highest, with the reference day when all are of the same day.

= 2.2.18 =
* The price list is published only under the file names the Pravilnik prescribes (OIB, sales point, ROBA or USLUGE, storage number and time). The extra copies cjenik-roba.csv, cjenik-roba.xml, cjenik-usluge.csv and cjenik-usluge.xml of 2.2.17 are removed. The page with [kigo_cjenik] is the place of the price list on your site: its buttons and the Price list tab link the current files under their prescribed names, and a changed price list always comes to that page.

= 2.2.17 =
* Price list as the Pravilnik o načinu objave cjenika proizvoda (NN 132/2026, in force 17 November 2026) wants it: a price list of goods and, when you sell services, one of services, each in CSV and XML under the new prescribed file names. The plugin checks Kigo.Cloud every hour and downloads a changed price list as soon as Kigo.Cloud publishes it, so it is on your site before 11:00 on the day of the change. A replaced price list stays available for 30 days from its replacement.
* Stable addresses of the current price list on your own domain: cjenik-roba.csv, cjenik-roba.xml, cjenik-usluge.csv and cjenik-usluge.xml in wp-content/uploads/kigo-cjenik. A changed price list comes to the same address; the [kigo_cjenik] buttons link them and the download keeps the prescribed file name.
* The line under the product price is now "Bazna cijena (10. 9. 2026.): 12,00 €" (Pravilnik o isticanju bazne cijene proizvoda); in English "Base price", in German "Basispreis".

= 2.2.16 =
* Price list tab: an optional line "Price list made with Kigo.Cloud" with a link to www.kigocloud.com under the [kigo_cjenik] price list. Off by default; it shows only when you tick "Link to Kigo.Cloud".

= 2.2.15 =
* Works without WooCommerce for the price list: a WordPress site without a web shop can activate the plugin and publish the Kigo.Cloud price list (CSV, XML and the [kigo_cjenik] shortcode). Without WooCommerce the KigoCloud page shows only Connection, Price list, Logs and About, and is open to administrators. Shops with WooCommerce see no change.

= 2.2.14 =
* Plugin description only: the anchor price (sidrena / bazna cijena) and the daily price list (cjenik) in the name, tags, short description and a new FAQ answer; the anchor price obligation date is 17 November 2026. No change to the code.

= 2.2.13 =
* [kigo_cjenik] looks like the Kigo.Cloud price list page: company heading, current price list with Download CSV / XML, and the last 30 days. Each part can be hidden with CSS or with options (header, logo, current, archive, note, title, limit, style, class).
* Employee PIN is on the Orders tab (it is not part of the login).
* The "updated, review and save your settings" notice goes away once the settings are saved (it stayed after every save).
* One shipping code for all shipping methods: the code per shipping method on the Orders tab is gone. The price of the shipping line is always the order's.

= 2.2.12 =
* R1 tab: a classic checkout is no longer shown as a fault in the block checkout diagnostics; the full R1 block works on it too.
* Connection tab: the connection check is a card of its own under the login, so it plainly covers the API key and the username and password alike. Test connection replaces the old status line with its answer, and the login is checked by itself when the page opens after an update.

= 2.2.11 =
* Croatian everywhere: the whole admin is translated, and the wordpress.org build now carries the translations (before it had none, so a Croatian shop saw English).
* The licence is read as soon as the KigoCloud page opens after an update, no Save needed. The price list address is never typed in any more; the Price list tab shows today's files plainly.
* Price list: the plugin no longer makes a page. The Price list tab shows the [kigo_cjenik] shortcode; put it on your own page.
* The [kigo_cjenik] table keeps every cell on one line and scrolls sideways in its box, instead of being squeezed letter by letter into a narrow page.

= 2.2.10 =
* The plugin reads your Kigo.Cloud licence (package, valid until) and shows it on the About tab. What the package allows decides what the plugin does: anchor prices while the Sidrene cijene module is on, the price list on your own website from the Standard package on.
* No address to copy: the plugin takes the price list address from the licence.
* Price list tab: "Create the Cjenik page" makes a published page with the price list in one click (or finds the page that already has the [kigo_cjenik] shortcode) and shows its address, with what to do next. The CSV/XML addresses are folded away; the tab says that files older than 30 days are deleted.

= 2.2.9 =
* Connection tab: "Test connection" button, and every Save checks whether Kigo.Cloud takes the login. A refused login says what to do (for example: the Kigo.Cloud account is set to the legacy login, so it does not take API keys until it is switched to API ključ).
* The saved API key is shown by its start (kgc_7097c7d7…), as in Kigo.Cloud; the field is for a new key. Leave it empty to keep the saved one.
* A login Kigo.Cloud refused is not tried again every morning; the next Save or test checks it.
* Every Save reads the anchor prices again, also when nothing changed on the page.
* Anchor price written as Kigo.Cloud prints it on shelf labels: "Sidrena cijena (10. 9. 2026.): 12,00 €", on the product page and on product cards alike.

= 2.2.8 =
* Anchor prices without typing anything in. With "Anchor price" set to show, the plugin reads them every morning from Kigo.Cloud (Sidrene cijene) through the API: for each item the anchor price of the newest switched-on reference day. The Prices tab says how many items have one. Works in every Kigo.Cloud package.
* The Price list tab is only for publishing the price list on your own domain; the anchor prices no longer depend on it.

= 2.2.7 =
* The anchor price is always on its own line under the price, in small grey text, whatever the theme does with the price (flex rows, coloured or large prices). On the product page it shows the reference day; on product cards the line is shorter and the reference day is in the tooltip. Where a theme puts the card price in a box that hides a second line, the anchor price is moved right under that box.

= 2.2.6 =
* The anchor price is shown from the price list as well. When Kigo.Cloud has not written the anchor price into a product, the plugin takes it from the price list it downloads every day (Price list tab), matching the product or variation SKU to the Kigo.Cloud item code, or its GTIN/EAN to the barcode. So the anchor price shows as soon as the price list address is set.
* Shipping reference per shipping method. The Orders tab lists every shipping method of every shipping zone with its own Kigo.Cloud reference field (for example dostava_25, dostava_eu). An empty field uses the general shipping reference. Each shipping method on the order is a line of its own.

= 2.2.5 =
* Connection tab: the API key and the username and password are shown as two ways to log in, separated by a line with "or". The username and password are under "Legacy login" and are needed only without an API key. The employee PIN is set apart, as it is used with both.

= 2.2.4 =
* Saving the price list address on the Price list tab no longer ends in a fatal error (Undefined constant FS_CHMOD_FILE) on sites where WordPress had not set up its file system in that request. The daily price list refresh and the [kigo_cjenik] shortcode had the same problem.

= 2.2.3 =
* Shops that switched from the KigoKasa API for WooCommerce plugin no longer send orders to the KigoKasa server (trgovina.kigoserver.com). The KigoKasa settings copy stored that address as the endpoint; it is now ignored and removed, and orders go to Kigo.Cloud (app.kigo.cloud). If the copied KigoKasa username and password do not work in Kigo.Cloud, enter a Kigo.Cloud API key on the Connection tab.

= 2.2.2 =
* Links to the Kigo.Cloud website point to www.kigocloud.com. New plugin icon and banner.

= 2.2.1 =
* The External services section lists the gift voucher check, the cancelled order call, the API key login and the shipping country.

= 2.2.0 =
* New: Kigo.Cloud gift vouchers in the shop. The buyer types the voucher number in the coupon field, the cart takes off what is left on the voucher, and Kigo.Cloud puts the used voucher on the invoice. An order paid in full with a voucher is sent as an invoice.
* New: an order cancelled or refunded in the shop cancels its Kigo.Cloud invoice. An order that has only an offer so far releases the reserved gift voucher.
* A gift voucher bought in the shop is a product with the SKU KIGO-BON-amount (for example KIGO-BON-50); Kigo.Cloud issues it with the invoice and sends it to the buyer by e-mail.

= 2.1.36 =
* New: the order sends the shipping country to Kigo.Cloud. With the setting Distance sales in the EU (OSS) on, an order shipped to a private buyer in another EU country is issued without fiscalization, decided by where the goods are shipped, not by the billing address.

= 2.1.35 =
* The e-mail strings are now plain translatable strings in the code.

= 2.1.34 =
* API key login: an optional API key on the Connection tab replaces the username and password. Shops without a key work as before.

= 2.1.33 =
* The product lookup by SKU over the REST API needs the same permission as reading products through the WooCommerce REST API.
* Admin notices appear only on the Dashboard, the Plugins screen and the KigoCloud page.

= 2.1.32 =
* The plugin's own translations (Croatian, German, English) are loaded directly; without one, WordPress loads the wordpress.org language pack.
* The R1 tab no longer prints an inline script.

= 2.1.31 =
* Fix: the tax rate of a product, fee and shipping is the rate set in WooCommerce, no longer one worked out from the amounts. On a low price the tax rounded to the cent gave a rate that does not exist (24 % instead of 25 %), and Kigo.Cloud could not fiscalize such a receipt. The price sent is what the buyer paid, tax included, as on the order.

= 2.1.30 =
* Ready for wordpress.org. The settings start empty and nothing is sent to Kigo.Cloud until a login is saved; the new "Try with the demo account" button fills in the public demo login for a test run.
* Security: the connection to Kigo.Cloud checks the server certificate, and debug logging no longer writes the API login to debug.log.
* Settings are sanitized when saved, and the price list files are written through the WordPress file system API.

= 2.1.29 =
* Fix: Cheque is no longer offered as a payment type, because KigoCloud does not accept it and every order with it was refused. A gateway that still has Cheque saved sends its orders as Other.
* Tested up to WordPress 7.1 and WooCommerce 11.2.

= 2.1.28 =
* German for foreign customers. The option on the Orders tab is now called Language for foreign customers and has a new choice: by country. With it a customer from Germany, Austria, Switzerland or Liechtenstein gets the invoice PDF and the e-mail in German, and every other customer outside Croatia in English. Shops that already use English keep it until they change the setting.
* The order note and the shipping line on an English or German invoice are in that language as well.

= 2.1.27 =
* Fix: with the full R1 block on the classic checkout, a buyer who does not ask for an R1 invoice keeps the address on the document. Until now the empty company fields replaced it.

= 2.1.26 =
* Fix: the connection test on the R1 tab sends a test R1 offer. Until now it issued a real invoice in KigoCloud.
* Fix: "Fill empty SKU" builds the SKU from the product, so the same product no longer becomes a new item in KigoCloud with every order.

= 2.1.25 =
* Croatian: the R1 fields and messages on the checkout are translated (OIB field, company fields, validation messages).

= 2.1.24 =
* Fix: with the trigger "Order Creation" the document is also created when the order reaches a paid status by another route (a failed payment paid on the second try, a block checkout draft, an order completed at once).
* Fix: with taxes switched off in WooCommerce no tax rate is sent, so the document uses the tax rate of the item in KigoCloud instead of 0 %.

= 2.1.23 =
* Fix: a buyer who enters an OIB is sent as a company again, as before 2.1.22, so the invoice keeps the R1 label.

= 2.1.22 =
* Fix: two status changes arriving together can no longer create two documents for one order.
* Fix: an order whose first attempt timed out is linked to the document KigoCloud already created.
* Fix: SKU lookup accepts SKUs with a dot, a space and other characters.
* Fix: an order with a product deleted in the meantime is sent instead of stopping with an error.
* Change: a buyer with an OIB but without a company name is sent as a private person.

= 2.1.21 =
* English for foreign customers. A new option on the Orders tab: when it is on, a customer whose country on the order is not Croatia gets the invoice PDF and the e-mail in English. Customers from Croatia get the same as before. Off by default.
* Translations are now part of the release, so the e-mail and the order note show the document type (for example Invoice or Račun) instead of pos_type_1.

= 2.1.20 =
* Once the KigoKasa API for WooCommerce plugin is deactivated, by the Switch to KigoCloud button or by hand, KigoCloud copies the KigoKasa document number, type and id and the R1 company details of every order into its own order fields, in the background and in batches. From then on it no longer depends on the old plugin, so the old plugin can be deleted, and a notice says when the copy is done. Versions before KigoKasa 1.7.5 delete that order data when the plugin is deleted.

= 2.1.19 =
* Switching from the KigoKasa API for WooCommerce plugin. When KigoCloud is activated, it copies the KigoKasa settings (connection, per payment method document types, R1 mode, mail, mapping) as long as KigoCloud has no username of its own yet, and keeps the KigoKasa server as the endpoint for those credentials.
* While the KigoKasa plugin is active, KigoCloud does not send orders, so no order is sent twice. A notice in wp-admin offers the Switch to KigoCloud button, which deactivates the KigoKasa plugin (its data is kept). From then on KigoCloud sends the orders.
* Orders already sent by the KigoKasa plugin are recognised and never sent again, their R1 details are used if they are sent now, and the order screen shows their KigoKasa document number.
* Author shows only Symmetria d.o.o.

Older versions: https://github.com/symmetria-doo/kigocloud-for-woocommerce/blob/main/CHANGELOG.md

== Upgrade Notice ==

= 2.4.3 =
Fewer reads from Kigo.Cloud when Kigo.Cloud writes the anchor prices to the products itself.

= 2.4.2 =
The Payment method column on the Orders tab no longer cuts off "Transaction account".

= 2.4.1 =
Description and screenshots only, no change in the code.

= 2.4.0 =
Rules per payment method (offer when placed, invoice when completed, and other pairs). Orders are sent as before until the Orders tab is saved.

= 2.2.23 =
No VAT suffix after the base price of a product without tax.

= 2.2.22 =
R1 invoice fields on the classic checkout show only when the customer asks for an R1 invoice.

= 2.2.21 =
Base price of products without tax shown in full.

= 2.2.20 =
Bazna cijena with or without VAT like the shop price, and the right date for products that were in the shop before Kigo.Cloud.

= 2.2.19 =
Bazna cijena is also shown on variable products.

= 2.2.18 =
The price list is published only under the prescribed file names.

= 2.2.17 =
Price list of goods and of services, checked every hour, and "Bazna cijena" under the product price, as the rules in force from 17 November 2026 require.

= 2.2.16 =
Optional link to Kigo.Cloud under the price list, off by default.

= 2.2.15 =
WooCommerce is no longer required: a site without a web shop can publish the price list.

= 2.2.14 =
Description only, no code change.

= 2.2.13 =
The update notice goes away after Save; one shipping code for all methods.

= 2.2.12 =
The connection check has its own card on the Connection tab.

= 2.2.11 =
The price list table scrolls sideways instead of squeezing; the page button is gone, use the shortcode.

= 2.2.10 =
The plugin follows your Kigo.Cloud licence; the price list address and the Cjenik page need no typing.

= 2.2.9 =
Test connection on the Connection tab; the saved API key is shown by its start.

= 2.2.8 =
Anchor prices come from Kigo.Cloud by themselves, from the newest reference day.

= 2.2.7 =
The anchor price is shown under the price on every theme.

= 2.2.6 =
Anchor price from the price list, and a Kigo.Cloud reference for each shipping method.

= 2.2.5 =
Clearer Connection tab: API key or the legacy username and password.

= 2.2.4 =
Fixes a fatal error when saving the price list address.

= 2.2.3 =
Shops moved from the KigoKasa plugin send orders to Kigo.Cloud instead of the KigoKasa server. Check that the Connection tab has a working Kigo.Cloud login.

= 2.2.2 =
Website links point to www.kigocloud.com.

= 2.2.1 =
Documentation only: the readme lists every call the plugin makes to Kigo.Cloud.

= 2.2.0 =
Kigo.Cloud gift vouchers can be used in the cart, and a cancelled or refunded order cancels its Kigo.Cloud invoice.

= 2.1.36 =
The shipping country is sent to Kigo.Cloud for EU distance sales (OSS).

= 2.1.35 =
Small code fix for the wordpress.org review. Settings are kept.

= 2.1.34 =
Optional login with a Kigo.Cloud API key. Nothing changes for shops that keep the username and password.

= 2.1.33 =
Tighter permission on the SKU lookup and fewer admin notices. Settings are kept.

= 2.1.32 =
Small fixes for the wordpress.org release. Settings are kept.

= 2.1.31 =
The tax rate sent to Kigo.Cloud is the rate set in WooCommerce, so receipts for low prices are fiscalized.

= 2.1.30 =
New installs start with empty settings and a demo account button. Existing settings are kept.
