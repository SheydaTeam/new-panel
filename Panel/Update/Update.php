<?php
/**
 * Resolve explicit migration transitions supplied by the Panel Update integration.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Update;

use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Panel\Panel;

/** The Client Update provider selects explicit transitions. File layout belongs to the Client. */
final class Update {
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Stores the Steps value.
	 *
	 * @var array
	 */
	private $steps = array();

	/**
	 * Construct the instance.
	 *
	 * @param Panel $panel Panel.
	 */
	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}

	/**
	 * Handle Add.
	 *
	 * @param int      $target Target.
	 * @param callable $callback Callback.
	 * @throws RegistrationException When the operation fails.
	 */
	public function add( int $target, callable $callback ): void {
		if ( $target < 1 || isset( $this->steps[ $target ] ) ) {
			throw new RegistrationException( 'Expected a unique positive migration target.' );
		}
		$this->steps[ $target ] = $callback;
	}

	/**
	 * Handle Transition.
	 *
	 * @param int $from From.
	 * @param int $to To.
	 */
	public function transition( int $from, int $to ) {
		$record = null;
		if ( $from + 1 === $to && isset( $this->steps[ $to ] ) ) {
			$record = array(
				'from'     => $from,
				'to'       => $to,
				'callback' => $this->steps[ $to ],
			);
		}
		$record = apply_filters( 'sheyda/panel/' . $this->panel->get_name() . '/update/transition', $record, $from, $to, $this->panel );
		if ( null === $record ) {
			return null;
		}
		if ( ( $record['from'] ?? null ) === $from && ( $record['to'] ?? null ) === $to ) {
			if ( isset( $record['file'] ) ) {
				$file = $record['file'];
				if ( is_string( $file ) && path_is_absolute( $file ) && ! wp_is_stream( $file ) && is_file( $file ) && is_readable( $file ) ) {
					$record['callback'] = require $file;
				} else {
					return false;
				}
			}
			if ( is_callable( $record['callback'] ?? null ) ) {
				return $record['callback'];
			}
		}
		return false;
	}
}
