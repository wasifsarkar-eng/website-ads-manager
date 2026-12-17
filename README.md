# Website Ads Manager

Install the plugin, activate WooCommerce, then create placements, prices and plans under **Ads Manager**.

Customer flow:

1. Add `[wam_package_builder]` or `[wam_ad_plans]` to a sales page.
2. Customers choose placement, quantity, duration or plan, then pay through WooCommerce.
3. After payment, their package creates available ad slots.
4. Add `[wam_advertiser_dashboard]` to the customer dashboard page so customers can upload banner ads.
5. If moderation is enabled, approve ads under **Ads Manager > Customer Ads** before they display.

Ad display:

- Manual shortcode: `[website_ads placement="sidebar" limit="3"]`
- PHP helper: `website_ads_manager_render_ads( array( 'placement' => 'sidebar' ) );`
- Automatic placement: edit a placement and choose before content, after content, after paragraph number or after the first image.

The plugin stores local aggregated impressions and clicks only. It does not store visitor IP addresses, cookies, user agents or visitor profiles.
