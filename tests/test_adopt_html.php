<?php
// Adopting a feed whose descriptions hold HTML (0.28.0): the owner is asked whether to import it as show notes (which turns on posts).
// Not a real WordPress: the few WordPress functions used are stood in for.
define( 'ABSPATH', __DIR__ );
define( 'PODPUB_VERSION', '0.34.0' );
$tmp = sys_get_temp_dir() . '/podpub_ah_' . getmypid();
$GLOBALS['opts']  = array();
$GLOBALS['meta']  = array();
$GLOBALS['next']  = 100;
$GLOBALS['posts'] = array();

function wp_upload_dir() { global $tmp; return array( 'basedir' => $tmp . '/uploads', 'baseurl' => 'https://example.com/wp-content/uploads' ); }
function wp_mkdir_p( $d ) { return is_dir( $d ) || mkdir( $d, 0755, true ); }
function get_option( $k, $d = false ) { return isset( $GLOBALS['opts'][ $k ] ) ? $GLOBALS['opts'][ $k ] : $d; }
function get_locale() { return 'en_AU'; }
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $v ) { return json_encode( $v ); } }
function wp_timezone() { return new DateTimeZone( 'Australia/Melbourne' ); }
function get_post( $id ) { return isset( $GLOBALS['posts'][ $id ] ) ? $GLOBALS['posts'][ $id ] : null; }
function get_posts( $a ) { $o = array(); foreach ( $GLOBALS['posts'] as $p ) { if ( $p->post_type === $a['post_type'] && ( ! isset( $a['post_parent'] ) || (int) $p->post_parent === (int) $a['post_parent'] ) ) { $o[] = $p; } } return $o; }
function get_post_meta( $id, $k ) { return isset( $GLOBALS['meta'][ $id ][ $k ] ) ? $GLOBALS['meta'][ $id ][ $k ] : ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ $id ][ $k ] ); }
function wp_slash( $v ) { return $v; }
function wp_trim_words( $t, $n = 55 ) { return implode( ' ', array_slice( preg_split( '/\s+/', trim( strip_tags( $t ) ) ), 0, $n ) ); }
function wp_insert_post( $a ) { $id = $GLOBALS['next']++; $GLOBALS['posts'][ $id ] = (object) array_merge( array( 'ID' => $id, 'post_parent' => 0 ), $a ); return $id; }
function wp_update_post( $a ) { foreach ( $a as $k => $v ) { $GLOBALS['posts'][ $a['ID'] ]->$k = $v; } return $a['ID']; }
function wp_trash_post( $id ) { $GLOBALS['posts'][ $id ]->post_status = 'trash'; }
function get_permalink( $id ) { return 'https://example.com/?p=' . $id; }
function wp_date( $f, $t ) { return gmdate( $f, $t ); }
function get_users( $a ) { return array( (object) array( 'ID' => 3, 'display_name' => 'Ann' ) ); }
function get_categories( $a ) { return array(); }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_url( $s ) { return $s; }
function current_user_can( $c ) { return true; }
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

foreach ( array( 'settings', 'storage', 'p20', 'images', 'details', 'posts', 'chunks', 'episodes', 'feedxml', 'feeds', 'adopt' ) as $c ) { require __DIR__ . "/../plugin/includes/class-podpub-$c.php"; }

