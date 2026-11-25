<?php
namespace Sheyda\Panel\Components;

interface ComponentInterface {

	public function get_type(): string;
	public function get_defaults(): array;
	public function get_schema(): array;
	public function get_value_type( array $args = array() ): string;
	public function render( array $args, $value, array $context = array() ): string;
	public function sanitize( $value, array $args, array $context = array() );
	public function validate( $value, array $args, array $context = array() );
	public function get_assets( array $context = array() ): array;
	public function get_frontend_assets( array $context = array() ): array;
	public function get_data_attributes( array $args, $value, array $context = array() ): array;
	public function get_css_rules( $value, array $args, array $context = array() ): array;
}
