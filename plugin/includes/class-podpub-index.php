<?php
/**
 * Podcast Index "pubnotify": tells Podcast Index that a feed has changed so it reads it again soon.
 *
 * It only ever runs when the owner presses the button. The plugin may show a prompt (a notice with
 * the button) when the feed has changed since the last time Podcast Index was told, but it never
 * sends anything by itself. No key is needed. It does not add a new feed: a feed Podcast Index does
 * not know yet is added once at https://podcastindex.org/add.
 *
 * @package PodPublisher
 */

defined( 'ABSPATH' ) || exit;

class PodPub_Index {

	const ENDPOINT = 'https://api.podcastindex.org/api/1.0/hub/pubnotify';
	const META_SHA = '_podpub_pi_sha';  // Feed fingerprint at the last notification.
	const META_AT  = '_podpub_pi_time'; // When that was (Unix time).

	/**
	 * Should the podcast page prompt the owner to notify Podcast Index?
	 * Yes when a feed file has been written and it differs from the one last announced.
	 *
	 * @param int $podcast_id Record id.
	 * @return bool
	 */
	public static function needs_notice( $podcast_id ) {
		$sha = (string) get_post_meta( (int) $podcast_id, PodPub_Feeds::META_FEED_SHA, true );
		if ( '' === $sha ) {
			return false;
		}
		$t = PodPub_Feeds::feed_target( $podcast_id );
		if ( '' === $t['url'] ) {
			return false;
		}
		return $sha !== (string) get_post_meta( (int) $podcast_id, self::META_SHA, true );
	}

	/**
	 * Tell Podcast Index about the feed.
	 *
	 * @param int $podcast_id Record id.
	 * @return array|WP_Error { message: string }
	 */
	public static function notify( $podcast_id ) {
		$t = PodPub_Feeds::feed_target( $podcast_id );
		if ( '' === $t['url'] || 0 !== stripos( $t['url'], 'https://' ) ) {
			return new WP_Error( 'podpub_index', 'The feed has no public https address yet. Save the podcast details and set the public address in Settings first.' );
		}
		$sha = (string) get_post_meta( (int) $podcast_id, PodPub_Feeds::META_FEED_SHA, true );
		if ( '' === $sha ) {
			return new WP_Error( 'podpub_index', 'The feed file has not been written yet. Press Save and write feed first.' );
		}
		$r = wp_safe_remote_get( add_query_arg( 'url', rawurlencode( $t['url'] ), self::ENDPOINT ), array(
			'timeout'             => 15,
			'redirection'         => 0,
			'limit_response_size' => 65536,
			'user-agent'          => 'PodPublisher/' . ( defined( 'PODPUB_VERSION' ) ? PODPUB_VERSION : '0' ),
		) );
		if ( is_wp_error( $r ) ) {
			return new WP_Error( 'podpub_index', 'Podcast Index could not be reached: ' . $r->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'podpub_index', 'Podcast Index did not accept the notice (it answered ' . $code . ').' );
		}
		update_post_meta( (int) $podcast_id, self::META_SHA, $sha );
		update_post_meta( (int) $podcast_id, self::META_AT, time() );
		return array( 'message' => 'Podcast Index was told that the feed changed. It reads the feed again soon; that can take a few minutes. A feed it does not know yet is not added this way: add it once at podcastindex.org/add.' );
	}
}
