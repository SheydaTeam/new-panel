<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Panel\Assets;

use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Condition\Path;
use Sheyda\Panel\Panel\Component\Definition;
use Sheyda\Panel\Panel\Component\Schema;
use Sheyda\Panel\Panel\Panel;

final class CSSCompiler {
	private $panel;
	private $files;

	public function __construct( Panel $panel ) {
		$this->panel = $panel;
		$this->files = new AssetStorage( $panel );
	}

	public static function effective_value( $value, array $args ) {
		$empty = array( null, '', array() );
		if ( in_array( $value, $empty, true ) ) {
			$value = $args['default'] ?? null;
		}
		return in_array( $value, $empty, true ) ? null : $value;
	}
	public function compile( array $settings, array $ctx ) {
		$rules = $this->collect_rules( $this->panel->automatic_pages(), $settings, $ctx );
		return is_wp_error( $rules ) ? $rules : $rules->stylesheet();
	}

	/** Inspect generated declaration structure for one Automatic Page using caller-supplied values. */
	public function inspect_page( string $page_id, array $values, array $ctx ) {
		$pages = $this->panel->automatic_pages();
		if ( ! isset( $pages[ $page_id ] ) ) {
			return new \WP_Error( 'invalid_css_page', __( 'Choose an Automatic Page.', 'sheyda-panel' ) );
		}
		$rules = $this->collect_rules( array( $page_id => $pages[ $page_id ] ), array( $page_id => $values ), $ctx );
		return is_wp_error( $rules ) ? $rules : $rules->describe();
	}

	private function collect_rules( array $pages, array $settings, array $ctx ) {
		$rules         = new CSSRules();
		$engine        = $this->panel->component_engine();
		$ctx['locale'] = $ctx['language'];
		try {
			foreach ( $pages as $id => $page ) {
				$defs  = $page->get_component_definitions();
				$nodes = DependencyAnalyzer::nodes( $defs );
				if ( is_wp_error( $nodes ) ) {
					return $nodes;
				}
				$values = $engine->effective_values( $defs, $settings[ $id ] ?? array(), $ctx );
				foreach ( $nodes as $node ) {
					$record = $node['args'];
					if ( empty( $record['selector'] ) && empty( $record['css'] ) && empty( $record['css_callback'] ) ) {
						continue;
					}
					$a         = $engine->normalize( $record['type'], Definition::arguments( $record ), $ctx['locale'] );
					$component = $engine->component( $record['type'] );
					if ( Schema::sensitive( $a ) || 'none' === $component->get_value_type( $a ) ) {
						continue;
					}
					foreach ( DependencyAnalyzer::instances( $node['path'], $values, array( 'page_id' => $page->get_id() ) + $ctx ) as $instance ) {
						$v = self::effective_value( Path::matches( $values, $instance['component_path'] )[0] ?? null, $a );
						if ( null === $v ) {
							continue;
						}
						$rules->add( $this->instance_rules( $component, $v, $a, $instance ) );
					}
				}
			}
			return $rules;
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'css_compile_failed', __( 'CSS generation failed. Check the Component mapping or rule callback.', 'sheyda-panel' ) );
		}
	}

	private function instance_rules( $component, $value, array $args, array $ctx ): array {
		$level = ob_get_level();
		ob_start();
		try {
			$rules = $component->get_css_rules( $value, $args, $ctx );
			if ( isset( $args['css_callback'] ) ) {
				$rules = $args['css_callback']( $value, $args, $ctx, $rules );
			}
			if ( ! is_array( $rules ) || ob_get_level() !== $level + 1 || '' !== ob_get_contents() ) {
				throw new \UnexpectedValueException( 'CSS callbacks must return a rule list.' );
			}
			return $rules;
		} finally {
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
		}
	}
	private function diagnostic_key( string $language ): string {
		return 'sheyda_css_error_' . md5( $this->panel->get_name() . '/' . $language );
	}
	public function diagnostic( string $language ) {
		return get_transient( $this->diagnostic_key( $language ) );
	}
	/** Called by OptionStorage after a commit, while the same site writer lock is held. */
	public function publish( array $settings, array $context ) {
		$output = $this->compile( $settings, $context );
		$key    = $this->diagnostic_key( $context['language'] );
		if ( ! is_wp_error( $output ) ) {
			try {
				$this->files->store( $output, $context['language'] );
				delete_transient( $key );
				return true;
			} catch ( \Throwable $error ) {
				$output = new \WP_Error( 'css_write_failed', __( 'CSS publishing failed. Check the Panel CSS path and uploads permissions.', 'sheyda-panel' ) );
			}
		}
		set_transient( $key, $output->get_error_message(), DAY_IN_SECONDS );
		return $output;
	}
	public function regenerate() {
		$s   = $this->panel->storage();
		$ctx = $s->context();
		return $s->locked(
			function () use ( $s, $ctx ) {
				$state = $s->prepare( $s->raw_snapshot( $ctx['language'] ), $ctx );
				return is_wp_error( $state ) ? $state : $this->publish( $state['values'], $ctx );
			}
		);
	}
	public function current( ?string $language = null ): ?array {
		$language = $language ?? $this->panel->storage()->languages()['current'];
		try {
			return $this->files->current( $language );
		} catch ( \RuntimeException $error ) {
			set_transient( $this->diagnostic_key( $language ), __( 'The generated CSS location is unavailable. Check the site uploads directory.', 'sheyda-panel' ), DAY_IN_SECONDS );
			return null;
		}
	}
	public function enqueue(): void {
		$file = $this->current();
		if ( $file ) {
			wp_enqueue_style( 'sheyda-panel-generated-' . $this->panel->get_name(), $file['url'], array(), $file['hash'] );
		}
	}
	public function cleanup() {
		return $this->panel->storage()->locked(
			function () {
				try {
					$this->files->cleanup();
				} catch ( \RuntimeException $error ) {
					return new \WP_Error( 'css_cleanup_failed', __( 'Could not clean up the generated CSS files. Check uploads permissions and retry.', 'sheyda-panel' ) );
				}
				return true;
			}
		);
	}
}
