<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

use WP_Error;
use WP_Rocket\Engine\Common\JobManager\APIHandler\AbstractAPIClient;

/**
 * Reduces an answer of the synchronous SaaS endpoint to a SyncClient outcome plus job details in the shape of
 * APIClient::get_queue_job_status(), so the RUCSS Manager can store it.
 *
 * Checked in order: transport error (timeout or other), "Feature Disabled" pause, licence error (HTTP 401 or a
 * top-level 401/403 code), unexpected answer (HTTP not 200 or no returnvalue), SaaS failure, missing used CSS, success.
 */
class SyncResponseParser {
	/**
	 * Top-level body codes of a licence error. A 401/403 in the returnvalue is the code of the page fetch (basic
	 * auth, WAF), not of the licence: it is a SaaS failure, stored as the background lane does.
	 */
	const LICENCE_CODES = [ 401, 403 ];

	/**
	 * Reduces the HTTP response to an outcome and normalised job details.
	 *
	 * @param array|WP_Error $response HTTP response.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	public function parse( $response ): array {
		if ( is_wp_error( $response ) ) {
			return $this->parse_error( $response );
		}

		$http_code   = (int) wp_remote_retrieve_response_code( $response );
		$body        = $this->get_body( $response );
		$returnvalue = $this->get_array( $body, 'returnvalue' );

		if ( $this->is_feature_disabled( $body, $returnvalue ) ) {
			return $this->result( SyncClient::PAUSED, [], $http_code, AbstractAPIClient::FEATURE_DISABLED_ERROR );
		}

		if ( $this->is_licence_error( $http_code, $body ) ) {
			return $this->result( SyncClient::NO_LICENCE, [], 401, 'No licence' );
		}

		if ( 200 !== $http_code || empty( $returnvalue ) ) {
			return $this->unknown( $http_code );
		}

		return $this->classify( $returnvalue, $http_code );
	}

	/**
	 * Gives the outcome of a transport error: timeout (cURL 28 or "timed out") or transport_error.
	 *
	 * @param WP_Error $error Transport error.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function parse_error( WP_Error $error ): array {
		$message = $error->get_error_message();
		$timeout = false !== stripos( $message, 'cURL error 28' ) || false !== stripos( $message, 'timed out' );

		return $this->result( $timeout ? SyncClient::TIMEOUT : SyncClient::TRANSPORT_ERROR, [], 0, $message );
	}

	/**
	 * Classifies a returnvalue of an HTTP 200 answer: SaaS failure, missing used CSS or success.
	 *
	 * @param array $returnvalue Returnvalue of the answer.
	 * @param int   $http_code   HTTP code.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function classify( array $returnvalue, int $http_code ): array {
		$status = (string) ( $returnvalue['status'] ?? '' );

		if ( 'failed' === $status ) {
			return $this->parse_failure( $returnvalue, $http_code );
		}

		$css = $this->get_array( $returnvalue, 'contents' )['shakedCSS'] ?? '';

		if ( ! is_string( $css ) || '' === $css ) {
			return $this->parse_no_css( $returnvalue, $status, $http_code );
		}

		return $this->parse_success( $returnvalue, $status, $css );
	}

	/**
	 * Normalises a SaaS failure to the shape validate_and_fail() reads; unknown without code nor error.
	 *
	 * @param array $returnvalue Returnvalue of the answer.
	 * @param int   $http_code   HTTP code.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function parse_failure( array $returnvalue, int $http_code ): array {
		if ( ! isset( $returnvalue['code'] ) && ! isset( $returnvalue['error'] ) ) {
			return $this->unknown( $http_code );
		}

		return $this->failure_result( SyncClient::SAAS_FAILED, $returnvalue, 'failed' );
	}

	/**
	 * Normalises an answer without used CSS; unknown without status.
	 *
	 * @param array  $returnvalue Returnvalue of the answer.
	 * @param string $status      SaaS status.
	 * @param int    $http_code   HTTP code.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function parse_no_css( array $returnvalue, string $status, int $http_code ): array {
		if ( empty( $status ) ) {
			return $this->unknown( $http_code );
		}

		return $this->failure_result( SyncClient::NO_CSS, $returnvalue, $status );
	}

	/**
	 * Normalises a success, with shakedCSS_size computed when absent and message always set.
	 *
	 * @param array  $returnvalue Returnvalue of the answer.
	 * @param string $status      SaaS status.
	 * @param string $css         Used CSS.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function parse_success( array $returnvalue, string $status, string $css ): array {
		$contents = $this->get_array( $returnvalue, 'contents' );
		$code     = $this->get_code( $returnvalue, 200 );
		$message  = $this->get_message( $returnvalue );

		return $this->result(
			SyncClient::SUCCESS,
			[
				'code'     => $code,
				'status'   => '' !== $status ? $status : 'completed',
				'message'  => $message,
				'contents' => [
					'success'         => true,
					'shakedCSS'       => $css,
					'shakedCSS_size'  => isset( $contents['shakedCSS_size'] ) ? (int) $contents['shakedCSS_size'] : strlen( $css ),
					'orginalCSS_size' => (int) ( $contents['orginalCSS_size'] ?? 0 ),
				],
			],
			$code,
			$message
		);
	}

	/**
	 * Builds a non-success result with job details { code, status, message }, code 400 when the answer has none.
	 *
	 * @param string $outcome     Outcome.
	 * @param array  $returnvalue Returnvalue of the answer.
	 * @param string $status      Status of the job details.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function failure_result( string $outcome, array $returnvalue, string $status ): array {
		$code    = $this->get_code( $returnvalue, 400 );
		$message = $this->get_message( $returnvalue );

		return $this->result(
			$outcome,
			[
				'code'    => $code,
				'status'  => $status,
				'message' => $message,
			],
			$code,
			$message
		);
	}

	/**
	 * Whether the answer is the "Feature Disabled" pause, at the top level or in the returnvalue.
	 *
	 * @param array $body        Decoded body.
	 * @param array $returnvalue Returnvalue of the answer.
	 *
	 * @return bool
	 */
	private function is_feature_disabled( array $body, array $returnvalue ): bool {
		return in_array( AbstractAPIClient::FEATURE_DISABLED_ERROR, [ $body['error'] ?? '', $returnvalue['error'] ?? '' ], true );
	}

