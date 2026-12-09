<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

use WP_Error;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\LogScrubber;
use WP_Rocket\Engine\Common\JobManager\APIHandler\AbstractAPIClient;
use WP_Rocket\Engine\Common\Utils;
use WP_Rocket\Logger\LoggerAware;
use WP_Rocket\Logger\LoggerAwareInterface;

/**
 * Builds the used CSS of one page with a single blocking call to the synchronous SaaS endpoint.
 *
 * Standalone on purpose: it never writes the RUCSS error counter, the "Feature Disabled" pause or the licence
 * options the background API client writes, and it never returns the raw response. Every answer is reduced to an
 * outcome plus job details in the shape of APIClient::get_queue_job_status(), so the RUCSS Manager can store it.
 */
class SyncClient implements LoggerAwareInterface {
	use LoggerAware;

	/**
	 * Default SaaS base URL, overridden by the WP_ROCKET_SAAS_API_URL constant.
	 */
	const API_URL = 'https://saas.wp-rocket.me/';

	/**
	 * Path of the synchronous endpoint, after the base URL.
	 */
	const REQUEST_PATH = 'api/';

	/**
	 * Outcomes returned by request().
	 */
	const SUCCESS         = 'success';
	const SAAS_FAILED     = 'saas_failed';
	const NO_CSS          = 'no_css';
	const TIMEOUT         = 'timeout';
	const TRANSPORT_ERROR = 'transport_error';
	const NO_LICENCE      = 'no_licence';
	const PAUSED          = 'paused';
	const UNKNOWN         = 'unknown';

	/**
	 * Plugin options instance.
	 *
	 * @var Options_Data
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param Options_Data $options Plugin options instance.
	 */
	public function __construct( Options_Data $options ) {
		$this->options = $options;
	}

	/**
	 * Sends one page to the synchronous endpoint and normalises the answer.
	 *
	 * @param string $url       Page URL, as stored in the used CSS table.
	 * @param bool   $is_mobile Whether the mobile version is built.
	 * @param array  $config    Request parameters from Manager::set_request_param(); only the safelist and skipped attributes are sent.
	 * @param int    $timeout   Request timeout in seconds.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	public function request( string $url, bool $is_mobile, array $config, int $timeout ): array {
		$base_url = (string) rocket_get_constant( 'WP_ROCKET_SAAS_API_URL', false );
		$api_url  = ( '' !== $base_url ? $base_url : self::API_URL ) . self::REQUEST_PATH;

		$saas_url = add_query_arg(
			[
				'nowprocket'  => 1,
				'no_optimize' => 1,
			],
			user_trailingslashit( $url )
		);

		/**
		 * Filter the url that is sent to Saas.
		 *
		 * @param string $saas_url contains the URL that is sent to Saas.
		 * @param string $optimization_type Optimization type.
		 * @return string
		 */
		$saas_url = wpm_apply_filters_typed( 'string', 'rocket_saas_api_queued_url', $saas_url, 'rucss' );

		$response = wp_remote_post(
			$api_url,
			[
				'body'        => [
					'url'         => $saas_url,
					'config'      => [
						'is_mobile'      => $is_mobile,
						'is_home'        => Utils::is_home( $url ),
						'rucss_safelist' => $config['rucss_safelist'] ?? [],
						'skip_attr'      => $config['skip_attr'] ?? [],
					],
					'credentials' => [
						'wpr_email' => $this->options->get( 'consumer_email', '' ),
						'wpr_key'   => $this->options->get( 'consumer_key', '' ),
					],
				],
				'timeout'     => $timeout,
				'redirection' => 0,
			]
		);

		$result = $this->parse_response( $response );

		if ( self::SUCCESS !== $result['outcome'] ) {
			$this->log_failure( $url, $result, $response );
		}

