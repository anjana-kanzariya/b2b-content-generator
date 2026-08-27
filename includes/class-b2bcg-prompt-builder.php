<?php
/**
 * B2B-focused AI prompt construction.
 *
 * @package B2B_Content_Generator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds structured B2B-focused prompts from WooCommerce product data.
 * Keeping prompt logic separate makes it easy to iterate without touching API code.
 */
class B2BCG_Prompt_Builder {

	/**
	 * Build the full prompt for the requested content types.
	 *
	 * @param array $product_data  Output from B2BCG_Product_Data::collect().
	 * @param array $options {
	 *     Content generation options.
	 *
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

		return array(
			'system' => $system,
			'user'   => $user,
		);
	}

	// -------------------------------------------------------------------------

	/**
	 * Build the system prompt for the given tone and buyer persona.
	 *
	 * @param  string $tone     One of the keys in the internal tone map.
	 * @param  string $audience Optional free-text buyer persona.
	 * @return string
	 */
	private static function system_prompt( string $tone, string $audience ): string {
		$tone_map = array(
			'professional' => 'professional and authoritative',
			'technical'    => 'technical and specification-led, suitable for procurement teams',
			'consultative' => 'consultative and solution-focused, addressing business pain points',
			'formal'       => 'formal and precise, suitable for regulated industries',
		);

		$tone_desc     = $tone_map[ $tone ] ?? $tone_map['professional'];
		$audience_line = $audience
			? "The primary buyer persona is: {$audience}."
			: 'The audience is B2B buyers: procurement managers, operations leads, or business owners.';

		return <<<PROMPT
You are an expert B2B copywriter specialising in WooCommerce product content.
Your writing is {$tone_desc}. {$audience_line}

Rules:
- Focus on business value, ROI, efficiency gains, and integration capability.
- Use industry-appropriate language — avoid consumer-facing fluff.
- Highlight technical specifications and compatibility where relevant.
- Never invent specifications not present in the product data.
- Do not include placeholder text or ask clarifying questions.
- Respond ONLY with valid JSON. No preamble, no markdown fences.
PROMPT;
	}

	/**
	 * Build the user prompt: product context plus the requested output fields.
	 *
	 * @param  array $product_data Output from B2BCG_Product_Data::collect().
	 * @param  array $options      See B2BCG_Prompt_Builder::build().
	 * @return string
	 */
	private static function user_prompt( array $product_data, array $options ): string {
		$generate_desc    = ! empty( $options['generate_desc'] );
		$generate_excerpt = ! empty( $options['generate_excerpt'] );
		$generate_seo     = ! empty( $options['generate_seo'] );

		// Build a readable summary of the product data.
		$context = self::format_product_context( $product_data );

		// Tell the model exactly which fields to return.
		$requested = array();
		if ( $generate_desc ) {
			$requested[] = '"description": "Full HTML product description (use <p>, <ul>, <li> tags). 150-300 words. Lead with business value."';
		}
		if ( $generate_excerpt ) {
			$requested[] = '"excerpt": "Plain text short description. 1-2 sentences. Lead with the core business benefit."';
		}
		if ( $generate_seo ) {
			$requested[] = '"seo_title": "SEO meta title. Max 60 characters."';
		}
		if ( $generate_seo ) {
			$requested[] = '"seo_description": "SEO meta description. Max 155 characters. Include a soft CTA."';
		}

		$fields_json = implode( ",\n  ", $requested );

		return <<<PROMPT
Generate B2B product content for the following WooCommerce product.

PRODUCT DATA:
{$context}

Respond with a JSON object containing exactly these fields:
{
  {$fields_json}
}
PROMPT;
	}

	/**
	 * Render collected product data as a plain-text block for the AI prompt.
	 *
	 * @param  array $d Output from B2BCG_Product_Data::collect().
	 * @return string
	 */
	private static function format_product_context( array $d ): string {
		$lines = array();

		$lines[] = 'Name: ' . ( $d['name'] ?? 'N/A' );
		$lines[] = 'Type: ' . ( $d['type'] ?? 'N/A' );

		if ( ! empty( $d['sku'] ) ) {
			$lines[] = 'SKU: ' . $d['sku'];
		}
		if ( ! empty( $d['categories'] ) ) {
			$lines[] = 'Categories: ' . implode( ', ', $d['categories'] );
		}
		if ( ! empty( $d['tags'] ) ) {
			$lines[] = 'Tags: ' . implode( ', ', $d['tags'] );
		}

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

		if ( ! empty( $d['weight'] ) ) {
			$lines[] = 'Weight: ' . $d['weight'];
		}

		$dims = $d['dimensions'] ?? array();
		if ( array_filter( $dims ) ) {
			$lines[] = 'Dimensions (LxWxH): ' . implode( ' x ', array_filter( $dims ) );
		}

		if ( ! empty( $d['long_desc'] ) ) {
			$lines[] = 'Existing description: ' . wp_trim_words( $d['long_desc'], 80 );
		}
		if ( ! empty( $d['short_desc'] ) ) {
			$lines[] = 'Existing excerpt: ' . $d['short_desc'];
		}

		// Include non-empty public meta as additional context.
		if ( ! empty( $d['meta'] ) ) {
			$meta_lines = array();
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
