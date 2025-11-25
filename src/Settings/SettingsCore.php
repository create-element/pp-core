<?php
/**
 * Settings Core class for Power Plugins
 *
 * @package PowerPlugins\Core\Settings
 * @since 2.0.0
 */

namespace PowerPlugins\Core\Settings;

use PowerPlugins\Core\Component;

/**
 * Abstract base class for plugin settings pages.
 *
 * Provides helper methods for getting/setting various types of WordPress options.
 */
abstract class SettingsCore extends Component {

	/**
	 * Settings action name for nonce verification
	 *
	 * @var string
	 */
	private $settings_action;

	/**
	 * Settings nonce field name
	 *
	 * @var string
	 */
	private $settings_nonce;

	/**
	 * Required capability to manage settings
	 *
	 * @var string
	 */
	protected $settings_cap;

	/**
	 * Settings page name/slug
	 *
	 * @var string
	 */
	protected $settings_page_name;

	/**
	 * Initialize settings
	 *
	 * @param string $name    Plugin name.
	 * @param string $version Plugin version.
	 */
	public function __construct( string $name, string $version ) {
		parent::__construct( $name, $version );

		$this->settings_action    = 'svestngsact' . $name;
		$this->settings_nonce     = 'svestngsnce' . $name;
		$this->settings_cap       = 'manage_options'; // TODO: Make this configurable
		$this->settings_page_name = $name;
	}

	/**
	 * Abstract methods.
	 */
	abstract public function save_settings();

	public function get_settings_cap() {
		return $this->settings_cap;
	}

	public function set_settings_cap( string $value ) {
		$this->settings_cap = $value;
	}

	public function get_settings_page_name() {
		return $this->settings_page_name;
	}

	public function get_settings_page_url() {
		return admin_url( 'options-general.php?page=' . $this->settings_page_name );
	}

	public function render_page_title( string $page_title = '', string $support_url = '', string $support_url_tooltip = '' ) {
		if ( empty( $page_title ) ) {
			$page_title = get_admin_page_title();
		}

		printf( '<h1>%s%s</h1>', esc_html( $page_title ), pp_get_header_logo_html( $support_url, $support_url_tooltip ) );
	}

	public function open_wrap() {
		echo '<div class="wrap pp-wrap">';
	}

	public function open_form() {
		echo '<form method="post">';

		wp_nonce_field( $this->settings_action, $this->settings_nonce );
	}

	public function close_form() {
		echo '</form>'; // .pp-wrap
	}

	public function close_wrap() {
		echo '</div>'; // .pp-wrap
	}

	public function maybe_save_settings() {
		if ( ! is_admin() || wp_doing_ajax() ) {
			// ...
		} elseif ( ! array_key_exists( $this->settings_nonce, $_POST ) ) {
			// ...
		} elseif ( ! wp_verify_nonce( $_POST[ $this->settings_nonce ], $this->settings_action ) ) {
			// ...
		} elseif ( ! current_user_can( $this->settings_cap ) ) {
			// ...
		} else {
			$this->save_settings();
		}
	}

	public function get_default_value( string $option_name ) {
		$value = null;

		return $value;
	}

	public function sanitise_value( string $option_name, $value ) {
		return $value;
	}

	/**
	 * Hex colours in #RGB or #RRGGBB format.
	 */
	public function get_colour_hex( string $option_name, string $default = '' ): string {
		if ( empty( $default ) ) {
			$default = strval( $this->get_default_value( $option_name ) );
		}

		if ( ! empty( ( $value = get_option( $option_name, $default ) ) ) ) {
			$value = sanitize_hex_color( $value );
		}

		if ( strlen( $value ) != 4 && strlen( $value ) != 7 ) {
			$value = '#000000';
		}

		return $this->sanitise_value( $option_name, $value );
	}

	public function set_colour_hex( string $option_name, string $colour, $autoload = null ) {
		if ( ! empty( $colour ) ) {
			$colour = sanitize_hex_color( $colour );
		}

		if ( strlen( $colour ) != 4 && strlen( $colour ) != 7 ) {
			delete_option( $option_name );
		} else {
			update_option( $option_name, $colour, $autoload );
		}
	}

	/**
	 * Get/set array, stored as a JSON-encoded string.
	 */
	public function get_array( string $option_name, array $default = array() ): array {
		if ( empty( $default ) ) {
			$default = $this->get_default_value( $option_name );
		}

		if ( ! is_array( $default ) ) {
			$default = array();
		}

		$value = (array) get_option( $option_name, $default );

		return $this->sanitise_value( $option_name, $value );
	}

	public function set_array( string $option_name, array $value = array(), $autoload = null ) {
		if ( ! empty( $value ) ) {
			update_option( $option_name, $value, $autoload );
		} else {
			delete_option( $option_name );
		}
	}

	/**
	 * Get/set strings.
	 */
	public function get_string( string $option_name, string $default = '' ): string {
		if ( empty( $default ) ) {
			$default = strval( $this->get_default_value( $option_name ) );
		}

		$value = strval( get_option( $option_name, $default ) );

		return $this->sanitise_value( $option_name, $value );
	}

