<?php
// WordPress posts for episodes and the podcast page: when posts are made, what they hold, feed link, page, deletes.
// Not a real WordPress: the few WordPress functions used are stood in for.
define( 'ABSPATH', __DIR__ );
define( 'PODPUB_VERSION', 'test' );
$tmp = sys_get_temp_dir() . '/podpub_posts_' . getmypid();
$GLOBALS['opts']  = array();
$GLOBALS['meta']  = array();
$GLOBALS['next']  = 100;
$GLOBALS['posts'] = array( 5 => (object) array( 'ID' => 5, 'post_type' => 'podpub_feed', 'post_status' => 'publish', 'post_title' => 'My Show', 'post_parent' => 0 ),
                           6 => (object) array( 'ID' => 6, 'post_type' => 'podpub_feed', 'post_status' => 'publish', 'post_title' => 'Other Show', 'post_parent' => 0 ) );

function wp_upload_dir() { global $tmp; return array( 'basedir' => $tmp . '/uploads', 'baseurl' => 'https://example.com/wp-content/uploads' ); }
function wp_mkdir_p( $d ) { return is_dir( $d ) || mkdir( $d, 0755, true ); }
function get_option( $k, $d = false ) { if ( 'default_category' === $k && ! isset( $GLOBALS['opts'][ $k ] ) ) { return 1; } return isset( $GLOBALS['opts'][ $k ] ) ? $GLOBALS['opts'][ $k ] : $d; }
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $v ) { return json_encode( $v ); } }
function get_locale() { return 'en_AU'; }
function wp_timezone() { return new DateTimeZone( 'Australia/Melbourne' ); }
function get_post( $id ) { return isset( $GLOBALS['posts'][ $id ] ) ? $GLOBALS['posts'][ $id ] : null; }
function get_posts( $a ) { $o = array(); foreach ( $GLOBALS['posts'] as $p ) { if ( $p->post_type === $a['post_type'] && ( ! isset( $a['post_parent'] ) || (int) $p->post_parent === (int) $a['post_parent'] ) ) { $o[] = $p; } } return $o; }
function get_post_meta( $id, $k ) { return isset( $GLOBALS['meta'][ $id ][ $k ] ) ? $GLOBALS['meta'][ $id ][ $k ] : ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; }
function wp_trim_words( $t, $n = 55 ) { return implode( ' ', array_slice( preg_split( '/\s+/', trim( strip_tags( $t ) ) ), 0, $n ) ); }
function home_url( $p = '' ) { return 'https://example.com' . $p; }
$GLOBALS['has_p20link'] = false;
function shortcode_exists( $t ) { return 'p20link' === $t && $GLOBALS['has_p20link']; }
function wp_insert_post( $a ) { $id = $GLOBALS['next']++; $GLOBALS['posts'][ $id ] = (object) array_merge( array( 'ID' => $id, 'post_parent' => 0 ), $a ); return $id; }
function wp_slash( $v ) { return $v; }
function wp_update_post( $a ) { foreach ( $a as $k => $v ) { $GLOBALS['posts'][ $a['ID'] ]->$k = $v; } return $a['ID']; }
function wp_trash_post( $id ) { $GLOBALS['posts'][ $id ]->post_status = 'trash'; $GLOBALS['trashed'][] = $id; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ $id ][ $k ] ); }
function get_permalink( $id ) { return 'https://example.com/?p=' . $id; }
function wp_date( $f, $t ) { return gmdate( $f, $t ); }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_url( $s ) { return $s; }
function get_users( $a ) { return array( (object) array( 'ID' => 3, 'display_name' => 'Ann' ), (object) array( 'ID' => 4, 'display_name' => 'Bob' ) ); }
function get_categories( $a ) { return array( (object) array( 'term_id' => 1, 'name' => 'Uncategorized', 'slug' => 'uncategorized' ), (object) array( 'term_id' => 7, 'name' => 'News', 'slug' => 'news' ), (object) array( 'term_id' => 8, 'name' => 'Extra', 'slug' => 'extra' ) ); }
function current_user_can( $c ) { return ! in_array( $c, $GLOBALS['deny'], true ); }
$GLOBALS['deny'] = array(); $GLOBALS['trashed'] = array();
function wp_delete_post( $id ) { unset( $GLOBALS['posts'][ $id ], $GLOBALS['meta'][ $id ] ); }
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_kses( $h, $allowed ) { return strip_tags( $h, '<' . implode( '><', array_keys( $allowed ) ) . '>' ); }
function esc_url_raw( $u ) { return $u; }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function size_format( $b ) { return $b . ' B'; }
function wp_max_upload_size() { return 67108864; }
function wp_read_audio_metadata( $p ) { return array( 'length' => 61.4 ); }
$GLOBALS['probe_calls'] = 0;
$GLOBALS['probe'] = array( 'code' => 200, 'headers' => array( 'content-length' => '5555', 'content-type' => 'audio/mpeg' ) );
function wp_safe_remote_head( $u, $a = array() ) { $GLOBALS['probe_calls']++; return $GLOBALS['probe'] ? array( 'code' => $GLOBALS['probe']['code'], 'headers' => $GLOBALS['probe']['headers'] ) : new WP_Error( 'x', 'unreachable' ); }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_header( $r, $h ) { return isset( $r['headers'][ $h ] ) ? $r['headers'][ $h ] : ''; }
class WP_Error { public $m; function __construct( $c, $m ) { $this->m = $m; } function get_error_message() { return $this->m; } }
function is_wp_error( $x ) { return $x instanceof WP_Error; }


