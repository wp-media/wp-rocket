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
<div id="logs" class="wpr-Page">
	<div class="wpr-sectionHeader">
		<h2 class="wpr-title1 wpr-icon-tools"><?php esc_html_e( 'Logs', 'rocket' ); ?></h2>
	</div>
	<p><?php esc_html_e( 'History of the tests run on your site. Each log opens in a new tab.', 'rocket' ); ?></p>
	<p><?php esc_html_e( 'This list uses the timezone of your site; the times inside a log are in UTC. A log opened after your session expired needs a reload of this page first.', 'rocket' ); ?></p>
	<?php if ( [] === $data['jobs'] ) : ?>
		<p><?php esc_html_e( 'No test yet.', 'rocket' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Date and time', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Log', 'rocket' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $data['jobs'] as $rocket_log_job ) : ?>
					<tr>
						<td><?php echo esc_html( $rocket_log_job['started_label'] ); ?></td>
						<td>
							<?php if ( '' !== $rocket_log_job['log_url'] ) : ?>
								<a class="wpr-button" href="<?php echo esc_url( $rocket_log_job['log_url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Open log', 'rocket' ); ?>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
