# Trivio

Source code for [triviobd.com](https://triviobd.com), a WordPress + WooCommerce store.

## Structure

```
plugins/trivio-core/      Site plugin (install in wp-content/plugins/)
  trivio-core.php         Plugin bootstrap
  includes/seo.php        Titles, meta descriptions, canonical, Open Graph, JSON-LD,
                          robots rules, sitemap clean-up, favicon tags, llms.txt,
                          IndexNow pings, [trivio_blog] shortcode, footer blog link
  includes/speed.php      Inline minified theme CSS, WebP image sizes
  includes/cod-fallback.php  Keeps cash on delivery for pre-order carts until
                          bKash/Nagad numbers are set

themes/trivio/            Hand-coded theme (install in wp-content/themes/)

server/htaccess-cache.txt Cache headers block placed at the top of the site's .htaccess
```

## Deploy

1. Zip the `plugins/trivio-core` folder (the zip must contain the `trivio-core/` folder).
2. WordPress: Plugins > Add New Plugin > Upload Plugin > choose the zip > Replace current with uploaded.
3. For theme changes, zip `themes/trivio` and upload via Appearance > Themes > Add New > Upload.

After deploying, purge the Hostinger CDN cache (hPanel > Performance > CDN).

## Rules for this site

- Every customer-facing text is in English.
- Never mention product sourcing or country of origin anywhere on the site.
- No page builders: theme templates and plugin code only.
