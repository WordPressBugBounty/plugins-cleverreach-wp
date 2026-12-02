<?php
/**
 * CleverReach WordPress Integration.
 *
 * @package CleverReach
 */

namespace CleverReach\WordPress\Components\Utility;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class OAuth_State
 *
 * Creates and validates the OAuth state parameter that binds the CleverReach authorization
 * callback to an authorization started by an administrator on this site.
 *
 * The state is stored in a transient keyed by its own hash, not by user ID, because the
 * callback is loaded inside a cross-site iframe and browsers do not send the WordPress
 * login cookie with it, so the current user is not known in the callback.
 *
 * @package CleverReach\WordPress\Components\Utility
 */
class OAuth_State {

	/**
	 * Prefix of the transient that holds a pending state.
	 */
	const TRANSIENT_PREFIX = 'cleverreach_oauth_state_';

	/**
	 * State lifetime in seconds (10 minutes).
	 */
	const LIFETIME = 600;

	/**
	 * Creates a new random state bound to the current user and stores it for a single use.
	 *
	 * @return string
	 *
	 * @throws \Exception When a secure random value cannot be generated.
	 */
	public static function create() {
		$state = bin2hex( random_bytes( 16 ) );

		set_transient(
			self::get_transient_name( $state ),
			array(
				'state'   => $state,
				'user_id' => get_current_user_id(),
			),
			self::LIFETIME
		);

		return $state;
	}

	/**
	 * Validates the state received in the callback and deletes it, so it can be used only once.
	 *
	 * The state is valid only if it was created on this site within its lifetime and the user
	 * who created it can still manage options.
	 *
	 * @param string|null $state State received in the callback.
	 *
	 * @return bool
	 */
	public static function consume( $state ) {
		if ( ! is_string( $state ) || '' === $state ) {
			return false;
		}

		$transient_name = self::get_transient_name( $state );
		$stored         = get_transient( $transient_name );

		// Only the request that actually deletes the transient may use the state,
		// so parallel requests with the same state cannot both pass.
		if ( ! delete_transient( $transient_name ) ) {
			return false;
		}

		if ( ! is_array( $stored ) || empty( $stored['state'] ) || empty( $stored['user_id'] ) ) {
			return false;
		}

		if ( ! hash_equals( (string) $stored['state'], $state ) ) {
			return false;
		}

		return user_can( (int) $stored['user_id'], 'manage_options' );
	}

	/**
	 * Returns transient name for the given state.
	 *
	 * @param string $state State value.
	 *
	 * @return string
	 */
	private static function get_transient_name( $state ) {
		return self::TRANSIENT_PREFIX . hash( 'sha256', $state );
	}
}
