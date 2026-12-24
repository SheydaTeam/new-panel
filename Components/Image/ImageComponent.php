<?php
/**
 * Sheyda Panel Image Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Image;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Render a display image with an accessible text alternative. */
class ImageComponent extends BuiltinComponent {
	protected const TYPE     = 'image';
	protected const VALUE    = 'none';
	protected const SCHEMA   = array(
		'url'  => 'string',
		'alt'  => 'string',
		'size' => 'array',
	);
	protected const DEFAULTS = array( 'alt' => '' );

	/**
	 * Render the Component using the resolved common value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return string HTML markup.
	 */
	public function render( array $args, $value, array $context = array() ): string {
		return '<img' . Html::attrs(
			array(
				'src'    => esc_url_raw( $args['url'] ?? '' ),
				'alt'    => $args['alt'],
				'id'     => $context['dom_id'],
				'width'  => $args['size']['width'] ?? null,
				'height' => $args['size']['height'] ?? null,
			) + Html::custom( $args['custom_attrs'] ?? array() )
		) . '>';
	}
}
