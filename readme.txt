=== Bynefit Connect ===
Contributors:      bynefit
Tags:              bynefit, tickets, support, shortcodes, integration
Requires at least: 6.1
Tested up to:      6.6
Requires PHP:      7.4
Stable tag:        0.33.1
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Bring your Bynefit team into WordPress — answer support tickets, drop in live forms, events, and donate cards, and let Bynefit auto-update the plugin for you.

== Description ==

Hook this site up to your Bynefit team. One key, and Bynefit shows up where you already are.

Here's what lights up the moment you save the key:

* **Your support tickets, in wp-admin.** Open Settings → Bynefit Tickets. See every open thread, read the full conversation, reply in place, mark resolved with a closing note, or open a brand new ticket — no bouncing to bynefit.com.
* **Bynefit features inside posts.** Drop a single shortcode and a Bynefit form, events list, donate card, modal, confirm, toast, or floating widget renders live from your team's data. The runtime only loads on pages that actually use one.
* **Daily usage reports.** Bytes and version strings, that's it — no user data, no post content, no visitor info ever leaves your site.
* **Auto-updates from Bynefit.** New version drops on Bynefit, WordPress sees it on **Plugins → Updates**. No swapping zips, no FTP.

This plugin does **not** change your content, modify permalinks, or override any other plugin. The shortcodes are inert until you place them in a post or page.

Connect your site once, and the rest of Bynefit quietly follows you into WordPress.

== Shortcodes ==

= [bynli-form] =

A Bynefit form, in one line.

`[bynli-form id="frm_abc123"]`

Optional:

* `style="default"` — `default`, `bootstrap`, or `bare`
* `success="Thanks — we'll be in touch."` — message shown after submit
* `success_mode="toast"` — `toast`, `replace`, or `hide`

= [bynli-events] =

Live upcoming events from your team. Pulls from Bynefit the moment the page renders.

`[bynli-events team="your-team" limit="5" style="cards"]`

* `style` — `cards` (default), `list`, or `bare`
* `scope` — `upcoming` (default) or `past`
* `limit` — 1 to 50

= [bynli-donate] =

A donation card with preset amounts + a custom amount input. Routes straight to Bynefit's existing donation flow.

`[bynli-donate team="your-team" amounts="10,25,50,100" default_amount="25" cause="general"]`

* `style` — `card` (default) or `button`
* `cause_label` — friendly label shown to donors
* `modal="1"` — open the donation form in an iframe modal instead of navigating

= [bynli-modal] =

Click-to-open modal.

`[bynli-modal label="Read more" title="Welcome" body="Thanks for stopping by."]`

* `confirm`, `cancel` — button labels
* `href` — where to go when the user confirms

= [bynli-confirm] =

Confirm-before-navigate.

`[bynli-confirm label="Sign out" message="Sign out now?" yes="Sign out" href="/logout" danger="1"]`

= [bynli-toast] =

A toast notification.

`[bynli-toast message="Welcome back!" kind="success"]`
`[bynli-toast message="Heads up" kind="warning" on="click" label="Show note"]`

Kinds: `info`, `success`, `error`, `warning`.

= [bynli-widget] =

The Bynefit widget. The key is optional: a connected site stores its own browser key and uses it when the shortcode has none. A key you set in the shortcode (starts with `bapi_pk_`) still wins. On a site that is not connected, with no key, the shortcode renders nothing and administrators see a short notice.

`[bynli-widget]`

Optional: `mode` (`float`, `inline`, `resources`), `position`, `target`, `accent`, `theme`, `locale`, `category`, `limit`. The old `team` and `label` attributes are still accepted and ignored.

== Installation ==

1. Upload `bynli-connect.zip` via **Plugins → Add New → Upload**, or copy the folder into `wp-content/plugins/`.
2. Activate the plugin.
3. In your Bynefit dashboard, open `/dash/sites/host-keys`, pick this site, and click **Generate key**. Copy the plaintext key once — Bynefit won't show it again.
4. WordPress: **Settings → Bynefit Connect**. Paste the key. Save.
5. Click **Send heartbeat** to confirm Bynefit is hearing you.
6. Now you're connected. Add a shortcode to any post — or hop over to **Settings → Bynefit Tickets** if you have open support threads.

== Frequently Asked Questions ==

= Does this send any personal data? =

**Site reporting: no.** The daily report sends byte counts, request counts, and version strings. No user data, no post content, and no visitor information leaves your site. **Badge status: your site address only.** About every six hours the plugin asks Bynefit whether this site is hosted by Bynefit so it knows whether to show the badge; that request carries your site address plus the plugin and WordPress version numbers, and nothing about your visitors. While the badge is showing, each visitor's browser also loads one small stylesheet and one small image from bynefit.com, the same way it would load any externally hosted file.

