# Implementation Plan: One-Time-Link Registration + Quote-to-Register Prefill

Status: **plan only, nothing executed**
Scope: `custom-damena-elementor-plugin` (WordPress + Elementor Free + PRO Elements forms)
Target version: `2.5.0`

> Implementation update (2026-12-20): Points 1 and 2 (registration one-time link flow,
  quote-to-register prefill, duplicate email/phone guards) are implemented and verified
  end-to-end on the local site `staging-damena-compro-site.local`. Playwright automation
  is still pending (Section 12).

> Note: this repository contains no skill definitions, so the plan below is built
> directly on the plugin's existing architecture, naming, and patterns.

---

## 1. Current State (what exists today)

| Area | Today |
| --- | --- |
| `/register/` page | Elementor page using the **Damena Register Form** widget (`includes/widgets/class-damena-register-form.php`). |
| Register submission | AJAX (`damena_register_submit`) or non-JS POST → `Damena_Register_Handler::process_registration()` → `wp_create_user()` with email + password → optional auto-login → redirect `/products/` → confirmation email. |
| Account routing | `Damena_Buyer_Accounts` rebrands all core auth screens, disables caching on `/register/`, handles reset-password, login errors, etc. |
| Request a Quote | PRO Elements Form widget, form ID `request_a_quote`, validated by `Damena_Contact_Forms`. Fields (custom IDs): `full_name`, `company`, `email`, `field_5955389` (phone), `which_country_market`, `field_992046b`, `field_16b16ff` (terms), `field_22ee6c4` (file), `field_c29bf9f` (website). Email sending is the native PRO Elements Email action configured in Elementor. |
| Phone helpers | Already in `Damena_Contact_Forms::validate_and_normalize_phone()` (returns E.164). |
| Form security | `Damena_Form_Guard` honeypot + IP ban, nonces, no-cache headers on auth/contact pages. |

**What is missing:** no first/last name/phone fields in the register widget, no magic link, no "create password" step, no prefill from the quote form, and no disclaimer injection into the quote autoresponder.

---

## 2. Target Flows

### 2.1 Point 1 - Registration with one-time login link

```
/register/  (state: register)
  first name, last name, email, phone, terms
        │  submit (AJAX or POST)
        ▼
server creates user (random password, pending), stores profile, issues token, sends email
        │
        ▼
/register/?damena_reg_sent=1  (state: check email + Resend)
        │  user opens email
        ▼
/register/?damena_magic=1&uid=ID&token=TOKEN  (state: confirm)
        │  button "Continue" (auto-submits with JS)
        ▼
token validated + consumed + wp_set_auth_cookie()
        │
        ▼
/register/?create-password=1  (state: create password)
  new password + confirm
        │  submit
        ▼
password saved, pending flag cleared, session refreshed
        │
        ▼
redirect: stored redirect_to (quote users → /my-account/) or /products/
```

### 2.2 Point 2 - Request a Quote → Register prefill

```
/request-a-quote/  (PRO Elements form: request_a_quote)
  full_name, email, phone, ...
        │  submit (existing validation)
        ▼
server captures normalized values, builds prefill token
        │
        ▼
user's quote email (autoresponder)
  ... original email ...
  DISCLAIMER: "You can see your quote progress by registering your account
  using this link: <button>Create your account</button>"
        │  click
        ▼
/register/?damena_prefill=TOKEN
  first name / last name / email / phone prefilled (editable)
        │
        ▼
same flow as 2.1 from registration submit onward
```

---

## 3. Point 1 - Detailed Plan

### 3.1 Architecture decisions

1. **Custom token, not `user_activation_key`.** Core's password-reset key (`get_password_reset_key`) must stay untouched for `/reset-password/`. Use dedicated user meta.
2. **Store only a hash of the token** (`hash('sha256', $token)`), compare with `hash_equals()`. Raw token exists only in the emailed URL.
3. **Single use + expiry.** Default TTL 24h (filter `damena_magic_link_ttl`).
4. **Do not consume the token on GET.** Email scanners (Outlook Safe Links, etc.) would burn the link. The link opens a confirm screen; the POST consumes it. With JS, the confirm form auto-submits so the UX still feels like one click.
5. **No auto-login at registration.** User exists in "pending password" state with a random 32-char password; access is granted by the magic link only.
6. **Backward compatibility:** a new widget control `registration_mode` = `one_time_link` (default) | `password` (legacy current flow). Existing Elementor pages keep working while the team migrates.

### 3.2 Data model

User meta (prefix `damena_`):

| Meta key | Purpose |
| --- | --- |
| `_damena_magic_token_hash` | SHA-256 of the current one-time token. |
| `_damena_magic_token_expires` | Unix timestamp. |
| `_damena_magic_token_created` | Unix timestamp (rate limiting / resend cooldown). |
| `_damena_pending_password` | `1` until the user creates a password. |
| `_damena_magic_redirect` | Safe `redirect_to` carried through the flow. |
| `damena_phone` | Normalized E.164 phone. |
| `damena_terms_accepted_at` | Existing consent timestamp. |
| `damena_quote_ref` | (Point 2) quote prefill token/snapshot reference. |

Core meta also set: `first_name`, `last_name`, `display_name`.

### 3.3 New class: `includes/accounts/class-damena-magic-link.php`

Namespace `Damena_Elementor_Widgets\Accounts`, singleton like the other classes.

Public API:

