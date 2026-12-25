<?php
/**
 * Puts a new service on the hooks of the class it takes over from.
 *
 * @package WeDocs
 */

/**
 * For the time both exist: the plugin hooks the old class only.
 */
trait WeDocs_Swap_Hooks {

	/**
	 * Take every callback of the old class off its hook and add the method of
	 * the same name of the new object, with the same priority and arguments.
	 *
	 * Looked up in the hooks and not through wedocs(): a test that started the
	 * plugin again leaves another object there. WordPress's test case brings
	 * the hooks back after each test.
	 *
	 * @param string $old_class Class name.
	 * @param object $service   New object.
	 *
	 * @return string[] The hooks, in the order they were added.
	 */
	protected function swap_hooks( $old_class, $service ) {
		$swapped = [];

		foreach ( $GLOBALS['wp_filter'] as $name => $hook ) {
			foreach ( $hook->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof $old_class ) {
						remove_filter( $name, $callback['function'], $priority );
						add_filter( $name, [ $service, $callback['function'][1] ], $priority, $callback['accepted_args'] );
						$swapped[] = "$name $priority";
					}
				}
			}
		}

		sort( $swapped );

		return $swapped;
	}
}
