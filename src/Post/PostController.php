<?php
/**
 * Post Controller class for Power Plugins
 *
 * @package PowerPlugins\Core\Post
 * @since 2.0.0
 */

namespace PowerPlugins\Core\Post;

// Default post object cache size constant
if ( ! defined( 'PP_DEFAULT_POST_CACHE_SIZE' ) ) {
	define( 'PP_DEFAULT_POST_CACHE_SIZE', 20 );
}

/**
 * Abstract base class for managing custom post types.
 *
 * Handles post object caching, column customization, and CRUD operations.
 */
abstract class PostController {

	/**
	 * Post type slug
	 *
	 * @var string
	 */
	private $post_type;

	/**
	 * Cache of post objects
	 *
	 * @var array
	 */
	private $post_objects;

	/**
	 * Maximum size of post object cache
	 *
	 * @var int
	 */
	private $max_post_object_cache_size;

	/**
	 * Initialize post controller
	 *
	 * @param string $post_type                  Custom post type slug.
	 * @param int    $columns_priority           Priority for column filters.
	 * @param int    $max_post_object_cache_size Maximum cache size.
	 */
	public function __construct( string $post_type, int $columns_priority = 20, int $max_post_object_cache_size = PP_DEFAULT_POST_CACHE_SIZE ) {
		$this->post_type = $post_type;

		$this->post_objects = array();

		$this->max_post_object_cache_size = $max_post_object_cache_size;

		add_filter( 'manage_' . $this->post_type . '_posts_columns', array( $this, 'manage_posts_columns' ), $columns_priority );
		add_action( 'manage_' . $this->post_type . '_posts_custom_column', array( $this, 'manage_posts_custom_column' ), $columns_priority, 2 );
	}

	/**
	 * Abstract methods.
	 */
	abstract protected function create_post_object( int $post_id );
	abstract public function manage_posts_columns( $columns );
	abstract public function manage_posts_custom_column( $column_name, $post_id );

	public function get_post_type() {
		return $this->post_type;
	}

	public function is_post_id_valid( $post = null ) {
		return ! empty( $this->get_post_id( $post ) );
	}

	protected function get_post_id( $post = null ) {
		$test_post_id = 0;
		$post_id      = 0;

		if ( is_a( $post, 'WP_Post' ) ) {
			$test_post_id = $post->ID;
		} elseif ( ! empty( $post ) ) {
			$test_post_id = intval( $post );
		} else {
			$test_post_id = get_the_ID();
		}

		if ( empty( $test_post_id ) ) {
			// ...
		} elseif ( empty( ( $post = get_post( $test_post_id ) ) ) ) {
			// ...
		} elseif ( get_post_type( $post ) != $this->post_type ) {
			// ...
		} else {
			$post_id = $test_post_id;
		}

		return $post_id;
	}

	protected function get_post_id_or_die( $post = null ) {
		$post_id = 0;

		if ( empty( ( $post_id = $this->get_post_id( $post ) ) ) ) {
			throw new \Exception( __FUNCTION__ . ' ' . $this->post_type . ' not found: ' . strval( $post ) );
		}

		return $post_id;
	}

	public function get_post_object( $post = null ) {
		$post_id = $this->get_post_id_or_die( $post );

		$post_object = null;
		if ( array_key_exists( $post_id, $this->post_objects ) ) {
			// error_log('Post from local cache');
			$post_object = $this->post_objects[ $post_id ];
		} elseif ( empty( ( $post_object = $this->create_post_object( $post_id ) ) ) ) {
			error_log( 'Failed to create ' . $this->post_type . ' post object' );
		} elseif ( $this->max_post_object_cache_size <= 0 ) {
			// error_log('Created new post object');
			// Post object cache is not enabled.
		} else {
			// error_log('Created new post object');
			if ( count( $this->post_objects ) >= $this->max_post_object_cache_size ) {
				$this->flush_post_object_cache();
			}

			$this->post_objects[ $post_id ] = $post_object;
		}

		return $post_object;
	}

	public function get_post_object_by_slug( string $slug ) {
		$post_object = null;

		if ( ! empty( ( $post = get_page_by_path( $slug, OBJECT, $this->get_post_type() ) ) ) ) {
			$post_object = $this->get_post_object( $post->ID );
		}

		return $post_object;
	}

