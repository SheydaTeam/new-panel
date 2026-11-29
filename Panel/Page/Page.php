<?php
/**
 * Sheyda Panel Page.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Page;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Section\Section;
use Sheyda\Panel\Panel\PagePart\PagePart;
use Sheyda\Panel\Panel\Component\Definition;
use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Utils\Identity;

/** Group field definitions and Page Parts under a registered Automatic or Custom Page. */
final class Page {
	private $panel;
	private $section;
	private $args;
	private $parts         = array();
	private $fields        = array();
	private $invalid_parts = array();
	private $records;
	private $field_issues = array();

	public function __construct( Panel $panel, Section $section, array $args ) {
		$this->panel   = $panel;
		$this->section = $section;
		$this->args    = $args + array( 'label' => $args['title'] );
	}
	public function get_id(): string {
		return $this->args['id'];
	}
	public function get_type(): string {
		return $this->args['type'];
	}
	public function get_title(): string {
		return $this->args['title'];
	}
	public function get_args(): array {
		return $this->args;
	}
	public function get_section(): Section {
		return $this->section;
	}
	public function get_parts(): array {
		return $this->parts;
	}
	public function get_part( $id ) {
		return Identity::is_valid( $id ) ? ( $this->parts[ $id ] ?? null ) : null;
	}
	public function part_settings(): array {
		return array_map(
			static function ( $part ) {
				return $part->get_args();
			},
			$this->parts
		);
	}

	public function add_part( array $args ) {
		$id = $args['id'] ?? '';
		if ( ! Identity::is_valid( $id ) ) {
			return $this->panel->registration_error( __( 'Missing or invalid Page Part ID.', 'sheyda-panel' ), $this->get_id() );
		}
		if ( isset( $this->parts[ $id ] ) || isset( $this->invalid_parts[ $id ] ) ) {
			unset( $this->parts[ $id ] );
			$this->invalid_parts[ $id ] = true;
			$this->records              = null;
			/* translators: %s: stable registration ID. */
			return $this->panel->registration_error( sprintf( __( 'Duplicate Page Part ID: %s.', 'sheyda-panel' ), $id ), $this->get_id() );
		}
		if ( ! is_string( $args['title'] ?? null ) || '' === trim( $args['title'] ) || ! is_string( $args['icon'] ?? null ) || '' === trim( $args['icon'] ) || ! is_string( $args['subtitle'] ?? null ) || ( true !== ( $args['toggle'] ?? false ) && ! is_array( $args['toggle'] ?? null ) ) || ! is_bool( $args['default_enabled'] ?? true ) ) {
			/* translators: %s: stable registration ID. */
			return $this->panel->registration_error( sprintf( __( 'Page Part %s requires an icon, title, subtitle and Toggle.', 'sheyda-panel' ), $id ), $this->get_id() );
		}
		$this->parts[ $id ] = new PagePart( $this, $args + array( 'default_enabled' => true ) );
		return $this->parts[ $id ];
	}
	public function add_component( string $type, array $args ) {
		return $this->register_component( $type, $args, null );
	}
	public function register_component( string $type, array $args, ?PagePart $part ) {
		if ( $part && $this->get_part( $part->get_id() ) !== $part ) {
			return $this->panel->registration_error( __( 'Unregistered Page Part.', 'sheyda-panel' ), $this->get_id() );
		}
		$this->records = null;
		try {
			$definition = $this->panel->component_engine()->define( $type, $args );
			$record     = $definition->record();
			if ( $part ) {
				$record['part_id'] = $part->get_id();
			}
			$prior_issues   = $this->field_issues;
			$this->fields[] = $record;
			$records        = $this->get_component_definitions();
			$new_issues     = array_diff( $this->field_issues, $prior_issues );
			if ( $new_issues || ! in_array( $record['id'], array_column( $records, 'id' ), true ) ) {
				return new \WP_Error( 'invalid_registration', implode( ' ', $new_issues ? $new_issues : $this->field_issues ) );
			}
			return $definition;
		} catch ( RegistrationException $error ) {
			return $this->panel->registration_error( $error->getMessage(), $this->get_id() );
		}
	}

	/** Trees retain nested fields and part ownership. Ambiguous definitions are excluded. */
	public function get_component_definitions(): array {
		if ( null === $this->records ) {
			$fields                                     = array_filter(
				$this->fields,
				function ( $field ) {
					return ! isset( $field['part_id'] ) || isset( $this->parts[ $field['part_id'] ] );
				}
			);
			list( $this->records, $this->field_issues ) = $this->panel->component_engine()->definitions()->prepare( $fields );
		}
		return $this->records;
	}
	public function get_component_definition( $id ): ?Definition {
		$nodes = DependencyAnalyzer::nodes( $this->get_component_definitions(), array() );
		foreach ( is_array( $nodes ) ? $nodes : array() as $node ) {
			if ( $node['args']['id'] === $id ) {
				$record = $node['args'];
				return $this->panel->component_engine()->define( $record['type'], Definition::arguments( $record ) );
			}
		}
		return null;
	}
	public function field_notices(): array {
		$this->get_component_definitions();
		return $this->field_issues;
	}
}
