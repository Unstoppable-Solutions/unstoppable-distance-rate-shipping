=== Unstoppable Distance Rate Shipping for WooCommerce ===
Contributors: paramedic192
Tags: woocommerce, shipping, distance, delivery, local-delivery
Requires at least: 6.0
Tested up to: 6.7
Stable tag: 1.2.0
Requires PHP: 7.4
WC requires at least: 7.0
WC tested up to: 9.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Calculate WooCommerce shipping costs based on distance from your store to the customer. Free OSRM routing - no API key required!

== Description ==

**Unstoppable Distance Rate Shipping** calculates shipping costs based on the actual driving distance between your store and your customers. Perfect for local delivery, courier services, and regional shipping.

= Why Choose This Plugin? =

✅ **No API Key Required** - Uses free OSRM (Open Source Routing Machine) by default
✅ **Accurate Distance Calculation** - Real road distances, not straight-line
✅ **Flexible Pricing** - Flat rate, per-mile/km, or tiered pricing
✅ **Built-in Caching** - Fast checkout, minimal API calls
✅ **Easy Setup** - Works out of the box with WooCommerce shipping zones

= Key Features =

* **Free Distance Provider (OSRM)** - No Google API key needed
* **Optional Google Maps Support** - For those who prefer Google's routing
* **Three Pricing Modes:**
  * Flat rate shipping
  * Base cost + per mile/km
  * Tiered distance table
* **Smart Caching** - Geocode and distance results cached for 7 days
* **Distance Limits** - Set minimum and maximum delivery distance
* **Free Shipping Threshold** - Offer free shipping above a cart value
* **Cost Caps** - Set maximum shipping cost
* **Test Tool** - Built-in calculator to verify distances and pricing
* **Debug Logging** - Detailed logs for troubleshooting

= Perfect For =

* Local delivery services
* Restaurant delivery
* Florists and gift shops
* Furniture delivery
* Courier services
* Regional distribution
* Farm-to-table businesses

= How It Works =

1. Install and activate the plugin
2. Add "Unstoppable Distance Rate" shipping method to any shipping zone
3. Configure your store's origin address
4. Set your pricing (flat, per-mile, or tiered)
5. That's it! Shipping costs are calculated automatically at checkout

= External Services =

This plugin connects to the following external services for geocoding and distance calculation:

