# AI configurator test screen: how to run a test

For perf, QA, product and support. This is an internal test screen on a feature branch, not a released feature.

## Before you start

1. Define the address of the service in `wp-config.php`:

   ```php
   define( 'WP_ROCKET_AUTOCONFIG_URL', 'https://your-service.example.com' );
   ```

   It must be an `https://` address, without a user name or password. Without it the screen says what is missing.
2. The site needs a WP Rocket license (email and key), HTTPS, WordPress Application Passwords enabled, and the MCP Adapter plugin active.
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

**Open log** opens a new tab with the job id, the start time, the state and the full answer of the service for that job.

- It is read live from the service: the plugin keeps no log. The service must be up and still know the job. If not, the tab says so in a few words.
- The license key is replaced by `[redacted]`. The plugin never stores the application password and the service is not expected to return it; the scrubber removes the license key, not the password.
- The link works for a short time. If it has expired, go back to the dashboard and click **Open log** again.
- A very large log (2 MiB or more) is not shown: read it with the service API. The 10 second timeout and the 2 MiB size limit are first guesses that may be adjusted.
- Anyone who can manage WP Rocket on the site can read the log of any job of the site.

## Limits and good to know

- A test that lasts more than 1 hour cannot restore the site. The plugin marks it as abandoned when the settings page is opened, and the library refuses its password after 1 hour.
- If a start does not get an answer in time, Start stays locked for 1 hour (the block shows the time it is available again), because the service may have started the job.
- A job started elsewhere (for example with Postman) for this site loses its password when you click **Start**, because only one job can run per site.
- The temporary password is listed in **Users > Profile > Application Passwords** (named `wpr-ai-auto-config`). You can remove it there. Without a visit to the settings page, the password of a finished or stale job stays listed until the next settings page load.
- Deactivating WP Rocket during a test revokes the password, so the options are not restored.
- On a network, jobs saved on the other sites are not removed when WP Rocket is uninstalled.
- On a multisite network, removing the password removes the `wpr-ai-auto-config` passwords on every site, so every job on the other sites must be finished or abandoned first.
