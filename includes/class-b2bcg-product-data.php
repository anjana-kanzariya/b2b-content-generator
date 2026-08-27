<?php
/**
 * WooCommerce product data collection for AI prompt building.
 *
 * @package B2B_Content_Generator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Collects structured product data from WooCommerce.
 * Used to build rich AI prompts without the caller knowing WC internals.
 */
class B2BCG_Product_Data {

	/**
	 * Return a structured array of product data for prompt building.
	 *
	 * @param  int $product_id Product ID.
	 * @return array|WP_Error
	 */
	public static function collect( int $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product instanceof WC_Product ) {
			return new WP_Error( 'invalid_product', __( 'Product not found.', 'b2b-content-gen' ) );
		}

		$data = array(
			'id'            => $product->get_id(),
			'name'          => $product->get_name(),
			'type'          => $product->get_type(),
			'sku'           => $product->get_sku(),
			'status'        => $product->get_status(),
			'short_desc'    => wp_strip_all_tags( $product->get_short_description() ),
			'long_desc'     => wp_strip_all_tags( $product->get_description() ),
			'price'         => $product->get_price(),
			'regular_price' => $product->get_regular_price(),
			'sale_price'    => $product->get_sale_price(),
			'weight'        => $product->get_weight(),
			'dimensions'    => array(
				'length' => $product->get_length(),
				'width'  => $product->get_width(),
				'height' => $product->get_height(),
			),
			'categories'    => self::get_term_names( $product_id, 'product_cat' ),
			'tags'          => self::get_term_names( $product_id, 'product_tag' ),
			'attributes'    => self::get_attributes( $product ),
			'meta'          => self::get_relevant_meta( $product_id ),
		);

		// Variable products: collect variation attributes as context.
		if ( $product->is_type( 'variable' ) ) {
			/** Narrow the type for the variation-attributes call below. @var WC_Product_Variable $product */
			$data['variation_attributes'] = $product->get_variation_attributes();
		}

		return $data;
	}

	// -------------------------------------------------------------------------

	/**
	 * Return the names of a product's terms for a given taxonomy.
	 *
	 * @param  int    $product_id Product ID.
	 * @param  string $taxonomy   Taxonomy slug (e.g. product_cat, product_tag).
	 * @return string[]
	 */
	private static function get_term_names( int $product_id, string $taxonomy ): array {
		$terms = get_the_terms( $product_id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}
		return wp_list_pluck( $terms, 'name' );
	}

	/**
	 * Flatten a product's attributes into a name => comma-separated-options map.
	 *
	 * @param  WC_Product $product Product to read attributes from.
	 * @return array<string, string>
	 */
	private static function get_attributes( WC_Product $product ): array {
		$result = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( $attribute instanceof WC_Product_Attribute ) {
				$result[ $attribute->get_name() ] = implode( ', ', $attribute->get_options() );
			}
		}
		return $result;
	}

	/**
	 * Pull a curated list of custom meta that's commonly used in B2B setups
	 * (e.g. ACF fields, trade-specific fields). Only includes non-private,
	 * non-WC-internal keys to avoid leaking system meta.
	 *
	 * @param  int $product_id Product ID.
	 * @return array
	 */
	private static function get_relevant_meta( int $product_id ): array {
		$all  = get_post_meta( $product_id );
		$keep = array();
		foreach ( $all as $key => $values ) {
			// Skip WooCommerce internal meta and private meta.
			if ( str_starts_with( $key, '_' ) ) {
				continue;
			}
			$keep[ $key ] = maybe_unserialize( $values[0] ?? '' );
		}
		return $keep;
	}
}