**OSRM (Open Source Routing Machine)**
* Used for: Calculating driving distances and times
* Website: [https://project-osrm.org/](https://project-osrm.org/)
* Privacy: No personal data is stored; only coordinates are sent
* Terms: [https://github.com/Project-OSRM/osrm-backend/blob/master/LICENSE.TXT](https://github.com/Project-OSRM/osrm-backend/blob/master/LICENSE.TXT)

**Nominatim (OpenStreetMap)**
* Used for: Converting addresses to coordinates (geocoding)
* Website: [https://nominatim.org/](https://nominatim.org/)
* Privacy: [https://wiki.osmfoundation.org/wiki/Privacy_Policy](https://wiki.osmfoundation.org/wiki/Privacy_Policy)
* Terms: [https://operations.osmfoundation.org/policies/nominatim/](https://operations.osmfoundation.org/policies/nominatim/)

**Photon (Komoot)**
* Used for: Geocoding fallback when Nominatim is unavailable
* Website: [https://photon.komoot.io/](https://photon.komoot.io/)
* Data Source: OpenStreetMap
* Terms: [https://www.komoot.com/terms-of-service](https://www.komoot.com/terms-of-service)

**Google Maps (Optional)**
* Used for: Distance calculation and geocoding (if enabled)
* Website: [https://developers.google.com/maps](https://developers.google.com/maps)
* Terms: [https://developers.google.com/maps/terms](https://developers.google.com/maps/terms)
* Privacy: [https://policies.google.com/privacy](https://policies.google.com/privacy)

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/unstoppable-distance-rate-shipping/` or install through WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to WooCommerce → Settings → Shipping
4. Add or edit a shipping zone
5. Add shipping method: "Unstoppable Distance Rate"
6. Configure your origin address and pricing

= Quick Start Guide =

1. **Set Your Origin Address**
   Enter the full address where you ship from (street, city, state, ZIP, country)

2. **Choose Your Provider**
   OSRM is selected by default (free, no API key needed)

3. **Set Your Pricing Mode**
   * Flat Rate: Same price regardless of distance
   * Base + Per Mile: Starting cost plus cost per mile/km
   * Tiered: Different prices for different distance ranges

4. **Test Your Configuration**
   Use the built-in test tool to verify distances and pricing

== Frequently Asked Questions ==

= Do I need a Google API key? =

No! The plugin uses OSRM (Open Source Routing Machine) by default, which is completely free and requires no API key. Google Maps is available as an optional alternative if you prefer.

= How accurate is the distance calculation? =

Very accurate. OSRM calculates actual driving distances using OpenStreetMap road data, not straight-line distances. Results are typically within a few percent of Google Maps.

= Can I use kilometers instead of miles? =

Yes! Choose between miles and kilometers in the shipping method settings.

= How does caching work? =

Geocoding and distance results are cached for 7 days by default. This means repeat customers or similar addresses won't trigger new API calls, keeping your checkout fast.

= Can I set a maximum delivery distance? =

Yes! Set a maximum distance in the shipping method settings. You can either hide the shipping method or show a fallback cost for orders beyond your delivery range.

= Does it work with WooCommerce shipping zones? =

Absolutely! The plugin integrates fully with WooCommerce shipping zones. You can have different distance-based rates for different regions.

= What if the distance calculation fails? =

If OSRM is unavailable, the plugin can optionally fall back to Haversine (straight-line) distance calculation. You can also configure a fallback shipping cost.

= Can I offer free shipping over a certain cart value? =

Yes! Set a free shipping threshold, and orders above that amount will ship free.

== Screenshots ==

1. Shipping method settings - Origin address configuration
2. Pricing mode options
3. Tiered pricing configuration
4. Built-in test tool
5. Cache statistics dashboard
6. Debug logging

== Changelog ==

= 1.2.0 =
* Feature - Pickup vs Delivery toggle: Let customers choose between local pickup (free) and delivery at checkout
* Feature - Delivery Date Picker: Customers can select their preferred delivery date
* Feature - Configurable blocked days (e.g., no Sunday deliveries)
* Feature - Configurable blocked dates (e.g., holidays)
* Feature - Lead time and max advance booking settings
* Feature - Fulfillment method and delivery date saved to order and displayed in admin/emails
* Feature - New "Fulfillment" settings tab in plugin admin

= 1.1.0 =
* Fix - WordPress.org compliance: Removed inline style tags (now using wp_add_inline_style)
* Fix - WordPress.org Guideline 11: Welcome notice now only shows on plugin's own screens
* Fix - License format updated to SPDX identifier (GPL-2.0-or-later)
* Fix - Added "Requires Plugins: woocommerce" header for WordPress.org
* Fix - Contributors field updated to correct WordPress.org username

= 1.0.4 =
* Feature - Added setup wizard for first-time users
* Feature - 5-step tutorial explaining shipping zones and configuration
* Feature - Welcome notice on dashboard with quick-start option
* Helps users understand WooCommerce shipping zones (the #1 confusion point)

= 1.0.3 =
* Feature - Added Photon geocoder as automatic fallback when Nominatim fails
* Fix - Resolves 403 errors from Nominatim on certain hosting environments
* Photon is powered by Komoot and uses OpenStreetMap data (free, no API key)

= 1.0.2 =
* Fix - Improved Nominatim API compliance with proper User-Agent and Referer headers
* Fix - Added admin email to User-Agent for Nominatim identification (per usage policy)
* Fix - Improved OSRM request headers for better reliability

= 1.0.1 =
* Added WooCommerce HPOS (High-Performance Order Storage) compatibility
* Added WooCommerce Cart/Checkout Blocks compatibility

= 1.0.0 =
* Initial release
* OSRM integration (free, no API key)
* Google Maps integration (optional)
* Nominatim geocoding
* Three pricing modes: flat, per-mile, tiered
* Distance limits (min/max)
* Free shipping threshold
* Cost caps
* 7-day caching
* Built-in test tool
* Debug logging
* WooCommerce shipping zones support
* Options Studio integration

== Upgrade Notice ==

= 1.0.0 =
Initial release of Unstoppable Distance Rate Shipping for WooCommerce.

== Additional Information ==

= Support =

For support, please visit [https://unstoppablesolutions.app/support](https://unstoppablesolutions.app/support)

= Getting a Google API Key (Optional) =

If you prefer to use Google Maps instead of OSRM:

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the Distance Matrix API and Geocoding API
4. Create credentials (API key)
5. Restrict the API key to your domain for security
6. Enter the API key in the plugin settings

Note: Google's API has usage costs after the free tier. OSRM is recommended for most users as it's completely free.

= Caching Strategy =

The plugin caches two types of data:

* **Geocode Cache**: Address → Coordinates mappings
* **Distance Cache**: Origin/destination → Distance/time results

Default cache duration is 7 days, configurable in settings. Caching significantly reduces API calls and speeds up checkout.

= Tips for Best Results =

1. **Use complete addresses** - Including street address improves geocoding accuracy
2. **Test your configuration** - Use the built-in test tool before going live
3. **Set appropriate limits** - Define your delivery range with min/max distance
4. **Enable fallbacks** - Configure Haversine fallback for reliability
5. **Monitor logs** - Enable debug mode initially to verify calculations

= Credits =

* OSRM - Open Source Routing Machine
* OpenStreetMap and Nominatim contributors
* WooCommerce by Automattic

== Privacy Policy ==

This plugin processes shipping addresses to calculate distances. Address data is sent to third-party services (OSRM/Nominatim or Google Maps) for geocoding and routing. Results are cached locally in your WordPress database. No personal data is stored by the external services.

For more information, see:
* [OSRM Privacy](https://github.com/Project-OSRM/osrm-backend)
* [OpenStreetMap Privacy Policy](https://wiki.osmfoundation.org/wiki/Privacy_Policy)
* [Google Privacy Policy](https://policies.google.com/privacy) (if using Google Maps)
