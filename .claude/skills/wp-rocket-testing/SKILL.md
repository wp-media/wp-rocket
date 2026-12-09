---
name: wp-rocket-testing
description: Use this skill when writing, fixing or reviewing PHPUnit tests in WP Rocket, when running the unit or integration suites locally, or when a test passes locally but fails on CI. It adds WP Rocket's test layout, helpers and CI-only traps on top of gas-wordpress-engineering:wordpress-phpunit-tests.
---

# WP Rocket — Testing

WP Rocket-specific rules for `tests/Unit/` and `tests/Integration/`. Load it together with
`gas-wordpress-engineering:wordpress-phpunit-tests`; where they differ, this skill wins.
How to run the suites locally is in `references/local-env.md`.

## Test shape

- **One test method per file**, unit and integration alike: a single `testShould…( $config, $expected )`
  with `@dataProvider configTestData`. The provider is inherited, don't define your own.
- **Data lives in a fixture** at `tests/Fixtures/<test path mirror>/<TestFileBasename>.php`, returning
  `[ 'test_data' => [ 'scenario name' => [ 'config' => …, 'expected' => … ] ] ]`. Each scenario's
  values are passed positionally. Example: `tests/Unit/inc/Logger/Logger/DebugEnabledTest.php`
  and `tests/Fixtures/inc/Logger/Logger/DebugEnabledTest.php`.
- **No file for a subset of a method.** Add the new case as scenarios in the existing test for that
  method. Create a new file only when no test covers the method yet.
- **No test for `get_subscribed_events()`** and no `has_action()` registration assertion. They add
  coverage without value. Test `is_activated()` and the callback bodies.
- **Hooks set by a test** use a named method, not a closure: a private property for the value, a public
  `filter_x()` returning it, `add_filter( 'hook', [ $this, 'filter_x' ] )` in the test, and
  `remove_filter()` in `tear_down()` before `parent::tear_down()`.
- **Reflection** goes through the `wp-media/phpunit` `TestCaseTrait` helpers: `get_reflective_method()`,
  `get_reflective_property()`, `set_reflective_property()`, `getNonPublicPropertyValue()`. Never call
  `setAccessible()` (deprecated in PHP 8.5).
- **Constants:** WP Rocket constants are read through `rocket_get_constant()` / `rocket_has_constant()`
  and stubbed with `$this->constants['X'] = …` (see `wp-rocket-architecture`). WordPress constants such
  as `HOUR_IN_SECONDS` are used directly.

## Admin notices (integration)

- `@group AdminOnly`, so the bootstrap defines `WP_ADMIN` and `inc/admin/ui/notices.php` loads. Don't
  `require` notices.php in the test.
- A private `get_actual_html()` that buffers `do_action( 'admin_notices' )` and returns
  `$this->format_the_html( ob_get_clean() )`. Assert
  `assertStringContainsString( $this->format_the_html( $expected ), $this->get_actual_html() )`, with the
  expected HTML in the fixture as a nowdoc (`<<<'HTML'`). "No notice" rows: `assertSame( '', … )`.
- Reference: `tests/Integration/inc/Addon/Cloudflare/Admin/Subscriber/maybeDisplayPurgeNotice.php`.

## Process isolation and global symbols

- **Never use `@runInSeparateProcess` in `tests/Integration/`.** The child re-runs the WordPress
  bootstrap and leaves shared DB and option state corrupted, so an unrelated later test fails on CI.
- In `tests/Unit/` it is needed when the code checks a real global symbol:
  - `class_exists( 'Foo' )`: declare the class with `eval()` in an isolated test, as in
    `tests/Unit/inc/ThirdParty/Plugins/PDFEmbedder/isActivated.php`. Don't override `class_exists()`
    in the `WP_Rocket\ThirdParty\Plugins` namespace: PHPStan then resolves every `class_exists()` in it
    to the stub and fails on `Jetpack.php`.
  - `function_exists( 'foo' )`: Brain\Monkey declares a real function that can't be removed, so isolate
    the test. A namespaced `function_exists()` override leaks into sibling tests of the same namespace.
- **`inc/common/purge.php` is not preloaded** by `tests/Unit/bootstrap.php`. `Functions\expect()` on one
  of its functions (`rocket_clean_post`, `rocket_clean_domain`…) declares it for real, and a later
  `require` of purge.php fatals the whole run with "Cannot redeclare". Don't mock those functions from a
  shared-process test. If you must, isolate that test and require purge.php in its `setUp()`.

## PHPStan on test files

