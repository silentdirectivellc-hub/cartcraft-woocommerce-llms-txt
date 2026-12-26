# StoreCite for Shopify (Theme App Extension & Liquid Block Kit)

StoreCite is CartCraft's open-core Shopify Online Store 2.0 Theme App Extension and standalone Liquid kit for publishing structured `Product`, `Offer`, `MerchantReturnPolicy`, and `FAQPage` JSON-LD plus an `llmstxt.org`-formatted catalog block.

## Included Files

- `shopify.app.toml` — Shopify CLI app manifest with least-privilege scopes (`read_products,read_content`), App Proxy `/apps/llms`, and mandatory GDPR compliance webhooks (`customers/data_request`, `customers/redact`, `shop/redact`).
- `extensions/storecite-aeo/shopify.extension.toml` — Online Store 2.0 `theme` extension manifest (zero legacy ScriptTag API).
- `extensions/storecite-aeo/blocks/product-aeo-jsonld.liquid` — Theme App Embed injecting escaped `Product`, `Offer`, `MerchantReturnPolicy`, and `FAQPage` JSON-LD on product pages.
- `extensions/storecite-aeo/blocks/llms-catalog-page.liquid` — App Block rendering an `llmstxt.org` product index (up to 50 SKUs on Free tier) directly on a Shopify page (`/pages/llms-txt`).
- `snippets/storecite-llms-snippet.liquid` — Standalone 1-file Liquid snippet for merchants who want instant copy-paste installation without deploying an app.

## Option A: Instant 1-File Liquid Snippet (No CLI Needed)

1. Open **Shopify Admin -> Online Store -> Themes -> Edit code**.
2. Under **Snippets**, click **Add a new snippet** and name it `storecite-llms-snippet.liquid`.
3. Paste the contents of `snippets/storecite-llms-snippet.liquid` and save.
4. In `layout/theme.liquid`, add `{% render 'storecite-llms-snippet' %}` immediately before `</head>`.

## Option B: Deploy as a Shopify App Store Theme App Extension

```bash
shopify app config link
shopify app dev
shopify app deploy
```

See `../WORDPRESS_SHOPIFY_SUBMISSION_KIT.md` for the complete Shopify App Store 0%-revenue-share-to-$1M registration and submission checklist.

## Disclosure

StoreCite by CartCraft Plugins is independent open-source software (MIT) and is not affiliated with, endorsed by, or sponsored by Shopify Inc.
