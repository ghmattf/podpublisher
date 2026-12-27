<?php
// Adopt a feed screen and confirm handler (0.12.0), with stand-in WordPress functions.
// Not a real WordPress: the few WordPress functions used are stood in for.
define( 'ABSPATH', __DIR__ );
define( 'PODPUB_VERSION', '0.12.0' );
require __DIR__ . '/stub_posts.php';
$tmp = sys_get_temp_dir() . '/podpub_ad_' . getmypid();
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

foreach ( array( 'settings', 'storage', 'p20', 'images', 'details', 'posts', 'chunks', 'episodes', 'feedxml', 'feeds', 'geo', 'adopt', 'index', 'admin' ) as $c ) { require __DIR__ . "/../plugin/includes/class-podpub-$c.php"; }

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


set_error_handler( function ( $no, $str, $file, $line ) { echo "FAIL PHP error: $str ($file:$line)\n"; exit( 1 ); } );
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html__( $s ) { return $s; }
function esc_textarea( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected' : ''; }
function checked( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' checked' : ''; }
function admin_url( $p = '' ) { return 'https://example.com/wp-admin/' . $p; }
function add_query_arg( $a, $u, $v = null ) { if ( ! is_array( $a ) ) { $a = array( $a => $u ); $u = $v; } return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . http_build_query( $a ); }
function wp_nonce_field() { echo '<input type="hidden" name="_wpnonce" value="n">'; }
function submit_button( $t = 'Save', $type = 'primary', $name = 'submit', $wrap = true ) { echo '<button class="' . $type . '">' . esc_html( $t ) . '</button>'; }
function get_users( $a ) { return array( (object) array( 'ID' => 3, 'display_name' => 'Ann Author' ) ); }
function get_categories( $a ) { return array( (object) array( 'term_id' => 7, 'name' => 'News' ) ); }
function get_edit_post_link( $id ) { return 'https://example.com/wp-admin/post.php?post=' . $id; }
function current_user_can() { return ! isset( $GLOBALS['can'] ) || $GLOBALS['can']; }
function get_current_user_id() { return 1; }
function get_transient( $k ) { return isset( $GLOBALS['trans'][ $k ] ) ? $GLOBALS['trans'][ $k ] : false; }
function set_transient( $k, $v ) { $GLOBALS['trans'][ $k ] = $v; }
function delete_transient( $k ) { unset( $GLOBALS['trans'][ $k ] ); }
function wp_unslash( $v ) { return $v; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function check_admin_referer( $a ) { if ( ! empty( $GLOBALS['bad_nonce'] ) ) { throw new Exception( 'nonce' ); } return true; }
function wp_die( $m = '', $c = 0 ) { throw new Exception( 'die ' . $c ); }
class Redirect extends Exception { public $to; }
function wp_safe_redirect( $u ) { $e = new Redirect( 'redirect' ); $e->to = $u; throw $e; }
function add_action() {}
function wp_create_nonce( $a = '' ) { return 'n'; }
function wp_json_encode( $v ) { return json_encode( $v ); }
$GLOBALS['trans'] = array();
function screen( $src ) { $_GET = array( 'page' => 'podpublisher', 'action' => 'import' ); if ( '' !== $src ) { $_GET['podpub_source'] = $src; $_GET['_wpnonce'] = 'n'; } ob_start(); PodPub_Admin::render_list(); return ob_get_clean(); }
function create_now( $pid ) { $_POST = array( 'podpub_id' => $pid ); try { PodPub_Admin::handle_create_podcast(); } catch ( Redirect $r ) { return $r->to; } return 'no redirect'; }
function confirm( $post ) { $_POST = $post; try { PodPub_Admin::handle_adopt_confirm(); } catch ( Redirect $r ) { return $r->to; } return 'no redirect'; }

mkdir( "$tmp/uploads/old", 0755, true );
$FIX = file_get_contents( __DIR__ . '/fixtures/adopt_feed.xml' );
$OLD = "$tmp/uploads/old/show.xml";
$OLDURL = 'https://example.com/wp-content/uploads/old/show.xml';
file_put_contents( $OLD, $FIX );

$h = screen( '' );
check( 'screen: the button and heading say Adopt a feed, not Import', false !== strpos( $h, 'Adopt a feed' ) && false === strpos( $h, 'Import podcast' ) );
check( 'screen: has a source box and a Check feed button, and no report yet', false !== strpos( $h, 'name="podpub_source"' ) && false !== strpos( $h, 'Check feed' ) && false === strpos( $h, 'Adopt this feed' ) );

$h = screen( $OLD );
check( 'report: shows the title, counts and the in-place note with the address', false !== strpos( $h, 'Review feed details' ) && false === strpos( $h, 'Adopt this feed' ) && false === strpos( $h, 'I have read the list above' ) && false !== strpos( $h, 'in place' ) && false !== strpos( $h, esc_html( $OLDURL ) ) && false !== strpos( $h, 'episodes found' ) );
check( 'report: shows a preview of the show art', false !== strpos( $h, '<img src="https://oldshow.example.com/cover.png"' ) );
check( 'report: the lost-tags table is shown and there is no checkbox to tick', false !== strpos( $h, 'would be lost' ) && false === strpos( $h, 'type="checkbox" name="podpub_confirm"' ) && false !== strpos( $h, 'name="podpub_confirm" value="1"' ) );
check( 'report: hidden source and hash are in the confirm form', false !== strpos( $h, 'name="podpub_source" value="' . esc_attr( $OLD ) . '"' ) && 1 === preg_match( '/name="podpub_hash" value="[0-9a-f]{20}"/', $h ) );
check( 'report: nothing was created by only checking', array() === get_posts( array( 'post_type' => 'podpub_feed' ) ) );

$h = screen( "$tmp/nope.xml" );
check( 'screen: a bad source shows a plain error and no confirm form', false !== strpos( $h, 'notice-error' ) && false === strpos( $h, 'Adopt this feed' ) );
$h = screen( '<script>alert(1)</script>' );
check( 'screen: the source is escaped when shown back', false === strpos( $h, '<script>alert' ) );
$GLOBALS['bad_nonce'] = true;
$threw = false; try { screen( $OLD ); } catch ( Exception $e ) { $threw = true; ob_end_clean(); }
check( 'screen: checking a feed needs a valid nonce', $threw );
$GLOBALS['bad_nonce'] = false;

// ---- Confirm handler ----
$loaded = PodPub_Adopt::load( $OLD ); $plan = PodPub_Adopt::plan( $loaded ); $hash = $plan['report']['hash'];
$GLOBALS['can'] = false;
$threw = false; try { confirm( array( 'podpub_source' => $OLD, 'podpub_hash' => $hash, 'podpub_confirm' => '1' ) ); } catch ( Exception $e ) { $threw = ( 'die 403' === $e->getMessage() ); }
check( 'confirm: refused without the capability', $threw && array() === get_posts( array( 'post_type' => 'podpub_feed' ) ) );
$GLOBALS['can'] = true;
$GLOBALS['bad_nonce'] = true;
$threw = false; try { confirm( array( 'podpub_source' => $OLD, 'podpub_hash' => $hash, 'podpub_confirm' => '1' ) ); } catch ( Exception $e ) { $threw = true; }
check( 'confirm: refused with a bad nonce', $threw && array() === get_posts( array( 'post_type' => 'podpub_feed' ) ) );
$GLOBALS['bad_nonce'] = false;
$to = confirm( array( 'podpub_source' => $OLD, 'podpub_hash' => 'deadbeef', 'podpub_confirm' => '1' ) );
$n  = get_transient( 'podpub_notice_1' );
check( 'confirm: a wrong hash adopts nothing and says to check again', ! empty( $n['adopt_error'] ) && false !== strpos( $n['adopt_error'], 'Nothing was changed' ) && array() === get_posts( array( 'post_type' => 'podpub_feed' ) ) );
delete_transient( 'podpub_notice_1' );
$to = confirm( array( 'podpub_source' => $OLD, 'podpub_hash' => $hash, 'podpub_confirm' => '1' ) );
$n  = get_transient( 'podpub_notice_1' );
$pods = get_posts( array( 'post_type' => 'podpub_feed' ) );
check( 'confirm: with the right hash and tick the podcast is set up (not created) and the owner goes to its first step', 1 === count( $pods ) && false !== strpos( $to, 'podpublisher-feed-' . $pods[0]->ID ) && false !== strpos( $to, 'step=details' ) && ! empty( $n['staged'] ) && PodPub_Feeds::is_pending( $pods[0]->ID ) );
check( 'confirm: nothing written yet: the old feed is untouched, no backup, no pages or posts, no folder or marker', file_get_contents( $OLD ) === $FIX && ! file_exists( $OLD . '.bak' ) && array() === get_posts( array( 'post_type' => 'page' ) ) && ! file_exists( $tmp . '/uploads/old/' . PodPub_Storage::MARKER ) );
$pid = $pods[0]->ID;
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'wizard: the first step shows Nothing has been written yet, the steps, Save and continue, and Discard', false !== strpos( $h, 'Nothing has been written yet' ) && false !== strpos( $h, '1. Details' ) && false !== strpos( $h, '5. Feed and files' ) && false !== strpos( $h, 'Save and continue' ) && false !== strpos( $h, 'Discard this set-up' ) && false === strpos( $h, 'Save and write feed' ) && false === strpos( $h, 'Delete podcast' ) );
check( 'wizard: the Details step previews the show art', false !== strpos( $h, '<img src="https://oldshow.example.com/cover.png" alt="Show art"' ) );
check( 'wizard: later steps are not open yet', false !== strpos( $h, 'aria-disabled="true">2. Podcasting 2.0' ) );
$_GET = array( 'step' => 'feed' );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'wizard: asking for a later step shows the first one instead', false !== strpos( $h, 'Save and continue' ) && false === strpos( $h, '>Create podcast</h2>' ) );
// Saving a step stores it, writes nothing and moves on.
$dd = PodPub_Details::get( $pid );
$_POST = array( 'podpub_id' => $pid, 'podpub' => array( 'title' => $pods[0]->post_title, 'description' => 'Wizard description', 'language' => $dd['language'], 'explicit' => 'no', 'type' => 'episodic', 'author' => 'A', 'desc_mode' => 'full' ) ); $_FILES = array();
try { PodPub_Admin::handle_save_details(); } catch ( Redirect $r ) { $to = $r->to; }
check( 'wizard: Save and continue stores the details, goes to step 2 and writes nothing', 'Wizard description' === PodPub_Details::get( $pid )['description'] && false !== strpos( $to, 'step=p20' ) && file_get_contents( $OLD ) === $FIX && PodPub_Feeds::is_pending( $pid ) );
$_GET = array( 'step' => 'p20' );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'wizard: step 2 is open after step 1 is saved', false !== strpos( $h, 'name="podpub_p20' ) );
$_POST = array( 'podpub_id' => $pid, 'podpub_p20' => array() );
try { PodPub_Admin::handle_save_p20(); } catch ( Redirect $r ) { $to = $r->to; }
check( 'wizard: Podcasting 2.0 step stores and goes to the WordPress posts step', false !== strpos( $to, 'step=posts' ) && file_get_contents( $OLD ) === $FIX );
$_POST = array( 'podpub_id' => $pid, 'podpub_posts' => array( 'enabled' => '1', 'page' => '1' ) );
try { PodPub_Admin::handle_save_posts(); } catch ( Redirect $r ) { $to = $r->to; }
check( 'wizard: the posts step goes to Review episodes and makes no page or post', false !== strpos( $to, 'step=episodes' ) && array() === get_posts( array( 'post_type' => 'page' ) ) );
$_GET = array( 'step' => 'episodes' );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'wizard: Review episodes lists the episodes, offers no Add episode or live form, and continues to the last step', false === strpos( $h, 'Add episode' ) && false !== strpos( $h, 'Continue' ) );
$eps0 = PodPub_Episodes::all( $pid );
$pp = PodPub_Feeds::pending_raw( $pid ); $pp['episode_images'][ $eps0[0]->ID ] = 'https://feed.example/ep1.jpg'; PodPub_Feeds::set_pending( $pid, $pp );
$_GET = array( 'step' => 'episodes' );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'wizard: the review list shows the episode picture from the feed', false !== strpos( $h, 'src="https://feed.example/ep1.jpg"' ) );
$pp['episode_images'][ $eps0[0]->ID ] = 'javascript:alert(1)'; PodPub_Feeds::set_pending( $pid, $pp );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'wizard: a picture address that is not http(s) is not shown', false === strpos( $h, 'javascript:' ) );
$pp['episode_images'][ $eps0[0]->ID ] = 'https://feed.example/ep1.jpg'; PodPub_Feeds::set_pending( $pid, $pp );
$_GET = array( 'episode' => (string) $eps0[0]->ID );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'wizard: an episode opens read-only (whole form disabled, view only note)', false !== strpos( $h, '<fieldset disabled' ) && false !== strpos( $h, 'View only' ) );
check( 'wizard: the read-only episode shows the picture from the feed and says when it is saved', false !== strpos( $h, 'src="https://feed.example/ep1.jpg"' ) && false !== strpos( $h, 'when you press Create podcast' ) );
check( 'wizard: the view-only episode has no Save episode, Save as draft or Delete episode', false === strpos( $h, 'Save episode' ) && false === strpos( $h, 'Save as draft' ) && false === strpos( $h, 'Delete episode' ) );
$_POST = array( 'podpub_id' => $pid ); $threw = false;
try { PodPub_Admin::handle_save_episode(); } catch ( Redirect $r ) { $threw = false !== strpos( $r->to, 'step=feed' ); } catch ( Exception $e ) { $threw = true; }
check( 'wizard: saving an episode is refused while the podcast is not created', $threw );
$_GET = array( 'step' => 'feed' );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'wizard: the last step has Create podcast with the in-place rewrite and backup warning, and no Delete podcast', false !== strpos( $h, 'value="podpub_create_podcast"' ) && false !== strpos( $h, 'Create podcast</button>' ) && false !== strpos( $h, 'rewrites the existing feed file in place' ) && false !== strpos( $h, '.bak' ) && false === strpos( $h, 'Delete podcast' ) );
check( 'wizard: feed write is refused while pending', is_wp_error( PodPub_FeedXml::write( $pid, true ) ) && file_get_contents( $OLD ) === $FIX );
$_GET = array();
$to = create_now( $pid );
$n  = get_transient( 'podpub_notice_1' );
check( 'create: Create podcast makes it, writes the feed in place with a backup, and goes to the podcast page', ! PodPub_Feeds::is_pending( $pid ) && file_exists( $OLD . '.bak' ) && file_get_contents( $OLD . '.bak' ) === $FIX && false !== strpos( file_get_contents( $OLD ), 'PodPublisher' ) && false !== strpos( $to, 'podpublisher-feed-' . $pid ) && ! empty( $n['adopted'] ) );
check( 'create: the page and the posts were made as chosen', array() !== get_posts( array( 'post_type' => 'page' ) ) );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'podcast page: shows the created notice and the kept feed address', false !== strpos( $h, 'Podcast created' ) && false !== strpos( $h, esc_html( $OLDURL ) ) && false !== strpos( $h, 'Delete podcast' ) );

