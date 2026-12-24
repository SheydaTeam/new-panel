<?php
/**
 * Sheyda Panel Projection.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\ImportExport;

use Sheyda\Panel\Condition\Path;
use Sheyda\Panel\Panel\Component\Definition;
use Sheyda\Panel\Panel\Component\Schema;
use Sheyda\Panel\Panel\Component\Submission;
use Sheyda\Panel\Panel\Panel;

/** Visit registered data by stable storage ID. Structural Components own their children's shape. */
final class Projection {
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Stores the Scope value.
	 *
	 * @var mixed
	 */
	private $scope;
	/**
	 * Stores the Ctx value.
	 *
	 * @var mixed
	 */
	private $ctx;
	/**
	 * Stores the Mode value.
	 *
	 * @var mixed
	 */
	private $mode;
	/**
	 * Stores the Converter value.
	 *
	 * @var mixed
	 */
	private $converter;
	/**
	 * Stores the Submission value.
	 *
	 * @var mixed
	 */
	private $submission;
	/**
	 * Stores the Report value.
	 *
	 * @var array
	 */
	public $report = array(
		'applied'     => array(),
		'skipped'     => array(),
		'warnings'    => array(),
		'errors'      => array(),
		'conversions' => array(),
	);

	/**
	 * Construct the instance.
	 *
	 * @param Panel             $panel Panel.
	 * @param Scope             $scope Scope.
	 * @param array             $ctx Ctx.
	 * @param string            $mode Mode.
	 * @param UrlConverter|null $converter Converter.
	 */
	public function __construct( Panel $panel, Scope $scope, array $ctx, string $mode, ?UrlConverter $converter = null ) {
		$this->panel      = $panel;
		$this->scope      = $scope;
		$this->ctx        = $ctx;
		$this->mode       = $mode;
		$this->converter  = $converter;
		$this->submission = new Submission( $panel->component_engine() );
	}

	/**
	 * Handle Skip.
	 *
	 * @param array  $ctx Ctx.
	 * @param array  $path Path.
	 * @param string $reason Reason.
	 */
	private function skip( array $ctx, array $path, string $reason ): void {
		$this->report['skipped'][] = array(
			'path'   => array_merge( array( $ctx['page_id'] ), $path ),
			'reason' => $reason,
		);
	}

	/**
	 * Handle Project.
	 *
	 * @param array $source Source.
	 * @param array $previous Previous.
	 * @throws \UnexpectedValueException When the operation fails.
	 */
	public function project( array $source, array $previous = array() ): array {
		$import = 'import' === $this->mode;
		$output = $import ? $previous : array();
		foreach ( $source as $id => $values ) {
			if ( $import && ! $this->panel->get_page( (string) $id ) ) {
				$this->skip( array( 'page_id' => (string) $id ), array(), __( 'Unknown destination Page.', 'sheyda-panel' ) );
			}
		}
		foreach ( $this->panel->get_pages() as $page ) {
			if ( 'custom' === $page->get_type() ) {
				$this->skip( array( 'page_id' => $page->get_id() ), array(), __( 'Client-owned Page.', 'sheyda-panel' ) );
			}
		}
		foreach ( $this->scope->pages() as $id => $page ) {
			if ( ! array_key_exists( $id, $source ) && 'defaults' !== $this->mode ) {
				continue;
			}
			$data = $source[ $id ] ?? array();
			if ( ! is_array( $data ) ) {
				throw new \UnexpectedValueException( 'Invalid Page structure.' );
			}
			$ctx = array(
				'page_id' => $page->get_id(),
				'mode'    => 'automatic',
			) + $this->ctx;
			if ( 'defaults' === $this->mode ) {
				$ctx['saved_rows'] = $data;
				$data              = array();
			}
			$toggles = $data['_page_parts'] ?? array();
			unset( $data['_page_parts'] );
			$next = $this->fields( $page->get_component_definitions(), $data, $output[ $id ] ?? array(), array(), $ctx );
			if ( ! is_array( $toggles ) ) {
				throw new \UnexpectedValueException( 'Invalid Page Part structure.' );
			}
			foreach ( $toggles as $part => $enabled ) {
				if ( ! $this->scope->toggle( $page->get_id(), (string) $part ) || 'defaults' === $this->mode ) {
					continue;
				}
				if ( ! $page->get_part( (string) $part ) || ! is_bool( $enabled ) ) {
					$this->skip( $ctx, array( '_page_parts', $part ), __( 'Unknown or invalid Page Part Toggle.', 'sheyda-panel' ) );
					continue;
				}
				if ( $import ) {
					$this->accepted( $ctx, array( '_page_parts', $part ), $enabled, $previous[ $id ]['_page_parts'][ $part ] ?? null, false );
				}
				$next['_page_parts'][ $part ] = $enabled;
			}
			if ( $next || array_key_exists( $id, $output ) ) {
				$output[ $id ] = $next;
			}
		}
		return $output;
	}

	/**
	 * Handle Accepted.
	 *
	 * @param array $ctx Ctx.
	 * @param array $path Path.
	 * @param mixed $value Value.
	 * @param mixed $previous Previous.
	 * @param bool  $sensitive Sensitive.
	 */
	private function accepted( array $ctx, array $path, $value, $previous, bool $sensitive ): void {
		$entry = array(
			'path'    => array_merge( array( $ctx['page_id'] ), $path ),
			'changed' => $previous !== $value,
		);
		if ( ! $sensitive ) {
			$entry['value'] = $value;
		}
		$this->report['applied'][] = $entry;
	}

