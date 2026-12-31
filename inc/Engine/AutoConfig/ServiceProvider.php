<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Dependencies\League\Container\Argument\Literal\StringArgument;
use WP_Rocket\Dependencies\League\Container\ServiceProvider\AbstractServiceProvider;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\Issuer;
use WP_Rocket\Engine\AutoConfig\Access\PasswordCheck;
use WP_Rocket\Engine\AutoConfig\Access\PasswordLock;

class ServiceProvider extends AbstractServiceProvider {
	/**
	 * Array of services provided by this service provider
	 *
	 * @var array
	 */
	protected $provides = [
		'auto_config_password_lock',
		'auto_config_app_password',
		'auto_config_password_check',
		'auto_config_issuer',
		'auto_config_config',
		'auto_config_credentials',
		'auto_config_credentials_subscriber',
		'auto_config_token',
		'auto_config_client',
		'auto_config_job_store',
		'auto_config_snapshot',
		'auto_config_restorer',
		'auto_config_restore_subscriber',
		'auto_config_input_parser',
		'auto_config_context_builder',
		'auto_config_page_resolver',
		'auto_config_plugin_pages',
		'auto_config_content_pages',
		'auto_config_plain_links',
		'auto_config_menu_pages',
		'auto_config_target_selector',
		'auto_config_option_list',
		'auto_config_actions',
		'auto_config_log_action',
		'auto_config_save_action',
		'auto_config_subscriber',
		'auto_config_dashboard_block',
		'auto_config_dashboard_subscriber',
		'auto_config_logs_page',
		'auto_config_logs_subscriber',
		'auto_config_rest',
		'auto_config_rest_subscriber',
		'auto_config_caller_guard',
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
		$this->getContainer()->addShared( 'auto_config_config', Config::class )
			->addArgument( 'user' );
		$this->getContainer()->addShared( 'auto_config_password_lock', PasswordLock::class );
		$this->getContainer()->addShared( 'auto_config_app_password', AppPassword::class )
			->addArgument( 'auto_config_password_lock' );
		$this->getContainer()->addShared( 'auto_config_password_check', PasswordCheck::class )
			->addArgument( 'auto_config_app_password' );
		$this->getContainer()->addShared( 'auto_config_issuer', Issuer::class )
			->addArguments(
				[
					'auto_config_app_password',
					'auto_config_password_lock',
				]
			);
		$this->getContainer()->addShared( 'auto_config_credentials', Credentials::class )
			->addArgument( 'auto_config_app_password' );
		$this->getContainer()->addShared( 'auto_config_client', Client::class )
			->addArgument( 'auto_config_config' );
		$this->getContainer()->addShared( 'auto_config_job_store', JobStore::class );
		$this->getContainer()->addShared( 'auto_config_token', Token::class )
			->addArguments(
				[
					'auto_config_config',
					'options',
					'auto_config_issuer',
					'auto_config_app_password',
					'auto_config_credentials',
				]
			);
		$this->getContainer()->addShared( 'auto_config_snapshot', Snapshot::class )
			->addArguments(
				[
					'options_api',
					'abilities_allowed_options',
				]
			);
		$this->getContainer()->addShared( 'auto_config_restorer', Restorer::class )
			->addArguments(
				[
					'options_api',
					'auto_config_job_store',
					'auto_config_snapshot',
				]
			);
		$this->getContainer()->addShared( 'auto_config_credentials_subscriber', CredentialsSubscriber::class )
			->addArguments(
				[
					'auto_config_credentials',
					'auto_config_app_password',
					'auto_config_password_check',
				]
			);
		$this->getContainer()->addShared( 'auto_config_input_parser', InputParser::class );
		$this->getContainer()->addShared( 'auto_config_context_builder', ContextBuilder::class );
		$this->getContainer()->addShared( 'auto_config_page_resolver', PageResolver::class )
			->addArgument( 'auto_config_input_parser' );
		$this->getContainer()->addShared( 'auto_config_plugin_pages', PluginPages::class )
			->addArgument( 'auto_config_page_resolver' );
		$this->getContainer()->addShared( 'auto_config_content_pages', ContentPages::class )
			->addArguments(
				[
					'auto_config_page_resolver',
					'auto_config_plugin_pages',
				]
			);
		$this->getContainer()->addShared( 'auto_config_plain_links', PlainLinks::class )
			->addArguments(
				[
					'auto_config_input_parser',
					'auto_config_page_resolver',
				]
			);
		$this->getContainer()->addShared( 'auto_config_menu_pages', MenuPages::class )
			->addArguments(
				[
					'auto_config_page_resolver',
					'auto_config_plain_links',
				]
			);
		$this->getContainer()->addShared( 'auto_config_target_selector', TargetSelector::class )
			->addArguments(
				[
					'auto_config_page_resolver',
					'auto_config_plugin_pages',
					'auto_config_content_pages',
					'auto_config_menu_pages',
				]
			);
		$this->getContainer()->addShared( 'auto_config_option_list', OptionList::class )
			->addArguments( [ 'ri_recommendations_data_manager', 'ri_recommendation_overrides' ] );
		$this->getContainer()->addShared( 'auto_config_actions', Actions::class )
			->addArguments(
				[
					'auto_config_config',
					'auto_config_credentials',
					'auto_config_client',
					'auto_config_job_store',
					'auto_config_option_list',
					'auto_config_target_selector',
					'auto_config_context_builder',
					'auto_config_snapshot',
					'auto_config_restorer',
					'auto_config_token',
				]
			);
		$this->getContainer()->addShared( 'auto_config_log_action', LogAction::class )
			->addArguments(
				[
					'auto_config_job_store',
					'auto_config_client',
					'options',
					'auto_config_token',
				]
			);
		$this->getContainer()->addShared( 'auto_config_save_action', SaveAction::class )
			->addArguments( [ 'auto_config_job_store', 'auto_config_restorer', 'auto_config_snapshot' ] );
		$this->getContainer()->addShared( 'auto_config_subscriber', Subscriber::class )
			->addArgument( 'auto_config_actions' );
		$this->getContainer()->addShared( 'auto_config_restore_subscriber', RestoreSubscriber::class )
			->addArgument( 'auto_config_actions' );
		$this->getContainer()->addShared( 'auto_config_dashboard_block', DashboardBlock::class )
			->addArguments(
				[
					new StringArgument( $this->getContainer()->get( 'template_path' ) . '/settings/' ),
					'auto_config_config',
					'auto_config_job_store',
					'auto_config_credentials',
					'ri_recommendations_data_manager',
					'auto_config_option_list',
				]
			);
		$this->getContainer()->addShared( 'auto_config_dashboard_subscriber', DashboardSubscriber::class )
			->addArgument( 'auto_config_dashboard_block' );
		$this->getContainer()->addShared( 'auto_config_logs_page', LogsPage::class )
			->addArguments(
				[
					new StringArgument( $this->getContainer()->get( 'template_path' ) . '/settings/' ),
					'auto_config_job_store',
				]
			);
		$this->getContainer()->addShared( 'auto_config_logs_subscriber', LogsSubscriber::class )
			->addArgument( 'auto_config_logs_page' );
		$this->getContainer()->addShared( 'auto_config_rest', Rest::class )
			->addArguments(
				[
					'auto_config_actions',
					'auto_config_log_action',
					'auto_config_save_action',
				]
			);
		$this->getContainer()->addShared( 'auto_config_rest_subscriber', RESTSubscriber::class )
			->addArgument( 'auto_config_rest' );
		$this->getContainer()->addShared( 'auto_config_caller_guard', CallerGuard::class )
			->addArgument( 'auto_config_app_password' );
	}
}
