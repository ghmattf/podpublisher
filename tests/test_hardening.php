<?php
// 0.24.4: HTML transcripts, shortcodes, Podcast Index notice (stubbed WordPress).

define( 'ABSPATH', __DIR__ );
define( 'PODPUB_VERSION', '0.12.0' );
$tmp = sys_get_temp_dir() . '/podpub_hd_' . getmypid();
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
function wp_insert_post( $a ) { $id = $GLOBALS['next']++; $GLOBALS['posts'][ $id ] = (object) array_merge( array( 'ID' => $id, 'post_parent' => 0 ), $a ); return $id; }
function wp_update_post( $a ) { $GLOBALS['posts'][ $a['ID'] ]->post_title = $a['post_title']; }
function wp_delete_post( $id ) { unset( $GLOBALS['posts'][ $id ], $GLOBALS['meta'][ $id ] ); }
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }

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

foreach ( array( 'settings', 'storage', 'p20', 'images', 'details', 'posts', 'chunks', 'episodes', 'feedxml', 'feeds', 'adopt', 'index' ) as $c ) { require __DIR__ . "/../plugin/includes/class-podpub-$c.php"; }

$fail = 0;
function check( $name, $ok ) { global $fail; echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n"; if ( ! $ok ) { $fail = 1; } }
function put( $path, $bytes ) { file_put_contents( $path, $bytes ); return $path; }
function up( $path, $name ) { return array( 'error' => UPLOAD_ERR_OK, 'tmp_name' => $path, 'name' => $name ); }

function home_url() { return 'https://example.com'; }
function site_url() { return 'https://example.com'; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }

// A stand-in for wp_kses that keeps only the allowed tags and, on them, only the allowed attributes.
function wp_kses( $h, $allowed, $protocols = array() ) {
	return preg_replace_callback( '#<(/?)([a-z0-9]+)([^>]*)>#i', function ( $m ) use ( $allowed, $protocols ) {
		$tag = strtolower( $m[2] );
		if ( ! isset( $allowed[ $tag ] ) ) { return ''; }
		if ( '/' === $m[1] ) { return "</$tag>"; }
		$out = '';
		if ( preg_match_all( '#([a-z-]+)\s*=\s*"([^"]*)"#i', $m[3], $a, PREG_SET_ORDER ) ) {
			foreach ( $a as $at ) {
				if ( ! isset( $allowed[ $tag ][ strtolower( $at[1] ) ] ) ) { continue; }
				if ( 'href' === strtolower( $at[1] ) && ! preg_match( '#^(https?|mailto):#i', $at[2] ) ) { continue; }
				$out .= ' ' . strtolower( $at[1] ) . '="' . $at[2] . '"';
			}
		}
		return "<$tag$out>";
	}, $h );
}
function add_query_arg( $k, $v, $u ) { return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . $k . '=' . $v; }
$GLOBALS['calls'] = array();
function wp_safe_remote_get( $u, $a = array() ) { $GLOBALS['calls'][] = $u; return isset( $GLOBALS['reply'] ) ? $GLOBALS['reply'] : array( 'code' => 200, 'body' => '{"status":"true"}' ); }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
mkdir( $tmp, 0755, true );

// ---- Finding 3: HTML transcripts ----
$h = put( "$tmp/t.html", '<h2>Hello</h2><script>alert(1)</script><p onclick="x()">Line <a href="javascript:alert(1)">bad</a> <a href="https://example.org/">good</a></p><iframe src="https://evil"></iframe><style>p{}</style>' );
$i = PodPub_Episodes::inspect_transcript( $h, 'talk.html' );
$c = file_get_contents( $h );
check( '3: an HTML transcript is accepted and cleaned', ! is_wp_error( $i ) && 'html' === $i['ext'] );
check( '3: scripts, styles, iframes and event attributes are gone', false === stripos( $c, 'script' ) && false === stripos( $c, 'alert' ) && false === stripos( $c, 'onclick' ) && false === stripos( $c, 'iframe' ) && false === stripos( $c, '<style' ) );
check( '3: javascript: links are dropped, https links and the text stay', false === stripos( $c, 'javascript' ) && false !== strpos( $c, 'href="https://example.org/"' ) && false !== strpos( $c, 'Hello' ) );
$e = PodPub_Episodes::inspect_transcript( put( "$tmp/e.html", '<script>alert(1)</script><p> </p>' ), 'e.html' );
check( '3: an HTML file with nothing left after cleaning is refused', is_wp_error( $e ) );
$t = put( "$tmp/t.txt", 'plain <script>kept as text</script>' );
check( '3: a plain text transcript is left exactly as it was', ! is_wp_error( PodPub_Episodes::inspect_transcript( $t, 't.txt' ) ) && 'plain <script>kept as text</script>' === file_get_contents( $t ) );
$f2 = put( "$tmp/f.html", '<p onmouseover="x()">ok</p>' );
check( '3: clean_html_file works on a file already in a folder', PodPub_Episodes::clean_html_file( $f2 ) && '<p>ok</p>' === file_get_contents( $f2 ) );

// ---- Finding 5: shortcodes ----
$n = PodPub_Posts::neutralise_shortcodes( '<p>[gallery ids="1,2"] and [embed]http://x[/embed]</p>' );
check( '5: square brackets become HTML codes so shortcodes cannot run', false === strpos( $n, '[' ) && false === strpos( $n, ']' ) && false !== strpos( $n, '&#91;gallery' ) );
check( '5: text without brackets is unchanged', '<p>Plain</p>' === PodPub_Posts::neutralise_shortcodes( '<p>Plain</p>' ) );

// ---- Chunk folder stub for nginx ----
$cd = PodPub_Chunks::dir();
$rp = new ReflectionMethod( 'PodPub_Chunks', 'ready' ); $rp->setAccessible( true ); $rp->invoke( null );
check( 'chunks: the staging folder gets index.html, index.php and .htaccess', is_file( "$cd/index.html" ) && is_file( "$cd/index.php" ) && is_file( "$cd/.htaccess" ) && false === strpos( file_get_contents( "$cd/index.php" ), 'eval' ) );

// ---- Podcast Index notice and button ----
$pid = PodPub_Feeds::create( 'Show' );
check( 'index: no prompt before a feed file has been written', ! PodPub_Index::needs_notice( $pid ) );
$r = PodPub_Index::notify( $pid );
check( 'index: pressing the button before the feed is written is refused and sends nothing', is_wp_error( $r ) && ! $GLOBALS['calls'] );
update_post_meta( $pid, PodPub_Feeds::META_FEED_SHA, 'aaa' );
check( 'index: a written feed that was never announced prompts the owner', PodPub_Index::needs_notice( $pid ) );
check( 'index: the prompt alone sends nothing', ! $GLOBALS['calls'] );
$r = PodPub_Index::notify( $pid );
$u = PodPub_Feeds::feed_target( $pid )['url'];
check( 'index: the button asks Podcast Index (keyless pubnotify) with the feed address', ! is_wp_error( $r ) && 1 === count( $GLOBALS['calls'] ) && 0 === strpos( $GLOBALS['calls'][0], 'https://api.podcastindex.org/api/1.0/hub/pubnotify?url=' . rawurlencode( $u ) ) );
check( 'index: after notifying, no prompt until the feed changes', ! PodPub_Index::needs_notice( $pid ) && (int) get_post_meta( $pid, PodPub_Index::META_AT ) > 0 );
update_post_meta( $pid, PodPub_Feeds::META_FEED_SHA, 'bbb' );
check( 'index: a changed feed prompts again', PodPub_Index::needs_notice( $pid ) );
$GLOBALS['reply'] = array( 'code' => 500, 'body' => '' );
$r = PodPub_Index::notify( $pid );
check( 'index: a failed notice is reported and the prompt stays', is_wp_error( $r ) && PodPub_Index::needs_notice( $pid ) );
$GLOBALS['reply'] = new WP_Error( 'x', 'timeout' );
check( 'index: an unreachable Podcast Index is reported plainly', is_wp_error( PodPub_Index::notify( $pid ) ) );

$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tmp, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
foreach ( $it as $f ) { ( $f->isDir() && ! $f->isLink() ) ? rmdir( $f ) : unlink( $f ); }
rmdir( $tmp );
exit( $fail );