	/**
	 * Whether the answer is a licence error: HTTP 401, or a 401/403 code at the top level of the body.
	 *
	 * The code of the returnvalue is not checked: it is the code of the fetch of the page (a page behind basic auth
	 * or a WAF answers 401/403), which the background lane treats as a failed job, not as a licence error.
	 *
	 * @param int   $http_code HTTP code.
	 * @param array $body      Decoded body.
	 *
	 * @return bool
	 */
	private function is_licence_error( int $http_code, array $body ): bool {
		return 401 === $http_code || in_array( (int) ( $body['code'] ?? 0 ), self::LICENCE_CODES, true );
	}

	/**
	 * Decodes the JSON body, an empty array when it is not a JSON object.
	 *
	 * @param array $response HTTP response.
	 *
	 * @return array
	 */
	private function get_body( array $response ): array {
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		return is_array( $body ) ? $body : [];
	}

	/**
	 * Gives an array entry, an empty array when it is missing or not an array.
	 *
	 * @param array  $data Data.
	 * @param string $key  Key.
	 *
	 * @return array
	 */
	private function get_array( array $data, string $key ): array {
		return isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? $data[ $key ] : [];
	}

	/**
	 * Gives the code of a returnvalue, or a default when it has none.
	 *
	 * @param array $returnvalue Returnvalue of the answer.
	 * @param int   $default     Default code.
	 *
	 * @return int
	 */
	private function get_code( array $returnvalue, int $default ): int {
		return isset( $returnvalue['code'] ) ? (int) $returnvalue['code'] : $default;
	}

	/**
	 * Gives the message of a returnvalue, falling back to its error.
	 *
	 * @param array $returnvalue Returnvalue of the answer.
	 *
	 * @return string
	 */
	private function get_message( array $returnvalue ): string {
		return (string) ( $returnvalue['message'] ?? ( $returnvalue['error'] ?? '' ) );
	}

	/**
	 * Builds the result of an unexpected answer.
	 *
	 * @param int $http_code HTTP code.
	 *
	 * @return array{outcome: string, job_details: array, code: int, message: string}
	 */
	private function unknown( int $http_code ): array {
		return $this->result( SyncClient::UNKNOWN, [], $http_code, 'Unexpected response' );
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
}
