<?php
/**
 * WordPress records used to verify the built-in Select sources.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Components;

use Sheyda\Panel\Components\Select\Providers;

/**
 * Exercise the same choice normalization used by rendering and validation.
 *
 * @param mixed $engine Engine.
 */
function check_providers( $engine ): void {
	register_taxonomy(
		'sheyda_topic',
		'post',
		array(
			'public' => true,
			'label'  => 'QA Topics',
		)
	);
	register_taxonomy( 'sheyda_internal', 'post', array( 'public' => false ) );
	register_post_type(
		'sheyda_entry',
		array(
			'public' => true,
			'label'  => 'QA Entries',
		)
	);
	$category = wp_insert_term( 'QA Category', 'category' );
	$tag      = wp_insert_term( 'QA Tag', 'post_tag' );
	$term     = wp_insert_term( 'QA Topic', 'sheyda_topic' );
	wp_insert_term( 'QA Internal', 'sheyda_internal' );
	$page = wp_insert_post(
		array(
			'post_title'  => 'QA Page',
			'post_type'   => 'page',
			'post_status' => 'publish',
		)
	);
	$post = wp_insert_post(
		array(
			'post_title'  => 'QA Post',
			'post_type'   => 'sheyda_entry',
			'post_status' => 'publish',
		)
	);
	wp_insert_post(
		array(
			'post_title'  => 'QA Private',
			'post_type'   => 'post',
			'post_status' => 'private',
		)
	);
	$menu = wp_create_nav_menu( 'QA Menu' );
	register_sidebar(
		array(
			'name' => 'QA Sidebar',
			'id'   => 'qa-sidebar',
		)
	);
	register_nav_menu( 'qa-location', 'QA Location' );
	add_image_size( 'qa-size', 123, 123 );
	add_role( 'qa_role', 'QA Role', array( 'qa_capability' => true ) );
	$user      = wp_insert_user(
		array(
			'user_login'   => 'qa_provider',
			'user_pass'    => wp_generate_password(),
			'display_name' => 'QA User',
		)
	);
	$all_terms = array( 'hide_empty' => false );
	$cases     = array(
		'categories'     => array( $category['term_id'], 'QA Category', $all_terms ),
		'menus'          => array( $menu, 'QA Menu' ),
		'sidebars'       => array( 'qa-sidebar', 'QA Sidebar' ),
		'pages'          => array( $page, 'QA Page', array( 'post__in' => array( $page ) ) ),
		'terms'          => array( $term['term_id'], 'QA Topic', array( 'taxonomy' => 'sheyda_topic' ) + $all_terms ),
		'taxonomies'     => array( 'sheyda_topic', 'QA Topics' ),
		'post_types'     => array( 'sheyda_entry', 'QA Entries' ),
		'posts'          => array( $post, 'QA Post', array( 'post_type' => 'sheyda_entry' ) ),
		'tags'           => array( $tag['term_id'], 'QA Tag', $all_terms ),
		'image_sizes'    => array( 'qa-size', 'qa-size' ),
		'menu_locations' => array( 'qa-location', 'QA Location' ),
		'roles'          => array( 'qa_role', 'QA Role' ),
		'users'          => array( $user, 'QA User' ),
		'capabilities'   => array( 'qa_capability', 'qa_capability' ),
	);
	foreach ( $cases as $provider => $case ) {
		$args = $engine->normalize(
			'select',
			array(
				'id'        => 'choice',
				'data'      => $provider,
				'data_args' => $case[2] ?? array(),
			),
			'en_US'
		);
		$map  = array_column( $args['_choices'], 'label', 'value' );
		Acceptance::check( ( $map[ $case[0] ] ?? null ) === $case[1], $provider . ' returns registered ID and display label' );
	}
	wp_set_current_user( 0 );
	Acceptance::check( array() === Providers::options( array( 'data' => 'users' ) ), 'restricted user directory' );
	Acceptance::check(
		array() === Providers::options(
			array(
				'data'      => 'posts',
				'data_args' => array( 'post_status' => 'private' ),
			)
		),
		'restricted private posts'
	);
	Acceptance::check(
		array() === Providers::options(
			array(
				'data'      => 'terms',
				'data_args' => array( 'taxonomy' => 'sheyda_internal' ) + $all_terms,
			)
		),
		'restricted private taxonomy'
	);
	wp_set_current_user( 1 );
}
