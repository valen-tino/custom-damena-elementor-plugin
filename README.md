# Damena Elementor Widget Extensions

A modular, lightweight WordPress plugin providing custom Elementor widgets for **Damena**, built strictly with **Elementor Free** core APIs.

---

## 🌟 Key Features

- **Elementor Free Compatible**: Built cleanly using Elementor Core APIs (`Widget_Base`, `Repeater`, Core Controls, Group Controls) with no reliance on Elementor Pro.
- **Dynamic Tags Active**: Every title, description, label, and media field is dynamic-ready (`'dynamic' => ['active' => true]`), enabling full integration with ACF, JetEngine, Pods, or standard custom fields.
- **Plugin Feature Manager (Options Page)**: Centralized admin dashboard under **Damena Elements > Settings & Features** to toggle individual Elementor widgets, frontend shortcodes, and admin modules on/off.
- **Fish Source Tags & Product Terms Shortcodes (`[damena_fish_source_tag]`, `[damena_product_terms]`)**:
  - Displays luxury pill badges indicating fish origin and ecology:
    - **Farmed Fish**: Emerald green background.
    - **Wild Caught**: Deep ocean navy background.
    - **Pelagic**: Oceanic teal background.
    - **Demersal**: Coastal amber background.
  - Supports multi-badge rendering ordered by category (e.g. `Wild Caught` + `Demersal`), auto-detects taxonomy `fish-source` or SCF fields from the current post, or accepts explicit `source="farmed"` / `source="wild-caught, demersal"`.
  - Supports `style` (`solid`, `subtle`, `outline`) and `size` (`sm`, `md`, `lg`).
  - `[damena_product_terms]` (and `[damena_fish_cuts]`, `[damena_fish_types]`) render comma-separated taxonomy/meta lists.
- **Branded Video Page Preloader**:
  - Fullscreen branded preloader displaying an animated vertical logo video (`Logo-Vertical-*.mp4`, HEVC + optional VP9 WebM + H.264 fallback) over an instant frame-1 branded fallback (optional static `poster`/logo URL or contrast-aware site wordmark + subtle GPU-composited progress indicator) so the viewport never paints blank white.
  - Configurable in **Damena Elements > Settings & Features**: background color, video width, show-once-per-session frequency (default on), dismissal mode (`page_load` + `min_duration` `1200ms` default, or `video_end`), fade duration (`400ms` default), safety timeout (`5000ms` default), optional poster/fallback logo URL, and optional VP9 WebM video URL.
  - Applies an immediate `<head>` scroll-lock while active, skips locking in `<head>` on repeat `showOnce` visits and `prefers-reduced-motion: reduce`, loads `damena-preloader.js` with `defer` (WP 6.3+ `strategy` with WP 5.8–6.2 filter fallback), fails open on autoplay rejection, source/network errors, stalls, or a `1800ms` playback-start watchdog, and dispatches `damena:preloader:done` on `window` when dismissed.
  - **Cross-Page URL Anchor (`#hash`) Support**: After unlocking scroll at the start of fade-out, deterministically scrolls to `window.location.hash` targets (such as `/products/#the-catalogue`) with Elementor sticky-header / `#wpadminbar` clearance, visible-node resolution for responsive Elementor duplicates, and `load` re-alignment after early click/timeout dismissal.
  - Automatically bypassed inside the Elementor editor and preview.
- **Sticky Header Scroll Safeguard** (`assets/css/damena-sticky-header.css`, `assets/js/damena-sticky-header.js`):
  - Keeps sticky headers (`.elementor-location-header`, `.sticky-menu`) transparent at scroll top over dark heroes while immediately applying an opaque `#10273C` (configurable) background with elevated `z-index` once scroll exceeds the trigger offset, preventing transparent white nav overlap over light sections. Configurable and toggleable in **Damena Elements > Settings & Features**.
