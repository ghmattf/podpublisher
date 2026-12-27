<?php
// Adopt a feed (0.12.0): read an existing feed, say what would be lost, keep the guids, write it back in place.
// Not a real WordPress: the few WordPress functions used are stood in for.
define( 'ABSPATH', __DIR__ );
define( 'PODPUB_VERSION', '0.26.0' );
require __DIR__ . '/stub_posts.php';
$tmp = sys_get_temp_dir() . '/podpub_af_' . getmypid();
$GLOBALS['opts']  = array();
$GLOBALS['meta']  = array();
$GLOBALS['next']  = 100;
$GLOBALS['posts'] = array();

function wp_upload_dir() { global $tmp; return array( 'basedir' => $tmp . '/uploads', 'baseurl' => 'https://example.com/wp-content/uploads' ); }
function wp_mkdir_p( $d ) { return is_dir( $d ) || mkdir( $d, 0755, true ); }
function get_option( $k, $d = false ) { return isset( $GLOBALS['opts'][ $k ] ) ? $GLOBALS['opts'][ $k ] : $d; }
function get_locale() { return 'en_AU'; }
function wp_timezone() { return new DateTimeZone( 'Australia/Melbourne' ); }
function get_post( $id ) { return isset( $GLOBALS['posts'][ $id ] ) ? $GLOBALS['posts'][ $id ] : null; }
function get_posts( $a ) { $o = array(); foreach ( $GLOBALS['posts'] as $p ) { if ( $p->post_type === $a['post_type'] && ( ! isset( $a['post_parent'] ) || (int) $p->post_parent === (int) $a['post_parent'] ) ) { $o[] = $p; } } return $o; }
function get_post_meta( $id, $k ) { return isset( $GLOBALS['meta'][ $id ][ $k ] ) ? $GLOBALS['meta'][ $id ][ $k ] : ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ $id ][ $k ] ); }
function wp_slash( $v ) { return $v; }
function wp_trim_words( $t, $n = 55 ) { return implode( ' ', array_slice( preg_split( '/\s+/', trim( strip_tags( $t ) ) ), 0, $n ) ); }
function wp_insert_post( $a ) { $id = $GLOBALS['next']++; $GLOBALS['posts'][ $id ] = (object) array_merge( array( 'ID' => $id, 'post_parent' => 0 ), $a ); return $id; }
function wp_update_post( $a ) { $GLOBALS['posts'][ $a['ID'] ]->post_title = $a['post_title']; }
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


function feed_xml( $title, $audio ) {
	return '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"><channel><title>' . $title . '</title><description>About ' . $title . '</description><language>en</language><itunes:explicit>no</itunes:explicit><itunes:author>Me</itunes:author><itunes:category text="Technology"/>'
		. '<item><title>First one</title><guid>g-1</guid><pubDate>Mon, 02 Mar 2026 10:00:00 +0000</pubDate><itunes:explicit>no</itunes:explicit><enclosure url="' . $audio . '" length="9" type="audio/mpeg"/></item></channel></rss>';
}
$UP  = 'https://example.com/wp-content/uploads';