```php
issue( int $user_id, string $redirect_to = '' ): string|\WP_Error   // creates token, returns magic URL
consume( string $token, int $user_id ): \WP_User|\WP_Error          // validates + deletes token (single use)
resend( string $email ): bool                                       // rate-limited, anti-enumeration
is_pending_password( int $user_id ): bool
magic_url( int $user_id, string $token ): string                    // /register/?damena_magic=1&uid=..&token=..
```

Details:
- Token: `bin2hex( random_bytes( 32 ) )`.
- On `issue()`, overwrite any previous token (old links die).
- Expiry check with `time()`; expired tokens are deleted.
- Rate limit: transient `damena_magic_rl_{md5(email|ip)}`, max 3 sends / 15 min.
- Cleanup: optional daily WP-Cron event deleting pending users older than 30 days with no login.

### 3.4 Handler changes: `includes/accounts/class-damena-register-handler.php`

**`process_registration()`** (currently lines ~399-557) becomes mode-aware:

1. Guard + nonce (unchanged).
2. Read `reg_first_name`, `reg_last_name`, `reg_email`, `reg_phone`, `reg_accept_terms`.
3. Validate:
   - first/last name: trimmed, 1-100 chars (`mb_strlen`).
   - email: `sanitize_email` + `is_email` (keep RFC check of the contact forms).
   - phone: reuse `Damena_Contact_Forms::validate_and_normalize_phone($raw, '+62')` when available, otherwise a small shared fallback; store E.164.
   - terms: unchanged server-side check.
4. Duplicate email:
   - existing + pending → message "You already started registering. Check your email or resend the link."
   - existing + active → message "You already have an account" + login URL with `redirect_to`.
5. Create user: `wp_create_user( $username, wp_generate_password( 32, true, true ), $email )`, role `subscriber`, profile meta, terms meta, `_damena_pending_password = 1`, `_damena_magic_redirect` (validated via `Damena_Buyer_Accounts::sanitize_safe_frontend_redirect()`).
6. `issue()` the token and send the one-time login email.
7. **No `wp_set_auth_cookie()`** in this mode. Return `code => 'check_email'`, message "Check your inbox…", and `redirect_url` only when the widget is configured to redirect; otherwise the JS shows the check-email card in place.
8. Fire actions: keep `damena_register_form/user_registered`, add `damena_register_form/magic_link_sent`.

**Non-JS fallback** (`handle_post_fallback()`, lines ~283-334): on success redirect to `/register/?damena_reg_sent=1` (or configured URL) instead of the current success args.

**New handlers** (hooked on `init` 20, same pattern):
- `handle_magic_confirm()` - POST `damena_magic_confirm` + nonce: consume token, `wp_set_current_user`, `wp_set_auth_cookie( $user_id, true )`, redirect `/register/?create-password=1` (preserving `redirect_to` in user meta).
- `handle_resend()` - POST email → generic message always (anti-enumeration), rate-limited.
- `handle_set_password()` - POST/AJAX `damena_set_password`: requires pending user; min length from widget setting; confirm match; `wp_set_password()`; `wp_set_auth_cookie()`; delete token/pending meta; optionally `wp_destroy_other_sessions()`; redirect to stored safe redirect or `/products/`.
- AJAX action `damena_set_password` registered like the existing `damena_register_submit`.

**Email helpers:**
- `send_confirmation_email()` is reused in one-time-link mode with a new default HTML template ("Finish creating your account" + CTA to `{one_time_login_url}` + expiry note + "ignore if not you").
- Extend `replace_placeholders()` (lines ~794-835) with `{first_name}`, `{last_name}`, `{phone}`, `{one_time_login_url}`, `{create_password_url}`, `{expires_in}`.
- Default subject in magic mode: "Finish creating your Damena account".

### 3.5 Widget changes: `includes/widgets/class-damena-register-form.php`

**Form Fields section** (`register_content_fields_controls`, lines ~115-298):
- New `registration_mode` SELECT (One-Time Link / Password - legacy).
- First name / Last name / Phone labels + placeholders (dynamic-enabled, same pattern as email).
- Password field controls only shown in legacy mode or in the create-password state.
- Phone input: `type="tel"`, `inputmode="tel"`, `autocomplete="tel"`, placeholder `+62 812 3456 7890`. Optional later: reuse the dial-code select from contact forms.

**Render** (`render()`, lines ~2373-2669) - state machine:
1. If `?create-password` **and** logged-in **and** `_damena_pending_password` → render the **create-password card** (password + confirm + toggle + submit). This must run **before** the existing logged-in card check.
2. If `?damena_magic` → render the **confirm card** (nonce form, auto-submit button).
3. If `?damena_reg_sent=1` (or magic-mode success) → render the **check-email card** (message + resend form).
4. Existing error banners (`damena_magic_error=expired|invalid`).
5. Remaining states unchanged (register form, logged-in card).

Inputs get `value` from a new `resolve_prefill()` helper (Point 2) and keep the existing error/ARIA markup.

**Editor preview** (`preview_state`): add `sent` and `create_password` options; update `content_template()` accordingly.

**Additional Options:** `check_email_redirect` URL control, `password_created_redirect` URL control (default `/products/`), resend cooldown display.

### 3.6 Frontend assets

