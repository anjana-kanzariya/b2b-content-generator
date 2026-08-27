<?php
defined( 'ABSPATH' ) || exit;

class B2BCG_Admin {

	public static function init(): void {
		add_action( 'admin_menu',            [ __CLASS__, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );

		// Add Generate button metabox on product edit screen.
		add_action( 'add_meta_boxes',        [ __CLASS__, 'register_metabox' ] );

		// Adds settings link on plugin page
		add_filter( 'plugin_action_links_' . plugin_basename( B2BCG_PLUGIN_FILE ), [ __CLASS__, 'add_action_links' ] );
	}

	public static function register_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'B2B AI Content Generator', 'b2b-content-generator' ),
			__( 'AI Content Gen', 'b2b-content-generator' ),
			'manage_woocommerce',
			'b2bcg-settings',
			[ __CLASS__, 'render_settings_page' ]
		);
	}

	public static function enqueue_assets( string $hook ): void {
		$allowed_hooks = [ 'post.php', 'post-new.php', 'woocommerce_page_b2bcg-settings' ];
		if ( ! in_array( $hook, $allowed_hooks, true ) ) {
			return;
		}
		// Only enqueue on product screens.
		global $post;
		if ( isset( $post ) && $post->post_type !== 'product' && $hook !== 'woocommerce_page_b2bcg-settings' ) {
			return;
		}

		wp_enqueue_style(
			'b2bcg-admin',
			B2BCG_PLUGIN_URL . 'assets/css/admin.css',
			[],
			B2BCG_VERSION
		);

		wp_enqueue_script(
			'b2bcg-admin',
			B2BCG_PLUGIN_URL . 'assets/js/admin.js',
			[ 'jquery' ],
			B2BCG_VERSION,
			true
		);

		// Pass nonce and ajax URL — no sensitive data exposed to JS.
		wp_localize_script( 'b2bcg-admin', 'b2bcgData', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'b2bcg_generate' ),
			'i18n'    => [
				'generating'      => __( 'Generating…', 'b2b-content-generator' ),
				'generate'        => __( 'Generate B2B Content', 'b2b-content-generator' ),
				'error'           => __( 'Error: ', 'b2b-content-generator' ),
				'success'         => __( 'Content generated! Review before saving.', 'b2b-content-generator' ),
				'requestFailed'   => __( 'Request failed. Check your connection.', 'b2b-content-generator' ),
				'applied'         => __( '✓ Applied', 'b2b-content-generator' ),
				'applyToProduct'  => __( 'Apply to product', 'b2b-content-generator' ),
				'fieldDescription'    => __( 'Full Description', 'b2b-content-generator' ),
				'fieldExcerpt'        => __( 'Short Excerpt', 'b2b-content-generator' ),
				'fieldSeoTitle'       => __( 'SEO Title', 'b2b-content-generator' ),
				'fieldSeoDescription' => __( 'SEO Description', 'b2b-content-generator' ),
			],
		] );
	}

	public static function register_metabox(): void {
		add_meta_box(
			'b2bcg_generator',
			'🤖 ' . __( 'B2B AI Content Generator', 'b2b-content-generator' ),
			[ __CLASS__, 'render_metabox' ],
			'product',
			'side',
			'high'
		);
	}

	public static function render_metabox( WP_Post $post ): void {
		$options = [
			'generate_desc'    => B2BCG_Settings::get( 'generate_desc', 1 ),
			'generate_excerpt' => B2BCG_Settings::get( 'generate_excerpt', 1 ),
			'generate_seo'     => B2BCG_Settings::get( 'generate_seo', 1 ),
			'tone'             => B2BCG_Settings::get( 'tone', 'professional' ),
		];
		include B2BCG_PLUGIN_DIR . 'templates/metabox.php';
	}

	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'b2b-content-generator' ) );
		}
		require_once B2BCG_PLUGIN_DIR . 'templates/settings-page.php';
	}

	public static function add_action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=b2bcg-settings' ) ),
			esc_html__( 'Settings', 'b2b-content-generator' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
}
