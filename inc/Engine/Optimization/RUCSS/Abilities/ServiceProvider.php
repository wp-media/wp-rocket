<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

use WP_Rocket\Dependencies\League\Container\ServiceProvider\AbstractServiceProvider;

/**
 * Service provider of the RUCSS abilities.
 */
class ServiceProvider extends AbstractServiceProvider {
	/**
	 * Array of services provided by this service provider
	 *
	 * @var array
	 */
	protected $provides = [
		'rucss_abilities_manager_factory',
		'rucss_abilities_sync_response_parser',
		'rucss_abilities_sync_client',
		'rucss_abilities_row_url_resolver',
		'rucss_abilities_time_budget',
		'rucss_abilities_row_writer',
		'rucss_abilities_fast_lane',
		'rucss_abilities_subscriber',
	];

	/**
	 * Check if the service provider provides a specific service.
	 *
	 * @param string $id The id of the service.
	 *
	 * @return bool
	 */
	public function provides( string $id ): bool {
		return in_array( $id, $this->provides, true );
	}

	/**
	 * Registers the services in the container.
	 *
	 * The manager factory is bound with add() and returns a new rucss_manager (itself bound with add()) on each
	 * call, so every page gets a Manager whose can_process flag starts true.
	 *
	 * @return void
	 */
	public function register(): void {
		$container = $this->getContainer();

		$container->add(
			'rucss_abilities_manager_factory',
			static function () use ( $container ) {
				return static function () use ( $container ) {
					return $container->get( 'rucss_manager' );
				};
			}
		);
		$container->addShared( 'rucss_abilities_sync_response_parser', SyncResponseParser::class );
		$container->addShared( 'rucss_abilities_sync_client', SyncClient::class )
			->addArguments(
				[
					'options',
					'rucss_abilities_sync_response_parser',
				]
			);
		$container->addShared( 'rucss_abilities_row_url_resolver', RowUrlResolver::class );
		$container->addShared( 'rucss_abilities_time_budget', TimeBudget::class );
		$container->addShared( 'rucss_abilities_row_writer', RowWriter::class )
			->addArguments(
				[
					'rucss_used_css_query',
					'rucss_filesystem',
				]
			);
		$container->addShared( 'rucss_abilities_fast_lane', FastLane::class )
			->addArguments(
				[
					'rucss_abilities_manager_factory',
					'rucss_abilities_sync_client',
					'options',
					'job_processor',
					'auto_config_caller_guard',
					'rucss_abilities_row_url_resolver',
					'rucss_abilities_time_budget',
					'rucss_abilities_row_writer',
				]
			);
		$container->addShared( 'rucss_abilities_subscriber', Subscriber::class )
			->addArguments(
				[
					'rucss_abilities_fast_lane',
					'abilities_context',
				]
			);
	}
}
