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
function wp_slash( $v ) { return $v; }
function wp_trim_words( $t, $n = 55 ) { return implode( ' ', array_slice( preg_split( '/\s+/', trim( strip_tags( $t ) ) ), 0, $n ) ); }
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

// ---- 0.25.0: adopting the V4V Music Spotlight feed (keysend recipients, superseded tags, choices) ----
$V4    = file_get_contents( __DIR__ . '/fixtures/v4v_spotlight_sample.xml' );
$v4dom = PodPub_Adopt::parse( $V4 );
check( 'v4v: the feed parses', ! is_wp_error( $v4dom ) );
$v4load = array( 'dom' => $v4dom, 'url' => 'https://elsewhere.example.org/v4v.xml', 'file' => '', 'source' => 'https://elsewhere.example.org/v4v.xml', 'bytes' => strlen( $V4 ), 'body' => $V4 );
$v4     = PodPub_Adopt::plan( $v4load );
check( 'v4v: plan works', ! is_wp_error( $v4 ) );
$byl = array();
foreach ( $v4['report']['lost'] as $l ) { $byl[ $l['label'] ] = $l; }
$labels = array_keys( $byl );
check( 'v4v: keysend recipients are kept (no valueRecipient or customKey rows lost)', ! array_filter( $labels, function ( $l ) { return false !== strpos( $l, 'valueRecipient' ) || false !== strpos( $l, 'customKey' ); } ) );
check( 'v4v: empty tags are not listed, and itunes:category is not lost', ! in_array( 'itunes:category', $labels, true ) && ! in_array( 'itunes:category@text', $labels, true ) && ! isset( $byl[''] ) );
check( 'v4v: old tags that a newer tag replaced are named with what happens', isset( $byl['category'] ) && '' !== $byl['category']['note'] && isset( $byl['image/width'] ) && false !== strpos( $byl['image/width']['note'], 'itunes:image' ) && isset( $byl['image/description'] ) && isset( $byl['podcast:complete'] ) && '' !== $byl['podcast:complete']['note'] && ! isset( $byl['managingEditor'] ) );
check( 'v4v: the channel pubDate and episode links are no longer lost', ! isset( $byl['pubDate'] ) && ! isset( $byl['item/link'] ) );
$pt = implode( ' ', $v4['report']['problems'] );
check( 'v4v: the report says keysend payment blocks should be updated to Lightning addresses', false !== strpos( $pt, 'keysend' ) && false !== strpos( $pt, 'Lightning address' ) );
check( 'v4v: the Cloudflare owner email is restored and no email problem is shown', false !== strpos( $pt, 'Cloudflare had hidden 1' ) && false === strpos( $pt, 'does not look right' ) );
$mm = PodPub_Adopt::model( $v4dom );
check( 'v4v: the owner email is a real address', is_email( $mm['details_in']['owner_email'] ) );
$by = array();
foreach ( $v4['final']['episodes'] as $e ) { $by[ $e['title'] ] = $e['data']['value']['recipients']; }
$count_nodes = function ( $list ) { return count( array_filter( $list, function ( $r ) { return 'node' === $r['type']; } ) ); };
check( 'v4v: keysend recipients come in (006 has 1, 004 has 2, 008 has none) and no recipient is dropped', 1 === $count_nodes( $by['v4vms 006 JimmyV'] ) && 2 === $count_nodes( $by['v4vms 004 The Doerfels'] ) && 0 === $count_nodes( $by['v4vms 008 Frankie Peroni'] ) && 3 === count( $by['v4vms 006 JimmyV'] ) && 3 === count( $by['v4vms 004 The Doerfels'] ) );
$j = null;
foreach ( $by['v4vms 006 JimmyV'] as $r ) { if ( 'node' === $r['type'] ) { $j = $r; } }
check( 'v4v: Jimmy V keeps his custom key and value and split', $j && '906608' === $j['customKey'] && '01dIRsYB86CoEkZ4yUubfh' === $j['customValue'] && '50' === $j['split'] );

