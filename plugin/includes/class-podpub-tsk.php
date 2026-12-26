<?php
/**
 * Read value time splits from The Split Kit (TODO 64).
 *
 * The data is what https://api.thesplitkit.com/api/sk/getblocks?guid=<event> returns:
 * { status, blocks, settings }. It is not a documented public API. A saved copy of it
 * can be uploaded or pasted instead, so the import works when the site is offline.
 * Nothing is saved here: rows come back as the form holds them and go through the
 * normal checks in PodPub_P20::timesplits().
 *
 * @package PodPublisher
 */

defined( 'ABSPATH' ) || exit;

class PodPub_TSK {

	const API       = 'https://api.thesplitkit.com/api/sk/getblocks?guid=';
	const MAX_BYTES = 2097152;
	const UUID      = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';

	/**
	 * Is the text one event link or event GUID (and nothing else)?
	 *
	 * @param string   $text   Trimmed text.
	 * @param string[] $errors Added to for a link to another site.
	 * @return string|null The GUID; '' for a refused link; null when the text is something else.
	 */
	public static function link_guid( $text, &$errors ) {
		if ( preg_match( '/^' . self::UUID . '$/i', $text ) ) {
			return strtolower( $text );
		}
		if ( ! preg_match( '#^(?:https?://)?([a-z0-9.-]+\.[a-z]{2,})(?::\d+)?/\S*$#i', $text, $m ) || ! preg_match( '/' . self::UUID . '/i', $text, $g ) ) {
			return null;
		}
		if ( ! in_array( strtolower( $m[1] ), array( 'thesplitkit.com', 'www.thesplitkit.com', 'api.thesplitkit.com' ), true ) ) {
			$errors[] = 'Time splits import: only thesplitkit.com links can be fetched so far. For another site, upload a saved copy of its data.';
			return '';
		}
		return strtolower( $g[0] );
	}

	/** Fetch an event's data; null (with an error) when that fails. */
	public static function fetch( $guid, &$errors ) {
		$r = wp_safe_remote_get( self::API . rawurlencode( $guid ), array(
			'timeout'             => 15,
			'redirection'         => 0,
			'limit_response_size' => self::MAX_BYTES + 1,
			'headers'             => array( 'Accept' => 'application/json' ),
		) );
		$hint = ' You can upload a saved copy of the event data instead.';
		if ( is_wp_error( $r ) ) {
			$errors[] = 'Time splits import: The Split Kit could not be reached (' . $r->get_error_message() . ').' . $hint;
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		$body = (string) wp_remote_retrieve_body( $r );
		$data = strlen( $body ) <= self::MAX_BYTES ? json_decode( $body, true ) : null;
		if ( 200 !== $code || ! self::is_data( $data ) ) {
			$errors[] = 'Time splits import: The Split Kit did not send event data (answer ' . $code . ').' . $hint;
			return null;
		}
		return $data;
	}

	/** Does this decoded JSON look like an event's blocks? */
	public static function is_data( $d ) {
		return is_array( $d ) && isset( $d['blocks'] ) && is_array( $d['blocks'] );
	}

	/**
	 * Turn an event's blocks into time split rows.
	 *
	 * @param array    $data     Decoded event data.
	 * @param int      $offset   Seconds added to every start (may be negative).
	 * @param string[] $warnings What was left out (added to).
	 * @return array
	 */
	public static function rows( $data, $offset, &$warnings ) {
		$set     = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
		$mode    = isset( $set['broadcastMode'] ) ? $set['broadcastMode'] : '';
		$no_def  = in_array( $mode, array( 'podcast', 'edit', 'music' ), true ) && empty( $set['includeDefault'] );
		$rows    = array();
		$skipped = array();
		$ends    = array();
		// The first block is the event's default; it is never a split.
		foreach ( array_slice( array_values( $data['blocks'] ), 1 ) as $i => $b ) {
			if ( ! is_array( $b ) || ( $no_def && ! empty( $b['settings']['default'] ) ) ) {
				continue;
			}
			$name  = self::name( $b, $i + 1 );
			$guid  = isset( $b['feedGuid'] ) && is_string( $b['feedGuid'] ) ? $b['feedGuid'] : '';
			$own   = ! empty( $b['value']['destinations'] );
			if ( '' === $guid ) {
				if ( $own ) {
					$skipped[] = $name . ' (it has its own payment recipients, which PodPublisher cannot keep in a time split yet)';
				}
				continue; // No other feed and nobody to pay: only a chapter.
			}
			$start = isset( $b['startTime'] ) && is_numeric( $b['startTime'] ) ? (float) $b['startTime'] : null;
			$dur   = isset( $b['duration'] ) && is_numeric( $b['duration'] ) ? (int) round( (float) $b['duration'] ) : 0;
			$pct   = isset( $b['settings']['split'] ) && '' !== $b['settings']['split'] ? $b['settings']['split'] : 100;
			$item  = isset( $b['itemGuid'] ) && is_string( $b['itemGuid'] ) ? $b['itemGuid'] : '';
			$url   = isset( $b['feedUrl'] ) && is_string( $b['feedUrl'] ) ? $b['feedUrl'] : '';
			if ( null === $start || $start < 0 ) {
				$skipped[] = $name . ' (no start time)';
				continue;
			}
			$at = (int) round( $start ) + (int) $offset;
			if ( $dur < 1 ) {
				$skipped[] = $name . ' (no length)';
			} elseif ( $at < 0 ) {
				$skipped[] = $name . ' (the offset puts it before the start)';
			} elseif ( ! is_numeric( $pct ) || $pct < 0 || $pct > 100 ) {
				$skipped[] = $name . ' (its percentage is not between 0 and 100)';
			} elseif ( ! PodPub_P20::valid_uuid( $guid ) || mb_strlen( $item ) > 200 ) {
				$skipped[] = $name . ' (its feed or episode GUID is not usable)';
			} elseif ( count( $rows ) >= PodPub_P20::MAX_SPLITS ) {
				$skipped[] = $name . ' (over the limit of ' . PodPub_P20::MAX_SPLITS . ' time splits)';
			} else {
				if ( '' !== $url && ! PodPub_P20::valid_http( $url ) ) {
					$warnings[] = 'Time splits import: ' . $name . ': the other feed\'s address is not a usable https:// address, so it was not kept.';
					$url        = '';
				}
				$rows[] = array(
					'start'          => (string) $at,
					'duration'       => (string) $dur,
					'remote_start'   => '',
					'remote_percent' => (string) (int) round( $pct ),
					'feed_guid'      => $guid,
					'item_guid'      => $item,
					'feed_url'       => $url,
				);
				$ends[] = array( $at, $at + $dur, $name );
			}
		}
		sort( $ends );
		for ( $i = 1; $i < count( $ends ); $i++ ) {
			if ( $ends[ $i ][0] < $ends[ $i - 1 ][1] ) {
				$warnings[] = 'Time splits import: ' . $ends[ $i ][2] . ' starts before ' . $ends[ $i - 1 ][2] . ' ends. Both were kept; check the times.';
			}
		}
		if ( $skipped ) {
			$warnings[] = 'Time splits import: left out: ' . implode( '; ', $skipped ) . '.';
		}
		return $rows;
	}

	/** A short plain name for a block, for messages. */
	private static function name( $b, $n ) {
		$t = isset( $b['title'] ) && is_string( $b['title'] ) ? trim( preg_replace( '/[\x00-\x1F<>]+/', ' ', $b['title'] ) ) : '';
		return '' === $t ? 'block ' . $n : '"' . mb_substr( $t, 0, 80 ) . '"';
	}
}
