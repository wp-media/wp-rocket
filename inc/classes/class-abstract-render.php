<?php
namespace WP_Rocket;

use WP_Rocket\Interfaces\Render_Interface;

/**
 * Handle rendering of HTML content created by WP Rocket.
 *
 * @since 3.0
 * @author Remy Perona
 */
abstract class Abstract_Render implements Render_Interface {
	/**
	 * Path to the templates
	 *
	 * @since 3.0
	 * @author Remy Perona
	 *
	 * @var string
	 */
	private $template_path;

	/**
	 * Constructor
	 *
	 * @since 3.0
	 * @author Remy Perona
	 *
	 * @param string $template_path Path to the templates.
	 */
	public function __construct( $template_path ) {
		$this->template_path = $template_path;
	}

	/**
	 * Renders the given template if it's readable.
	 *
	 * @since 3.0
	 * @author Remy Perona
	 *
	 * @param string $template Template slug.
	 * @param array  $data     Data to pass to the template.
	 */
	public function generate( $template, $data = [] ) {
		$template_path = $this->get_template_path( $template );

		if ( ! rocket_direct_filesystem()->is_readable( $template_path ) ) {
			return;
		}

		ob_start();

		include $template_path;

		return trim( ob_get_clean() );
	}

	/**
	 * Returns the path a specific template.
	 *
	 * @since 3.0
	 * @author Remy Perona
	 *
	 * @param string $path Relative path to the template.
	 * @return string
	 */
	private function get_template_path( $path ) {
		return $this->template_path . '/' . $path . '.php';
	}

