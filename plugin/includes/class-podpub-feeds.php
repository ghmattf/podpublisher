<?php
/**
 * The podcasts being managed. Each one is a record of a private post type
 * (no front-end URL, no WordPress editor screen).
 *
 * @package PodPublisher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PodPub_Feeds {

	const POST_TYPE = 'podpub_feed';
	// An adopted feed is written back over its old file, at its old address (set by PodPub_Adopt).
	const META_FEED_FILE = '_podpub_feed_file';
	const META_FOLDER_KEY = '_podpub_folder_key';
	/** Full path and public address of an adopted feed's own folder (used instead of a folder in the Podcast folder). */
	const META_ROOT       = '_podpub_root';
	/** An adopted podcast that is still being set up: nothing has been written to the disk or WordPress yet. */
	const META_PENDING    = '_podpub_pending';
	/** The set-up steps, in order (tab keys). */
	const STEPS           = array( 'details', 'p20', 'posts', 'episodes', 'feed' );
	/** True while Create podcast is running, so the writes it makes are allowed. */
	public static $finalizing = false;
	const META_ROOT_URL   = '_podpub_root_url';
	const META_FEED_SHA  = '_podpub_feed_sha';
	const META_FEED_URL  = '_podpub_feed_url';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'        => 'Podcasts',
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
	 * All managed podcasts, A to Z.
	 *
	 * @return WP_Post[]
	 */
	public static function all() {
		return get_posts(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
	}

	/**
	 * One managed podcast, or null.
	 *
	 * @param int $id Record id.
	 * @return WP_Post|null
	 */
	public static function get( $id ) {
		$post = get_post( (int) $id );
		if ( $post && self::POST_TYPE === $post->post_type && 'publish' === $post->post_status ) {
			return $post;
		}
		return null;
	}

	/**
	 * Create a podcast record.
	 *
	 * @param string $title Podcast title.
	 * @return int|WP_Error New id.
	 */
	public static function create( $title, $stage = false ) {
		$title = trim( sanitize_text_field( $title ) );
		if ( '' === $title ) {
			return new WP_Error( 'podpub_no_title', 'Please enter a title for the podcast.' );
		}
		if ( $stage ) {
			// Only the name is chosen; the folder is made when the podcast is created.
			$dir = PodPub_Storage::unique_name( PodPub_Storage::base_path(), $title, 'podcast' );
			$id  = wp_insert_post( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'post_title' => $title ), true );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			update_post_meta( $id, '_podpub_dir', $dir );
			return $id;
		}
		$dir = PodPub_Storage::create_podcast_dir( $title );
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}
		$id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => $title,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			@unlink( PodPub_Storage::base_path() . '/' . $dir . '/index.html' ); // phpcs:ignore
			@rmdir( PodPub_Storage::base_path() . '/' . $dir ); // phpcs:ignore
			return $id;
		}
		update_post_meta( $id, '_podpub_dir', $dir );
		$key = bin2hex( random_bytes( 16 ) );
		if ( false !== @file_put_contents( PodPub_Storage::base_path() . '/' . $dir . '/' . PodPub_Storage::MARKER, $key ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			update_post_meta( $id, self::META_FOLDER_KEY, $key );
		}
		return $id;
	}

	/**
	 * Save the details form: check everything, and only if it is all fine save the
	 * details, the show art and the title, then write the feed file. Nothing is
	 * changed when there are errors. The folder name never changes, even if the
	 * title does (the feed address must stay the same).
	 *
	 * @param int        $id    Record id.
	 * @param array      $input Form values (unslashed).
	 * @param array|null $file  One entry of $_FILES for the show art (already confirmed to be an upload), or null.
	 * @param bool       $write Write the feed file after saving (false for Save as draft).
	 * @return array { errors: string[], warnings: string[], written: bool }
	 */
	public static function save_details( $id, $input, $file = null, $write = true ) {
		$out  = array( 'errors' => array(), 'warnings' => array(), 'written' => false );
		$post = self::get( $id );
		$dir  = self::dir_name( $id );
		if ( ! $post || '' === $dir ) {
			$out['errors'][] = 'This podcast was not found.';
			return $out;
		}
		$r    = PodPub_Details::sanitize( $input, PodPub_Details::get( $id ) );
		$data = $r['data'];
		$out['errors'] = $r['errors'];

		$image = null;
		if ( is_array( $file ) && isset( $file['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $file['error'] ) {
			if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
				$out['errors'][] = PodPub_Chunks::fail( $file, 'The show art upload failed. Try a smaller picture.' );
			} else {
				$image = PodPub_Details::inspect_image( $file['tmp_name'] );
				if ( is_wp_error( $image ) ) {
					$out['errors'][] = $image->get_error_message();
					$image           = null;
				} else {
					$out['warnings'] = array_merge( $out['warnings'], $image['warnings'] );
				}
			}
		}
		if ( $out['errors'] ) {
			$out['warnings'] = array();
			return $out;
		}

		$folder = self::root_path( $id );
		if ( $image ) {
			$name = PodPub_Details::store_image( $file['tmp_name'], $folder, $image['ext'] );
			if ( is_wp_error( $name ) ) {
				$out['errors'][] = $name->get_error_message();
				$out['warnings'] = array();
				return $out;
			}
			$data['image']       = $name;
			$data['image_w']     = $image['width'];
			$data['image_sizes'] = PodPub_Images::build( $folder, $name, $image['width'] );
			if ( 'gif' === $image['ext'] ) {
				$out['warnings'][] = 'Smaller copies of the show art were not made, because it is a GIF (resizing would stop it moving).';
			}
		}
		if ( '' === $data['guid'] ) {
			$feed_url     = self::feed_target( $id )['url'];
			$data['guid'] = '' === $feed_url ? PodPub_FeedXml::random_guid() : PodPub_FeedXml::guid_for_url( $feed_url );
		}
		PodPub_Details::save( $id, $data );
		if ( $r['title'] !== $post->post_title ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_title' => $r['title'] ) );
		}
		if ( ! $write ) { // Save as draft: stored on the server, the feed file is left alone.
			return $out;
		}
		$written = PodPub_FeedXml::write( $id );
		if ( is_wp_error( $written ) ) {
			$out['warnings'][] = 'Details saved, but ' . lcfirst( $written->get_error_message() );
		} else {
			$out['written'] = true;
		}
		return $out;
	}

	/**
	 * Save the Podcasting 2.0 tags form for a podcast and rewrite the feed.
	 * Nothing is changed when anything is wrong.
	 *
	 * @param int   $id    Record id.
	 * @param array $input Form values (unslashed).
	 * @return array { errors: string[], warnings: string[], written: bool }
	 */
	public static function save_p20( $id, $input, $write = true ) {
		$out = array( 'errors' => array(), 'warnings' => array(), 'written' => false );
		if ( ! self::get( $id ) || '' === self::dir_name( $id ) ) {
			$out['errors'][] = 'This podcast was not found.';
			return $out;
		}
		$errors = array();
		$data   = PodPub_P20::sanitize_channel( $input, PodPub_Details::get( $id ), $errors );
		if ( $errors ) {
			$out['errors'] = $errors;
			return $out;
		}
		PodPub_Details::save( $id, $data );
		if ( ! $write ) {
			return $out;
		}
		$written = PodPub_FeedXml::write( $id );
		if ( is_wp_error( $written ) ) {
			$out['warnings'][] = 'Saved, but ' . lcfirst( $written->get_error_message() );
		} else {
			$out['written'] = true;
		}
		return $out;
	}

	/**
	 * Save only the live episodes of a podcast (the Episodes tab) and write the feed.
	 *
	 * @param int   $id    Podcast record id.
	 * @param array $input Form values (unslashed), with a "live" list.
	 * @return array { errors: string[], warnings: string[], written: bool }
	 */
	public static function save_live( $id, $input, $write = true ) {
		$out = array( 'errors' => array(), 'warnings' => array(), 'written' => false );
		if ( ! self::get( $id ) || '' === self::dir_name( $id ) ) {
			$out['errors'][] = 'This podcast was not found.';
			return $out;
		}
		$errors = array();
		$data   = PodPub_Details::get( $id );
		$data['live'] = PodPub_P20::live( is_array( $input ) ? $input : array(), $errors );
		if ( $errors ) {
			$out['errors'] = $errors;
			return $out;
		}
		PodPub_Details::save( $id, $data );
		if ( ! $write ) {
			return $out;
		}
		$written = PodPub_FeedXml::write( $id );
		if ( is_wp_error( $written ) ) {
			$out['warnings'][] = 'Saved, but ' . lcfirst( $written->get_error_message() );
		} else {
			$out['written'] = true;
		}
		return $out;
	}

	/**
	 * Where a podcast's feed file is written and what its public address is. Normally
	 * {Podcast folder}/{name}/{name}.xml; an adopted feed keeps its old file and address.
	 *
	 * @param int $id Record id.
	 * @return array { file: string, url: string, custom: bool } file is '' when the podcast has no folder.
	 */
	public static function feed_target( $id ) {
		$file = (string) get_post_meta( (int) $id, self::META_FEED_FILE, true );
		$url  = (string) get_post_meta( (int) $id, self::META_FEED_URL, true );
		if ( '' !== $file && '' !== $url ) {
			return array( 'file' => $file, 'url' => $url, 'custom' => true );
		}
		$dir  = self::dir_name( $id );
		$path = self::root_path( $id );
		$base = self::root_url( $id );
		return array(
			'file'   => ( '' === $dir || '' === $path ) ? '' : $path . '/' . $dir . '.xml',
			'url'    => ( '' === $dir || '' === $base ) ? '' : $base . '/' . $dir . '.xml',
			'custom' => false,
		);
	}

	/**
	 * The folder name (not the full path) a podcast's files live in.
	 *
	 * @param int $id Record id.
	 * @return string
	 */
	public static function dir_name( $id ) {
		return (string) get_post_meta( (int) $id, '_podpub_dir', true );
	}

	/**
	 * The set-up state of a podcast being adopted, or an empty array when it is a normal podcast
	 * (also while Create podcast is running).
	 *
	 * @param int $id Record id.
	 * @return array { step, visited[], image_url, art, episode_images[eid => url], backup }
	 */
	public static function pending( $id ) {
		if ( self::$finalizing ) {
			return array();
		}
		return self::pending_raw( $id );
	}

	public static function pending_raw( $id ) {
		$p = get_post_meta( (int) $id, self::META_PENDING, true );
		return is_array( $p ) && $p ? array_merge( array( 'step' => 'details', 'visited' => array(), 'image_url' => '', 'art' => 'cover', 'episode_images' => array(), 'backup' => '', 'in_place' => false, 'new' => false ), $p ) : array();
	}

	public static function is_pending( $id ) {
		return array() !== self::pending( $id );
	}

	public static function set_pending( $id, $state ) {
		update_post_meta( (int) $id, self::META_PENDING, $state );
	}

	/**
	 * The set-up steps of a podcast: Review episodes is left out when there are no episodes to review
	 * (a new podcast).
	 */
	public static function steps( $id ) {
		return PodPub_Episodes::all( $id ) ? self::STEPS : array_values( array_diff( self::STEPS, array( 'episodes' ) ) );
	}

	/**
	 * A new podcast: stored as a record only, in set-up, so nothing is written until Create podcast.
	 *
	 * @return int|WP_Error Podcast record id.
	 */
	public static function create_staged( $title ) {
		$id = self::create( $title, true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		self::set_pending( $id, array( 'step' => 'details', 'visited' => array(), 'image_url' => '', 'art' => 'cover', 'episode_images' => array(), 'backup' => '', 'in_place' => false, 'new' => true ) );
		return $id;
	}

	/** Mark a set-up step as done and move on to the next one. */
	public static function visit( $id, $step ) {
		$p     = self::pending_raw( $id );
		$steps = self::steps( $id );
		$i     = array_search( $step, $steps, true );
		if ( ! $p || false === $i ) {
			return;
		}
		if ( ! in_array( $step, $p['visited'], true ) ) {
			$p['visited'][] = $step;
		}
		$p['step'] = $steps[ min( $i + 1, count( $steps ) - 1 ) ];
		self::set_pending( $id, $p );
	}

	/** May the owner open this step yet? Each step opens once the one before it is done. */
	public static function step_open( $id, $step ) {
		$p     = self::pending_raw( $id );
		$steps = self::steps( $id );
		$i     = array_search( $step, $steps, true );
		if ( ! $p || false === $i ) {
			return false;
		}
		return 0 === $i || in_array( $steps[ $i - 1 ], $p['visited'], true );
	}

	public static function clear_pending( $id ) {
		delete_post_meta( (int) $id, self::META_PENDING );
	}

	/**
	 * Does this podcast keep its files in a folder of its own choosing (an adopted
	 * feed's folder) instead of a folder inside the Podcast folder?
	 *
	 * @param int $id Record id.
	 * @return bool
	 */
	public static function has_custom_root( $id ) {
		return '' !== (string) get_post_meta( (int) $id, self::META_ROOT, true )
			&& '' !== (string) get_post_meta( (int) $id, self::META_ROOT_URL, true );
	}

	/**
	 * The full path of the folder holding this podcast's show art and episode folders.
	 *
	 * @param int $id Record id.
	 * @return string '' when the podcast has no folder.
	 */
	public static function root_path( $id ) {
		if ( self::has_custom_root( $id ) ) {
			return rtrim( (string) get_post_meta( (int) $id, self::META_ROOT, true ), '/' );
		}
		$dir  = self::dir_name( $id );
		$base = PodPub_Storage::base_path();
		return ( '' === $dir || '' === $base ) ? '' : $base . '/' . $dir;
	}

	/**
	 * The public address of root_path().
	 *
	 * @param int $id Record id.
	 * @return string '' when it cannot be worked out.
	 */
	public static function root_url( $id ) {
		if ( self::has_custom_root( $id ) ) {
			return rtrim( (string) get_post_meta( (int) $id, self::META_ROOT_URL, true ), '/' );
		}
		$dir  = self::dir_name( $id );
		$base = PodPub_Storage::base_url();
		return ( '' === $dir || '' === $base ) ? '' : $base . '/' . $dir;
	}

	/**
	 * Is the folder with this podcast's folder name, inside the current Podcast folder,
	 * really this podcast's? The name alone is not enough: after the Podcast folder
	 * setting changes, another folder can have the same name. Ask before deleting.
	 *
	 * Podcasts made since 0.24.3 have a marker file holding a key only they know.
	 * Older ones have none, so their folder must hold this podcast's feed (with its
	 * guid) or the folders of all its episodes.
	 *
	 * @param int $id Record id.
	 * @return bool
	 */
	public static function owns_folder( $id ) {
		$dir  = self::dir_name( $id );
		$base = PodPub_Storage::base_path();
		if ( self::has_custom_root( $id ) ) {
			return false; // An adopted feed's own folder is never ours to delete.
		}
		if ( '' === $dir || $dir !== PodPub_Storage::slug( $dir, '' ) || '' === $base ) {
			return false;
		}
		$path   = $base . '/' . $dir;
		$marker = $path . '/' . PodPub_Storage::MARKER;
		$key    = (string) get_post_meta( (int) $id, self::META_FOLDER_KEY, true );
		if ( '' !== $key ) {
			return is_file( $marker ) && hash_equals( $key, trim( (string) file_get_contents( $marker ) ) );
		}
		if ( file_exists( $marker ) ) {
			return false; // Marked as another podcast's folder.
		}
		$guid = (string) PodPub_Details::get( $id )['guid'];
		$feed = $path . '/' . $dir . '.xml';
		if ( '' !== $guid && is_file( $feed ) && false !== strpos( (string) file_get_contents( $feed ), '<podcast:guid>' . $guid . '</podcast:guid>' ) ) {
			return true;
		}
		$episodes = PodPub_Episodes::all( $id );
		foreach ( $episodes as $e ) {
			$ep = PodPub_Episodes::dir_name( $e->ID );
			if ( '' === $ep || ! is_dir( $path . '/' . $ep ) ) {
				return false;
			}
		}
		return (bool) $episodes;
	}

	/**
	 * For a folder without a marker file (an older podcast), deleting the whole folder
	 * also needs everything at its top level to be something PodPublisher makes.
	 *
	 * @param int $id Record id.
	 * @return bool
	 */
	private static function may_delete_folder( $id ) {
		if ( ! self::owns_folder( $id ) ) {
			return false;
		}
		if ( '' !== (string) get_post_meta( (int) $id, self::META_FOLDER_KEY, true ) ) {
			return true;
		}
		$dir  = self::dir_name( $id );
		$ours = array( '.', '..', 'index.html' );
		foreach ( PodPub_Episodes::all( $id ) as $e ) {
			$ours[] = PodPub_Episodes::dir_name( $e->ID );
		}
		$files = '/^(?:' . preg_quote( $dir, '/' ) . '\.xml(?:\.bak[23]?)?|cover(?:-\d+)?\.(?:jpg|png|gif))$/';
		foreach ( scandir( PodPub_Storage::base_path() . '/' . $dir ) as $name ) {
			if ( ! in_array( $name, $ours, true ) && ! preg_match( $files, $name ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Delete a podcast: all its episodes and the podcast record, and, only when asked,
	 * its folder on disk (feed file, show art, every episode folder and audio file).
	 * Without the folder option the files stay where they are and the feed address
	 * keeps working. Only a folder whose name is exactly a safe name, inside the
	 * Podcast folder, is ever removed; symbolic links are removed, never followed.
	 *
	 * @param int  $id           Podcast record id.
	 * @param bool $delete_files Also delete the podcast's folder and everything in it.
	 * @return array { errors: string[], warnings: string[], episodes: int, files_deleted: bool, folder: string }
	 */
	public static function delete( $id, $delete_files, $delete_posts = false ) {
		$out  = array( 'errors' => array(), 'warnings' => array(), 'episodes' => 0, 'files_deleted' => false, 'folder' => '' );
		$feed = self::get( $id );
		if ( ! $feed ) {
			$out['errors'][] = 'This podcast was not found.';
			return $out;
		}
		$dir  = self::dir_name( $id );
		$path = self::root_path( $id );
		$out['folder'] = $path;

		if ( $delete_files && self::has_custom_root( $id ) ) {
			$out['warnings'][] = 'No files were deleted: this podcast uses the folder ' . $path . ', which was already there when the feed was adopted. Delete the files you no longer want by hand.';
		} elseif ( $delete_files ) {
			if ( '' === $path || $dir !== PodPub_Storage::slug( $dir, '' ) ) {
				$out['warnings'][] = 'The podcast\'s folder name is not a safe name, so its files were not deleted.';
			} elseif ( ! is_dir( $path ) ) {
				$out['warnings'][] = 'The podcast\'s folder was not found in the Podcast folder, so there were no files to delete.';
			} elseif ( ! self::may_delete_folder( $id ) ) {
				$out['warnings'][] = 'No files were deleted: PodPublisher could not confirm that the folder ' . $path . ' belongs to this podcast (this can happen if the Podcast folder setting was changed, or for a podcast made with an older version). Check it, and delete it by hand if it is the right one.';
			} elseif ( PodPub_Storage::remove_tree( $path ) ) {
				$out['files_deleted'] = true;
			} else {
				$out['warnings'][] = 'Some files in ' . $path . ' could not be deleted (the web server may not be allowed to). Delete that folder by hand.';
			}
		}

		$target = self::feed_target( $id );
		if ( $target['custom'] && $delete_files && ! self::has_custom_root( $id ) ) {
			$out['warnings'][] = 'The feed file ' . $target['file'] . ' was adopted from outside the podcast\'s folder, so it was not deleted. A copy of the feed from before it was adopted may be next to it (.bak).';
		}
		if ( $delete_posts ) {
			$out['posts_trashed'] = PodPub_Posts::trash_all( $id );
		}
		foreach ( PodPub_Episodes::all( $id ) as $episode ) {
			wp_delete_post( (int) $episode->ID, true );
			++$out['episodes'];
		}
		wp_delete_post( (int) $id, true );
		return $out;
	}
}
