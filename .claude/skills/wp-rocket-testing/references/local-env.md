# Running WP Rocket checks locally

All PHP checks (phpunit, PHPStan, PHPCS) run inside the wp-env tests container, never with a local PHP
binary (AGENTS.md → Project Configuration). CI stays the final gate.

## Boot and exec

```bash
bash bin/dev-up.sh                     # or: npx @wordpress/env start
docker ps --format '{{.Names}}' | grep tests-wordpress
docker exec -w /var/www/html/wp-content/plugins/wp-rocket <tests-wordpress container> composer test-unit
```

The env's files and WordPress test library live in `~/.wp-env/wp-env-wp-rocket-<hash>/`.

## Make a local run match CI

1. **Patch the generated `wp-tests-config.php`** at
   `~/.wp-env/wp-env-wp-rocket-<hash>/tests-WordPress-PHPUnit/tests/phpunit/wp-tests-config.php`.
   wp-env writes its own, CI uses WordPress's sample. Re-patch after every `wp-env start`.
   - `WP_TESTS_DOMAIN`, `WP_SITEURL`, `WP_HOME` → `example.org` (many tests assert example.org URLs).
   - `WP_ENVIRONMENT_TYPE` → `production` (`local` makes RocketCDN short-circuit and ~26 tests fail).
2. **Use a fresh test database for each run.** The default test DB is shared with the wp-env tests site
   and keeps state between runs, so a local run can fail where CI passes, or the reverse. Drop and create
   `wordpress_test` on the `tests-mysql` container (root / password), then pass it in:
   ```bash
   docker exec -e WORDPRESS_DB_NAME=wordpress_test -e WORDPRESS_TABLE_PREFIX=wptests_ \
     -w /var/www/html/wp-content/plugins/wp-rocket <container> composer test-integration
   ```
3. **Memory:** `composer test-*` starts phpunit with a 128M limit, and `-d memory_limit` on composer
   doesn't reach it. For full suites run the script's phpunit command directly with
   `php -d memory_limit=1G vendor/bin/phpunit …`.
4. **Run the unit suite as a non-root user** (`docker exec -u 1000 …`). As root it stops silently at
   `Test_ServeCacheFile` (root can read a `chmod 000` file, so production code reaches `exit`).
5. **Never run two phpunit processes at once.** They share one database and deadlock on `wp_options`.
   Start long runs detached (`docker exec -d`) rather than as a backgrounded tool call.

The local tests DB is MariaDB, CI is MySQL 8: see "Integration tests and BerlinDB tables" in `SKILL.md`.

## Worktrees

wp-env mounts the main checkout, so a `.claude/worktrees/<name>` checkout is visible inside the container
at `…/plugins/wp-rocket/.claude/worktrees/<name>`.

- Give the worktree its own `vendor/`, never a symlink to the main one (the autoloader would map
  `WP_Rocket\` to the main `inc/` and test the wrong code):
  `composer install --no-scripts --no-interaction` in the worktree, without copying a lock file.
- Delete the untracked `inc/Dependencies/ActionScheduler/{AGENTS,CLAUDE}.md` it leaves.

## Known local-only problems

- **Stale PHPStan cache:** errors in files your diff doesn't touch (e.g. "Constant WP_NINUKIS_WP_NAME not
  found") can come from the shared `/tmp/phpstan` reflection cache. `clear-result-cache` isn't enough;
  rerun with a throwaway config (`includes: [phpstan.neon.dist]`, `parameters: tmpDir: /tmp/phpstan-<tag>`).
- **Stale classmap:** after switching branches the site can fatal with
  `add_subscriber(): Argument #1 … string given`. Run `composer dump-autoload --no-scripts` in the container.
- **` D licence-data.php` in `git status`:** WP Rocket deletes that file at runtime
  (`inc/functions/options.php`). Restore it with `git checkout -- licence-data.php`; never commit the deletion.
- **`composer update -W`** re-runs Mozart on the vendored packages and rewrites committed files under
  `inc/Dependencies/`. Restore with `git checkout -- inc/Dependencies/`.

## Changing the vendored JS minifier

Unit fixtures aren't enough for `inc/Dependencies/Minify/JS.php`. Minify a real corpus (unminified
`wp-includes/js/**`, `wp-admin/js/*.js` from the container) with the develop and patched versions, check
the output with `acorn` (in `node_modules`) and `node --check`, and fuzz with generated programs comparing
develop and branch output. A fallback must redo the whole file without the new pattern, not one literal.
