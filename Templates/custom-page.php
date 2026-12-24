<?php
/**
 * The Client supplies output-ready HTML.
 *
 * @package SheydaPanel
 */

defined( 'ABSPATH' ) || exit;
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Client custom Pages supply output-ready HTML.
echo $data['content'];
