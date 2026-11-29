<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\Image;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

class ImageComponent extends BuiltinComponent {
	protected const TYPE     = 'image';
	protected const VALUE    = 'none';
	protected const SCHEMA   = array(
		'url'  => 'string',
		'alt'  => 'string',
		'size' => 'array',
	);
	protected const DEFAULTS = array( 'alt' => '' );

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