	public function set_string( string $option_name, string $value = '', $autoload = null ) {
		if ( ! empty( $value ) ) {
			update_option( $option_name, $value, $autoload );
		} else {
			delete_option( $option_name );
		}
	}

	public function get_bool( string $option_name, bool $default = false ): bool {
		$value = filter_var( get_option( $option_name, $default ), FILTER_VALIDATE_BOOLEAN );

		return $value;
	}

	public function set_bool( string $option_name, $value, $autoload = null ) {
		if ( $aanitised_value = filter_var( $value, FILTER_VALIDATE_BOOLEAN ) ) {
			update_option( $option_name, 'true', $autoload );
		} else {
			delete_option( $option_name );
		}
	}

	public function get_int( string $option_name, int $default = 0 ): int {
		if ( empty( $default ) ) {
			$default = strval( $this->get_default_value( $option_name ) );
		}

		$value = intval( get_option( $option_name, $default ) );

		return $this->sanitise_value( $option_name, $value );
	}

	public function set_int( string $option_name, int $value, $autoload = null ) {
		update_option( $option_name, $value, $autoload );
	}

	public function get_float( string $option_name, float $default = 0.0 ): float {
		if ( empty( $default ) ) {
			$default = floatval( $this->get_default_value( $option_name ) );
		}

		$value = floatval( get_option( $option_name, $default ) );

		return $this->sanitise_value( $option_name, $value );
	}

	public function set_float( string $option_name, float $value, $autoload = null ) {
		update_option( $option_name, $value, $autoload );
	}

	public function get_hook_option( string $option_name, string $default_hook, int $default_priority = 10 ) {
		$meta = null;
		if ( empty( ( $meta = get_option( $option_name ) ) ) || ! is_array( $meta ) ) {
			$meta = null;
		} elseif ( ! array_key_exists( 'hook', $meta ) ) {
			$meta = null;
		} elseif ( ! array_key_exists( 'priority', $meta ) ) {
			$meta['priority'] = 10;
		} else {
			// OK
		}

		if ( empty( $meta ) ) {
			$meta = array(
				'hook'     => $default_hook,
				'priority' => $default_priority,
			);
		}

		return $meta;
	}

	public function set_hook_option( string $option_name, string $hook_name, int $priority = 10 ) {
		if ( empty( $hook_name ) ) {
			delete_option( $option_name );
		} else {
			update_option(
				$option_name,
				array(
					'hook'     => $hook_name,
					'priority' => $priority,
				),
				true
			);
		}
	}

	public function get_datetime_string( string $option_name, string $default = '' ) {
		if ( empty( $default ) ) {
			$default = strval( $this->get_default_value( $option_name ) );
		}

		$datetime        = null;
		$datetime_string = '';

		try {
			if ( ! empty( ( $raw_value = strval( get_option( $option_name, $default ) ) ) ) ) {
				$datetime = new \DateTime( $raw_value );
			}
		} catch ( \Exception $e ) {
			$datetime = null;
		}

		try {
			if ( empty( $datetime ) && ! empty( $default ) ) {
				$datetime = new \DateTime( $default );
			}
		} catch ( \Exception $e ) {
			$datetime = null;
		}

		if ( ! empty( $datetime ) ) {
			$datetime_string = $datetime->format( 'Y-m-d H:i:s T' );
		}

		return $datetime_string;
	}

	public function set_datetime_string( string $option_name, string $option_value = '', $autoload = null ) {
		$datetime = null;

		try {
			if ( ! empty( $option_value ) ) {
				$datetime = new \DateTime( $option_value );
			}
		} catch ( \Exception $e ) {
			$datetime = null;
		}

		if ( ! empty( $datetime ) ) {
			update_option( $option_name, $datetime->format( 'Y-m-d H:i:s T' ), $autoload );
		} else {
			delete_option( $option_name );
		}
	}

	public function get_date_string( string $option_name, string $default = '' ) {
		$value = null;

		if ( ! empty( ( $raw_date_time_string = strval( get_option( $option_name, $default ) ) ) ) ) {
			try {
				$date_time        = new \DateTime( $raw_date_time_string );
				$date_time_string = $date_time->format( 'Y-m-d H:i:s T' );
				if ( strlen( $date_time_string ) > 10 ) {
					$value = substr( $date_time_string, 0, 10 );
				}
			} catch ( \Exception $e ) {
				$value = null;
			}
		}

		return $value;
	}

	public function set_date_string( string $option_name, string $option_value = '', $autoload = null ) {
		$raw_date_time_string = $option_value;
		$option_value         = null;

		if ( ! empty( $raw_date_time_string ) ) {
			try {
				$raw_date_time_string .= ' 12:00:00';
				$date_time             = new \DateTime( $raw_date_time_string, wp_timezone() );
				$option_value          = $date_time->format( 'Y-m-d H:i:s T' );
			} catch ( \Exception $e ) {
				error_log( __FUNCTION__ . ' : ' . $e->getMessage() );
				$option_value = null;
			}
		}

		if ( ! empty( $option_value ) ) {
			update_option( $option_name, $option_value, $autoload );
		} else {
			delete_option( $option_name );
		}
	}
}
