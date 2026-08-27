<?php
/**
 * AJAX handler for the product metabox's "Generate" action.
 *
 * @package B2B_Content_Generator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles AJAX requests from the product metabox.
 * All requests are verified with a nonce and capability check.
 */
class B2BCG_Ajax {

	/**
	 * Register the AJAX action.
	 */
	public static function init(): void {
		add_action( 'wp_ajax_b2bcg_generate', array( __CLASS__, 'handle_generate' ) );
		// No nopriv handler — this is admin-only.
	}

	/**
	 * Validate the request, generate content via the configured AI provider, and respond.
	 */
	public static function handle_generate(): void {
		// 1. Verify nonce.
		if ( ! check_ajax_referer( 'b2bcg_generate', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'b2b-content-gen' ) ), 403 );
		}

		// 2. Capability check.
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'b2b-content-gen' ) ), 403 );
		}

		// 3. Validate and sanitize input.
		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product ID.', 'b2b-content-gen' ) ) );
		}

		$options = array(
			'generate_desc'    => ! empty( $_POST['generate_desc'] ),
			'generate_excerpt' => ! empty( $_POST['generate_excerpt'] ),
			'generate_seo'     => ! empty( $_POST['generate_seo'] ),
			'tone'             => sanitize_key( $_POST['tone'] ?? B2BCG_Settings::get( 'tone', 'professional' ) ),
			'audience'         => sanitize_text_field( $_POST['audience'] ?? B2BCG_Settings::get( 'audience', '' ) ),
		);

		if ( ! $options['generate_desc'] && ! $options['generate_excerpt'] && ! $options['generate_seo'] ) {
			wp_send_json_error( array( 'message' => __( 'Please select at least one content type to generate.', 'b2b-content-gen' ) ) );
		}

		// 4. Collect product data.
		$product_data = B2BCG_Product_Data::collect( $product_id );
		if ( is_wp_error( $product_data ) ) {
			wp_send_json_error( array( 'message' => $product_data->get_error_message() ) );
		}

		// 5. Build prompt.
		$prompt = B2BCG_Prompt_Builder::build( $product_data, $options );

		// 6. Call AI provider.
		$result = B2BCG_API_Handler::generate( $prompt );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}
}
