<?php
/**
 * Resolve WordPress data sources into selectable values and display labels.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Select;

use Sheyda\Panel\Core\Exceptions\RegistrationException;

/** Trusted provider declarations return value => label maps. */
final class Providers {
	/**
	 * Stores the Providers value.
	 *
	 * @var array
	 */
	private static $providers = array();

	/**
	 * Handle Register.
	 *
	 * @param string   $id Id.
	 * @param callable $provider Provider.
	 * @throws RegistrationException When the operation fails.
	 */
	public static function register( string $id, callable $provider ): void {
		if ( isset( self::$providers[ $id ] ) || in_array( $id, self::BUILTINS, true ) || ! \Sheyda\Panel\Utils\Identity::is_valid( $id ) ) {
			throw new RegistrationException( 'Invalid or duplicate Select provider.' );
		}
		self::$providers[ $id ] = $provider;
	}
	const BUILTINS = array( 'categories', 'menus', 'sidebars', 'pages', 'terms', 'taxonomies', 'post_types', 'posts', 'tags', 'image_sizes', 'menu_locations', 'roles', 'users', 'capabilities', 'callback', 'iran_provinces', 'countries' );

	/**
	 * Handle Options.
	 *
	 * @param array $args Args.
	 * @throws RegistrationException When the operation fails.
	 */
	public static function options( array $args ): array {
		$id    = $args['data'] ?? '';
		$query = $args['data_args'] ?? array();
		if ( '' === $id ) {
			return $args['options'] ?? array();
		}
		if ( isset( self::$providers[ $id ] ) ) {
			return (array) call_user_func( self::$providers[ $id ], $query );
		}
		switch ( $id ) {
			case 'categories':
			case 'tags':
			case 'terms':
				$taxonomy = 'terms' === $id ? ( $query['taxonomy'] ?? 'category' ) : ( 'tags' === $id ? 'post_tag' : 'category' );
				$tax      = get_taxonomy( $taxonomy );
				if ( ! $tax || ( ! $tax->public && ! current_user_can( $tax->cap->manage_terms ) ) ) {
					return array();
				}
				$terms = get_terms(
					array(
						'taxonomy' => $taxonomy,
						'fields'   => 'id=>name',
					) + $query
				);
				return is_wp_error( $terms ) ? array() : $terms;
			case 'menus':
				return wp_list_pluck( wp_get_nav_menus(), 'name', 'term_id' );
			case 'sidebars':
				return wp_list_pluck( $GLOBALS['wp_registered_sidebars'] ?? array(), 'name', 'id' );
			case 'pages':
			case 'posts':
				$result = array();
				foreach ( get_posts(
					array(
						'fields'    => 'all',
						'post_type' => 'pages' === $id ? 'page' : ( $query['post_type'] ?? 'post' ),
					) + $query + array( 'numberposts' => -1 )
				) as $post ) {
					if ( is_post_publicly_viewable( $post ) || current_user_can( 'read_post', $post->ID ) ) {
						$result[ $post->ID ] = $post->post_title;
					}
				}
				return $result;
			case 'taxonomies':
				return wp_list_pluck( get_taxonomies( array( 'public' => true ) + $query, 'objects' ), 'label', 'name' );
			case 'post_types':
				return wp_list_pluck( get_post_types( array( 'public' => true ) + $query, 'objects' ), 'label', 'name' );
			case 'image_sizes':
				$sizes = get_intermediate_image_sizes();
				return array_combine( $sizes, $sizes );
			case 'menu_locations':
				return get_registered_nav_menus();
			case 'roles':
				return wp_roles()->get_names();
			case 'users':
				return current_user_can( 'list_users' ) ? wp_list_pluck( get_users( array( 'fields' => 'all' ) + $query ), 'display_name', 'ID' ) : array();
			case 'capabilities':
				$caps = array();
				foreach ( wp_roles()->roles as $role ) {
					foreach ( array_keys( array_filter( $role['capabilities'] ) ) as $cap ) {
						$caps[ $cap ] = $cap;
					}
				}
				return $caps;
			case 'callback':
				if ( ! is_callable( $query['callback'] ?? null ) ) {
					throw new RegistrationException( 'A callable Select data provider is required.' );
				}
				return (array) call_user_func( $query['callback'], $query );
			case 'iran_provinces':
			case 'countries':
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a bundled local data file.
				return json_decode( file_get_contents( __DIR__ . '/data/' . $id . '.json' ), true );
		}
		throw new RegistrationException( 'Unknown Select data provider.' );
	}
}