`assets/js/damena-register-form.js`:
- `validateField()` (line ~140): add rules for `reg_first_name`, `reg_last_name`, `reg_phone` (digits/`+`/spaces, min 7 digits), keep email/terms.
- `bindForm()` (line ~198): collect the new inputs, validate atomically on submit, focus the first invalid field.
- On success with `code === 'check_email'`: replace the form with the check-email card (server-rendered template cloned in the DOM) instead of `form.reset()`.
- Bind the create-password form (reuse the same module: `data-damena-form="create-password"`) and the resend form.
- Keep progressive enhancement: everything works without JS via POST + redirects.

`assets/css/damena-register-form.css`: styles for `.damena-register-form__sent`, `.damena-register-form__confirm`, `.damena-register-form__create-password` cards, matching existing Damena design tokens (`#10273C`, `#E4BE21`, `#F5EFE2`, `#D8CDB6`, radius 8/12/16, 44px touch targets).

### 3.7 Buyer accounts / routing

`includes/accounts/class-damena-buyer-accounts.php`:
- Add a `/login/` banner for `?damena_pw_created=1` (or keep the redirect to `/products/`).
- Keep `/register/` in the no-cache list (already there).
- No change needed to core auth routing; the magic flow uses its own meta keys.

### 3.8 Email template (default, magic mode)

Reuse the existing responsive table layout in `get_default_confirmation_email_html()` with:
- Heading: "Finish creating your account"
- Body: greeting by first name, "Click the button below to log in and create your password."
- Primary CTA → `{one_time_login_url}`
- Fallback raw URL in small text
- "This link expires in {expires_in} and can only be used once. If you did not request this, you can ignore this email."

### 3.9 Security checklist (Point 1)

- [ ] Token hashed at rest, `hash_equals()`, single use, TTL.
- [ ] GET never consumes the token (scanner-safe); POST requires nonce.
- [ ] `wp_safe_redirect()` everywhere; redirect targets validated with `sanitize_safe_frontend_redirect()`.
- [ ] Honeypot + Form Guard on register / resend / create-password.
- [ ] Rate limiting on issue/resend.
- [ ] No password or token in logs; generic responses for resend.
- [ ] `DONOTCACHEPAGE` + `nocache_headers()` on every state (already handled for `/register/`).
- [ ] Optional `Referrer-Policy: strict-origin-when-cross-origin` on register URLs carrying tokens.
- [ ] Pending accounts cleaned up by cron.

### 3.10 Edge cases

- Existing active account submits the form → clear login CTA, not a dead end.
- Pending account submits again → resend link, not a duplicate user.
- Token expired / reused / tampered → friendly error + resend form.
- User is already logged in as someone else when opening the link → confirm screen warns and requires logout or explicit continue.
- Mail fails (`wp_mail` false) → keep the pending user, show "we could not send the email" + resend, and log the failure.
- Elementor editor / preview → never runs live flow (existing `is_editor` checks).

---

## 4. Point 2 - Detailed Plan

### 4.1 Dependency to confirm in Elementor

The Request a Quote form must have an **Email action addressed to the user's email field** (autoresponder / "Email 2"). The disclaimer is appended only to that user-facing email, never to the admin notification. If the form currently only notifies the admin, add the autoresponder in the form settings first.

### 4.2 New class: `includes/forms/class-damena-quote-register-bridge.php`

Singleton, loaded from `class-plugin.php` only when both `feature_contact_forms` and `widget_register_form` are enabled.

Responsibilities:
1. Capture normalized quote values on `elementor_pro/forms/record/actions_before` (runs after validation, before Email actions).
2. Build the prefill payload + token.
3. Inject the disclaimer into the user-facing email.
4. Expose `resolve_prefill()` used by the register widget.

### 4.3 Capture

On `request_a_quote` only, read the record fields (`$record->get('fields')`) after `Damena_Contact_Forms` normalization:

```php
$full  = $fields['full_name']['value'];          // "Jane Doe"
$email = $fields['email']['value'];
$phone = $fields['field_5955389']['value'];      // E.164, e.g. +6281234567890
```

Split the full name: first token = `first_name`, remaining tokens = `last_name` (fallback: whole string as first name).

Payload:

```php
[
  'first_name' => ..., 'last_name' => ..., 'email' => ..., 'phone' => ...,
  'redirect_to' => home_url( '/my-account/' ),
  'quote_form'  => 'request_a_quote',
  'created_at'  => time(),
]
```

Store in transient `damena_qp_{token}` (30 days, filterable `damena_quote_prefill_ttl`), token = `bin2hex( random_bytes( 16 ) )`.

### 4.4 Link format

Recommended (privacy-safe):

```
https://site.test/register/?damena_prefill=8f3c...
```

Alternative if raw data must be visible in the URL (`damena_prefill_mode = signed_params`):

```
/register/?dm_first=Jane&dm_last=Doe&dm_email=jane%40x.com&dm_phone=%2B62...&dm_exp=...&dm_sig=<HMAC-SHA256>
```

HMAC over the canonical payload with `wp_salt('auth')`, validated with `hash_equals()`, expiry enforced. Both modes feed the same `resolve_prefill()`.

### 4.5 Disclaimer injection

In `apply_normalized_record_values()` (or the new bridge), after the payload is ready:

```php
add_filter( 'wp_mail', [ $this, 'inject_quote_register_disclaimer' ] );
```

