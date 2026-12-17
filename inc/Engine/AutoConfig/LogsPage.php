<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Abstract_Render;

/**
 * Logs page of the Tools group: the tests run on the site, newest first, each with a link to its readable log.
 *
 * The page keeps nothing: the list is the one of the job store, and the log is read live from the service when its link is opened.
 */
class LogsPage extends Abstract_Render {
	/**
	 * Job store.
	 *
	 * @var JobStore
	 */
	private $store;

	/**
	 * Constructor.
	 *
	 * @param string   $template_path Path to the templates.
	 * @param JobStore $store         Job store.
	 */
	public function __construct( string $template_path, JobStore $store ) {
		parent::__construct( $template_path );

		$this->store = $store;
	}

	/**
	 * Prints the page.
	 *
	 * @return void
	 */
	public function render(): void {
		echo $this->generate( 'partials/auto-config/logs', $this->get_data() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamic content is escaped in the view.
	}

	/**
	 * Builds the data of the view.
	 *
	 * @return array{jobs: array<int, array{id: string, started_label: string, log_url: string}>}
	 */
	public function get_data(): array {
		return [
			'jobs' => $this->get_rows(),
		];
	}

	/**
	 * Lists the kept jobs as rows, the most recently started first.
	 *
	 * The order is the start time, whatever the order of the store; jobs started at the same time keep the order of the store.
	 *
	 * @return array<int, array{id: string, started_label: string, log_url: string}>
	 */
	private function get_rows(): array {
		$jobs  = array_values( $this->store->all() );
		$order = array_keys( $jobs );

		usort(
			$order,
			static function ( int $a, int $b ) use ( $jobs ): int {
				return ( (int) ( $jobs[ $b ]['started'] ?? 0 ) <=> (int) ( $jobs[ $a ]['started'] ?? 0 ) ) ?: $a <=> $b;
			}
		);

		// The site date and time formats set in Settings > General.
		$date_format = get_option( 'date_format' ); // @phpstan-ignore custom.rules.discourageOptionUsage
		$time_format = get_option( 'time_format' ); // @phpstan-ignore custom.rules.discourageOptionUsage
		$format      = $date_format . ' ' . $time_format . ' T';
		$rows        = [];

		foreach ( array_slice( $order, 0, JobStore::MAX_JOBS ) as $index ) {
			$job = $jobs[ $index ];
			$id  = (string) ( $job['id'] ?? '' );

			$rows[] = [
				'id'            => $id,
				'started_label' => empty( $job['started'] ) ? '' : (string) wp_date( $format, (int) $job['started'] ),
				'log_url'       => JobPresenter::log_url_text( $id ),
			];
		}

		return $rows;
	}
}
