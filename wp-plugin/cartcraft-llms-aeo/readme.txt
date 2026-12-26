=== CartCraft LLMs.txt & Product AEO for WooCommerce ===
Contributors: cartcraftplugins
Tags: woocommerce, llms-txt, schema, json-ld, aeo
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Generate a live /llms.txt catalog index and Product, Offer, and FAQPage JSON-LD for WooCommerce stores. Free up to 50 SKUs, zero external tracking.

== Description ==

CartCraft LLMs.txt & Product AEO adds two machine-readable discovery layers to your WooCommerce storefront so shopping assistants such as ChatGPT and Perplexity can read accurate prices, stock status, policies, and product answers directly from your store.

= Key Features (Free Open-Core, MIT License) =

* **Live `/llms.txt` Catalog Endpoint:** Serves a clean `text/plain` markdown catalog index at `https://yourstore.com/llms.txt` following the llmstxt.org specification.
* **Automatic Cache Invalidation:** Refreshes the cached `/llms.txt` index automatically whenever a WooCommerce product is created, updated, trashed, or changes stock status.
* **Enriched Product & Offer JSON-LD:** Emits structured `Product`, `Offer`, `Brand`, `MerchantReturnPolicy`, SKU, availability, and verified `AggregateRating` schema on single product pages.
* **FAQPage JSON-LD:** Combines per-product Q&A metabox entries with store-wide shipping and return policy answers.
* **WooCommerce HPOS Compatible:** Declares `custom_order_tables` compatibility cleanly for WooCommerce 7.5 through 9.5+.
* **Zero External Tracking:** Makes zero outbound HTTP requests, loads zero third-party analytics, and stores all settings locally inside WordPress.

= Free Tier vs. Pro ($49/yr) =

* **Free (Included Here):** Full `/llms.txt` endpoint, Product + Offer + FAQPage JSON-LD, category summaries, and up to **50 SKUs** indexed.
* **Pro ($49/yr via Paddle Merchant of Record):** Unlimited SKU catalog indexing, scheduled Auto-Sync cadence, and multi-currency Offer metadata.

= Disclosure =

CartCraft Plugins is an independent software publisher and is not affiliated with, endorsed by, or sponsored by Automattic Inc., WooCommerce, OpenAI, or Perplexity AI.

== Installation ==

1. Upload the `cartcraft-llms-aeo` folder to `/wp-content/plugins/`, or upload `cartcraft-llms-aeo-v1.0.0.zip` in **Plugins > Add New > Upload Plugin**.
2. Activate **CartCraft LLMs.txt & Product AEO for WooCommerce**.
3. Open **WooCommerce > LLMs.txt & AEO** to add your store summary, shipping/return policy text, and store-wide FAQs.
4. Click **Save Settings** and visit `https://yourstore.com/llms.txt` to inspect the live catalog output.

== Frequently Asked Questions ==

= Does this plugin send store data to any external server? =

No. CartCraft generates `/llms.txt` and JSON-LD completely locally inside your WordPress database and transient cache. It makes zero outbound HTTP requests and contains zero tracking scripts.

= What happens if my store has more than 50 products on the Free tier? =

The Free tier indexes your first 50 published in-stock products (ordered by menu order and title) in `/llms.txt` and emits Product, Offer, and FAQPage JSON-LD on all product pages. Upgrading to Pro ($49/yr via Paddle MoR) removes the 50-SKU cap in `/llms.txt` and enables multi-currency listing and Auto-Sync controls.

= Will this conflict with Yoast SEO or Rank Math? =

CartCraft outputs an isolated `@graph` JSON-LD block anchored with `#cartcraft-product` and focuses on merchant policies, live WooCommerce offers, and per-product FAQPage entries. You can toggle Product JSON-LD and FAQPage JSON-LD independently in **WooCommerce > LLMs.txt & AEO**.

= Why does /llms.txt return 404 right after manual FTP upload? =

Go to **WooCommerce > LLMs.txt & AEO** and click **Rebuild /llms.txt Cache & Refresh Rewrite Rules** (or save **Settings > Permalinks** once) so WordPress flushes its rewrite rules.

== Screenshots ==

1. WooCommerce > LLMs.txt & AEO admin settings with live /llms.txt output preview and SKU counter.
2. Per-product FAQPage JSON-LD metabox inside the WooCommerce product editor.
3. Live plain-text /llms.txt catalog rendered at the store root.

== Changelog ==

= 1.0.0 =
* Initial MIT open-core release.
* Added virtual /llms.txt endpoint with WordPress rewrite rule and transient caching.
* Added Product, Offer, MerchantReturnPolicy, and FAQPage JSON-LD emitter on single WooCommerce product pages.
* Added WooCommerce admin settings screen, per-product FAQ metabox, HPOS compatibility declaration, and clean uninstall routine.

== Upgrade Notice ==

= 1.0.0 =
Initial release of CartCraft LLMs.txt & Product AEO for WooCommerce.