**Bynefit payments: only for orders paid through Bynefit.** If you enable the "Pay with Bynefit" payment method and a shopper chooses it at checkout, that order's details are sent to bynefit.com so the payment can be completed: the buyer's name, email address and phone number, the billing and shipping addresses, and the order's items, quantities, totals and SKUs. This is what lets the Bynefit payment page show the shopper your store and their own order, and pre-fills PayPal so they aren't retyping what you already have.

Nothing is sent for shoppers who browse your site, for orders paid by any other method, or for orders where the Bynefit method was never selected. If you don't enable the Bynefit payment method, no customer data is sent at all.

When you take payments through Bynefit, Bynefit processes that customer data on your behalf — you remain the data controller for your customers.

= What if my API key is compromised? =

Revoke it from `/dash/sites/host-keys` on Bynefit. Generate a new key, paste it in **Settings → Bynefit Connect**, save. The old key stops working the instant Bynefit marks it revoked.

= Does the Bynefit runtime load on every page? =

No. The `bynli.js` loader only enqueues on pages that actually use a Bynefit shortcode. Empty pages stay untouched.

= Can I reply to tickets from WordPress, or do I still need to go to bynefit.com? =

You can do both. Replies, resolves, and new tickets all work from WordPress — and they're attributed to the WordPress user who clicked send, so Bynefit staff see who answered and can email that person back. The full ticket history (attachments, payment refs, transaction-tied tickets) still lives on bynefit.com when you need the long view.

= How do updates work? =

The plugin polls Bynefit every 12 hours for a version manifest. When a new version is available, WordPress shows it on **Plugins → Updates** like any other plugin. Hit **Update now** — that's it. No WordPress.org account, no FTP, no zip-swapping.

= Can I disconnect a site without revoking the key? =

Yes. **Settings → Bynefit Connect → Disconnect** clears the saved key from this install. Bynefit's server-side key stays valid — visit `/dash/sites/host-keys` to revoke it there if you also want to kill it server-side.

= Where do I get support for the plugin itself? =

Open a ticket from **Settings → Bynefit Tickets → Open new ticket**. It lands in front of Bynefit support the same moment it's filed.

== Upgrade Notice ==

= 0.33.1 =
Widget snippets that point at the old bynli.com address now load from bynefit.com, and donate buttons work on sites with no Bynefit-hosted site. A Bynefit widget shortcode no longer needs a key written in it.

= 0.33.0 =
Widget snippets you pasted into pages, including ones with a retired key, now work again, and your site is added to your Bynefit allowed sites for you. Settings, Bynefit Connect shows the widget key. Reload a page once after updating.

= 0.32.0 =
A `[bynli-widget]` that has no browser key in its shortcode now gets one from Bynefit automatically, so widgets keep working after the update. The first page view after updating may still show no widget; reload once.

= 0.31.0 =
Adds a Hero block and a support form that sends once. A call-to-action with over two buttons is now refused at publish, not trimmed. From 0.27.0 or earlier you also get 0.28.0 to 0.30.0, including [bynli-widget], which now needs a browser key.

= 0.23.1 =
Cosmetic only — the Bynefit mark replaces a stand-in glyph in the admin topbar, on the Coming soon holding page, and in the client portal. Nothing about how your site publishes or behaves changes. Coming from 0.22.x? 0.23.0 is in this update too, and it can refuse a layout that publishes today — most often a block spanning more columns than its section has. Open View version details for the full list.

= 0.23.0 =
Some designs that publish today will be refused after this update. Publishing now checks icon size, alignment, embed ratio, events limit, overlay opacity, gallery gap, gallery columns and block position, and refuses values it used to accept and then quietly change. Most likely to affect you: a block set to span more columns than its section has. Nothing already published changes — you will see this the next time you save that page.

== Changelog ==

