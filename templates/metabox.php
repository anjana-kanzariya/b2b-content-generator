<?php defined( 'ABSPATH' ) || exit; ?>
<div class="b2bcg-metabox">
    <p class="b2bcg-hint">
        <?php esc_html_e( 'Generates content from this product\'s existing data — name, categories, attributes, and custom fields.', 'b2b-content-gen' ); ?>
    </p>

    <label class="b2bcg-check">
        <input type="checkbox" name="b2bcg_desc" value="1" <?php checked( $options['generate_desc'] ); ?>>
        <?php esc_html_e( 'Full description', 'b2b-content-gen' ); ?>
    </label>
    <label class="b2bcg-check">
        <input type="checkbox" name="b2bcg_excerpt" value="1" <?php checked( $options['generate_excerpt'] ); ?>>
        <?php esc_html_e( 'Short excerpt', 'b2b-content-gen' ); ?>
    </label>
    <label class="b2bcg-check">
        <input type="checkbox" name="b2bcg_seo" value="1" <?php checked( $options['generate_seo'] ); ?>>
        <?php esc_html_e( 'SEO title & description', 'b2b-content-gen' ); ?>
    </label>

    <button type="button"
        class="button button-primary b2bcg-generate"
        data-product-id="<?php echo esc_attr( $post->ID ); ?>">
        <?php esc_html_e( 'Generate B2B Content', 'b2b-content-gen' ); ?>
    </button>

    <div class="b2bcg-result" style="display:none;">
        <div class="b2bcg-result-inner"></div>
        <button type="button" class="button b2bcg-apply">
            <?php esc_html_e( 'Apply to product', 'b2b-content-gen' ); ?>
        </button>
    </div>

    <div class="b2bcg-error" style="display:none;"></div>
</div>