`inject_quote_register_disclaimer( $atts )`:
- Only when a quote payload exists for this request.
- Only when one of the `to` addresses equals the submitted user email (never the admin address).
- Detect HTML by the `Content-Type` header or `<` in the message.
- If the body contains `{damena_register_url}` → replace it. Otherwise append at the end:
  - HTML: a small bordered notice block matching the Damena email design, with the text *"You can see your quote progress by registering your account using this link:"* and a CTA `Create your account` (`esc_url`, `esc_html`), plus the raw URL as fallback text.
  - Plain: `\n\nYou can see your quote progress by registering your account using this link: {url}`.
- Remove the filter after the matching email is processed (guard on `shutdown` too).

Why `wp_mail`: it is version-independent and works with PRO Elements without touching core. If the installed PRO Elements version exposes an email-message filter (e.g. `elementor_pro/forms/wp_mail_message`), prefer that hook and keep `wp_mail` as fallback - verify against the installed source during implementation.

If the submitted email already belongs to an account (`email_exists()`), the link points to `/login/?redirect_to=/my-account/` instead and the disclaimer says "log in" rather than "register".

### 4.6 Register prefill

`resolve_prefill()` in the register widget / bridge:
- Read `damena_prefill` (or signed params), validate mode + expiry.
- Sanitize/validate each value with the same rules as registration (email, phone E.164, names).
- Return `[ 'first_name', 'last_name', 'email', 'phone', 'redirect_to', 'token' ]` or empty.
- Render values into the inputs (`esc_attr`) + hidden `damena_prefill_token`.
- Show a small notice: "We pre-filled your details from your quote request. You can edit them before creating your account."
- Invalid/expired token → silently ignore (optionally show "prefill link expired").
- On successful registration: store `damena_quote_ref` + snapshot in user meta and delete the transient.

If the prefilled email already has an account, render a "You already have an account - log in to see your quote progress" CTA above the form.

### 4.7 Security & privacy (Point 2)

- Tokens are random, expiring, validated server-side; signed-params mode uses HMAC + expiry.
- Never echo raw URL values; always sanitize + escape.
- No cache on `/register/` (already enforced).
- Do not log PII or tokens.
- Transients cleaned by expiry; snapshot stored only after successful registration.

---

## 5. File Change Map

| File | Change |
| --- | --- |
| `includes/accounts/class-damena-magic-link.php` | **NEW** - token service, rate limit, pending state. |
| `includes/accounts/class-damena-registration-uniqueness.php` | **NEW** - field validation matrix, email/phone canonicalization, duplicate lookup, atomic registration locks, post-create reconcile. |
| `includes/forms/class-damena-quote-register-bridge.php` | **NEW** - quote capture, prefill token, email disclaimer. |
| `includes/accounts/class-damena-register-handler.php` | New fields/validation, pending user creation, magic confirm/resend/set-password handlers, new email template + tokens. |
| `includes/widgets/class-damena-register-form.php` | New fields/controls, state machine (sent / confirm / create-password), prefill, preview states. |
| `includes/forms/class-damena-contact-forms.php` | Reuse phone validator; (bridge class handles the rest). |
| `includes/accounts/class-damena-buyer-accounts.php` | Login banner for password created; reuse redirect sanitizer. |
| `includes/class-plugin.php` | Load new classes behind feature toggles; localize new config/messages. |
| `includes/admin/class-damena-admin-settings.php` | New toggles: `feature_magic_link_registration`, `feature_quote_register_bridge`; TTL/cooldown fields (optional). |
| `assets/js/damena-register-form.js` | New field validation, state handling, resend, create-password, AJAX. |
| `assets/css/damena-register-form.css` | Styles for new states. |
| `dev/mailpit/damena-mailpit.php` | **NEW** (dev only) - mu-plugin style local mailer: Mailpit SMTP override + local-only SMTP plugin parking. |
| `dev/mailpit/setup-local-mail.sh` | **NEW** (dev only) - installs/starts Mailpit, wires the mu-plugin, prints the UI URL. |
| `README.md`, `custom-damena-elementor-plugin.php` | Docs + version bump `2.5.0`. |

No PRO Elements or Elementor core files are modified.

---

## 6. Test Plan