// ---- New podcast uses the same set-up ----
$_POST = array( 'podpub_title' => 'Brand New Show' ); $_GET = array(); $to = '';
try { PodPub_Admin::handle_create(); } catch ( Redirect $r ) { $to = $r->to; }
$np = get_posts( array( 'post_type' => 'podpub_feed', 'title' => 'Brand New Show' ) );
preg_match( '/podpublisher-feed-(\d+)/', $to, $im ); $nid2 = isset( $im[1] ) ? (int) $im[1] : 0;
$ndir = PodPub_Storage::base_path() . '/' . PodPub_Feeds::dir_name( $nid2 );
check( 'new podcast: only a record is made, in set-up, and the owner goes to the first step', $nid2 > 0 && PodPub_Feeds::is_pending( $nid2 ) && false !== strpos( $to, 'step=details' ) && ! empty( PodPub_Feeds::pending_raw( $nid2 )['new'] ) );
check( 'new podcast: no folder, marker or feed is made yet', ! is_dir( $ndir ) && ! file_exists( $ndir . '/' . PodPub_Storage::MARKER ) );
$_GET = array( 'step' => 'details' );
ob_start(); PodPub_Admin::render_feed( $nid2 ); $h = ob_get_clean();
check( 'new podcast: steps are Details, Podcasting 2.0, WordPress posts and Feed and files (no Review episodes with no episodes)', false !== strpos( $h, '1. Details' ) && false !== strpos( $h, '4. Feed and files' ) && false === strpos( $h, 'Review episodes' ) && false !== strpos( $h, 'You can add the show art after the podcast has been created.' ) );
$_POST = array( 'podpub_id' => $nid2, 'podpub' => array( 'title' => 'Brand New Show', 'description' => 'A new show.', 'language' => 'en', 'explicit' => 'no', 'type' => 'episodic', 'author' => 'Me', 'desc_mode' => 'full' ) ); $_FILES = array();
try { PodPub_Admin::handle_save_details(); } catch ( Redirect $r ) { $to = $r->to; }
check( 'new podcast: Save and continue on Details goes to Podcasting 2.0', false !== strpos( $to, 'step=p20' ) );
$_POST = array( 'podpub_id' => $nid2, 'podpub_p20' => array() );
try { PodPub_Admin::handle_save_p20(); } catch ( Redirect $r ) { $to = $r->to; }
$_POST = array( 'podpub_id' => $nid2, 'podpub_posts' => array( 'enabled' => '1', 'page' => '1' ) );
try { PodPub_Admin::handle_save_posts(); } catch ( Redirect $r ) { $to = $r->to; }
check( 'new podcast: after the posts step the next step is Feed and files (the review step is skipped)', false !== strpos( $to, 'step=feed' ) && ! is_dir( $ndir ) );
$_GET = array( 'step' => 'feed' );
ob_start(); PodPub_Admin::render_feed( $nid2 ); $h = ob_get_clean();
check( 'new podcast: the last step has Create podcast and no in-place warning', false !== strpos( $h, 'value="podpub_create_podcast"' ) && false === strpos( $h, 'rewrites the existing feed file in place' ) );
$_GET = array();
$to = create_now( $nid2 ); $n = get_transient( 'podpub_notice_1' );
check( 'new podcast: Create podcast makes the folder, marker and feed and ends the set-up', ! PodPub_Feeds::is_pending( $nid2 ) && is_dir( $ndir ) && file_exists( $ndir . '/' . PodPub_Storage::MARKER ) && is_file( $ndir . '/' . PodPub_Feeds::dir_name( $nid2 ) . '.xml' ) && ! empty( $n['adopted'] ) );
delete_transient( 'podpub_notice_1' );