foreach ( array( 'settings', 'storage', 'p20', 'images', 'details', 'posts', 'chunks', 'episodes', 'feedxml', 'feeds' ) as $c ) { require __DIR__ . "/../plugin/includes/class-podpub-$c.php"; }
$fail = 0;
function check( $name, $ok ) { global $fail; echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n"; if ( ! $ok ) { $fail = 1; } }
function put( $path, $bytes ) { file_put_contents( $path, $bytes ); return $path; }
function up( $path, $name ) { return array( 'error' => UPLOAD_ERR_OK, 'tmp_name' => $path, 'name' => $name ); }
function wp_posts( $type ) { return array_values( array_filter( $GLOBALS['posts'], function ( $p ) use ( $type ) { return $p->post_type === $type && 'trash' !== $p->post_status; } ) ); }

mkdir( "$tmp/in", 0755, true );
$MP3 = "ID3\x04\x00\x00\x00\x00\x00\x00" . str_repeat( "\0", 100 );
$pdir = PodPub_Storage::create_podcast_dir( 'My Show' );
update_post_meta( 5, '_podpub_dir', $pdir );
PodPub_Feeds::save_details( 5, array( 'title' => 'My Show', 'description' => 'About the show', 'language' => 'en', 'explicit' => 'no' ) );
$pf  = "$tmp/uploads/podpublisher/$pdir";
$ep  = array( 'title' => 'Episode One', 'description' => 'First one', 'show_notes' => '<p>Notes <a href="https://x.example">here</a></p>', 'explicit' => 'no', 'published' => '2026-01-15T09:30', 'status' => 'published', 'duration' => '1:00' );
$aud = function () use ( $tmp, $MP3 ) { return up( put( "$tmp/in/a.mp3", $MP3 ), 'a.mp3' ); };

// Save as draft: stored, feed file untouched.
$feedf   = PodPub_Feeds::feed_target( 5 )['file'];
$before  = file_get_contents( $feedf );
$rd      = PodPub_Feeds::save_details( 5, array( 'title' => 'My Show', 'description' => 'Draft words', 'language' => 'en', 'explicit' => 'no' ), null, false );
check( 'save as draft: details stored, feed file not written', $rd['errors'] === array() && ! $rd['written'] && 'Draft words' === PodPub_Details::get( 5 )['description'] && file_get_contents( $feedf ) === $before );
PodPub_Feeds::save_details( 5, array( 'title' => 'My Show', 'description' => 'About the show', 'language' => 'en', 'explicit' => 'no' ) );

// Defaults.
$s = PodPub_Posts::settings( 5 );
check( 'settings: posts and the page are on by default, no categories', $s['enabled'] && $s['page'] && $s['categories'] === array() && 0 === $s['author'] );

// No answer, or a draft: no post.
$r = PodPub_Episodes::save( 5, 0, $ep, $aud() );
check( 'published save with no answer makes no post', $r['errors'] === array() && ! wp_posts( 'post' ) );
$e1 = $r['id'];
$r = PodPub_Episodes::save( 5, 0, array_merge( $ep, array( 'title' => 'Draft', 'status' => 'draft', 'wp_post' => 'yes' ) ) );
check( 'draft with yes still makes no post', $r['errors'] === array() && ! wp_posts( 'post' ) );

// Errors: no post.
$r = PodPub_Episodes::save( 5, $e1, array_merge( $ep, array( 'title' => '', 'wp_post' => 'yes' ) ) );
check( 'an error creates no post', count( $r['errors'] ) > 0 && ! wp_posts( 'post' ) );

// Yes: post made.
PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 4, 'categories' => array( 7 ) ) );
$r = PodPub_Episodes::save( 5, $e1, array_merge( $ep, array( 'wp_post' => 'yes' ) ) );
$made = wp_posts( 'post' );
check( 'yes: one post made after a good save', $r['errors'] === array() && count( $made ) === 1 && $r['post'] === (int) $made[0]->ID );
$p = $made[0];
check( 'post: title, notes, publish status', $p->post_title === 'Episode One' && false !== strpos( $p->post_content, 'Notes <a href="https://x.example">here</a>' ) && $p->post_status === 'publish' );
check( 'post: the content starts with the episode title as a heading, then the notes', 0 === strpos( $p->post_content, "<h1>Episode One</h1>\n" ) );
$hm = new ReflectionMethod( 'PodPub_Posts', 'post_heading' ); $hm->setAccessible( true );
$hh = $hm->invoke( null, 5, (int) get_post_meta( $p->ID, PodPub_Posts::META_BACK, true ), 'T <b>', 'cover.jpg' );
check( 'post: the episode picture comes right below the title, which is escaped', 0 === strpos( $hh, "<h1>T &lt;b&gt;</h1>\n<p style=\"text-align:center\"><img class=\"aligncenter\" src=" ) && false !== strpos( $hh, '/cover.jpg' ) );
check( 'post: the picture is shown 300 wide and never wider than the text', false !== strpos( $hh, 'width="300" style="display:block;margin-left:auto;margin-right:auto;width:300px;max-width:100%;height:auto"' ) );
check( 'post: the excerpt does not repeat the title', false === strpos( $p->post_excerpt, 'Episode One' ) );
check( 'post: author and categories from the podcast settings', $p->post_author === 4 && $p->post_category === array( 7 ) );
check( 'post: dated with the episode (UTC)', $p->post_date_gmt === '2026-01-14 22:30:00' );
check( 'post id stored with the episode', PodPub_Posts::post_for( $e1 ) === (int) $p->ID );

