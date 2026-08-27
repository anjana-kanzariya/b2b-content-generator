<?php
defined( 'ABSPATH' ) || exit;

/**
 * Builds structured B2B-focused prompts from WooCommerce product data.
 * Keeping prompt logic separate makes it easy to iterate without touching API code.
 */
class B2BCG_Prompt_Builder {

	/**
	 * Build the full prompt for the requested content types.
	 *
	 * @param array $product_data  Output from B2BCG_Product_Data::collect()
	 * @param array $options {
	 *     @type bool   $generate_desc     Generate full description.
	 *     @type bool   $generate_excerpt  Generate short excerpt.
	 *     @type bool   $generate_seo      Generate SEO meta.
	 *     @type string $tone              professional|technical|consultative|formal
	 *     @type string $audience          Optional: free-text description of target buyer.
	 * }
	 * @return array { system: string, user: string }
	 */
	public static function build( array $product_data, array $options ): array {
		$tone     = sanitize_text_field( $options['tone'] ?? 'professional' );
		$audience = sanitize_text_field( $options['audience'] ?? '' );

		$system = self::system_prompt( $tone, $audience );
		$user   = self::user_prompt( $product_data, $options );

		return [
			'system' => $system,
			'user'   => $user,
		];
	}

	// -------------------------------------------------------------------------

	private static function system_prompt( string $tone, string $audience ): string {
		$tone_map = [
			'professional'  => 'professional and authoritative',
			'technical'     => 'technical and specification-led, suitable for procurement teams',
			'consultative'  => 'consultative and solution-focused, addressing business pain points',
			'formal'        => 'formal and precise, suitable for regulated industries',
		];

		$tone_desc = $tone_map[ $tone ] ?? $tone_map['professional'];
		$audience_line = $audience
			? "The primary buyer persona is: {$audience}."
			: 'The audience is B2B buyers: procurement managers, operations leads, or business owners.';

		return "You are an expert B2B copywriter specialising in WooCommerce product content.\n"
			. "Your writing is {$tone_desc}. {$audience_line}\n"
			. "\n"
			. "Rules:\n"
			. "- Focus on business value, ROI, efficiency gains, and integration capability.\n"
			. "- Use industry-appropriate language — avoid consumer-facing fluff.\n"
			. "- Highlight technical specifications and compatibility where relevant.\n"
			. "- Never invent specifications not present in the product data.\n"
			. "- Do not include placeholder text or ask clarifying questions.\n"
			. '- Respond ONLY with valid JSON. No preamble, no markdown fences.';
	}

	private static function user_prompt( array $product_data, array $options ): string {
		$generate_desc    = ! empty( $options['generate_desc'] );
		$generate_excerpt = ! empty( $options['generate_excerpt'] );
		$generate_seo     = ! empty( $options['generate_seo'] );

		// Build a readable summary of the product data.
		$context = self::format_product_context( $product_data );

		// Tell the model exactly which fields to return.
		$requested = [];
		if ( $generate_desc )    $requested[] = '"description": "Full HTML product description (use <p>, <ul>, <li> tags). 150-300 words. Lead with business value."';
		if ( $generate_excerpt ) $requested[] = '"excerpt": "Plain text short description. 1-2 sentences. Lead with the core business benefit."';
		if ( $generate_seo )     $requested[] = '"seo_title": "SEO meta title. Max 60 characters."';
		if ( $generate_seo )     $requested[] = '"seo_description": "SEO meta description. Max 155 characters. Include a soft CTA."';

		$fields_json = implode( ",\n  ", $requested );

		return "Generate B2B product content for the following WooCommerce product.\n"
			. "\n"
			. "PRODUCT DATA:\n"
			. "{$context}\n"
			. "\n"
			. "Respond with a JSON object containing exactly these fields:\n"
			. "{\n"
			. "  {$fields_json}\n"
			. '}';
	}

	private static function format_product_context( array $d ): string {
		$lines = [];

		$lines[] = 'Name: ' . ( $d['name'] ?? 'N/A' );
		$lines[] = 'Type: ' . ( $d['type'] ?? 'N/A' );

		if ( ! empty( $d['sku'] ) )        $lines[] = 'SKU: ' . $d['sku'];
		if ( ! empty( $d['categories'] ) ) $lines[] = 'Categories: ' . implode( ', ', $d['categories'] );
		if ( ! empty( $d['tags'] ) )       $lines[] = 'Tags: ' . implode( ', ', $d['tags'] );

		if ( ! empty( $d['attributes'] ) ) {
			$lines[] = 'Attributes:';
			foreach ( $d['attributes'] as $key => $val ) {
				$lines[] = "  - {$key}: {$val}";
			}
		}

		if ( ! empty( $d['variation_attributes'] ) ) {
			$lines[] = 'Available variations:';
			foreach ( $d['variation_attributes'] as $attr => $options ) {
				if ( is_array( $options ) ) {
					$lines[] = '  - ' . wc_attribute_label( $attr ) . ': ' . implode( ', ', $options );
				}
			}
		}

		if ( ! empty( $d['weight'] ) ) $lines[] = 'Weight: ' . $d['weight'];

		$dims = $d['dimensions'] ?? [];
		if ( array_filter( $dims ) ) {
			$lines[] = 'Dimensions (LxWxH): ' . implode( ' x ', array_filter( $dims ) );
		}

		if ( ! empty( $d['long_desc'] ) )  $lines[] = 'Existing description: ' . wp_trim_words( $d['long_desc'], 80 );
		if ( ! empty( $d['short_desc'] ) ) $lines[] = 'Existing excerpt: ' . $d['short_desc'];

		// Include non-empty public meta as additional context.
		if ( ! empty( $d['meta'] ) ) {
			$meta_lines = [];
			foreach ( $d['meta'] as $key => $val ) {
				if ( is_string( $val ) && ! empty( $val ) ) {
					$meta_lines[] = "  - {$key}: " . wp_trim_words( $val, 20 );
				}
			}
			if ( $meta_lines ) {
				$lines[] = 'Custom fields:';
				$lines   = array_merge( $lines, $meta_lines );
			}
		}

		return implode( "\n", $lines );
	}
}