CI runs PHPStan on `tests/Unit/` and `tests/Integration/` (PHPCS does not lint tests). Run the full
`composer run-stan`, not a single file.

- `Mockery::mock( 'Unknown_Third_Party_Class' )` → add a `class_exists()`-guarded stub to
  `tests/Fixtures/classes/` (scanned by PHPStan). Don't add it to the bootstrap.
- `addToAssertionCount()` is internal: use a real assertion or `Functions\expect( … )->never()`.
- `DiscourageWPOptionUsage` applies to tests: no `get_option()` / `update_option()` / `delete_option()`.
  Neutralise the code path with a `pre_option_*` filter or a fixture instead.
- Never add new entries to `phpstan-baseline.neon`.

## Namespaces

PSR-4 namespace segments must match directory case exactly (`tests/Fixtures/classes/` →
`…\Fixtures\classes`). macOS and the Docker bind mount are case-insensitive, so only Linux CI catches it.

## Plugin-compatibility subscribers

A `inc/ThirdParty/Plugins/*` subscriber that implements `PluginCompatibilityInterface` is only registered
when its plugin is active. In tests the plugin is absent, so its id is never in the container
(`ThirdParty\ServiceProvider::boot()` freezes `$provides` at bootstrap).

- Build the subscriber directly from always-registered container services instead of
  `$container->get( '<id>' )`. For hook assertions, add it with
  `$container->get( 'event_manager' )->add_subscriber()` and remove it with `remove_subscriber()` in
  `tear_down()`. Pattern: `tests/Integration/inc/ThirdParty/Themes/Bridge/maybeClearCache.php`.
- When migrating a subscriber, also remove any hardcoded id in `inc/Plugin.php::init_admin_subscribers()`.
- Add new gated ids to `tests/Fixtures/classes/PluginResolverGatedIds.php` and to the existing hook
  collision scan in `tests/Unit/inc/ThirdParty/Plugins/PluginResolver/`; don't create another scan.
- CI splits ThirdParty tests across several jobs. Fix every sibling test file, not only the ones listed
  in one job's failures.

## Integration tests and BerlinDB tables

- **Prefer hook isolation over installing tables.** If a subscriber on a shared hook queries a table the
  method under test doesn't use, isolate the hook (`IsolateHookTrait::unregisterAllCallbacks()` /
  `unregisterAllCallbacksExcept()` + `restoreWpHook()`), or `DBTrait::removeDBHooks()` for a table's own
  `maybe_upgrade`. Install a table only when the method under test queries it.
- Install a table per test, right after `parent::set_up()`, and uninstall it right before
  `parent::tear_down()` (e.g. `tests/Integration/inc/common/rocketCleanPostCacheOnSlugChange.php`).
  Not in `set_up_before_class()`: the exists-filter `installTable()` adds outside the per-test cycle leaks
  into other classes through WordPress's hook snapshot.
- Exception: in the `PerformanceHints` group the bootstrap keeps the optimization tables (ATF, LRC,
  preload fonts, preconnect) as real tables (`tests/Integration/bootstrap.php`). Don't install or
  uninstall them per test there.
- Use the existing `DBTrait` methods, not raw SQL helpers.
- **Don't trust a local "0 DB errors".** CI runs MySQL 8 with WordPress's temporary-table rewrite; local
  wp-env runs MariaDB, which handles temporary tables differently. Validate table-existence changes on CI.
- Tests that exercise admin settings-page code need `@group AdminOnly`, or the subscribers they rely on
  aren't registered.

## Running the right suites

- CI runs 46 phpunit invocations: `test-integration`, `test-integration-adminonly`,
  `test-integration-performancehints` and one script per group. Use the composer scripts; an ad-hoc
  `--group X` or `--filter X` run mixes groups CI keeps apart and gives failures that aren't real
  (e.g. `--filter Hostings` shows ~25 errors / 43 failures; `--group MinifyJS` fails 12/14 on develop).
- Hosting changes: run the matching `composer test-integration-<host>` scripts.
- Compare against a `develop` baseline before blaming a change.

## Known CI noise

- **Flaky:** `tests/Unit/inc/ThirdParty/Hostings/GoDaddy/cleanDomain.php` and `cleanFile.php` compare
  an exact `time()` value and fail when the clock ticks. Rerun the job (`gh run rerun <id> --failed`).
- **`;\Patchwork\CodeManipulation\Stream::reinstateWrapper();` in a log** means an empty or HTML-only
  `.php` file under `tests/Unit/inc` or `tests/Integration/inc`. Delete it.
- A failure on every matrix job is deterministic, not flaky: check the base branch's CI first.