= 0.33.1 =
* **Fixed:** A Bynefit widget script pasted into a page or widget that still loads from the old bynli.com address now loads from bynefit.com. Only Bynefit widget scripts are changed (#315)
* **Fixed:** A `[bynli-donate]` button no longer shows a not-found page for an organization with no Bynefit-hosted site. It now passes this site's stored browser key (#316)
* **Improved:** The widget shortcode text and picker now say the key is optional once the site has its own stored key (#316)

= 0.33.0 =
* **Fixed:** A Bynefit widget snippet pasted into a page, an HTML or Custom HTML block, a text widget or Elementor, that still uses a retired widget key now uses the key Bynefit made for your site, so it loads again. Only Bynefit widget scripts are changed. Sites not yet connected to Bynefit still need to connect first (#313)
* **Fixed:** Your site's address is added to your Bynefit allowed sites when its widget key is made, since a widget only loads on allowed sites. A site that updated from 0.32.0 asks once more so its address is added (#313)
* **Added:** Settings, Bynefit Connect has a Widget browser key card with the key, a Copy button, a Create a new key link, and a note if the site's address could not be added (#313)

= 0.32.0 =
* **Fixed:** `[bynli-widget]` shortcodes written before 0.30.0 have no browser key and stopped showing. The plugin now asks Bynefit for a key for your site, stores it, and uses it when a shortcode has none. A key you put in the shortcode still wins. Cached pages are cleared when the key arrives on WP Rocket, LiteSpeed, W3 Total Cache and WP Super Cache; on other caches, clear the cache once. Sites not yet connected to Bynefit still need to connect first (#310)
* **Improved:** For administrators, the widget notice now says when a key is being created and offers a Create a new browser key link (#310)
* **Improved:** Disconnecting now removes the stored browser key, and deleting the plugin also removes it and the saved beacon key (#310)

= 0.31.0 =
* **Includes everything from 0.28.0, 0.29.0 and 0.30.0.** Those versions were not sent to sites as updates of their own, so if your site is on 0.27.0 or earlier, this one update brings you all of them. Their entries are below. One of them changes how an existing shortcode works: `[bynli-widget]` now needs a browser key (see 0.30.0).
* **Added:** A Bynefit Hero block for pages published from Bynefit Sites: a heading with an optional eyebrow line, supporting text and up to two buttons, over an optional background image or video. Text stays readable over the picture.
* **Improved:** The Bynefit Connect screens in your dashboard are easier on the eye and on touch screens. On phones, tablets and touch screens, buttons, checkboxes and links are at least 44px tall, and a site that has just connected gets a short welcome with the next step.
* **Fixed:** Support tickets send one at a time, from the client portal and from Open new ticket in your dashboard. Clicking Send twice no longer opens two tickets: a second click while the first is still sending is asked to wait, and the same message sent again within a minute is treated as already sent. A send that hangs now stops with a message instead of waiting forever.
* **Improved:** Safer error messages. When a support ticket cannot be sent, the message tells you what to do next and no longer shows technical detail.
* **Changed:** A call-to-action block with more than two buttons, or a button style other than primary or secondary, is now refused when you publish from Bynefit, instead of being quietly trimmed to two buttons or switched to a different style. Nothing already published changes; you will see it the next time you save that page.
* **Improved:** Leftover records of products you removed in Bynefit are now cleared away once a day, and removed when you delete the plugin.

= 0.30.0 =
* **Fixed:** The `[bynli-widget]` shortcode now loads Bynefit's current widget and takes a browser key, `[bynli-widget key="bapi_pk_..."]`. The old script it pointed at needed a key the shortcode never sent, so the widget did not appear. Create a browser key in Bynefit under Dashboard > Embeds. Without one the shortcode renders nothing, and administrators see a short notice. New options: `mode`, `target`, `accent`, `theme`, `locale`, `category`, `limit`; `team` and `label` are ignored.

= 0.29.0 =
* **Improved:** When a product is archived or deleted in Bynefit, its page on your site now goes offline instead of staying up with an "unavailable" notice. The page is set to draft, so it can come back if the product is restored.

= 0.28.0 =
* **Improved:** Web analytics now reports through Bynefit's first-party analytics when your site is connected — the same engine Bynefit runs on its own pages, so you get page views, time on page, scroll depth and your marked actions in one place, viewable in your Bynefit dashboard. It connects automatically in the background once Web analytics is on; until it does, the lighter page-view counter keeps working, so there is nothing to switch. Same privacy: no cookies, no personal data, and Do Not Track and Global Privacy Control are honoured. Mark actions the same way — `data-beacon="your-id"`, `data-beacon-action="name"`, `data-beacon-form="id"`.

= 0.27.0 =
* **Added:** Action tracking. With Web analytics on, you can now count clicks on your calls to action, not just page views. Mark any button or link with `data-beacon="your-id"` (or `data-beacon-action="name"` with an optional `data-beacon-target`, or `data-beacon-form="id"` on a form) and Bynefit counts it for your site, alongside the page views. Still anonymous — no cookies, no personal data — and it honours Do Not Track and Global Privacy Control. Your busiest actions show up next to your top pages in Bynefit.

= 0.26.0 =
* **Added:** Web analytics. Turn it on in Settings, Bynefit Connect, Connection and this site counts page views in Bynefit for your team-site slug. Each page sends one anonymous view (the page path) — no cookies and no personal data. It stays off until you switch it on, and it honours Do Not Track and Global Privacy Control so visitors who ask not to be counted are not.

= 0.25.0 =
* **Added:** If your site has WooCommerce, products you add, edit, trash or restock in your store, and orders your customers place, now appear in your Bynefit Space. Orders show who bought what, how they paid, where it ships and where the order stands, so each order sends the customer's name, email address, phone number, billing and shipping addresses, order note and the payment transaction id to your Bynefit Space. Products removed from your store are archived in Bynefit, never deleted there. Changes are sent a few seconds after you save, and retried if Bynefit cannot be reached.
* **Added:** A Store sync card in Settings, Bynefit Connect, Connection turns this on or off and has a Sync all products now button that sends your whole catalog and recent orders. It is on by default for sites hosted by Bynefit, which show a one-time notice in WordPress admin and in the card, and off for other sites until you turn it on. If a sync cannot finish, the card says so.
* **Changed:** Products Bynefit sends to your store are not echoed back as new products.

= 0.24.0 =
* **Added:** If your site has WooCommerce, products from your Bynefit Space can now be sent to your store. Bynefit creates, updates and unpublishes them for you, including photos, options, prices and stock. Nothing to set up beyond keeping Bynefit Connect and WooCommerce active. Products stay linked to the Bynefit copy, so a later edit updates the same store product instead of adding a new one.
* **Added:** Sites hosted by Bynefit now show the small "Powered by Bynefit" badge in the corner, the same one Bynefit-built sites already show. It stays out of the way on admin screens and on preview and editor screens. Sites on their own domain do not show it, as before. There is nothing to set up. If the site's owner is a Bynefit partner, the badge links to that partner's page instead of the general one. The plugin checks the badge status about every six hours, sending your site address and version numbers, never visitor data. While the badge is showing, visitors' browsers load two small files from bynefit.com.

= 0.23.3 =
* **Fixed:** On a site with its own domain, parts of the site could still load their files (plugin scripts, theme styles, uploaded images, icon fonts) from the original Bynefit address instead of your domain. Browsers refuse some of those cross-address files, which broke the Elementor editor and could leave icons missing. The files your site builds now load from your own domain. Images already saved inside your pages are not changed. Nothing to change on your side, and sites without their own domain are unaffected.

= 0.23.2 =
* **Fixed:** The Bynefit payment option could disappear from the block-based Cart/Checkout. The block checkout decides which payment methods to show before WooCommerce finishes loading its gateways, and the old check tried to look up the live gateway at that moment and came back empty. It now reads the saved on/off setting directly, so Bynefit shows whenever it is enabled and connected — on both the block checkout and the classic checkout.
* **Added:** Declared compatibility with WooCommerce's High-Performance Order Storage (HPOS). The plugin already reads and writes orders through WooCommerce's order API, so this clears the "incompatible plugin" notice and keeps order sync working on HPOS stores.

= 0.23.1 =
* **Changed:** The Bynefit mark now appears in place of the stand-in glyph it shipped with — in the admin topbar, on the Coming soon page your visitors see, and in the client portal. In the admin the type-set "Bynefit" wordmark beside it is gone and the mark stands on its own; "Connect" stays, because that is the product name rather than the wordmark. The client portal keeps its wordmark, which carries your site name rather than ours.
* **Fixed:** The mark on the Coming soon page was being drawn from a 28px image in a 56px space, so it rendered soft on a standard screen. It now uses the larger asset.
* No change to how your site publishes or behaves. Safe to update from 0.23.0 with nothing to check afterwards.

= 0.23.0 =
* **Please read before updating — some designs that publish today will be refused after this update.** Publishing from the Bynefit app checks your layout values before it saves, and this release adds several checks that were missing. Each one refuses a value that used to save and then render as something other than what you asked for. Publishing will now tell you, rather than quietly changing it, if your design uses:
    * an **icon size** outside 8–96, or with a fraction in it;
    * an **alignment** other than `start` or `center` on a quote, stat or call-to-action;
    * an **embed ratio** other than `16-9`, `4-3`, `1-1` or `21-9`;
    * an **events limit** or an **overlay opacity** that is not a whole number;
    * a **gallery gap** that is not one of our spacing tokens;
    * a **gallery column count** outside the range we support — that check existed but had never run, so these published clean until now;
    * a **block position** — column, span, row or order — that does not fit the section it sits in, has a fraction in it, is not written as a set of breakpoints, or names a breakpoint or property we do not recognise. The last two used to be thrown away without a word, so the block landed in the default position and nothing said why; a fraction was quietly rounded down, like a position that does not fit.
* **Of those, block position is the one most likely to affect you.** A block set to span 12 columns inside a 4-column layout renders full-width today, because we quietly shrink the span to fit; from this release it is refused instead. Nothing already published changes — you will see this the next time you save that page.
* **Fixed — gallery columns were ignored and quietly changed.** The check meant to catch an out-of-range column count on a gallery had never run, so a gallery asking for more columns than we support saved cleanly and then rendered with a different number than you chose.
* **Fixed — the Updates panel could show a green "Up to date" it had not earned.** With no version reading to compare against, the panel, the sidebar and the overview tile all reported everything was current. Clicking **Refresh this readout** was the quickest way to reach that state, because it cleared the reading without taking a new one. It now takes the reading, every one of those places says plainly when there isn't one or when the check failed, and a refresh that could not reach us says so instead of showing a green tick.
* **Fixed — the sidebar, the overview tile and the activity log all claimed "Up to date" on a Bynefit-hosted site with an update pending.** They were reporting whether there was anything for you to do rather than whether an update existed, and on a Bynefit-hosted site those are different questions. All three now read "Update queued", which is what the Updates panel has always said.
* **Fixed — the Updates panel said the same thing three times** and, on a Bynefit-hosted site, showed an error next to a claim that everything was fine.
* **Fixed — a pending update was flagged as a problem on a site that had simply not checked in recently.** The check-in time was being folded into the version verdict, so a queued update showed as an amber warning here and as an ordinary pending update everywhere else on the page. The two are now separate lines: what the version is, and when the site last checked in.
* **Fixed — accordion headings and short buttons were too small to tap reliably** on a theme that scales its text down. Both now meet the 44px minimum whatever the theme does.
* **Faster pages:** the stylesheet published sites load is 15% smaller. It was carrying developer commentary that every visitor downloaded.
* **Fixed:** the plugin's own help link pointed at a page that only redirected; it now goes straight to the guide.
* **Security:** when the plugin cannot verify the checksum of one of its own updates it now records that it skipped the check — including the case that used to pass silently — and that record cannot be tampered with by the value that caused it.

= 0.22.1 =
* **New — App editing:** Settings → Bynefit Connect → Connection now shows an **App editing** card. Turning it on lets you design this site from the Bynefit app, and while it is on Bynefit can change this site's pages and design on your behalf. On a site you host yourself it is **off until an administrator turns it on**, nothing on your site changes until someone does, and the same card turns it back off at any time. On a site **Bynefit hosts for you** it is on by design — that is part of the hosting rather than something new, and the card now says so on the screen. We are calling this out rather than listing it as a feature because it grants us write access to your site: you should know the control appeared even if you never use it.
* **Fixed:** Logo strips no longer stack down the page on phones. A row of twelve marks took up 736px of scrolling and now takes 224px, and marks are sized for the screen instead of holding their desktop size all the way down.
* **Fixed:** Controls on published pages are now big enough to tap reliably. The carousel dots, arrows and pause button, the background-video button, call-to-action buttons and tab headings were all under the 44px minimum for touch. The carousel dots keep their small look on a mouse-driven screen and only grow their tap area on touch devices.
* **Fixed:** Block styles were being cached under an older version number, so recent styling improvements were not reaching published sites even after updating. Style and script updates now arrive with every release. **Recommended update for any site using Bynefit Sites blocks** — it is what makes the two fixes above visible.

= 0.22.0 =
* **Added (WooCommerce):** Orders paid with Bynefit now arrive at the payment page as *your* checkout — your store name and logo, the shopper's own name, their order number and where it's shipping — instead of a bare total on an unfamiliar page. PayPal is pre-filled from the details they already gave you, so there's less to retype and fewer abandoned carts, and providing the real shipping address is also what qualifies an order for PayPal Seller Protection on physical goods.
* **Privacy — please read:** to do the above, an order paid through Bynefit now sends that order's buyer name, email, phone and billing/shipping addresses (plus item SKUs) to bynefit.com. This happens **only** when you have enabled the Bynefit payment method **and** a shopper actively chooses it at checkout — never for visitors browsing your site, and never for orders paid by any other method. The "Does this send any personal data?" FAQ has been rewritten to describe this accurately. You remain the data controller for your customers; Bynefit processes this data on your behalf to take the payment.

= 0.21.2 =
* **Fixed (WooCommerce):** "Pay with Bynefit" did not appear on stores using the block-based Checkout — shoppers saw "no payment methods available" even with the gateway enabled. The gateway now registers with the Cart/Checkout blocks as well as the classic checkout. **Recommended update for any store taking Bynefit payments.** (After updating, confirm the gateway is enabled under WooCommerce → Settings → Payments and your site-host key is saved under Settings → Bynefit Connect.)
* **Added:** Site visibility now also closes the XML-RPC endpoint while a site is set to Coming soon or Members only. Note this pauses app access that signs in over XML-RPC (e.g. Jetpack, the WordPress mobile apps) until the site is set back to Live.
* **Improved:** Images published without dimensions now reserve their space while loading, so pages no longer shift as they render.
* **Improved:** Section layouts keep items inside the section's own column count, so a wide item can no longer spill outside the grid.
* **Security:** Added request throttling to the Bynefit control-plane endpoints and a safeguard that keeps the control-plane secret out of the settings screen and REST API.

= 0.21.1 =
* **Fixed:** A PHP fatal error ("'continue' not in the 'loop' or 'switch' context") that could occur when validating a page containing a Tabs or Carousel block. Restructured the validation so no page publish can trigger it. Recommended update for all sites.

= 0.21.0 =
* **Added (WooCommerce):** If your site runs WooCommerce, the daily report now includes a light store snapshot — product count, orders awaiting action (processing + on-hold), completed-order count, and out-of-stock count — so the Bynefit app can show your store's status at a glance. Order counts only; no customer details, order contents, or revenue figures are sent.

= 0.20.0 =
* **Added:** Your daily site report now includes a richer health snapshot — available updates (WordPress core, plugins, themes), content counts (posts, pages, media), pending/spam comments, active theme, user and administrator counts, and safety flags (HTTPS, search-engine visibility, debug mode). This powers a real "site health" view in the Bynefit app. All read from data WordPress already has — no extra load on your site, and nothing about your visitors or content is sent.

= 0.19.0 =
* **Added:** Bynefit Sites can now set a site's primary navigation menu when it publishes — the pages you publish are linked into the site's menu automatically, in order, with the home page first. Control-plane only; no effect on manually connected sites.

= 0.18.0 =
* **Added:** Two interactive Bynefit Sites blocks — **Tabs** (accessible tabbed panels, keyboard-operable) and **Carousel** (a testimonial carousel with previous/next and dots; autoplay honors reduced-motion). Both degrade gracefully: with JavaScript off, all the content shows stacked so nothing is hidden.

= 0.17.0 =
* **Changed (internal):** The Bynefit Sites control-plane endpoints now authorize on the signed-request integrity check alone (a per-site secret only Bynefit holds), acting as the site administrator to make the requested change. No effect on manually connected sites — the control plane stays inert until Bynefit provisions the secret, and an unsigned request is still refused.

= 0.16.0 =
* **Added:** Two data-driven Bynefit Sites blocks — **Form** (embeds a form you built in the Bynefit form builder by id, inside a clean token-styled card; the form renders and submits securely to Bynefit, so no submission data touches this site) and **Events** (shows a team's upcoming or past Bynefit events live). Both hydrate from Bynefit at page load and only load the runtime on pages that use them.

= 0.15.0 =
* **Added:** Bynefit Sites **hero sections and full-width background video** — a section can now carry a background image or looping video with an overlay scrim, a chosen height, and vertically-centred content, so a full-bleed hero reads edge-to-edge with legible text over the image. Publishing requires the scrim when a background image/video is used, so overlaid text always stays readable.

= 0.14.0 =
* **Added:** Two more Bynefit Sites building blocks — **Card** (a surface container that stacks inner blocks with background, radius, shadow, and padding from your theme; compose feature cells, pricing tiers, and callout cards from the primitive blocks) and **Logo Cloud** (a row of partner/press logos, contained and never cropped, optionally muted to monochrome until hover). Styled from your theme's tokens and gated by the publish-quality contract.

= 0.13.0 =
* **Added:** More Bynefit Sites building blocks — **Icon** (from a curated stroke icon set, coloured and sized from your theme), **List** (feature/benefit lists with check, arrow, or dot markers and optional per-item icons), **Call to Action** (a title, supporting line, and up to two buttons on an optional token surface), and **Callout** (info / success / warning / tip notes with a leading icon). All styled from your theme's tokens and gated by the publish-quality contract.

= 0.12.0 =
* **Added:** Bynefit Sites premium block set — five more server-rendered blocks the builder can publish onto: **Gallery** (responsive focal-point image grid with AVIF/WebP + explicit dimensions), **Quote** (pull quote / testimonial with attribution + avatar), **Stat** (headline metric), **Accordion** (accessible FAQ on native details/summary, no JavaScript), and **Embed** (YouTube / Vimeo / Google Maps, with the source URL built server-side from an allow-listed provider + id — arbitrary embed markup is never accepted). All styled from your theme's tokens and refused at publish time if they don't meet the quality contract.

= 0.11.0 =
* **Added:** Bynefit Sites page publishing (`bynli/v1/page`) — Bynefit turns an in-app design into a native WordPress page, laid out on the Section and Media blocks with your theme's colours, type, and spacing. A published page is refused unless it meets the quality contract (readable contrast, one main heading, described images, no off-system styling) so a managed site can't ship a substandard page. Requires the Bynefit Sites control plane; no effect on manually connected sites.

= 0.10.1 =
* **Added:** Bynefit Sites control plane (`bynli/v1`) — an authenticated REST namespace Bynefit uses to build and update a managed site (starting with applying a design/global styles). Every route is dual-authenticated (a scoped Application Password plus a signed-request integrity check) and stays inert until Bynefit provisions the credential. No effect on manually connected sites.

= 0.10.0 =
* **Added:** Bynefit Sites block substrate — the first server-rendered `bynefit/*` blocks (Section and Media) that Bynefit Sites publishes onto. Section renders a phone-first CSS grid that expands to desktop; Media emits focal-point images/clips with AVIF/WebP sources and explicit dimensions. Server-rendered so a WordPress or plugin update can never corrupt a published page.

= 0.9.7 =
* **Changed:** Client mode now gives the site owner **full control of their own site** — plugins, themes and appearance, all settings, users, and the complete WooCommerce store (Settings, Orders, Products, Analytics, Extensions). It's their site; the earlier lockdown is removed. Two safeguards remain so Bynefit can keep the site managed: the owner can't remove the Bynefit account and can't deactivate Bynefit Connect. Bynefit still handles managed updates and support in the background.

= 0.9.6 =
* **Fixed:** Critical — sites using the site-owner (Client) role could hit a fatal error on wp-admin after 0.9.4. The owner-protection capability check re-entered WordPress' permission resolver in a loop; it now reads the resolved capability map directly. Sites on 0.9.4/0.9.5 with client mode enabled should update immediately.

= 0.9.5 =
* **New:** Site owners get a **Site settings** card in the Bynefit portal — set the site title, tagline, timezone, homepage, and search-engine visibility without touching WordPress' full Settings screens.

= 0.9.4 =
* **Improved:** Client mode is now a real "site owner" role — the client can manage their own appearance (Customizer: logo, colors, menus, widgets), moderate comments, and add/manage their own non-admin team members, on top of pages, posts, and media. Plugins, themes, core settings, updates, and security stay with your site manager.

= 0.9.3 =
* **Changed:** The plugin now talks to **bynefit.com** (the new primary domain) instead of bynli.com.
* **Improved:** Bynefit-managed sites can connect automatically — the site-host key is injected at install time (as a must-use plugin), so there's nothing to paste. Manually-installed sites are unchanged.

= 0.9.2 =
* **New:** Client mode lets you add clients right from the console — assign an existing user or invite the site owner by email (no more digging through Users → Edit). The site owner gets a locked account and an email to set their password.
* **New:** The client Portal is a real home base — Pages, Posts, and Media with drafts and counts, plus a **Contact Bynefit** card to reach support without leaving the portal.
* **New:** WooCommerce stores — when WooCommerce is active, a client can manage Orders and Products from the Portal, while the technical store settings stay with the site manager.
* **New:** WooCommerce payments — accept payments through your connected Bynefit account. Add "Pay with Bynefit" under WooCommerce → Settings → Payments; buyers pay on a secure Bynefit-hosted page and no card data ever touches your site.

= 0.9.1 =
* **New:** Site visibility modes — set your site to Live, Coming soon, or Members-only from the Connection panel, with a branded holding page and a `[bynli-gate]` shortcode for gating individual content.
* **New:** Client mode — give a client a locked-down WordPress admin with a branded Bynefit portal, so they see their site status and support without the full dashboard.
* **New:** Shortcode form picker — on the Shortcodes panel, click "Load my forms" and insert a real form by clicking it, instead of copying an id from Bynefit.
* **Changed:** The admin is now light-only. The dark theme and per-user toggle from 0.9.0 were removed for a cleaner, more consistent WordPress-admin look.

= 0.9.0 =
* **Redesigned:** The whole admin is now a single **Bynefit Connect** console — Overview, Connection, Shortcodes, Tickets, Activity, and Updates under one page with a left nav rail.
* **New:** Light and dark themes with a per-user toggle (defaults to your system preference, no reload).
* **New:** Overview dashboard — live uplink status, a 7-day heartbeat sparkline, storage / WordPress / PHP at a glance, and health tiles.
* **New:** Shortcodes previewer — pick a shortcode, copy it, and see a live preview alongside its full attribute list.
* **Improved:** Tickets now live inside the console, and the status tabs show per-status counts.
* **Improved:** Faster admin load — dropped an external font request and slimmed the stylesheet.
* **Rebranded:** Bynli is now **Bynefit**. Your site-host key, shortcodes, and settings are unchanged.

= 0.8.1 =
* **Improved:** Submit buttons on the Tickets pages (reply, mark resolved, open new ticket) now show a spinner while sending — no more wondering whether your reply went through on a slow connection.
* **Improved:** The empty-ticket states are now a proper designed card with an icon and headline instead of a bare line of text, and the ticket list table is cleaner and more consistent with the rest of the page.
* Under the hood: unified the button and color system across the Tickets surface and tidied the stylesheet (no behavior change).

= 0.8.0 =
* **Improved:** Replying and marking resolved on a ticket no longer reloads the page. Replies appear inline at the bottom of the thread the moment Bynli accepts them; marking resolved swaps the form area for the closed-thread banner in place. Validation and server errors show in the form, not as URL flash codes.
* **Fix:** The "Open on Bynli" button on the ticket detail view now opens the Bynli support center landing instead of an unrelated form route. A direct deep-link to the specific ticket is coming once the server exposes it.

= 0.7.0 =
* **New:** Open a support ticket from WordPress. The **Bynli Tickets** page has an "Open new ticket" panel (subject + category + message); submissions are site-attributed and immediately visible to Bynli staff. No more bouncing to bynefit.com to file a ticket.
* Categories supported from WordPress: Technical, Billing, Account, General. Payment + dispute tickets still need to be opened from bynefit.com (they require a transaction reference).
* The form names the WordPress user the ticket will be filed as, with the email Bynli staff will reply to.
* Submission is AJAX — validation errors render inline; on success the new ticket's detail view opens automatically.

= 0.6.1 =
* **Improved:** Replies + Mark resolved now send the active WordPress user's display name and email to Bynli. Threads show the actual person who replied (instead of just the site host), and Bynli staff can email that person back even if they have no Bynli account.
* The reply form now shows which WP user the reply will be posted as, with the email Bynli will use for follow-ups.

= 0.6.0 =
* **New:** Reply to support tickets directly from the **Bynli Tickets** page. Posts as your connected WordPress site — no specific Bynli user attribution (that's coming in a later release).
* **New:** "Mark resolved" action with an optional final note. Idempotent — double-clicking is safe.
* **New:** `Bynli_Connect_Api::post()` helper for signed POSTs (sibling to `::get()`). Reused by reply and resolve; available for future write surfaces.

= 0.5.0 =
* **New:** **Bynli Tickets** page in Settings — see your team's open support tickets and read the full thread without leaving WordPress. Auth uses the existing site-host key; no new credentials. Reply / resolve from WordPress come in a later release; for now those still happen on Bynli.
* **New:** `Bynli_Connect_Api::get()` helper — signed-GET path for any future read endpoint to reuse.

= 0.4.0 =
* **New:** `[bynli-events]` shortcode — drop an upcoming-events list anywhere on your WordPress site, sourced live from your Bynli team. Three render modes: `cards` (default), `list`, `bare`.
* **New:** `[bynli-donate]` shortcode — preset amount picker + custom amount input, routed to Bynli's existing donation flow with `source=embed` attribution.

= 0.3.2 =
* **Fix:** the auto-updater's source-rename filter was comparing a trailing-slashed path against a non-trailing-slashed one, then trying to "rename" the unzipped folder to itself. On some hosts this left the temp directory unreadable, producing `Filesystem error. A directory could not be read.` during the install step. The filter now short-circuits when the source basename is already correct and skips the move when paths are equivalent.
* Settings page rebuilt to match the Bynli ecosystem aesthetic — Bricolage Grotesque wordmark with the gold period accent, warm-dark header card on ivory background, restrained editorial typography.
* Heartbeat is now AJAX — no page reload, the status pill flips live without losing your scroll position.
* New "Disconnect" action clears the saved key from this install (does not revoke it server-side).
* Defensive CSS containment so WordPress color schemes, RTL, mobile, and reduced-motion preferences don't break the layout.

= 0.3.1 =
* Settings page redesign — Bynli-branded header with connection status pill, separate cards for Connection / Activity / Shortcodes / Updates, copy-to-clipboard for shortcode examples, reveal/hide toggle for the API key, inline format validation.
* Onboarding card shown when no API key is set, with a direct link to the Bynli host-keys page.
* Activity card surfaces last report time, kind, HTTP, and next scheduled daily run.

= 0.3.0 =
* Auto-updates from Bynli — WordPress now sees Bynli Connect updates in Plugins → Updates and on the Updates page. No more manual zip swaps.
* Settings → Bynli Connect now shows the installed vs latest version and a "Check for updates now" button.

= 0.2.0 =
* Add `[bynli-form]`, `[bynli-modal]`, `[bynli-confirm]`, `[bynli-toast]`, `[bynli-widget]` shortcodes.
* Loader (`bynli.js`) is enqueued only when a shortcode is present on the page.

= 0.1.0 =
* Initial release: settings page, daily usage reporting, heartbeat test, HMAC-signed reports.