- **Site-Wide Micro-Interactions & Transitions**:
  - Smooth ease-in transitions across interactive elements (`.elementor-button`, `.elementor-widget-image img`, `.elementor-nav-menu a`, `.e-con-inner`, `.elementor-widget-container`).
  - Tactile button micro-interactions: elevation lift with subtle shadow on `:hover`, responsive scale compression on `:active`.
  - Configurable in **Damena Elements > Settings & Features** and fully compliant with accessibility `prefers-reduced-motion` standards.
- **Damena Hero Section Widget** (`includes/widgets/class-damena-hero-section.php`):
  - Full-bleed seafood hero carousel built strictly with Elementor Free APIs (`Widget_Base`, `Repeater`, Group Controls, Dynamic Tags, and Underscore `content_template()`).
  - Matches Damena's responsive gradient scrim (`270deg` to `#10273C` at `65%` on desktop/tablet; `180deg` to `#10273C` at `77%` with bottom-aligned copy on mobile), dual pill CTAs (Primary + Secondary) with concise destination tooltips (plain page title without `"Click to"` / `"page"`, `"{Anchor} section"`, and automatic suppression of Elementor Pro action hashes), and circular `<` / `>` stepper rail with tabular `01/03` slide counter.
  - Preserves optional subcategory/tag, progress bar, and right-column preview card controls, with accessible `44x44px` touch targets, WCAG 2.2.2 Pause/Play control, keyboard navigation, touch swipe, preloader autoplay synchronization (`damena:preloader:done`), and `prefers-reduced-motion` support.
- **Damena Button Widget** (`includes/widgets/class-damena-button.php`):
  - Built on Elementor's `Button_Trait` with full native Button parity (Type, dynamic Text/Link including ACF/SCF tags, Icon, alignment, Typography, Normal/Hover styling, Border, Radius, Padding, Button ID, and Elementor Pro Link Custom Attributes) plus the shared dynamic tooltip system (`trait-damena-link-tooltip.php`, `damena-link-tooltip.js`).
  - Adds configurable **Tooltip** controls: Auto vs Custom Text (dynamic), Top/Bottom placement (with automatic viewport edge flipping), **Hide If Same as Button Text** toggle, editable per-scheme templates (`Internal Page`, `Section Anchor`, `External Link`, `Email`, `Phone`, and empty fallbacks), and full Tooltip Style controls. Marked `is_dynamic_content() => true` for safe use inside single-page templates, Loop Grids, and Popups. Toggleable in **Damena Elements > Settings & Features** (`widget_button`).
- **Damena Process Timeline Widget**:
  - **Animated Route Spine**: Vertical timeline with continuous connection line that animates downwards on scroll, connected to pulsing circular waypoint dots.
  - **Dual-Variant Process Switcher**: Interactive pill tab switcher (`Skin-On` vs `Skin-Off` or custom labels) with full Normal/Hover/Active styling controls, configurable primary (`Skin-On`) and secondary (`Skin Off Only`) step pill labels beside step numbers (auto-displayed only on steps with a custom secondary variant, excluding image-only overrides), and responsive sticky scroll behavior (`>= 48px` below the site sticky header on desktop; floating at the bottom of the screen until the widget ends on tablet and mobile).
  - **Shared & Fallback Text Semantics**: Trims secondary step titles and descriptions before falling back to primary content (preventing whitespace-only blanks), omits empty heading tags, and renders a single `.damena-pt-variant-shared` block when `has_secondary !== 'yes'` so unchanged steps avoid hidden duplicate `<h3>` headings.
  - **Per-Variant Step Text Spacing**: Independent responsive gap controls for step number spacing and per-variant title-to-description text content containers (`Skin-On` / `Skin-Off`).
  - **Alternating Stepped Layout**: Zig-zag 3-column alternating grid on desktop (>1024px) that reflows into a mobile-first 2-column layout (spine on the left, media cards stacked on the right).
  - **Dual-Image Media Grid**: Two photography cards per step with locked responsive card geometry (`374px` desktop height, `334px` tablet height, `aspect-ratio` on mobile) to prevent layout shifts, subtle hover zoom effect, customizable focal positioning (`object-position`), and optional per-step secondary tab image overrides (`Skin-Off`).
  - **Responsive Images & Deferred Loading**: Includes `Step Image Resolution` (defaulting to `medium_large` `768px`, plus `large` and `full`) backed by `wp_get_attachment_image_src()`, `wp_get_attachment_image_srcset()`, card-matched `sizes`, explicit `width`/`height`, and `decoding="async"`. Defaults all steps to `loading="lazy"` (with an optional `Eager Load Step 01 Images` toggle and `fetchpriority="low"` on hidden secondary image pairs) so off-screen photos do not delay `window.load` or the preloader, while batched read/write sticky calculations in `assets/js/damena-process-timeline.js` avoid scroll-time forced reflows.
  - **Live Editor Preview (`content_template`)**: Underscore.js template in the Elementor editor gives instant visual feedback as controls and repeater items are changed without refreshing the page.
  - **Accessibility**: ARIA tab roles (`role="tab"`, `aria-selected`), arrow-key tab switching, and complete `prefers-reduced-motion` compliance.
