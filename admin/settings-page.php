<?php
/**
 * Settings page markup. Included from WSFM_Admin_Settings::render_settings_page(),
 * which provides $settings (array of non-secret settings).
 *
 * Secrets are never echoed — only their masks, as placeholder text.
 *
 * @package WS_Flow_Mailer
 */

defined( 'ABSPATH' ) || exit;

$wsfm_access_key_mask = WSFM_Credentials::get_mask( 'ses_access_key' );
$wsfm_secret_key_set  = WSFM_Credentials::has_secret( 'ses_secret_key' );
$wsfm_brevo_key_set   = WSFM_Credentials::has_secret( 'brevo_api_key' );
?>
<div class="wrap wsfm-settings">
	<h1><?php esc_html_e( 'WS Flow Mailer — Instellingen', 'ws-flow-mailer' ); ?></h1>

	<?php if ( isset( $_GET['wsfm-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Instellingen opgeslagen.', 'ws-flow-mailer' ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="wsfm_save_settings" />
		<?php wp_nonce_field( WSFM_Admin_Settings::NONCE ); ?>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="wsfm_provider"><?php esc_html_e( 'E-mailprovider', 'ws-flow-mailer' ); ?></label>
				</th>
				<td>
					<select name="wsfm_provider" id="wsfm_provider">
						<option value="ses" <?php selected( $settings['provider'], 'ses' ); ?>>Amazon SES</option>
						<option value="brevo" <?php selected( $settings['provider'], 'brevo' ); ?>>Brevo (binnenkort)</option>
					</select>
					<p class="description"><?php esc_html_e( 'De provider waarmee alle flow-e-mails worden verzonden.', 'ws-flow-mailer' ); ?></p>
				</td>
			</tr>
		</table>

		<!-- Amazon SES -->
		<div class="wsfm-provider-fields" data-provider="ses">
			<h2><?php esc_html_e( 'Amazon SES', 'ws-flow-mailer' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="wsfm_ses_access_key"><?php esc_html_e( 'Access Key ID', 'ws-flow-mailer' ); ?></label>
					</th>
					<td>
						<input type="text" id="wsfm_ses_access_key" name="wsfm_ses_access_key" class="regular-text" value="" autocomplete="off"
							placeholder="<?php echo esc_attr( $wsfm_access_key_mask ? $wsfm_access_key_mask : 'AKIA…' ); ?>" />
						<?php if ( $wsfm_access_key_mask ) : ?>
							<p class="description"><?php esc_html_e( 'Er is een sleutel opgeslagen. Laat leeg om die te behouden.', 'ws-flow-mailer' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wsfm_ses_secret_key"><?php esc_html_e( 'Secret Access Key', 'ws-flow-mailer' ); ?></label>
					</th>
					<td>
						<input type="password" id="wsfm_ses_secret_key" name="wsfm_ses_secret_key" class="regular-text" value="" autocomplete="new-password"
							placeholder="<?php echo $wsfm_secret_key_set ? esc_attr( str_repeat( '•', 12 ) ) : ''; ?>" />
						<?php if ( $wsfm_secret_key_set ) : ?>
							<p class="description"><?php esc_html_e( 'Er is een secret opgeslagen (wordt nooit getoond). Laat leeg om die te behouden.', 'ws-flow-mailer' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wsfm_ses_region"><?php esc_html_e( 'Regio', 'ws-flow-mailer' ); ?></label>
					</th>
					<td>
						<select name="wsfm_ses_region" id="wsfm_ses_region">
							<?php foreach ( WSFM_Admin_Settings::ses_regions() as $wsfm_region => $wsfm_label ) : ?>
								<option value="<?php echo esc_attr( $wsfm_region ); ?>" <?php selected( $settings['ses_region'], $wsfm_region ); ?>>
									<?php echo esc_html( $wsfm_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wsfm_ses_from_email"><?php esc_html_e( 'Geverifieerd afzenderadres', 'ws-flow-mailer' ); ?></label>
					</th>
					<td>
						<input type="email" id="wsfm_ses_from_email" name="wsfm_ses_from_email" class="regular-text"
							value="<?php echo esc_attr( $settings['ses_from_email'] ); ?>" placeholder="shop@voorbeeld.nl" />
						<p class="description"><?php esc_html_e( 'Moet als identiteit geverifieerd zijn in Amazon SES.', 'ws-flow-mailer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wsfm_ses_from_name"><?php esc_html_e( 'Afzendernaam (optioneel)', 'ws-flow-mailer' ); ?></label>
					</th>
					<td>
						<input type="text" id="wsfm_ses_from_name" name="wsfm_ses_from_name" class="regular-text"
							value="<?php echo esc_attr( $settings['ses_from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
					</td>
				</tr>
			</table>
		</div>

		<!-- Brevo -->
		<div class="wsfm-provider-fields" data-provider="brevo">
			<h2><?php esc_html_e( 'Brevo', 'ws-flow-mailer' ); ?></h2>
			<p><em><?php esc_html_e( 'De Brevo-provider wordt in een volgende versie geactiveerd. Je kunt de gegevens alvast opslaan.', 'ws-flow-mailer' ); ?></em></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="wsfm_brevo_api_key"><?php esc_html_e( 'API-sleutel', 'ws-flow-mailer' ); ?></label>
					</th>
					<td>
						<input type="password" id="wsfm_brevo_api_key" name="wsfm_brevo_api_key" class="regular-text" value="" autocomplete="new-password"
							placeholder="<?php echo $wsfm_brevo_key_set ? esc_attr( str_repeat( '•', 12 ) ) : ''; ?>" />
						<?php if ( $wsfm_brevo_key_set ) : ?>
							<p class="description"><?php esc_html_e( 'Er is een sleutel opgeslagen. Laat leeg om die te behouden.', 'ws-flow-mailer' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wsfm_brevo_from_email"><?php esc_html_e( 'Afzenderadres', 'ws-flow-mailer' ); ?></label>
					</th>
					<td>
						<input type="email" id="wsfm_brevo_from_email" name="wsfm_brevo_from_email" class="regular-text"
							value="<?php echo esc_attr( $settings['brevo_from_email'] ); ?>" />
					</td>
				</tr>
			</table>
		</div>

		<h2><?php esc_html_e( 'Gegevensbeheer', 'ws-flow-mailer' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Bij deïnstallatie', 'ws-flow-mailer' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="wsfm_delete_on_uninstall" value="1" <?php checked( ! empty( $settings['delete_on_uninstall'] ) ); ?> />
						<?php esc_html_e( 'Verwijder alle flows, wachtrij- en logdata als de plugin wordt verwijderd.', 'ws-flow-mailer' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Standaard uit: je data blijft bewaard, ook na verwijderen van de plugin.', 'ws-flow-mailer' ); ?></p>
				</td>
			</tr>
		</table>

		<p class="submit">
			<?php submit_button( __( 'Instellingen opslaan', 'ws-flow-mailer' ), 'primary', 'submit', false ); ?>
			<button type="button" class="button" id="wsfm-test-connection">
				<?php esc_html_e( 'Test verbinding', 'ws-flow-mailer' ); ?>
			</button>
			<span id="wsfm-test-result" role="status"></span>
		</p>
		<p class="description">
			<?php esc_html_e( 'De testknop controleert de opgeslagen credentials en stuurt een testmail naar het admin-emailadres van deze site. Sla je instellingen eerst op.', 'ws-flow-mailer' ); ?>
		</p>
	</form>
</div>