	public function get_post_object_by_meta( string $meta_key, string $meta_value ) {
		$post_object = null;

		if ( count( $post_objects = $this->get_post_objects_by_meta( $meta_key, $meta_value, array( 'numberposts' => 1 ) ) ) === 1 ) {
			$post_object = $post_objects[0];
		}

		return $post_object;
	}

	public function get_post_objects_by_meta( string $meta_key, string $meta_value, array $wp_query_args = array() ): array {
		$post_objects = array();

		$args = wp_parse_args(
			$wp_query_args,
			array(
				'post_type'   => $this->get_post_type(),
				'post_status' => 'publish',
				'numberposts' => -1,
				'meta_key'    => $meta_key,
				'meta_value'  => $meta_value,
			)
		);

		if ( is_array( $posts = get_posts( $args ) ) ) {
			foreach ( $posts as $post ) {
				$post_objects[] = $this->get_post_object( $post->ID );
			}
		}

		return $post_objects;
	}

	public function flush_post_object_cache() {
		// error_log('Flush post object cache: ' . $this->get_post_type() . ' (' . count($this->post_objects) . ')');

		foreach ( array_keys( $this->post_objects ) as $post_id ) {
			unset( $this->post_objects[ $post_id ] );
		}
	}

	public function get_post_object_cache_size() {
		return count( $this->post_objects );
	}

	public function get_max_post_object_cache_size() {
		return $this->max_post_object_cache_size;
	}

	public function set_max_post_object_cache_size( int $new_size ) {
		$this->max_post_object_cache_size = $new_size;
		$this->flush_post_object_cache();
	}

	public function create_new_post_object( array $postarr = array() ) {
		$defaults = array(
			'post_type'   => $this->get_post_type(),
			'post_status' => 'publish',
		);

		// TODO: Replace with wp_parse_args*()
		$postarr = array_merge( $postarr, $defaults );

		// error_log(print_r($postarr, true));

		$post_object = null;
		// error_log('wp_insert_post: ' . $postarr['post_type']);
		$post_id = wp_insert_post( $postarr );
		if ( is_wp_error( $wp_error = $post_id ) ) {
			error_log( $wp_error->get_error_message() );
		} else {
			$post_object = $this->create_post_object( $post_id );
		}

		return $post_object;
	}

	public function insert_post( ?array $postarr = null ) {
		error_log( __FUNCTION__ . ' Power Plugins : Deprecated : Use create_new_post_object() instead' );

		if ( ! is_array( $postarr ) ) {
			$postarr = array();
		}

		$defaults = array(
			'post_type' => $this->get_post_type(),
		);

		$postarr = wp_parse_args( $postarr, $defaults );

		$post_object = null;
		$post_id     = wp_insert_post( $postarr );
		if ( is_wp_error( $wp_error = $post_id ) ) {
			error_log( $wp_error->get_error_message() );
		} else {
			$post_object = $this->create_post_object( $post_id );
		}

		return $post_object;
	}

	public function get_all( ?array $args = null ) {
		$post_objects = array();

		if ( ! is_array( $args ) ) {
			$args = array();
		}

		$query_args = array_merge(
			$args,
			array(
				'post_type'   => $this->get_post_type(),
				'post_status' => 'publish',
			)
		);

		if ( ! array_key_exists( 'numberposts', $query_args ) ) {
			$query_args['numberposts'] = -1;
		}

		if ( is_array( $posts = get_posts( $query_args ) ) ) {
			foreach ( $posts as $post ) {
				$post_id = $post->ID;

				// $post_objects[] = $this->get_post_object($post_id);
				$post_objects[ $post_id ] = $this->get_post_object( $post_id );
			}
		}

		return $post_objects;
	}

	public function get_all_ids(): array {
		$query_args = array(
			'post_type'   => $this->get_post_type(),
			'post_status' => 'publish',
			'fields'      => 'ids',
			'numberposts' => -1,
		);

		wp_suspend_cache_addition( true );
		$ids = get_posts( $query_args );
		wp_suspend_cache_addition( false );

		if ( ! is_array( $ids ) ) {
			$ids = array();
		}

		return $ids;
	}
}