// Feed link.
$items = PodPub_Episodes::feed_items( 5, PodPub_Feeds::root_url( 5 ), time() );
check( 'feed item link is the post address', $items[0]['post_url'] === 'https://example.com/?p=' . $p->ID );
PodPub_FeedXml::write( 5 );
$d = new DOMDocument(); $d->load( "$pf/$pdir.xml" ); $x = new DOMXPath( $d );
check( 'feed xml: item link written, show notes still in the feed', $x->evaluate( 'string(//item/link)' ) === 'https://example.com/?p=' . $p->ID && $x->evaluate( 'count(//item/*[local-name()="encoded"])' ) === 1.0 );

// Short description and a link to the full show notes (0.27.0).
$long = str_repeat( 'This sentence is about twenty characters long. ', 12 );
$sh   = PodPub_Episodes::short_text( $long );
check( 'short text: a short one is kept whole', PodPub_Episodes::short_text( "  Just   this. " ) === 'Just this.' );
check( 'short text: a long one is cut at a full sentence within 280 characters', mb_strlen( $sh ) <= 280 && '.' === substr( $sh, -1 ) && 0 === substr_count( $sh, '…' ) );
$nw = PodPub_Episodes::short_text( str_repeat( 'wordy ', 100 ) );
check( 'short text: with no sentence end it is cut at a whole word with an ellipsis, within the limit', mb_strlen( $nw ) <= 280 && '…' === mb_substr( $nw, -1 ) && 'wordy' === mb_substr( rtrim( $nw, '…' ), -5 ) );
check( 'short text: multibyte text is cut safely', mb_check_encoding( PodPub_Episodes::short_text( str_repeat( 'çà é ', 200 ) ), 'UTF-8' ) );
$pdet = PodPub_Details::get( 5 );
$post_url = 'https://example.com/?p=' . $p->ID;
$dd = array( 'description' => $long, 'show_notes' => '' );
check( 'description: "full" mode is unchanged', PodPub_Episodes::feed_description( $dd, 'full', $post_url ) === $long );
check( 'description: "short" mode is the start of the description, a blank line, then the link', PodPub_Episodes::feed_description( $dd, 'short', $post_url ) === $sh . "\n\nFull show notes: " . $post_url );
$gen = array_merge( $dd, array( 'desc_source' => 'notes', 'description' => 'old', 'show_notes' => '<p>' . str_repeat( 'Word ', 80 ) . '</p>' ) );
$fd  = PodPub_Episodes::feed_description( $gen, 'full', $post_url );
check( 'description: Generate from Show Notes is made from the notes (200 characters at most) with the link, in either podcast mode', 0 === strpos( $fd, 'Word Word' ) && false !== strpos( $fd, "\n\nFull show notes: " . $post_url ) && mb_strlen( explode( "\n", $fd )[0] ) <= 200 && $fd === PodPub_Episodes::feed_description( $gen, 'short', $post_url ) );
check( 'description: Generate from Show Notes leaves the link out without a post, and uses the stored text when there are no notes', false === strpos( PodPub_Episodes::feed_description( $gen, 'full', '' ), 'Full show notes' ) && 'old' === PodPub_Episodes::feed_description( array_merge( $gen, array( 'show_notes' => '' ) ), 'full', $post_url ) );
check( 'description: Compose my own is used as typed', 'Typed.' === PodPub_Episodes::feed_description( array_merge( $gen, array( 'desc_source' => 'own', 'description' => 'Typed.' ) ), 'full', $post_url ) );
$sr = PodPub_Episodes::sanitize( array( 'title' => 'T', 'desc_source' => 'notes', 'description' => 'ignored', 'show_notes' => '<p>' . str_repeat( 'Word ', 80 ) . '</p>', 'explicit' => 'no' ), PodPub_Episodes::defaults(), true );
check( 'description: saving in notes mode stores the generated text and the mode', 'notes' === $sr['data']['desc_source'] && 0 === strpos( $sr['data']['description'], 'Word Word' ) && mb_strlen( $sr['data']['description'] ) <= 200 );
$sr = PodPub_Episodes::sanitize( array( 'title' => 'T', 'desc_source' => 'notes', 'show_notes' => '', 'explicit' => 'no' ), PodPub_Episodes::defaults(), true );
check( 'description: notes mode with no notes and no text asks for one', (bool) preg_grep( '/Compose my own/', $sr['errors'] ) );
$sr = PodPub_Episodes::sanitize( array( 'title' => 'T', 'desc_source' => 'own', 'description' => '', 'show_notes' => '<p>x</p>', 'explicit' => 'no' ), PodPub_Episodes::defaults(), true );
check( 'description: Compose my own with an empty box asks for a description', (bool) preg_grep( '/short episode description/', $sr['errors'] ) );
check( 'description: a short description is used as it is', PodPub_Episodes::feed_description( array_merge( $dd, array( 'description' => 'Only this.' ) ), 'short', $post_url ) === "Only this.\n\nFull show notes: " . $post_url );
check( 'description: left empty on save, it is the start of the show notes (text only)', PodPub_Episodes::notes_text( '<p>One &amp; two</p><ul><li>three</li></ul>' ) === 'One & two three' );
check( 'description: no page, no link line', PodPub_Episodes::feed_description( $dd, 'short', '' ) === $sh );
$pdet['desc_mode'] = 'short';
PodPub_Details::save( 5, $pdet );
$items = PodPub_Episodes::feed_items( 5, PodPub_Feeds::root_url( 5 ), time() );
check( 'feed items: short mode gives the short description with the link, and the full show notes stay', false !== strpos( $items[0]['description'], "\n\nFull show notes: " . $post_url ) && false !== strpos( $items[0]['show_notes'], 'Notes' ) );
PodPub_FeedXml::write( 5 );
$d = new DOMDocument(); $d->load( "$pf/$pdir.xml" ); $x = new DOMXPath( $d );
check( 'feed xml: short mode writes the link line in the description and keeps content:encoded', false !== strpos( $x->evaluate( 'string(//item/description)' ), 'Full show notes: ' . $post_url ) && $x->evaluate( 'count(//item/*[local-name()="encoded"])' ) === 1.0 );
$pdet['desc_mode'] = 'full';
PodPub_Details::save( 5, $pdet );
check( 'settings: the choice is saved as "short" or "full" only', PodPub_Details::sanitize( array_merge( array( 'title' => 'T', 'description' => 'D', 'language' => 'en', 'explicit' => 'no' ), array( 'desc_mode' => 'short' ) ), PodPub_Details::get( 5 ), '' )['data']['desc_mode'] === 'short' && PodPub_Details::sanitize( array( 'title' => 'T', 'description' => 'D', 'language' => 'en', 'explicit' => 'no', 'desc_mode' => 'x' ), PodPub_Details::get( 5 ), '' )['data']['desc_mode'] === 'full' );