$fail = 0;
function check( $name, $ok ) { global $fail; echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n"; if ( ! $ok ) { $fail = 1; } }
function put( $path, $bytes ) { file_put_contents( $path, $bytes ); return $path; }
function up( $path, $name ) { return array( 'error' => UPLOAD_ERR_OK, 'tmp_name' => $path, 'name' => $name ); }

function home_url() { return 'https://example.com'; }
function site_url() { return 'https://example.com'; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
$GLOBALS['web'] = array(); // address => body (or WP_Error / array code)
$GLOBALS['fetched'] = array();
function wp_safe_remote_get( $u, $a = array() ) { $GLOBALS['fetched'][] = $u; $w = isset( $GLOBALS['web'][ $u ] ) ? $GLOBALS['web'][ $u ] : array( 'code' => 404, 'body' => '' ); return $w; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }



function feed_html( $title ) {
	return '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"><channel><title>' . $title . '</title><description><![CDATA[<p>About <a href="https://show.example/">the show</a>.</p>]]></description><language>en</language><itunes:explicit>no</itunes:explicit><itunes:author>Me</itunes:author><itunes:category text="Technology"/>'
		. '<item><title>Rich one</title><guid>r-1</guid><pubDate>Mon, 02 Mar 2026 10:00:00 +0000</pubDate><description><![CDATA[<p>Notes with <a href="https://x.example/a">a link</a> and <ul><li>a list</li></ul><script>alert(1)</script></p>]]></description><itunes:explicit>no</itunes:explicit><enclosure url="https://media.example/r1.mp3" length="9" type="audio/mpeg"/></item>'
		. '<item><title>Plain two</title><guid>r-2</guid><pubDate>Mon, 09 Mar 2026 10:00:00 +0000</pubDate><description>Just words.</description><itunes:explicit>no</itunes:explicit><enclosure url="https://media.example/r2.mp3" length="9" type="audio/mpeg"/></item></channel></rss>';
}
$UP = 'https://example.com/wp-content/uploads';
mkdir( "$tmp/uploads/rich", 0755, true );
$F = "$tmp/uploads/rich/rich.xml";
file_put_contents( $F, feed_html( 'Rich Show' ) );
$GLOBALS['web']["$UP/rich/rich.xml"] = array( 'code' => 200, 'body' => file_get_contents( $F ) );

$l  = PodPub_Adopt::load( "$UP/rich/rich.xml" );
$p0 = PodPub_Adopt::plan( $l );
check( 'plan: the report counts rich text in 1 episode and the show description, not chosen', ! is_wp_error( $p0 ) && $p0['report']['html'] === array( 'episodes' => 1, 'show' => true, 'chosen' => false ) );
$e0 = $p0['final']['episodes'][0];
check( 'plan: without the choice the description is plain and the show notes stay empty', 'Notes with a link and' === substr( $e0['data']['description'], 0, 21 ) && '' === $e0['data']['show_notes'] );
check( 'plan: the show description is plain in the feed, and its formatted version is kept for the page whatever the choice', 'About the show.' === $p0['final']['details']['description'] && false !== strpos( $p0['final']['details']['description_html'], '<a href="https://show.example/">the show</a>' ) );
$p1 = PodPub_Adopt::plan( $l, array( 'html_notes' => 'yes' ) );
$e1 = $p1['final']['episodes'][0];
check( 'plan: with yes the cleaned HTML becomes the show notes (script removed), description still plain', false !== strpos( $e1['data']['show_notes'], '<a href="https://x.example/a">a link</a>' ) && false !== strpos( $e1['data']['show_notes'], '<li>a list</li>' ) && false === strpos( $e1['data']['show_notes'], 'script' ) && false === strpos( $e1['data']['description'], '<' ) );
check( 'plan: an episode with a plain description is not touched', '' === $p1['final']['episodes'][1]['data']['show_notes'] );
check( 'plan: the choice is not part of the confirmation hash', $p0['report']['hash'] === $p1['report']['hash'] && true === $p1['report']['html']['chosen'] );

// Commit with no.
$r0 = PodPub_Adopt::commit( $l, $p0['report']['hash'], array() );
$pid0 = $r0['id'];
$made0 = array_filter( $GLOBALS['posts'], function ( $x ) { return in_array( $x->post_type, array( 'post', 'page' ), true ); } );
$posts0 = array_filter( $made0, function ( $x ) { return 'post' === $x->post_type; } );
$page0  = array_filter( $made0, function ( $x ) { return 'page' === $x->post_type; } );
check( 'commit without the choice: the page and a post for each published episode are still made', 2 === count( $posts0 ) && 1 === count( $page0 ) );
$rich0 = array_values( array_filter( $posts0, function ( $x ) { return 'Rich one' === $x->post_title; } ) )[0]->post_content;
check( 'commit without the choice: the post is the plain description (no show notes were imported)', false !== strpos( $rich0, 'Notes with a link and' ) && false === strpos( $rich0, '<a href' ) );
check( 'commit without the choice: the page still shows the formatted show description', false !== strpos( array_values( $page0 )[0]->post_content, '<a href="https://show.example/">the show</a>' ) );
PodPub_Feeds::delete( $pid0, false );

// Commit with yes (a fresh copy of the feed).
file_put_contents( $F, feed_html( 'Rich Show' ) );
$GLOBALS['web']["$UP/rich/rich.xml"] = array( 'code' => 200, 'body' => file_get_contents( $F ) );
$l   = PodPub_Adopt::load( "$UP/rich/rich.xml" );
$r1  = PodPub_Adopt::commit( $l, $p0['report']['hash'], array( 'html_notes' => 'yes' ) );
check( 'commit with yes: adopted', ! is_wp_error( $r1 ) );
$pid = $r1['id'];
$ps  = PodPub_Posts::settings( $pid );
check( 'commit with yes: WordPress posts and the podcast page are on', true === $ps['enabled'] && true === $ps['page'] && $ps['page_id'] > 0 );
$eps = PodPub_Episodes::all( $pid );
$post_ids = array();
foreach ( $eps as $ep ) { $post_ids[ $ep->post_title ] = PodPub_Posts::post_for( $ep->ID ); }
check( 'commit with yes: every published episode has a post', $post_ids['Rich one'] > 0 && $post_ids['Plain two'] > 0 );
$pc = $GLOBALS['posts'][ $post_ids['Rich one'] ]->post_content;
check( 'commit with yes: the post content is the show notes, with the link and list', false !== strpos( $pc, 'a link</a>' ) && false !== strpos( $pc, '<li>a list</li>' ) );
check( 'commit with yes: a plain-description episode gets its description as the post content', false !== strpos( $GLOBALS['posts'][ $post_ids['Plain two'] ]->post_content, 'Just words.' ) );
$page = $GLOBALS['posts'][ $ps['page_id'] ]->post_content;
check( 'commit with yes: the podcast page shows the HTML description with its link', false !== strpos( $page, '<a href="https://show.example/">the show</a>' ) );
check( 'commit with yes: the report tells the owner posts were turned on', (bool) array_filter( $r1['warnings'], function ( $w ) { return false !== strpos( $w, 'A WordPress page for the podcast and 2 episode posts were made.' ); } ) );
$dd = PodPub_Details::get( $pid );
$san = PodPub_Details::sanitize( array_merge( $dd, array( 'description' => 'Changed words', 'explicit' => 'no', 'title' => 'Rich Show' ) ), $dd );
check( 'editing the show description clears the stored HTML version', '' === $san['data']['description_html'] && 'Changed words' === $san['data']['description'] );
check( 'feed: the show notes are written as content:encoded', false !== strpos( file_get_contents( $F ), '<content:encoded><![CDATA[<p>Notes with <a href="https://x.example/a">a link</a>' ) );

$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tmp, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
foreach ( $it as $f ) { ( $f->isDir() && ! $f->isLink() ) ? rmdir( $f ) : unlink( $f ); }
rmdir( $tmp );
exit( $fail );
