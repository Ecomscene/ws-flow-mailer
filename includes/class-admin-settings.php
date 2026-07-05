<?php
/**
 * Admin menu, settings page, save handler and the "Test verbinding" AJAX
 * endpoint. All actions are guarded by nonce + manage_woocommerce.
 *
 * @package WS_Flow_Mailer
 */

defined( 'ABSPATH' ) || exit;

class WSFM_Admin_Settings {

	const CAPABILITY = 'manage_woocommerce';
	const MENU_SLUG  = 'ws-flow-mailer';
	const NONCE      = 'wsfm_settings';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_wsfm_save_settings', array( $this, 'handle_save' ) );
		add_action( 'wp_ajax_wsfm_test_connection', array( $this, 'handle_test_connection' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Top-level menu + settings submenu. The Flows submenu joins later.
	 */
	public function register_menu() {
		add_menu_page(
			__( 'WS Flow Mailer', 'ws-flow-mailer' ),
			__( 'WS Flow Mailer', 'ws-flow-mailer' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-email-alt2',
			56
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Instellingen', 'ws-flow-mailer' ),
			__( 'Instellingen', 'ws-flow-mailer' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Load admin assets on our own pages only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style( 'wsfm-admin', WSFM_PLUGIN_URL . 'assets/admin.css', array(), WSFM_VERSION );
		wp_enqueue_script( 'wsfm-admin', WSFM_PLUGIN_URL . 'assets/admin.js', array(), WSFM_VERSION, true );
		wp_localize_script(
			'wsfm-admin',
			'wsfmAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'testNonce' => wp_create_nonce( 'wsfm_test_connection' ),
				'testing'   => __( 'Bezig met testen…', 'ws-flow-mailer' ),
			)
		);
	}

	/**
	 * List of SES regions for the dropdown.
	 *
	 * @return array region => label
	 */
	public static function ses_regions() {
		return array(
			'eu-west-1'      => 'EU (Ierland) — eu-west-1',
			'eu-central-1'   => 'EU (Frankfurt) — eu-central-1',
			'eu-west-2'      => 'EU (Londen) — eu-west-2',
			'eu-west-3'      => 'EU (Parijs) — eu-west-3',
			'eu-north-1'     => 'EU (Stockholm) — eu-north-1',
			'eu-south-1'     => 'EU (Milaan) — eu-south-1',
			'us-east-1'      => 'US East (N. Virginia) — us-east-1',
			'us-east-2'      => 'US East (Ohio) — us-east-2',
			'us-west-2'      => 'US West (Oregon) — us-west-2',
			'ca-central-1'   => 'Canada (Central) — ca-central-1',
			'ap-southeast-1' => 'Azië (Singapore) — ap-southeast-1',
			'ap-southeast-2' => 'Azië (Sydney) — ap-southeast-2',
			'ap-northeast-1' => 'Azië (Tokio) — ap-northeast-1',
			'ap-south-1'     => 'Azië (Mumbai) — ap-south-1',
			'sa-east-1'      => 'Zuid-Amerika (São Paulo) — sa-east-1',
			'af-south-1'     => 'Afrika (Kaapstad) — af-south-1',
		);
	}

	/**
	 * Render the settings page (markup lives in admin/settings-page.php).
	 */
	public function render_settings_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Je hebt geen toestemming om deze pagina te bekijken.', 'ws-flow-mailer' ) );
		}

		$settings = WSFM_Credentials::get_settings();
		include WSFM_PLUGIN_DIR . 'admin/settings-page.php';
	}

	/**
	 * Save handler for the settings form (admin-post.php).
	 */
	public function handle_save() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Je hebt geen toestemming om deze actie uit te voeren.', 'ws-flow-mailer' ) );
		}
		check_admin_referer( self::NONCE );

		$provider = isset( $_POST['wsfm_provider'] ) ? sanitize_key( wp_unslash( $_POST['wsfm_provider'] ) ) : 'ses';
		if ( ! in_array( $provider, array( 'ses', 'brevo' ), true ) ) {
			$provider = 'ses';
		}

		$region = isset( $_POST['wsfm_ses_region'] ) ? sanitize_key( wp_unslash( $_POST['wsfm_ses_region'] ) ) : 'eu-west-1';
		if ( ! array_key_exists( $region, self::ses_regions() ) ) {
			$region = 'eu-west-1';
		}

		WSFM_Credentials::save_settings(
			array(
				'provider'            => $provider,
				'ses_region'          => $region,
				'ses_from_email'      => isset( $_POST['wsfm_ses_from_email'] ) ? sanitize_email( wp_unslash( $_POST['wsfm_ses_from_email'] ) ) : '',
				'ses_from_name'       => isset( $_POST['wsfm_ses_from_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wsfm_ses_from_name'] ) ) : '',
				'brevo_from_email'    => isset( $_POST['wsfm_brevo_from_email'] ) ? sanitize_email( wp_unslash( $_POST['wsfm_brevo_from_email'] ) ) : '',
				'delete_on_uninstall' => isset( $_POST['wsfm_delete_on_uninstall'] ) ? 1 : 0,
			)
		);