// Second save: no leaves post alone, yes updates the same post.
wp_update_post( array( 'ID' => $p->ID, 'post_title' => 'Edited in WordPress', 'post_content' => 'my edits' ) );
$r = PodPub_Episodes::save( 5, $e1, array_merge( $ep, array( 'title' => 'Episode One v2', 'wp_post' => 'no' ) ) );
check( 'no leaves the post alone', $GLOBALS['posts'][ $p->ID ]->post_title === 'Edited in WordPress' && count( wp_posts( 'post' ) ) === 1 );
$r = PodPub_Episodes::save( 5, $e1, array_merge( $ep, array( 'title' => 'Episode One v2', 'wp_post' => 'yes' ) ) );
check( 'yes updates the same post and overwrites WordPress edits', count( wp_posts( 'post' ) ) === 1 && $GLOBALS['posts'][ $p->ID ]->post_title === 'Episode One v2' && false !== strpos( $GLOBALS['posts'][ $p->ID ]->post_content, 'Notes' ) );

// Post deleted in WordPress: yes makes a new one.
$GLOBALS['posts'][ $p->ID ]->post_status = 'trash';
check( 'trashed post counts as none', 0 === PodPub_Posts::post_for( $e1 ) && '' === PodPub_Posts::post_url( $e1 ) );
PodPub_Episodes::save( 5, $e1, array_merge( $ep, array( 'wp_post' => 'yes' ) ) );
check( 'yes after the post was trashed makes a new post', count( wp_posts( 'post' ) ) === 1 && PodPub_Posts::post_for( $e1 ) !== (int) $p->ID );

