<?php
/**
 * Dynamic lists update template.
 *
 * @since 3.11.4
 */

defined( 'ABSPATH' ) || exit;

$rocket_more_info = $this->get_more_info_attributes(
	$this->get_assistant_prompt( __( 'Tools', 'rocket' ), __( 'Update Inclusion and Exclusion Lists', 'rocket' ) )
);

?>

<div class="wpr-tools">
	<div class="wpr-tools-col">
		<div class="wpr-title3 wpr-tools-label wpr-icon-export"><?php esc_html_e( 'Update Inclusion and Exclusion Lists', 'rocket' ); ?></div>
		<div class="wpr-field-description">
			<?php
			printf(
				// translators: %1$s = opening link tag, %2$s = closing link tag.
				esc_html__( 'Compatibility lists are downloaded automatically every week. Click the button if you want to update them manually. %1$sMore info%2$s', 'rocket' ),
				'<a href="' . esc_url( $data['beacon']['url'] ) . '" data-wap-prompt="' . esc_attr( $rocket_more_info['data-wap-prompt'] ) . '" data-wpr_track_button="' . esc_attr( $rocket_more_info['data-wpr_track_button'] ) . '" data-wpr_track_context="' . esc_attr( $rocket_more_info['data-wpr_track_context'] ) . '" target="_blank" rel="noopener noreferrer">',
				'</a>'
			);
			?>
		</div>
		<div id="wpr-update-exclusion-msg" class="wpr-field-description"></div>
	</div>
	<div class="wpr-tools-col">
		<button id="wpr-update-exclusion-list" class="wpr-button wpr-button--icon wpr-button--small wpr-button--purple wpr-icon-refresh">
			<?php esc_html_e( 'Update lists', 'rocket' ); ?>
		</button>
	</div>
</div>