		// Secrets: empty input means "keep the stored value". Never sanitize
		// with sanitize_text_field-style trimming beyond whitespace — keys can
		// contain almost any character.
		$access_key = isset( $_POST['wsfm_ses_access_key'] ) ? trim( (string) wp_unslash( $_POST['wsfm_ses_access_key'] ) ) : '';
		$secret_key = isset( $_POST['wsfm_ses_secret_key'] ) ? trim( (string) wp_unslash( $_POST['wsfm_ses_secret_key'] ) ) : '';
		$brevo_key  = isset( $_POST['wsfm_brevo_api_key'] ) ? trim( (string) wp_unslash( $_POST['wsfm_brevo_api_key'] ) ) : '';

		WSFM_Credentials::save_secret( 'ses_access_key', $access_key, true );
		WSFM_Credentials::save_secret( 'ses_secret_key', $secret_key, false );
		WSFM_Credentials::save_secret( 'brevo_api_key', $brevo_key, false );

		wp_safe_redirect( add_query_arg( 'wsfm-updated', '1', admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) );
		exit;
	}

	/**
	 * AJAX: validate credentials and send a test mail to the admin address.
	 */
	public function handle_test_connection() {
		check_ajax_referer( 'wsfm_test_connection' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Geen toestemming.', 'ws-flow-mailer' ) ) );
		}

		$provider = WSFM_Provider_Factory::create();

		if ( is_wp_error( $provider ) ) {
			wp_send_json_error( array( 'message' => $provider->get_error_message() ) );
		}

		// Step 1: cheap credential check (no e-mail sent).
		if ( ! $provider->test_connection() ) {
			$error = method_exists( $provider, 'get_last_error' ) ? $provider->get_last_error() : '';
			wp_send_json_error(
				array(
					'message' => $error ? $error : __( 'Verbinding met de provider is mislukt.', 'ws-flow-mailer' ),
				)
			);
		}

		// Step 2: real test mail to the site admin address.
		$admin_email = get_option( 'admin_email' );
		$subject     = sprintf( __( 'WS Flow Mailer testmail — %s', 'ws-flow-mailer' ), wp_parse_url( home_url(), PHP_URL_HOST ) );
		$body        = '<p>' . esc_html__( 'Dit is een testmail van WS Flow Mailer. Je provider-instellingen werken correct.', 'ws-flow-mailer' ) . '</p>'
			. '<p><small>' . esc_html( home_url() ) . ' — ' . esc_html( current_time( 'mysql' ) ) . '</small></p>';

		$result = $provider->send( $admin_email, $subject, $body, array() );

		if ( $result->success ) {
			wp_send_json_success(
				array(
					'message' => sprintf(
						/* translators: 1: admin e-mail address, 2: provider message id */
						__( 'Verbinding geslaagd! Testmail verzonden naar %1$s (message-id: %2$s).', 'ws-flow-mailer' ),
						$admin_email,
						$result->message_id ? $result->message_id : '—'
					),
				)
			);
		}

		wp_send_json_error( array( 'message' => $result->error ) );
	}
}
