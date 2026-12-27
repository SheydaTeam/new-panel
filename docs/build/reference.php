<?php
/**
 * Output the runtime catalog for the offline reference generator.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Documentation;

use Sheyda\Panel as Framework;
use Sheyda\Panel\Components\Catalog;
use Sheyda\Panel\Panel\Component\Schema;

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
require dirname( __DIR__, 2 ) . '/Libs/vendor/autoload.php';
$catalog = array();
foreach ( Catalog::TYPES as $type_id => $class ) {
	$component           = new $class();
	$defaults            = $component->get_defaults();
	$catalog[ $type_id ] = array(
		'canonical' => $component->get_type(),
		'schema'    => (object) ( $component->get_schema() + Schema::COMMON ),
		'defaults'  => (object) $defaults,
		'value'     => $component->get_value_type( $defaults ),
	);
}
$catalog['select']['providers'] = Framework\Components\Select\Providers::BUILTINS;
// Link the actual PHP 7.4 declarations and their PHPDoc to the ownership and lifecycle guides.
$api = array();
foreach ( array(
	Framework\Core\Application::class,
	Framework\Core\Registry::class,
	Framework\Core\Hooks::class,
	Framework\Panel\PanelManager::class,
	Framework\Panel\Panel::class,
	Framework\Panel\Section\Section::class,
	Framework\Panel\Page\Page::class,
	Framework\Panel\PagePart\PagePart::class,
	Framework\Components\ComponentInterface::class,
	Framework\Panel\Component\ComponentEngine::class,
	Framework\Panel\Component\Definitions::class,
	Framework\Panel\Component\Definition::class,
	Framework\Condition\PhpEvaluator::class,
	Framework\Panel\Assets\AssetManager::class,
	Framework\Panel\Assets\CSSCompiler::class,
	Framework\Panel\ImportExport\Transfer::class,
	Framework\Form\FormEngine::class,
	Framework\Debug\Inspector::class,
) as $class ) {
	$reflection = new \ReflectionClass( $class );
	$lines      = file( $reflection->getFileName() );
	$methods    = array();
	foreach ( $reflection->getMethods( \ReflectionMethod::IS_PUBLIC ) as $method ) {
		$body                          = implode( '', array_slice( $lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1 ) );
		$signature                     = trim( substr( $body, 0, strcspn( $body, '{;' ) ) );
		$doc_comment                   = preg_replace( '~^/\*\*|\*/$|^\s*\* ?~m', '', (string) $method->getDocComment() );
		$methods[ $method->getName() ] = array(
			'signature' => $signature,
			'doc'       => trim( $doc_comment ),
		);
	}
	$api[ $class ] = $methods;
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Offline docs generator runs without WordPress.
echo json_encode(
	array(
		'catalog' => $catalog,
		'api'     => $api,
	),
	JSON_THROW_ON_ERROR
);
