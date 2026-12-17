<?php
/**
 * Logs page template: the tests run on the site, newest first.
 *
 * @param array $data {
 *     @type array[] $jobs Rows, each with the string keys id, started_label and log_url (empty when the job has no service job id).
 * }
 */

defined( 'ABSPATH' ) || exit;

?>
<div id="logs" class="wpr-Page wpr-Logs">
	<div class="wpr-sectionHeader">
		<h2 class="wpr-title1 wpr-icon-tools"><?php esc_html_e( 'Logs', 'rocket' ); ?></h2>
	</div>
	<p><?php esc_html_e( 'History of the tests run on your site. Each log opens in a new tab.', 'rocket' ); ?></p>
	<?php if ( [] === $data['jobs'] ) : ?>
		<p><?php esc_html_e( 'No test yet.', 'rocket' ); ?></p>
	<?php else : ?>
		<ul class="wpr-Logs-list">
			<?php foreach ( $data['jobs'] as $rocket_log_job ) : ?>
				<li class="wpr-Logs-item">
					<span class="wpr-icon-report wpr-Logs-icon" aria-hidden="true"></span>
					<strong class="wpr-Logs-date"><?php echo esc_html( $rocket_log_job['started_label'] ); ?></strong>
					<?php if ( '' !== $rocket_log_job['log_url'] ) : ?>
						<a class="wpr-Logs-open" href="<?php echo esc_url( $rocket_log_job['log_url'] ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Open log', 'rocket' ); ?>
							<span class="screen-reader-text">
								<?php
								echo esc_html(
									sprintf(
										// translators: %s = date and time of the test.
										__( 'of %s (opens in a new tab)', 'rocket' ),
										$rocket_log_job['started_label']
									)
								);
								?>
							</span>
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
						</a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<p class="wpr-Logs-note"><?php esc_html_e( 'Times in the list use your site\'s timezone. Times inside a log are in UTC.', 'rocket' ); ?></p>
</div>