	/**
	 * Displays the button template.
	 *
	 * @since 3.0
	 * @author Remy Perona
	 *
	 * @param string $type   Type of button (can be button or link).
	 * @param string $action Action to be performed.
	 * @param array  $args   Optional array of arguments to populate the button attributes.
	 * @return void
	 */
	public function render_action_button( $type, $action, $args = [] ) {
		$default = [
			'label'      => '',
			'action'     => '',
			'url'        => '',
			'parameter'  => '',
			'attributes' => '',
			'tooltip'    => '',
			'icon'       => [
				'data'   => '',
				'before' => true,
			],
		];

		$args         = wp_parse_args( $args, $default );
		$args['icon'] = wp_parse_args( $args['icon'], $default['icon'] );

		if ( ! empty( $args['attributes'] ) ) {
			$attributes = '';
			foreach ( $args['attributes'] as $key => $value ) {
				if ( true === $value ) {
					$attributes .= ' ' . sanitize_key( $key );
					continue;
				}

				$attributes .= ' ' . sanitize_key( $key ) . '="' . esc_attr( $value ) . '"';
			}

			$args['attributes'] = $attributes;
		}

		if ( 'link' !== $type ) {
			$args['action'] = $action;
			echo $this->generate( 'buttons/button', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamic content is properly escaped in the view.
			return;
		}

		switch ( $action ) {
			case 'ask_support':
			case 'view_account':
				$args['url'] = rocket_get_external_url(
					'ask_support' === $action ? 'support' : 'account',
					[
						'utm_source' => 'wp_plugin',
						'utm_medium' => 'wp_rocket',
					]
				);
				break;
			case 'purge_cache':
			case 'preload':
			case 'rocket_purge_cloudflare':
			case 'rocket_purge_sucuri':
			case 'rocket_rollback':
			case 'rocket_export':
			case 'rocket_generate_critical_css':
			case 'rocket_purge_rocketcdn':
			case 'rocket_rocket_insights_add_homepage':
				$referer = '';

				if ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
					$referer = filter_var( wp_unslash( $_SERVER['REQUEST_URI'] ), FILTER_SANITIZE_URL );
					$referer = '&_wp_http_referer=' . rawurlencode( remove_query_arg( 'fl_builder', $referer ) );
				}

				$url = admin_url( 'admin-post.php?action=' . $action );

				$url .= $referer;

				if ( ! empty( $args['parameters'] ) ) {
					$url = add_query_arg( $args['parameters'], $url );
				}

				if ( 'purge_cache' === $action ) {
					$action .= '_all';
				}

				$args['url'] = wp_nonce_url( $url, $action );
				break;
			case 'documentation':
				$args['url'] = get_rocket_documentation_url();
				break;
		}

		echo $this->generate( 'buttons/link', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamic content is properly escaped in the view.
	}

	/**
	 * Displays a partial template.
	 *
	 * @since 3.0
	 *
	 * @param string $part Partial template name.
	 */
	public function render_part( $part ) {
		echo $this->generate( 'partials/' . $part ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamic content is properly escaped in the view.
	}

	/**
	 * Displays or returns a partial template with provided data.
	 *
	 * @since 3.20
	 *
	 * @param string $part             Partial template name (relative to 'partials/').
	 * @param mixed  $data             Data to pass to the template.
	 * @param bool   $return_template  Optional. Whether to return the template as a string instead of echoing it. Default false.
	 *
	 * @return void|string Returns the template string if $return_template is true, otherwise echoes the template.
	 */
	public function render_parts_with_data( string $part, $data, $return_template = false ) {
		$template = $this->generate( 'partials/' . $part, $data );

		if ( $return_template ) {
			return $template;
		}

		echo $template; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamic content is properly escaped in the view.
	}

	/**
	 * Builds the prompt sent to the support chat from a "More info" link.
	 *
	 * @param string $page    Settings tab title, as shown on screen.
	 * @param string $feature Option label, as shown on screen without its italic hint. Without one, the prompt only names the tab.
	 *
	 * @return string Plain text prompt.
	 */
	public function get_assistant_prompt( string $page, string $feature = '' ): string {
		$page    = $this->get_plain_label( $page );
		$feature = $this->get_plain_label( $feature );

		if ( '' === $feature ) {
			return sprintf(
				// translators: %s: settings tab name.
				__( 'I need help with \'%s\'', 'rocket' ),
				$page
			);
		}

		return sprintf(
			// translators: 1: settings tab name, 2: settings section name.
			__( 'I need help with \'%1$s\' > \'%2$s\'', 'rocket' ),
			$page,
			$feature
		);
	}

	/**
	 * Returns a label as plain text: without its italic hint (e.g. "(Enable Minify JavaScript files to select)") and with line breaks as spaces.
	 *
	 * @param string $label Label, possibly holding markup.
	 *
	 * @return string
	 */
	private function get_plain_label( string $label ): string {
		$label = (string) preg_replace( '/\s*\(?\s*<em\b[^>]*>.*?<\/em>\s*\)?/is', '', $label );
		$label = (string) preg_replace( '/<br\s*\/?>/i', ' ', $label );

		return trim( wp_strip_all_tags( $label ) );
	}

	/**
	 * Builds the attributes that make a "More info" link open the support chat when it is available.
	 *
	 * Without the chat the link keeps its own href and target. Values are not escaped.
	 *
	 * @param string $prompt Prompt to send to the chat.
	 *
	 * @return array<string, string> Attribute values by attribute name.
	 */
	public function get_more_info_attributes( string $prompt ): array {
		return [
			'data-wap-prompt'        => $prompt,
			'data-wpr_track_button'  => 'Documentation Link',
			'data-wpr_track_context' => 'General',
		];
	}

	/**
	 * Builds the escaped HTML attributes of a "More info" link, from the attributes of get_more_info_attributes().
	 *
	 * @param string $prompt Prompt to send to the chat.
	 *
	 * @return string Attributes with a leading space.
	 */
	public function get_more_info_attributes_html( string $prompt ): string {
		$html = '';

		foreach ( $this->get_more_info_attributes( $prompt ) as $name => $value ) {
			$html .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
		}

		return $html;
	}
}
