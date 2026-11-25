<?php
namespace Sheyda\Panel\Components;

abstract class AbstractComponent implements ComponentInterface {

	public function get_defaults(): array {
		return array(
			'default' => null,
			'label' => '',
			'subtitle' => '',
			'description' => '',
			'tooltip' => '',
			'tooltip_icon' => '',
			'tooltip_position' => 'after_title',
			'classes' => '',
			'wrap_classes' => '',
			'id' => '',
			'name' => '',
			'value' => null,
			'readonly' => false,
			'disabled' => false,
			'custom_attrs' => array(),
			'conditions' => array(),
			'readonly_conditions' => array(),
			'disabled_conditions' => array(),
			'exportable' => true,
			'importable' => true,
			'searchable' => true,
			'lazy' => false,
		);
	}

	public function get_schema(): array {
		return array();
	}

	public function get_value_type( array $args = array() ): string {
		return 'string';
	}

	public function sanitize( $value, array $args, array $context = array() ) {
		if ( is_scalar( $value ) || null === $value ) {
			return $value;
		}
		return is_array( $value ) ? $value : (string) $value;
	}

	public function validate( $value, array $args, array $context = array() ) {
		return true;
	}

	public function get_assets( array $context = array() ): array {
		return array();
	}

	public function get_frontend_assets( array $context = array() ): array {
		return array();
	}

	public function get_data_attributes( array $args, $value, array $context = array() ): array {
		return array();
	}

	public function get_css_rules( $value, array $args, array $context = array() ): array {
		return array();
	}
}
