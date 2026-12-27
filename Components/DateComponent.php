<?php
/**
 * Sheyda Panel Date Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components;

/** Visible Persian calendar dates and hidden Gregorian machine values. */
abstract class DateComponent extends BuiltinComponent {
	/**
	 * Handle Timestamp.
	 *
	 * @param string $value Value.
	 */
	private function timestamp( string $value ) {
		if ( ! preg_match( '/\A(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?\z/', $value, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ||
			( $parts[4] ?? 0 ) > 23 || ( $parts[5] ?? 0 ) > 59 || ( $parts[6] ?? 0 ) > 59 ) {
			return false;
		}
		return strtotime( $value . ' UTC' );
	}

	/**
	 * Resolve inclusive limits once per render or validation, using UTC calendar fields.
	 *
	 * @param array $args Component arguments.
	 * @return array Configured limits in seconds, or false for an invalid limit.
	 */
	private function bounds( array $args ): array {
		$bounds = array();
		foreach ( array( 'min_date', 'max_date' ) as $key ) {
			if ( ! isset( $args[ $key ] ) ) {
				continue;
			}
			$value = $args[ $key ];
			if ( ! is_numeric( $value ) ) {
				$bounds[ $key ] = is_string( $value ) ? $this->timestamp( $value ) : false;
				continue;
			}
			// Preserve existing millisecond limits while accepting PHP Unix seconds.
			$seconds = abs( (float) $value ) >= 100000000000 ? $value / 1000 : (float) $value;
			if ( ! is_finite( $seconds ) || $seconds < -62135596800 || $seconds >= 253402300800 ) {
				$bounds[ $key ] = false; // Outside Gregorian years 0001–9999.
				continue;
			}
			if ( empty( $args['time_picker'] ) ) {
				$seconds = floor( $seconds / DAY_IN_SECONDS ) * DAY_IN_SECONDS;
			}
			$bounds[ $key ] = (int) ( 'min_date' === $key ? ceil( $seconds ) : floor( $seconds ) );
		}
		return $bounds;
	}
	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( 'array' === static::VALUE ) {
			if ( ! is_array( $value ) || count( $value ) !== 2 || ! isset( $value['start'], $value['end'] ) || ! is_string( $value['start'] ) || ! is_string( $value['end'] ) ) {
				return $this->invalid();
			}
			return array(
				'start' => trim( $value['start'] ),
				'end'   => trim( $value['end'] ),
			);
		}
		return is_string( $value ) ? trim( $value ) : $this->invalid();
	}
	/**
	 * Validate a sanitized value. Return true when valid, otherwise WP_Error.
	 *
	 * @param mixed $value Sanitized value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		if ( $this->sanitize( $value, $args ) !== $value ) {
			return $this->invalid();
		}
		$bounds   = $this->bounds( $args );
		$previous = null;
		foreach ( (array) $value as $date ) {
			if ( '' === $date ) {
				continue;
			}
			$stamp = $this->timestamp( $date );
			if ( false === $stamp || ( null !== $previous && $previous > $stamp ) ) {
				return $this->invalid();
			}
			foreach ( $bounds as $key => $bound ) {
				if ( false === $bound || ( 'min_date' === $key ? $stamp < $bound : $stamp > $bound ) ) {
					return $this->invalid();
				}
			}
			$previous = $stamp;
		}
		return true;
	}
	/**
	 * Render the Component using the resolved common value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return string HTML markup.
	 */
	public function render( array $args, $value, array $context = array() ): string {
		$html   = array();
		$range  = 'date_range' === static::TYPE;
		$limits = array();
		foreach ( $this->bounds( $args ) as $key => $bound ) {
			if ( false !== $bound ) {
				$limits[ 'data-' . str_replace( '_', '-', $key ) ] = gmdate( 'Y-m-d\TH:i:s', $bound );
			}
		}
		foreach ( $range ? array( 'start', 'end' ) : array( '' ) as $end ) {
			$id        = $context['dom_id'] . ( 'end' === $end ? '-end' : '' );
			$name      = $context['html_name'] . ( $range ? '[' . $end . ']' : '' );
			$canonical = $range ? ( $value[ $end ] ?? '' ) : $value;
			$html[]    = '<span class="shp_datepicker-wrap"><input' . Html::attrs(
				$limits + array(
					'class'            => 'shp_datepicker-input',
					'aria-label'       => $args['label'] . ' ' . $end,
					'id'               => $id,
					'placeholder'      => $args[ $range ? $end . '_placeholder' : 'placeholder' ] ?? '',
					'aria-describedby' => $context['dom_id'] . '-error',
				)
			) . '><input' . Html::control(
				$args,
				$context,
				array(
					'type'  => 'hidden',
					'id'    => $id . '_alt',
					'name'  => $name,
					'value' => $canonical,
				)
			) . '><i class="shp_datepicker-icon sheyda-icon-calendar"></i></span>';
		}
		return implode( esc_html( $args['range_separator'] ?? ' – ' ), $html );
	}
}
