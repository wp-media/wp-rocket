<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Support;

use WP_Rocket\Dependencies\League\Container\ServiceProvider\AbstractServiceProvider;
use WP_Rocket\Dependencies\Detection\MobileDetect;
use WP_Rocket\Dependencies\GroupOne\WapClient\TokenManager;

class ServiceProvider extends AbstractServiceProvider {
	/**
	 * Array of services provided by this service provider
	 *
	 * @var array
	 */
	protected $provides = [
		'support_data',
		'support_rest',
		'support_meta',
		'support_subscriber',
		'support_wap_token_manager',
		'support_app_password_sweeper',
		'mobile_detect',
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
	 * Registers the services in the container
	 *
	 * @return void
	 */
	public function register(): void {
		$this->getContainer()->add( 'mobile_detect', MobileDetect::class );

		$this->getContainer()->add( 'support_data', Data::class )
			->addArgument( 'options' );
		$this->getContainer()->add( 'support_rest', Rest::class )
			->addArguments(
				[
					'support_data',
					'options',
				]
			);
		$this->getContainer()->add( 'support_meta', Meta::class )
			->addArguments(
				[
					'mobile_detect',
					'options',
					'user',
				]
			);
		$this->getContainer()->add( 'support_wap_token_manager', TokenManager::class );
		$this->getContainer()->add( 'support_app_password_sweeper', AppPasswordSweeper::class )
			->addArgument( 'support_wap_token_manager' );
		$this->getContainer()->addShared( 'support_subscriber', Subscriber::class )
			->addArguments(
				[
					'support_rest',
					'support_meta',
					'options',
					'user',
					'support_app_password_sweeper',
				]
			);
	}
}
