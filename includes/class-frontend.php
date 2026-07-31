<?php
/**
 * Front-end script enqueue.
 *
 * @package Pragma_Mercury_Pardot_Auto_Height
 */

namespace Pragma\Mercury;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public-facing script: only loaded when the feature is enabled and a
 * trusted origin has been configured.
 */
class Frontend {

	/**
	 * Registers the front-end enqueue hook.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	/**
	 * Enqueues and configures the auto-height listener script, but only
	 * when the feature is enabled and a trusted origin is set.
	 */
	public static function maybe_enqueue() {
		$enabled = get_option( Settings::OPTION_ENABLED, false );
		$origin  = get_option( Settings::OPTION_ORIGIN, '' );

		if ( ! $enabled || '' === $origin ) {
			return;
		}

		wp_enqueue_script(
			'pragma-mercury-auto-height',
			PRAGMA_MERCURY_URL . 'assets/js/auto-height.js',
			array(),
			filemtime( PRAGMA_MERCURY_DIR . 'assets/js/auto-height.js' ),
			true
		);

		wp_localize_script(
			'pragma-mercury-auto-height',
			'pragmaMercuryConfig',
			array(
				'origin' => $origin,
				'buffer' => absint( get_option( Settings::OPTION_BUFFER, Settings::DEFAULT_BUFFER ) ),
				'debug'  => (bool) get_option( Settings::OPTION_DEBUG, false ),
			)
		);
	}
}