Automated/lint (from README):

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
for f in assets/js/*.js; do node --check "$f"; done
```

Manual matrix (local WP with Mailpit or staging SMTP):

| # | Scenario | Expected |
| --- | --- | --- |
| 1 | Register with first/last/email/phone/terms | Check-email card; user pending; one email |
| 2 | Open magic link (GET) | Confirm screen, token still valid |
| 3 | Confirm (POST) | Logged in; `/register/?create-password=1` |
| 4 | Create password | Password saved; pending cleared; redirect |
| 5 | Reopen used link | "Invalid or expired" + resend |
| 6 | Expired token | Same, token deleted |
| 7 | Resend twice quickly | Rate-limited; generic message |
| 8 | Existing active email | Login CTA, no duplicate user |
| 9 | Pending email again | Resend path, no duplicate user |
| 10 | Non-JS (disable JS) full flow | Works via POST + redirects |
| 11 | Quote submit | Disclaimer appended to user email only |
| 12 | Quote email link | /register/ prefilled, editable |
| 13 | Tampered prefill token/params | Ignored, empty form |
| 14 | Quote from existing account email | Link goes to /login/?redirect_to=... |
| 15 | Honeypot on every new form | Banned/rejected |
| 16 | Elementor editor | Preview states render, no live flow |
| 17 | Cache headers | `/register/` no-cache in every state |
| 18 | Login/reset/account regression | Unchanged behavior |
| 19 | Contact form validation regression | Unchanged |
| 20 | Mobile/keyboard/SR | 44px targets, focus to first error, aria-live |
| 21 | Same phone, different email | Rejected with phone-used message + login CTA |
| 22 | Same email, different phone | Rejected with email-used message + login CTA |
| 23 | Same email typed with different case / `+tag` | Treated as the same account |
| 24 | Same phone in `0812...` vs `+62812...` | Normalized to E.164 and treated as the same number |
| 25 | Two parallel submissions (same email or phone) | Exactly one user created; the other gets a retry/duplicate message |
| 26 | Pending account resubmits same email/phone | Resend path, no second user |
| 27 | Duplicate audit of legacy users | Report lists conflicts, registration untouched until resolved |
| 28 | Delete account, register again with same email/phone | Allowed (no stale lock/claim) |
| 29 | Local site with Mailpit: register / quote / reset emails | All captured in Mailpit UI at `http://localhost:8025`, links work |
| 30 | Local site with an SMTP plugin active | SMTP plugin deactivated locally, mail lands in Mailpit, plugin restored when override is turned off |
| 31 | Staging/production with an SMTP plugin active | Plugin untouched, mail uses the real SMTP service |

---

## 7. Rollout & Backward Compatibility

1. Ship behind `registration_mode = password` default? Recommended: default `one_time_link` on new placements, keep the existing page on `password` until the new email template/domain is verified, then switch.
2. Configure SMTP/transactional email before enabling (wp_mail deliverability is the biggest real-world risk).
3. Update the Elementor `/register/` page once: choose mode, paste the email template, adjust labels.
4. Add the autoresponder Email action to the Request a Quote form if missing.
5. Bump `2.5.0`, update README, clear Elementor CSS cache (already done on activation).

---

## 8. Suggested Sequence & Rough Estimate

| Phase | Work | Estimate |
| --- | --- | --- |
| A | Magic link service + handler (data model, tokens, pending) | 0.5-1 day |
| B | Register widget fields/states + JS/CSS | 1-1.5 days |
| C | Create-password + resend + emails | 0.5-1 day |
| D | Quote bridge (capture, token, disclaimer) | 0.5-1 day |
| E | Prefill integration + existing-account handling | 0.5 day |
| F | QA matrix, Edge cases, docs | 1 day |
| | **Total** | **~4-6 dev days** |

---

## 9. Decisions (defaults chosen unless you object)

1. **Magic link:** confirm screen with JS auto-submit (scanner-safe). Default yes.
2. **Legacy password mode:** kept behind a control. Default yes.
3. **Prefill link:** opaque token in URL. Alternative signed raw params available.
4. **Post-password redirect:** quote users → `/my-account/`, everyone else → `/products/` (both configurable).
5. **Phone:** single tel input normalized to E.164 (`+62` default). Dial-code selector can be added later by reusing the contact form UI.
6. **Quote email for existing accounts:** link goes to login instead of register.
7. **Welcome email:** not added; the flow ends with a redirect + banner. Can be added later.

---

## 10. Addendum: Duplicate Email & Phone Prevention Plan

Goal: **no person can register the same email or the same phone number twice**, including concurrent submissions and format variations, while keeping existing accounts and the quote-prefill flow working.

### 10.1 Uniqueness rules

| Attempt | Result |
| --- | --- |
| Same email + same phone | Treated as the same person: if pending → resend link; if active → log in. No new user. |
| Same email, different phone | Rejected on email. |
| Different email, same phone | Rejected on phone. |
| Same email in different case (`Jane@X.com` vs `jane@x.com`) | Same identity (canonical lowercase compare). |
| Same phone in different formats (`0812...`, `+62 812...`, `62812...`) | Same identity after E.164 normalization. |
| Email alias variants (`jane+1@gmail.com`, `j.ane@gmail.com`) | Optional hardening: canonicalized for the duplicate check only (see 10.3). |

### 10.2 Canonical forms (single source of truth)

- **Email:** `strtolower( sanitize_email( trim( $raw ) ) )`. Store the canonical form in `user_email`; use `get_user_by( 'email', $canonical )` for lookups.
- **Phone:** `Damena_Contact_Forms::validate_and_normalize_phone( $raw, '+62' )` (already returns E.164). Store in `damena_phone`. All comparisons use the E.164 string.
- One helper pair (`normalize_email_for_uniqueness()`, `normalize_phone_for_uniqueness()`) is used by the register handler, the prefill resolver, the quote bridge, and the audit tool - never compare raw input.

### 10.3 Validation matrix (all fields, SSR + client)

| Field | Server | Client |
| --- | --- | --- |
| `reg_first_name` | required, trim/null-byte strip, 1-100 chars | required, min length |
| `reg_last_name` | required, 1-100 chars | required, min length |
| `reg_email` | required, `is_email` + TLD ≥ 2, max 254, no CR/LF, canonical, **unique** | type=email + RFC pattern (no uniqueness check) |
| `reg_phone` | required, valid dial code, 7-15 digits after E.164, **unique** | digits/`+`/spaces only, min 7 digits |
| `reg_accept_terms` | required, timestamp saved | required |
| `reg_password` / confirm (create-password state) | min length from widget, confirm match, `wp_set_password` | min length + match indicator |
| honeypot / nonce | empty / valid | n/a |

Duplicate checks stay **server-side only** (an AJAX "is this email taken?" endpoint would leak account existence). The client receives field-level errors from the submit response instead.

**Optional email-alias hardening** (`damena_normalize_email_for_uniqueness()` filter, default off): for `gmail.com`/`googlemail.com`, lowercase, strip dots and `+suffix`; for other domains strip `+suffix` only if enabled. Never alter the stored/communication address - only the comparison key.

### 10.4 Duplicate checks in `process_registration()` (in order)

1. **Format validation** of every field (10.3) - no DB lookup until the input is valid.
2. **Email owner lookup:**
   - owner has `_damena_pending_password` → return `code = pending_exists`, message "You already started registering. Check your email or resend the link." (offer Resend)
   - owner active → return `code = email_used`, message + login URL carrying `redirect_to`.
3. **Phone owner lookup** (`get_users([ 'meta_key' => 'damena_phone', 'meta_value' => $phone, 'number' => 1 ])`):
   - found → return `code = phone_used`, message "This phone number is already registered. Log in instead." (mask the email: `j***@example.com`). If the owner is pending, offer resend.
4. **Atomic lock** (race window): `add_option( 'damena_reg_lock_' . md5( 'e:' . $email ), time(), '', 'no' )` and the same for `'p:' . $phone`. `add_option` is atomic thanks to the unique `option_name` index. If either fails → release the one acquired, return `code = busy` ("Please wait a moment and try again."). Locks get a 5-minute TTL and are cleaned by cron.
5. **Create the user** (`wp_create_user`). If it returns `existing_user_email` → map to `email_used` (the DB unique index is the final email guarantee).
6. **Save meta** (`damena_phone`, names, pending flag).
7. **Post-create reconcile:** re-query email + phone owners; if another user shares the phone (or email), keep the oldest `user_id`, delete the just-created user (`wp_delete_user`) and return the duplicate error. This closes any window where a lock was stale/expired.
8. **Release locks in `finally`** - always, including on exceptions.

Email is additionally guaranteed by WordPress' unique index on `wp_users.user_email`; phone has no DB-level guarantee in user meta, hence the locks + reconcile. If the buyer base grows large, replace steps 4-7 with a custom table `{prefix}damena_registration_claims` (`email_hash` UNIQUE, `phone_hash` UNIQUE, `user_id`, `created_at`) - the strongest option, more work.

### 10.5 Where it lives

New class `includes/accounts/class-damena-registration-uniqueness.php`:

```php
normalize_email( string $raw ): string
normalize_phone( string $raw ): string|\WP_Error
find_email_owner( string $email ): ?\WP_User
find_phone_owner( string $phone ): ?\WP_User
acquire_locks( array $keys ): bool
release_locks( array $keys ): void
reconcile_after_create( int $user_id ): \WP_Error|null
```

Consumers: `Damena_Register_Handler` (submit + create-password), `Damena_Register_Form` (prefill + field messages), `Damena_Quote_Register_Bridge` (prefill email/phone already registered → show login CTA instead of the form), and the audit CLI.

### 10.6 UX handling

- Field-level messages mapped to `reg_email` / `reg_phone` in the existing `field_errors` response shape (no JS changes to the error renderer beyond adding the two inputs).
- When the email/phone already has an account: show a "Log in instead" CTA with `redirect_to` preserved (quote users land back on `/my-account/`).
- Pending account: show "Resend the link" instead of an error wall.
- Prefilled quote data that already exists: replace the register form with a "You already have an account" card (email exists) or a notice (phone exists).

### 10.7 Admin, migration & maintenance

- **Audit first:** WP-CLI `wp damena audit-duplicates` (and an optional table in Damena Elements settings) listing existing users sharing canonical email or phone. Resolve manually - never auto-delete.
- Backfill `damena_phone` for existing buyers where possible (e.g., from order meta if WooCommerce exists); leave empty otherwise.
- `deleted_user` hook removes any locks/claims so the email/phone can be reused.
- Optional: enforce phone uniqueness on wp-admin user create/edit via `user_profile_update_errors` (email is already enforced by core).
- Multisite is out of scope (per-site uniqueness would be documented if needed).

### 10.8 Phone storage note

`damena_phone` is the canonical key. If WooCommerce is added later, mirror it to `billing_phone` on save, but always read from `damena_phone` for uniqueness.

### 10.9 Estimate

+0.5-1 day (helper class, handler wiring, messages, audit CLI) and half a day of race-condition testing.

---

## 11. Addendum: Local Email Testing with Mailpit (and SMTP plugin handling)

Goal: every email the flows send (one-time login link, quote email with disclaimer, admin notifications, password reset) is captured locally by **Mailpit**, and any installed SMTP plugin is **deactivated only when the site runs locally** - never on staging or production.

### 11.1 Hard environment gate

- Read `wp_get_environment_type()` (`WP_ENVIRONMENT_TYPE` in `wp-config.php`). WordPress defaults to `production` when it is not set, so the whole dev mailer is a **no-op by default**.
- Enable only when the type is exactly `local`, further filterable via `damena_local_mailpit_enabled`.
- Every deactivation/override call sits behind this single guard; there is no code path that can park an SMTP plugin on a non-local site.

### 11.2 Mailpit setup (developer machine)

- macOS: `brew install mailpit` then `mailpit` (SMTP `127.0.0.1:1025`, UI `http://localhost:8025`) - or `mailpit --smtp 0.0.0.0:1025 --listen 0.0.0.0:8025` when WordPress runs in a container/VM.
- Docker alternative: `docker run -d --name mailpit -p 1025:1025 -p 8025:8025 axllent/mailpit`.
- Host/port are overridable with `DAMENA_MAILPIT_HOST` / `DAMENA_MAILPIT_PORT` constants for Local by Flywheel, DDEV, or Docker setups.

### 11.3 WordPress wiring (dev-only mu-plugin)

`dev/mailpit/damena-mailpit.php` (copied into `wp-content/mu-plugins/` by the setup script - not shipped in the production plugin zip):

```php
if ( 'local' !== wp_get_environment_type() || ! apply_filters( 'damena_local_mailpit_enabled', true ) ) {
    return;
}

add_action( 'phpmailer_init', function ( $phpmailer ) {
    $phpmailer->isSMTP();
    $phpmailer->Host       = defined( 'DAMENA_MAILPIT_HOST' ) ? DAMENA_MAILPIT_HOST : '127.0.0.1';
    $phpmailer->Port       = defined( 'DAMENA_MAILPIT_PORT' ) ? (int) DAMENA_MAILPIT_PORT : 1025;
    $phpmailer->SMTPAuth   = false;
    $phpmailer->SMTPSecure = '';
    $phpmailer->Timeout    = 5;
}, 999 ); // run after any SMTP plugin hook that might survive
```

- No authentication, no TLS - Mailpit accepts everything.
- Optional From override (`noreply@damena.local`) so test mail never claims a real domain.
- `wp_mail_failed` is logged as a notice so a wrong port is obvious immediately.
- This works whether mail comes from our plugin's `wp_mail()` calls or PRO Elements' Email action.

### 11.4 SMTP plugin detection & local-only deactivation

- Detection uses an explicit allowlist of plugin files (safer than a name regex), checked with `is_plugin_active()`:
  WP Mail SMTP (`wp-mail-smtp/wp_mail_smtp.php`), Post SMTP (`post-smtp/postman-smtp.php`), Easy WP SMTP, FluentSMTP, SendGrid, Mailgun, Brevo/Sendinblue, MailerSend, Amazon SES, SMTP2GO, Gmail SMTP plugins, generic `wp-smtp` variants. Unknown "smtp" plugins are listed in the notice but not parked automatically.
- When local + enabled:
  1. Store the currently active list in the option `damena_mailpit_parked_smtp_plugins` (plugin file => version).
  2. `deactivate_plugins( $files, true )` (silent; load `wp-admin/includes/plugin.php` if needed).
  3. Show an admin notice: "Local only: WP Mail SMTP was deactivated so Mailpit captures email. It will be restored when the local override is disabled."
- Restore: on `admin_init`, if the parked list exists and the site is **not** local (or the override was turned off), `activate_plugins()` the ones still installed, then delete the option. Plugin settings and credentials are never touched.
- If the team prefers zero auto-deactivation, the priority-999 `phpmailer_init` override alone already routes mail to Mailpit; the parking step is then disabled with `add_filter( 'damena_local_mailpit_park_smtp', '__return_false' )`. Both are in the plan; the user-facing behavior requested is parking.

### 11.5 Setup script

`dev/mailpit/setup-local-mail.sh`:
1. Verify `mailpit` exists (hint `brew install mailpit` if not) and start it in the background if the ports are closed.
2. Symlink/copy `damena-mailpit.php` into `wp-content/mu-plugins/`.
3. Print `http://localhost:8025` and a `wp eval 'wp_mail(...)'` smoke-test command.

### 11.6 Verification flow

1. `wp eval 'wp_mail( "dev@example.com", "Mailpit test", "Hello" );'` → message appears in the UI.
2. Register on `/register/` → one-time login email captured; click its link from Mailpit and finish the flow.
3. Submit the Request a Quote form → user email captured **with the register disclaimer**, admin email captured **without** it.
4. Trigger `/reset-password/` and a failed login → emails captured, no real mail sent.
5. Confirm no SMTP plugin is active locally and all are still active on staging/production.

### 11.7 Safety checklist

- [ ] Default environment is production → feature inert.
- [ ] Deactivation only inside the `local` guard; restore path implemented.
- [ ] SMTP plugin settings/credentials untouched; no data deleted.
- [ ] Dev mailer excluded from production releases (lives under `dev/`).
- [ ] Admin notice states which mailer is active.
- [ ] CI and other environments skip the mailer entirely.

### 11.8 Estimate

0.5 day (mu-plugin, setup script, notice, verification).

---

## 12. Addendum: Playwright E2E Testing on the Local Site (with Evidence)

Goal: end-to-end proof that the new registration, magic-link, create-password, duplicate-guard, and quote-prefill flows work on a real local WordPress site, with machine-checked assertions and stored evidence artifacts.

### 12.1 Readiness evidence (checked now)

```
Node        v24.15.0          available
npm         11.12.1           available
Playwright  1.66.1           available via npx
Local WP    not reachable     ports 80/8080/8000/10000/10001/8888 checked
Mailpit     not running      http://127.0.0.1:8025 not reachable
```

Conclusion: the tooling is ready, but **E2E evidence cannot be produced yet** - the features are not implemented and no local WordPress site is running in this workspace. Evidence (12.7) is generated as soon as the implementation lands and the local site + Mailpit are up.

### 12.2 Test project layout (dev only, excluded from the plugin zip)

```
dev/e2e/
├── package.json                 # @playwright/test, dotenv
├── playwright.config.ts
├── fixtures/
│   ├── wp.ts                    # WP-CLI helpers: create/delete test users, clear transients
│   └── mailpit.ts               # Mailpit API client + link extractor
├── tests/
│   ├── register-magic-link.spec.ts
│   ├── register-password.spec.ts      # legacy mode
│   ├── create-password.spec.ts
│   ├── duplicate-guard.spec.ts
│   ├── quote-prefill.spec.ts
│   └── responsive-a11y.spec.ts
├── scripts/
│   ├── reset-test-users.sh      # wp user delete $(wp user list --search=...) ...
│   └── summarize-evidence.mjs   # writes artifacts/<run>/summary.md
└── artifacts/                   # git-ignored
```

### 12.3 Playwright configuration

- `baseURL` from `WP_BASE_URL` (e.g. `http://damena.local` or `http://localhost:10000`) - never hardcoded, never production.
- `use.trace = 'retain-on-failure'`, `video = 'retain-on-failure'`, `screenshot = 'only-on-failure'`; plus explicit `page.screenshot()` calls at named steps for the happy paths.
- Reporters: `list`, `html` (open with `npx playwright show-report`), `junit` for CI.
- Projects: `chromium-desktop` and `webkit-mobile` (iPhone 13 viewport) to cover the responsive register page.
- `retries: 1` locally, workers 1 (registration tests share the user table).
- Global setup: assert `WP_BASE_URL` responds with a WordPress page and Mailpit responds on `MAILPIT_URL`; abort with a clear message otherwise (no silent false passes).

### 12.4 Stable selectors (small markup change to plan for)

Add `data-testid` attributes in the register widget markup: `damena-register-form`, `reg-first-name`, `reg-last-name`, `reg-email`, `reg-phone`, `reg-terms`, `reg-submit`, `reg-sent-card`, `reg-resend-form`, `magic-confirm-form`, `magic-confirm-submit`, `create-password-form`, `cp-password`, `cp-confirm`, `cp-submit`, `prefill-notice`, `reg-banner`. No CSS-class coupling in tests.

### 12.5 Test specs (assertions, not just clicks)

| Spec | Steps | Assertions |
| --- | --- | --- |
| `register-magic-link` | Open `/register/`, fill all fields, submit | Sent card visible; no new user has a usable password; Mailpit received exactly 1 email to the test address |
| `create-password` | Extract magic link from Mailpit HTML via API, open it, confirm, submit password | Redirect to `/register/?create-password=1`; login cookie set; after submit redirect to `/products/`; password works on `/login/` |
| `register-password` (legacy) | Same as current flow | Old behavior unchanged |
| `duplicate-guard` | Register email A + phone P; then (a) same email/new phone, (b) new email/same phone, (c) phone in `0812...` format | Each rejected with the right field error; user count unchanged (WP-CLI count before/after) |
| `quote-prefill` | Submit the Request a Quote form, fetch the user email from Mailpit, open the register link | Disclaimer text present; fields prefilled exactly (name split, E.164 phone); values editable; tampered token ignored |
| `responsive-a11y` | Mobile viewport, keyboard-only path, axe scan (optional `@axe-core/playwright`) | No critical axe violations; focus moves to first invalid field; 44px targets |

Mailpit helper: `GET {MAILPIT_URL}/api/v1/messages?query=to:{email}`, then `GET /api/v1/message/{ID}`; poll with `expect.poll` up to 15s (SMTP is async); extract the first `href` matching `/register/`.

### 12.6 Data hygiene

- Test identities always use the reserved domain `@example.test` and phone `+6200000000NN`.
- `reset-test-users.sh` deletes them via WP-CLI before/after the run so duplicate-guard tests start clean.
- Never point `WP_BASE_URL` at staging/production; the config refuses non-local hosts unless `ALLOW_NON_LOCAL_E2E=1`.

### 12.7 Evidence protocol (what "evidence" means here)

Each run writes to `dev/e2e/artifacts/<timestamp>/`:

1. `playwright-report/` - HTML report (pass/fail per spec, duration).
2. `junit.xml` - machine-readable results.
3. `screenshots/` - named captures: `01-register-filled.png`, `02-check-email.png`, `03-email-in-mailpit.png`, `04-magic-confirm.png`, `05-create-password.png`, `06-success.png`, `07-prefilled-from-quote.png`, `08-duplicate-phone-error.png`.
4. `mailpit/` - JSON snapshots of every captured email (subject, to, from, HTML body).
5. `traces/` + `videos/` for failures.
6. `summary.md` - generated table: spec, status, duration, artifact links.

Sharing: the HTML report and screenshots can be zipped and attached to the PR/ticket; `summary.md` is pasted into the final report. Until the implementation exists this document only defines the evidence contract - it is filled in by the first real run.

### 12.8 Commands

```bash
cd dev/e2e
npm ci
npx playwright install --with-deps chromium webkit
WP_BASE_URL=http://damena.local MAILPIT_URL=http://127.0.0.1:8025 npm run test:e2e
npx playwright show-report artifacts/<timestamp>/playwright-report
```

### 12.9 CI (optional)

GitHub Actions job with a `mailpit` service container, a WP test site (wp-env or a prebuilt DB), `WP_BASE_URL` from the environment, and the HTML report uploaded as an artifact for every run.

### 12.10 Estimate

1 day (config + fixtures + 6 specs + evidence script) once the features are implemented.

