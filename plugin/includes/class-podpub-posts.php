<?php
/**
 * WordPress posts for episodes and a page for the podcast.
 *
 * An episode can have an ordinary WordPress post (title, show notes, date, author, categories).
 * A podcast can have a page that lists its published episodes. Posts and the page are only ever
 * made or changed when the owner asks (the episode form's "Create/update WordPress post" answer,
 * or the podcast's WordPress posts tab). Nothing here writes the feed; the feed item's link
 * picks up the post address the next time the podcast-level "Save and write feed" is used.
 *
 * @package PodPublisher
 */

defined( 'ABSPATH' ) || exit;

class PodPub_Posts {

	const META_POST     = '_podpub_wp_post';  // On an episode: the id of its WordPress post.
	const META_SETTINGS = '_podpub_posts';    // On a podcast: settings for posts and the page.
	const META_BACK     = '_podpub_episode';  // On the post: the episode it came from.
	const META_THUMB    = '_podpub_thumb';    // On the post: picture the featured image was made from.

	/**
	 * Settings for a podcast.
	 *
	 * @param int $podcast_id Podcast record id.
	 * @return array enabled (bool), author (int, 0 = whoever saves), categories (int[]), page (bool), page_id (int), titles (bool), p20link (bool).
	 */
	public static function settings( $podcast_id ) {
		$saved = get_post_meta( (int) $podcast_id, self::META_SETTINGS, true );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'enabled'    => isset( $saved['enabled'] ) ? (bool) $saved['enabled'] : true,
			'author'     => isset( $saved['author'] ) ? (int) $saved['author'] : 0,
			'categories' => isset( $saved['categories'] ) && is_array( $saved['categories'] ) ? array_values( array_map( 'intval', $saved['categories'] ) ) : array(),
			'page'       => isset( $saved['page'] ) ? (bool) $saved['page'] : true,
			'page_id'    => isset( $saved['page_id'] ) ? (int) $saved['page_id'] : 0,
			'titles'     => isset( $saved['titles'] ) ? (bool) $saved['titles'] : true,
			'p20link'    => ! empty( $saved['p20link'] ),
		);
	}

	private static function store( $podcast_id, $s ) {
		update_post_meta( (int) $podcast_id, self::META_SETTINGS, $s );
	}

	/**
	 * Check and keep the podcast's posts settings. Creates the page when asked and none exists.
	 *
	 * @param int   $podcast_id Podcast record id.
	 * @param array $in         Form values: enabled, author, categories[], page, titles and p20link (each kept as it is when absent).
	 * @return array errors, warnings.
	 */
	public static function save_settings( $podcast_id, $in ) {
		$out = array( 'errors' => array(), 'warnings' => array() );
		if ( ! PodPub_Feeds::get( $podcast_id ) ) {
			$out['errors'][] = 'This podcast was not found.';
			return $out;
		}
		$s            = self::settings( $podcast_id );
		$s['enabled'] = ! empty( $in['enabled'] );
		$s['page']    = ! empty( $in['page'] );
		if ( isset( $in['titles'] ) ) {
			$s['titles'] = ! empty( $in['titles'] ); // The form sends 0 when unticked.
		}
		if ( isset( $in['p20link'] ) ) {
			$s['p20link'] = ! empty( $in['p20link'] );
		}

		$author = isset( $in['author'] ) ? (int) $in['author'] : 0;
		if ( $author > 0 ) {
			$ok = false;
			foreach ( self::authors() as $u ) {
				if ( (int) $u->ID === $author ) {
					$ok = true;
				}
			}
			if ( ! $ok ) {
				$out['errors'][] = 'That author is not a WordPress user who can publish posts.';
			}
		}
		$cats = array();
		if ( isset( $in['categories'] ) && is_array( $in['categories'] ) ) {
			$valid = array();
			foreach ( self::categories() as $c ) {
				$valid[ (int) $c->term_id ] = true;
			}
			foreach ( $in['categories'] as $c ) {
				if ( isset( $valid[ (int) $c ] ) ) {
					$cats[] = (int) $c;
				} else {
					$out['errors'][] = 'One of the chosen categories does not exist.';
					break;
				}
			}
		}
		if ( $s['page'] && ! self::page_exists( $s['page_id'] ) && ! current_user_can( 'publish_pages' ) ) {
			$out['errors'][] = 'You are not allowed to publish pages, so the podcast page cannot be created.';
		}
		if ( $out['errors'] ) {
			return $out;
		}
		$s['author']     = $author;
		$s['categories'] = array_values( array_unique( $cats ) );
		self::store( $podcast_id, $s );
		if ( $s['page'] ) {
			$out['warnings'] = array_merge( $out['warnings'], self::sync_page( $podcast_id, true ) );
		}
		return $out;
	}

	/** WordPress users who can publish posts. */
	public static function authors() {
		$u = get_users( array( 'capability' => 'publish_posts', 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name' ) ) );
		return is_array( $u ) ? $u : array();
	}

	/** WordPress categories. */
	public static function categories() {
		$c = get_categories( array( 'hide_empty' => false ) );
		return is_array( $c ) ? $c : array();
	}

	/**
	 * The WordPress post of an episode, or 0 when there is none (never made, or deleted in WordPress).
	 *
	 * @param int $episode_id Episode record id.
	 * @return int
	 */
	public static function post_for( $episode_id ) {
		$id = (int) get_post_meta( (int) $episode_id, self::META_POST, true );
		if ( $id <= 0 ) {
			return 0;
		}
		$p = get_post( $id );
		return ( $p && 'post' === $p->post_type && 'trash' !== $p->post_status ) ? $id : 0;
	}

	/** Address of the episode's post once it is published, else ''. */
	public static function post_url( $episode_id ) {
		$id = self::post_for( $episode_id );
		if ( ! $id ) {
			return '';
		}
		$p = get_post( $id );
		if ( 'publish' !== $p->post_status ) {
			return '';
		}
		$u = get_permalink( $id );
		return is_string( $u ) ? $u : '';
	}

	private static function page_exists( $id ) {
		if ( (int) $id <= 0 ) {
			return false;
		}
		$p = get_post( (int) $id );
		return $p && 'page' === $p->post_type && 'trash' !== $p->post_status;
	}

	/**
	 * Create or update the WordPress post of a published episode. Call it only after the
	 * episode has been saved successfully and the owner has answered yes.
	 *
	 * @param int $podcast_id Podcast record id.
	 * @param int $episode_id Episode record id.
	 * @return array post (id, 0 when none made), created (bool), warnings.
	 */
	public static function sync_episode( $podcast_id, $episode_id ) {
		$out = array( 'post' => 0, 'created' => false, 'warnings' => array() );
		$s   = self::settings( $podcast_id );
		$ep  = PodPub_Episodes::get( $episode_id, $podcast_id );
		if ( PodPub_Feeds::is_pending( $podcast_id ) || ! $s['enabled'] || ! $ep ) { // Nothing is made while a podcast is still being set up.
			return $out;
		}
		$d = PodPub_Episodes::details( $episode_id );
		if ( 'published' !== $d['status'] ) {
			return $out;
		}
		if ( ! current_user_can( 'publish_posts' ) ) {
			$out['warnings'][] = 'The episode was saved, but you are not allowed to publish WordPress posts, so no post was made or changed.';
			return $out;
		}
		$author = $s['author'];
		if ( $author > 0 ) {
			$found = false;
			foreach ( self::authors() as $u ) {
				if ( (int) $u->ID === $author ) {
					$found = true;
				}
			}
			if ( ! $found ) {
				$out['warnings'][] = 'The author chosen for the posts can no longer publish posts, so the post is attributed to you.';
				$author            = 0;
			}
		}
		$content = '' !== trim( $d['show_notes'] ) ? $d['show_notes'] : '<p>' . esc_html( $d['description'] ) . '</p>';
		$args    = array(
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_title'    => $ep->post_title,
			'post_content'  => self::neutralise_shortcodes( self::post_heading( $podcast_id, $episode_id, $ep->post_title, $d['image'] ) . $content ) . self::app_links( $podcast_id, (string) $d['guid'] ),
			// So post lists start with the notes, not with the title repeated from the heading.
			'post_excerpt'  => self::neutralise_shortcodes( wp_trim_words( $content, 55 ) ),
			'post_date'     => wp_date( 'Y-m-d H:i:s', (int) $d['published'] ),
			'post_date_gmt' => gmdate( 'Y-m-d H:i:s', (int) $d['published'] ),
		);
		if ( $author > 0 ) {
			$args['post_author'] = $author;
		}
		if ( $s['categories'] ) {
			$args['post_category'] = $s['categories'];
		}
		$existing = self::post_for( $episode_id );
		if ( $existing ) {
			$args['ID'] = $existing;
			$id         = wp_update_post( $args, true );
		} else {
			$id = wp_insert_post( $args, true );
		}
		if ( is_wp_error( $id ) || ! $id ) {
			$out['warnings'][] = 'The episode was saved, but the WordPress post could not be ' . ( $existing ? 'updated' : 'created' ) . '.';
			return $out;
		}
		$id = (int) $id;
		update_post_meta( (int) $episode_id, self::META_POST, $id );
		update_post_meta( $id, self::META_BACK, (int) $episode_id );
		$out['post']    = $id;
		$out['created'] = ! $existing;
		$out['warnings'] = array_merge( $out['warnings'], self::set_picture( $podcast_id, $episode_id, $id, $d ) );
		return $out;
	}

	/**
	 * The p20link shortcode (podcast app links, from the owner's Podcast 2.0 Link Resolver plugin), or
	 * '' when switched off, the plugin is not active or the show has no usable guid. An episode guid that
	 * cannot sit inside a shortcode attribute is left out, so the links are for the show.
	 */
	private static function app_links( $podcast_id, $episode_guid = '' ) {
		if ( ! self::settings( $podcast_id )['p20link'] || ! function_exists( 'shortcode_exists' ) || ! shortcode_exists( 'p20link' ) ) {
			return '';
		}
		$guid = (string) PodPub_Details::get( $podcast_id )['guid'];
		if ( ! preg_match( '/^[A-Za-z0-9-]{1,64}$/', $guid ) ) {
			return '';
		}
		$episode = '' !== $episode_guid && ! preg_match( '/[\[\]<>"\x00-\x1F]/', $episode_guid ) ? ' episode="' . $episode_guid . '"' : '';
		return "\n\n" . '[p20link show="' . $guid . '"' . $episode . ' header="false"]' . "\n";
	}

	/** A button back to the show page, or '' when there is none. The ?page_id= address keeps working if the page's slug changes. */
	private static function back_button( $podcast_id ) {
		$s = self::settings( $podcast_id );
		if ( ! $s['page'] || ! self::page_exists( $s['page_id'] ) ) {
			return '';
		}
		// Plain HTML with the button block's classes: a block comment would stop WordPress making paragraphs of the notes.
		return '<div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( home_url( '/?page_id=' . $s['page_id'] ) ) . '">&larr; Back to the show page</a></div></div>' . "\n";
	}

	/** The top of an episode post: a button to the show page, its title (when titles are on), then the episode picture when there is one. */
	private static function post_heading( $podcast_id, $episode_id, $title, $image ) {
		$h      = self::back_button( $podcast_id );
		if ( self::settings( $podcast_id )['titles'] ) {
			$h .= '<h1>' . esc_html( $title ) . '</h1>' . "\n";
		}
		$base   = PodPub_Feeds::root_url( $podcast_id );
		$ep_dir = PodPub_Episodes::dir_name( $episode_id );
		if ( '' !== $image && '' !== $base && '' !== $ep_dir ) {
			$h .= '<p style="text-align:center"><img class="aligncenter" src="' . esc_url( $base . '/' . $ep_dir . '/' . $image ) . '" alt="" width="300" style="display:block;margin-left:auto;margin-right:auto;width:300px;max-width:100%;height:auto"></p>' . "\n";
		}
		return $h;
	}

	/**
	 * Use the episode picture as the post's featured image (once per picture).
	 *
	 * @return string[] warnings.
	 */
	private static function set_picture( $podcast_id, $episode_id, $post_id, $d ) {
		if ( '' === $d['image'] || ! function_exists( 'media_handle_sideload' ) ) {
			return array();
		}
		$ep_dir = PodPub_Episodes::dir_name( $episode_id );
		$path   = PodPub_Feeds::root_path( $podcast_id ) . '/' . $ep_dir . '/' . $d['image'];
		if ( '' === $ep_dir || ! is_file( $path ) ) {
			return array();
		}
		$stamp = $d['image'] . ':' . filemtime( $path );
		if ( get_post_meta( $post_id, self::META_THUMB, true ) === $stamp ) {
			return array();
		}
		$tmp = wp_tempnam( $d['image'] );
		if ( ! $tmp || ! @copy( $path, $tmp ) ) { // phpcs:ignore
			return array( 'The post was made, but its featured image could not be copied.' );
		}
		$att = media_handle_sideload( array( 'name' => $d['image'], 'tmp_name' => $tmp ), $post_id );
		if ( is_wp_error( $att ) ) {
			@unlink( $tmp ); // phpcs:ignore
			return array( 'The post was made, but its featured image could not be added: ' . $att->get_error_message() );
		}
		set_post_thumbnail( $post_id, $att );
		update_post_meta( $post_id, self::META_THUMB, $stamp );
		return array();
	}

	/**
	 * Move an episode's post to the trash (never a permanent delete) and forget it.
	 *
	 * @param int $episode_id Episode record id.
	 * @return bool True when a post was trashed.
	 */
	public static function trash_for_episode( $episode_id ) {
		$id = self::post_for( $episode_id );
		if ( ! $id ) {
			return false;
		}
		wp_trash_post( $id );
		delete_post_meta( (int) $episode_id, self::META_POST );
		return true;
	}

	/**
	 * Make or refresh the podcast page. Without $create, only a page that already exists
	 * (and is switched on) is refreshed, so ordinary episode saves never create one.
	 *
	 * @param int  $podcast_id Podcast record id.
	 * @param bool $create     Make the page if there is none.
	 * @return string[] warnings.
	 */
	public static function sync_page( $podcast_id, $create = false, $rebuild = false ) {
		$s = self::settings( $podcast_id );
		if ( ! $s['page'] || PodPub_Feeds::is_pending( $podcast_id ) ) {
			return array();
		}
		$exists = self::page_exists( $s['page_id'] );
		if ( $exists && $rebuild ) {
			// Only after the owner answers Yes to "Update the podcast page?": the content is made again, title and address stay.
			if ( ! current_user_can( 'edit_post', $s['page_id'] ) ) {
				return array( 'You are not allowed to edit the podcast page, so it was not updated.' );
			}
			$done = wp_update_post( wp_slash( array( 'ID' => $s['page_id'], 'post_content' => self::page_content( $podcast_id ) ) ), true );
			return is_wp_error( $done ) || ! $done ? array( 'The podcast page could not be updated.' ) : array();
		}
		if ( $exists || ! $create ) {
			return array(); // Otherwise the owner's edits are theirs: the page is not changed.
		}
		$feed = PodPub_Feeds::get( $podcast_id );
		if ( ! $feed ) {
			return array();
		}
		$args = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $feed->post_title,
			'post_content' => self::page_content( $podcast_id ), // Already made safe: the shortcode brackets are neutralised in the text, not in the block.
		);
		if ( ! current_user_can( 'publish_pages' ) ) {
			return array( 'You are not allowed to publish pages, so the podcast page was not created.' );
		}
		$id = wp_insert_post( wp_slash( $args ), true );
		if ( is_wp_error( $id ) || ! $id ) {
			return array( 'The podcast page could not be created.' );
		}
		if ( (int) $id !== $s['page_id'] ) {
			$s['page_id'] = (int) $id;
			self::store( $podcast_id, $s );
		}
		return array();
	}

	/** Is a podcast page wanted: posts on and the page switched on. */
	public static function page_wanted( $podcast_id ) {
		$s = self::settings( $podcast_id );
		return $s['enabled'] && $s['page'];
	}

	/** Does the podcast page exist already (so the question is update, not create)? */
	public static function page_present( $podcast_id ) {
		return self::page_exists( self::settings( $podcast_id )['page_id'] );
	}

	/** Address of the podcast page, or ''. */
	public static function page_url( $podcast_id ) {
		$s = self::settings( $podcast_id );
		if ( ! self::page_exists( $s['page_id'] ) ) {
			return '';
		}
		$u = get_permalink( $s['page_id'] );
		return is_string( $u ) ? $u : '';
	}

	/**
	 * Stop WordPress shortcodes in show notes from running: square brackets become HTML codes, so
	 * text such as [gallery] shows as written. (Shows on the page the same; only the owner editing the
	 * post in WordPress can add a real shortcode.)
	 *
	 * @param string $html Post content.
	 * @return string
	 */
	public static function neutralise_shortcodes( $html ) {
		return str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), (string) $html );
	}

	/**
	 * A Latest Posts block showing the podcast's episode posts, newest first, filtered by the category
	 * the episode posts are put in: the categories chosen on the WordPress posts tab, or the site's
	 * default category when none are chosen (where WordPress puts a post that has no category).
	 */
	public static function latest_posts_block( $podcast_id ) {
		$ids = self::settings( $podcast_id )['categories'];
		if ( ! $ids && function_exists( 'get_option' ) ) {
			$def = (int) get_option( 'default_category' );
			$ids = $def ? array( $def ) : array();
		}
		$cats = array();
		foreach ( self::categories() as $c ) {
			if ( in_array( (int) $c->term_id, $ids, true ) ) {
				$cats[] = array( 'id' => (int) $c->term_id, 'name' => (string) $c->name, 'slug' => isset( $c->slug ) ? (string) $c->slug : '' );
			}
		}
		if ( ! $cats && $ids ) {
			foreach ( $ids as $i ) {
				$cats[] = array( 'id' => (int) $i );
			}
		}
		$attrs = array(
			'postsToShow'        => 10,
			'displayPostContent' => true,
			'excerptLength'      => 40,
			'displayPostDate'    => true,
			'order'              => 'desc',
			'orderBy'            => 'date',
		);
		if ( $cats ) {
			$attrs = array_merge( array( 'categories' => $cats ), $attrs );
		}
		return '<!-- wp:latest-posts ' . wp_json_encode( $attrs ) . ' /-->';
	}

	/**
	 * Pagelayer's Posts block for the episode posts, with the owner's settings (load-more button,
	 * aligned right, one column, height ratio 1). '' when no category can be named.
	 */
	public static function pagelayer_posts_block( $podcast_id ) {
		$ids = self::settings( $podcast_id )['categories'];
		if ( ! $ids && function_exists( 'get_option' ) ) {
			$def = (int) get_option( 'default_category' );
			$ids = $def ? array( $def ) : array();
		}
		$terms = array();
		foreach ( self::categories() as $c ) {
			if ( in_array( (int) $c->term_id, $ids, true ) && ! empty( $c->slug ) ) {
				$terms[] = 'category:' . $c->slug . ':' . (int) $c->term_id;
			}
		}
		if ( ! $terms ) {
			return '';
		}
		$attrs = array(
			'include_by'     => 'term',
			'inc_term'       => implode( ',', $terms ),
			'infinite_types' => 'button',
			'alignment'      => 'right',
			'columns'        => '1',
			'col_gap'        => null,
			'row_gap'        => null,
			'ratio'          => 1,
			'meta'           => 'date', // The details under each post: the date only, so no author.
			'show_more'      => '',
			// Pagelayer gives every block its own id: three letters and four digits.
			'pagelayer-id'   => substr( str_shuffle( 'abcdefghijklmnopqrstuvwxyz' ), 0, 3 ) . mt_rand( 1000, 9999 ),
		);
		return '<!-- wp:pagelayer/pl-posts ' . wp_json_encode( $attrs ) . ' /-->';
	}

	/** The episode list on a new show page: Pagelayer's Posts block, or Latest Posts without Pagelayer. */
	public static function posts_block( $podcast_id ) {
		$block = defined( 'PAGELAYER_VERSION' ) ? self::pagelayer_posts_block( $podcast_id ) : '';
		return '' !== $block ? $block : self::latest_posts_block( $podcast_id );
	}

	/**
	 * The page's content: show art and description, then a block listing the episode posts.
	 * Everything is escaped.
	 */
	public static function page_content( $podcast_id ) {
		$d    = PodPub_Details::get( $podcast_id );
		$base = PodPub_Feeds::root_url( $podcast_id );
		$feed = PodPub_Feeds::get( $podcast_id );
		$h    = $feed && self::settings( $podcast_id )['titles'] ? '<h1>' . esc_html( $feed->post_title ) . '</h1>' . "\n" : '';
		if ( '' !== $base && '' !== $d['image'] ) {
			$h .= '<p style="text-align:center"><img class="aligncenter" src="' . esc_url( $base . '/' . $d['image'] ) . '" alt="" width="300" height="300" style="display:block;margin-left:auto;margin-right:auto;max-width:100%;height:auto"></p>' . "\n";
		}
		if ( '' !== trim( $d['description_html'] ) ) {
			$h .= $d['description_html'] . "\n"; // Already cleaned to a small set of tags when it was saved.
		} elseif ( '' !== trim( $d['description'] ) ) {
			$h .= '<p>' . esc_html( $d['description'] ) . '</p>' . "\n";
		}
		return self::neutralise_shortcodes( $h ) . self::posts_block( $podcast_id ) . self::app_links( $podcast_id ); // Added after neutralising: these brackets must stay.
	}

	/**
	 * Trash every episode post and the page of a podcast (used when the podcast is deleted and the owner asks).
	 *
	 * @param int $podcast_id Podcast record id.
	 * @return int Number of posts and pages moved to the trash.
	 */
	public static function trash_all( $podcast_id ) {
		$n = 0;
		foreach ( PodPub_Episodes::all( $podcast_id ) as $ep ) {
			if ( self::trash_for_episode( $ep->ID ) ) {
				++$n;
			}
		}
		$s = self::settings( $podcast_id );
		if ( self::page_exists( $s['page_id'] ) ) {
			wp_trash_post( $s['page_id'] );
			++$n;
		}
		return $n;
	}
}
