<?php defined( 'ABSPATH' ) || exit; ?>

<div class="wrap b2bcg-settings-wrap">
	<h1><?php esc_html_e( 'B2B AI Content Generator — Settings', 'b2b-content-generator' ); ?></h1>

	<?php settings_errors( 'b2bcg_settings_group' ); ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'b2bcg_settings_group' ); ?>

		<div class="b2bcg-card">
			<h2><?php esc_html_e( 'AI Provider', 'b2b-content-generator' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Your API key is encrypted at rest. It is never sent to the browser.', 'b2b-content-generator' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="b2bcg_provider"><?php esc_html_e( 'Provider', 'b2b-content-generator' ); ?></label>
					</th>
					<td>
						<select name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[provider]" id="b2bcg_provider">
							<?php
							$current = B2BCG_Settings::get( 'provider', 'openai' );
							$providers = [
								'openai'      => 'OpenAI (GPT-4o)',
								'claude'      => 'Anthropic (Claude)',
								'gemini'      => 'Google (Gemini 1.5 Pro)',
								'openrouter'  => 'OpenRouter (any model)',
							];
							foreach ( $providers as $value => $label ) {
								printf(
									'<option value="%s" %s>%s</option>',
									esc_attr( $value ),
									selected( $current, $value, false ),
									esc_html( $label )
								);
							}
							?>
						</select>
					</td>
				</tr>

				<?php foreach ( [ 'openai' => 'OpenAI', 'claude' => 'Claude', 'gemini' => 'Gemini', 'openrouter' => 'OpenRouter' ] as $prov => $label ) : ?>
				<tr class="b2bcg-key-row" data-provider="<?php echo esc_attr( $prov ); ?>">
					<th scope="row">
						<label for="b2bcg_key_<?php echo esc_attr( $prov ); ?>">
							<?php
							/* translators: %s: provider label */
							printf( esc_html__( '%s API Key', 'b2b-content-generator' ), esc_html( $label ) );
							?>
						</label>
					</th>
					<td>
						<input type="password"
							id="b2bcg_key_<?php echo esc_attr( $prov ); ?>"
							name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[api_key_<?php echo esc_attr( $prov ); ?>]"
							class="regular-text"
							autocomplete="new-password"
							placeholder="<?php esc_attr_e( 'Leave blank to keep existing key', 'b2b-content-generator' ); ?>">
						<p class="description">
							<?php esc_html_e( 'Leave blank to keep the currently saved key.', 'b2b-content-generator' ); ?>
						</p>
					</td>
				</tr>
				<?php endforeach; ?>

				<tr id="b2bcg_openrouter_model_row">
					<th scope="row">
						<label for="b2bcg_or_model"><?php esc_html_e( 'OpenRouter Model', 'b2b-content-generator' ); ?></label>
					</th>
					<td>
						<input type="text"
							id="b2bcg_or_model"
							name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[openrouter_model]"
							class="regular-text"
							value="<?php echo esc_attr( B2BCG_Settings::get( 'openrouter_model', 'openai/gpt-4o' ) ); ?>"
							placeholder="e.g. openai/gpt-4o, anthropic/claude-3-5-sonnet">
						<p class="description">
							<?php esc_html_e( 'Any model slug from openrouter.ai/models', 'b2b-content-generator' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<div class="b2bcg-card">
			<h2><?php esc_html_e( 'Content Defaults', 'b2b-content-generator' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Generate by default', 'b2b-content-generator' ); ?></th>
					<td>
						<?php
						$checks = [
							'generate_desc'    => __( 'Full product description', 'b2b-content-generator' ),
							'generate_excerpt' => __( 'Short excerpt', 'b2b-content-generator' ),
							'generate_seo'     => __( 'SEO title & meta description', 'b2b-content-generator' ),
						];
						foreach ( $checks as $key => $label ) :
						?>
						<label>
							<input type="checkbox"
								name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]"
								value="1"
								<?php checked( B2BCG_Settings::get( $key, 1 ) ); ?>>
							<?php echo esc_html( $label ); ?>
						</label><br>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="b2bcg_tone"><?php esc_html_e( 'Default tone', 'b2b-content-generator' ); ?></label>
					</th>
					<td>
						<select name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[tone]" id="b2bcg_tone">
							<?php
							$current_tone = B2BCG_Settings::get( 'tone', 'professional' );
							$tones = [
								'professional'  => __( 'Professional & authoritative', 'b2b-content-generator' ),
								'technical'     => __( 'Technical & spec-led', 'b2b-content-generator' ),
								'consultative'  => __( 'Consultative & solution-focused', 'b2b-content-generator' ),
								'formal'        => __( 'Formal (regulated industries)', 'b2b-content-generator' ),
							];
							foreach ( $tones as $value => $label ) {
								printf(
									'<option value="%s" %s>%s</option>',
									esc_attr( $value ),
									selected( $current_tone, $value, false ),
									esc_html( $label )
								);
							}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="b2bcg_audience"><?php esc_html_e( 'Target buyer persona', 'b2b-content-generator' ); ?></label>
					</th>
					<td>
						<input type="text"
							id="b2bcg_audience"
							name="<?php echo esc_attr( B2BCG_Settings::OPTION_KEY ); ?>[audience]"
							class="large-text"
							value="<?php echo esc_attr( B2BCG_Settings::get( 'audience', '' ) ); ?>"
							placeholder="e.g. Procurement managers in Norwegian manufacturing SMEs">
						<p class="description">
							<?php esc_html_e( 'This is passed to the AI to tailor content for your specific buyer. Optional but recommended.', 'b2b-content-generator' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<?php submit_button(); ?>
	</form>
</div>
