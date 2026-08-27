<?php
defined( 'ABSPATH' ) || exit;

/**
 * Handles all outgoing AI API requests.
 * Each provider is isolated. All requests go through wp_remote_post().
 * API keys are never logged or exposed to the frontend.
 */
class B2BCG_API_Handler {

	/**
	 * Send a prompt to the configured provider and return parsed JSON content.
	 *
	 * @param  array $prompt  { system: string, user: string }
	 * @return array|WP_Error  Associative array of generated fields, or WP_Error.
	 */
	public static function generate( array $prompt ) {
		$provider = B2BCG_Settings::get( 'provider', 'openai' );
		$api_key  = B2BCG_Settings::get_api_key( $provider );

		if ( empty( $api_key ) ) {
			return new WP_Error(
				'missing_api_key',
				sprintf(
					/* translators: %s: provider name */
					__( 'No API key configured for provider: %s', 'b2b-content-gen' ),
					$provider
				)
			);
		}

		switch ( $provider ) {
			case 'claude':
				return self::call_claude( $prompt, $api_key );
			case 'gemini':
				return self::call_gemini( $prompt, $api_key );
			case 'openrouter':
				return self::call_openrouter( $prompt, $api_key );
			default:
				return self::call_openai( $prompt, $api_key );
		}
	}

	// -------------------------------------------------------------------------
	// Provider implementations
	// -------------------------------------------------------------------------

	private static function call_openai( array $prompt, string $key ) {
		$body = [
			'model'       => 'gpt-4o',
			'temperature' => 0.5,
			'messages'    => [
				[ 'role' => 'system', 'content' => $prompt['system'] ],
				[ 'role' => 'user',   'content' => $prompt['user'] ],
			],
			'response_format' => [ 'type' => 'json_object' ],
		];

		$response = self::post(
			'https://api.openai.com/v1/chat/completions',
			$body,
			[ 'Authorization' => 'Bearer ' . $key ]
		);

		if ( is_wp_error( $response ) ) return $response;

		$content = $response['choices'][0]['message']['content'] ?? '';
		return self::parse_json( $content );
	}

	private static function call_claude( array $prompt, string $key ) {
		$body = [
			'model'      => 'claude-opus-4-5',
			'max_tokens' => 1500,
			'system'     => $prompt['system'],
			'messages'   => [
				[ 'role' => 'user', 'content' => $prompt['user'] ],
			],
		];

		$response = self::post(
			'https://api.anthropic.com/v1/messages',
			$body,
			[
				'x-api-key'         => $key,
				'anthropic-version' => '2023-06-01',
			]
		);

		if ( is_wp_error( $response ) ) return $response;

		$content = $response['content'][0]['text'] ?? '';
		return self::parse_json( $content );
	}

	private static function call_gemini( array $prompt, string $key ) {
		$combined = $prompt['system'] . "\n\n" . $prompt['user'];

		$body = [
			'contents' => [
				[
					'parts' => [
						[ 'text' => $combined ],
					],
				],
			],
			'generationConfig' => [
				'temperature'     => 0.5,
				'responseMimeType' => 'application/json',
			],
		];

		$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-pro:generateContent';

		// Sent as a header rather than a query parameter so the key never ends up in server/proxy access logs.
		$response = self::post( $url, $body, [ 'x-goog-api-key' => $key ] );

		if ( is_wp_error( $response ) ) return $response;

		$content = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
		return self::parse_json( $content );
	}

	private static function call_openrouter( array $prompt, string $key ) {
		$model = B2BCG_Settings::get( 'openrouter_model', 'openai/gpt-4o' );

		$body = [
			'model'    => sanitize_text_field( $model ),
			'messages' => [
				[ 'role' => 'system', 'content' => $prompt['system'] ],
				[ 'role' => 'user',   'content' => $prompt['user'] ],
			],
		];

		$response = self::post(
			'https://openrouter.ai/api/v1/chat/completions',
			$body,
			[
				'Authorization' => 'Bearer ' . $key,
				'HTTP-Referer'  => get_site_url(),
				'X-Title'       => get_bloginfo( 'name' ),
			]
		);

		if ( is_wp_error( $response ) ) return $response;

		$content = $response['choices'][0]['message']['content'] ?? '';
		return self::parse_json( $content );
	}

	// -------------------------------------------------------------------------
	// Shared HTTP helper
	// -------------------------------------------------------------------------

	/**
	 * Perform a POST request via wp_remote_post.
	 *
	 * @return array|WP_Error  Decoded JSON body or WP_Error.
	 */
	private static function post( string $url, array $body, array $extra_headers ) {
		$headers = array_merge(
			[ 'Content-Type' => 'application/json' ],
			$extra_headers
		);

		$response = wp_remote_post( $url, [
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
			'timeout' => 60,
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$json = json_decode( $raw, true );

		if ( $code !== 200 ) {
			$message = $json['error']['message'] ?? $json['message'] ?? __( 'Unknown API error.', 'b2b-content-gen' );
			return new WP_Error( 'api_error_' . $code, esc_html( $message ) );
		}

		return $json;
	}

	/**
	 * Fields the AI response is allowed to contain. Anything else is discarded — the
	 * response is untrusted model output and its keys are rendered directly in wp-admin,
	 * so an unexpected key must never reach the browser unsanitized.
	 *
	 * @var string[]
	 */
	private const ALLOWED_RESULT_KEYS = [ 'description', 'excerpt', 'seo_title', 'seo_description' ];

	/**
	 * Strip any accidental markdown fences and decode JSON.
	 *
	 * @param  string $raw  Raw response body from the AI provider.
	 * @return array|WP_Error
	 */
	private static function parse_json( string $raw ) {
		$clean = preg_replace( '/^```(?:json)?\s*/i', '', trim( $raw ) );
		$clean = preg_replace( '/\s*```$/', '', $clean );

		$decoded = json_decode( $clean, true );

		if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $decoded ) ) {
			return new WP_Error(
				'json_parse_error',
				__( 'AI returned an unexpected response format. Please try again.', 'b2b-content-gen' )
			);
		}

		// Discard anything outside the known field set, then sanitize the remaining values.
		$allowed = array_intersect_key( $decoded, array_flip( self::ALLOWED_RESULT_KEYS ) );
		return array_map( 'wp_kses_post', $allowed );
	}
}
