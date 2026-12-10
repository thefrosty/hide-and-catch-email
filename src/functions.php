<?php
/**
 * Public helper functions.
 *
 * @package HideAndCatchEmail
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'hace_is_unlocked' ) ) {
	/**
	 * Whether the current visitor can see a post's gated content.
	 *
	 * @param int $post_id Post ID.
	 */
	function hace_is_unlocked( int $post_id ): bool {
		$access = \HideAndCatchEmail\Plugin::instance()->access;

		return $access->can_bypass( $post_id ) || $access->is_unlocked( $post_id );
	}
}