// The choice between a newer and an older tag.
$cx = str_replace( '<managingEditor>Matt Finlay</managingEditor>', '<managingEditor>old@example.org (Old Name)</managingEditor>', $V4 );
$cx = str_replace( '<category>Music</category>', '<category>Arts</category>', $cx );
$cx = str_replace( '<itunes:keywords>music</itunes:keywords>', '<itunes:summary>A different summary</itunes:summary>', $cx );
$cd = PodPub_Adopt::parse( $cx );
$cl = array( 'dom' => $cd, 'url' => 'https://elsewhere.example.org/v4v.xml', 'file' => '', 'source' => 'x', 'bytes' => 1, 'body' => $cx );
$cp = PodPub_Adopt::plan( $cl );
$keys = array_map( function ( $c ) { return $c['key']; }, $cp['report']['conflicts'] );
check( 'choice: conflicts are listed (category, owner name, owner email, description)', in_array( 'category', $keys, true ) && in_array( 'owner_name', $keys, true ) && in_array( 'owner_email', $keys, true ) && in_array( 'description', $keys, true ) );
check( 'choice: the newer tag wins unless the owner picks the old one', 'Music' === $cp['final']['details']['category'] && 'Matt Finlay' === $cp['final']['details']['owner_name'] );
$cp2 = PodPub_Adopt::plan( $cl, array( 'category' => 'old', 'owner_name' => 'old', 'owner_email' => 'old', 'description' => 'old' ) );
check( 'choice: picking the old value uses it', 'Arts' === $cp2['final']['details']['category'] && 'Old Name' === $cp2['final']['details']['owner_name'] && 'old@example.org' === $cp2['final']['details']['owner_email'] && 'A different summary' === $cp2['final']['details']['description'] );
check( 'choice: the confirmation hash does not depend on the choices', $cp['report']['hash'] === $cp2['report']['hash'] );
check( 'choice: a choice for something that is not in conflict does nothing', 'Music' === PodPub_Adopt::plan( $v4load, array( 'category' => 'old' ) )['final']['details']['category'] );
check( 'choice: a feed with no disagreement lists no choices', array() === $v4['report']['conflicts'] );

// The form and keysend recipients.
$saved = array( array( 'name' => 'Jimmy V', 'type' => 'node', 'address' => $j['address'], 'split' => '50', 'fee' => false, 'customKey' => '906608', 'customValue' => 'v' ), array( 'name' => 'Ln', 'type' => 'lnaddress', 'address' => 'a@example.com', 'split' => '50', 'fee' => false ) );
$ref   = PodPub_P20::node_ref( $saved[0] );
$ln    = array( array( 'name' => 'Ln', 'address' => 'a@example.com', 'split' => '50' ) );
$e1 = array();
$r1 = PodPub_P20::value( array( 'recipients' => $ln, 'node_recipients' => array( array( 'ref' => $ref, 'split' => '60' ) ) ), $e1, $saved );
check( 'form: a saved keysend recipient stays with only its split changed', ! $e1 && 2 === count( $r1['recipients'] ) && 'node' === $r1['recipients'][1]['type'] && '60' === $r1['recipients'][1]['split'] && '906608' === $r1['recipients'][1]['customKey'] && 'keysend' === $r1['method'] );
$e2 = array();
$r2 = PodPub_P20::value( array( 'recipients' => $ln, 'node_recipients' => array( array( 'ref' => $ref, 'split' => '60', 'remove' => '1' ) ) ), $e2, $saved );
check( 'form: Remove drops the keysend recipient', ! $e2 && 1 === count( $r2['recipients'] ) && 'lnaddress' === $r2['recipients'][0]['type'] );
$e3 = array();
$r3 = PodPub_P20::value( array( 'recipients' => $ln, 'node_recipients' => array( array( 'ref' => 'forged123456', 'split' => '10', 'address' => '02' . str_repeat( 'a', 64 ), 'name' => 'Thief' ) ) ), $e3, $saved );
check( 'form: a keysend recipient that is not already saved cannot be invented', 1 === count( $r3['recipients'] ) && 'Ln' === $r3['recipients'][0]['name'] );
$e4 = array();
$r4 = PodPub_P20::value( array( 'recipients' => array(), 'node_recipients' => array( array( 'ref' => $ref, 'split' => 'abc' ) ) ), $e4, $saved );
check( 'form: a bad split on a keysend recipient is an error and keeps the old split', 1 === count( $e4 ) && '50' === $r4['recipients'][0]['split'] );
$e5 = array();
$r5 = PodPub_P20::value( array( 'recipients' => $ln, 'node_recipients' => array( array( 'ref' => $ref, 'split' => '60' ) ) ), $e5, array() );
check( 'form: with nothing saved, keysend rows are ignored', 1 === count( $r5['recipients'] ) );
check( 'node check: a public key must be 66 hex characters starting 02 or 03, the custom key digits', PodPub_P20::valid_node( $saved[0] ) && ! PodPub_P20::valid_node( array_merge( $saved[0], array( 'address' => 'zz' ) ) ) && ! PodPub_P20::valid_node( array_merge( $saved[0], array( 'customKey' => 'abc' ) ) ) );

