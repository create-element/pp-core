<?php
/**
 * Term class for Power Plugins
 *
 * @package PowerPlugins\Core\Term
 * @since 2.0.0
 */

namespace PowerPlugins\Core\Term;

/**
 * Abstract base class for taxonomy term objects.
 *
 * Provides common methods for working with WordPress taxonomy terms.
 */
abstract class Term {

	/**
	 * Taxonomy slug
	 *
	 * @var string
	 */
	private $taxonomy;

	/**
	 * Term ID
	 *
	 * @var int
	 */
	private $term_id;

	/**
	 * WordPress term object
	 *
	 * @var \WP_Term
	 */
	private $wp_term;

	/**
	 * Initialize term object
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @param int    $term_id  Term ID.
	 */
	public function __construct( string $taxonomy, int $term_id ) {
		$this->taxonomy = $taxonomy;
		$this->term_id  = $term_id;
		$this->wp_term  = get_term_by( 'term_id', $term_id, $taxonomy );
	}

	public function get_taxonomy(): string {
		return $this->taxonomy;
	}

	public function get_id(): int {
		return $this->term_id;
	}

	public function get_title(): string {
		return $this->wp_term->name;
	}

	public function get_slug(): string {
		return $this->wp_term->slug;
	}

	public function has_thumbnail(): bool {
		return $this->get_thumbnail_id() > 0;
	}

	public function get_thumbnail_id(): int {
		return intval( get_term_meta( $this->get_id(), '_thumbnail_id', true ) );
	}

	public function set_thumbnail_id( int $attachment_id ) {
		if ( $attachment_id <= 0 ) {
			delete_term_meta( $this->get_id(), '_thumbnail_id' );
		} else {
			update_term_meta( $this->get_id(), '_thumbnail_id', $attachment_id );
		}
	}

	public function get_thumbnail_url(): ?string {
		$url = null;
		if ( ! empty( ( $thumbnail_id = $this->get_thumbnail_id() ) ) ) {
			$url = wp_get_attachment_url( $thumbnail_id );
		}
		return $url;
	}

	public function get_int_meta( string $key ): int {
		return intval( get_term_meta( $this->get_id(), $key, true ) );
	}

	public function set_int_meta( string $key, int $value ) {
		update_term_meta( $this->get_id(), $key, $value );
	}

	public function get_string_meta( string $key ): string {
		return trim( strval( get_term_meta( $this->get_id(), $key, true ) ) );
	}

	public function set_string_meta( string $key, string $value = '' ) {
		$value = trim( $value );

		if ( ! empty( $value ) ) {
			update_term_meta( $this->get_id(), $key, $value );
		} else {
			delete_term_meta( $this->get_id(), $key );
		}
	}

	public function get_bool_meta( string $key ): bool {
		return (bool) filter_var( get_term_meta( $this->get_id(), $key, true ), FILTER_VALIDATE_BOOLEAN );
	}

	public function set_bool_meta( string $key, bool $value ) {
		if ( $value ) {
			update_term_meta( $this->get_id(), $key, 1 );
		} else {
			delete_term_meta( $this->get_id(), $key );
		}
	}
}
