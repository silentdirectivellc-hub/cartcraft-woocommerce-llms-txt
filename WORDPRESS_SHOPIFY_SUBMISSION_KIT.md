# WordPress.org Plugin Directory & Shopify App Store Submission Kit

> **Product:** CartCraft LLMs.txt & Product AEO (WooCommerce) + StoreCite (Shopify)
> **Version:** `1.0.0` | **License:** MIT Open-Core | **Monetization:** Free up to 50 SKUs -> `$49/yr` Pro via Paddle MoR

---

## Part 1: WordPress.org Plugin Directory Submission (Free `$0` Listing)

### 1.1 Pre-Flight Verification (Already Automated in `build_cartcraft.py --self-test`)

Run locally or on OVH before uploading:

```bash
python3 tools/bm14_cartcraft/build_cartcraft.py --build --self-test
```

Confirm all items pass:
- Deliverable archive: `data/bm14_cartcraft/cartcraft-llms-aeo-v1.0.0.zip` (extracts cleanly to `cartcraft-llms-aeo/`)
- Plugin Check (PCP) readiness:
  - Direct file access guard (`if ( ! defined( 'ABSPATH' ) ) { exit; }`) in every PHP file
  - Strict nonces (`wp_nonce_field`, `check_admin_referer`, `wp_verify_nonce`) + `current_user_can()` on every admin action/metabox
  - Output escaping (`esc_html`, `esc_url`, `esc_attr`, `esc_textarea`, `wp_kses`) and input sanitization (`sanitize_text_field`, `sanitize_textarea_field`, `esc_url_raw`, `absint`)
  - Zero outbound HTTP calls, zero third-party telemetry, zero obfuscation
  - WooCommerce HPOS compatibility declared (`custom_order_tables`)
  - MIT license (explicitly GPLv2-compatible under WordPress.org Guideline 1)
  - `readme.txt` short description <= 150 chars, `Tags:` <= 5 tags, `Stable tag:` == `Version: 1.0.0`

### 1.2 Submit to WordPress.org Review Queue

1. Validate `tools/bm14_cartcraft/wp-plugin/cartcraft-llms-aeo/readme.txt` at `https://wordpress.org/plugins/developers/readme-validator/`.
2. Sign in to your WordPress.org account (`cartcraftplugins`) and open `https://wordpress.org/plugins/developers/add/`.
3. Upload `data/bm14_cartcraft/cartcraft-llms-aeo-v1.0.0.zip` and confirm all checkboxes (GPLv2-compatible MIT license, no tracking, valid readme).
4. Once approved (WordPress.org emails your assigned SVN URL, e.g. `https://plugins.svn.wordpress.org/cartcraft-llms-aeo/`), push `trunk` and tag `1.0.0`:

```bash
svn co https://plugins.svn.wordpress.org/cartcraft-llms-aeo/ wp-svn-cartcraft
cp -R tools/bm14_cartcraft/wp-plugin/cartcraft-llms-aeo/* wp-svn-cartcraft/trunk/
# Optional Directory artwork in assets/:
#   assets/icon-256x256.png
#   assets/banner-1544x500.png
#   assets/screenshot-1.png
cd wp-svn-cartcraft
svn add --force trunk/*
svn cp trunk tags/1.0.0
svn ci -m "Release 1.0.0: CartCraft LLMs.txt & Product AEO for WooCommerce"
```

### 1.3 WordPress.org Directory Assets Spec

| Asset | Exact Filename | Dimensions | Format |
| :--- | :--- | :--- | :--- |
| Plugin Icon | `assets/icon-256x256.png` | `256 x 256` px | PNG |
| High-DPI Banner | `assets/banner-1544x500.png` | `1544 x 500` px | PNG |
| Standard Banner | `assets/banner-772x250.png` | `772 x 250` px | PNG |
| Screenshot 1 | `assets/screenshot-1.png` | `1280 x 800` px | PNG (Settings + live `/llms.txt` preview) |
| Screenshot 2 | `assets/screenshot-2.png` | `1280 x 800` px | PNG (Per-product FAQ metabox) |