// Posts off.
PodPub_Posts::save_settings( 5, array( 'author' => 4 ) );
$before = count( wp_posts( 'post' ) );
$r = PodPub_Episodes::save( 5, 0, array_merge( $ep, array( 'title' => 'Two', 'wp_post' => 'yes', 'explicit' => 'no', 'published' => '2026-02-15T09:30' ) ), $aud() );
check( 'posts turned off: no post even when asked', count( wp_posts( 'post' ) ) === $before && 0 === PodPub_Posts::post_for( $r['id'] ) );
$e2 = $r['id'];

// Settings checks.
$r = PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 99 ) );
check( 'settings: unknown author refused', count( $r['errors'] ) === 1 );
$r = PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'categories' => array( 123 ) ) );
check( 'settings: unknown category refused', count( $r['errors'] ) === 1 );
check( 'settings: refusal saved nothing', ! PodPub_Posts::settings( 5 )['enabled'] );

// No right to publish posts.
PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 3 ) );
$GLOBALS['deny'] = array( 'publish_posts' );
$r = PodPub_Episodes::save( 5, $e2, array_merge( $ep, array( 'title' => 'Two', 'explicit' => 'no', 'published' => '2026-02-15T09:30', 'wp_post' => 'yes' ) ) );
check( 'without publish_posts: episode saved, warning, no post', $r['errors'] === array() && count( $r['warnings'] ) === 1 && 0 === PodPub_Posts::post_for( $e2 ) );
$GLOBALS['deny'] = array();

