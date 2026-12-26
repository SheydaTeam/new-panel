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
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Stores the Section value.
	 *
	 * @var mixed
	 */
	private $section;
	/**
	 * Stores the Args value.
	 *
	 * @var mixed
	 */
	private $args;
	/**
	 * Stores the Parts value.
	 *
	 * @var array
	 */
	private $parts = array();
	/**
	 * Stores the Fields value.
	 *
	 * @var array
	 */
	private $fields = array();
	/**
	 * Stores the Invalid parts value.
	 *
	 * @var array
	 */
	private $invalid_parts = array();
	/**
	 * Stores the Records value.
	 *
	 * @var mixed
	 */
	private $records;
	/**
	 * Stores the Field issues value.
	 *
	 * @var array
	 */
	private $field_issues = array();

	/**
	 * Construct the instance.
	 *
	 * @param Panel   $panel Panel.
	 * @param Section $section Section.
	 * @param array   $args Args.
	 */
	public function __construct( Panel $panel, Section $section, array $args ) {
		$this->panel   = $panel;
		$this->section = $section;
		$this->args    = $args + array( 'label' => $args['title'] );
	}
	/**
	 * Return the Id.
	 */
	public function get_id(): string {
		return $this->args['id'];
	}
	/**
	 * Return the Type.
	 */
	public function get_type(): string {
		return $this->args['type'];
	}
	/**
	 * Return the Title.
	 */
	public function get_title(): string {
		return $this->args['title'];
	}
	/**
	 * Return the Args.
	 */
	public function get_args(): array {
		return $this->args;
	}
	/**
	 * Return the Section.
	 */
	public function get_section(): Section {
		return $this->section;
	}
	/**
	 * Return the Parts.
	 */
	public function get_parts(): array {
		return $this->parts;
	}
	/**
	 * Return the Part.
	 *
	 * @param mixed $id Id.
	 */
	public function get_part( $id ) {
		return Identity::is_valid( $id ) ? ( $this->parts[ $id ] ?? null ) : null;
	}
	/**
	 * Handle Part settings.
	 */
	public function part_settings(): array {
		return array_map(
			static function ( $part ) {
				return $part->get_args();
			},
			$this->parts
		);
	}

	/**
	 * Handle Add part.
	 *
	 * @param array $args Args.
	 */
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
		$args += array( 'components' => array() );
		$components = $args['components'];
		unset( $args['components'] );
		if ( ! is_array( $components ) ) {
			return $this->panel->registration_error( __( 'Page Part components must be an array.', 'sheyda-panel' ), $this->get_id() );
		}
		foreach ( $components as $component ) {
			if ( ! is_array( $component ) || ! is_string( $component['type'] ?? null ) || '' === trim( $component['type'] ) || ! is_array( $component['args'] ?? array() ) ) {
				return $this->panel->registration_error( __( 'Each Page Part component requires a type and valid arguments.', 'sheyda-panel' ), $this->get_id() );
			}
		}
		$this->parts[ $id ] = new PagePart( $this, $args + array( 'default_enabled' => true ) );
		foreach ( $components as $component ) {
			$this->parts[ $id ]->add_component( $component['type'], Definition::arguments( $component ) );
		}
		return $this->parts[ $id ];
	}
	/**
	 * Handle Add component.
	 *
	 * @param string $type Type.
	 * @param array  $args Args.
	 */
	public function add_component( string $type, array $args ) {
		return $this->register_component( $type, $args, null );
	}
	/**
	 * Handle Register component.
	 *
	 * @param string        $type Type.
	 * @param array         $args Args.
	 * @param PagePart|null $part Part.
	 */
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

	/**
	 * Trees retain nested fields and part ownership. Ambiguous definitions are excluded.
	 */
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
	/**
	 * Return the Component definition.
	 *
	 * @param mixed $id Id.
	 */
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
	/**
	 * Handle Field notices.
	 */
	public function field_notices(): array {
		$this->get_component_definitions();
		return $this->field_issues;
	}
}
