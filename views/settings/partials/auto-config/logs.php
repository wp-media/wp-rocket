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
					<svg class="wpr-Logs-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true" focusable="false"><path d="M14 2V6C14 6.53043 14.2107 7.03914 14.5858 7.41421C14.9609 7.78929 15.4696 8 16 8H20M10 9H8M16 13H8M16 17H8M15 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V7L15 2Z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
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
