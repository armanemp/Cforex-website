<?php
/** Polylang compatibility for EDD product records and language switching. */

defined( 'ABSPATH' ) || exit;

class CFOREX_Polylang_Bridge {
	/** @var self|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'pll_get_post_types', array( $this, 'register_edd_post_type' ), 10, 2 );
		add_filter( 'pll_get_taxonomies', array( $this, 'register_edd_taxonomies' ), 10, 2 );
	}

	/** Make EDD Download records translatable when EDD and Polylang are active. */
	public function register_edd_post_type( $post_types, $is_settings = false ) {
		if ( post_type_exists( 'download' ) ) {
			$post_types['download'] = true;
		}
		return $post_types;
	}

	/** Make EDD product taxonomies available in Polylang settings. */
	public function register_edd_taxonomies( $taxonomies, $is_settings = false ) {
		foreach ( array( 'download_category', 'download_tag' ) as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				$taxonomies[ $taxonomy ] = true;
			}
		}
		return $taxonomies;
	}

}
