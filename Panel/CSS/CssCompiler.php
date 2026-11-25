<?php
namespace Sheyda\Panel\Panel\CSS;

class CssCompiler {

	private $storage;

	public function __construct( CssAssetStorage $storage = null ) {
		$this->storage = $storage;
	}

	public function compile( array $rules ) {
		$aggregated = array();
		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) || ! isset( $rule['selector'], $rule['declarations'] ) ) {
				continue;
			}
			$selector = $this->normalize_selector( $rule['selector'] );
			if ( '' === $selector ) {
				continue;
			}
			$media = isset( $rule['media_query'] ) && '' !== $rule['media_query'] ? (string) $rule['media_query'] : '';
			$key = $media . "\n" . $selector;
			if ( ! isset( $aggregated[ $key ] ) ) {
				$aggregated[ $key ] = array(
					'selector' => $selector,
					'media_query' => $media,
					'declarations' => array(),
				);
			}
			foreach ( $rule['declarations'] as $property => $value ) {
				$property = $this->normalize_property( $property );
				if ( '' === $property || ! is_scalar( $value ) ) {
					continue;
				}
				$value = $this->normalize_value( (string) $value );
				if ( '' !== $value ) {
					$aggregated[ $key ]['declarations'][ $property ] = $value;
				}
			}
		}
		if ( empty( $aggregated ) ) {
			return '';
		}
		$media_groups = array();
		foreach ( $aggregated as $rule ) {
			$media = $rule['media_query'];
			if ( ! isset( $media_groups[ $media ] ) ) {
				$media_groups[ $media ] = array();
			}
			$media_groups[ $media ][] = $rule;
		}
		$output = '';
		foreach ( $media_groups as $media => $media_rules ) {
			$css = '';
			foreach ( $media_rules as $rule ) {
				$declarations = array();
				foreach ( $rule['declarations'] as $property => $value ) {
					$declarations[] = $property . ':' . $value;
				}
				if ( ! empty( $declarations ) ) {
					$css .= $rule['selector'] . '{' . implode( ';', $declarations ) . '}';
				}
			}
			if ( '' !== $media && '' !== $css ) {
				$output .= '@media ' . $media . '{' . $css . '}';
			} elseif ( '' !== $css ) {
				$output .= $css;
			}
		}
		return $output;
	}

	public function compile_component( $component, $value, array $args, array $context = array() ) {
		if ( null === $value || '' === $value || ( is_array( $value ) && empty( $value ) ) ) {
			if ( isset( $args['default'] ) ) {
				$value = $args['default'];
			} else {
				return array();
			}
		}
		if ( ! method_exists( $component, 'get_css_rules' ) ) {
			return array();
		}
		$base_rules = $component->get_css_rules( $value, $args, $context );
		if ( ! is_array( $base_rules ) ) {
			return array();
		}
		if ( isset( $args['css_callback'] ) && is_callable( $args['css_callback'] ) ) {
			$result = call_user_func( $args['css_callback'], $value, $args, $context, $base_rules );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			return is_array( $result ) ? $result : array();
		}
		return $base_rules;
	}

	private function normalize_selector( $selector ) {
		$selector = trim( (string) $selector );
		if ( '' === $selector || preg_match( '/[{};]/', $selector ) ) {
			return '';
		}
		return $selector;
	}

	private function normalize_property( $property ) {
		$property = strtolower( trim( (string) $property ) );
		return preg_match( '/^(?:--)?[a-zA-Z][a-zA-Z0-9-]*$/', $property ) ? $property : '';
	}

	private function normalize_value( $value ) {
		$value = trim( $value );
		if ( '' === $value || preg_match( '/[{};]/', $value ) ) {
			return '';
		}
		if ( preg_match( '/(?:url\s*\(\s*|@import)[\'"]?https?:/i', $value ) ) {
			return '';
		}
		return $value;
	}
}