---

## Part 2: Shopify App Store Submission (`0%` Revenue Share up to `$1M` Annual Revenue)

### 2.1 Revenue Share Plan (`0%` Fee on First `$1,000,000` USD/yr)

Shopify's App Store revenue share plan charges **0% commission on the first $1,000,000 USD in annual gross app revenue** (15% only on revenue above $1M/yr, resetting annually) once you register for the 0% revenue share plan inside the Shopify Partner Dashboard (note: Shopify requires a one-time $19 registration fee when enrolling a Partner organization in the 0% revenue share plan — wait until first organic merchant demand / Mercury cash is available before paying the $19 fee; meanwhile, the open-source Liquid snippet and Theme App Extension code distribute at `$0.00`).

### 2.2 Technical Requirements Already Built Into `tools/bm14_cartcraft/shopify-storecite/`

- **Online Store 2.0 Theme App Extension (`type = "theme"`):** Uses App Embeds (`target: "head"`) and App Blocks (`target: "section"`) — zero deprecated ScriptTag API or manual `theme.liquid` mutation.
- **Least-Privilege OAuth Scopes:** Requests only `read_products,read_content` (no customer PII scopes).
- **Mandatory GDPR Compliance Webhooks:** Configured in `shopify.app.toml` for `customers/data_request`, `customers/redact`, and `shop/redact` (required by automated Shopify App Store review checks).
- **Safe Liquid Escaping:** Every JSON-LD property uses Shopify's `| json` filter; HTML output uses `| escape`.
- **App Proxy Configured:** `[app_proxy]` maps `/apps/llms` cleanly for merchants wanting an edge-cached `/apps/llms` endpoint in addition to `/pages/llms-txt`.

### 2.3 Exact CLI Deployment & Review Steps

```bash
cd tools/bm14_cartcraft/shopify-storecite
# 1. Link to your Shopify Partner app record
shopify app config link
# 2. Test on a free Shopify Partner development store
shopify app dev
# 3. Deploy the immutable Theme App Extension release
shopify app deploy
```

Then inside **Shopify Partner Dashboard -> Apps -> StoreCite -> Distribution -> Shopify App Store**:
1. Enable **Shopify Managed Pricing** (Free up to 50 SKUs / Pro `$4.99/mo` or `$49/yr` annual plan — keeps all Shopify App Store billing natively compliant with Shopify Billing API rules).
2. Complete the **App Listing**:
   - App icon: `1200 x 1200` px PNG
   - Feature media / screenshots: `1600 x 900` px PNG showing the Theme Editor App Embed toggle, live `/pages/llms-txt` preview, and Google Rich Results / Schema Validator output
   - Demo screencast (<= 2 minutes) showing install -> toggle App Embed -> inspect Product + FAQPage JSON-LD -> uninstall cleanly leaving zero theme residue
3. Verify the automated review checklist (HTTPS TLS, HMAC webhook verification on compliance endpoints, clean OAuth install on dev store, App Bridge embedded session token).
4. Click **Submit app for review**.

---

## Part 3: Paddle Merchant of Record (`$49/yr` Pro WooCommerce Plan)

For standalone WooCommerce Pro licenses (`$49/yr`):
1. Configure a Paddle Catalog Product (`CartCraft Pro — Annual`, `$49.00 USD / year`, Paddle handles global VAT/GST/sales tax as Merchant of Record).
2. On `transaction.completed` webhook, generate a signed offline license key matching the plugin's deterministic validator (`CC-PRO-XXXX-XXXX-XXXX`, 4-hex SHA-256 suffix) and email it to the buyer — preserving the plugin's **zero phone-home / zero external tracking** guarantee.

---

## Independence & Regulatory Disclosure

CartCraft Plugins (Silent Directive LLC) is an independent developer. WordPress and WooCommerce are trademarks of Automattic Inc. / WordPress Foundation. Shopify is a trademark of Shopify Inc. Paddle is a trademark of Paddle.com Market Limited. No affiliation or endorsement is implied.
