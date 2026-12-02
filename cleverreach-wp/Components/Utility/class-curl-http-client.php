<?php
/**
 * CleverReach WordPress Integration.
 *
 * @package CleverReach
 */

namespace CleverReach\WordPress\Components\Utility;

use CleverReach\WordPress\IntegrationCore\Infrastructure\Utility\CurlHttpClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class Curl_Http_Client
 *
 * cURL HTTP client that verifies TLS certificates. The integration core client disables
 * certificate verification for all requests.
 *
 * @package CleverReach\WordPress\Components\Utility
 */
class Curl_Http_Client extends CurlHttpClient {

	/**
	 * Applies options from configuration and then sets the TLS verification options.
	 * This is the last step before the options are passed to cURL, so nothing can override them.
	 */
	protected function setCurlSessionOptionsFromConfiguration() {
		parent::setCurlSessionOptionsFromConfiguration();

		$verify = $this->should_verify_ssl( $this->curlOptions[ CURLOPT_URL ] );

		$this->curlOptions[ CURLOPT_SSL_VERIFYPEER ] = $verify;
		$this->curlOptions[ CURLOPT_SSL_VERIFYHOST ] = $verify ? 2 : 0;

		if ( $verify ) {
			$ca_bundle = ABSPATH . WPINC . '/certificates/ca-bundle.crt';
			if ( is_readable( $ca_bundle ) ) {
				$this->curlOptions[ CURLOPT_CAINFO ] = $ca_bundle;
			}
		}
	}

	/**
	 * Returns whether the certificate of the requested host should be verified.
	 *
	 * Requests to this site itself (asynchronous process requests) follow the WordPress default
	 * for loopback requests, which does not verify the certificate, because many sites use
	 * self-signed certificates locally. All other requests are verified.
	 *
	 * @param string $url Request URL.
	 *
	 * @return bool
	 */
	private function should_verify_ssl( $url ) {
		$request_host = strtolower( (string) parse_url( $url, PHP_URL_HOST ) );
		$site_host    = strtolower( (string) parse_url( get_site_url(), PHP_URL_HOST ) );

		if ( '' !== $request_host && $request_host === $site_host ) {
			/** This filter is documented in wp-includes/class-wp-http-streams.php */
			return (bool) apply_filters( 'https_local_ssl_verify', false, $url );
		}

		return true;
	}
}
