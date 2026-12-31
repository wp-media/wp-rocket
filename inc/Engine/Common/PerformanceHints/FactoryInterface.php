<?php
declare( strict_types=1 );

namespace WP_Rocket\Engine\Common\PerformanceHints;

use WP_Rocket\Engine\Common\Database\QueryInterface;
use WP_Rocket\Engine\Common\Database\TableInterface;
use WP_Rocket\Engine\Common\PerformanceHints\AJAX\ControllerInterface as AjaxControllerInterface;
use WP_Rocket\Engine\Common\PerformanceHints\Frontend\ControllerInterface as FrontendControllerInterface;
use WP_Rocket\Engine\Common\Context\ContextInterface;

interface FactoryInterface {
	/**
	 * Provides an Ajax interface.
	 */
	public function get_ajax_controller(): AjaxControllerInterface;

	/**
	 * Provides a Frontend interface.
	 */
	public function get_frontend_controller(): FrontendControllerInterface;

	/**
	 * Provides a Table interface.
	 */
	public function table(): TableInterface;

	/**
	 * Provides a Queries interface.
	 */
	public function queries(): QueryInterface;

	/**
	 * Provides a Context interface
	 */
	public function get_context(): ContextInterface;
}
