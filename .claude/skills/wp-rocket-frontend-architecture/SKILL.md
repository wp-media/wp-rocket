---
name: wp-rocket-frontend-architecture
description: Use this skill when changing admin JavaScript, CSS, or HTML/Twig templates in WP Rocket.
---

# WP Rocket — Frontend Architecture

Guidelines for JavaScript, CSS, and template changes in WP Rocket's admin UI.

## Core principles

- No jQuery — use native DOM APIs only.
- No inline event handlers (`onclick`, `onchange`, etc.) — use `addEventListener`.
- No unsafe `innerHTML` assignments — use `textContent` or `createElement`/`appendChild`.
- Use event delegation where appropriate (admin pages can load content dynamically).

## Admin settings UI

- Settings page templates live in `views/`.
- JS for the settings page lives in `assets/js/`.
- Use `wp_localize_script` to pass PHP data to JS — never inline `<script>` blocks with data.
- Nonces must be localized — never hardcoded.
- New JS entry points must be registered and enqueued through a Subscriber.

## AJAX / REST

- Use the built-in `wp.apiFetch` for REST calls (`wpr-admin` depends on `wp-api-fetch`, and core adds the REST nonce). Do not hand-roll `fetch` with a localized nonce for REST routes.
- Use `wp.ajax` for legacy AJAX (`admin-ajax.php`) if already present in the area.
- Always handle errors explicitly — no silent failures.

## Admin JS structure

- Admin JS in `src/js/global` is written as ES classes with a constructor and a static `run()` bootstrap, as in `rocketcdn-subscription-polling.js` and `mixpanel.js`. Do not write a large closure of free functions sharing mutable state.
- Keep three concerns apart, as separate classes or clearly separated sections: the API layer (requests and response checks), the view (DOM references and rendering, no fetch, no state) and the controller (state, actions and event wiring). The view absorbs the null guards of the DOM lookups.
- Visible strings are never hardcoded in the JS: build them in PHP with `__()` (text domain `rocket`) and pass them through the existing `rocket_ajax_data` localization (`rocket_localize_admin_script` filter) or `wp.i18n`.
- Code style matches the existing files: tabs, and spaces inside parentheses (`fn( arg )`).
- After changing the source, rebuild with `npm run build:js` and commit `assets/js/wpr-admin*.js(.map)` on their own, in a separate commit.

## Structural expectations

- JS files live under `assets/js/`.
- CSS files live under `assets/css/`.
- No new global variables — use module patterns or data attributes to share state.
