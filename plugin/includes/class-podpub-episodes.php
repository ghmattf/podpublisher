<?php
/**
 * Episodes of a podcast. Each episode is a record of a private post type (child
 * of its podcast's record) and has its own folder inside the podcast folder,
 * holding its audio file as {folder}/{folder}.{ext}.
 *
 * @package PodPublisher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PodPub_Episodes {

	const POST_TYPE       = 'podpub_episode';
	const META            = '_podpub_ep';
	const META_PENDING    = '_podpub_pending';
	const MAX_DESCRIPTION = 4000;
	/** Longest short description, in characters. */
	const MAX_SHORT       = 280;
	const MAX_AUTO        = 200; // Length of a description made from the show notes.
	const MAX_SHOW_NOTES  = 50000;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'        => 'Episodes',
				'public'       => false,
				'show_ui'      => false,
				'show_in_rest' => false,
				'rewrite'      => false,
				'query_var'    => false,
				'supports'     => array( 'title' ),
			)
		);
	}

	/**
	 * Audio types accepted: extension => MIME type for the feed's enclosure.
	 *
	 * @return array
	 */
	public static function audio_types() {
		return array(
			'mp3'  => 'audio/mpeg',
			'm4a'  => 'audio/mp4',
			'ogg'  => 'audio/ogg',
			'opus' => 'audio/opus',
			'wav'  => 'audio/wav',
			'flac' => 'audio/flac',
		);
	}

	/**
	 * @return array
	 */
	public static function defaults() {
		return array_merge( array(
			'description' => '',
			'desc_source' => 'own', // notes = made from the show notes when the feed is written; own = typed by the owner. (Stored episodes without it keep their own.)
			'show_notes'  => '',
			'status'      => 'draft', // draft | published.
			'published'   => 0,       // Unix time shown as the episode's date.
			'season'      => 0,
			'episode'     => 0,
			'type'        => 'full',  // full | trailer | bonus.
			'duration'    => 0,       // Seconds.
			'audio_source' => '',     // upload | folder | external ('' = no audio yet).
			'audio'       => '',      // File name inside the episode folder (upload or folder).
			'external_url' => '',     // https address when the audio is hosted elsewhere.
			'audio_type'  => '',
			'audio_size'  => 0,
			'guid'        => '',      // Made once, never changes.
			'explicit'    => '',      // '' = same as the podcast, yes, no.
			'keywords'    => '',
			'image'       => '',      // Episode picture inside the episode folder (image.jpg / .png / .gif).
			'image_w'     => 0,
			'image_sizes' => array(),
		), PodPub_P20::defaults( true ) );
	}

	/**
	 * Episodes of a podcast, newest first.
	 *
	 * @param int $podcast_id Podcast record id.
	 * @return WP_Post[]
	 */
	public static function all( $podcast_id ) {
		$posts = get_posts(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'post_parent' => (int) $podcast_id,
				'numberposts' => -1,
			)
		);
		usort(
			$posts,
			function ( $a, $b ) {
				return self::details( $b->ID )['published'] <=> self::details( $a->ID )['published'];
			}
		);
		return $posts;
	}

	/**
	 * One episode of this podcast, or null (an episode of another podcast is not returned).
	 *
	 * @param int $id         Episode record id.
	 * @param int $podcast_id Podcast record id.
	 * @return WP_Post|null
	 */
	public static function get( $id, $podcast_id ) {
		$post = get_post( (int) $id );
		if ( $post && self::POST_TYPE === $post->post_type && 'publish' === $post->post_status && (int) $post->post_parent === (int) $podcast_id ) {
			return $post;
		}
		return null;
	}

	public static function details( $id ) {
		$saved = get_post_meta( (int) $id, self::META, true );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	public static function dir_name( $id ) {
		return (string) get_post_meta( (int) $id, '_podpub_dir', true );
	}

	/**
	 * Parse a duration: seconds ("754"), m:ss or h:mm:ss. Empty is 0.
	 *
	 * @param string $text Text.
	 * @return int|null Seconds, or null when it is not a duration.
	 */
	public static function parse_duration( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return 0;
		}
		if ( ! preg_match( '/^\d{1,6}(:[0-5]?\d){0,2}$/', $text ) ) {
			return null;
		}
		$parts = array_map( 'intval', explode( ':', $text ) );
		$s     = 0;
		foreach ( $parts as $p ) {
			$s = $s * 60 + $p;
		}
		return $s;
	}

	public static function format_duration( $seconds ) {
		$seconds = (int) $seconds;
		return sprintf( '%d:%02d:%02d', intdiv( $seconds, 3600 ), intdiv( $seconds % 3600, 60 ), $seconds % 60 );
	}

	/**
	 * Parse the date field (Y-m-d\TH:i, in the site's time zone) to Unix time.
	 *
	 * @param string $text Text.
	 * @return int|null
	 */
	public static function parse_date( $text ) {
		$d = DateTime::createFromFormat( 'Y-m-d\TH:i', trim( (string) $text ), wp_timezone() );
		$e = DateTime::getLastErrors();
		if ( ! $d || ( $e && ( $e['warning_count'] || $e['error_count'] ) ) ) {
			return null;
		}
		return $d->getTimestamp();
	}

	public static function format_date( $ts ) {
		$d = new DateTime( '@' . (int) $ts );
		$d->setTimezone( wp_timezone() );
		return $d->format( 'Y-m-d\TH:i' );
	}

	/**
	 * Show notes: a small set of formatting tags only, no scripts or styles.
	 *
	 * @param string $html Raw HTML.
	 * @return string
	 */
	public static function clean_show_notes( $html ) {
		$allowed = array(
			'a' => array( 'href' => true, 'title' => true ), 'b' => array(), 'strong' => array(), 'i' => array(), 'em' => array(), 'u' => array(), 's' => array(), 'del' => array(),
			'sub' => array(), 'sup' => array(), 'code' => array(), 'pre' => array(), 'br' => array(), 'hr' => array(), 'p' => array(),
			'ul' => array(), 'ol' => array(), 'li' => array(), 'h2' => array(), 'h3' => array(), 'h4' => array(), 'h5' => array(), 'blockquote' => array(),
			'img' => array( 'src' => true, 'alt' => true, 'title' => true, 'width' => true, 'height' => true ),
		);
		$html = wp_kses( (string) $html, $allowed, array( 'http', 'https', 'mailto' ) );
		return trim( PodPub_Details::xml_clean( $html ) );
	}

	/**
	 * Clean and check the episode form. Nothing is saved here.
	 *
	 * @param array $in      Form values (unslashed).
	 * @param array $current Saved details (audio fields are kept from here).
	 * @param bool  $has_audio_after Whether the episode will have an audio file once saved (existing or just uploaded).
	 * @return array { data: array, title: string, errors: string[] }
	 */
	public static function sanitize( $in, $current, $has_audio_after, $require_explicit = true ) {
		$in     = is_array( $in ) ? $in : array();
		$errors = array();
		$get    = function ( $k ) use ( $in ) {
			return isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? (string) $in[ $k ] : '';
		};
		$data = $current;

		$title = mb_substr( trim( PodPub_Details::xml_clean( sanitize_text_field( $get( 'title' ) ) ) ), 0, 255 );
		if ( '' === $title ) {
			$errors[] = 'Please enter a title for the episode.';
		}
		$notes = self::clean_show_notes( $get( 'show_notes' ) );
		$desc  = trim( PodPub_Details::xml_clean( sanitize_textarea_field( $get( 'description' ) ) ) );
		$src   = in_array( $get( 'desc_source' ), array( 'notes', 'own' ), true ) ? $get( 'desc_source' ) : ( isset( $current['desc_source'] ) ? $current['desc_source'] : 'own' );
		if ( 'notes' === $src ) {
			if ( '' !== $notes ) {
				$desc = self::short_text( self::notes_text( $notes ), self::MAX_AUTO ); // Made from the show notes.
			} elseif ( '' === $desc ) {
				$desc = isset( $current['description'] ) ? (string) $current['description'] : '';
			}
			if ( '' === $desc ) {
				$errors[] = 'Please add show notes to make the short description from, or choose Compose my own and type it.';
			}
		} elseif ( '' === $desc ) {
			$errors[] = 'Please enter a short episode description.';
		}
		$data['desc_source'] = $src;
		if ( '' !== $desc && mb_strlen( $desc ) > self::MAX_DESCRIPTION ) {
			$errors[] = 'The description is too long (the limit is ' . self::MAX_DESCRIPTION . ' characters).';
		}
		$data['description'] = $desc;

		if ( mb_strlen( $notes ) > self::MAX_SHOW_NOTES ) {
			$errors[] = 'The show notes are too long (the limit is ' . self::MAX_SHOW_NOTES . ' characters).';
		}
		$data['show_notes'] = $notes;

		$ts = self::parse_date( $get( 'published' ) );
		if ( null === $ts ) {
			$errors[] = 'Please enter the date and time as year-month-day and hour:minute.';
		} else {
			$data['published'] = $ts;
		}

		foreach ( array( 'season' => 'season number', 'episode' => 'episode number' ) as $k => $label ) {
			$v = trim( $get( $k ) );
			if ( '' === $v ) {
				$data[ $k ] = 0;
			} elseif ( ! preg_match( '/^\d{1,5}$/', $v ) || (int) $v < 1 ) {
				$errors[]   = 'The ' . $label . ' must be a whole number from 1, or empty.';
			} else {
				$data[ $k ] = (int) $v;
			}
		}
		$type         = $get( 'type' );
		$data['type'] = in_array( $type, array( 'full', 'trailer', 'bonus' ), true ) ? $type : 'full';

		$dur = self::parse_duration( $get( 'duration' ) );
		if ( null === $dur ) {
			$errors[] = 'The duration must be seconds, minutes:seconds or hours:minutes:seconds.';
		} else {
			$data['duration'] = $dur;
		}

		$explicit = strtolower( $get( 'explicit' ) );
		if ( '' === $explicit && ! $require_explicit ) {
			$explicit = ''; // An adopted feed item with no explicit tag stays as it was.
		} elseif ( ! in_array( $explicit, array( 'yes', 'no' ), true ) ) {
			$errors[]  = 'Choose yes or no for whether this episode is explicit.';
			$explicit = '';
		}
		$data['explicit'] = $explicit;
		$data['keywords'] = mb_substr( trim( PodPub_Details::xml_clean( sanitize_text_field( $get( 'keywords' ) ) ) ), 0, 255 );

		$data['status'] = 'published' === $get( 'status' ) ? 'published' : 'draft';
		if ( 'published' === $data['status'] && ! $has_audio_after ) {
			$errors[] = 'Add the audio before saving the episode, or use Save as draft.';
		}
		$data = PodPub_P20::sanitize_item( $in, $data, $errors );
		return array( 'data' => $data, 'title' => $title, 'errors' => $errors );
	}

	/**
	 * Check an uploaded audio file by its name and its first bytes (not what the
	 * browser says it is).
	 *
	 * @param string $path          Path of the uploaded file.
	 * @param string $original_name The name it was uploaded with (only its extension is used).
	 * @return array|WP_Error { ext, type, size }
	 */
	public static function inspect_audio( $path, $original_name ) {
		if ( ! is_file( $path ) ) {
			return new WP_Error( 'podpub_audio', 'The audio file was not received.' );
		}
		$ext   = strtolower( pathinfo( (string) $original_name, PATHINFO_EXTENSION ) );
		$types = self::audio_types();
		if ( ! isset( $types[ $ext ] ) ) {
			return new WP_Error( 'podpub_audio', 'The audio file must be one of: ' . implode( ', ', array_keys( $types ) ) . '.' );
		}
		$size = filesize( $path );
		if ( ! $size ) {
			return new WP_Error( 'podpub_audio', 'The audio file is empty.' );
		}
		$h  = (string) file_get_contents( $path, false, null, 0, 16 );
		$ok = false;
		switch ( $ext ) {
			case 'mp3':
				$ok = 'ID3' === substr( $h, 0, 3 ) || ( strlen( $h ) > 1 && "\xFF" === $h[0] && ( ord( $h[1] ) & 0xE0 ) === 0xE0 );
				break;
			case 'm4a':
				$ok = 'ftyp' === substr( $h, 4, 4 );
				break;
			case 'ogg':
			case 'opus':
				$ok = 'OggS' === substr( $h, 0, 4 );
				break;
			case 'wav':
				$ok = 'RIFF' === substr( $h, 0, 4 ) && 'WAVE' === substr( $h, 8, 4 );
				break;
			case 'flac':
				$ok = 'fLaC' === substr( $h, 0, 4 );
				break;
		}
		if ( ! $ok ) {
			return new WP_Error( 'podpub_audio', 'The file does not look like a real .' . $ext . ' audio file.' );
		}
		return array( 'ext' => $ext, 'type' => $types[ $ext ], 'size' => (int) $size );
	}

	/**
	 * Put the audio in the episode folder as {folder}/{folder}.{ext}; audio of
	 * another type is removed.
	 *
	 * @param string $tmp        Checked file.
	 * @param string $folder     Full path of the episode folder.
	 * @param string $folder_name Episode folder name.
	 * @param string $ext        Extension from inspect_audio.
	 * @return string|WP_Error File name.
	 */
	public static function store_audio( $tmp, $folder, $folder_name, $ext ) {
		if ( ! isset( self::audio_types()[ $ext ] ) || ! is_dir( $folder ) ) {
			return new WP_Error( 'podpub_audio', 'The audio could not be saved.' );
		}
		$name  = $folder_name . '.' . $ext;
		$stage = $folder . '/.audio_upload_' . getmypid();
		if ( ! @copy( $tmp, $stage ) ) {
			return new WP_Error( 'podpub_audio', 'The audio could not be saved. Check that the folder is writable.' );
		}
		if ( ! @rename( $stage, $folder . '/' . $name ) ) {
			@unlink( $stage );
			return new WP_Error( 'podpub_audio', 'The audio could not be saved.' );
		}
		foreach ( array_keys( self::audio_types() ) as $other ) {
			if ( $other !== $ext && is_file( $folder . '/' . $folder_name . '.' . $other ) ) {
				@unlink( $folder . '/' . $folder_name . '.' . $other );
			}
		}
		return $name;
	}


	/**
	 * Does this episode have audio (a file here or an address elsewhere)?
	 *
	 * @param array $d Episode details.
	 * @return bool
	 */
	public static function has_audio( $d ) {
		return '' !== $d['audio'] || '' !== $d['external_url'];
	}

	/**
	 * Audio files in an episode's folder (for picking after copying them in by FTP).
	 *
	 * @param int $podcast_id Podcast record id.
	 * @param int $id         Episode record id.
	 * @return string[] File names.
	 */
	public static function list_folder_audio( $podcast_id, $id ) {
		$ep_dir = self::dir_name( $id );
		$pdir   = PodPub_Feeds::root_path( $podcast_id );
		$dir    = $pdir . '/' . $ep_dir;
		$out    = array();
		if ( '' === $ep_dir || '' === $pdir || ! is_dir( $dir ) ) {
			return $out;
		}
		foreach ( scandir( $dir ) as $f ) {
			if ( '.' === $f[0] || is_link( $dir . '/' . $f ) || ! is_file( $dir . '/' . $f ) ) {
				continue;
			}
			if ( isset( self::audio_types()[ strtolower( pathinfo( $f, PATHINFO_EXTENSION ) ) ] ) ) {
				$out[] = $f;
			}
		}
		sort( $out );
		return $out;
	}

	/**
	 * Transcript files that can be uploaded or picked: extension => type.
	 *
	 * @return array
	 */
	public static function transcript_exts() {
		return array(
			'txt'  => 'text/plain',
			'html' => 'text/html',
			'vtt'  => 'text/vtt',
			'srt'  => 'application/x-subrip',
			'json' => 'application/json',
		);
	}

	/**
	 * Transcript files already in an episode folder (a name with spaces or special characters is renamed to a safe one when picked).
	 *
	 * @return string[]
	 */
	public static function list_folder_transcripts( $podcast_id, $id ) {
		$ep_dir = self::dir_name( $id );
		$pdir   = PodPub_Feeds::root_path( $podcast_id );
		$dir    = $pdir . '/' . $ep_dir;
		$out    = array();
		if ( '' === $ep_dir || '' === $pdir || ! is_dir( $dir ) ) {
			return $out;
		}
		foreach ( scandir( $dir ) as $f ) {
			if ( '.' === $f[0] || 'chapters.json' === $f || 'index.html' === $f || is_link( $dir . '/' . $f ) || ! is_file( $dir . '/' . $f ) ) {
				continue;
			}
			if ( isset( self::transcript_exts()[ strtolower( pathinfo( $f, PATHINFO_EXTENSION ) ) ] ) ) {
				$out[] = $f;
			}
		}
		sort( $out );
		return $out;
	}

	/**
	 * Check an uploaded transcript file (by its extension and size, up to 5 MB).
	 *
	 * @return array|WP_Error { ext, type }
	 */
	public static function inspect_transcript( $path, $original_name ) {
		$ext = strtolower( pathinfo( (string) $original_name, PATHINFO_EXTENSION ) );
		if ( ! isset( self::transcript_exts()[ $ext ] ) ) {
			return new WP_Error( 'podpub_transcript', 'The transcript must be one of: ' . implode( ', ', array_keys( self::transcript_exts() ) ) . '.' );
		}
		if ( ! is_file( $path ) || ! filesize( $path ) ) {
			return new WP_Error( 'podpub_transcript', 'The transcript file is empty or was not received.' );
		}
		if ( filesize( $path ) > 5242880 ) {
			return new WP_Error( 'podpub_transcript', 'The transcript is too large (the limit is 5 MB).' );
		}
		if ( 'html' === $ext && ! self::clean_html_file( $path ) ) {
			return new WP_Error( 'podpub_transcript', 'The HTML transcript has no readable text once scripts and unsafe parts are removed.' );
		}
		return array( 'ext' => $ext, 'type' => self::transcript_exts()[ $ext ] );
	}

	/**
	 * Clean an HTML transcript file in place: only plain text formatting, headings, lists, time tags and
	 * http, https and mailto links stay. Scripts, styles, forms, event attributes and the like are removed.
	 *
	 * @param string $path File to clean.
	 * @return bool False when the file could not be read or written, or nothing is left.
	 */
	public static function clean_html_file( $path ) {
		$raw = is_file( $path ) ? @file_get_contents( $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( false === $raw ) {
			return false;
		}
		$raw     = preg_replace( '#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1\s*>#is', '', $raw );
		$allowed = array(
			'a' => array( 'href' => true, 'title' => true ), 'b' => array(), 'strong' => array(), 'i' => array(), 'em' => array(), 'br' => array(), 'p' => array(),
			'ul' => array(), 'ol' => array(), 'li' => array(), 'h1' => array(), 'h2' => array(), 'h3' => array(), 'h4' => array(), 'blockquote' => array(),
			'span' => array(), 'div' => array(), 'time' => array(), 'cite' => array(),
		);
		$clean = trim( wp_kses( $raw, $allowed, array( 'http', 'https', 'mailto' ) ) );
		if ( '' === trim( wp_strip_all_tags( $clean ) ) ) {
			return false;
		}
		return false !== @file_put_contents( $path, $clean ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/**
	 * The episode number a new episode in a season gets: one more than the highest
	 * number used in that season (season 0 = episodes with no season).
	 */
	public static function next_number( $podcast_id, $season ) {
		$max = 0;
		foreach ( self::all( $podcast_id ) as $post ) {
			$d = self::details( $post->ID );
			if ( (int) $d['season'] === (int) $season && (int) $d['episode'] > $max ) {
				$max = (int) $d['episode'];
			}
		}
		return $max + 1;
	}

	/**
	 * Details for a new episode that starts from the podcast's latest one: the title,
	 * description, show notes, keywords, season, type, people,
	 * funding, location, licence, payments and comments. Not copied: the guid (every
	 * episode needs its own), the date and time, the explicit choice, and the audio
	 * with everything tied to it (duration, chapters, transcripts, soundbites,
	 * alternate files, picture, time splits).
	 *
	 * @return array|null Details plus a "title" key, or null when the podcast has no episodes yet.
	 */
	public static function copy_defaults( $podcast_id ) {
		$all = self::all( $podcast_id );
		if ( ! $all ) {
			return null;
		}
		$last = self::details( $all[0]->ID );
		$d    = self::defaults();
		foreach ( array( 'description', 'show_notes', 'keywords', 'season', 'type', 'funding', 'locations', 'persons', 'license', 'value', 'social' ) as $k ) {
			$d[ $k ] = $last[ $k ];
		}
		$d['title']     = $all[0]->post_title;
		$d['published'] = time();
		$d['episode']   = self::next_number( $podcast_id, $d['season'] );
		return $d;
	}

	/**
	 * The warning shown (and nothing saved) when a picked file would need renaming and the owner
	 * has not ticked the box to allow it.
	 *
	 * @param string $name File name as it is in the folder.
	 * @return string
	 */
	public static function rename_warning( $name ) {
		return 'The file "' . $name . '" has spaces or special characters in its name, which can break its web address. To use it, PodPublisher has to rename it to "' . PodPub_Storage::file_name( $name ) . '"; the old name will no longer exist, so anything that links to it will break. Tick "Rename it" below the file list to go ahead, or rename the file yourself first (by FTP) and pick it again. Nothing was saved.';
	}

	/**
	 * A file name that does not exist yet in a folder (name_2.ext, name_3.ext, ... if it does).
	 *
	 * @param string $folder Folder path.
	 * @param string $name   Wanted file name.
	 * @return string
	 */
	public static function unique_name( $folder, $name ) {
		$ext  = pathinfo( $name, PATHINFO_EXTENSION );
		$base = pathinfo( $name, PATHINFO_FILENAME );
		$new  = $name;
		for ( $n = 2; file_exists( $folder . '/' . $new ); $n++ ) {
			$new = $base . '_' . $n . ( '' === $ext ? '' : '.' . $ext );
		}
		return $new;
	}

	/**
	 * Is this a file name that needs no URL encoding?
	 *
	 * @param string $name File name.
	 * @return bool
	 */
	public static function safe_file_name( $name ) {
		return (bool) preg_match( '/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name ) && false === strpos( $name, '..' );
	}

	/**
	 * Ask the server hosting an audio file for its size and type (a HEAD request
	 * through WordPress's safe HTTP function: https only, no private addresses).
	 *
	 * @param string $url https address.
	 * @return array|null { size: int, type: string } or null if it could not be checked.
	 */
	public static function probe( $url ) {
		$r = wp_safe_remote_head( $url, array( 'timeout' => 10, 'redirection' => 3 ) );
		if ( is_wp_error( $r ) ) {
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( $code < 200 || $code >= 300 ) {
			return null;
		}
		$len  = (string) wp_remote_retrieve_header( $r, 'content-length' );
		$ct   = strtolower( trim( explode( ';', (string) wp_remote_retrieve_header( $r, 'content-type' ) )[0] ) );
		return array(
			'size' => ctype_digit( $len ) ? (int) $len : 0,
			'type' => 0 === strpos( $ct, 'audio/' ) ? $ct : '',
		);
	}

	/**
	 * Check an address for audio hosted elsewhere.
	 *
	 * @param string $url     Address typed by the user.
	 * @param string $size_in Size in bytes typed by the user ('' = unknown).
	 * @param string $type_in Chosen type ('' = work it out; otherwise an extension from audio_types()).
	 * @param array  $cur     Current episode details.
	 * @return array|WP_Error { url, type, size, warnings }
	 */
	public static function check_external( $url, $size_in, $type_in, $cur ) {
		$url = trim( (string) $url );
		if ( strlen( $url ) > 2000 || preg_match( '/[\s<>"\'\\\\]/', $url ) ) {
			return new WP_Error( 'podpub_audio', 'The audio address is not valid.' );
		}
		$p = parse_url( $url );
		if ( ! $p || empty( $p['host'] ) || 'https' !== strtolower( isset( $p['scheme'] ) ? $p['scheme'] : '' ) ) {
			return new WP_Error( 'podpub_audio', 'The audio address must start with https://.' );
		}
		$size_in = trim( (string) $size_in );
		if ( '' !== $size_in && ! ctype_digit( $size_in ) ) {
			return new WP_Error( 'podpub_audio', 'The audio file size must be a whole number of bytes, or empty.' );
		}
		$types = self::audio_types();
		$type  = '';
		if ( '' !== $type_in ) {
			if ( ! isset( $types[ $type_in ] ) ) {
				return new WP_Error( 'podpub_audio', 'Choose the audio type from the list.' );
			}
			$type = $types[ $type_in ];
		} else {
			$ext = strtolower( pathinfo( isset( $p['path'] ) ? $p['path'] : '', PATHINFO_EXTENSION ) );
			if ( isset( $types[ $ext ] ) ) {
				$type = $types[ $ext ];
			}
		}
		$size     = '' !== $size_in ? (int) $size_in : 0;
		$warnings = array();
		if ( $url !== $cur['external_url'] || '' === $type || 0 === $size ) {
			$probe = self::probe( $url );
			if ( $probe ) {
				if ( 0 === $size && $probe['size'] ) {
					$size = $probe['size'];
				}
				if ( '' === $type && $probe['type'] ) {
					$type = $probe['type'];
				}
			} else {
				$warnings[] = 'The audio address could not be checked from this server, so it was saved as entered. Make sure it works in a browser.';
			}
		}
		if ( '' === $type ) {
			return new WP_Error( 'podpub_audio', 'Choose the audio type: the address does not end in a known audio file type and the server did not say what it is.' );
		}
		if ( 0 === $size ) {
			$warnings[] = 'The audio file size is not known. Enter it in bytes if you can; podcast apps use it.';
		}
		return array( 'url' => $url, 'type' => $type, 'size' => $size, 'warnings' => $warnings );
	}

	/**
	 * Work out, without changing anything, what audio change the form asks for.
	 *
	 * @param int        $id    Episode record id (0 if new).
	 * @param array      $input Form values.
	 * @param array|null $file  Upload.
	 * @param array      $cur   Current details.
	 * @param string[]   $errors Errors (added to).
	 * @param string[]   $warnings Warnings (added to).
	 * @return array|null Plan: kind upload | folder | external, plus its fields; null = no change.
	 */
	private static function plan_audio( $podcast_id, $id, $input, $file, $cur, &$errors, &$warnings ) {
		$get = function ( $k ) use ( $input ) {
			return isset( $input[ $k ] ) && is_scalar( $input[ $k ] ) ? (string) $input[ $k ] : '';
		};
		$src = $get( 'audio_source' );
		if ( ! in_array( $src, array( 'upload', 'folder', 'external' ), true ) ) {
			$src = 'upload';
		}
		if ( 'upload' === $src ) {
			if ( is_array( $file ) && isset( $file['message'], $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) { // An upload sent in pieces that is no longer there.
				$errors[] = (string) $file['message'];
				return null;
			}
			if ( ! is_array( $file ) || ! isset( $file['error'] ) || UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
				return null;
			}
			if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
				$errors[] = 'The audio upload failed. The file may be larger than the server allows (' . size_format( wp_max_upload_size() ) . '). For a large file, copy it into the episode folder and pick it from the list, or host it elsewhere.';
				return null;
			}
			$a = self::inspect_audio( $file['tmp_name'], isset( $file['name'] ) ? $file['name'] : '' );
			if ( is_wp_error( $a ) ) {
				$errors[] = $a->get_error_message();
				return null;
			}
			return array_merge( array( 'kind' => 'upload', 'tmp' => $file['tmp_name'] ), $a );
		}
		if ( 'folder' === $src ) {
			$pick = $get( 'audio_pick' );
			if ( '' === $pick ) {
				return null;
			}
			$ep_dir = $id ? self::dir_name( $id ) : '';
			if ( '' === $ep_dir ) {
				$errors[] = 'Save the episode first, then copy the audio file into its folder and pick it here.';
				return null;
			}
			$path = PodPub_Feeds::root_path( $podcast_id ) . '/' . $ep_dir . '/' . $pick;
			if ( $pick !== basename( $pick ) || '.' === $pick[0] || is_link( $path ) || ! is_file( $path ) ) {
				$errors[] = 'That file is not in the episode folder.';
				return null;
			}
			if ( ! self::safe_file_name( $pick ) && '1' !== $get( 'rename_ok' ) ) {
				$errors[] = self::rename_warning( $pick );
				return null;
			}
			$a = self::inspect_audio( $path, $pick );
			if ( is_wp_error( $a ) ) {
				$errors[] = $a->get_error_message();
				return null;
			}
			return array_merge( array( 'kind' => 'folder', 'name' => $pick ), $a );
		}
		if ( '' === trim( $get( 'audio_url' ) ) ) {
			return null;
		}
		$x = self::check_external( $get( 'audio_url' ), $get( 'audio_size' ), $get( 'audio_ext_type' ), $cur );
		if ( is_wp_error( $x ) ) {
			$errors[] = $x->get_error_message();
			return null;
		}
		$warnings = array_merge( $warnings, $x['warnings'] );
		return array( 'kind' => 'external', 'url' => $x['url'], 'type' => $x['type'], 'size' => $x['size'] );
	}

	/**
	 * Create an episode (and its folder) or update one.
	 *
	 * @param int        $podcast_id Podcast record id.
	 * @param int        $id         Episode record id, or 0 for a new episode.
	 * @param array      $input      Form values (unslashed).
	 * @param array|null $file       $_FILES entry for the audio (already confirmed to be an upload), or null.
	 * @return array { errors, warnings, written, id }
	 */
	public static function save( $podcast_id, $id, $input, $file = null, $image = null, $transcript = null, $chapters_file = null, $splits_file = null ) {
		$out = array( 'errors' => array(), 'warnings' => array(), 'written' => false, 'id' => (int) $id );
		if ( ! PodPub_Feeds::get( $podcast_id ) || '' === PodPub_Feeds::dir_name( $podcast_id ) ) {
			$out['errors'][] = 'This podcast was not found.';
			return $out;
		}
		$post = $id ? self::get( $id, $podcast_id ) : null;
		if ( $id && ! $post ) {
			$out['errors'][] = 'This episode was not found.';
			return $out;
		}
		$cur = $post ? self::details( $id ) : self::defaults();

		$plan = self::plan_audio( $podcast_id, $id, $input, $file, $cur, $out['errors'], $out['warnings'] );

		// Episode picture and transcript file: checked before anything is created.
		$img = null;
		if ( is_array( $image ) && isset( $image['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $image['error'] ) {
			if ( UPLOAD_ERR_OK !== (int) $image['error'] ) {
				$out['errors'][] = PodPub_Chunks::fail( $image, 'The episode picture upload failed. Try a smaller picture.' );
			} else {
				$img = PodPub_Details::inspect_image( $image['tmp_name'] );
				if ( is_wp_error( $img ) ) {
					$out['errors'][] = $img->get_error_message();
					$img             = null;
				} else {
					$out['warnings'] = array_merge( $out['warnings'], $img['warnings'] );
				}
			}
		}
		$tup = null;
		if ( is_array( $transcript ) && isset( $transcript['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $transcript['error'] ) {
			if ( UPLOAD_ERR_OK !== (int) $transcript['error'] ) {
				$out['errors'][] = PodPub_Chunks::fail( $transcript, 'The transcript upload failed.' );
			} else {
				$tup = self::inspect_transcript( $transcript['tmp_name'], isset( $transcript['name'] ) ? $transcript['name'] : '' );
				if ( is_wp_error( $tup ) ) {
					$out['errors'][] = $tup->get_error_message();
					$tup             = null;
				}
			}
		}
		$tpick = isset( $input['transcript_pick'] ) && is_scalar( $input['transcript_pick'] ) ? (string) $input['transcript_pick'] : '';
		if ( '' !== $tpick && ( ! $id || ! in_array( $tpick, self::list_folder_transcripts( $podcast_id, $id ), true ) ) ) {
			$out['errors'][] = 'The transcript file you picked is not in the episode folder.';
			$tpick           = '';
		}
		if ( '' !== $tpick && ! self::safe_file_name( $tpick ) && ( ! isset( $input['rename_ok'] ) || '1' !== (string) $input['rename_ok'] ) ) {
			$out['errors'][] = self::rename_warning( $tpick );
			$tpick           = '';
		}
		if ( ( $tup || '' !== $tpick ) && '' === PodPub_Feeds::root_url( $podcast_id ) ) {
			$out['errors'][] = 'Set the public address of the files in Settings before adding a transcript file (the feed needs its web address).';
		}
		// An uploaded chapters.json replaces the typed chapter list and any outside address.
		if ( is_array( $chapters_file ) && isset( $chapters_file['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $chapters_file['error'] ) {
			if ( UPLOAD_ERR_OK !== (int) $chapters_file['error'] ) {
				$out['errors'][] = PodPub_Chunks::fail( $chapters_file, 'The chapters file upload failed.' );
			} elseif ( filesize( $chapters_file['tmp_name'] ) > 1048576 ) {
				$out['errors'][] = 'The chapters file is over 1 MB. A chapters file is normally a few kilobytes.';
			} else {
				$crows = PodPub_P20::chapters_from_json( (string) file_get_contents( $chapters_file['tmp_name'] ), $out['errors'], $out['warnings'] );
				if ( ! $out['errors'] ) {
					$input['chapters']     = $crows;
					$input['chapters_url'] = '';
				}
			}
		}
		// Time splits typed, pasted or uploaded as a file: read into rows (replacing or added to the table).
		$stext = isset( $input['splits_import'] ) && is_string( $input['splits_import'] ) ? trim( $input['splits_import'] ) : '';
		if ( is_array( $splits_file ) && isset( $splits_file['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $splits_file['error'] ) {
			if ( UPLOAD_ERR_OK !== (int) $splits_file['error'] ) {
				$out['errors'][] = PodPub_Chunks::fail( $splits_file, 'The time splits file upload failed.' );
			} elseif ( filesize( $splits_file['tmp_name'] ) > PodPub_SplitsImport::MAX_BYTES ) {
				$out['errors'][] = 'The time splits file is over 1 MB. A list of time splits is normally a few kilobytes.';
			} else {
				$stext = trim( (string) file_get_contents( $splits_file['tmp_name'] ) . "\n" . $stext );
			}
		}
		if ( '' !== $stext && ! $out['errors'] ) {
			$srows = PodPub_SplitsImport::parse( $stext, $out['errors'], $out['warnings'], isset( $input['splits_offset'] ) && is_string( $input['splits_offset'] ) ? $input['splits_offset'] : '' );
			if ( ! $out['errors'] ) {
				$keep = isset( $input['splits_mode'] ) && 'add' === $input['splits_mode'] && isset( $input['timesplits'] ) && is_array( $input['timesplits'] ) ? array_values( $input['timesplits'] ) : array();
				$input['timesplits'] = array_merge( $keep, $srows );
			}
		}
		$r = self::sanitize( $input, $cur, $plan || self::has_audio( $cur ) );
		$out['errors'] = array_merge( $out['errors'], $r['errors'] );
		if ( $out['errors'] ) {
			return $out;
		}
		$data = $r['data'];
		// A new full episode with no number gets the next one automatically.
		if ( ! $post && 'full' === $data['type'] && 0 === (int) $data['episode'] ) {
			$data['episode'] = self::next_number( $podcast_id, $data['season'] );
		}

		if ( ! $post ) {
			$ep_dir = PodPub_Storage::create_episode_dir( PodPub_Feeds::dir_name( $podcast_id ), $r['title'], PodPub_Feeds::has_custom_root( $podcast_id ) ? PodPub_Feeds::root_path( $podcast_id ) : '' );
			if ( is_wp_error( $ep_dir ) ) {
				$out['errors'][] = $ep_dir->get_error_message();
				return $out;
			}
			$new = wp_insert_post( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'post_parent' => (int) $podcast_id, 'post_title' => $r['title'] ), true );
			if ( is_wp_error( $new ) ) {
				$out['errors'][] = 'The episode could not be created.';
				return $out;
			}
			$id = (int) $new;
			update_post_meta( $id, '_podpub_dir', $ep_dir );
			$data['guid'] = PodPub_FeedXml::random_guid();
		} elseif ( $r['title'] !== $post->post_title ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_title' => $r['title'] ) );
		}
		$ep_dir = self::dir_name( $id );
		$folder = PodPub_Feeds::root_path( $podcast_id ) . '/' . $ep_dir;

		if ( $plan ) {
			$ok = true;
			if ( 'upload' === $plan['kind'] ) {
				$name = self::store_audio( $plan['tmp'], $folder, $ep_dir, $plan['ext'] );
			} elseif ( 'folder' === $plan['kind'] ) {
				$name = $plan['name'];
				if ( ! self::safe_file_name( $name ) ) {
					// A name with spaces or special characters is renamed to a safe one.
					$new = self::unique_name( $folder, PodPub_Storage::file_name( $name, 'audio' ) );
					$name = @rename( $folder . '/' . $name, $folder . '/' . $new ) ? $new : new WP_Error( 'podpub_audio', 'The file could not be renamed to a safe name.' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
			} else {
				$name = '';
			}
			if ( is_wp_error( $name ) ) {
				$out['errors'][] = $name->get_error_message();
				// A new episode was created before the file failed: keep it as a draft with no audio.
				$data['status'] = 'draft';
			} else {
				$data['audio_source'] = $plan['kind'];
				$data['audio']        = $name;
				$data['external_url'] = 'external' === $plan['kind'] ? $plan['url'] : '';
				$data['audio_type']   = $plan['type'];
				$data['audio_size']   = $plan['size'];
				if ( '' !== $name && 0 === $data['duration'] && function_exists( 'wp_read_audio_metadata' ) ) {
					$meta = @wp_read_audio_metadata( $folder . '/' . $name ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
					if ( is_array( $meta ) && ! empty( $meta['length'] ) ) {
						$data['duration'] = (int) round( $meta['length'] );
					}
				}
			}
		}
		// Episode picture (smaller copies are made for podcast:images), or removal.
		if ( $img ) {
			$name = PodPub_Details::store_image( $image['tmp_name'], $folder, $img['ext'], 'image' );
			if ( is_wp_error( $name ) ) {
				$out['warnings'][] = 'The episode was saved, but the picture was not: ' . lcfirst( $name->get_error_message() );
			} else {
				$data['image']       = $name;
				$data['image_w']     = $img['width'];
				$data['image_sizes'] = PodPub_Images::build( $folder, $name, $img['width'] );
				if ( 'gif' === $img['ext'] ) {
					$out['warnings'][] = 'Smaller copies of the episode picture were not made, because it is a GIF (resizing would stop it moving).';
				}
			}
		} elseif ( ! empty( $input['remove_image'] ) && '' !== $data['image'] ) {
			if ( self::safe_file_name( $data['image'] ) && is_file( $folder . '/' . $data['image'] ) ) {
				@unlink( $folder . '/' . $data['image'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			PodPub_Images::remove_sizes( $folder, 'image' );
			$data['image']       = '';
			$data['image_w']     = 0;
			$data['image_sizes'] = array();
		}

		// A transcript file picked from the folder or uploaded is added to the transcript list.
		$tname = '';
		if ( '' !== $tpick ) {
			$tname = $tpick;
			if ( ! self::safe_file_name( $tname ) ) {
				// A file copied into the folder with spaces or special characters is renamed to a safe name.
				$new = self::unique_name( $folder, PodPub_Storage::file_name( $tname, 'transcript' ) );
				if ( @rename( $folder . '/' . $tname, $folder . '/' . $new ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
					$tname = $new;
				} else {
					$out['warnings'][] = 'The episode was saved, but the transcript file could not be renamed to a safe name.';
					$tname             = '';
				}
			}
		} elseif ( $tup ) {
			$tname = self::unique_name( $folder, PodPub_Storage::file_name( pathinfo( $transcript['name'], PATHINFO_FILENAME ) . '.' . $tup['ext'], 'transcript' ) );
			if ( ! @copy( $transcript['tmp_name'], $folder . '/' . $tname ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$out['warnings'][] = 'The episode was saved, but the transcript file could not be copied into its folder.';
				$tname             = '';
			}
		}
		if ( '' !== $tname && 'html' === strtolower( pathinfo( $tname, PATHINFO_EXTENSION ) ) && ! self::clean_html_file( $folder . '/' . $tname ) ) {
			$out['warnings'][] = 'The HTML transcript could not be made safe (it has no readable text once scripts and unsafe parts are removed), so it was not added.';
			$tname             = '';
		}
		if ( '' !== $tname ) {
			if ( count( $data['transcripts'] ) >= PodPub_P20::MAX_TRANSCRIPTS ) {
				$out['warnings'][] = 'The transcript file is in the episode folder but was not added to the list (at most ' . PodPub_P20::MAX_TRANSCRIPTS . ' transcripts).';
			} else {
				$data['transcripts'][] = array(
					'url'      => PodPub_Feeds::root_url( $podcast_id ) . '/' . $ep_dir . '/' . $tname,
					'type'     => self::transcript_exts()[ strtolower( pathinfo( $tname, PATHINFO_EXTENSION ) ) ],
					'language' => '',
					'rel'      => '',
				);
			}
		}

		$was_published = $post && 'published' === $cur['status'];
		update_post_meta( $id, self::META, $data );
		if ( 'published' === $data['status'] || $was_published ) { // Published now, or taken out of the feed by this save: the feed file needs writing.
			update_post_meta( $id, self::META_PENDING, 1 );
		} else {
			delete_post_meta( $id, self::META_PENDING ); // A draft that was never published does not change the feed.
		}
		$out['id'] = $id;
		$out['warnings'] = array_merge( $out['warnings'], self::duplicate_warnings( $podcast_id, (int) $id, (string) $r['title'], $data ) );

		// The chapter list is written as chapters.json in the episode folder (removed when the list is emptied).
		$chfile = $folder . '/chapters.json';
		if ( $data['chapters'] ) {
			$stage = $folder . '/.chapters_' . getmypid() . '.tmp';
			if ( false === @file_put_contents( $stage, PodPub_P20::chapters_json( $data['chapters'] ) ) || ! @rename( $stage, $chfile ) ) { // phpcs:ignore
				@unlink( $stage ); // phpcs:ignore
				$out['warnings'][] = 'The chapters file could not be written to the episode folder.';
			}
		} elseif ( is_file( $chfile ) && ! is_link( $chfile ) ) {
			@unlink( $chfile ); // phpcs:ignore
		}

		if ( 'published' === $data['status'] && $data['published'] > time() ) {
			$out['warnings'][] = 'This episode is dated in the future, so it is left out of the feed until the feed is written on or after that time (press Save and write feed on the podcast page). Automatic scheduling is not built yet.';
		}
		// A WordPress post only when the episode is published and the owner answered yes; only after everything above succeeded.
		if ( 'published' === $data['status'] && isset( $input['wp_post'] ) && 'yes' === $input['wp_post'] ) {
			$pr              = PodPub_Posts::sync_episode( $podcast_id, $id );
			$out['post']     = $pr['post'];
			$out['warnings'] = array_merge( $out['warnings'], $pr['warnings'] );
		}
		// The feed is not written here: only the podcast-level "Save and write feed" does that.
		return $out;
	}

	/**
	 * Create an episode record (and its folder) from already-checked data, keeping the
	 * guid it has. Used when adopting a feed. Writes no audio file and no feed.
	 *
	 * @param int    $podcast_id Podcast record id.
	 * @param string $title      Episode title.
	 * @param array  $data       Checked episode details (PodPub_Episodes::defaults() shape).
	 * @param string $existing_dir Name of a folder already in the podcast's folder to use instead of making a new one.
	 * @return int|WP_Error Episode record id.
	 */
	public static function import_record( $podcast_id, $title, $data, $existing_dir = '', $stage = false, &$taken = array() ) {
		if ( $stage ) {
			// Only the folder name is chosen (it is made when the podcast is created).
			if ( '' !== $existing_dir && $existing_dir === PodPub_Storage::slug( $existing_dir, '' ) && is_dir( PodPub_Feeds::root_path( $podcast_id ) . '/' . $existing_dir ) ) {
				$ep_dir = $existing_dir;
			} else {
				$parent = PodPub_Feeds::root_path( $podcast_id );
				$ep_dir = PodPub_Storage::unique_name( $parent, $title, 'episode' );
				$base   = $ep_dir;
				$n      = 2;
				while ( isset( $taken[ $ep_dir ] ) ) {
					$suffix = '_' . $n++;
					$ep_dir = substr( $base, 0, PodPub_Storage::MAX_NAME - strlen( $suffix ) ) . $suffix;
				}
			}
			$taken[ $ep_dir ] = true;
		} else {
			$ep_dir = '' !== $existing_dir && $existing_dir === PodPub_Storage::slug( $existing_dir, '' ) && is_dir( PodPub_Feeds::root_path( $podcast_id ) . '/' . $existing_dir )
			? $existing_dir
			: PodPub_Storage::create_episode_dir( PodPub_Feeds::dir_name( $podcast_id ), $title, PodPub_Feeds::has_custom_root( $podcast_id ) ? PodPub_Feeds::root_path( $podcast_id ) : '' );
		}
		if ( is_wp_error( $ep_dir ) ) {
			return $ep_dir;
		}
		$id = wp_insert_post( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'post_parent' => (int) $podcast_id, 'post_title' => $title ), true );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'podpub_episode', 'The episode could not be created.' );
		}
		if ( '' === (string) $data['guid'] ) {
			$data['guid'] = PodPub_FeedXml::random_guid();
		}
		update_post_meta( $id, '_podpub_dir', $ep_dir );
		update_post_meta( $id, self::META, $data );
		return (int) $id;
	}

	/**
	 * Warnings (not errors) when another episode of the same podcast has the same title, or the same
	 * season and episode number for the same type of episode.
	 *
	 * @param int    $podcast_id Podcast record id.
	 * @param int    $id         This episode's record id.
	 * @param string $title      This episode's title.
	 * @param array  $data       This episode's saved details.
	 * @return string[]
	 */
	public static function duplicate_warnings( $podcast_id, $id, $title, $data ) {
		$out = array();
		foreach ( self::all( $podcast_id ) as $o ) {
			if ( (int) $o->ID === (int) $id ) {
				continue;
			}
			$od = self::details( $o->ID );
			if ( '' !== trim( $title ) && 0 === strcasecmp( trim( $title ), trim( $o->post_title ) ) ) {
				$out[] = 'Another episode in this podcast already has the title "' . $o->post_title . '". Podcast apps may treat them as the same; consider a different title.';
			}
			if ( (int) $data['episode'] > 0 && (int) $od['episode'] === (int) $data['episode'] && (int) $od['season'] === (int) $data['season'] && $od['type'] === $data['type'] ) {
				$out[] = 'Another episode ("' . $o->post_title . '") already uses ' . ( (int) $data['season'] > 0 ? 'season ' . (int) $data['season'] . ', ' : '' ) . 'episode ' . (int) $data['episode'] . '. Change one of the numbers unless this is intended.';
			}
		}
		return $out;
	}

	/** Has this episode been saved since the feed file was last written? */
	public static function pending( $id ) {
		return (bool) get_post_meta( (int) $id, self::META_PENDING, true );
	}

	/**
	 * Delete an episode: its record, its folder and everything in it, then rewrite the feed.
	 *
	 * @param int $podcast_id Podcast record id.
	 * @param int $id         Episode record id.
	 * @return array { errors, warnings, written }
	 */
	public static function delete( $podcast_id, $id, $delete_post = false ) {
		$out  = array( 'errors' => array(), 'warnings' => array(), 'written' => false );
		$post = self::get( $id, $podcast_id );
		if ( ! $post ) {
			$out['errors'][] = 'This episode was not found.';
			return $out;
		}
		$ep_dir = self::dir_name( $id );
		$pdir   = PodPub_Feeds::root_path( $podcast_id );
		// Only a folder whose name is exactly a safe name, inside this podcast's folder.
		if ( '' !== $ep_dir && $ep_dir === PodPub_Storage::slug( $ep_dir, '' ) && '' !== $pdir ) {
			$path = $pdir . '/' . $ep_dir;
			if ( PodPub_Feeds::owns_folder( $podcast_id ) ) {
				PodPub_Storage::remove_tree( $path );
			} elseif ( PodPub_Feeds::has_custom_root( $podcast_id ) && is_dir( $path ) ) {
				$out['warnings'][] = 'The episode was removed, but its files were not deleted: this podcast uses a folder that was already there when its feed was adopted. Delete ' . $path . ' by hand if you no longer need it.';
			} elseif ( is_dir( $path ) ) {
				$out['warnings'][] = 'The episode was removed, but its files were not deleted: PodPublisher could not confirm that ' . $path . ' belongs to this podcast. Check it, and delete it by hand if it is the right one.';
			}
		}
		if ( $delete_post ) {
			PodPub_Posts::trash_for_episode( $id );
		}
		wp_delete_post( (int) $id, true );
		// The feed is not written here: only the podcast-level "Save and write feed" does that.
		return $out;
	}

	/**
	 * Items for the feed: published episodes with audio, dated now or earlier,
	 * newest first, with their public addresses.
	 *
	 * @param int    $podcast_id Podcast record id.
	 * @param string $root_url   Public address of the podcast's folder ('' = unknown: no items).
	 * @param int    $now        Unix time.
	 * @return array
	 */
	/**
	 * The first part of a description, for a short description: the whole text if it fits,
	 * otherwise up to the last full sentence in the limit (when that keeps at least 40% of it),
	 * otherwise up to the last whole word followed by an ellipsis.
	 *
	 * @param string $text Plain text.
	 * @param int    $max  Longest result in characters.
	 * @return string
	 */
	public static function notes_text( $html ) {
		$t = preg_replace( '#</(p|li|h[1-6]|blockquote|pre)>|<br\s*/?>|<hr\s*/?>#i', ' ', (string) $html );
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( strip_tags( $t ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	public static function short_text( $text, $max = self::MAX_SHORT ) {
		$t = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
		if ( mb_strlen( $t ) <= $max ) {
			return $t;
		}
		$cut = mb_substr( $t, 0, $max );
		if ( preg_match( '/^(.{' . (int) ceil( $max * 0.4 ) . ',}[.!?])(?:\s|$)/us', $cut, $m ) ) {
			return $m[1];
		}
		$cut = mb_substr( $t, 0, $max - 1 );
		if ( ' ' !== mb_substr( $t, $max - 1, 1 ) ) {
			$cut = preg_replace( '/\s+\S*$/u', '', $cut );
		}
		return rtrim( $cut, " ,;:-\xE2\x80\x93\xE2\x80\x94" ) . "\xE2\x80\xA6";
	}

	/**
	 * What the feed's description holds for an episode.
	 *
	 * @param array  $d        Episode details.
	 * @param string $mode     'full' or 'short' (the podcast's setting).
	 * @param string $post_url The episode's page, '' when it has none.
	 * @return string
	 */
	public static function feed_description( $d, $mode, $post_url ) {
		if ( isset( $d['desc_source'] ) && 'notes' === $d['desc_source'] && '' !== self::notes_text( $d['show_notes'] ) ) {
			$s = self::short_text( self::notes_text( $d['show_notes'] ), self::MAX_AUTO ); // Made from the show notes as the feed is written.
			return '' !== $post_url ? $s . "\n\nFull show notes: " . $post_url : $s;
		}
		if ( 'short' !== $mode ) {
			return $d['description'];
		}
		$s = self::short_text( $d['description'] );
		if ( '' !== $post_url ) {
			$s .= "\n\nFull show notes: " . $post_url;
		}
		return $s;
	}

	public static function feed_items( $podcast_id, $root_url, $now ) {
		$items = array();
		if ( '' === $root_url || '' === PodPub_Feeds::dir_name( $podcast_id ) ) {
			return $items;
		}
		$pd   = PodPub_Details::get( $podcast_id );
		$mode = isset( $pd['desc_mode'] ) ? $pd['desc_mode'] : 'full';
		foreach ( self::all( $podcast_id ) as $post ) {
			$d      = self::details( $post->ID );
			$ep_dir = self::dir_name( $post->ID );
			if ( 'published' !== $d['status'] || ! self::has_audio( $d ) || '' === $ep_dir || $d['published'] > $now ) {
				continue;
			}
			$post_url = PodPub_Posts::post_url( $post->ID );
			$items[]  = array_merge(
				$d,
				array(
					'description' => self::feed_description( $d, $mode, $post_url ),
					'show_notes'  => ( 'short' === $mode && '' === trim( $d['show_notes'] ) ) ? '<p>' . nl2br( esc_html( $d['description'] ) ) . '</p>' : $d['show_notes'],
					'image_url'     => '' !== $d['image'] ? $root_url . '/' . $ep_dir . '/' . $d['image'] : '',
					'images_srcset' => PodPub_Images::srcset( $root_url . '/' . $ep_dir, $d['image'], $d['image_w'], $d['image_sizes'] ),
					'chapters_href' => $d['chapters'] ? $root_url . '/' . $ep_dir . '/chapters.json' : $d['chapters_url'],
					'post_url'  => $post_url,
					'title'     => $post->post_title,
					'audio_url' => '' !== $d['external_url'] ? $d['external_url'] : $root_url . '/' . $ep_dir . '/' . $d['audio'],
				)
			);
		}
		return $items;
	}
}
