<?php
/**
 * Admin-side UI: settings page, product metabox, and asset registration.
 *
 * @package B2B_Content_Generator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers all wp-admin hooks for the plugin (menu, assets, metabox, action links).
 */
class B2BCG_Admin {

	/**
	 * Register admin hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		// Add Generate button metabox on product edit screen.
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_metabox' ) );

		// Adds settings link on plugin page.
		add_filter( 'plugin_action_links_' . plugin_basename( B2BCG_PLUGIN_FILE ), array( __CLASS__, 'add_action_links' ) );
	}

	/**
	 * Register the "AI Content Gen" settings page under the WooCommerce menu.
	 */
	public static function register_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'B2B AI Content Generator', 'b2b-content-gen' ),
			__( 'AI Content Gen', 'b2b-content-gen' ),
			'manage_woocommerce',
			'b2bcg-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin CSS/JS on the product edit screen and the plugin settings page.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function enqueue_assets( string $hook ): void {
		$allowed_hooks = array( 'post.php', 'post-new.php', 'woocommerce_page_b2bcg-settings' );
		if ( ! in_array( $hook, $allowed_hooks, true ) ) {
			return;
		}
		// Only enqueue on product screens.
		global $post;
		if ( isset( $post ) && 'product' !== $post->post_type && 'woocommerce_page_b2bcg-settings' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'b2bcg-admin',
			B2BCG_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			B2BCG_VERSION
		);

		wp_enqueue_script(
			'b2bcg-admin',
			B2BCG_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			B2BCG_VERSION,
			true
		);

		// Pass nonce and ajax URL — no sensitive data exposed to JS.
		wp_localize_script(
			'b2bcg-admin',
			'b2bcgData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'b2bcg_generate' ),
				'i18n'    => array(
					'generating' => __( 'Generating…', 'b2b-content-gen' ),
					'generate'   => __( 'Generate B2B Content', 'b2b-content-gen' ),
					'error'      => __( 'Error: ', 'b2b-content-gen' ),
					'success'    => __( 'Content generated! Review before saving.', 'b2b-content-gen' ),
				),
			)
		);
	}

	/**
	 * Register the "Generate B2B Content" metabox on the product edit screen.
	 */
	public static function register_metabox(): void {
		add_meta_box(
			'b2bcg_generator',
			__( '🤖 B2B AI Content Generator', 'b2b-content-gen' ),
			array( __CLASS__, 'render_metabox' ),
			'product',
			'side',
			'high'
		);
	}

	/**
	 * Render the metabox. $post is unused directly here but is required by the
	 * add_meta_box() callback signature and is read from the included template
	 * (templates/metabox.php), which shares this method's local scope.
	 *
	 * @param WP_Post $post Current product post.
	 */
	public static function render_metabox( WP_Post $post ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$options = array(
			'generate_desc'    => B2BCG_Settings::get( 'generate_desc', 1 ),
			'generate_excerpt' => B2BCG_Settings::get( 'generate_excerpt', 1 ),
			'generate_seo'     => B2BCG_Settings::get( 'generate_seo', 1 ),
			'tone'             => B2BCG_Settings::get( 'tone', 'professional' ),
		);
		include B2BCG_PLUGIN_DIR . 'templates/metabox.php';
	}

	/**
	 * Render the plugin settings page, gated on capability.
	 */
	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'b2b-content-gen' ) );
		}
		require_once B2BCG_PLUGIN_DIR . 'templates/settings-page.php';
	}

	/**
	 * Prepend a "Settings" link to the plugin's row on the Plugins screen.
	 *
	 * @param  string[] $links Existing plugin action links.
	 * @return string[]
	 */
	public static function add_action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=b2bcg-settings' ) ),
			esc_html__( 'Settings', 'b2b-content-gen' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}
}
