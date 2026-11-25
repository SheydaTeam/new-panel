<?php
namespace Sheyda\Panel\Documentation;

use Sheyda\Panel\Debug\DebugDiagnostics;
use Sheyda\Panel\Panel\Panel;

class DocumentationGenerator {

	public static function panel( Panel $panel ) {
		$data = DebugDiagnostics::panel( $panel );
		$output = "# " . $data['panel'] . "\n\n";
		foreach ( $data['sections'] as $section ) {
			$output .= "## " . $section['id'] . "\n";
			foreach ( $section['pages'] as $page ) {
				$output .= "- " . $page['type'] . " page: " . $page['id'] . "\n";
				foreach ( $page['components'] as $component ) {
					$output .= "  - Component: " . $component['id'] . " (" . ( isset( $component['args']['type'] ) ? $component['args']['type'] : 'unknown' ) . ")\n";
				}
			}
		}
		return $output;
	}
}
