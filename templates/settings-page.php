<?php
/**
 * Renders the plugin settings page (AI provider, API keys, content defaults).
 *
 * @package B2B_Content_Generator
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wrap b2bcg-settings-wrap">
	<h1><?php esc_html_e( 'B2B AI Content Generator — Settings', 'b2b-content-gen' ); ?></h1>

	<?php settings_errors( 'b2bcg_settings_group' ); ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'b2bcg_settings_group' ); ?>

		<div class="b2bcg-card">
			<h2><?php esc_html_e( 'AI Provider', 'b2b-content-gen' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Your API key is encrypted at rest. It is never sent to the browser.', 'b2b-content-gen' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="b2bcg_provider"><?php esc_html_e( 'Provider', 'b2b-content-gen' ); ?></label>
					</th>
					<td>
						<select name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[provider]" id="b2bcg_provider">
							<?php
							$b2bcg_current   = B2BCG_Settings::get( 'provider', 'openai' );
							$b2bcg_providers = array(
								'openai'     => 'OpenAI (GPT-4o)',
								'claude'     => 'Anthropic (Claude)',
								'gemini'     => 'Google (Gemini 1.5 Pro)',
								'openrouter' => 'OpenRouter (any model)',
							);
							foreach ( $b2bcg_providers as $b2bcg_value => $b2bcg_label ) {
								printf(
									'<option value="%s" %s>%s</option>',
									esc_attr( $b2bcg_value ),
									selected( $b2bcg_current, $b2bcg_value, false ),
									esc_html( $b2bcg_label )
								);
							}
							?>
						</select>
					</td>
				</tr>

				<?php
				foreach ( array(
					'openai'     => 'OpenAI',
					'claude'     => 'Claude',
					'gemini'     => 'Gemini',
					'openrouter' => 'OpenRouter',
				) as $b2bcg_prov => $b2bcg_label ) :
					?>
				<tr class="b2bcg-key-row" data-provider="<?php echo esc_attr( $b2bcg_prov ); ?>">
					<th scope="row">
						<label for="b2bcg_key_<?php echo esc_attr( $b2bcg_prov ); ?>">
							<?php
							/* translators: %s: provider label */
							printf( esc_html__( '%s API Key', 'b2b-content-gen' ), esc_html( $b2bcg_label ) );
							?>
						</label>
					</th>
					<td>
						<input type="password"
							id="b2bcg_key_<?php echo esc_attr( $b2bcg_prov ); ?>"
							name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[api_key_<?php echo esc_attr( $b2bcg_prov ); ?>]"
							class="regular-text"
							autocomplete="new-password"
							placeholder="<?php esc_attr_e( 'Leave blank to keep existing key', 'b2b-content-gen' ); ?>">
						<p class="description">
							<?php esc_html_e( 'Leave blank to keep the currently saved key.', 'b2b-content-gen' ); ?>
						</p>
					</td>
				</tr>
				<?php endforeach; ?>

				<tr id="b2bcg_openrouter_model_row">
					<th scope="row">
						<label for="b2bcg_or_model"><?php esc_html_e( 'OpenRouter Model', 'b2b-content-gen' ); ?></label>
					</th>
					<td>
						<input type="text"
							id="b2bcg_or_model"
							name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[openrouter_model]"
							class="regular-text"
							value="<?php echo esc_attr( B2BCG_Settings::get( 'openrouter_model', 'openai/gpt-4o' ) ); ?>"
							placeholder="e.g. openai/gpt-4o, anthropic/claude-3-5-sonnet">
						<p class="description">
							<?php esc_html_e( 'Any model slug from openrouter.ai/models', 'b2b-content-gen' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<div class="b2bcg-card">
			<h2><?php esc_html_e( 'Content Defaults', 'b2b-content-gen' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Generate by default', 'b2b-content-gen' ); ?></th>
					<td>
						<?php
						$b2bcg_checks = array(
							'generate_desc'    => __( 'Full product description', 'b2b-content-gen' ),
							'generate_excerpt' => __( 'Short excerpt', 'b2b-content-gen' ),
							'generate_seo'     => __( 'SEO title & meta description', 'b2b-content-gen' ),
						);
						foreach ( $b2bcg_checks as $b2bcg_key => $b2bcg_label ) :
							?>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $b2bcg_key ); ?>]"
								value="1"
								<?php checked( B2BCG_Settings::get( $b2bcg_key, 1 ) ); ?>>
							<?php echo esc_html( $b2bcg_label ); ?>
						</label><br>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="b2bcg_tone"><?php esc_html_e( 'Default tone', 'b2b-content-gen' ); ?></label>
					</th>
					<td>
						<select name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[tone]" id="b2bcg_tone">
							<?php
							$b2bcg_current_tone = B2BCG_Settings::get( 'tone', 'professional' );
							$b2bcg_tones        = array(
								'professional' => __( 'Professional & authoritative', 'b2b-content-gen' ),
								'technical'    => __( 'Technical & spec-led', 'b2b-content-gen' ),
								'consultative' => __( 'Consultative & solution-focused', 'b2b-content-gen' ),
								'formal'       => __( 'Formal (regulated industries)', 'b2b-content-gen' ),
							);
							foreach ( $b2bcg_tones as $b2bcg_value => $b2bcg_label ) {
								printf(
									'<option value="%s" %s>%s</option>',
									esc_attr( $b2bcg_value ),
									selected( $b2bcg_current_tone, $b2bcg_value, false ),
									esc_html( $b2bcg_label )
								);
							}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="b2bcg_audience"><?php esc_html_e( 'Target buyer persona', 'b2b-content-gen' ); ?></label>
					</th>
					<td>
						<input type="text"
							id="b2bcg_audience"
							name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[audience]"
							class="large-text"
							value="<?php echo esc_attr( B2BCG_Settings::get( 'audience', '' ) ); ?>"
							placeholder="e.g. Procurement managers in Norwegian manufacturing SMEs">
						<p class="description">
							<?php esc_html_e( 'This is passed to the AI to tailor content for your specific buyer. Optional but recommended.', 'b2b-content-gen' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<?php submit_button(); ?>
	</form>
</div>