- **Damena Mobile Menu & Close Widgets** (`includes/widgets/class-damena-mobile-menu.php`, `includes/widgets/class-damena-mobile-menu-close.php`):
  - **Separate Open & Close Buttons**: Dedicated **Damena Mobile Menu** (Bars Open button + drawer container) and **Damena Mobile Menu Close** (Cross Close button to place anywhere inside your menu template), built with native `<button type="button">` elements and Font Awesome 5 icons (`fas fa-bars` / `fas fa-times`) via `Icons_Manager`.
  - **Elementor Template Shortcode Support**: Renders `[elementor-template id="584"]` (configurable shortcode or numeric template ID, with an Elementor Free `get_builder_content_for_display()` fallback).
  - **Real Mobile Touch Reliability**: Uses Top-Layer `<dialog>.showModal()` portaled outside Elementor Sticky header clones (`.elementor-sticky__spacer`) and `transform` containers, `100dvh` drawer sizing with `overscroll-behavior: contain`, `44x44px` minimum touch targets with `touch-action: manipulation`, delegated click handling, backdrop light-dismiss (with iOS Safari fallback), `Esc` / back-gesture dismissal, and auto-close on same-page anchor links.
- **Buyer Accounts** (`includes/accounts/`):
  - **Damena Register Form Widget** (`includes/widgets/class-damena-register-form.php`, `includes/accounts/class-damena-register-handler.php`, `assets/js/damena-register-form.js`): fully editable Elementor Free buyer registration widget modeled on the Elementor Login widget (Form Fields with built-in `44x44px` Show/Hide password icon toggle and required **Terms & Privacy Consent** checkbox linking to `/terms-and-conditions/` and `/privacy-policy/`, Primary **Create account** submit button plus configurable Secondary **Log in instead** button hidden automatically when logged in and Tertiary **Back to the catalogue** button, Additional Options including Redirect After Registration with safe `redirect_to` propagation onto both registration and `/login` links, Custom Labels/Messages including `msg_terms_required`, Editor Preview states, and full Style tab controls including **Consent Checkbox**, **Secondary Button**, and **Tertiary Button**) plus an **After Submissions** panel that sends a customizable HTML (or Plain Text) confirmation email to the newly registered buyer (unlocking spec sheets, cut guides, and culinary notes) with Damena Design System styling, token placeholders (`{email}`, `{username}`, `{catalogue_url}`, `{logo_html}`, etc.), AJAX submission with non-JS POST fallback, server-side consent validation (`damena_terms_accepted_at` UTC user meta timestamp), and `Damena_Form_Guard` protection.
  - **One-Time Login Link Registration** (`includes/accounts/class-damena-magic-link.php`): the Register Form's default flow collects first name, last name, email, phone and consent, creates a pending buyer with a random password, and emails a login link (only a SHA-256 hash is stored in user meta, 24h expiry, rate-limited resend). The link opens a scanner-safe confirm card, signs the buyer in with a session cookie (`remember = false`), and sends them to `/register/?create-password=1` to choose their password; the token remains valid until password creation completes (revoked via `complete()`) or the 24h expiry passes, so the same email link can be reused if the buyer leaves early. While on `/register/?create-password=1`, an editable inline warning notice and native modal `<dialog>` intercept in-page link clicks (exempting `target="_blank"`, hash-only, `download`, modified clicks, and non-HTTP(S) links) to log out via `damena_pending_logout` on confirmation, while `beforeunload` warns on tab/browser close, refresh, or address-bar navigation (tab/app switching stays logged in for password managers and mobile usability). A `template_redirect` guard (priority `5`, skipping prefetch/non-document/AJAX/REST/cron/admin/preview requests) logs pending buyers out if they navigate to any other page. Expired pending accounts (> 24h) must register again from the beginning and are purged server-side (on confirm/validation, registration duplicate checks, resend, password submit, `template_redirect`, and daily WP-Cron `damena_purge_expired_pending_users`, never deleting completed buyers or admins). Includes duplicate email/phone rejection with E.164 normalization, `damena_prefill` support for quote links, and the previous `password` flow retained as a widget mode.
  - **Quote → Register Bridge** (`includes/forms/class-damena-quote-register-bridge.php`): appends a "see your quote progress" disclaimer with a prefill link to the buyer-facing Request a Quote email (admin notifications are untouched), and prefills the register form's name/email/phone from the quote. Existing accounts receive a login link instead.
  - `[damena_register]`: retained temporarily as a deprecated backward-compatible fallback (including the built-in `44x44px` Show/Hide password toggle) with a dismissible admin notice prompting replacement with the **Damena Register Form** widget.
  - `[damena_account]`: self-service account page for logged-in buyers: edit first/last/display name and email, change password (current password required), and delete the account (current password plus typed `DELETE` confirmation), with built-in right-aligned `44x44px` Show/Hide password icon toggles (`aria-pressed`) on all password inputs. Uses a hidden `_damena_redirect` roundtrip resolver (`resolve_account_back_url()`) so POST saves/errors stay on `/my-account/` even when `Referer` headers are stripped, clears stale status/error query parameters, appends `?damena_pw_changed=1` / `?damena_deleted=1` banners on `/login/`, and passes `?redirect_to=/my-account/` on the logged-out login CTA.
  - `[damena_reset_password]`: branded password reset at `/reset-password/` with hardened anti-enumeration handling (non-existent, invalid/empty user records, multisite non-members, and unfinished magic-link accounts pending password creation never trigger key generation or email and return the same neutral `?damena_reset_sent=1` confirmation banner; key-generation and `wp_mail()` failures return the same notice while logging only user ID and error code via `error_log()` without PII or reset keys; dead/account-revealing error keys `noaccount`, `noaccount_cap`, `mailfailed`, and `failed` are removed; raw email input is validated before sanitization while keeping `invalid_email` for malformed syntax; redirects validate the referer and strip stale `action`, `key`, `login`, and status query params), automatic redirect to `/my-account/` for already signed-in visitors (editor/preview excluded), and built-in `44x44px` Show/Hide password icon toggles on the new-password fields. Confirm state validates emailed keys and sets the new password via core functions (`get_password_reset_key`, `check_password_reset_key`, `reset_password`).
  - **Branded Auth Routing, `/login/` & Universal Password Toggles** (`assets/js/damena-login-enhance.js`, `assets/css/damena-login-enhance.css`): visitors never see a WordPress core login screen. `wp-login.php` **GET** visits route to `/login/` (or `redirect_to` / `/my-account/` when already signed in; `/reset-password/` on `?checkemail=confirm`), and empty `POST` submissions (`log` or `pwd` empty) are intercepted back to `/login/?login_error=empty` before `wp_signon()` skips `wp_login_failed`. Failed logins route via `wp_login_failed` to `/login/?login_error=invalid` (preserving validated same-origin `redirect_to`), and successful buyer logins honor safe `redirect_to` destinations before defaulting to `/products/`. On the front end, these assets enforce accessible `/login/` inline validation, autofill hints, `?redirect_to=` tracking across login and `/register` links, and universal `44x44px` Show/Hide password icon toggles (`aria-pressed`) on login forms, Elementor popups, and any remaining front-end `input[type="password"]` fields outside `Damena_Register_Form` and `Damena_Buyer_Accounts`. Dynamic auth and account pages (`/login/`, `/register/`, `/reset-password/`, `/my-account/`) also emit `DONOTCACHEPAGE`, `nocache_headers()`, and `X-LiteSpeed-Cache-Control: no-cache`.
  - Buyers are kept out of the WordPress admin panel (redirected to the site) and never see the admin bar.
  - **Form Guard (honeypot + IP ban)** (`includes/security/class-damena-form-guard.php`): every plugin form renders a hidden honeypot field (`damena_hp`), checked server-side before nonce validation. A filled honeypot bans the submitting IP (stored in `wp_options`, autoload off); banned addresses have all further plugin-form submissions rejected with the generic "session timed out" message, while normal site browsing keeps working so shared IPs are never locked out. Manage the ban list (Unban per IP / Clear all) from the Damena Elements settings page, or switch the guard off with the "Form Guard" toggle.
