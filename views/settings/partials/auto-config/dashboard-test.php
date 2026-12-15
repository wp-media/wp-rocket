<?php
/**
 * Dashboard block of the auto-config test: the Beta "Test all recommendations" screen.
 *
 * The block sits inside the settings form: the fields have no name and the buttons are type="button", so nothing here is submitted with the form.
 * The script fills the step statuses, the messages and the tested settings from the JSON in data-state.
 *
 * @param array $data {
 *     @type bool       $available       Whether the test can run on this site.
 *     @type string[]   $unavailable     What is missing, when it cannot run.
 *     @type bool       $consent         Whether the current user already gave the consent.
 *     @type string[]   $options         Options to test.
 *     @type array      $labels          Option name => title.
 *     @type string[]   $durations       UI step 1 to 3 => average duration.
 *     @type array|null $active_job      Screen fields of the job to show, null when none.
 *     @type string     $recommendations Plain text about the state of the recommendations, empty when they are ready.
 *     @type array      $jobs            Presented jobs, the newest first.
 *     @type string     $pending_start   Plain text when a start timed out, empty otherwise.
 * }
 */

defined( 'ABSPATH' ) || exit;

$rocket_ac_steps = [
	1 => __( 'Analyze the website', 'rocket' ),
	2 => __( 'Enable and analyze settings', 'rocket' ),
	3 => __( 'Fine-tune settings', 'rocket' ),
	4 => __( 'Summary', 'rocket' ),
];

$rocket_ac_state = [
	'options' => $data['options'] ?? [],
	'labels'  => (object) ( $data['labels'] ?? [] ),
	'job'     => $data['active_job'] ?? null,
];
?>
<section class="wpr-auto-config" id="wpr-auto-config" data-wpr-ac="root" data-state="<?php echo esc_attr( (string) wp_json_encode( $rocket_ac_state ) ); ?>">
	<?php if ( ! $data['available'] ) : ?>
		<h3><?php esc_html_e( 'Test all recommendations', 'rocket' ); ?></h3>
		<p><?php esc_html_e( 'The test cannot run on this site:', 'rocket' ); ?></p>
		<ul>
			<?php foreach ( $data['unavailable'] as $rocket_ac_reason ) : ?>
				<li><?php echo esc_html( $rocket_ac_reason ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<div class="wpr-auto-config__cta" data-wpr-ac="cta">
			<p class="wpr-auto-config__cta-text">
				<?php esc_html_e( 'Test all the settings, and choose what to save. Users increase their performance score by 30% on average.', 'rocket' ); ?>
			</p>

			<p class="wpr-auto-config__warning">
				<strong><?php esc_html_e( 'Warning:', 'rocket' ); ?></strong>
				<?php esc_html_e( 'a test really changes the WP Rocket options of this site and affects visitors until it ends. A test that lasts more than 1 hour cannot restore the site. If you deactivate WP Rocket during a test, the options are not restored.', 'rocket' ); ?>
			</p>

			<p>
				<label>
					<input type="checkbox" data-wpr-ac="consent" <?php checked( $data['consent'] ); ?>>
					<?php esc_html_e( 'I agree that the service uses my account, through a temporary application password, to change the options during the test.', 'rocket' ); ?>
				</label>
			</p>

			<?php if ( '' !== $data['recommendations'] ) : ?>
				<p data-wpr-ac="recommendations"><?php echo esc_html( $data['recommendations'] ); ?></p>
			<?php endif; ?>

			<?php if ( '' !== $data['pending_start'] ) : ?>
				<p data-wpr-ac="pending-start"><?php echo esc_html( $data['pending_start'] ); ?></p>
			<?php endif; ?>

			<p>
				<button type="button" class="wpr-button" data-wpr-ac="start" <?php disabled( ! $data['consent'] ); ?>>
					<?php esc_html_e( 'Test all recommendations', 'rocket' ); ?>
				</button>
				<span class="wpr-badge wpr-badge--new"><?php esc_html_e( 'BETA', 'rocket' ); ?></span>
			</p>
			<ul data-wpr-ac="service-options" hidden></ul>
		</div>

		<div class="wpr-auto-config__test" data-wpr-ac="test" hidden>
			<ol class="wpr-auto-config__steps">
				<?php foreach ( $rocket_ac_steps as $rocket_ac_number => $rocket_ac_title ) : ?>
					<li class="wpr-auto-config__step is-pending" data-wpr-ac="ui-step-<?php echo esc_attr( (string) $rocket_ac_number ); ?>">
						<span class="wpr-auto-config__step-title"><?php echo esc_html( $rocket_ac_title ); ?></span>
						<span class="wpr-auto-config__step-status" data-wpr-ac="ui-step-status"></span>
						<?php if ( isset( $data['durations'][ $rocket_ac_number ] ) ) : ?>
							<span class="wpr-auto-config__step-duration">
								<?php
								echo esc_html(
									sprintf(
										// translators: %s = average duration of the step, such as "About 5 minutes".
										__( 'Average duration: %s', 'rocket' ),
										$data['durations'][ $rocket_ac_number ]
									)
								);
								?>
							</span>
						<?php endif; ?>
						<?php if ( 4 === $rocket_ac_number ) : ?>
							<ul class="wpr-auto-config__settings" data-wpr-ac="settings" hidden></ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>

			<p class="wpr-auto-config__message" data-wpr-ac="message" role="status" aria-live="polite"></p>
			<p class="wpr-auto-config__reload" data-wpr-ac="reload" hidden></p>

			<p data-wpr-ac="cancel-wrap" hidden>
				<button type="button" class="wpr-button wpr-button--gray" data-wpr-ac="cancel"><?php esc_html_e( 'Cancel test', 'rocket' ); ?></button>
			</p>
		</div>

		<div data-wpr-ac="status" role="status" aria-live="polite"></div>

		<h4><?php esc_html_e( 'Last tests', 'rocket' ); ?></h4>
		<table class="widefat striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Job', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Started', 'rocket' ); ?></th>
					<th scope="col"><?php esc_html_e( 'State', 'rocket' ); ?></th>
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
