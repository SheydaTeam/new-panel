<?php
namespace Sheyda\Panel\MetaBox;

class MetaBoxExtension {

	public function register( $callback ) {
		if ( ! is_callable( $callback ) ) {
			return false;
		}
		return $callback;
	}

	public function create_context( $post_id, array $args = array() ) {
		return array(
			'post_id' => $post_id,
			'mode' => 'metabox',
			'persistence_owned_by' => 'client',
			'args' => $args,
		);
	}
}
