<?php
/**
 * Dashboard block of the auto-config test.
 *
 * The block sits inside the settings form: the fields have no name and the buttons are type="button", so nothing here is submitted with the form.
 *
 * @param array $data {
 *     @type bool     $available       Whether the test can run on this site.
 *     @type string[] $unavailable     Why it cannot run. Empty when the block is hidden.
 *     @type bool     $has_active      Whether a test is active. While one is, the block keeps its status, Refresh,
 *                                     Cancel and job list even when a new test cannot start.
 *     @type int      $max_targets     Maximum of pages the plugin chooses to test.
 *     @type bool     $consent         Whether the current user already gave the consent.
 *     @type string   $options_text    Prefilled options, one per line.
 *     @type string   $recommendations Plain text about the state of the recommendations, empty when they are ready.
 *     @type array    $jobs            Presented jobs, the newest first.
 *     @type string   $pending_start   Plain text when a start timed out, empty otherwise.
 * }
 */

defined( 'ABSPATH' ) || exit;

if ( ! $data['available'] && [] === $data['unavailable'] ) {
	return;
}

$rocket_ac_has_active = ! empty( $data['has_active'] );
?>
<section class="wpr-auto-config" id="wpr-auto-config" data-wpr-ac="root">
	<h3><?php esc_html_e( 'Auto-config test', 'rocket' ); ?></h3>

	<?php if ( ! $data['available'] ) : ?>
		<p><?php esc_html_e( 'The test cannot run on this site:', 'rocket' ); ?></p>
		<ul>
			<?php foreach ( $data['unavailable'] as $rocket_ac_reason ) : ?>
				<li><?php echo esc_html( $rocket_ac_reason ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( $data['available'] ) : ?>
		<p class="wpr-auto-config__warning">
			<strong><?php esc_html_e( 'Warning:', 'rocket' ); ?></strong>
			<?php esc_html_e( 'a test really changes the WP Rocket options of this site and affects visitors until it ends. A test that lasts more than 1 hour cannot restore the site. If you deactivate WP Rocket during a test, the options are not restored.', 'rocket' ); ?>
		</p>
	<?php elseif ( $rocket_ac_has_active ) : ?>
		<p data-wpr-ac="active-only"><?php esc_html_e( 'A test is still active: you can follow it and cancel it here.', 'rocket' ); ?></p>
	<?php endif; ?>

	<?php if ( $data['available'] || $rocket_ac_has_active ) : ?>
		<p>
			<label>
				<input type="checkbox" data-wpr-ac="consent" <?php checked( $data['consent'] ); ?>>
				<?php esc_html_e( 'I agree that the service uses my account, through a temporary application password, to change the options during the test.', 'rocket' ); ?>
			</label>
		</p>
	<?php endif; ?>

	<?php if ( $data['available'] ) : ?>
		<?php if ( '' !== $data['recommendations'] ) : ?>
			<p data-wpr-ac="recommendations"><?php echo esc_html( $data['recommendations'] ); ?></p>
		<?php endif; ?>

		<p>
			<label for="wpr-auto-config-options"><strong><?php esc_html_e( 'Options to test', 'rocket' ); ?></strong></label><br>
			<textarea id="wpr-auto-config-options" data-wpr-ac="options" rows="8" cols="60" spellcheck="false"><?php echo esc_textarea( $data['options_text'] ); ?></textarea><br>
			<span class="description"><?php esc_html_e( 'One option per line, or separated by commas. Leave it empty to test everything the service recommends.', 'rocket' ); ?></span>
		</p>
		<ul data-wpr-ac="service-options" hidden></ul>

		<p>
			<?php
			echo esc_html(
				sprintf(
					// translators: %d = maximum number of pages tested.
					__( 'Pages to test: up to %d, chosen when the test starts: the homepage, the shop and contact-form pages the site has, the first menu page, then one post, one page and one archive. The exact list is shown with the job.', 'rocket' ),
					$data['max_targets']
				)
			);
			?>
		</p>
	<?php endif; ?>

	<?php if ( $data['available'] || $rocket_ac_has_active ) : ?>
		<?php if ( '' !== $data['pending_start'] ) : ?>
			<p data-wpr-ac="pending-start"><?php echo esc_html( $data['pending_start'] ); ?></p>
		<?php endif; ?>

		<p>
			<?php if ( $data['available'] ) : ?>
				<button type="button" class="wpr-button" data-wpr-ac="start"><?php esc_html_e( 'Start the test', 'rocket' ); ?></button>
			<?php endif; ?>
			<button type="button" class="wpr-button" data-wpr-ac="refresh"><?php esc_html_e( 'Refresh', 'rocket' ); ?></button>
			<button type="button" class="wpr-button" data-wpr-ac="cancel"><?php esc_html_e( 'Cancel the test', 'rocket' ); ?></button>
		</p>

		<div data-wpr-ac="status" role="status" aria-live="polite"></div>
		<p data-wpr-ac="job-id"></p>

		<h4><?php esc_html_e( 'Last tests', 'rocket' ); ?></h4>
		<table class="widefat striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Job', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Started', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'State', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Pages', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Step', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Summary', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Log', 'rocket' ); ?></th>
				</tr>
			</thead>
			<tbody data-wpr-ac="jobs">
				<?php foreach ( $data['jobs'] as $rocket_ac_job ) : ?>
					<tr data-job-id="<?php echo esc_attr( $rocket_ac_job['id'] ); ?>" data-job-state="<?php echo esc_attr( $rocket_ac_job['state'] ); ?>">
						<td><?php echo esc_html( $rocket_ac_job['id'] ); ?></td>
						<td><?php echo esc_html( $rocket_ac_job['started_label'] ); ?></td>
						<td><?php echo esc_html( $rocket_ac_job['state_label'] ); ?></td>
						<td data-wpr-ac="job-pages">
							<?php foreach ( $rocket_ac_job['targets'] as $rocket_ac_target ) : ?>
								<div><?php echo esc_html( $rocket_ac_target['url'] ); ?></div>
							<?php endforeach; ?>
						</td>
						<td><?php echo esc_html( $rocket_ac_job['step'] ); ?></td>
						<td><?php echo esc_html( $rocket_ac_job['summary_text'] ); ?></td>
						<td>
							<?php if ( '' !== $rocket_ac_job['log_url'] ) : ?>
								<a href="<?php echo esc_url( $rocket_ac_job['log_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open log', 'rocket' ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p data-wpr-ac="no-jobs" <?php echo esc_attr( [] === $data['jobs'] ? '' : 'hidden' ); ?>><?php esc_html_e( 'No test yet.', 'rocket' ); ?></p>
	<?php endif; ?>
</section>
