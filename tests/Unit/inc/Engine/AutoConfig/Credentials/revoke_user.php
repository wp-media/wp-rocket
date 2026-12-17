<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Mockery;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager;
use WP_Rocket\Engine\AutoConfig\Credentials;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::revoke_user
 *
 * @group AutoConfig
 */
class RevokeUser extends TestCase {
	/**
	 * Revokes this product's password of that user only, never the product's for every user.
	 */
	public function testShouldRevokeThisUsersPasswordOfThisProductOnly() {
		$manager = Mockery::mock( AppPasswordManager::class );
		$manager->shouldReceive( 'revoke_user_product' )->once()->with( 7, 'wprocket-ai-config' );
		$manager->shouldReceive( 'revoke_product' )->never();

		( new Credentials( $manager ) )->revoke_user( 7 );
	}
}
