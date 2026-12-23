# AI configurator test screen: how to run a test

For perf, QA, product and support. This is an internal test screen on a feature branch, not a released feature.

## Before you start

1. Define the address of the service in `wp-config.php`:

   ```php
   define( 'WP_ROCKET_AUTOCONFIG_URL', 'https://your-service.example.com' );
   ```

   It must be an `https://` address, without a user name or password. The plugin has a built-in address, but it is empty until the service is published, so the constant is required for now. Without a usable address the Auto-config test block is hidden, unless another reason (HTTPS, Application Passwords, MCP Adapter, multisite) applies, in which case that reason shows. An invalid value (not `https://`, or containing a user name or password) is ignored and logged once in the WP Rocket debug log (with `WP_ROCKET_DEBUG` on), by constant name only.
2. The site needs a WP Rocket license (email and key) that includes the AI auto-configuration, HTTPS, WordPress Application Passwords enabled, and the MCP Adapter plugin active. The license right comes from wp-rocket.me (`can_use_ai_configurator`); an expired license or a reseller license does not have it. On a test site whose license data does not carry it yet, add `define( 'WP_ROCKET_AUTOCONFIG_FORCE_ENTITLED', true );` to `wp-config.php`: it only shows the block, wp-rocket.me still refuses a license without the right. Never use it in production.
3. For local testing without HTTPS, add `define( 'WAP_CLIENT_DEV_MODE', true );` to `wp-config.php`. It skips only the HTTPS check. Never use it in production.
4. On a multisite network, WP Rocket must be network-activated, and the test runs as the AI support agent.

## Run a test

Open the WP Rocket dashboard and find the **Auto-config test** block.

1. Read the warning: a test really changes the WP Rocket options of the site and affects visitors until it ends.
2. Tick the consent box. The service uses your account, through a temporary application password, to change the options. You can withdraw the consent by unticking the box.
3. Optional, **Options to test**: one option per line, or separated by commas. Empty means everything the service recommends.
4. Optional, **Extra pages**: one path or address of this site per line. The homepage is always tested.
5. Click **Start the test**.
6. Click **Refresh** to read the state of the job. Nothing refreshes by itself.
7. Click **Cancel the test** to stop a running job. The service then restores the site.

The **Last tests** table lists the recent jobs with their state, step and summary.

## Open the log

**Open log** opens a new tab in plain text. It shows `Job` (the job id), `Started`, `State`, then the answer of the service for that job as pretty-printed text.

- It is read live from the service: the plugin keeps no log. The service must be up and still know the job.
- `State` is the state saved by the plugin. It can say Running while the service answer says succeeded, until you click **Refresh** on the dashboard.
- The license key is replaced by `[redacted]`. The plugin never stores the application password and the service is not expected to return it; the scrubber removes the license key, not the password.
- The link is the REST route `GET /wp-json/wp-rocket/v1/auto-config/jobs/<job id>/log?_wpnonce=<nonce>`. It lives as long as a WordPress REST nonce (about 12 to 24 hours): after that WordPress answers a 403 (`rest_cookie_invalid_nonce`), so reload the settings page and click **Open log** again.
- A visitor who is logged out gets a 401 and a user who cannot manage WP Rocket gets a 403, both as JSON from WordPress.
- A very large log (2 MiB or more) is not shown: read it with the service API. The 10 second timeout and the 2 MiB size limit are first guesses that may be adjusted.
- Anyone who can manage WP Rocket on the site can read the log of any job of the site.

Plain texts you can meet instead of the log:

- "The service could not be reached." The service is down or the address is wrong.
- "The service did not answer in time or the connection dropped. The outcome is unknown."
- "The log is too large to show here; read it with the API."
- "The service does not have this job, or it belongs to another license or site (404)." All these cases give the same text.
- "This is not a valid job id." (400) and "This job is not in the list of this site." (404).
- The reason no sign-in token could be had (400), for example a missing consent, no license, or wp-rocket.me refusing the license or not answering. Nothing is sent to the service then.

The answer is plain text (`Content-Type: text/plain; charset=utf-8`, `X-Content-Type-Options: nosniff`) and its HTTP status follows the case (200, 400, 404, 413, 502 or 504).

## The Logs page (Tools > Logs)

The **Logs** entry of the **Tools** group of the menu lists up to 50 tests, the most recently started first, with the date and time in the site timezone and an **Open log** button. It is shown to the users who can manage WP Rocket. It has no Save button.

**Open log** opens the readable log of the service in a new tab, as plain text: the same route as above with `format=text`, `GET /wp-json/wp-rocket/v1/auto-config/jobs/<job id>/log?format=text&_wpnonce=<nonce>`. The dashboard link has no `format` and keeps showing the pretty-printed answer described above; `format` accepts `json` (the default) or `text`, anything else is refused with a 400.

- The times in the log are in UTC. Option ids are named with the words of the settings page ("Enable for iframes and videos" instead of `lazyload_iframes`), only in the lines that list options (the labels are the ones of the settings page, and of the support data for `emoji` and `minify_google_fonts`); the other lines are shown as the service wrote them.
- The license key is replaced by `[redacted]`, and the plugin keeps nothing of the log.
- For developers: `tests/Fixtures/inc/Engine/AutoConfig/OptionLabels/feature-catalog.json` is a pinned copy of the `feature-catalog.json` of the service. Refresh it when the service adds options, so the test that checks every option has a label keeps covering them.
- The service must support readable logs (`GET /jobs/<id>/log`). With an older service, or when the job is gone, the tab says "This log is not available: the job is no longer on the service, or the service does not support readable logs yet." (404).
- A log opened after the session expired needs a reload of the Logs page first (the link carries a REST nonce).
- A job without a service job id is listed without the button.