// ---- Discard ----
$DISC = put( "$tmp/uploads/disc.xml", $FIX );
$dp = PodPub_Adopt::plan( PodPub_Adopt::load( $DISC ) );
$to = confirm( array( 'podpub_source' => $DISC, 'podpub_hash' => $dp['report']['hash'], 'podpub_confirm' => '1' ) );
preg_match( '/podpublisher-feed-(\d+)/', $to, $im ); $did = (int) $im[1];
$_GET = array(); ob_start(); PodPub_Admin::render_list(); $h = ob_get_clean();
check( 'list: a podcast being set up says so', false !== strpos( $h, 'Not created yet: continue set-up' ) );
delete_transient( 'podpub_notice_1' );
$_POST = array( 'podpub_id' => $did );
try { PodPub_Admin::handle_delete_podcast(); } catch ( Redirect $r ) { $to = $r->to; }
check( 'discard: removes the podcast, touches no file', null === get_post( $did ) && file_get_contents( $DISC ) === $FIX );

// ---- Write feed anyway ----
file_put_contents( $OLD, str_replace( '</channel>', '<podcast:mystery foo="bar"/></channel>', file_get_contents( $OLD ) ) );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'held: just opening the podcast page (no save) shows the warning and a Write feed anyway button', false !== strpos( $h, 'Check before saving' ) && false !== strpos( $h, 'mystery' ) && false !== strpos( $h, 'value="podpub_write_feed_anyway"' ) && false !== strpos( $h, 'Write feed anyway</button>' ) );
$GLOBALS['can'] = false;
$threw = false; try { $_POST = array( 'podpub_id' => $pid ); PodPub_Admin::handle_write_feed_anyway(); } catch ( Exception $e ) { $threw = 'die 403' === $e->getMessage(); }
$GLOBALS['can'] = true;
check( 'held: Write feed anyway needs the capability', $threw && false !== strpos( file_get_contents( $OLD ), 'mystery' ) );
$_POST = array( 'podpub_id' => $pid );
try { PodPub_Admin::handle_write_feed_anyway(); } catch ( Redirect $r ) { $to = $r->to; }
check( 'held: Write feed anyway backs up (the old file is rotated into .bak), writes, and returns to the podcast page', false === strpos( file_get_contents( $OLD ), 'mystery' ) && file_exists( $OLD . '.bak2' ) && false !== strpos( $to, 'podpublisher-feed-' . $pid ) && ! empty( get_transient( 'podpub_notice_1' )['written'] ) );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'held: the warning is gone afterwards', false === strpos( $h, 'Write feed anyway</button>' ) );