		return $result;
	}

	/**
	 * Reduces the HTTP response to an outcome and normalised job details.
	 *
	 * @param array|WP_Error $response HTTP response.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function parse_response( $response ): array {
		if ( is_wp_error( $response ) ) {
			$message = $response->get_error_message();
			$outcome = ( false !== stripos( $message, 'cURL error 28' ) || false !== stripos( $message, 'timed out' ) )
				? self::TIMEOUT
				: self::TRANSPORT_ERROR;

			return $this->result( $outcome, [], 0, $message );
		}

		$http_code   = (int) wp_remote_retrieve_response_code( $response );
		$body        = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$body        = is_array( $body ) ? $body : [];
		$returnvalue = isset( $body['returnvalue'] ) && is_array( $body['returnvalue'] ) ? $body['returnvalue'] : [];

		if (
			AbstractAPIClient::FEATURE_DISABLED_ERROR === ( $body['error'] ?? '' )
			|| AbstractAPIClient::FEATURE_DISABLED_ERROR === ( $returnvalue['error'] ?? '' )
		) {
			return $this->result( self::PAUSED, [], $http_code, AbstractAPIClient::FEATURE_DISABLED_ERROR );
		}

		if (
			401 === $http_code
			|| in_array( (int) ( $body['code'] ?? 0 ), [ 401, 403 ], true )
			|| in_array( (int) ( $returnvalue['code'] ?? 0 ), [ 401, 403 ], true )
		) {
			return $this->result( self::NO_LICENCE, [], 401, 'No licence' );
		}

		if ( 200 !== $http_code || empty( $returnvalue ) ) {
			return $this->result( self::UNKNOWN, [], $http_code, 'Unexpected response' );
		}

		$code      = isset( $returnvalue['code'] ) ? (int) $returnvalue['code'] : 400;
		$status    = (string) ( $returnvalue['status'] ?? '' );
		$message   = (string) ( $returnvalue['message'] ?? ( $returnvalue['error'] ?? '' ) );
		$contents  = isset( $returnvalue['contents'] ) && is_array( $returnvalue['contents'] ) ? $returnvalue['contents'] : [];
		$shakedcss = $contents['shakedCSS'] ?? '';

		if ( 'failed' === $status ) {
			if ( ! isset( $returnvalue['code'] ) && ! isset( $returnvalue['error'] ) ) {
				return $this->result( self::UNKNOWN, [], $http_code, 'Unexpected response' );
			}

			return $this->result(
				self::SAAS_FAILED,
				[
					'code'    => $code,
					'status'  => 'failed',
					'message' => $message,
				],
				$code,
				$message
			);
		}

		if ( ! is_string( $shakedcss ) || '' === $shakedcss ) {
			if ( empty( $status ) ) {
				return $this->result( self::UNKNOWN, [], $http_code, 'Unexpected response' );
			}

			return $this->result(
				self::NO_CSS,
				[
					'code'    => $code,
					'status'  => $status,
					'message' => $message,
				],
				$code,
				$message
			);
		}

		return $this->result(
			self::SUCCESS,
			[
				'code'     => isset( $returnvalue['code'] ) ? $code : 200,
				'status'   => '' !== $status ? $status : 'completed',
				'message'  => $message,
				'contents' => [
					'success'         => true,
					'shakedCSS'       => $shakedcss,
					'shakedCSS_size'  => isset( $contents['shakedCSS_size'] ) ? (int) $contents['shakedCSS_size'] : strlen( $shakedcss ),
					'orginalCSS_size' => (int) ( $contents['orginalCSS_size'] ?? 0 ),
				],
			],
			isset( $returnvalue['code'] ) ? $code : 200,
			$message
		);
	}

	/**
	 * Builds the result array.
	 *
	 * @param string $outcome     Outcome.
	 * @param array  $job_details Normalised job details.
	 * @param int    $code        Code.
	 * @param string $message     Message.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function result( string $outcome, array $job_details, int $code, string $message ): array {
		return [
			'outcome'     => $outcome,
			'job_details' => $job_details,
			'code'        => $code,
			'message'     => $message,
		];
	}

	/**
	 * Logs a non-success answer without the request arguments, with the used CSS replaced by its length and the
	 * licence key scrubbed.
	 *
	 * @param string         $url      Page URL.
	 * @param array          $result   Normalised result.
	 * @param array|WP_Error $response HTTP response.
	 *
	 * @return void
	 */
	private function log_failure( string $url, array $result, $response ) {
		$body = [];

		if ( is_array( $response ) ) {
			$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			$body    = is_array( $decoded ) ? $this->truncate_css( $decoded ) : substr( (string) wp_remote_retrieve_body( $response ), 0, 500 );
		}

		$error = '';

		if ( is_array( $body ) ) {
			$error = (string) ( $body['returnvalue']['error'] ?? ( $body['error'] ?? '' ) );
		}

		$this->logger::error(
			'RUCSS fast lane: SaaS request failed.',
			LogScrubber::scrub(
				[
					'url'     => $url,
					'outcome' => $result['outcome'],
					'code'    => $result['code'],
					'message' => $result['message'],
					'error'   => $error,
					'body'    => $body,
				],
				(string) $this->options->get( 'consumer_key', '' )
			)
		);
	}

	/**
	 * Replaces every shakedCSS value by its length.
	 *
	 * @param array $data Decoded body.
	 *
	 * @return array
	 */
	private function truncate_css( array $data ): array {
		foreach ( $data as $key => $value ) {
			if ( 'shakedCSS' === $key && is_string( $value ) ) {
				$data[ $key ] = '[' . strlen( $value ) . ' bytes]';
				continue;
			}

			if ( is_array( $value ) ) {
				$data[ $key ] = $this->truncate_css( $value );
			}
		}

		return $data;
	}
}