## What the service gets when a test starts

Next to the pages and options, the start sends a `context`: who started the test (user id and role only), the WordPress, PHP, WP Rocket and theme versions, the active plugins (name and version, at most 200) and the hosting when it is recognized. It is shown at the top of the readable log. The role is the first role of the user, or `no role` for a user who has no role on the site (the service requires a role next to the user id). The rules of the service, which the plugin applies to every text before sending it: 1 to 120 characters (UTF-16 units) of letters, digits, spaces and `. _ + / ( ) -`, in NFKC form, without an `@`, a `://`, or a whole text that looks like a key (32 or more letters, digits and `+/_-` with at least one of each). At most 200 plugins and 16384 bytes of JSON. A part that cannot be made valid is left out. If the service still refuses a field of the context (a 400 naming a `context` field), the start is sent once more without it. The context is built before the application password is created, so a failure there leaves nothing behind. Without the PHP `intl` extension, only ASCII characters are kept in these texts.

## Filters for developers

Three filters change what a test uses. Each list is checked after the filter, and an empty or unusable result gives back the list chosen by the plugin.

- `rocket_auto_config_targets`: the pages to test (`id` and `url` of this site, the homepage first, 10 at most).
- `rocket_auto_config_coming_soon_options`: the options left out of the test and listed as "Coming soon" in the last step of the test screen (Delay JavaScript execution and Remove Unused CSS by default). The screen lists this list, without the options `rocket_auto_config_options` adds. Remove an option to test it: it is then tested and no longer listed. It is still a recommendation the plugin has to list.
- `rocket_auto_config_options`: the options sent to the service. It runs after the refused options and the "Coming soon" options were removed, so it has the last word on which options are tested. Only strings of letters, digits, `_` and `-` (100 characters at most) are kept, duplicates are dropped (the first stays), the order is kept and 100 options at most are sent. It also runs when the plugin has no list (for example without finished recommendations), so a developer can supply options there.

Example: test Remove Unused CSS, which the plugin leaves out.

```php
add_filter(
	'rocket_auto_config_options',
	function ( $options ) {
		$options[] = 'remove_unused_css';

		return $options;
	}
);
```

Caveats of `rocket_auto_config_options`:

- The refused options are not removed again. The service answers 400 (`unknown_option`) and the whole test fails for any option id it does not know, a typo that passes the id pattern included. `optimize_css_delivery`, `delay_js_execution_safe_mode`, `minify_concatenate_js`, `plugin_imagify` and `plugin_rocketcdn` are not in its catalog, so do not add them. The developer is responsible for the options.
- The launcher screen has a row only for the options of the dashboard recommendations. An option added by the filter is tested, but has no row there.
- An option of the "Coming soon" list that the filter adds is sent and tested: the screen does not list it as "Coming soon" any more, and its result is shown with the other tested settings. Save does not write it.
- The filter may run more than once per request, so a callback must be fast and free of side effects.
- It is meant for internal tests, not a setting for customers.

## Limits and good to know

- A test that lasts more than 1 hour cannot restore the site. When the settings page is opened (or Start is pressed) the plugin asks the service first: a test the service finished keeps its result, and only the others are marked as abandoned. The library refuses the password after 1 hour.
- If a start does not get an answer in time, press **Start** again: the same request is sent again, so you get the test if it started, and it starts now if the first request never arrived. It never starts a second test. If that second press gets no clear answer either (service busy or unreachable), the start is kept and you can press **Start** again later. If the sign-in of the first start is gone (about 50 minutes after it, or after a cache flush), Start cannot resend it and stays locked until the time shown, so the password of a test that may be running is never replaced. For other users, Start stays locked for 1 hour (the block shows the time it is available again), because the service may have started the job.
- Only one job can run per site. If one started elsewhere (for example with Postman) with the same license is running, **Start** shows that job instead of starting a new one. If it was started with another license, Start says the site is busy. A refused start removes only the password created for it. If the answer leaves it unknown whether the job was created (no connection, a server error other than 503, or an answer that cannot be read), the start and its password are kept as after a timeout: press **Start** again to find the job.
- A site is its domain: two WordPress installs in subdirectories of the same domain (`example.com/a` and `example.com/b`) on the same license share their jobs, and only one of them can run a test at a time. This is accepted for the beta.
- If the site stops qualifying while a test is active (the license expires, Application Passwords are disabled, the MCP Adapter is deactivated), the test card stays, with its steps and **Cancel**, and says why a new test cannot start. Start stays off. wp-rocket.me still issues the sign-in to check or cancel a test for an expired license.
- Clicking Start records the consent of the user. The test is checked, cancelled and its log read with the sign-in of the user who opens the page, so a user who never started a test cannot cancel or read the log of a test another user started. A cancel that could not be sent (for example without consent) leaves the test as it was: it is not marked "Cancel failed".
- The temporary password is listed in **Users > Profile > Application Passwords** (named `WP Rocket auto-config test`). You can remove it there. Without a visit to the settings page, the password of a finished or stale job stays listed until the next settings page load.
- Deactivating WP Rocket during a test revokes the password, so the options are not restored.
- On a network, jobs saved on the other sites are not removed when WP Rocket is uninstalled.
- On a multisite network, removing the password removes the `WP Rocket auto-config test` passwords on every site, so every job on the other sites must be finished or abandoned first.
