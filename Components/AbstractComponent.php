<?php
/** @package SheydaPanel */

namespace Sheyda\Panel\Components;

/** Optional behavior shared by all Components. Field types supply their own value handling. */
abstract class AbstractComponent implements ComponentInterface {
	/** @inheritDoc */
	public function get_defaults(): array {
		return array();
	}

	/** @inheritDoc */
	public function get_schema(): array {
		return array();
	}

	/** @inheritDoc */
	public function get_value_type( array $args = array() ): string {
		return 'none';
	}

	/** @inheritDoc */
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( 'none' === $this->get_value_type( $args ) ) {
			return null;
		}
		return new \WP_Error( 'sheyda_panel_missing_sanitizer', __( 'This Component requires a value sanitizer.', 'sheyda' ) );
	}

	/** @inheritDoc */
	public function validate( $value, array $args, array $context = array() ) {
		if ( 'none' === $this->get_value_type( $args ) && null === $value ) {
			return true;
		}
		return new \WP_Error( 'sheyda_panel_unsupported_value', __( 'This Component cannot accept this value.', 'sheyda' ) );
	}

	/** @inheritDoc */
	public function get_assets( array $context = array() ): array {
		return array();
	}

	/** @inheritDoc */
	public function get_frontend_assets( array $context = array() ): array {
		return array();
	}

	/** @inheritDoc */
	public function get_data_attributes( array $args, $value, array $context = array() ): array {
		return array();
	}

	/** @inheritDoc */
	public function get_css_rules( $value, array $args, array $context = array() ): array {
		return array();
	}
}
