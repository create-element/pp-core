<?php
/**
 * Post class for Power Plugins
 *
 * @package PowerPlugins\Core\Post
 * @since 2.0.0
 */

namespace PowerPlugins\Core\Post;

/**
 * Abstract base class for custom post type objects.
 *
 * Provides common methods for working with WordPress posts.
 */
abstract class Post {

	/**
	 * WordPress post ID
	 *
	 * @var int
	 */
	private $post_id;

	/**
	 * Initialize post object
	 *
	 * @param int $post_id WordPress post ID.
	 */
	public function __construct( int $post_id ) {
		$this->post_id = $post_id;
	}

	public function get_id(): int {
		return $this->post_id;
	}

	public function get_thumbnail_id() {
		return intval( get_post_thumbnail_id( $this->get_id() ) );
	}

	public function has_thumbnail() {
		return $this->get_thumbnail_id() > 0;
	}

	public function get_title(): string {
		return get_post_field( 'post_title', $this->post_id );
	}

	public function set_title( string $new_title ) {
		if ( ! empty( ( $this->post_id = $this->get_id() ) ) && ! empty( $new_title ) && $new_title != get_post_field( 'post_title', $this->post_id ) ) {
			$postarr = array(
				'ID'         => $this->post_id,
				'post_title' => $new_title,
			);
			wp_update_post( $postarr );
		}
	}

	public function get_slug() {
		return get_post_field( 'post_name', $this->post_id );
	}

	public function get_content() {
		$content = null;

		if ( ! empty( ( $post = get_post( $this->get_id() ) ) ) ) {
			$content = $post->post_content;
		}

		return $content;
	}

	public function get_as_array( bool $include_id = false ) {
		return array(
			'slug'  => $this->get_slug(),
			'title' => $this->get_title(),
		);
	}

	public function set_csv_column( string $column_name, array $values, string $delimiter = ',' ) {
		$values = array_unique( array_map( 'trim', array_values( array_filter( $values ) ) ) );

		if ( empty( ( $raw_data = implode( $delimiter, $values ) ) ) ) {
			delete_post_meta( $this->get_id(), $column_name );
		} else {
			update_post_meta( $this->get_id(), $column_name, $delimiter . $raw_data . $delimiter );
		}
	}

	public function get_csv_column( string $column_name, string $delimiter = ',' ): array {
		$values = null;

		if ( empty( $column_name ) ) {
			// ...
		} elseif ( empty( ( $raw_data = strval( get_post_meta( $this->get_id(), $column_name, true ) ) ) ) ) {
			// ...
		} else {
			$values = explode( $delimiter, $raw_data );
		}

		if ( ! is_array( $values ) ) {
			$values = array();
		} else {
			$values = array_unique( array_map( 'trim', array_values( array_filter( $values ) ) ) );
		}

		return $values;
	}

	public function get_bool_meta( string $key ): bool {
		return (bool) filter_var( get_post_meta( $this->get_id(), $key, true ), FILTER_VALIDATE_BOOLEAN );
	}

	public function set_bool_meta( string $key, bool $value ) {
		if ( $value ) {
			update_post_meta( $this->get_id(), $key, 1 );
		} else {
			delete_post_meta( $this->get_id(), $key );
		}
	}

	public function get_int_meta( string $key ): int {
		return intval( get_post_meta( $this->get_id(), $key, true ) );
	}

	public function set_int_meta( string $key, int $value ) {
		update_post_meta( $this->get_id(), $key, $value );
	}

	public function set_absint_meta( string $key, int $value ) {
		if ( $value > 0 ) {
			update_post_meta( $this->get_id(), $key, $value );
		} else {
			delete_post_meta( $this->get_id(), $key );
		}
	}

	public function get_string_meta( string $key ): string {
		return trim( strval( get_post_meta( $this->get_id(), $key, true ) ) );
	}

	public function set_string_meta( string $key, string $value = '' ) {
		$value = trim( $value );

		if ( ! empty( $value ) ) {
			update_post_meta( $this->get_id(), $key, $value );
		} else {
			delete_post_meta( $this->get_id(), $key );
		}
	}
}
