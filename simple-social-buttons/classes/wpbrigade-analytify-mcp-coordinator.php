<?php
/**
 * Analytify MCP notice coordinator, shared by the WPBrigade plugins.
 *
 * Every WPBrigade plugin that promotes Analytify MCP ships this same file. Only one
 * notice is shown per user, whatever the number of these plugins active on the site:
 *
 * - Each active plugin registers itself on the 'wpbrigade_analytify_mcp_notice_candidates'
 *   filter with a priority and the user meta key of its dismissal.
 * - The owner is the candidate with the lowest priority; only the owner shows the notice.
 * - The notice is over for a user as soon as one of the known dismissal keys is set, so a
 *   dismissal in the owner plugin hides it in all of them. Only that one key is stored.
 *   The known keys are also checked directly, so a dismissal still counts while the plugin
 *   that stored it is deactivated.
 *
 * Keep this file identical in every plugin: whichever copy loads first defines the function.
 *
 * @package WPBrigade
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wpbrigade_analytify_mcp_notice_owner' ) ) {

	/**
	 * Slug of the plugin that shows the Analytify MCP notice to the current user.
	 *
	 * @return string Candidate slug, or '' when no plugin should show it (no candidate,
	 *                no logged-in user, or the user dismissed it in any plugin).
	 */
	function wpbrigade_analytify_mcp_notice_owner() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Shared WPBrigade prefix.
		static $owners = array();

		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return '';
		}

		if ( isset( $owners[ $user_id ] ) ) {
			return $owners[ $user_id ];
		}

		/**
		 * Plugins that can show the Analytify MCP notice.
		 *
		 * @param array<string, array{priority: int, dismiss_meta: string}> $candidates Keyed by plugin slug.
		 */
		$candidates = apply_filters( 'wpbrigade_analytify_mcp_notice_candidates', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Shared WPBrigade hook.

		// Dismissal keys of all the plugins, active or not.
		$meta_keys = array(
			'wp_analytify_mcp_notice_dismissed',
			'loginpress_mcp_notice_dismissed',
			'wpheaderandfooter_mcp_notice_dismissed',
			'ssb_mcp_notice_dismissed',
			'rpt_mcp_notice_dismissed',
			'logincust_mcp_notice_dismissed',
			'ucmm_mcp_notice_dismissed',
		);

		$owner          = '';
		$owner_priority = null;

		foreach ( (array) $candidates as $slug => $candidate ) {
			if ( ! is_array( $candidate ) ) {
				continue;
			}

			if ( ! empty( $candidate['dismiss_meta'] ) ) {
				$meta_keys[] = (string) $candidate['dismiss_meta'];
			}

			$priority = isset( $candidate['priority'] ) ? (int) $candidate['priority'] : 100;

			// Lowest priority wins; equal priorities fall back to the slug, so every copy picks the same owner.
			if ( null === $owner_priority || $priority < $owner_priority || ( $priority === $owner_priority && strcmp( (string) $slug, $owner ) < 0 ) ) {
				$owner          = (string) $slug;
				$owner_priority = $priority;
			}
		}

		foreach ( array_unique( $meta_keys ) as $meta_key ) {
			if ( get_user_meta( $user_id, $meta_key, true ) ) {
				$owner = '';
				break;
			}
		}

		$owners[ $user_id ] = $owner;

		return $owner;
	}
}

if ( ! function_exists( 'wpbrigade_analytify_mcp_notice_skip_page' ) ) {

	/**
	 * Whether the open admin page must never show the Analytify MCP notice: the WPBrigade
	 * plugins' opt-in pages and the LoginPress welcome (Upgrade to Pro) page.
	 *
	 * @return bool
	 */
	function wpbrigade_analytify_mcp_notice_skip_page() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Shared WPBrigade prefix.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which admin page is open.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return in_array(
			$page,
			array(
				'analytify-optin',
				'loginpress-optin',
				'loginpress-welcome',
				'ssb-optin',
				'rpt-optin',
				'ucmm-optin',
				'wpheadersandfooters-optin',
			),
			true
		);
	}
}
