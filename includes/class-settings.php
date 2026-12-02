<?php
/**
 * Settings screen and registered options.
 *
 * @package Pragma_Mercury_Pardot_Auto_Height
 */

namespace Pragma\Mercury;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings screen, registered options, and the generated Pardot-side code snippet.
 */
class Settings {

	const OPTION_ENABLED             = 'pragma_mercury_enabled';
	const OPTION_ORIGIN              = 'pragma_mercury_pardot_origin';
	const OPTION_BUFFER              = 'pragma_mercury_height_buffer';
	const OPTION_CONFIRMED           = 'pragma_mercury_code_confirmed';
	const OPTION_DEBUG               = 'pragma_mercury_debug_enabled';
	const OPTION_DELETE_ON_UNINSTALL = 'pragma_mercury_delete_data_on_uninstall';

	const DEFAULT_BUFFER = 200;

	const PAGE_SLUG      = 'mercury-auto-height-for-pardot-forms';
	const SETTINGS_GROUP = 'pragma_mercury_settings';

	/**
	 * Registers all WordPress hooks for the settings screen.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PRAGMA_MERCURY_FILE ), array( __CLASS__, 'add_settings_link' ) );
	}

	/**
	 * Adds a "Settings" shortcut next to Activate/Deactivate on the Plugins screen,
	 * so a newly-activated site does not need to go hunting for where the settings live.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array Modified plugin action links.
	 */
	public static function add_settings_link( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Settings', 'mercury-auto-height-for-pardot-forms' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Registers the settings screen under the core Settings menu.
	 */
	public static function register_settings_page() {
		add_options_page(
			__( 'Mercury – Auto Height for Pardot Forms', 'mercury-auto-height-for-pardot-forms' ),
			__( 'Pardot Auto Height', 'mercury-auto-height-for-pardot-forms' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Registers the plugin's options and settings fields.
	 */
	public static function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_ENABLED,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => false,
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_ORIGIN,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_origin' ),
				'default'           => '',
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_BUFFER,
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => self::DEFAULT_BUFFER,
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_CONFIRMED,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => false,
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_DEBUG,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => false,
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_DELETE_ON_UNINSTALL,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => false,
			)
		);

		add_settings_section(
			'pragma_mercury_main_section',
			__( 'Auto-Height Settings', 'mercury-auto-height-for-pardot-forms' ),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field(
			self::OPTION_ENABLED,
			__( 'Enable auto-height', 'mercury-auto-height-for-pardot-forms' ),
			array( __CLASS__, 'render_enabled_field' ),
			self::PAGE_SLUG,
			'pragma_mercury_main_section'
		);

		add_settings_field(
			self::OPTION_ORIGIN,
			__( 'Trusted Pardot domain', 'mercury-auto-height-for-pardot-forms' ),
			array( __CLASS__, 'render_origin_field' ),
			self::PAGE_SLUG,
			'pragma_mercury_main_section'
		);

		add_settings_field(
			self::OPTION_BUFFER,
			__( 'Extra height buffer (px)', 'mercury-auto-height-for-pardot-forms' ),
			array( __CLASS__, 'render_buffer_field' ),
			self::PAGE_SLUG,
			'pragma_mercury_main_section'
		);

		add_settings_field(
			self::OPTION_CONFIRMED,
			__( 'Pardot code added', 'mercury-auto-height-for-pardot-forms' ),
			array( __CLASS__, 'render_confirmed_field' ),
			self::PAGE_SLUG,
			'pragma_mercury_main_section'
		);

		add_settings_field(
			self::OPTION_DEBUG,
			__( 'Enable debug logging', 'mercury-auto-height-for-pardot-forms' ),
			array( __CLASS__, 'render_debug_field' ),
			self::PAGE_SLUG,
			'pragma_mercury_main_section'
		);

		add_settings_field(
			self::OPTION_DELETE_ON_UNINSTALL,
			__( 'Delete all plugin data on uninstall', 'mercury-auto-height-for-pardot-forms' ),
			array( __CLASS__, 'render_delete_on_uninstall_field' ),
			self::PAGE_SLUG,
			'pragma_mercury_main_section'
		);
	}

	/**
	 * Sanitizes a checkbox field down to a strict boolean.
	 *
	 * @param mixed $value Raw submitted value.
	 * @return bool
	 */
	public static function sanitize_checkbox( $value ) {
		return (bool) $value;
	}

	/**
	 * Normalizes admin input down to a bare scheme://host[:port] origin,
	 * so a pasted full form URL (with path/query) still resolves correctly.
	 *
	 * @param mixed $value Raw submitted value.
	 * @return string Sanitized origin, or an empty string if invalid.
	 */
	public static function sanitize_origin( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		$parsed = wp_parse_url( $value );

		if ( empty( $parsed['scheme'] ) || empty( $parsed['host'] ) ) {
			return '';
		}

		if ( ! in_array( $parsed['scheme'], array( 'http', 'https' ), true ) ) {
			return '';
		}

		$origin = $parsed['scheme'] . '://' . $parsed['host'];

		if ( ! empty( $parsed['port'] ) ) {
			$origin .= ':' . $parsed['port'];
		}

		return $origin;
	}

	/**
	 * Renders the "Enable auto-height" checkbox field.
	 */
	public static function render_enabled_field() {
		$value = get_option( self::OPTION_ENABLED, false );
		?>
		<label for="<?php echo esc_attr( self::OPTION_ENABLED ); ?>">
			<input type="checkbox" id="<?php echo esc_attr( self::OPTION_ENABLED ); ?>" name="<?php echo esc_attr( self::OPTION_ENABLED ); ?>" value="1" <?php checked( $value, true ); ?> />
			<?php esc_html_e( 'Apply auto-height to Pardot forms embedded on this site.', 'mercury-auto-height-for-pardot-forms' ); ?>
		</label>
		<?php
	}

	/**
	 * Renders the "Trusted Pardot domain" text field.
	 */
	public static function render_origin_field() {
		$value = get_option( self::OPTION_ORIGIN, '' );
		?>
		<input type="text" class="regular-text code" id="<?php echo esc_attr( self::OPTION_ORIGIN ); ?>" name="<?php echo esc_attr( self::OPTION_ORIGIN ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="https://go.yourdomain.com" />
		<p class="description">
			<?php esc_html_e( 'This should be your Pardot or Account Engagement tracker domain, the "go." domain your forms are actually served from, since only messages sent from this exact origin will be trusted.', 'mercury-auto-height-for-pardot-forms' ); ?>
		</p>
		<?php
	}

	/**
	 * Renders the "Extra height buffer" number field.
	 */
	public static function render_buffer_field() {
		$value = get_option( self::OPTION_BUFFER, self::DEFAULT_BUFFER );
		?>
		<input type="number" min="0" step="1" class="small-text" id="<?php echo esc_attr( self::OPTION_BUFFER ); ?>" name="<?php echo esc_attr( self::OPTION_BUFFER ); ?>" value="<?php echo esc_attr( $value ); ?>" /> <?php esc_html_e( 'px', 'mercury-auto-height-for-pardot-forms' ); ?>
		<p class="description">
			<?php
			printf(
				/* translators: %d: recommended buffer value in pixels. */
				esc_html__( 'This is added on top of the height reported by the form, mainly to avoid a scrollbar flash when the form expands to show validation errors. We would recommend keeping %d px, which is also the default.', 'mercury-auto-height-for-pardot-forms' ),
				(int) self::DEFAULT_BUFFER
			);
			?>
		</p>
		<?php
	}

	/**
	 * Renders the "Enable debug logging" checkbox field.
	 */
	public static function render_debug_field() {
		$value = get_option( self::OPTION_DEBUG, false );
		?>
		<label for="<?php echo esc_attr( self::OPTION_DEBUG ); ?>">
			<input type="checkbox" id="<?php echo esc_attr( self::OPTION_DEBUG ); ?>" name="<?php echo esc_attr( self::OPTION_DEBUG ); ?>" value="1" <?php checked( $value, true ); ?> />
			<?php esc_html_e( 'Log every height message received to the browser console, for troubleshooting.', 'mercury-auto-height-for-pardot-forms' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Once enabled, kindly check your browser console on any page that has an embedded Pardot form, to see the debug log there.', 'mercury-auto-height-for-pardot-forms' ); ?>
		</p>
		<?php
	}

	/**
	 * Renders the "Delete all plugin data on uninstall" checkbox field.
	 */
	public static function render_delete_on_uninstall_field() {
		$value = get_option( self::OPTION_DELETE_ON_UNINSTALL, false );
		?>
		<label for="<?php echo esc_attr( self::OPTION_DELETE_ON_UNINSTALL ); ?>">
			<input type="checkbox" id="<?php echo esc_attr( self::OPTION_DELETE_ON_UNINSTALL ); ?>" name="<?php echo esc_attr( self::OPTION_DELETE_ON_UNINSTALL ); ?>" value="1" <?php checked( $value, true ); ?> />
			<?php esc_html_e( 'Permanently delete every setting this plugin has saved, whenever it is deleted.', 'mercury-auto-height-for-pardot-forms' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Off by default. If left unchecked, deleting this plugin keeps your settings in place, so reinstalling it later brings everything back exactly as it was. Tick this only if you would genuinely like everything removed for good.', 'mercury-auto-height-for-pardot-forms' ); ?>
		</p>
		<?php
	}

	/**
	 * Renders the "Pardot code added" confirmation checkbox field.
	 */
	public static function render_confirmed_field() {
		$value = get_option( self::OPTION_CONFIRMED, false );
		?>
		<label for="<?php echo esc_attr( self::OPTION_CONFIRMED ); ?>">
			<input type="checkbox" id="<?php echo esc_attr( self::OPTION_CONFIRMED ); ?>" name="<?php echo esc_attr( self::OPTION_CONFIRMED ); ?>" value="1" <?php checked( $value, true ); ?> />
			<?php esc_html_e( 'I confirm that I have added the code below to the header of my Pardot Form Layout Template.', 'mercury-auto-height-for-pardot-forms' ); ?>
		</label>
		<div class="notice notice-warning inline">
			<p>
				<?php
				echo wp_kses(
					__( '<strong>Important:</strong> this plugin does not auto-resize forms on its own. It also needs the code below added to your Pardot Form Layout Template, without that, forms will simply keep their normal height.', 'mercury-auto-height-for-pardot-forms' ),
					array( 'strong' => array() )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Enqueues admin CSS/JS, but only on the plugin's own settings screen.
	 *
	 * @param string $hook The current admin page hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style( 'pragma-mercury-admin', PRAGMA_MERCURY_URL . 'assets/css/admin-settings.css', array(), filemtime( PRAGMA_MERCURY_DIR . 'assets/css/admin-settings.css' ) );
		wp_enqueue_script( 'pragma-mercury-admin', PRAGMA_MERCURY_URL . 'assets/js/admin-settings.js', array(), filemtime( PRAGMA_MERCURY_DIR . 'assets/js/admin-settings.js' ), true );
	}

	/**
	 * Renders the settings screen markup.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$enabled   = get_option( self::OPTION_ENABLED, false );
		$confirmed = get_option( self::OPTION_CONFIRMED, false );
		$snippet   = self::get_code_snippet();
		?>
		<div class="wrap pragma-mercury-settings">
			<h1>
				<span class="dashicons dashicons-editor-expand" aria-hidden="true"></span>
				<?php esc_html_e( 'Mercury – Auto Height for Pardot Forms', 'mercury-auto-height-for-pardot-forms' ); ?>
			</h1>

			<div class="notice notice-success inline">
				<p>
					<?php esc_html_e( '"Pardot" is still the name most people search for and use in conversation, although Salesforce now officially calls the product Marketing Cloud Account Engagement. This plugin works with both names.', 'mercury-auto-height-for-pardot-forms' ); ?>
				</p>
			</div>

			<?php if ( $enabled && ! $confirmed ) : ?>
				<div class="notice notice-warning inline">
					<p>
						<?php esc_html_e( 'Auto-height is enabled, but you have not yet confirmed adding the required code to your Pardot Form Layout Template, so embedded forms will keep their default height until that code is actually live on the Pardot side.', 'mercury-auto-height-for-pardot-forms' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<div class="card">
				<form action="options.php" method="post">
					<?php
					settings_fields( self::SETTINGS_GROUP );
					do_settings_sections( self::PAGE_SLUG );
					submit_button();
					?>
				</form>
			</div>

			<div class="card">
				<h2><?php esc_html_e( 'How it works', 'mercury-auto-height-for-pardot-forms' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'Enable auto-height and enter your trusted Pardot domain below, then save.', 'mercury-auto-height-for-pardot-forms' ); ?></li>
					<li>
						<?php
						echo wp_kses(
							__( 'Copy the code below into your Pardot account, under <strong>Marketing → Forms → Layout Templates</strong>, into the <strong>Header</strong> section of the layout template your forms use.', 'mercury-auto-height-for-pardot-forms' ),
							array( 'strong' => array() )
						);
						?>
					</li>
					<li><?php esc_html_e( 'Once the code is live on the Pardot side, tick the confirmation box below and save again.', 'mercury-auto-height-for-pardot-forms' ); ?></li>
					<li>
						<?php
						echo wp_kses(
							__( 'If auto-height does not seem to be working, kindly tick <strong>Enable debug logging</strong> above, save, then open a page that has a form on it and check your browser console. There is no need to wait around, since this gives an instant answer either way. A <strong>"received height"</strong> line in the console means everything is working as expected. If there is no such line, it generally means the code from step 2 has not yet reached the Pardot side.', 'mercury-auto-height-for-pardot-forms' ),
							array(
								'strong' => array(),
							)
						);
						?>
					</li>
				</ol>
			</div>

			<div class="card">
				<h2><?php esc_html_e( 'Code to add to your Pardot Form Layout Template header', 'mercury-auto-height-for-pardot-forms' ); ?></h2>
				<textarea readonly class="pragma-mercury-snippet" rows="20"><?php echo esc_textarea( $snippet ); ?></textarea>
				<p>
					<button type="button" class="button pragma-mercury-copy" aria-live="polite" data-default-label="<?php echo esc_attr__( 'Copy code', 'mercury-auto-height-for-pardot-forms' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied!', 'mercury-auto-height-for-pardot-forms' ); ?>">
						<?php esc_html_e( 'Copy code', 'mercury-auto-height-for-pardot-forms' ); ?>
					</button>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Builds the copy-paste script for the admin's Pardot Form Layout Template header.
	 *
	 * @return string The <script> block, with the allow-list pre-filled for this site.
	 */
	public static function get_code_snippet() {
		$origins    = self::get_parent_origins();
		$origins_js = array();

		foreach ( $origins as $origin ) {
			$origins_js[] = '"' . esc_js( $origin ) . '"';
		}

		$origins_list = implode( ",\n    ", $origins_js );

		return '<script>
(function () {
  var ALLOWED_PARENT_ORIGINS = [
    ' . $origins_list . '
  ];

  function getTargetOrigin() {
    try {
      var refOrigin = new URL(document.referrer).origin;
      if (ALLOWED_PARENT_ORIGINS.indexOf(refOrigin) !== -1) {
        return refOrigin;
      }
    } catch (e) {}
    return null;
  }

  function getFormId() {
    try {
      var parts = window.location.pathname.split("/").filter(Boolean);
      return parts.length ? parts[parts.length - 1] : null;
    } catch (e) {
      return null;
    }
  }

  var targetOrigin = getTargetOrigin();
  var formId = getFormId();
  var lastHeight = 0;

  function measureHeight() {
    var b = document.body;
    var e = document.documentElement;
    return Math.max(
      b.scrollHeight, b.offsetHeight,
      e.clientHeight, e.scrollHeight, e.offsetHeight
    );
  }

  function sendHeight() {
    if (!targetOrigin) return;
    var height = measureHeight();
    if (height && height !== lastHeight) {
      lastHeight = height;
      window.parent.postMessage(
        { type: "pragmaMercuryFormHeight", height: height, id: formId },
        targetOrigin
      );
    }
  }

  if (document.readyState === "complete") {
    sendHeight();
  } else {
    window.addEventListener("load", sendHeight);
  }

  function watchBody() {
    if (typeof ResizeObserver !== "undefined") {
      new ResizeObserver(sendHeight).observe(document.body);
    } else {
      var ticks = 0, iv = setInterval(function () {
        sendHeight();
        if (++ticks > 20) clearInterval(iv);
      }, 500);
    }
  }

  if (document.body) {
    watchBody();
  } else {
    document.addEventListener("DOMContentLoaded", watchBody);
  }
  window.addEventListener("resize", sendHeight);
})();
</script>';
	}

	/**
	 * The site's own origin(s), pre-filled into the generated snippet's allow-list.
	 * Both schemes are offered since the site may be reachable via either during setup.
	 *
	 * @return string[] List of scheme://host origins for this site.
	 */
	public static function get_parent_origins() {
		$parsed  = wp_parse_url( home_url() );
		$origins = array();

		if ( ! empty( $parsed['host'] ) ) {
			$scheme     = ! empty( $parsed['scheme'] ) ? $parsed['scheme'] : 'https';
			$host       = $parsed['host'];
			$alt_scheme = ( 'https' === $scheme ) ? 'http' : 'https';

			$origins[] = $scheme . '://' . $host;
			$origins[] = $alt_scheme . '://' . $host;
		}

		return array_unique( $origins );
	}
}
