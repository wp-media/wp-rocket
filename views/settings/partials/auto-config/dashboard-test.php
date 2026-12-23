<?php
/**
 * Beta "Test all recommendations" block, in the dashboard Recommendations section.
 *
 * Two parts: the launcher (shown with no test to follow) and the test card (the four steps of the test to follow).
 * The block sits inside the settings form: nothing here has a name and the buttons are type="button", so nothing is
 * submitted with the form. The script fills the statuses and the tested settings from the JSON in data-state.
 *
 * @param array $data {
 *     @type bool       $available     Whether the test can run on this site.
 *     @type string[]   $unavailable   Why it cannot run. Empty when the block is hidden.
 *     @type bool       $has_active    Whether a test is active. While one is, its card stays, with Cancel, even when a
 *                                     new test cannot start.
 *     @type bool       $consent       Whether the current user already gave the consent.
 *     @type array      $labels        Option name => title.
 *     @type string[]   $coming_soon   Options shown as "Coming soon", after the tested ones.
 *     @type string[]   $excluded      Options never tested, to tell whether a refreshed recommendation list leaves any.
 *     @type string     $start_tip     Why Start waits (recommendations loading, or none to test), empty when it can start.
 *     @type string[]   $durations     UI step 1 to 3 => average duration.
 *     @type array|null $active_job    Screen fields of the job to show, null when none.
 *     @type string     $pending_start Plain text when a start timed out, empty otherwise.
 *     @type bool       $saved         Whether the last test was saved: the launcher stays, with Start off.
 * }
 */

defined( 'ABSPATH' ) || exit;

// Nothing to say when the test cannot run without a reason to give.
if ( ! $data['available'] && [] === $data['unavailable'] ) {
	return;
}

$rocket_ac_img = rocket_get_constant( 'WP_ROCKET_ASSETS_IMG_URL', '' );
$rocket_ac_job = $data['active_job'] ?? null;
// A failed job is only shown for its message, on the launcher.
$rocket_ac_test  = null !== $rocket_ac_job && in_array( $rocket_ac_job['screen_state'], [ \WP_Rocket\Engine\AutoConfig\StepMap::SCREEN_RUNNING, \WP_Rocket\Engine\AutoConfig\StepMap::SCREEN_FINISHED ], true );
$rocket_ac_saved = ! empty( $data['saved'] );
// A test that runs when the site stops qualifying (licence expired, a requirement gone) stays visible and cancellable.
$rocket_ac_has_card = $data['available'] || ! empty( $data['has_active'] );

$rocket_ac_steps = [
	1 => [
		'title'       => __( 'Analyze the website', 'rocket' ),
		'description' => __( 'We analyze your main pages as they are today, so any regression caused by a new setting can be spotted later.', 'rocket' ),
	],
	2 => [
		'title'       => __( 'Enable and analyze settings', 'rocket' ),
		'description' => __( 'Each setting is turned on, then we compare your pages with their initial state. Your visitors may notice changes during this step.', 'rocket' ),
	],
	3 => [
		'title'       => __( 'Fine-tune settings', 'rocket' ),
		'description' => __( 'For settings that caused a regression, we look for exclusions that let them work without breaking your pages.', 'rocket' ),
	],
	4 => [
		'title'       => __( 'Save settings', 'rocket' ),
		'description' => __( 'Ticked settings are turned on when you save. Unticked settings are turned off.', 'rocket' ),
	],
];

// Settings the test does not try yet, listed after the tested ones.
$rocket_ac_coming_soon = [];

foreach ( $data['coming_soon'] ?? [] as $rocket_ac_option ) {
	$rocket_ac_coming_soon[] = $data['labels'][ $rocket_ac_option ] ?? $rocket_ac_option;
}

