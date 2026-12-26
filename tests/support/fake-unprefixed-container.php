<?php
/**
 * Stand-ins for another plugin's unprefixed copy of the container library.
 *
 * Their shape is wrong on purpose: weDocs code that reached one of these
 * instead of its own prefixed copy would fail at once.
 *
 * @package WeDocs
 */

namespace Psr\Container {
	interface ContainerInterface {
		public function not_the_real_interface();
	}
}

namespace League\Container {
	class Container {
		const FAKE = true;
	}
}
