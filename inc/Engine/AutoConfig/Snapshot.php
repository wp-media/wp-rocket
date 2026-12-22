<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\Abilities\Options\AllowedOptions;

/**
 * Copy of the settings the test may change, taken at Start so the plugin can put them back if the service cannot.
 *
 * One record, never autoloaded nor overwritten: { ref (JobStore `ref`), taken, values, absent (allowlisted settings
 * missing from the row), attempts (failed writes), next_try (earliest retry) }.
 */
class Snapshot {
	/**
	 * Option name, without the WP Rocket prefix of the options API.
	 *
	 * @var string
	 */
	const OPTION = 'auto_config_snapshot';

	/**
	 * Settings never copied, even when the rocket_mcp_options_allowlist filter adds them: secrets and API keys.
	 *
	 * @var string[]
	 */
	const DENYLIST = [
		'consumer_key',
		'consumer_email',
		'secret_key',
		'secret_cache_key',
		'cloudflare_api_key',
		'cloudflare_email',
		'cloudflare_zone_id',
		'sucury_waf_api_key',
	];

	/**
	 * Options API.
	 *
	 * @var Options
	 */
	private $options_api;

	/**
	 * Settings the service may change.
	 *
	 * @var AllowedOptions
	 */
	private $allowed_options;

	/**
	 * Constructor.
	 *
	 * @param Options        $options_api     Options API.
	 * @param AllowedOptions $allowed_options Settings the service may change.
	 */
	public function __construct( Options $options_api, AllowedOptions $allowed_options ) {
		$this->options_api     = $options_api;
		$this->allowed_options = $allowed_options;
	}

	/**
	 * Saves a copy of the current values of the allowlisted settings, in a new option that is not autoloaded.
	 *
	 * @param string $ref Reference of the job the copy belongs to.
	 * @param int    $now Current time.
	 *
	 * @return bool False when the reference is empty, the settings row is missing or empty, a copy already exists or
	 *              the write failed.
	 */
	public function take( string $ref, int $now ): bool {
		if ( '' === $ref ) {
			return false;
		}

		// A null default: with an array default, the options API casts a non-array value to a non-empty array.
		$settings = $this->options_api->get( 'settings', null );

		if ( ! is_array( $settings ) || [] === $settings ) {
			return false;
		}

		/**
		 * The rocket_mcp_options_allowlist filter can return anything.
		 *
		 * @var mixed[] $allowlist
		 */
		$allowlist = $this->allowed_options->get();
		$values    = [];
		$absent    = [];

		foreach ( $allowlist as $key ) {
			if ( ! is_string( $key ) || in_array( $key, self::DENYLIST, true ) ) {
				continue;
			}

			// A setting missing from the row (never saved) is removed again on restore, not left as the test set it.
			if ( ! array_key_exists( $key, $settings ) ) {
				$absent[] = $key;
				continue;
			}

			$values[ $key ] = $settings[ $key ];
		}

		// A stale cache could hide an existing copy, and add_option() would then overwrite it.
		$this->forget_cache();

		return add_option(
			$this->options_api->get_option_name( self::OPTION ),
			[
				'ref'      => $ref,
				'taken'    => $now,
				'values'   => $values,
				'absent'   => $absent,
				'attempts' => 0,
			],
			'',
			false
		);
	}

	/**
	 * Tells whether a copy is stored, bypassing the object cache. Read-only: a corrupt record is found too.
	 *
	 * @return bool
	 */
	public function exists(): bool {
		return null !== $this->read_raw();
	}

	/**
	 * Reads the copy, bypassing the object cache. A record with a wrong shape, or taken more than
	 * JobStore::STALE_AFTER in the future (a clock set back), is corrupt: it is deleted.
	 *
	 * @param int|null $now Current time, for tests.
	 *
	 * @return array|null The record, or null when there is none.
	 */
	public function get( ?int $now = null ): ?array {
		$record = $this->read_raw();

		if ( null === $record ) {
			return null;
		}

		if ( ! $this->is_valid( $record ) || $record['taken'] > ( $now ?? time() ) + JobStore::STALE_AFTER ) {
			$this->delete();

			return null;
		}

		return $record;
	}

	/**
	 * Reads the stored value as it is, bypassing the object cache.
	 *
	 * @return mixed The stored value, or null when there is none.
	 */
	private function read_raw() {
		$this->forget_cache();

		$record = $this->options_api->get( self::OPTION, null );

		return false === $record ? null : $record;
	}

	/**
	 * Deletes the copy.
	 *
	 * @return void
	 */
	public function delete(): void {
		$this->options_api->delete( self::OPTION );
	}

	/**
	 * Counts one more failed restore write and sets the time of the next try. The existing row is updated, so it
	 * stays not autoloaded.
	 *
	 * @param int $now Current time.
	 *
	 * @return int Failed writes so far, 0 when there is no copy.
	 */
	public function record_failure( int $now ): int {
		$record = $this->get( $now );

		if ( null === $record ) {
			return 0;
		}

		++$record['attempts'];
		$record['next_try'] = $now + Restorer::RETRY_AFTER;

		$this->options_api->set( self::OPTION, $record );

		return $record['attempts'];
	}

	/**
	 * Checks the shape of a stored record. `absent` and `next_try` are optional: copies taken by earlier builds have
	 * neither, and a copy has no next try until a restore write fails.
	 *
	 * @param mixed $record Stored value.
	 *
	 * @return bool
	 */
	private function is_valid( $record ): bool {
		return is_array( $record )
			&& is_string( $record['ref'] ?? null )
			&& is_int( $record['taken'] ?? null )
			&& is_array( $record['values'] ?? null )
			&& is_int( $record['attempts'] ?? null )
			&& is_int( $record['next_try'] ?? 0 )
			&& ( ! array_key_exists( 'absent', $record ) || ( is_array( $record['absent'] ) && array_filter( $record['absent'], 'is_string' ) === $record['absent'] ) );
	}

	/**
	 * Drops the copy from the object cache, so the next read goes to the database.
	 *
	 * @return void
	 */
	private function forget_cache(): void {
		wp_cache_delete( $this->options_api->get_option_name( self::OPTION ), 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
}
