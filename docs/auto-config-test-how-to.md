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

## Limits and good to know

- A test that lasts more than 1 hour cannot restore the site. When the settings page is opened (or Start is pressed) the plugin asks the service first: a test the service finished keeps its result, and only the others are marked as abandoned. The library refuses the password after 1 hour.
- If a start does not get an answer in time, press **Start** again: the same request is sent again, so you get the test if it started, and it starts now if the first request never arrived. It never starts a second test. If that second press gets no clear answer either (service busy or unreachable), the start is kept and you can press **Start** again later. If the sign-in of the first start is gone (about 50 minutes after it, or after a cache flush), Start cannot resend it and stays locked until the time shown, so the password of a test that may be running is never replaced. For other users, Start stays locked for 1 hour (the block shows the time it is available again), because the service may have started the job.
- Only one job can run per site. If one started elsewhere (for example with Postman) with the same license is running, **Start** shows that job instead of starting a new one. If it was started with another license, Start says the site is busy. A refused start removes only the password created for it. If the answer leaves it unknown whether the job was created (no connection, a server error other than 503, or an answer that cannot be read), the start and its password are kept as after a timeout: press **Start** again to find the job.
- A site is its domain: two WordPress installs in subdirectories of the same domain (`example.com/a` and `example.com/b`) on the same license share their jobs, and only one of them can run a test at a time. This is accepted for the beta.
- If the site stops qualifying while a test is active (the license expires, Application Passwords are disabled, the MCP Adapter is deactivated), the block shows why a new test cannot start, but keeps the consent, the status, **Refresh**, **Cancel** and the list of tests, so the active test can still be followed and cancelled. wp-rocket.me still issues the sign-in to check or cancel a test for an expired license.
- A cancel that could not be sent (for example without consent) leaves the test as it was: it is not marked "Cancel failed".
- The temporary password is listed in **Users > Profile > Application Passwords** (named `WP Rocket auto-config test`). You can remove it there. Without a visit to the settings page, the password of a finished or stale job stays listed until the next settings page load.
- Deactivating WP Rocket during a test revokes the password, so the options are not restored.
- On a network, jobs saved on the other sites are not removed when WP Rocket is uninstalled.
- On a multisite network, removing the password removes the `WP Rocket auto-config test` passwords on every site, so every job on the other sites must be finished or abandoned first.