$rocket_ac_state = [
	'available'  => (bool) $data['available'],
	'saved'      => $rocket_ac_saved,
	'consent'    => (bool) $data['consent'],
	'excluded'   => $data['excluded'] ?? [],
	'comingSoon' => $data['coming_soon'] ?? [],
	'added'      => $data['added'] ?? [],
	'labels'     => (object) ( $data['labels'] ?? [] ),
	'durations'  => (object) ( $data['durations'] ?? [] ),
	'job'        => $rocket_ac_job,
];
?>
<div class="wpr-ai-test" id="wpr-auto-config" data-wpr-ac="root" data-screen="<?php echo esc_attr( $rocket_ac_test ? 'test' : 'launcher' ); ?>" data-state="<?php echo esc_attr( (string) wp_json_encode( $rocket_ac_state ) ); ?>">
	<div class="wpr-ai-test__launcher<?php echo $rocket_ac_saved ? ' is-saved' : ''; ?>" data-wpr-ac="cta" <?php echo $rocket_ac_test ? 'hidden' : ''; ?>>
		<img class="wpr-ai-test__launcher-icon" src="<?php echo esc_url( $rocket_ac_img . 'wpr-ai-test-lightbulb.svg' ); ?>" width="32" height="32" alt="">
		<div class="wpr-ai-test__launcher-text">
			<p class="wpr-ai-test__launcher-title">
				<?php esc_html_e( 'Boost your performance score by 30% on average.', 'rocket' ); ?>
				<span class="wpr-ai-test__badge"><?php esc_html_e( 'Beta', 'rocket' ); ?></span>
			</p>
			<p class="wpr-ai-test__launcher-description"><?php esc_html_e( 'WP Rocket AI tests every recommendation on your site, and you choose what to save.', 'rocket' ); ?></p>
			<?php if ( ! $data['available'] ) : ?>
				<?php foreach ( $data['unavailable'] as $rocket_ac_reason ) : ?>
					<p class="wpr-ai-test__note"><?php echo esc_html( $rocket_ac_reason ); ?></p>
				<?php endforeach; ?>
				<?php if ( '' !== $data['pending_start'] ) : ?>
					<p class="wpr-ai-test__note" data-wpr-ac="pending-start"><?php echo esc_html( $data['pending_start'] ); ?></p>
				<?php endif; ?>
			<?php elseif ( ! $rocket_ac_saved ) : ?>
				<p class="wpr-ai-test__note"><?php esc_html_e( 'During the test, WP Rocket AI turns settings on and off on your site through a temporary application password created for your account. Your settings are put back at the end of the test.', 'rocket' ); ?></p>
				<?php if ( '' !== $data['pending_start'] ) : ?>
					<p class="wpr-ai-test__note" data-wpr-ac="pending-start"><?php echo esc_html( $data['pending_start'] ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php // After a save the wrapper takes the focus, since a disabled button cannot: the tooltip shows on hover and focus. ?>
		<span class="wpr-ai-test__start wpr-btn-with-tool-tip" <?php echo $rocket_ac_saved ? 'tabindex="0" aria-describedby="wpr-ai-test-saved"' : ''; ?>>
			<button type="button" class="wpr-ai-test__button wpr-ai-test__button--brand" data-wpr-ac="start" <?php echo $rocket_ac_saved ? '' : 'aria-describedby="wpr-ai-test-start-tip"'; ?> <?php disabled( ! $data['available'] || $rocket_ac_saved || '' !== $data['start_tip'] ); ?>><?php esc_html_e( 'Unlock full performance', 'rocket' ); ?></button>
			<?php if ( $rocket_ac_saved ) : ?>
				<span class="wpr-tooltip wpr-ai-test__saved-tip" id="wpr-ai-test-saved" role="tooltip">
					<span class="wpr-tooltip-content"><?php esc_html_e( "The remaining recommendations can't be activated automatically yet", 'rocket' ); ?></span>
				</span>
			<?php else : ?>
				<?php // Shown on hover while Start waits: the recommendations are loading, or none can be tested. ?>
				<span class="wpr-tooltip" id="wpr-ai-test-start-tip" role="tooltip" data-wpr-ac="start-tip" <?php echo '' === $data['start_tip'] ? 'hidden' : ''; ?>>
					<span class="wpr-tooltip-content" data-wpr-ac="start-tip-text"><?php echo esc_html( $data['start_tip'] ); ?></span>
				</span>
			<?php endif; ?>
		</span>
	</div>

	<?php if ( $rocket_ac_has_card ) : ?>
		<div class="wpr-ai-test__card" data-wpr-ac="test" <?php echo $rocket_ac_test ? '' : 'hidden'; ?>>
			<?php if ( ! $data['available'] ) : ?>
				<div data-wpr-ac="active-only">
					<p class="wpr-ai-test__note"><?php esc_html_e( 'A test is still active: you can follow it and cancel it here. A new test cannot start:', 'rocket' ); ?></p>
					<?php foreach ( $data['unavailable'] as $rocket_ac_reason ) : ?>
						<p class="wpr-ai-test__note"><?php echo esc_html( $rocket_ac_reason ); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="wpr-ai-test__head">
				<span class="wpr-ai-test__head-icon" data-wpr-ac="head-icon" aria-hidden="true"></span>
				<p class="wpr-ai-test__head-title" data-wpr-ac="head-title" role="status" aria-live="polite"></p>
				<a class="wpr-ai-test__button wpr-ai-test__button--neutral wpr-ai-test__button--small" data-wpr-ac="log" href="#" target="_blank" rel="noopener noreferrer" hidden><?php esc_html_e( 'See log', 'rocket' ); ?></a>
			</div>

			<ol class="wpr-ai-test__steps">
				<?php foreach ( $rocket_ac_steps as $rocket_ac_number => $rocket_ac_step ) : ?>
					<li class="wpr-ai-test__step is-pending" data-wpr-ac="ui-step-<?php echo esc_attr( (string) $rocket_ac_number ); ?>">
						<div class="wpr-ai-test__step-head">
							<span class="wpr-ai-test__step-icon" aria-hidden="true"></span>
							<div class="wpr-ai-test__step-text">
								<p class="wpr-ai-test__step-title">
									<span class="wpr-ai-test__step-number"><?php echo esc_html( $rocket_ac_number . '.' ); ?></span>
									<span><?php echo esc_html( $rocket_ac_step['title'] ); ?></span>
								</p>
								<p class="wpr-ai-test__step-description"><?php echo esc_html( $rocket_ac_step['description'] ); ?></p>
							</div>
							<span class="wpr-ai-test__step-status" data-wpr-ac="ui-step-status"></span>
						</div>
						<?php if ( 4 === $rocket_ac_number ) : ?>
							<div class="wpr-ai-test__step-body" data-wpr-ac="settings-body" hidden>
								<?php
								$this->render_parts_with_data(
									'table-list',
									[
										'class' => 'wpr-ai-test__settings',
										'rows'  => array_map(
											function ( $rocket_ac_label ) {
												return [
													'class'   => 'wpr-ai-test__setting is-coming-soon',
													'columns' => [
														[
															'content' => '<label class="wpr-ai-test__check"><input type="checkbox" disabled><span class="wpr-ai-test__setting-name">' . esc_html( $rocket_ac_label ) . '</span></label>',
														],
														[
															'type'    => 'actions',
															'content' => '<span class="wpr-ai-test__setting-status is-coming-soon">' . esc_html__( 'Coming soon', 'rocket' ) . '</span>',
														],
													],
												];
											},
											$rocket_ac_coming_soon
										),
									]
								);
								?>
							</div>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>

			<div class="wpr-ai-test__footer" data-wpr-ac="save-wrap" hidden>
				<button type="button" class="wpr-ai-test__button wpr-ai-test__button--brand" data-wpr-ac="save"><?php esc_html_e( 'Save settings', 'rocket' ); ?></button>
			</div>

			<div class="wpr-ai-test__footer" data-wpr-ac="cancel-wrap" hidden>
				<button type="button" class="wpr-ai-test__button wpr-ai-test__button--neutral" data-wpr-ac="cancel"><?php esc_html_e( 'Cancel', 'rocket' ); ?></button>
			</div>
		</div>
	<?php endif; ?>

	<p class="wpr-ai-test__status" data-wpr-ac="status" role="status" aria-live="polite"></p>
	<ul class="wpr-ai-test__service-options" data-wpr-ac="service-options" hidden></ul>
</div>
