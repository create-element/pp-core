<?php
/**
 * Base Component class for Power Plugins
 *
 * @package PowerPlugins\Core
 * @since 2.0.0
 */

namespace PowerPlugins\Core;

/**
 * Base component class that all Power Plugins components extend.
 *
 * Handles plugin initialization and sets up common AJAX actions.
 */
abstract class Component {

	/**
	 * Plugin name
	 *
	 * @var string
	 */
	protected $name;

	/**
	 * Plugin version
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Initialize the component
	 *
	 * @param string $name    Plugin name.
	 * @param string $version Plugin version.
	 */
	public function __construct( string $name, string $version ) {
		$this->name    = $name;
		$this->version = $version;

		if ( ! defined( __NAMESPACE__ . '\\PP_HOST_PLUGIN_NAME' ) ) {
			// error_log('Init Power Plugins');

			define( __NAMESPACE__ . '\\PP_HOST_PLUGIN_NAME', $name );
			define( __NAMESPACE__ . '\\PP_HOST_PLUGIN_VERSION', $version );

			$get_posts_and_terms_action = 'getpstsandtrms_' . $name;
			define( __NAMESPACE__ . '\\PP_GET_POST_AND_TERM_META_ACTION', $get_posts_and_terms_action );
			add_action( 'wp_ajax_' . $get_posts_and_terms_action, '\\' . __NAMESPACE__ . '\\pp_get_post_and_term_metas' );

			$search_posts_or_terms_action = 'srchpsts_' . $name;
			define( __NAMESPACE__ . '\\PP_SEARCH_POSTS_OR_TERMS_ACTION', $search_posts_or_terms_action );
			add_action( 'wp_ajax_' . $search_posts_or_terms_action, '\\' . __NAMESPACE__ . '\\pp_search_posts_or_terms' );

			// $search_terms_action = 'srchtrms_' . $name;
			// define(__NAMESPACE__ . '\\PP_SEARCH_TERMS_ACTION', $search_terms_action);
			// add_action('wp_ajax_' . $search_terms_action, '\\' . __NAMESPACE__ . '\\pp_search_terms');
		}
	}
}