// ---- Pending notice and episode buttons (TODO 24) ----
$dd = PodPub_Details::get( $pid ); $dd['description'] = 'Stored but not yet written.'; PodPub_Details::save( $pid, $dd );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'pending: opening the podcast shows that stored data is not in the feed yet', false !== strpos( $h, 'notice-info' ) && false !== strpos( $h, 'not in the feed file yet' ) );
$_GET = array( 'episode' => 'new' );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'episode form: the button just says Save episode, and the pending notice links to the podcast page', false !== strpos( $h, 'Save episode</button>' ) && false === strpos( $h, 'Save episode and write feed' ) && false !== strpos( $h, 'Go to the podcast page' ) );
$_GET = array();
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'podcast forms: Save and write feed is still there', false !== strpos( $h, 'Save and write feed</button>' ) );
PodPub_FeedXml::write( $pid );
ob_start(); PodPub_Admin::render_feed( $pid ); $h = ob_get_clean();
check( 'pending: gone once the feed is written', false === strpos( $h, 'not in the feed file yet' ) );

// ---- 0.25.0: choices between newer and older tags, keysend recipients on the form ----
$cx = file_get_contents( __DIR__ . '/fixtures/v4v_spotlight_sample.xml' );
$cx = str_replace( '<category>Music</category>', '<category>Arts</category>', $cx );
$cx = preg_replace( '#<itunes:image href="[^"]*"/>\n#', '', $cx, 1 );
$cx = preg_replace( '#<image>.*?</image>\n#s', '', $cx, 1 );
$cxp = put( "$tmp/uploads/v4v.xml", $cx );
$h = screen( $cxp );
check( 'choices: the report asks which value to use, newer tag selected', false !== strpos( $h, 'Choose which value to use' ) && false !== strpos( $h, 'name="podpub_choice[category]" value="new" checked' ) && false !== strpos( $h, 'name="podpub_choice[category]" value="old"' ) );
check( 'report: tags that were replaced say what happens, and keysend should be updated', false !== strpos( $h, 'What happens' ) && false !== strpos( $h, 'keysend' ) );
preg_match( '/name="podpub_hash" value="([0-9a-f]{20})"/', $h, $hm );
$to = confirm( array( 'podpub_source' => $cxp, 'podpub_hash' => $hm[1], 'podpub_confirm' => '1', 'podpub_choice' => array( 'category' => 'old' ) ) );
preg_match( '/podpublisher-feed-(\d+)/', $to, $im );
$nid = isset( $im[1] ) ? (int) $im[1] : 0;
create_now( $nid );
check( 'choices: confirming with the old value for the category uses it', $nid > 0 && 'Arts' === PodPub_Details::get( $nid )['category'] );
ob_start(); PodPub_Admin::render_feed( $nid, 'e' . 0 ); $h = ob_get_clean();
check( 'form: the podcast page shows no keysend table when the podcast block has none', false === strpos( $h, 'Keysend recipients (kept' ) );
$feedfile = file_get_contents( PodPub_Feeds::feed_target( $nid )['file'] );
check( 'adopted: the written feed keeps the keysend recipients with their custom key and value, and says keysend', false !== strpos( $feedfile, 'customKey="906608"' ) && false !== strpos( $feedfile, 'type="node"' ) && false !== strpos( $feedfile, 'method="keysend"' ) && false === strpos( $feedfile, 'method="lnaddress"' ) );
$nd = array_merge( PodPub_P20::defaults( false ), array( 'value' => array( 'method' => 'keysend', 'suggested' => '', 'recipients' => array(
	array( 'name' => 'Jimmy V', 'type' => 'node', 'address' => '03b6f613e88bd874177c28c6ad83b3baba43c4c656f56be1f8df84669556054b79', 'split' => '50', 'fee' => false, 'customKey' => '906608', 'customValue' => 'abc' ),
	array( 'name' => 'Ln', 'type' => 'lnaddress', 'address' => 'a@example.com', 'split' => '50', 'fee' => false ),
) ) ) );
$rm = new ReflectionMethod( 'PodPub_Admin', 'render_p20_fields_raw' ); $rm->setAccessible( true );
ob_start(); $rm->invoke( null, 'podpub_p20', $nd, array(), false ); $h = ob_get_clean();
check( 'form: a keysend recipient is shown read-only, with only the split and Remove to change', false !== strpos( $h, 'Keysend recipients (kept from the adopted feed)' ) && false !== strpos( $h, '03b6f613e88bd874' ) && false !== strpos( $h, 'name="podpub_p20[node_recipients][0][split]" value="50"' ) && false !== strpos( $h, 'name="podpub_p20[node_recipients][0][remove]"' ) && false !== strpos( $h, 'name="podpub_p20[node_recipients][0][ref]"' ) && 0 === preg_match( '/name="podpub_p20\[node_recipients\]\[0\]\[(address|name)\]"/', $h ) );

