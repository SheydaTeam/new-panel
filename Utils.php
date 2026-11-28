<?php
namespace Sheyda\Panel;

use MJ\Whitebox\Utils as WhiteboxUtils;

class Utils extends WhiteboxUtils {
	protected static bool $DEV_MODE = SHEYDA_DEV;
	protected static string $version = SHEYDA_VERSION;
}