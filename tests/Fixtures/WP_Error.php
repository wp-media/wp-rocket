<?php

if ( ! class_exists( 'WP_Error') ) {
	class WP_Error {
		private $code;
		private $message;
		private $error_data;
		private $codes = [];

		public function __construct( $code = '', $message = '', $error_data = '' ) {
			$this->code = $code;
			$this->message = $message;
			$this->error_data = $error_data;
		}

		public function get_error_code() {
			return $this->code;
		}

		public function get_error_message() {
			return $this->message;
		}

		public function get_error_data() {
			return $this->error_data;
		}

		public function add( $code, $message, $data = '' ) {
			if ( '' === $this->code ) {
				$this->code       = $code;
				$this->message    = $message;
				$this->error_data = $data;
			}

			$this->codes[] = $code;
		}

		public function has_errors() {
			return '' !== $this->code;
		}

		public function get_error_codes() {
			return '' === $this->code ? [] : array_unique( array_merge( [ $this->code ], $this->codes ) );
		}
	}
}
