<?php
/**
 * Report invalid framework registration arguments.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Core\Exceptions;

/** A programmer-supplied configuration or registry operation is invalid. */
class RegistrationException extends \InvalidArgumentException {}
