<?php
/**
 * Term Controller class for Power Plugins
 *
 * @package PowerPlugins\Core\Term
 * @since 2.0.0
 */

namespace PowerPlugins\Core\Term;

/**
 * Abstract base class for managing taxonomies.
 *
 * Handles term object caching, column customization, and CRUD operations.
 */
abstract class TermController {

	/**
	 * Taxonomy slug
	 *
	 * @var string
	 */
	private $taxonomy;

	/**
	 * Cache of term objects
	 *
	 * @var array
	 */
	private $term_objects;

	/**
	 * Initialize term controller
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	public function __construct( string $taxonomy ) {
		$this->taxonomy     = $taxonomy;
		$this->term_objects = array();

		add_filter( 'manage_edit-' . $this->taxonomy . '_columns', array( $this, 'manage_terms_columns' ), 10 );
		add_action( 'manage_' . $this->taxonomy . '_custom_column', array( $this, 'manage_terms_custom_column' ), 10, 3 );
	}

	/**
	 * Abstract methods.
	 */
	abstract protected function create_term_object( string $taxonomy, int $term_id );
	abstract public function manage_terms_columns( $columns );
	abstract public function manage_terms_custom_column( $string, $columns, $term_id );

	public function get_taxonomy() {
		return $this->taxonomy;
	}

	public function get_term_object_by_slug( string $slug ) {
		$term = null;

		if ( ! empty( ( $wp_term = get_term_by( 'slug', $slug, $this->get_taxonomy() ) ) ) ) {
			$term = $this->get_term_object( $wp_term->term_id );
		}

		return $term;
	}

	public function get_term_object_by_meta( string $meta_key, string $meta_value ) {
		$term_object = null;

		if ( count( $term_objects = $this->get_term_objects_by_meta( $meta_key, $meta_value, array( 'number' => 1 ) ) ) === 1 ) {
			$term_object = $term_objects[0];
		}

		return $term_object;
	}

	public function get_term_objects_by_meta( string $meta_key, string $meta_value, array $wp_query_args = array() ): array {
		$term_objects = array();

		$args = wp_parse_args(
			$wp_query_args,
			array(
				'number'     => 0, // 0 means all terms, unlike -1 for a posts query
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => $meta_key,
				'meta_value' => $meta_value,
			)
		);

		if ( is_array( $wp_terms = get_terms( $this->taxonomy, $args ) ) ) {
			foreach ( $wp_terms as $wp_term_id ) {
				$term_objects[] = $this->get_term_object( $wp_term_id );
			}
		}

		return $term_objects;
	}

	public function get_post_terms( int $post_id ) {
		$term_objects = array();

		if ( is_array( $wp_terms = get_the_terms( $post_id, $this->taxonomy ) ) ) {
			foreach ( $wp_terms as $wp_term ) {
				$term_objects[] = $this->get_term_object( $wp_term );
			}
		}

		return $term_objects;
	}

	public function get_terms( array $tax_query_args = array() ) {
		$terms                      = array();
		$tax_query_args['taxonomy'] = $this->get_taxonomy();
		if ( is_array( $wp_terms = get_terms( $tax_query_args ) ) ) {
			foreach ( $wp_terms as $wp_term ) {
				$terms[] = $this->get_term_object( $wp_term );
			}
		}
		return $terms;
	}

	protected function get_term_id( $term = null ) {
		$test_term_id = 0;
		$term_id      = 0;

		if ( is_a( $term, 'WP_Term' ) ) {
			$test_term_id = $term->term_id;
		} elseif ( ! empty( $term ) ) {
			$test_term_id = intval( $term );
		} else {
			// ...
		}

		if ( empty( $test_term_id ) ) {
			// ...
		} elseif ( empty( ( $wp_term = get_term( $test_term_id, $this->get_taxonomy(), OBJECT ) ) ) ) {
			// ...
		} else {
			$term_id = $test_term_id;
		}

		return $term_id;
	}

	protected function get_term_id_or_die( $term = null ) {
		$term_id = 0;

		if ( empty( ( $term_id = $this->get_term_id( $term ) ) ) ) {
			throw new \Exception( __FUNCTION__ . ' ' . $this->taxonomy . ' term not found: ' . json_encode( $term ) );
		}

		return $term_id;
	}

	public function get_term_object( $term = null ) {
		$term_id = $this->get_term_id_or_die( $term );

		$term_object = null;
		if ( array_key_exists( $term_id, $this->term_objects ) ) {
			$term_object = $this->term_objects[ $term_id ];
		} elseif ( empty( ( $term_object = $this->create_term_object( $this->taxonomy, $term_id ) ) ) ) {
			error_log( 'Failed to create ' . $this->taxonomy . ' term object' );
		} else {
			$this->term_objects[ $term_id ] = $term_object;
		}

		return $term_object;
	}

	public function create_new_term_object( string $term_name, array $args = array() ) {
		// TODO: Replace with wp_parse_args*()
		// $args = wp_parse_args($new_term_args, []);

		// error_log(print_r($postarr, true));

		$term_object = null;
		// error_log('wp_insert_post: ' . $postarr['post_type']);
		$term_meta = wp_insert_term( $term_name, $this->taxonomy, $args );
		if ( is_wp_error( $wp_error = $term_meta ) ) {
			error_log( __FUNCTION__ . ' : ' . $wp_error->get_error_message() );
		} else {
			$new_term_id = $term_meta['term_id'];
			$term_object = $this->create_term_object( $this->taxonomy, $new_term_id );
		}

		return $term_object;
	}
}
