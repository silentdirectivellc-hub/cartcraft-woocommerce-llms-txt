# CartCraft LLMs.txt & Product AEO (WooCommerce + Shopify)

Open-core MIT ecommerce discovery kit that generates a live `/llms.txt` product catalog index and enriched `Product`, `Offer`, `MerchantReturnPolicy`, and `FAQPage` JSON-LD schema for **WooCommerce** and **Shopify Online Store 2.0**.

- **Live Storefront & Interactive `/llms.txt` Generator:** https://bm14-cartcraft.pages.dev/
- **Direct WooCommerce Plugin ZIP (`v1.0.0`):** https://bm14-cartcraft.pages.dev/downloads/cartcraft-llms-aeo-v1.0.0.zip
- **License:** MIT Open-Core (Free up to 50 SKUs; optional `$49/yr` Pro via Paddle MoR for unlimited SKUs, scheduled Auto-Sync, and multi-currency metadata)

---

## What Is Inside This Repository

```text
cartcraft-woocommerce-llms-txt/
├── wp-plugin/
│   └── cartcraft-llms-aeo/              # Installable WordPress / WooCommerce plugin
│       ├── cartcraft-llms-aeo.php       # Plugin bootstrap, HPOS declaration, rewrite hooks
│       ├── readme.txt                   # WordPress.org Plugin Directory compliant readme
│       ├── uninstall.php                # Clean option & transient cleanup
│       ├── LICENSE                      # MIT License
│       └── includes/
│           ├── class-cartcraft-llms-generator.php   # Live /llms.txt endpoint + auto cache flush
│           ├── class-cartcraft-schema-emitter.php   # Product, Offer & FAQPage JSON-LD emitter
│           └── class-cartcraft-admin.php            # Settings page, nonces & per-product FAQ box
├── shopify-storecite/                   # Shopify StoreCite Online Store 2.0 Theme App Extension
│   ├── shopify.app.toml                 # Scopes, App Proxy & GDPR compliance webhooks
│   ├── extensions/storecite-aeo/
│   │   ├── shopify.extension.toml
│   │   ├── blocks/product-aeo-jsonld.liquid
│   │   ├── blocks/llms-catalog-page.liquid
│   │   └── locales/en.default.json
│   └── snippets/storecite-llms-snippet.liquid       # 1-file copy-paste Liquid snippet
└── WORDPRESS_SHOPIFY_SUBMISSION_KIT.md  # WordPress.org SVN + Shopify 0%-to-$1M guide
```

---

## WooCommerce Quick Start

1. Download `cartcraft-llms-aeo-v1.0.0.zip` from [bm14-cartcraft.pages.dev](https://bm14-cartcraft.pages.dev/) or zip `wp-plugin/cartcraft-llms-aeo/`.
2. In WordPress Admin, open **Plugins -> Add New -> Upload Plugin**, upload the ZIP, and activate.
3. Open **WooCommerce -> LLMs.txt & AEO**, enter your store summary and shipping/return policies, and click **Save Settings**.
4. Visit `https://yourstore.com/llms.txt` to inspect the live plain-text catalog index and inspect any product page `<head>` for `@graph` `Product`, `Offer`, and `FAQPage` JSON-LD.

### Security & Architecture Highlights

- **Zero External Tracking:** Makes zero outbound HTTP requests (`wp_remote_*` is never called) and loads zero third-party scripts.
- **WordPress Security Standards:** Direct `ABSPATH` guards in every PHP file, explicit `wp_nonce_field` / `check_admin_referer` / `wp_verify_nonce`, capability checks (`manage_woocommerce` / `edit_post`), and strict escaping (`esc_html`, `esc_url`, `esc_attr`, `esc_textarea`, `wp_kses`).
- **WooCommerce HPOS Ready:** Declares `custom_order_tables` compatibility for WooCommerce 7.5–9.5+.
- **Automatic Cache Invalidation:** Clears the `/llms.txt` transient automatically on product create, update, stock change, or trash events.

---

## Shopify Quick Start (`StoreCite`)

### Option 1: 1-File Liquid Snippet (`$0` hosting)

1. Copy `shopify-storecite/snippets/storecite-llms-snippet.liquid` into your Shopify theme's `snippets/` directory.
2. Add `{% render 'storecite-llms-snippet' %}` before `</head>` in `layout/theme.liquid`.

### Option 2: Online Store 2.0 Theme App Extension

```bash
cd shopify-storecite
shopify app config link
shopify app dev
shopify app deploy
```

---

## Free vs. Pro

| Capability | Free (MIT Open-Core) | Pro (`$49/yr` Paddle MoR) |
| :--- | :--- | :--- |
| Live `/llms.txt` catalog endpoint | Up to 50 SKUs | Unlimited SKUs |
| `Product`, `Offer` & `MerchantReturnPolicy` JSON-LD | Included | Included |
| Per-product + store-wide `FAQPage` JSON-LD | Included | Included |
| Automatic cache invalidation on SKU updates | Included | Included + scheduled Auto-Sync |
| Multi-currency Offer metadata | Store base currency | Multiple ISO 4217 currencies |
| External tracking / phone-home requests | Zero | Zero (offline signed license key) |

---

## Disclosure

CartCraft Plugins (Silent Directive LLC) is an independent open-source publisher and is not affiliated with, endorsed by, or sponsored by Automattic Inc., WooCommerce, Shopify Inc., OpenAI, or Perplexity AI.