// The page.
check( 'page: none until asked', ! wp_posts( 'page' ) );
$r = PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 3, 'page' => 1 ) );
$pages = wp_posts( 'page' );
check( 'page: made when asked', $r['errors'] === array() && count( $pages ) === 1 && $pages[0]->post_title === 'My Show' && PodPub_Posts::settings( 5 )['page_id'] === (int) $pages[0]->ID );
$c = $pages[0]->post_content;
check( 'page: the show art is centred', false === strpos( $c, '<img' ) || false !== strpos( $c, '<img class="aligncenter"' ) );
check( 'page: starts with the show title as a heading', 0 === strpos( $c, "<h1>My Show</h1>\n" ) );
check( 'page: description and a Latest Posts block, no list of episodes', false !== strpos( $c, 'About the show' ) && false !== strpos( $c, '<!-- wp:latest-posts ' ) && false === strpos( $c, 'podpub-episodes' ) && false === strpos( $c, 'Episode One' ) );
preg_match( '/<!-- wp:latest-posts (\{.*\}) \/-->/', $c, $bm ); $battr = isset( $bm[1] ) ? json_decode( $bm[1], true ) : array();
check( 'page: the block is newest first, filtered by a category (the site default when none is chosen)', isset( $battr['categories'][0]['id'] ) && 1 === $battr['categories'][0]['id'] && 'desc' === $battr['order'] && 'date' === $battr['orderBy'] );
check( 'page: with no category chosen the block filters by the site default category', false !== strpos( PodPub_Posts::latest_posts_block( 6 ), '"categories":[{"id":1,"name":"Uncategorized"' ) );
PodPub_Posts::save_settings( 6, array( 'enabled' => 1, 'categories' => array( 7, 8 ) ) );
check( 'page: with categories chosen the block filters by those', false !== strpos( PodPub_Posts::latest_posts_block( 6 ), '"categories":[{"id":7,"name":"News","slug":"news"},{"id":8,"name":"Extra","slug":"extra"}]' ) );
check( 'page: the text has its shortcode brackets neutralised but the block keeps its own', 0 === preg_match( '/\[caption/', PodPub_Posts::page_content( 5 ) ) && false !== strpos( PodPub_Posts::page_content( 5 ), '"categories":[' ) );
check( 'page: without Pagelayer the Latest Posts block is used', 0 === strpos( PodPub_Posts::posts_block( 6 ), '<!-- wp:latest-posts ' ) );
define( 'PAGELAYER_VERSION', '2.2.5' );
preg_match( '/^<!-- wp:pagelayer\/pl-posts (\{.*\}) \/-->$/', PodPub_Posts::posts_block( 6 ), $pm ); $pa = isset( $pm[1] ) ? json_decode( $pm[1], true ) : array();
check( 'page: with Pagelayer the Posts block includes the chosen categories by term', isset( $pa['include_by'] ) && 'term' === $pa['include_by'] && 'category:news:7,category:extra:8' === $pa['inc_term'] );
check( 'page: the Posts block has a button for more, right alignment, one column, height ratio 1 and the date without the author', isset( $pa['ratio'] ) && 'button' === $pa['infinite_types'] && 'right' === $pa['alignment'] && '1' === $pa['columns'] && 1 === $pa['ratio'] && 'date' === $pa['meta'] && 1 === preg_match( '/^[a-z]{3}\d{4}$/', $pa['pagelayer-id'] ) );
PodPub_Posts::save_settings( 6, array( 'enabled' => 1 ) );
PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 3, 'page' => 1 ) );
check( 'page: saving again never duplicates', count( wp_posts( 'page' ) ) === 1 );
PodPub_Episodes::save( 5, $e2, array_merge( $ep, array( 'title' => 'Two <b>&</b>', 'explicit' => 'no', 'published' => '2026-02-15T09:30', 'wp_post' => 'yes' ) ) );
check( 'page: an episode save does not touch the page', false === strpos( $GLOBALS['posts'][ $pages[0]->ID ]->post_content, 'Two' ) );
PodPub_Posts::sync_page( 5 );
check( 'page: made once, never changed by the plugin afterwards', $GLOBALS['posts'][ $pages[0]->ID ]->post_content === $c );
$hb = $hm->invoke( null, 5, 0, 'T', '' );
check( 'post: a Back to the show page button sits above the title, using the page number', 0 === strpos( $hb, '<div class="wp-block-buttons">' ) && false !== strpos( $hb, '?page_id=' . (int) $pages[0]->ID . '">&larr; Back to the show page</a>' ) && strpos( $hb, 'Back to the show page' ) < strpos( $hb, '<h1>' ) );
check( 'post: no button for a show without a page', false === strpos( $hm->invoke( null, 6, 0, 'T', '' ), 'Back to the show page' ) );
check( 'titles: on unless switched off', true === PodPub_Posts::settings( 5 )['titles'] );
$keep = PodPub_Posts::settings( 5 );
PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 3, 'page' => 1, 'titles' => '0' ) );
check( 'titles: switched off, no heading in the post or on the page', false === PodPub_Posts::settings( 5 )['titles'] && false === strpos( $hm->invoke( null, 5, 0, 'T', '' ), '<h1>' ) && false === strpos( PodPub_Posts::page_content( 5 ), '<h1>' ) );
PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 3, 'page' => 1 ) );
check( 'titles: a save that does not mention them keeps the choice', false === PodPub_Posts::settings( 5 )['titles'] );
PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 3, 'page' => 1, 'titles' => '1' ) );
check( 'titles: switched back on, the headings return', 0 === strpos( PodPub_Posts::page_content( 5 ), '<h1>' ) );
$al = new ReflectionMethod( 'PodPub_Posts', 'app_links' ); $al->setAccessible( true );
$g = PodPub_Details::get( 5 )['guid'];
check( 'app links: off by default', false === PodPub_Posts::settings( 5 )['p20link'] && '' === $al->invoke( null, 5, 'ep-1' ) );
PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 3, 'page' => 1, 'p20link' => '1' ) );
check( 'app links: nothing is added while the p20link plugin is not active', '' === $al->invoke( null, 5, 'ep-1' ) );
$GLOBALS['has_p20link'] = true;
check( 'app links: the episode shortcode names the show and the episode', '' !== $g && "\n\n[p20link show=\"$g\" episode=\"ep-1\" header=\"false\"]\n" === $al->invoke( null, 5, 'ep-1' ) );
check( 'app links: a guid that would break the shortcode is left out', false === strpos( $al->invoke( null, 5, 'a"] [x' ), 'episode=' ) );
$pc = PodPub_Posts::page_content( 5 );
check( 'app links: at the very bottom of the show page, for the show only', "\n\n[p20link show=\"$g\" header=\"false\"]\n" === substr( $pc, -strlen( "\n\n[p20link show=\"$g\" header=\"false\"]\n" ) ) );
$GLOBALS['posts'][ $pages[0]->ID ]->post_content = 'My own edits';
PodPub_Posts::sync_page( 5, true );
PodPub_Posts::save_settings( 5, array( 'enabled' => 1, 'author' => 3, 'page' => 1 ) );
check( 'page: the owner\'s edits are kept', 'My own edits' === $GLOBALS['posts'][ $pages[0]->ID ]->post_content );
$problems = PodPub_Posts::sync_page( 5, true, true );
check( 'page: answering Yes to update rebuilds the page', array() === $problems && false !== strpos( $GLOBALS['posts'][ $pages[0]->ID ]->post_content, '<!-- wp:' ) && false === strpos( $GLOBALS['posts'][ $pages[0]->ID ]->post_content, 'My own edits' ) );
$GLOBALS['posts'][ $pages[0]->ID ]->post_content = 'My own edits';
$GLOBALS['deny'] = array( 'edit_post' );
check( 'page: not rebuilt without permission to edit it', array() !== PodPub_Posts::sync_page( 5, true, true ) && 'My own edits' === $GLOBALS['posts'][ $pages[0]->ID ]->post_content );
$GLOBALS['deny'] = array();
$GLOBALS['deny'] = array( 'publish_pages' );
PodPub_Posts::save_settings( 6, array( 'page' => 1 ) );
check( 'page: without publish_pages, refused', count( wp_posts( 'page' ) ) === 1 );
$GLOBALS['deny'] = array();