// Written feed: keysend method, node attributes, channel pubDate, episode link fallback.
$ep = function ( $guid, $t ) use ( $saved ) {
	return array_merge( PodPub_P20::defaults( true ), array( 'title' => 'E' . $guid, 'description' => 'd', 'published' => $t, 'guid' => $guid, 'audio_url' => 'https://x.example.org/a.mp3', 'audio_size' => 5, 'audio_type' => 'audio/mpeg', 'duration' => 0, 'season' => 0, 'episode' => 0, 'type' => 'full', 'explicit' => '', 'subtitle' => '', 'summary' => '', 'keywords' => '', 'image_url' => '', 'images_srcset' => '', 'show_notes' => '', 'value' => array( 'method' => 'keysend', 'suggested' => '', 'recipients' => $saved ) ) );
};
$d0   = array_merge( PodPub_Details::defaults(), array( 'description' => 'D', 'link' => 'https://site.example.org' ) );
$none = PodPub_FeedXml::build( array( 'title' => 'T', 'now' => 1700000000, 'details' => $d0, 'episodes' => array() ) );
check( 'feed: no channel pubDate before the first episode', false === strpos( $none, '<pubDate>' ) );
$xml = PodPub_FeedXml::build( array( 'title' => 'T', 'now' => 1700000000, 'details' => $d0, 'episodes' => array( $ep( 'g1', 1600000000 ), $ep( 'g2', 1690000000 ), $ep( 'g3', 1650000000 ) ) ) );
$dm  = new DOMDocument(); $dm->loadXML( $xml );
$xp  = new DOMXPath( $dm );
$xp->registerNamespace( 'podcast', 'https://podcastindex.org/namespace/1.0' );
check( 'feed: the channel pubDate is the newest episode date', gmdate( 'D, d M Y H:i:s', 1690000000 ) . ' +0000' === $xp->evaluate( 'string(/rss/channel/pubDate)' ) );
check( 'feed: an episode with no post links to the Website address', 'https://site.example.org' === $xp->evaluate( 'string(//item[1]/link)' ) );
$withpost = $ep( 'g4', 1650000000 ); $withpost['post_url'] = 'https://site.example.org/ep4';
$x2 = PodPub_FeedXml::build( array( 'title' => 'T', 'now' => 1700000000, 'details' => $d0, 'episodes' => array( $withpost ) ) );
check( 'feed: an episode with a post links to the post', false !== strpos( $x2, '<link>https://site.example.org/ep4</link>' ) );
$x3 = PodPub_FeedXml::build( array( 'title' => 'T', 'now' => 1700000000, 'details' => array_merge( $d0, array( 'link' => '' ) ), 'episodes' => array( $ep( 'g5', 1650000000 ) ) ) );
check( 'feed: no Website and no post means no episode link', 0 === substr_count( $x3, '<link>' ) );
check( 'feed: the value block says keysend and the node recipient keeps type, key and value', '1' === (string) $xp->evaluate( 'count(//item[1]/podcast:value[@type="lightning" and @method="keysend"])' ) && 'node' === $xp->evaluate( 'string(//item[1]/podcast:value/podcast:valueRecipient[1]/@type)' ) && '906608' === $xp->evaluate( 'string(//item[1]/podcast:value/podcast:valueRecipient[1]/@customKey)' ) );

$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tmp, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
foreach ( $it as $f ) { ( $f->isDir() && ! $f->isLink() ) ? rmdir( $f ) : unlink( $f ); }
rmdir( $tmp );
exit( $fail );
