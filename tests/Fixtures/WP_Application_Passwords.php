<?php
/**
 * WP_Application_Passwords stub for unit tests.
 */

if ( ! class_exists( 'WP_Application_Passwords' ) ) {
	class WP_Application_Passwords {
		const USERMETA_KEY_APPLICATION_PASSWORDS = '_application_passwords';

		public static function get_user_application_passwords( $user_id ) {
			return [];
		}

		public static function delete_application_password( $user_id, $uuid ) {
			return true;
		}
	}
}