	/**
	 * Handle Fields.
	 *
	 * @param array $defs Defs.
	 * @param array $data Data.
	 * @param array $previous Previous.
	 * @param array $prefix Prefix.
	 * @param array $ctx Ctx.
	 * @throws \UnexpectedValueException When the operation fails.
	 */
	private function fields( array $defs, array $data, array $previous, array $prefix, array $ctx ): array {
		$import   = 'import' === $this->mode;
		$defaults = 'defaults' === $this->mode;
		$out      = $import ? $previous : array();
		if ( $import ) {
			foreach ( array_diff_key( $data, array_column( $defs, null, 'id' ) ) as $key => $unused ) {
				$this->skip( $ctx, array_merge( $prefix, array( $key ) ), __( 'Component is missing on this installation.', 'sheyda-panel' ) );
			}
		}
		$engine = $this->panel->component_engine();
		foreach ( $defs as $field ) {
			$id    = $field['id'];
			$path  = array_merge( $prefix, array( $id ) );
			$part  = $ctx['part_id'] ?? ( $field['part_id'] ?? '' );
			$match = $this->scope->match( $ctx['page_id'], $part, $path );
			if ( ! $match || ( ! $defaults && ! array_key_exists( $id, $data ) ) ) {
				continue;
			}
			$type = $field['type'];
			try {
				$a = $engine->normalize( $type, Definition::arguments( $field ), $ctx['language'] );
				$c = $engine->component( $type );
			} catch ( \Sheyda\Panel\Core\Exceptions\RegistrationException $error ) {
				$this->skip( $ctx, $path, __( 'Component type is unavailable on this installation.', 'sheyda-panel' ) );
				continue;
			}
			$sensitive = ! empty( $ctx['sensitive'] ) || Schema::sensitive( $a );
			if ( 'none' === $c->get_value_type( $a ) || ! $a[ $import ? 'importable' : 'exportable' ] ) {
				if ( $import ) {
					$this->skip( $ctx, $path, __( 'Component does not accept imports.', 'sheyda-panel' ) );
				}
				continue;
			}
			$structural = in_array( $type, array( 'repeater', 'tab' ), true );
			if ( $defaults && ! array_key_exists( $id, $data ) && ! array_key_exists( 'default', $a ) && ! $structural ) {
				continue;
			}
			$value = array_key_exists( 'default', $a ) ? $a['default'] : array();
			if ( array_key_exists( $id, $data ) ) {
				$value = $data[ $id ];
			}
			$instance = array(
				'component_id'   => $id,
				'component_path' => $path,
				'part_id'        => $part,
				'sensitive'      => $sensitive,
			) + $ctx;
			$old      = $previous[ $id ] ?? null;
			if ( $import ) {
				$value = apply_filters( 'sheyda/panel/' . $this->panel->get_name() . '/import/adapt', $value, $a, $instance );
				if ( is_wp_error( $value ) ) {
					$this->skip( $ctx, $path, __( 'Import adapter rejected this value.', 'sheyda-panel' ) );
					continue;
				}
				if ( $this->converter && ! $structural && ! $sensitive ) {
					$converted = $this->converter->convert( $value );
					if ( $converted !== $value ) {
						$this->report['conversions'][] = array(
							'path' => array_merge( array( $ctx['page_id'] ), $path ),
							'from' => $value,
							'to'   => $converted,
						);
					}
					$value = $converted;
				}
				$value = $this->submission->accepted_value( $c, $value, $a, $instance );
				if ( is_wp_error( $value ) ) {
					$this->skip( $ctx, $path, __( 'Value is incompatible with the current Component schema.', 'sheyda-panel' ) );
					continue;
				}
			}
			$row_defaults = $defaults && 'repeater' === $type && ! array_key_exists( $id, $data ) && ! array_key_exists( 'default', $a );
			if ( $row_defaults ) {
				// Use saved row identities only. A defaults export must never copy saved values.
				$saved = Path::matches( $ctx['saved_rows'], $path )[0] ?? array();
				$value = array_fill_keys( array_keys( $saved ), array() );
			}
			if ( $structural && ! is_array( $value ) ) {
				throw new \UnexpectedValueException( 'Invalid structural Component value.' );
			}
			if ( 'tab' === $type ) {
				$children = array();
				foreach ( $a['tabs'] as $tab ) {
					$children = array_merge( $children, $tab['fields'] ?? array() );
				}
				$value = $this->fields( $children, $value, (array) $old, $path, $instance );
			} elseif ( 'repeater' === $type ) {
				$rows = $import && 1 === $match ? (array) $old : array();
				foreach ( $value as $uuid => $row ) {
					if ( ! is_array( $row ) ) {
						throw new \UnexpectedValueException( 'Invalid Repeater row.' );
					}
					if ( $defaults && is_int( $uuid ) ) {
						$uuid = wp_generate_uuid4();
					}
					$row_path = array_merge( $path, array( $uuid ) );
					if ( $this->scope->match( $ctx['page_id'], $part, $row_path ) ) {
						$rows[ $uuid ] = $this->fields( $a['fields'], $row, $old[ $uuid ] ?? array(), $row_path, Path::row( $instance, $path, $uuid ) );
					}
				}
				if ( $row_defaults && ! array_filter( $rows ) ) {
					continue;
				}
				$value = $rows;
			}
			if ( $defaults && 'tab' === $type && ! $value && ! array_key_exists( 'default', $a ) ) {
				continue;
			}
			if ( ! $import && $sensitive ) {
				$this->report['warnings'][] = __( 'Includes a protected field explicitly enabled for export.', 'sheyda-panel' );
			}
			if ( $import && ( ! $structural || ( 'repeater' === $type && 2 === $match ) ) ) {
				// A parent array may contain a protected descendant. Show row identities only.
				$this->accepted( $ctx, $path, $value, $old, $sensitive || $structural );
			}
			$out[ $id ] = $value;
		}
		return $out;
	}
}
