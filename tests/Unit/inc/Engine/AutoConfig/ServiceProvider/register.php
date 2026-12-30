<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\ServiceProvider;

use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Dependencies\League\Container\Container;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\Issuer;
use WP_Rocket\Engine\AutoConfig\Access\PasswordCheck;
use WP_Rocket\Engine\AutoConfig\Access\PasswordLock;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\CallerGuard;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\ContextBuilder;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;
use WP_Rocket\Engine\AutoConfig\CredentialsSubscriber;
use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\DashboardSubscriber;
use WP_Rocket\Engine\AutoConfig\ContentPages;
use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Engine\AutoConfig\MenuPages;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Engine\AutoConfig\PageResolver;
use WP_Rocket\Engine\AutoConfig\PlainLinks;
use WP_Rocket\Engine\AutoConfig\PluginPages;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Engine\AutoConfig\LogsPage;
use WP_Rocket\Engine\AutoConfig\LogsSubscriber;
use WP_Rocket\Engine\AutoConfig\Rest;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\RestoreSubscriber;
use WP_Rocket\Engine\AutoConfig\RESTSubscriber;
use WP_Rocket\Engine\AutoConfig\SaveAction;
use WP_Rocket\Engine\AutoConfig\ServiceProvider;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Engine\Abilities\Options\AllowedOptions;
use WP_Rocket\Engine\AutoConfig\Subscriber;
use WP_Rocket\Engine\AutoConfig\TargetSelector;
use WP_Rocket\Engine\AutoConfig\Token;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\ServiceProvider::register
 *
 * @group AutoConfig
 */
class Test_Register extends TestCase {
	public function testShouldRegisterTheServices() {
		$container = new Container();
		$container->add( 'options', Mockery::mock( Options_Data::class ) );
		$container->add( 'user', Mockery::mock( User::class ) );
		$container->add( 'options_api', Mockery::mock( Options::class ) );
		$container->add( 'template_path', '/templates' );
		$container->add( 'ri_recommendations_data_manager', Mockery::mock( DataManager::class ) );
		$container->add( 'ri_recommendation_overrides', Mockery::mock( Overrides::class ) );
		$container->add( 'abilities_allowed_options', Mockery::mock( AllowedOptions::class ) );
		$provider = new ServiceProvider();
		$provider->setContainer( $container );
		$provider->register();

		$this->assertInstanceOf( Config::class, $container->get( 'auto_config_config' ) );
		$this->assertInstanceOf( PasswordLock::class, $container->get( 'auto_config_password_lock' ) );
		$this->assertInstanceOf( AppPassword::class, $container->get( 'auto_config_app_password' ) );
		$this->assertInstanceOf( PasswordCheck::class, $container->get( 'auto_config_password_check' ) );
		$this->assertInstanceOf( Issuer::class, $container->get( 'auto_config_issuer' ) );
		$this->assertInstanceOf( CallerGuard::class, $container->get( 'auto_config_caller_guard' ) );
		$this->assertTrue( $provider->provides( 'auto_config_password_lock' ) );
		$this->assertTrue( $provider->provides( 'auto_config_app_password' ) );
		$this->assertTrue( $provider->provides( 'auto_config_password_check' ) );
		$this->assertTrue( $provider->provides( 'auto_config_issuer' ) );
		$this->assertInstanceOf( Client::class, $container->get( 'auto_config_client' ) );
		$this->assertInstanceOf( JobStore::class, $container->get( 'auto_config_job_store' ) );
		$this->assertInstanceOf( Snapshot::class, $container->get( 'auto_config_snapshot' ) );
		$this->assertTrue( $provider->provides( 'auto_config_snapshot' ) );
		$this->assertInstanceOf( Restorer::class, $container->get( 'auto_config_restorer' ) );
		$this->assertTrue( $provider->provides( 'auto_config_restorer' ) );
		$this->assertInstanceOf( RestoreSubscriber::class, $container->get( 'auto_config_restore_subscriber' ) );
		$this->assertTrue( $provider->provides( 'auto_config_restore_subscriber' ) );
		$this->assertInstanceOf( Credentials::class, $container->get( 'auto_config_credentials' ) );
		$this->assertInstanceOf( Token::class, $container->get( 'auto_config_token' ) );
		$this->assertInstanceOf( CredentialsSubscriber::class, $container->get( 'auto_config_credentials_subscriber' ) );
		$this->assertInstanceOf( InputParser::class, $container->get( 'auto_config_input_parser' ) );
		$this->assertInstanceOf( PageResolver::class, $container->get( 'auto_config_page_resolver' ) );
		$this->assertInstanceOf( PluginPages::class, $container->get( 'auto_config_plugin_pages' ) );
		$this->assertInstanceOf( ContentPages::class, $container->get( 'auto_config_content_pages' ) );
		$this->assertInstanceOf( PlainLinks::class, $container->get( 'auto_config_plain_links' ) );
		$this->assertInstanceOf( MenuPages::class, $container->get( 'auto_config_menu_pages' ) );
		$this->assertInstanceOf( TargetSelector::class, $container->get( 'auto_config_target_selector' ) );
		$this->assertInstanceOf( OptionList::class, $container->get( 'auto_config_option_list' ) );
		$this->assertInstanceOf( ContextBuilder::class, $container->get( 'auto_config_context_builder' ) );
		$this->assertTrue( $provider->provides( 'auto_config_context_builder' ) );
		$this->assertInstanceOf( Actions::class, $container->get( 'auto_config_actions' ) );
		$this->assertInstanceOf( LogAction::class, $container->get( 'auto_config_log_action' ) );
		$this->assertInstanceOf( Subscriber::class, $container->get( 'auto_config_subscriber' ) );
		$this->assertInstanceOf( DashboardBlock::class, $container->get( 'auto_config_dashboard_block' ) );
		$this->assertInstanceOf( DashboardSubscriber::class, $container->get( 'auto_config_dashboard_subscriber' ) );
		$this->assertInstanceOf( LogsPage::class, $container->get( 'auto_config_logs_page' ) );
		$this->assertInstanceOf( LogsSubscriber::class, $container->get( 'auto_config_logs_subscriber' ) );
		$this->assertTrue( $provider->provides( 'auto_config_logs_page' ) );
		$this->assertTrue( $provider->provides( 'auto_config_logs_subscriber' ) );
		$this->assertTrue( $provider->provides( 'auto_config_subscriber' ) );
		$this->assertTrue( $provider->provides( 'auto_config_dashboard_subscriber' ) );
		$this->assertTrue( $provider->provides( 'auto_config_log_action' ) );
		$this->assertInstanceOf( SaveAction::class, $container->get( 'auto_config_save_action' ) );
		$this->assertTrue( $provider->provides( 'auto_config_save_action' ) );
		$this->assertInstanceOf( Rest::class, $container->get( 'auto_config_rest' ) );
		$this->assertInstanceOf( RESTSubscriber::class, $container->get( 'auto_config_rest_subscriber' ) );
		$this->assertTrue( $provider->provides( 'auto_config_rest_subscriber' ) );
		$this->assertTrue( $provider->provides( 'auto_config_config' ) );
		$this->assertTrue( $provider->provides( 'auto_config_token' ) );
		$this->assertFalse( $provider->provides( 'other' ) );
	}
}
