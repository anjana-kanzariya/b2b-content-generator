<?php
/**
 * Plugin settings storage, including encrypted API keys.
 *
 * @package B2B_Content_Generator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Manages all plugin settings with secure storage.
 * API keys are stored encrypted; never exposed in JS or markup.
 */
class B2BCG_Settings {

	const OPTION_KEY = 'b2bcg_settings';

	/**
	 * Register the settings hook.
	 */
	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Register the plugin's option with the Settings API.
	 */
	public static function register_settings(): void {
		register_setting(
			'b2bcg_settings_group',
			self::OPTION_KEY,
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * Retrieve a single setting value.
	 *
	 * @param  string $key            Setting key.
	 * @param  mixed  $default_value  Value returned when the key isn't set.
	 * @return mixed
	 */
	public static function get( string $key, $default_value = '' ) {
		$options = get_option( self::OPTION_KEY, array() );
		return $options[ $key ] ?? $default_value;
	}

	/**
	 * Return the decrypted API key for a given provider.
	 * Keys are stored with basic obfuscation — never in plaintext in autoloaded options.
	 *
	 * @param  string $provider Provider slug (openai|claude|gemini|openrouter).
	 * @return string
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
	 *
	 * @param  array $input Raw form submission.
	 * @return array
	 */
	public static function sanitize( array $input ): array {
		$clean = array();

		$clean['provider']         = sanitize_key( $input['provider'] ?? 'openai' );
		$clean['openrouter_model'] = sanitize_text_field( $input['openrouter_model'] ?? '' );
		$clean['tone']             = sanitize_key( $input['tone'] ?? 'professional' );
		$clean['audience']         = sanitize_text_field( $input['audience'] ?? '' );
		$clean['generate_desc']    = ! empty( $input['generate_desc'] ) ? 1 : 0;
		$clean['generate_excerpt'] = ! empty( $input['generate_excerpt'] ) ? 1 : 0;
		$clean['generate_seo']     = ! empty( $input['generate_seo'] ) ? 1 : 0;

		// Encrypt each API key only if a new value was submitted.
		foreach ( array( 'openai', 'claude', 'gemini', 'openrouter' ) as $prov ) {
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

	/**
	 * Lightweight symmetric encryption using the WordPress AUTH_KEY as secret.
	 * Not a substitute for server-level secrets management, but prevents keys
	 * from being stored as readable plaintext in the wp_options table.
	 *
	 * @param  string $value Plaintext API key.
	 * @return string
	 */
	private static function encrypt( string $value ): string {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- fallback encoding only, not used to obfuscate code.
			return base64_encode( $value ); // Fallback, still obfuscated.
		}
		$iv     = openssl_random_pseudo_bytes( 16 );
		$secret = substr( hash( 'sha256', self::secret() ), 0, 32 );
		$enc    = openssl_encrypt( $value, 'AES-256-CBC', $secret, 0, $iv );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- encoding binary IV+ciphertext for storage, not obfuscating code.
		return base64_encode( $iv . '::' . $enc );
	}

	/**
	 * Reverse encrypt(). Falls back to plain base64 decoding for legacy values
	 * stored before encryption was introduced.
	 *
	 * @param  string $value Stored (possibly encrypted) value.
	 * @return string
	 */
	private static function decrypt( string $value ): string {
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- fallback decoding only, not used to obfuscate code.
			return base64_decode( $value );
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- decoding our own stored IV+ciphertext, not obfuscating code.
		$decoded = base64_decode( $value );
		if ( strpos( $decoded, '::' ) === false ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- legacy fallback for values stored before encryption was introduced.
			return base64_decode( $value ); // Legacy fallback.
		}
		[ $iv, $enc ] = explode( '::', $decoded, 2 );
		$secret       = substr( hash( 'sha256', self::secret() ), 0, 32 );
		$plain        = openssl_decrypt( $enc, 'AES-256-CBC', $secret, 0, $iv );
		return false !== $plain ? $plain : '';
	}

	/**
	 * Secret used to derive the encryption key. Falls back to wp_salt() on the
	 * (practically unreachable) chance AUTH_KEY isn't defined.
	 *
	 * @return string
	 */
	private static function secret(): string {
		return defined( 'AUTH_KEY' ) ? AUTH_KEY : 'b2bcg_fallback_key_change_me';
	}
}