// ---- 0.28.0: rich text in descriptions, the question and the show notes editor ----
function wp_editor( $content, $id, $a = array() ) { $GLOBALS['editor'] = array( 'content' => $content, 'id' => $id, 'args' => $a ); echo '<div id="wp-' . $id . '-wrap">[editor]</div>'; }
$rx = preg_replace( '#<description>.*?</description>#s', '<description><![CDATA[<p>Hello <a href="https://x.example/">there</a></p>]]></description>', file_get_contents( __DIR__ . '/fixtures/v4v_spotlight_sample.xml' ), 1 );
$rxp = put( "$tmp/uploads/rich.xml", $rx );
$h = screen( $rxp );
check( 'html question: the show description note and the episode question are shown, with yes chosen', false !== strpos( $h, 'Rich text in the descriptions' ) && false !== strpos( $h, 'kept and shown on the podcast page' ) && false !== strpos( $h, 'name="podpub_choice[html_notes]" value="yes" checked' ) );
check( 'report: says a page and posts will be made', false !== strpos( $h, 'A WordPress page for the podcast and a post for each published episode will be made' ) );
$h = screen( $cxp );
$GLOBALS['editor'] = null;
$_GET['episode'] = 'new';
ob_start(); PodPub_Admin::render_feed( $nid ); $h = ob_get_clean();
unset( $_GET['episode'] );
check( 'editor: the new-episode form uses the WordPress editor for the show notes, without media buttons, saved in the same field', is_array( $GLOBALS['editor'] ) && 'ep_notes' === $GLOBALS['editor']['id'] && 'podpub_ep[show_notes]' === $GLOBALS['editor']['args']['textarea_name'] && false === $GLOBALS['editor']['args']['media_buttons'] && false !== strpos( $h, 'id="wp-ep_notes-wrap"' ) );
check( 'editor: the show notes box is 24 lines tall (TODO 73)', 24 === $GLOBALS['editor']['args']['textarea_rows'] );
check( 'editor: the form saves the editor before it submits', false !== strpos( $h, 'tinymce.triggerSave' ) );

echo $fail ? "\nSOME FAILED\n" : "\nall ok\n";
exec( 'rm -rf ' . escapeshellarg( $tmp ) );
exit( $fail );
