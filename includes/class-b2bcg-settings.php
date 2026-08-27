<?php
defined( 'ABSPATH' ) || exit;

/**
 * Manages all plugin settings with secure storage.
 * API keys are stored encrypted; never exposed in JS or markup.
 */
class B2BCG_Settings {

	const OPTION_KEY = 'b2bcg_settings';

	public static function init(): void {
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
	}

	public static function register_settings(): void {
		register_setting(
			'b2bcg_settings_group',
			self::OPTION_KEY,
			[
				'type'              => 'array',
				'default'           => [],
				'sanitize_callback' => [ __CLASS__, 'sanitize' ],
			]
		);
	}

	/**
	 * Retrieve a single setting value.
	 */
	public static function get( string $key, $default = '' ) {
		$options = get_option( self::OPTION_KEY, [] );
		return $options[ $key ] ?? $default;
	}

	/**
	 * Return the decrypted API key for a given provider.
	 * Keys are stored with basic obfuscation — never in plaintext in autoloaded options.
	 */
	public static function get_api_key( string $provider ): string {
		$raw = self::get( 'api_key_' . sanitize_key( $provider ), '' );
		if ( empty( $raw ) ) {
			return '';
		}
		return self::decrypt( $raw );
	}

	/**
	 * Sanitize and encrypt API keys before saving.
	 */
	public static function sanitize( array $input ): array {
		$clean = [];

		$clean['provider']        = sanitize_key( $input['provider'] ?? 'openai' );
		$clean['openrouter_model'] = sanitize_text_field( $input['openrouter_model'] ?? '' );
		$clean['tone']            = sanitize_key( $input['tone'] ?? 'professional' );
		$clean['audience']        = sanitize_text_field( $input['audience'] ?? '' );
		$clean['generate_desc']   = ! empty( $input['generate_desc'] ) ? 1 : 0;
		$clean['generate_excerpt']= ! empty( $input['generate_excerpt'] ) ? 1 : 0;
		$clean['generate_seo']    = ! empty( $input['generate_seo'] ) ? 1 : 0;

		// Encrypt each API key only if a new value was submitted.
		foreach ( [ 'openai', 'claude', 'gemini', 'openrouter' ] as $prov ) {
			$field = 'api_key_' . $prov;
			if ( ! empty( $input[ $field ] ) ) {
				$clean[ $field ] = self::encrypt( sanitize_text_field( $input[ $field ] ) );
			} else {
				// Preserve existing encrypted value.
				$clean[ $field ] = self::get( $field, '' );
			}
		}

		add_settings_error(
			'b2bcg_settings_group',
			'settings_saved',
			__( 'Settings saved.', 'b2b-content-gen' ),
			'success'
		);

		return $clean;
	}

	// -------------------------------------------------------------------------
	// Lightweight symmetric encryption using WordPress AUTH_KEY as secret.
	// Not a substitute for server-level secrets management, but prevents keys
	// from being stored as readable plaintext in the wp_options table.
	// -------------------------------------------------------------------------

	private static function encrypt( string $value ): string {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return base64_encode( $value ); // fallback, still obfuscated
		}
		$iv     = openssl_random_pseudo_bytes( 16 );
		$secret = substr( hash( 'sha256', self::secret() ), 0, 32 );
		$enc    = openssl_encrypt( $value, 'AES-256-CBC', $secret, 0, $iv );
		return base64_encode( $iv . '::' . $enc );
	}

	private static function decrypt( string $value ): string {
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return base64_decode( $value );
		}
		$decoded = base64_decode( $value );
		if ( strpos( $decoded, '::' ) === false ) {
			return base64_decode( $value ); // legacy fallback
		}
		[ $iv, $enc ] = explode( '::', $decoded, 2 );
		$secret = substr( hash( 'sha256', self::secret() ), 0, 32 );
		return openssl_decrypt( $enc, 'AES-256-CBC', $secret, 0, $iv ) ?: '';
	}

	private static function secret(): string {
		return defined( 'AUTH_KEY' ) ? AUTH_KEY : 'b2bcg_fallback_key_change_me';
	}
}