- **Damena Auth Bar Widget** (`includes/widgets/class-damena-auth-bar.php`, `assets/css/damena-auth-bar.css`):
  - Login-state account links for headers and footers: **two buttons, Login + Register** for logged-out visitors (`white-space: nowrap` prevents multi-line wrapping on `"Create an Account"`), and an **account icon with a dropdown (My Account + Logout)** for logged-in visitors.
  - The icon defaults to the circle-user glyph (`far fa-user-circle`, the Font Awesome 5 equivalent of `fa-regular fa-circle-user`, since the site's Elementor bundles FA5) and is swappable via an Icon control.
  - Fully editable in the Elementor editor across both states: labels, URLs, per-item visibility, the icon, **Guest Layout & Shared Button** (responsive direction/wrap/full-width, gap, typography, padding, radius, focus outline, transition duration), dedicated **Normal/Hover** styling for both **Login** and **Register** buttons (text, background, border width/color, box shadow), **Member Account Trigger** (icon size, padding, radius, border width, Normal and Hover/Open background/color/border/shadow, focus outline), **Member Dropdown Panel** (responsive left/center/right anchor, top offset, min-width, padding, background, border width/color, radius, shadow), and **Member Dropdown Items** (typography, alignment, padding, gap, radius, dividers, Normal/Hover colors, focus outline, optional Logout custom colors). An "Editor Preview" control picks which state the canvas renders (the dropdown shows open in the member preview so the menu can be styled); the front end always renders the state that matches the visitor.
  - Dropdown behavior ships as scoped JS: click to toggle (the handler is rebound idempotently, because the ready and element_ready hooks both run on a normal page load and a stacked second handler would open and close the menu on the same click), closes on outside click and Escape, with `aria-expanded`/`aria-haspopup` and a screen-reader label. The base stylesheet lifts `.elementor-location-header` above page content so the open dropdown is never painted over by the sections below a sticky header, and a responsive Layout → Alignment control (left / center / right) aligns the bar's content.
  - The base stylesheet is chained and scoped so theme rules for raw elements (hello-biz repaints raw buttons red on hover: `button:hover { background-color: #c36 }`) can never bleed into the widget; the editor's per-instance rules keep higher specificity and always win. The member icon renders through `Icons_Manager::render_icon`, and the plugin itself registers + enqueues Elementor's bundled Font Awesome 5 stylesheets (`elementor-icons-fa-regular` / `-fa-solid`) on the front end, because the site never loads Font Awesome globally. Plugin activation clears Elementor's generated-CSS cache so widget style changes apply without a manual editor re-save.
- **Fish Product Template Gating** (`includes/templates/`):
  - Elementor's Theme Builder has no logged-in/logged-out display conditions. This module supplies them at runtime for single fish products: **logged-in visitors get the Full template (ID 769)**, **logged-out visitors get the Limited template (ID 1096)**.
  - Both templates carry the same base condition (`Singular > Fish Product`). On plugin activation, the base condition is assigned to either template **only when it has no conditions saved**; anything an admin sets manually is left untouched.
  - Appends contextual return & product parameters inside the active single `fish-product` template container (`rewrite_product_cta_links()`): `/login/` and `/register/` CTAs receive `?redirect_to=<product_permalink>`, and `/contact-us/` / `/request-a-quote/` links receive `?species=<product_title>` while preserving `#fragment` anchors and leaving header/footer links untouched.
  - The switch filters `option_elementor_pro_theme_builder_conditions` at runtime on single fish-product front-end requests only (with self-healing cache regeneration from saved `_elementor_conditions`), so the Elementor editor, REST API, AJAX, and CLI behave exactly as before.
  - Template IDs are customizable via the `damena_fish_template_gating_ids` filter; the base condition via `damena_fish_template_gating_base_condition`.
- **Contact & Quote Forms Validation & Phone Code Selector** (`includes/forms/class-damena-contact-forms.php`, `assets/css/damena-contact-forms.css`, `assets/js/damena-contact-forms.js`):
  - Targets the two PRO Elements (`proelements/proelements`) Form widgets on `/contact-us/` by Form ID (`request_a_quote` and `contact_us`) without modifying PRO Elements core files, preserving native Email, File Upload, Honeypot, and Collect Submissions actions, while emitting `DONOTCACHEPAGE`, `nocache_headers()`, and `X-LiteSpeed-Cache-Control: no-cache` on pages containing target forms.
  - **Duplicate ID Scoping & Contextual Prefill**: Scopes `#form-field-*` IDs and `<label for>` attributes by `form_id` (`scope_form_field_ids()`, with client fallback) when multiple forms share a page, prefills logged-in buyer `email` (and `full_name` when `first_name`/`last_name` or a non-username `display_name` is saved, leaving email-only accounts blank until updated), and populates empty `message` / `field_992046b` fields from URL `?species=` / `?product=` context.
  - **Mandatory / Optional Field Enforcement (SSR + AJAX)**:
    - `request_a_quote`: Mandatory (`full_name`, `company`, `email`, `field_5955389`, `which_country_market`, `field_992046b`, `field_16b16ff` Terms & Privacy acceptance); Optional (`field_22ee6c4` file upload with dynamic size/format hints and client validation, `field_c29bf9f` website / social media link with `https://yourcompany.com` examples).
    - `contact_us`: Mandatory (`full_name`, `phone_num`, `email`, `field_111aef5`, `message`, `field_e457fc5` Terms & Privacy acceptance).
    - Normalizes select placeholder prompts (`which_country_market`, `field_111aef5`) with `defaultSelected` + `hidden` so `form.reset()` cleanly restores index `0` instead of the first country/role option, unifies `.elementor-select-wrapper` carets, and validates submitted values against configured Elementor options.
  - **Paired Country Dial-Code Selector**: Replaces the bare `tel` inputs (`field_5955389`, `phone_num`) with a `'812 3456 7890'` local placeholder and compact closed `<select>` label (`"ID +62"`) that expands full country names (`"ID +62 (Indonesia)"`) when opened. Auto-detects pasted `+` prefixes, automatically strips accidentally repeated country dial prefixes when no leading trunk `0` is entered (e.g. `6285119334719` → `+6285119334719`, while preserving valid trunk-zero local area codes like `0622123456`), enforces market digit bounds (`SG`, `MY`, `HK`, `GB` alongside featured markets), bypasses PRO Elements' space-rejecting `Tel::validation`, and submits canonical E.164 values (`7` to `15` digits).
  - **Strict Client + Server Format Validation**: Validates RFC emails with a `>= 2`-character domain TLD, enforces HTTP/HTTPS website URLs, bare domains, or complete social media profile links containing a handle path (for example `instagram.com/username` or `tiktok.com/@username`) on `field_c29bf9f` while rejecting bare `@handle` inputs or incomplete social homepages (normalizing bare domains to `https://...` before downstream actions), validates uploaded file extensions and size limits, and checks trimmed text/textarea lengths.
  - **Layout-Stable Submission, Messaging & Anti-Bot Guard**: Prevents blur validation errors during submit-button `pointerdown`/`mousedown` from shifting the button before `click`, validates all `[data-damena-field]` controls atomically on `submit`, clears inline feedback on `input`/`reset`, replaces font-dependent `.elementor-message::before` glyphs with inline SVG icons, maintains `aria-invalid` / `aria-describedby` / live-region announcements, routes focus to the first invalid control, and escalates triggered honeypots (`field_ee77c65`, `field_0a74246`) through `Damena_Form_Guard`. Toggleable from **Damena Elements > Settings & Features**.
- **Fish Product CSV Batch Importer** (`includes/importer/class-damena-fish-importer.php`, `includes/importer/data/damena-fish-products.csv`):
  - ETL pipeline and master CSV dataset mapping species specs, cuts, packaging, shelf life, origin (`Indonesian Waters (WIO)`), lowercase scientific names, aquaculture harvesting methods for farmed species, consistent raw/cooked flesh color descriptions, and species-distinct `KNOW YOUR FISH` culinary notes.

---

## 📁 Architecture & Directory Structure

```
custom-damena-elementor-plugin/
├── custom-damena-elementor-plugin.php   # Main plugin bootstrap & environment requirements check
├── includes/
│   ├── class-plugin.php                 # Core Plugin Singleton (Category, Widget Registry, Asset Management)
│   ├── accounts/
│   │   ├── class-damena-buyer-accounts.php   # Buyer accounts: auth routing, [damena_account], [damena_reset_password], fallback [damena_register]
│   │   ├── class-damena-magic-link.php       # One-time login link token service (hash, expiry, rate limit)
│   │   └── class-damena-register-handler.php # Registration AJAX/POST handler, magic-link emails & password setup
│   ├── admin/
│   │   └── class-damena-admin-settings.php # Feature Manager & Options Page
│   ├── forms/
│   │   ├── class-damena-contact-forms.php  # PRO Elements form hijack (request_a_quote & contact_us)
│   │   └── class-damena-quote-register-bridge.php # Quote email disclaimer + register prefill token
│   ├── importer/
│   │   ├── class-damena-fish-importer.php       # Batch Importer ETL Engine
│   │   ├── class-damena-fish-importer-admin.php # Batch Importer Admin Interface
│   │   ├── cli-import.php                       # Importer CLI Runner
│   │   └── data/
│   │       └── damena-fish-products.csv         # Master fish product import dataset
│   ├── preloader/
│   │   └── class-damena-preloader.php   # Video Preloader Lifecycle, Critical CSS & Hook Manager
│   ├── queries/
│   │   └── class-damena-query-manager.php    # Elementor Pro Query ID hooks (related fish products)
│   ├── redirects/
│   │   └── class-damena-redirect-manager.php # Custom CPT archive redirect (/fish-product/ -> /products/)
│   ├── security/
│   │   └── class-damena-form-guard.php       # Honeypot + IP ban form guard
│   ├── shortcodes/
│   │   └── class-damena-shortcodes.php  # Fish Source Tags & Product Terms shortcodes
│   ├── templates/
│   │   └── class-damena-template-gating.php  # Login-state display conditions for single fish products
│   └── widgets/
│       ├── trait-damena-link-tooltip.php        # Shared URL destination tooltip resolver
│       ├── trait-damena-mobile-menu-button.php  # Shared Open/Close Mobile Menu button helpers
│       ├── class-damena-auth-bar.php            # Damena Auth Bar Widget Class
│       ├── class-damena-button.php              # Damena Button Widget Class (Button_Trait + Tooltip)
│       ├── class-damena-fish-gallery.php        # Damena Fish Gallery Widget Class
│       ├── class-damena-hero-section.php        # Damena Hero Section Carousel Widget Class
│       ├── class-damena-mobile-menu.php         # Mobile Menu Open Trigger & Top-Layer Drawer
│       ├── class-damena-mobile-menu-close.php   # Standalone Mobile Menu Close Button
│       ├── class-damena-process-timeline.php    # Damena Process Timeline Widget Class
│       └── class-damena-register-form.php       # Damena Register Form Widget Class
└── assets/
    ├── css/
    │   ├── damena-admin-settings.css     # Options page admin styles
    │   ├── damena-auth-bar.css           # Scoped Auth Bar styles
    │   ├── damena-button.css             # Scoped Damena Button tooltip styles
    │   ├── damena-contact-forms.css      # Scoped contact & quote form validation/phone styles
    │   ├── damena-fish-gallery.css       # Scoped Fish Gallery styles
    │   ├── damena-fish-tags.css          # Scoped pill tags stylesheet
    │   ├── damena-hero-section.css       # Scoped Hero Section styles
    │   ├── damena-login-enhance.css      # /login/ validation & universal password toggle styles
    │   ├── damena-micro-interactions.css # Site-wide interactive transitions & micro-interactions
    │   ├── damena-mobile-menu.css        # Touch-safe Mobile Menu & <dialog> drawer styles
    │   ├── damena-process-timeline.css   # Scoped CSS (.damena-process-timeline-wrapper)
    │   ├── damena-register-form.css      # Scoped Register Form widget styles
    │   └── damena-sticky-header.css      # Scoped Sticky Header Scroll Safeguard styles
    ├── js/
    │   ├── damena-auth-bar.js            # Auth Bar dropdown controller
    │   ├── damena-button.js              # Damena Button tooltip preview & alignment controller
    │   ├── damena-contact-forms.js       # Contact & quote form validation + dial-code controller
    │   ├── damena-fish-gallery.js        # Fish Gallery carousel & touch swipe controller
    │   ├── damena-hero-section.js        # Hero Section slider, pause, keyboard & swipe controller
    │   ├── damena-link-tooltip.js        # Shared tooltip derivation, alignment & Escape helper
    │   ├── damena-login-enhance.js       # /login/ validation, redirect_to tracker & universal password toggle
    │   ├── damena-mobile-menu.js         # Touch-safe Top-Layer <dialog> drawer controller
    │   ├── damena-preloader.js           # Preloader client controller, lifecycle & post-unlock hash scroll
    │   ├── damena-process-timeline.js    # Frontend IntersectionObserver, Tabs & batched Sticky Handler
    │   ├── damena-register-form.js       # Register Form validation, password toggle & AJAX controller
    │   ├── damena-sticky-header.js       # Immediate scroll-threshold sticky header state controller
    │   └── vendor/
    │       └── lottie.min.js             # Self-hosted Lottie-Web runtime (v5.12.2)
```

---

## 🧪 Testing & Quality Assurance

Validate PHP syntax across plugin files and JavaScript syntax across frontend controllers:

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
for f in assets/js/*.js; do node --check "$f"; done
```

---

## 🚀 Installation & Usage

1. Copy or clone the `custom-damena-elementor-plugin` directory into your WordPress installation under `wp-content/plugins/custom-damena-elementor-plugin/`.
2. Activate the plugin via **Plugins > Installed Plugins** in the WordPress Admin Dashboard.
3. Open any page in the **Elementor Editor**.
4. In the widget panel, search for **Damena Process Timeline** under the **Damena Elements** category and drop it onto the canvas.