// Draft episodes are not on the page.
$r = PodPub_Episodes::save( 5, 0, array_merge( $ep, array( 'title' => 'Secret draft', 'status' => 'draft' ) ) );
check( 'page: drafts not listed', false === strpos( $GLOBALS['posts'][ $pages[0]->ID ]->post_content, 'Secret draft' ) );

// Deleting an episode.
$pid1 = PodPub_Posts::post_for( $e1 );
PodPub_Episodes::delete( 5, $e2, false );
check( 'delete episode without the post question ticked leaves posts alone', $GLOBALS['trashed'] === array() );
PodPub_Posts::sync_page( 5 );
check( 'delete: the page is left as it is', 'My own edits' === $GLOBALS['posts'][ $pages[0]->ID ]->post_content );
PodPub_Episodes::delete( 5, $e1, true );
check( 'delete episode with the box ticked trashes its post (not a permanent delete)', in_array( $pid1, $GLOBALS['trashed'], true ) && isset( $GLOBALS['posts'][ $pid1 ] ) );

// Deleting the podcast.
$e3 = PodPub_Episodes::save( 5, 0, array_merge( $ep, array( 'title' => 'Three', 'wp_post' => 'yes' ) ), $aud() )['id'];
$pid3 = PodPub_Posts::post_for( $e3 );
$GLOBALS['trashed'] = array();
$pageid = PodPub_Posts::settings( 5 )['page_id'];
$r = PodPub_Feeds::delete( 5, false, true );
check( 'delete podcast with the box ticked trashes its posts and page', in_array( $pid3, $GLOBALS['trashed'], true ) && in_array( $pageid, $GLOBALS['trashed'], true ) && 2 === $r['posts_trashed'] );
echo $fail ? "\nSOME FAILED\n" : "\nAll passed\n";
exit( $fail );