// ---- A feed on its own in a folder: the folder is the podcast's folder ----
mkdir( "$tmp/uploads/solo/Ep_One", 0755, true );
file_put_contents( "$tmp/uploads/solo/Ep_One/one.mp3", 'ID3audio-bytes' );
$SOLO = "$tmp/uploads/solo/solo.xml";
file_put_contents( $SOLO, feed_xml( 'Solo Show', "$UP/solo/Ep_One/one.mp3" ) );
$GLOBALS['web']["$UP/solo/solo.xml"] = array( 'code' => 200, 'body' => file_get_contents( $SOLO ) );
$l = PodPub_Adopt::load( "$UP/solo/solo.xml" );
$p = PodPub_Adopt::plan( $l );
check( 'plan: a feed alone in its folder uses that folder (no subfolder)', ! is_wp_error( $p ) && $p['report']['target']['subfolder'] === false && $p['report']['target']['root'] === rtrim( dirname( realpath( $SOLO ) ), '/' ) && $p['report']['target']['root_url'] === "$UP/solo" );
check( 'plan: an episode whose audio is in <folder>/<file> there is matched', $p['report']['matched'] === 1 );
$res = PodPub_Adopt::commit( $l, $p['report']['hash'] );
check( 'commit: adopted', ! is_wp_error( $res ) );
$pid = $res['id'];
$eps = PodPub_Episodes::all( $pid );
$d   = PodPub_Episodes::details( $eps[0]->ID );
check( 'commit: the matched episode uses its existing folder and file, hosted here (no outside address)', PodPub_Episodes::dir_name( $eps[0]->ID ) === 'Ep_One' && $d['audio'] === 'one.mp3' && $d['external_url'] === '' && $d['audio_source'] === 'folder' && $d['audio_size'] === 14 );
check( 'commit: no new episode folder was made, and nothing was moved', glob( "$tmp/uploads/solo/*", GLOB_ONLYDIR ) === array( "$tmp/uploads/solo/Ep_One" ) && is_file( "$tmp/uploads/solo/Ep_One/one.mp3" ) );
check( 'commit: the feed still points at the same audio address', false !== strpos( file_get_contents( $SOLO ), 'url="' . $UP . '/solo/Ep_One/one.mp3"' ) );
$nid = PodPub_Episodes::import_record( $pid, 'A New Episode', PodPub_Episodes::defaults() );
check( 'new episode: its folder is made inside the adopted folder, Title_Case naming kept', ! is_wp_error( $nid ) && PodPub_Episodes::dir_name( $nid ) === 'A_New_Episode' && is_dir( "$tmp/uploads/solo/A_New_Episode" ) );
check( 'new episode: the folder is not made in the Podcast folder', ! is_dir( "$tmp/uploads/podpublisher/Solo_Show" ) );
check( 'new episode: its audio would be served from the adopted folder address', PodPub_Feeds::root_url( $pid ) . '/A_New_Episode' === "$UP/solo/A_New_Episode" );
$r = PodPub_Episodes::delete( $pid, $nid, false );
check( 'delete episode: files of an adopted folder are kept, with a warning', is_dir( "$tmp/uploads/solo/A_New_Episode" ) && (bool) array_filter( $r['warnings'], function ( $w ) { return false !== strpos( $w, 'were not deleted' ); } ) );
$del = PodPub_Feeds::delete( $pid, true );
check( 'delete podcast: nothing in the adopted folder is deleted', is_file( $SOLO ) && is_file( "$tmp/uploads/solo/Ep_One/one.mp3" ) && ! $del['files_deleted'] );

// ---- A shared folder: another feed file is there, so new episodes go in a subfolder ----
mkdir( "$tmp/uploads/shared", 0755, true );
$SH = "$tmp/uploads/shared/mine.xml";
file_put_contents( $SH, feed_xml( 'Shared Show', "$UP/shared/mine1.mp3" ) );
file_put_contents( "$tmp/uploads/shared/other.xml", feed_xml( 'Other', 'https://x.example/o.mp3' ) );
file_put_contents( "$tmp/uploads/shared/mine1.mp3", 'ID3audio' );
$GLOBALS['web']["$UP/shared/mine.xml"] = array( 'code' => 200, 'body' => file_get_contents( $SH ) );
$l = PodPub_Adopt::load( "$UP/shared/mine.xml" );
$p = PodPub_Adopt::plan( $l );
check( 'plan: a folder with other feed files is shared, so a subfolder is used', $p['report']['target']['subfolder'] === true && $p['report']['matched'] === 0 );
$res = PodPub_Adopt::commit( $l, $p['report']['hash'] );
$sid = $res['id'];
check( 'commit: the subfolder is named from the title, inside the shared folder', PodPub_Feeds::root_path( $sid ) === dirname( realpath( $SH ) ) . '/Shared_Show' && is_dir( "$tmp/uploads/shared/Shared_Show" ) && PodPub_Feeds::root_url( $sid ) === "$UP/shared/Shared_Show" );
check( 'commit: the feed stays where it was, and the other feed is untouched', false !== strpos( file_get_contents( $SH ), 'Shared Show' ) && false !== strpos( file_get_contents( "$tmp/uploads/shared/other.xml" ), '<title>Other</title>' ) );
$eps = PodPub_Episodes::all( $sid );
check( 'commit: an episode in a shared folder keeps its address, and no folder is invented', PodPub_Episodes::details( $eps[0]->ID )['external_url'] === "$UP/shared/mine1.mp3" );
$nid = PodPub_Episodes::import_record( $sid, 'Next One', PodPub_Episodes::defaults() );
check( 'new episode: made in the subfolder', is_dir( "$tmp/uploads/shared/Shared_Show/Next_One" ) );

// ---- A feed directly in the uploads folder is shared too ----
file_put_contents( "$tmp/uploads/top.xml", feed_xml( 'Top Show', 'https://x.example/t.mp3' ) );
$GLOBALS['web']["$UP/top.xml"] = array( 'code' => 200, 'body' => file_get_contents( "$tmp/uploads/top.xml" ) );
$p = PodPub_Adopt::plan( PodPub_Adopt::load( "$UP/top.xml" ) );
check( 'plan: a feed straight in the uploads folder gets a subfolder', $p['report']['target']['subfolder'] === true );

$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tmp, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
foreach ( $it as $f ) { ( $f->isDir() && ! $f->isLink() ) ? rmdir( $f ) : unlink( $f ); }
rmdir( $tmp );
echo $fail ? "SOME CHECKS FAILED\n" : "all ok\n";
exit( $fail );
