<?php
/**
 * Outgoing AI provider API requests.
 *
 * @package B2B_Content_Generator
 */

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
	 * @param  array $prompt  { system: string, user: string }.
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

	/**
	 * Call the OpenAI Chat Completions API.
	 *
	 * @param  array  $prompt { system: string, user: string }.
	 * @param  string $key    API key.
	 * @return array|WP_Error
	 */
	private static function call_openai( array $prompt, string $key ) {
		$body = array(
			'model'           => 'gpt-4o',
			'temperature'     => 0.5,
			'messages'        => array(
				array(
					'role'    => 'system',
					'content' => $prompt['system'],
				),
				array(
					'role'    => 'user',
					'content' => $prompt['user'],
				),
			),
			'response_format' => array( 'type' => 'json_object' ),
		);

		$response = self::post(
			'https://api.openai.com/v1/chat/completions',
			$body,
			array( 'Authorization' => 'Bearer ' . $key )
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$content = $response['choices'][0]['message']['content'] ?? '';
		return self::parse_json( $content );
	}

	/**
	 * Call the Anthropic Messages API.
	 *
	 * @param  array  $prompt { system: string, user: string }.
	 * @param  string $key    API key.
	 * @return array|WP_Error
	 */
	private static function call_claude( array $prompt, string $key ) {
		$body = array(
			'model'      => 'claude-opus-4-5',
			'max_tokens' => 1500,
			'system'     => $prompt['system'],
			'messages'   => array(
				array(
					'role'    => 'user',
					'content' => $prompt['user'],
				),
			),
		);

		$response = self::post(
			'https://api.anthropic.com/v1/messages',
			$body,
			array(
				'x-api-key'         => $key,
				'anthropic-version' => '2023-06-01',
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$content = $response['content'][0]['text'] ?? '';
		return self::parse_json( $content );
	}

	/**
	 * Call the Google Gemini generateContent API.
	 *
	 * @param  array  $prompt { system: string, user: string }.
	 * @param  string $key    API key.
	 * @return array|WP_Error
	 */
	private static function call_gemini( array $prompt, string $key ) {
		$combined = $prompt['system'] . "\n\n" . $prompt['user'];

		$body = array(
			'contents'         => array(
				array(
					'parts' => array(
						array( 'text' => $combined ),
					),
				),
			),
			'generationConfig' => array(
				'temperature'      => 0.5,
				'responseMimeType' => 'application/json',
			),
		);

		$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-pro:generateContent?key=' . $key;

		$response = self::post( $url, $body, array() );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$content = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
		return self::parse_json( $content );
	}

	/**
	 * Call the OpenRouter chat completions API.
	 *
	 * @param  array  $prompt { system: string, user: string }.
	 * @param  string $key    API key.
	 * @return array|WP_Error
	 */
	private static function call_openrouter( array $prompt, string $key ) {
		$model = B2BCG_Settings::get( 'openrouter_model', 'openai/gpt-4o' );

		$body = array(
			'model'    => sanitize_text_field( $model ),
			'messages' => array(
				array(
					'role'    => 'system',
					'content' => $prompt['system'],
				),
				array(
					'role'    => 'user',
					'content' => $prompt['user'],
				),
			),
		);

		$response = self::post(
			'https://openrouter.ai/api/v1/chat/completions',
			$body,
			array(
				'Authorization' => 'Bearer ' . $key,
				'HTTP-Referer'  => get_site_url(),
				'X-Title'       => get_bloginfo( 'name' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$content = $response['choices'][0]['message']['content'] ?? '';
		return self::parse_json( $content );
	}

	// -------------------------------------------------------------------------
	// Shared HTTP helper
	// -------------------------------------------------------------------------

	/**
	 * Perform a POST request via wp_remote_post.
	 *
	 * @param  string $url           Request URL.
	 * @param  array  $body          Request body, JSON-encoded before sending.
	 * @param  array  $extra_headers Provider-specific headers merged with the JSON content type.
	 * @return array|WP_Error  Decoded JSON body or WP_Error.
	 */
	private static function post( string $url, array $body, array $extra_headers ) {
		$headers = array_merge(
			array( 'Content-Type' => 'application/json' ),
			$extra_headers
		);

		$response = wp_remote_post(
			$url,
			array(
				'headers' => $headers,
				'body'    => wp_json_encode( $body ),
				'timeout' => 60,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$json = json_decode( $raw, true );

		if ( 200 !== $code ) {
			$message = $json['error']['message'] ?? $json['message'] ?? __( 'Unknown API error.', 'b2b-content-gen' );
			return new WP_Error( 'api_error_' . $code, esc_html( $message ) );
		}

		return $json;
	}

	/**
	 * Strip any accidental markdown fences and decode JSON.
	 *
	 * @param  string $raw Raw response body from the AI provider.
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

		// Sanitize all returned values.
		return array_map( 'wp_kses_post', $decoded );
	}
}
