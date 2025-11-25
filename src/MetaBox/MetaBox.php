<?php
/**
 * Meta Box class for Power Plugins
 *
 * @package PowerPlugins\Core\MetaBox
 * @since 2.0.0
 */

namespace PowerPlugins\Core\MetaBox;

/**
 * Abstract base class for WordPress meta boxes.
 *
 * Handles nonce verification and save logic for custom meta boxes.
 */
abstract class MetaBox {

	/**
	 * Action name for nonce verification
	 *
	 * @var string
	 */
	private $save_action;

	/**
	 * Nonce field name
	 *
	 * @var string
	 */
	private $nonce_field_name;

	/**
	 * Post types this meta box applies to
	 *
	 * @var array
	 */
	private $post_types;

	/**
	 * Initialize meta box
	 *
	 * @param string|array $post_types       Post type(s) this meta box applies to.
	 * @param string       $save_action      Optional. Action name for nonce.
	 * @param string       $nonce_field_name Optional. Nonce field name.
	 */
	public function __construct( $post_types, string $save_action = '', string $nonce_field_name = '' ) {
		$this->save_action      = $save_action;
		$this->nonce_field_name = $nonce_field_name;

		if ( empty( $post_types ) ) {
			$this->post_types = array( 'post' );
		} elseif ( is_array( $post_types ) ) {
			$this->post_types = $post_types;
		} else {
			$this->post_types = explode( ' ', $post_types );
		}

		if ( empty( $this->save_action ) ) {
			$this->save_action = sanitize_title( get_class( $this ) ) . '_' . \PowerPlugins\Core\PP_HOST_PLUGIN_NAME . '_svembx';
		}

		if ( empty( $this->nonce_field_name ) ) {
			$this->nonce_field_name = sanitize_title( get_class( $this ) ) . '_' . \PowerPlugins\Core\PP_HOST_PLUGIN_NAME . '_nncembx';
		}
	}

	/**
	 * Get first post type (deprecated)
	 *
	 * @deprecated Use get_post_types() instead.
	 * @return string
	 */
	public function get_post_type() {
		error_log( \PowerPlugins\Core\PP_HOST_PLUGIN_NAME . ' : ' . __FUNCTION__ . ' : Deprecated. Use get_post_types() instead.' );

		return $this->post_types[0];
	}

	public function get_post_types() {
		return $this->post_types;
	}

	public function render_nonce_field() {
		wp_nonce_field( $this->save_action, $this->nonce_field_name );
	}

	public function is_trying_to_save_meta_box() {
		return array_key_exists( $this->nonce_field_name, $_POST ) && wp_verify_nonce( $_POST[ $this->nonce_field_name ], $this->save_action );
	}

	public function is_saving_meta_box( $post_id, $post ) {
		$is_saving = false;

		if ( ! array_key_exists( $this->nonce_field_name, $_POST ) ) {
			// ...
		} elseif ( ! wp_verify_nonce( $_POST[ $this->nonce_field_name ], $this->save_action ) ) {
			// ...
		} elseif ( ! in_array( $post->post_type, $this->post_types ) ) {
			// ...
		} elseif ( empty( ( $wp_post_type = get_post_type_object( $post->post_type ) ) ) ) {
			// ...
		} elseif ( ! current_user_can( $wp_post_type->cap->edit_post, $post_id ) ) {
			// ...
		} elseif ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			// ...
		} else {
			// error_log('Is Saving Metta Box');
			$is_saving = true;
		}

		return $is_saving;
	}
}
