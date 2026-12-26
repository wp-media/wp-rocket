<?php
declare( strict_types=1 );

namespace WP_Rocket\Engine\Common\JobManager\AbstractFactory;

use WP_Rocket\Engine\Common\JobManager\APIHandler\AbstractAPIClient;
use WP_Rocket\Engine\Common\JobManager\Managers\ManagerInterface;
use WP_Rocket\Engine\Common\Database\TableInterface;

interface SaasFactory {
	/**
	 * SaaS job manager.
	 */
	public function manager(): ManagerInterface;

	/**
	 * Job table.
	 */
	public function table(): TableInterface;

	/**
	 * API Client.
	 */
	public function api(): AbstractAPIClient;
}
