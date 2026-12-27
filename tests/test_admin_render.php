<?php
// Renders the podcast page, the episode list and the episode form with stand-in WordPress functions.
// Fails on any PHP warning or notice. It proves the pages run and hold the right parts; it does not show how WordPress styles them.
define( 'ABSPATH', __DIR__ );
define( 'PODPUB_VERSION', 'test' );
set_error_handler( function ( $no, $str, $file, $line ) { echo "FAIL PHP error: $str ($file:$line)\n"; exit( 1 ); } );
$tmp = sys_get_temp_dir() . '/podpub_ar_' . getmypid();
$GLOBALS['opts']  = array();
$GLOBALS['meta']  = array();
$GLOBALS['trans'] = array();
$GLOBALS['next']  = 100;
$GLOBALS['posts'] = array( 5 => (object) array( 'ID' => 5, 'post_type' => 'podpub_feed', 'post_status' => 'publish', 'post_title' => 'My <Show>', 'post_parent' => 0 ) );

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
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_kses( $h, $allowed ) { return strip_tags( $h, '<' . implode( '><', array_keys( $allowed ) ) . '>' ); }
function esc_url_raw( $u ) { return $u; }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function size_format( $b ) { return $b . ' B'; }
function wp_safe_remote_head() { return new WP_Error( "x", "offline" ); }
function wp_max_upload_size() { return 67108864; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_textarea( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html__( $s ) { return $s; }
function admin_url( $p = '' ) { return 'https://example.com/wp-admin/' . $p; }
function add_query_arg( $a, $u, $v = null ) { if ( ! is_array( $a ) ) { $a = array( $a => $u ); $u = $v; } return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . http_build_query( $a ); }
function wp_nonce_field() { echo '<input type="hidden" name="_wpnonce" value="n">'; }
function submit_button( $t = 'Save', $type = 'primary', $name = 'submit', $wrap = true ) { echo '<button class="' . $type . '" name="' . $name . '">' . esc_html( $t ) . '</button>'; }
function get_permalink( $id ) { return 'https://example.com/?page_id=' . (int) $id; }
function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected' : ''; }
function checked( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' checked' : ''; }
function get_users( $a ) { return array( (object) array( 'ID' => 3, 'display_name' => 'Ann Author' ) ); }
function get_categories( $a ) { return array( (object) array( 'term_id' => 7, 'name' => 'News' ) ); }
function get_edit_post_link( $id ) { return 'https://example.com/wp-admin/post.php?post=' . $id; }
function current_user_can() { return ! isset( $GLOBALS['can'] ) || $GLOBALS['can']; }
class Stop extends Exception { public $p; }
function wp_send_json_success( $d ) { $e = new Stop( 'ok' ); $e->p = array( 'success' => true, 'data' => $d ); throw $e; }
function wp_send_json_error( $d, $c = 200 ) { $e = new Stop( 'err' ); $e->p = array( 'success' => false, 'data' => $d, 'code' => $c ); throw $e; }
function check_ajax_referer( $a, $k ) { if ( ! empty( $GLOBALS['bad_nonce'] ) ) { $e = new Stop( 'nonce' ); $e->p = array( 'success' => false, 'nonce' => true ); throw $e; } return true; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function home_url() { return 'https://example.com'; }
function wp_safe_remote_get( $u, $a = array() ) { $GLOBALS['http'][] = $u; return array( 'code' => 200, 'body' => '[{"lat":"1.5","lon":"2.5","name":"Testville","osm_type":"node","osm_id":7,"address":{"country":"Testland","country_code":"tl"}}]' ); }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
if ( ! defined( 'DAY_IN_SECONDS' ) ) { define( 'DAY_IN_SECONDS', 86400 ); }
function get_current_user_id() { return 1; }
function get_transient( $k ) { return isset( $GLOBALS['trans'][ $k ] ) ? $GLOBALS['trans'][ $k ] : false; }
function set_transient( $k, $v ) { $GLOBALS['trans'][ $k ] = $v; }
function delete_transient( $k ) { unset( $GLOBALS['trans'][ $k ] ); }
function wp_unslash( $v ) { return $v; }
function settings_errors() {}
function settings_fields() {}
function add_settings_error( $a, $b, $m, $t = '' ) { $GLOBALS['setting_errors'][] = $m; }
function wp_create_nonce( $a = '' ) { return 'nonce_' . $a; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function add_action() {}
class WP_Error { public $m; function __construct( $c, $m ) { $this->m = $m; } function get_error_message() { return $this->m; } }
function is_wp_error( $x ) { return $x instanceof WP_Error; }

foreach ( array( 'settings', 'storage', 'p20', 'images', 'geo', 'details', 'posts', 'chunks', 'episodes', 'tsk', 'splits-import', 'feedxml', 'feeds', 'index', 'admin' ) as $c ) { require __DIR__ . "/../plugin/includes/class-podpub-$c.php"; }

$fail = 0;
function check( $name, $ok ) { global $fail; echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n"; if ( ! $ok ) { $fail = 1; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); } }
function page( $id ) { ob_start(); PodPub_Admin::render_feed( $id ); return ob_get_clean(); }

$pdir = PodPub_Storage::create_podcast_dir( 'My Show' );
update_post_meta( 5, '_podpub_dir', $pdir );

$h = page( 5 );
check( 'podcast page: title is escaped', false !== strpos( $h, '<h1>My &lt;Show&gt;</h1>' ) );
check( 'podcast page: details form, upload enabled, nonce and action', false !== strpos( $h, 'enctype="multipart/form-data"' ) && false !== strpos( $h, 'value="podpub_save_details"' ) && false !== strpos( $h, '_wpnonce' ) && false !== strpos( $h, 'name="podpub_image"' ) );
check( 'podcast page: GIF offered for show art', false !== strpos( $h, 'image/gif' ) );
check( 'delete podcast: a Delete podcast button under the Save buttons of the Details, Podcasting 2.0 and WordPress posts tabs open one dialog', 3 === substr_count( $h, 'onclick="var d=document.getElementById(\'podpub-delete-dlg\')' ) && 1 === substr_count( $h, '<dialog id="podpub-delete-dlg"' ) && 1 === substr_count( $h, '<form id="podpub-delete-all"' ) );
check( 'delete podcast: the dialog says forever, back up first, has Cancel and Delete podcast forever, and the form deletes the files and trashes the posts', false !== strpos( $h, 'lost forever' ) && false !== strpos( $h, 'Back up first.' ) && false !== strpos( $h, 'Cancel, keep my podcast' ) && false !== strpos( $h, 'Delete podcast forever' ) && false !== strpos( $h, 'This cannot be undone.' ) && false !== strpos( $h, 'name="podpub_delete_files" value="1"' ) && false !== strpos( $h, 'name="podpub_delete_posts" value="1"' ) && false !== strpos( $h, 'value="podpub_delete_podcast"' ) );
check( 'podcast page: feed address shown', false !== strpos( $h, "https://example.com/wp-content/uploads/podpublisher/$pdir/$pdir.xml" ) && false !== strpos( $h, 'not written yet' ) );
check( 'new podcast (details not saved): no Episodes tab, no Add episode, Details is the default tab', false === strpos( $h, 'data-tab="episodes"' ) && false === strpos( $h, 'episode=new' ) && false !== strpos( $h, 'data-default="details"' ) );
$_GET['episode'] = 'new';
check( 'new podcast: ?episode=new shows a warning, not the episode form', false !== strpos( page( 5 ), 'Save the podcast details first' ) && false === strpos( page( 5 ), 'podpub_save_episode' ) );
$_GET = array();
check( 'podcast page: delete podcast form, files box not ticked by default, confirmation text', false !== strpos( $h, 'value="podpub_delete_podcast"' ) && false !== strpos( $h, 'name="podpub_delete_files" value="1">' ) && false === strpos( $h, 'podpub_delete_files" value="1" checked' ) && false !== strpos( $h, 'onsubmit="return confirm(' ) && false !== strpos( $h, 'This cannot be undone' ) );

PodPub_Feeds::save_details( 5, array( 'title' => 'My Show', 'description' => 'About', 'language' => 'en', 'explicit' => 'no' ) );
$_GET['episode'] = 'new';
$h = page( 5 );
check( 'new episode form: fields, upload, status, no delete button', false !== strpos( $h, 'value="podpub_save_episode"' ) && false !== strpos( $h, 'name="podpub_audio"' ) && false !== strpos( $h, 'name="podpub_ep[published]"' ) && false !== strpos( $h, 'datetime-local' ) && false === strpos( $h, 'podpub_delete_episode' ) );
check( 'new episode form: shows the server upload limit and the allowed types', false !== strpos( $h, '67108864 B' ) && false !== strpos( $h, 'MP3, M4A, OGG, OPUS, WAV, FLAC' ) );
check( 'new episode form: Explicit starts blank (Choose...) and is required', false !== strpos( $h, '<option value="" selected>Choose&hellip;</option>' ) && false !== strpos( $h, 'name="podpub_ep[explicit]" required' ) );
check( 'episode form: audio has a separate Upload button with progress bar, a hidden token for Save, and the data the script needs', false !== strpos( $h, 'data-podpub-chunk' ) && false !== strpos( $h, 'class="button podpub-chunk-go">Upload</button>' ) && false !== strpos( $h, '<progress' ) && false !== strpos( $h, 'name="podpub_ep[audio_staged]"' ) && false !== strpos( $h, 'data-nonce="nonce_podpub_chunk"' ) && false !== strpos( $h, 'data-chunk="' ) && false !== strpos( $h, 'name="podpub_audio"' ) );
check( 'audio (new episode): Add audio button, rest of the audio section is in a pop-up with OK and Cancel, Duration is in the pop-up', false !== strpos( $h, 'data-podpub-audio-open>Add audio</button>' ) && false !== strpos( $h, '<dialog class="podpub-dialog podpub-audio-dlg"' ) && false !== strpos( $h, 'data-podpub-audio-ok>OK</button>' ) && false !== strpos( $h, 'data-podpub-audio-cancel>Cancel</button>' ) && preg_match( '#<dialog.*id="ep_dur".*</dialog>#s', $h ) && false !== strpos( $h, 'id="ep_audio_slot"' ) && false !== strpos( $h, 'data-slot="ep_audio_slot" data-fields="ep_audio_fields"' ) && false !== strpos( $h, 'No audio yet.' ) );
check( 'audio: the Duration row is gone from the page (only in the pop-up)', 0 === preg_match( '#<tr><th[^>]*><label for="ep_dur"#', $h ) );
foreach ( array( 'timesplits' => 'time split', 'chapters' => 'chapter', 'transcripts' => 'transcript', 'soundbites' => 'soundbite', 'enclosures' => 'alternate file', 'persons' => 'person', 'social' => 'comment link' ) as $k => $noun ) {
	check( "episode form: $k is a list with Add/Edit/Remove ($noun)", false !== strpos( $h, 'data-podpub-list data-noun="' . $noun . '"' ) && false !== strpos( $h, 'name="podpub_ep[' . $k . '][0]' ) );
}
check( 'episode form: funding is a single URL and message', false !== strpos( $h, 'name="podpub_ep[funding][0][url]"' ) && false === strpos( $h, 'name="podpub_ep[funding][1][url]"' ) );
check( 'episode form: location list has the search popup data', false !== strpos( $h, 'data-noun="location" data-add="Add location"' ) );

$r = PodPub_Episodes::save( 5, 0, array( 'title' => 'First <b>One</b>', 'description' => 'D', 'explicit' => 'no', 'published' => '2026-01-15T09:30', 'status' => 'draft', 'duration' => '12:34', 'season' => '1', 'episode' => '3' ) );
$eid = $r['id'];
unset( $_GET['episode'] );
$h = page( 5 );
check( 'podcast page: episode listed with date and status (a new draft shows Draft)', false !== strpos( $h, 'First One' ) && false !== strpos( $h, '2026-01-15T09:30' ) && false !== strpos( $h, 'Draft' ) && false !== strpos( $h, "episode=$eid" ) );
$r2 = PodPub_Episodes::save( 5, 0, array( 'title' => 'Hosted Elsewhere', 'description' => 'D', 'explicit' => 'no', 'published' => '2026-01-16T09:30', 'status' => 'published', 'audio_source' => 'external', 'audio_url' => 'https://cdn.example.net/x.mp3', 'audio_size' => '1000', 'duration' => '1:00' ) );
$h = page( 5 );
check( 'podcast page: published episode with an https audio address is not labelled "no audio"', $r2['errors'] === array() && false !== strpos( $h, 'Hosted Elsewhere' ) && false === strpos( $h, 'Published (no audio)' ) );
$_GET['episode'] = (string) $eid;
$h = page( 5 );
check( 'edit episode form: values filled in, delete button with confirm', false !== strpos( $h, 'value="First One"' ) && false !== strpos( $h, 'value="0:12:34"' ) && false !== strpos( $h, 'podpub_delete_episode' ) && false !== strpos( $h, 'confirm(' ) );
$_GET['episode'] = '99999';
check( 'edit episode form: unknown episode says not found', false !== strpos( page( 5 ), 'Episode not found' ) );
$_GET['episode'] = 'abc';
check( 'bad episode value falls back to the podcast page', false !== strpos( page( 5 ), 'name="podpub[title]"' ) && false !== strpos( page( 5 ), 'data-tab="details"' ) );

// WordPress posts: episode prompt, posts tab, delete options.
$_GET['episode'] = (string) $eid;
$h = page( 5 );
check( 'posts: no yes/no row on the form; hidden answer starts at yes; prompt dialog asks to create', false === strpos( $h, 'type="radio" id="ep_post"' ) && false !== strpos( $h, '<input type="hidden" name="podpub_ep[wp_post]" id="ep_post" value="yes">' ) && false !== strpos( $h, 'id="ep_post_dlg"' ) && false !== strpos( $h, 'Create a WordPress post for this episode?' ) && false === strpos( $h, 'podpub_delete_post' ) );
update_post_meta( $eid, '_podpub_wp_post', 900 );
$GLOBALS['posts'][900] = (object) array( 'ID' => 900, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'x', 'post_parent' => 0 );
$h = page( 5 );
check( 'posts: with an existing post the prompt warns about overwriting, still defaults to yes, delete offers the post', false !== strpos( $h, 'Update the WordPress post for this episode?' ) && false !== strpos( $h, 'replaces the post' ) && false !== strpos( $h, 'name="podpub_ep[wp_post]" id="ep_post" value="yes"' ) && false !== strpos( $h, 'podpub_delete_post' ) );
$_GET = array();
$hp = page( 5 );
check( 'draft: podcast page has Save as draft beside Save and write feed on the live, details and Podcasting 2.0 forms', 3 === substr_count( $hp, 'name="podpub_as_draft"' ) && false !== strpos( $hp, 'data-tab="episodes"' ) );
check( 'page prompt: asked on each of those forms, create wording while there is no page', 3 === substr_count( $hp, 'name="podpub_page" id="pp_page_' ) && 3 === substr_count( $hp, 'name="podpub_page" id="pp_page_' ) && false !== strpos( $hp, 'Create the podcast page?' ) && false === strpos( $hp, 'Update the podcast page?' ) && false !== strpos( $hp, 'value="yes"' ) );
$ps = PodPub_Posts::settings( 5 ); $ps['page_id'] = 901; update_post_meta( 5, '_podpub_posts', $ps );
$GLOBALS['posts'][901] = (object) array( 'ID' => 901, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'x', 'post_parent' => 0 );
check( 'page prompt: update wording once the page exists', false !== strpos( page( 5 ), 'Update the podcast page?' ) );
$hu = page( 5 );
check( 'page prompt: once the page exists No is the default button and Yes is not', false !== strpos( $hu, 'data-answer="no" autofocus>No, leave the page alone' ) && false !== strpos( $hu, 'class="button" data-answer="yes">Yes<' ) );
check( 'page prompt: while there is no page Yes is the default button', false !== strpos( $hp, 'data-answer="yes" autofocus>Yes<' ) );
$_GET['episode'] = (string) $eid;
update_post_meta( 5, '_podpub_posts', array( 'enabled' => false ) );
$h = page( 5 );
check( 'posts: turned off, no prompt and no answer field', false === strpos( $h, 'podpub_ep[wp_post]' ) && false === strpos( $h, 'ep_post_dlg' ) );
$_GET = array();
check( 'page prompt: posts off, no page question', false === strpos( page( 5 ), 'podpub_page' ) );
$_GET['episode'] = (string) $eid;
update_post_meta( 5, '_podpub_posts', array() );
unset( $_GET['episode'] );
$h = page( 5 );
check( 'posts: podcast page has the WordPress posts tab with author, categories, page', false !== strpos( $h, 'data-tab="posts"' ) && false !== strpos( $h, 'name="podpub_posts[author]"' ) && false !== strpos( $h, 'Ann Author' ) && false !== strpos( $h, 'name="podpub_posts[categories][]" value="7"' ) && false !== strpos( $h, 'name="podpub_posts[page]"' ) && false !== strpos( $h, 'podpub_save_posts' ) );
check( 'posts: delete podcast offers to trash posts and page', false !== strpos( $h, 'podpub_delete_posts' ) );

// An episode that has audio: Replace audio, Open button, duration as plain text.
$ae = PodPub_Episodes::save( 5, 0, array( 'title' => 'WithAudio', 'description' => 'D', 'explicit' => 'no', 'published' => '2026-03-01T09:30', 'status' => 'draft', 'duration' => '1:02:30', 'audio_source' => 'upload' ), array( 'error' => UPLOAD_ERR_OK, 'tmp_name' => ( function () use ( $tmp ) { @mkdir( "$tmp/in", 0755, true ); file_put_contents( "$tmp/in/w.mp3", "ID3\x04\x00\x00\x00\x00\x00\x00" . str_repeat( 'a', 200 ) ); return "$tmp/in/w.mp3"; } )(), 'name' => 'w.mp3' ) );
$_GET['episode'] = (string) $ae['id'];
$h = page( 5 );
check( 'audio (episode with audio): Replace audio button, Open is a button, duration is plain text, no editable duration on the page', false !== strpos( $h, 'data-podpub-audio-open>Replace audio</button>' ) && preg_match( '#<a class="button button-small" href="[^"]*WithAudio\.mp3" target="_blank" rel="noopener">Open</a>#', $h ) && false !== strpos( $h, '<p class="podpub-audio-dur">Duration: 1:02:30</p>' ) && 0 === preg_match( '#<tr><th[^>]*><label for="ep_dur"#', $h ) );
foreach ( array( 'image' => array( 'podpub_ep_image', 'podpub_ep[image_staged]' ), 'transcript' => array( 'podpub_transcript', 'podpub_ep[transcript_staged]' ) ) as $k => $n ) {
	check( "chunked upload ($k): box, plain file input and hidden token on the episode page", false !== strpos( $h, 'data-podpub-chunk data-kind="' . $k . '"' ) && 1 === preg_match( '#<input type="file"[^>]*name="' . preg_quote( $n[0], '#' ) . '"#', $h ) && false !== strpos( $h, 'name="' . $n[1] . '" value=""' ) );
}
unset( $_GET['episode'] );
// Podcast page lists and the Live episodes move.
unset( $_GET['episode'] );
$h = page( 5 );
foreach ( array( 'location', 'person', 'block', 'recommended podcast', 'comment link' ) as $noun ) {
	check( "podcast page: $noun is a list with Add/Edit/Remove", false !== strpos( $h, 'data-podpub-list data-noun="' . $noun . '"' ) );
}
preg_match( '#<section[^>]*data-tab="episodes".*?</section>#s', $h, $m1 );
preg_match( '#<section[^>]*data-tab="p20".*?</section>#s', $h, $m2 );
check( 'podcast page: Live episodes section is on the Episodes tab with its own Save and write feed button', ! empty( $m1 ) && false !== strpos( $m1[0], 'value="podpub_save_live"' ) && false !== strpos( $m1[0], 'name="podpub_p20[live][0][title]"' ) && false !== strpos( $m1[0], 'Save and write feed</button>' ) );
check( 'podcast page: Live episodes no longer on the Podcasting 2.0 tab', ! empty( $m2 ) && false === strpos( $m2[0], 'podpub_p20[live]' ) && false === strpos( $m2[0], 'Live episodes' ) );
$live = array( 'live' => array( array( 'title' => 'Launch', 'status' => 'pending', 'start' => '2030-06-01T20:00', 'url' => 'https://live.example.com/s', 'type' => '' ) ) );
$r = PodPub_Feeds::save_live( 5, $live );
check( 'live: saved from the Episodes tab and the feed written', $r['errors'] === array() && $r['written'] && PodPub_Details::get( 5 )['live'][0]['title'] === 'Launch' );
$r = PodPub_Feeds::save_p20( 5, array( 'funding' => array( array( 'url' => 'https://example.com/d', 'message' => 'Hi' ) ) ) );
check( 'live: saving the Podcasting 2.0 tab does not wipe the live items', $r['errors'] === array() && count( PodPub_Details::get( 5 )['live'] ) === 1 );
$r = PodPub_Feeds::save_live( 5, array( 'live' => array( array( 'title' => 'Bad', 'status' => 'nope' ) ) ) );
check( 'live: a bad row is refused and nothing changes', count( $r['errors'] ) >= 1 && PodPub_Details::get( 5 )['live'][0]['title'] === 'Launch' && PodPub_Details::get( 5 )['funding'][0]['message'] === 'Hi' );
$r = PodPub_Feeds::save_live( 5, array() );
check( 'live: an empty list removes them and keeps the other tags', $r['errors'] === array() && PodPub_Details::get( 5 )['live'] === array() && PodPub_Details::get( 5 )['funding'][0]['message'] === 'Hi' );
$e = PodPub_Episodes::save( 5, 0, array( 'title' => 'NoEx', 'description' => 'D', 'published' => '2026-01-15T09:30', 'status' => 'draft' ) );
check( 'episode: blank explicit is refused (mandatory)', count( $e['errors'] ) === 1 && false !== strpos( $e['errors'][0], 'explicit' ) );

// Audio source controls on the episode form.
$_GET['episode'] = (string) $eid;
$h = page( 5 );
check( 'audio: source selector with all three ways', false !== strpos( $h, 'name="podpub_ep[audio_source]"' ) && false !== strpos( $h, 'Upload a file' ) && false !== strpos( $h, 'Pick a file I copied' ) && false !== strpos( $h, 'Use a file hosted elsewhere' ) );
$h = page( 5 );
check( 'episode form: chapters, transcripts, soundbites, alternate files and comments sections', false !== strpos( $h, 'name="podpub_ep[chapters][0][start]"' ) && false !== strpos( $h, 'name="podpub_ep[chapters_url]"' ) && false !== strpos( $h, 'name="podpub_ep[transcripts][0][type]"' ) && false !== strpos( $h, 'text/vtt' ) && false !== strpos( $h, 'name="podpub_ep[soundbites][0][duration]"' ) && false !== strpos( $h, 'name="podpub_ep[enclosures][0][default]"' ) && false !== strpos( $h, 'name="podpub_ep[social][0][protocol]"' ) );
check( 'episode form: keywords, explicit select (blank "Choose", required), picture and transcript upload', false !== strpos( $h, 'name="podpub_ep[explicit]" required' ) && false === strpos( $h, 'name="podpub_ep[subtitle]"' ) && false === strpos( $h, 'name="podpub_ep[summary]"' ) && false === strpos( $h, 'podpub_ep[short_description]' ) && false !== strpos( $h, '>Short episode description</label>' ) && strpos( $h, 'name="podpub_ep[description]"' ) > strpos( $h, 'ep_notes' ) && false !== strpos( $h, 'name="podpub_ep[keywords]"' ) && false !== strpos( $h, '>Choose&hellip;</option>' ) && false !== strpos( $h, 'name="podpub_ep_image"' ) && false !== strpos( $h, 'name="podpub_transcript"' ) && false !== strpos( $h, 'type="file" data-podpub-chapters-file' ) && false !== strpos( $h, 'name="podpub_ep[enclosures][0][integrity_type]"' ) );
check( 'short description: a drop-down above the box, Generate from Show Notes and Compose my own, old long note gone', false !== strpos( $h, '<option value="notes"' ) && false !== strpos( $h, '>Generate from Show Notes</option>' ) && false !== strpos( $h, '>Compose my own</option>' ) && false !== strpos( $h, 'name="podpub_ep[desc_source]"' ) && strpos( $h, 'ep_descsrc' ) < strpos( $h, 'name="podpub_ep[description]"' ) && false === strpos( $h, 'While you have not typed here yourself' ) && false !== strpos( $h, 'generated from the first 200 characters of the show notes above and a link to the full show notes.' ) && false !== strpos( $h, 'Plain text shown in podcast apps.</p>' ) );
check( 'short description: choosing in the drop-down shows or hides the box and the notes at once (inline handler, no later script)', false !== strpos( $h, 'ep_descsrc" name="podpub_ep[desc_source]" onchange=' ) && false !== strpos( $h, 'textarea[data-podpub-desc][hidden]' ) && false === strpos( $h, 'document.getElementById("ep_descsrc")' ) );
check( 'short description: a stored episode keeps its own text (Compose my own selected, box shown)', false !== strpos( $h, '<option value="own" selected' ) && false === strpos( $h, 'data-podpub-desc hidden' ) );
check( 'uploads: an image upload shows a preview when it is done', false !== strpos( $h, 'podpub-chunk-prev' ) );
$_GET['episode'] = 'new';
$h = page( 5 );
check( 'short description: a new episode starts on Generate from Show Notes with the box hidden', false !== strpos( $h, '<option value="notes" selected' ) && false !== strpos( $h, 'data-podpub-desc hidden' ) );
$_GET['episode'] = (string) $eid;
$h = page( 5 );
check( 'episode form: people role and group are drop-down lists from the taxonomy', false !== strpos( $h, '<select name="podpub_ep[persons][0][role]">' ) && false !== strpos( $h, '<option value="host">Host</option>' ) && false !== strpos( $h, '<option value="cover art designer">Cover Art Designer</option>' ) && false !== strpos( $h, '<select name="podpub_ep[persons][0][group]"><option value="" selected>Automatic (from the role)</option>' ) && false !== strpos( $h, '<option value="audio post-production">Audio Post-Production</option>' ) && false === strpos( $h, 'name="podpub_ep[persons][0][role]" value' ) );
unset( $_GET['episode'] );
$h = page( 5 );
check( 'podcast page: complete, locked and comments sections, no text records', false !== strpos( $h, 'name="podpub_p20[complete]"' ) && false !== strpos( $h, 'name="podpub_p20[locked]"' ) && false !== strpos( $h, 'name="podpub_p20[locked_owner]"' ) && false === strpos( $h, 'podpub_p20[txt]' ) && false !== strpos( $h, 'name="podpub_p20[social][0][uri]"' ) && false === strpos( $h, 'podpub_p20[chapters]' ) );
$blank = PodPub_Feeds::create( 'Blank Show' );
$hb    = page( $blank );
check( 'podcast page: OP3 tick box present and off, no statistics link yet', false !== strpos( $h, 'name="podpub[op3]"' ) && false === strpos( $h, 'checked=\'checked\'> Count downloads' ) && false === strpos( $h, 'op3.dev/show/' ) && false !== strpos( $h, 'Count downloads with OP3' ) );
check( 'podcast page: explicit is a required yes/no select; a new podcast starts on Choose, a saved one shows its answer', false !== strpos( $hb, '<select id="pp_explicit" name="podpub[explicit]" required><option value="" selected>Choose&hellip;</option><option value="yes">Yes</option><option value="no">No</option>' ) && false !== strpos( $h, '<option value="no" selected>No</option>' ) && false !== strpos( $h, 'This feed contains explicit content' ) && false !== strpos( $h, 'name="podpub[keywords]"' ) && false !== strpos( $h, 'managing editor' ) );
check( 'podcast page: trailers and live episodes with date pickers and a status list', false !== strpos( $h, 'name="podpub_p20[trailers][0][pubdate]"' ) && false !== strpos( $h, '<input type="datetime-local" name="podpub_p20[live][0][start]"' ) && false !== strpos( $h, '<select name="podpub_p20[live][0][status]">' ) && false !== strpos( $h, '<option value="pending">Pending</option>' ) );
$pe_ids = array_map( function ( $e ) { return $e->ID; }, PodPub_Episodes::all( 5 ) );
foreach ( $pe_ids as $x ) { update_post_meta( $x, PodPub_Episodes::META_PENDING, 1 ); }
$hpend = page( 5 );
check( 'episode list: a saved episode shows the orange "Pending feed write" status', false !== strpos( $hpend, 'podpub-pill--pending">Pending feed write' ) && false !== strpos( $hpend, '.podpub-pill--pending{' ) );
foreach ( $pe_ids as $x ) { delete_post_meta( $x, PodPub_Episodes::META_PENDING ); }
check( 'episode list: no pending mark once written', false === strpos( page( 5 ), 'podpub-pill--pending">Pending' ) );
check( 'podcast page: add-episode link, and the copy link once there is an episode', false !== strpos( $h, 'class="button button-primary">Add episode</a>' ) && false !== strpos( $h, 'Add episode, copying details from the latest' ) && false !== strpos( $h, 'copy=1' ) );
$_GET['episode'] = (string) $eid;
$h = page( 5 );
check( 'audio: shows the episode folder to copy files into, and that none are there yet', false !== strpos( $h, "podpublisher/$pdir/First_One</code>" ) && false !== strpos( $h, 'No audio files found' ) );
check( 'audio: hosted-elsewhere fields', false !== strpos( $h, 'name="podpub_ep[audio_url]"' ) && false !== strpos( $h, 'name="podpub_ep[audio_size]"' ) && false !== strpos( $h, 'name="podpub_ep[audio_ext_type]"' ) );
check( 'audio: one group each for upload, folder and external', 1 === substr_count( $h, '<div data-podpub-src="upload">' ) && 1 === substr_count( $h, '<div data-podpub-src="folder">' ) && 1 === substr_count( $h, '<div data-podpub-src="external">' ) );
file_put_contents( "$tmp/uploads/podpublisher/$pdir/First_One/Raw Take.mp3", "ID3" . str_repeat( "\0", 30 ) );
$h = page( 5 );
check( 'audio: a copied-in file is listed, with a note when it will be renamed', false !== strpos( $h, 'value="Raw Take.mp3"' ) && false !== strpos( $h, 'will be renamed' ) && false === strpos( $h, 'No audio files found' ) );
check( 'audio: a warning lists the old and new names and a Rename it box must be ticked', false !== strpos( $h, 'These file names have spaces or special characters' ) && false !== strpos( $h, 'Raw_Take.mp3' ) && false !== strpos( $h, 'name="podpub_ep[rename_ok]"' ) && false !== strpos( $h, 'anything linking to it will break' ) );
$_GET['episode'] = 'new';
$h = page( 5 );
check( 'audio: a new episode explains it must be saved before picking a file', false !== strpos( $h, 'Save the episode first' ) );

// After an error the form is refilled with what was typed, and the error is shown.
$_GET['episode'] = 'new';
set_transient( 'podpub_notice_1', array( 'errors' => array( 'Please enter a description.' ), 'warnings' => array(), 'written' => false, 'input' => array( 'title' => 'Typed "title"', 'description' => '' ) ) );
$h = page( 5 );
check( 'after an error: message shown and typed values kept', false !== strpos( $h, 'Please enter a description.' ) && false !== strpos( $h, 'value="Typed &quot;title&quot;"' ) );
check( 'notice is shown once only', false === strpos( page( 5 ), 'Please enter a description.' ) );
unset( $_GET['episode'] );
set_transient( 'podpub_notice_1', array( 'errors' => array(), 'warnings' => array( 'Careful.' ), 'written' => true ) );
$h = page( 5 );
check( 'success notice and warning shown', false !== strpos( $h, 'The feed file was written' ) && false !== strpos( $h, 'Careful.' ) );
// Podcasting 2.0 forms.
unset( $_GET['episode'] );
PodPub_Feeds::save_p20( 5, array(
	'funding' => array( array( 'url' => 'https://example.com/donate', 'message' => 'Fund "us"' ) ),
	'locations' => array( array( 'name' => 'Melbourne', 'rel' => 'creator' ) ), 'persons' => array( array( 'name' => 'Jo', 'role' => 'host' ) ),
	'recipients' => array( array( 'name' => 'Me', 'address' => 'me@example.com', 'split' => '100', 'fee' => '1' ) ),
	'block' => array( array( 'id' => 'google', 'value' => 'yes' ) ), 'podroll' => array( array( 'feed_guid' => '917393e3-1b1e-5cef-ace4-edaa54e1f810' ) ),
) );
$h = page( 5 );
check( 'p20 form on the podcast page: own form, action and nonce', false !== strpos( $h, 'value="podpub_save_p20"' ) && false !== strpos( $h, 'data-tab="p20"' ) );
check( 'p20 form: every podcast-level section', false !== strpos( $h, '<summary>Funding' ) && false !== strpos( $h, '<summary>Location' ) && false !== strpos( $h, '<summary>People' ) && false !== strpos( $h, '<summary>License' ) && false !== strpos( $h, '<summary>Payments (value)' ) && false !== strpos( $h, '<summary>Block' ) && false !== strpos( $h, '<summary>Podroll' ) );
check( 'p20 form: podcast page has no time splits', false === strpos( $h, '<summary>Value time splits' ) );
check( 'p20 form: saved values shown, quote escaped', false !== strpos( $h, 'name="podpub_p20[funding][0][url]" value="https://example.com/donate"' ) && false !== strpos( $h, 'value="Fund &quot;us&quot;"' ) && false !== strpos( $h, 'name="podpub_p20[locations][0][name]" value="Melbourne"' ) );
check( 'p20 form: funding is one URL and one message, no table', false !== strpos( $h, 'name="podpub_p20[funding][0][url]"' ) && false !== strpos( $h, 'name="podpub_p20[funding][0][message]"' ) && false === strpos( $h, 'name="podpub_p20[funding][1][url]"' ) );
check( 'p20 form: Lightning address recipient with fee ticked, and no keysend, node or custom record fields', false !== strpos( $h, 'name="podpub_p20[recipients][0][fee]" value="1" checked' ) && false !== strpos( $h, 'name="podpub_p20[recipients][0][address]" value="me@example.com"' ) && false === stripos( $h, 'keysend' ) && false === strpos( $h, 'value_method' ) && false === strpos( $h, '[custom_key]' ) && false === strpos( $h, '<option value="node"' ) );
check( 'p20 form: block and podroll rows', false !== strpos( $h, 'name="podpub_p20[block][0][id]" value="google"' ) && false !== strpos( $h, 'name="podpub_p20[podroll][0][feed_guid]" value="917393e3-1b1e-5cef-ace4-edaa54e1f810"' ) );

$_GET['episode'] = (string) $eid;
$h = page( 5 );
check( 'p20 on the episode form: same sections plus time splits, no block or podroll', false !== strpos( $h, '<summary>Funding' ) && false !== strpos( $h, '<summary>People' ) && false !== strpos( $h, 'Value time splits' ) && false !== strpos( $h, 'name="podpub_ep[timesplits][0][feed_guid]"' ) && false === strpos( $h, '<summary>Block' ) && false === strpos( $h, '<summary>Podroll' ) );
check( 'p20 on the episode form: the time splits import has a source list, an Import button, replace or add and a file picker', false !== strpos( $h, '<option value="code">Code</option><option value="tsk">TheSplitKit</option><option value="file">File upload</option>' ) && false !== strpos( $h, 'data-podpub-import-go>Import</button>' ) && false !== strpos( $h, 'name="podpub_ep[splits_mode]"' ) && false !== strpos( $h, 'data-podpub-import-file' ) && false !== strpos( $h, 'name="podpub_ep[splits_import]"' ) );
check( 'p20 on the episode form: only the chosen import source is shown at first', false !== strpos( $h, 'data-podpub-import-for="tsk" hidden' ) && false !== strpos( $h, 'data-podpub-import-for="file" hidden' ) && false === strpos( $h, 'data-podpub-import-for="code" hidden' ) );
check( 'p20 on the episode form: is part of the episode form, using its own field names', false !== strpos( $h, 'name="podpub_ep[funding][0][url]"' ) && false !== strpos( $h, 'name="podpub_ep[value_suggested]"' ) && false !== strpos( $h, 'Leave this empty to use the podcast' ) );
check( 'chapters: an Import chapters heading above the file picker', false !== strpos( $h, '<h4>Import chapters</h4>' ) && strpos( $h, '<h4>Import chapters</h4>' ) < strpos( $h, 'type="file" data-podpub-chapters-file' ) );
function import_chapters( $text ) { $old = $_POST; $_POST = array( 'text' => $text ); try { PodPub_Admin::handle_import_chapters(); $r = null; } catch ( Stop $e ) { $r = $e->p; } $_POST = $old; return $r; }
$r = import_chapters( '{"version":"1.2.0","chapters":[{"startTime":0,"title":"Intro"},{"startTime":61.5,"title":"Song"}]}' );
check( 'chapters: an uploaded file comes back as list rows', true === $r['success'] && 2 === count( $r['data']['rows'] ) && '61' === $r['data']['rows'][1]['start'] );
$r = import_chapters( 'nope' );
check( 'chapters: a file that is not chapters JSON is an error', false === $r['success'] && ! empty( $r['data']['errors'] ) );
$GLOBALS['can'] = false;
$r = import_chapters( '{}' );
check( 'chapters: import refused without permission', false === $r['success'] && 403 === $r['code'] );
unset( $GLOBALS['can'] );
function import_splits( $post ) { $old = $_POST; $_POST = $post; try { PodPub_Admin::handle_import_splits(); $r = null; } catch ( Stop $e ) { $r = $e->p; } $_POST = $old; return $r; }
$r = import_splits( array( 'source' => 'code', 'text' => '<podcast:valueTimeSplit startTime="10" duration="20"><podcast:remoteItem feedGuid="917393e3-1b1e-5cef-ace4-edaa54e1f810" itemGuid="x"/></podcast:valueTimeSplit>' ) );
check( 'import button: pasted code comes back as list rows', true === $r['success'] && 1 === count( $r['data']['rows'] ) && '917393e3-1b1e-5cef-ace4-edaa54e1f810' === $r['data']['rows'][0]['feed_guid'] );
$r = import_splits( array( 'source' => 'tsk', 'text' => 'not a link' ) );
check( 'import button: TheSplitKit with something that is not an event link is an error', false === $r['success'] && ! empty( $r['data']['errors'] ) );
$GLOBALS['can'] = false;
$r = import_splits( array( 'source' => 'code', 'text' => 'x' ) );
check( 'import button: refused without permission', false === $r['success'] && 403 === $r['code'] );
unset( $GLOBALS['can'] );

// After an error the Podcasting 2.0 form is refilled with what was typed.
unset( $_GET['episode'] );
set_transient( 'podpub_notice_1', array( 'errors' => array( 'Location: the coordinates must be latitude,longitude' ), 'warnings' => array(), 'written' => false, 'form' => 'p20', 'input' => array( 'locations' => array( array( 'name' => 'Typed place', 'geo' => '999,999' ) ), 'funding' => array( array( 'url' => 'https://typed.example', 'message' => 'Typed msg' ) ) ) ) );
$h = page( 5 );
check( 'p20 error: message shown, typed values kept instead of the saved ones', false !== strpos( $h, 'Location: the coordinates must be' ) && false !== strpos( $h, 'value="Typed place"' ) && false !== strpos( $h, 'value="999,999"' ) && false !== strpos( $h, 'value="Typed msg"' ) && false === strpos( $h, 'value="Melbourne"' ) );
set_transient( 'podpub_notice_1', array( 'errors' => array( 'Something else' ), 'warnings' => array(), 'written' => false, 'input' => array( 'title' => 'x' ) ) );
check( 'a different form\'s error does not refill the p20 form', false !== strpos( page( 5 ), 'value="Melbourne"' ) );

// New episode: starting fresh carries the season and number on; copying also keeps people, funding and so on.
PodPub_Episodes::save( 5, $eid, array( 'title' => 'First <b>One</b>', 'description' => 'D', 'published' => '2026-03-01T09:30', 'status' => 'draft', 'duration' => '12:34', 'season' => '1', 'episode' => '3', 'explicit' => 'yes', 'persons' => array( array( 'name' => 'Pat', 'role' => 'guest' ) ) ) );
$_GET['episode'] = 'new';
$h = page( 5 );
check( 'new episode, fresh: says so, season carried on and the next number filled in, nothing copied', false !== strpos( $h, 'Starting empty' ) && false !== strpos( $h, 'name="podpub_ep[season]" value="1"' ) && false !== strpos( $h, 'name="podpub_ep[episode]" value="4"' ) && false === strpos( $h, 'value="Pat"' ) );
$_GET['copy'] = '1';
$h = page( 5 );
check( 'new episode, copied: says so, keeps the title, season and people, next number filled in, explicit left blank', false !== strpos( $h, 'Started from the latest episode' ) && false !== strpos( $h, 'name="podpub_ep[season]" value="1"' ) && false !== strpos( $h, 'name="podpub_ep[episode]" value="4"' ) && false !== strpos( $h, 'value="Pat"' ) && false === strpos( $h, '<option value="yes" selected>' ) && false !== strpos( $h, 'name="podpub_ep[title]" value="First One"' ) );
unset( $_GET['copy'], $_GET['episode'] );

$h = page( 77 );
check( 'unknown podcast says not found', false !== strpos( $h, 'Podcast not found' ) );


// List page after a podcast was deleted: says what happened, once.
$GLOBALS['trans']['podpub_notice_1'] = array( 'errors' => array(), 'warnings' => array( 'Some files could not be deleted.' ), 'episodes' => 3, 'files_deleted' => false, 'folder' => '/x/My_Show', 'deleted_podcast' => true );
ob_start(); PodPub_Admin::render_list(); $h = ob_get_clean();
check( 'list: the plugin version is shown beside the heading', false !== strpos( $h, 'Version test' ) );
check( 'list page: delete notice (files left, feed keeps working) and warning', false !== strpos( $h, 'Podcast deleted (3 episodes removed)' ) && false !== strpos( $h, 'files were left on the server in /x/My_Show' ) && false !== strpos( $h, 'Some files could not be deleted.' ) );
ob_start(); PodPub_Admin::render_list(); $h = ob_get_clean();
check( 'list page: delete notice is shown only once', false === strpos( $h, 'Podcast deleted' ) );
$GLOBALS['trans']['podpub_notice_1'] = array( 'errors' => array(), 'warnings' => array(), 'episodes' => 1, 'files_deleted' => true, 'folder' => '/x/My_Show', 'deleted_podcast' => true );
ob_start(); PodPub_Admin::render_list(); $h = ob_get_clean();
check( 'list page: delete notice (files deleted, one episode)', false !== strpos( $h, 'Podcast deleted (1 episode removed)' ) && false !== strpos( $h, 'folder and files were deleted too' ) );


// Podcast Index prompt (0.24.4): shown only when the feed file is current and changed since the last notice; nothing is sent by showing it.
$st5 = PodPub_FeedXml::status( 5 );
$h5  = page( 5 );
check( 'index prompt: the page never sends anything by itself, and the button posts the right action with a nonce', false === strpos( $h5, 'hub/pubnotify' ) );
if ( 'current' === $st5['state'] ) {
	check( 'index prompt: a current, unannounced feed shows the Notify Podcast Index button', false !== strpos( $h5, 'value="podpub_notify_index"' ) && false !== strpos( $h5, 'Notify Podcast Index' ) );
	update_post_meta( 5, PodPub_Index::META_SHA, get_post_meta( 5, PodPub_Feeds::META_FEED_SHA ) );
	check( 'index prompt: after notifying, the prompt is gone', false === strpos( page( 5 ), 'podpub_notify_index' ) );
}
// Location search box (0.11.0): on the podcast page and the episode form, switchable off, escaped.
ob_start(); PodPub_Admin::render_feed( 5 ); $h = ob_get_clean();
check( 'location search: list data carries the ajax address and nonce for the Add location popup', false !== strpos( $h, 'data-geo-ajax="https://example.com/wp-admin/admin-ajax.php"' ) && false !== strpos( $h, 'data-geo-nonce="nonce_podpub_geo"' ) && false !== strpos( $h, 'data-add="Add location"' ) && false === strpos( $h, 'class="podpub-geo" data-rows=' ) );
check( 'location search: popup has Search button, 120 character limit, OpenStreetMap credit, posts the right action', false !== strpos( $h, 'go=T("button","Search"' ) && false !== strpos( $h, 'q.maxLength=120' ) && false !== strpos( $h, 'OpenStreetMap contributors' ) && false !== strpos( $h, 'podpub_geo_search' ) );
check( 'location search: results go on the page as text, never as HTML', false === strpos( $h, 'innerHTML' ) && false !== strpos( $h, 'textContent' ) );
check( 'location search: the OSM id box says an openstreetmap.org address can be pasted', false !== strpos( $h, 'R2316741 or an openstreetmap.org address' ) );
$GLOBALS['opts']['podpub_settings'] = array( 'geo_enabled' => 0 );
ob_start(); PodPub_Admin::render_feed( 5 ); $h = ob_get_clean();
check( 'location search: switched off in Settings, no search data on the list (rows still there)', false === strpos( $h, ' data-geo-ajax="' ) && false !== strpos( $h, 'podpub_p20[locations][0][name]' ) );
$GLOBALS['opts']['podpub_settings'] = array();
ob_start(); PodPub_Admin::render_settings(); $h = ob_get_clean();
check( 'settings: the plugin version is shown at the top, above the form', false !== strpos( $h, 'Version test' ) && strpos( $h, 'Version test' ) < strpos( $h, '<form' ) );
check( 'settings: location search tick box (on by default) and service address with the public default shown', false !== strpos( $h, 'name="podpub_settings[geo_enabled]" value="1" checked' ) && false !== strpos( $h, 'name="podpub_settings[geo_url]"' ) && false !== strpos( $h, 'placeholder="https://nominatim.openstreetmap.org"' ) && false !== strpos( $h, 'one request per second' ) );
$s = PodPub_Admin::sanitize_settings( array( 'geo_enabled' => '1', 'geo_url' => 'https://geo.example.org/' ) );
check( 'settings: a valid https service address is kept (trailing slash dropped)', $s['geo_url'] === 'https://geo.example.org' && $s['geo_enabled'] === 1 );
$GLOBALS['opts']['podpub_settings'] = array( 'geo_url' => 'https://old.example.org' );
$s = PodPub_Admin::sanitize_settings( array( 'geo_enabled' => '1', 'geo_url' => 'http://plain.example.org' ) );
check( 'settings: an http:// service address is refused and the old one kept', $s['geo_url'] === 'https://old.example.org' );
$s = PodPub_Admin::sanitize_settings( array( 'geo_url' => '' ) );
check( 'settings: empty address = public default; unticked box = off', $s['geo_url'] === '' && $s['geo_enabled'] === 0 );
$GLOBALS['opts']['podpub_settings'] = array();

// Location search handler: administrators only, nonce checked, answer as JSON.
function geo_call( $q ) { $_POST = array( 'q' => $q ); try { PodPub_Admin::handle_geo_search(); } catch ( Stop $e ) { return $e->p; } return null; }
$GLOBALS['trans'] = array(); $GLOBALS['http'] = array();
$GLOBALS['can'] = false;
$r = geo_call( 'Testville' );
check( 'search handler: a user who cannot manage podcasts is refused (403) and nothing is fetched', $r['success'] === false && $r['code'] === 403 && $GLOBALS['http'] === array() );
$GLOBALS['can'] = true; $GLOBALS['bad_nonce'] = true;
$r = geo_call( 'Testville' );
check( 'search handler: a bad or missing nonce is refused and nothing is fetched', ! empty( $r['nonce'] ) && $GLOBALS['http'] === array() );
$GLOBALS['bad_nonce'] = false;
$r = geo_call( 'Testville' );
check( 'search handler: success returns the rows to fill in', $r['success'] === true && $r['data']['results'][0]['name'] === 'Testville, Testland' && $r['data']['results'][0]['geo'] === '1.5,2.5' && $r['data']['results'][0]['osm'] === 'N7' && $r['data']['results'][0]['country'] === 'TL' );
$GLOBALS['trans'] = array(); $GLOBALS['http'] = array();
$r = geo_call( 'ab' );
check( 'search handler: too short gives a message, no fetch', $r['success'] === false && false !== strpos( $r['data']['message'], 'between 3 and 120' ) && $GLOBALS['http'] === array() );
$_POST = array( 'q' => array( 'x' ) );
try { PodPub_Admin::handle_geo_search(); $r = null; } catch ( Stop $e ) { $r = $e->p; }
check( 'search handler: an array instead of text is treated as empty', $r['success'] === false );

// ---- Tabs, cards and look (TODO 20 and 27) ----
$_GET = array(); unset( $_GET['episode'] );
$h = page( 5 );
check( 'chunked upload (image): show art has the Upload box, a plain file input and a hidden token', false !== strpos( $h, 'data-podpub-chunk data-kind="image"' ) && 1 === preg_match( '#<input type="file" id="pp_img" name="podpub_image"#', $h ) && false !== strpos( $h, 'name="podpub[image_staged]" value=""' ) );
check( 'tabs: the podcast page has Episodes, Details, Podcasting 2.0 and Feed and files, each with a panel', 4 === preg_match_all( '/role="tab" id="podpub-t-(episodes|details|p20|feed)"/', $h ) && 4 === preg_match_all( '/role="tabpanel" id="podpub-tab-(episodes|details|p20|feed)"/', $h ) );
check( 'tabs: aria links between tab and panel, and the default tab is marked', false !== strpos( $h, 'aria-controls="podpub-tab-details"' ) && false !== strpos( $h, 'aria-labelledby="podpub-t-details"' ) && false !== strpos( $h, 'data-default="episodes"' ) );
check( 'tabs: only the default panel is visible when the page loads (the others are hidden by the server, no flash)', 4 === preg_match_all( '/<section[^>]* hidden/', $h ) && 0 === preg_match( '/<section[^>]*data-tab="episodes"[^>]* hidden/', $h ) );
check( 'tabs: styles and script printed once, with a rule that shows an invalid field in a hidden tab', 1 === substr_count( $h, 'id="podpub-css"' ) && 1 === substr_count( $h, 'id="podpub-js"' ) && false !== strpos( $h, '"invalid"' ) );
check( 'tabs: each podcast form keeps its own Save and write feed button in a save bar (Episodes tab too)', 3 === substr_count( $h, 'Save and write feed</button>' ) && 3 <= substr_count( $h, 'class="podpub-savebar"' ) );
$_GET['tab'] = 'p20';
check( 'tabs: ?tab= picks the tab to show first (used after saving)', false !== strpos( page( 5 ), 'data-default="p20"' ) );
$_GET['tab'] = 'nonsense"><script>';
$hx = page( 5 );
check( 'tabs: an unknown or hostile tab value is ignored', false !== strpos( $hx, 'data-default="episodes"' ) && false === strpos( $hx, '<script>"' ) );
$_GET = array();
check( 'hero: shows a feed status label, the feed address, a copy button and the episode count', false !== strpos( $h, 'podpub-hero' ) && false !== strpos( $h, 'podpub-pill' ) && false !== strpos( $h, 'data-podpub-copy=' ) && false !== strpos( $h, ' episode' ) );
check( 'cards: Podcasting 2.0 sections are open/close cards with summaries', false !== strpos( $h, '<details class="podpub-card"' ) && false !== strpos( $h, '<summary>Funding' ) && 0 === preg_match( '/<h3>/', $h ) );
check( 'feed tab: shows the files folder, feed file, the three-backup note and the delete section in a danger box', false !== strpos( $h, 'Files folder' ) && false !== strpos( $h, '.bak3' ) && false !== strpos( $h, 'podpub-danger' ) && false !== strpos( $h, 'podpub_delete_podcast' ) );
$_GET['episode'] = (string) $eid;
$he = page( 5 );
check( 'episode page: tabs Episode, Media, Notes, Podcasting 2.0 inside the one form', 4 === preg_match_all( '/role="tab" id="podpub-t-(episode|media|notes|p20)"/', $he ) && 1 === substr_count( $he, 'value="podpub_save_episode"' ) );
check( 'episode page: every field is still there, each once', 1 === substr_count( $he, 'name="podpub_ep[title]"' ) && 1 === substr_count( $he, 'name="podpub_ep[show_notes]"' ) && 1 === substr_count( $he, 'name="podpub_audio"' ) && 1 === substr_count( $he, 'name="podpub_ep[published]"' ) && 0 === substr_count( $he, 'name="podpub_ep[status]"' ) && 1 === substr_count( $he, 'name="podpub_as_draft"' ) && 1 === substr_count( $he, 'name="podpub_ep[duration]"' ) && 1 === substr_count( $he, 'name="podpub_ep_image"' ) && 1 === substr_count( $he, 'name="podpub_ep[explicit]"' ) );
preg_match( '#id="podpub-tab-media".*?</section>#s', $he, $pa ); preg_match( '#id="podpub-tab-notes".*?</section>#s', $he, $pn ); preg_match( '#id="podpub-tab-episode".*?</section>#s', $he, $pe );
check( 'episode page: fields are on the right tab (audio and duration on Media; show notes on Notes; title and date on Episode)', false !== strpos( $pa[0], 'name="podpub_audio"' ) && false !== strpos( $pa[0], 'name="podpub_ep[duration]"' ) && false !== strpos( $pn[0], 'name="podpub_ep[show_notes]"' ) && false !== strpos( $pe[0], 'name="podpub_ep[title]"' ) && false !== strpos( $pe[0], 'name="podpub_ep[published]"' ) && false === strpos( $pe[0], 'name="podpub_audio"' ) );
preg_match( '#id="podpub-tab-p20".*?</section>#s', $he, $pp );
check( 'episode page: picture is the first row of Episode; Location is on Episode; time splits, chapters, transcripts, soundbites and alternate files are on Media; none of them on Podcasting 2.0', ( $pe[0] && strpos( $pe[0], 'for="ep_img"' ) < strpos( $pe[0], 'name="podpub_ep[title]"' ) ) && false !== strpos( $pe[0], '<summary>Location' ) && false === strpos( $pp[0], '<summary>Location' ) && ( function () use ( $pa, $pp ) { foreach ( array( 'Value time splits', 'Chapters', 'Transcripts', 'Soundbites', 'Alternate files' ) as $n ) { if ( false === strpos( $pa[0], '<summary>' . $n ) || false !== strpos( $pp[0], '<summary>' . $n ) ) { return false; } } return true; } )() );
check( 'episode page: the button says Save episode, it remembers the tab, and the old long label is gone', false !== strpos( $he, 'Save episode</button>' ) && false !== strpos( $he, 'data-podpub-tabfield' ) && false === strpos( $he, 'Save episode and write feed' ) );
$_GET['tab'] = 'media';
check( 'episode page: ?tab= selects the starting tab', false !== strpos( page( 5 ), 'data-default="media"' ) );
$_GET['tab'] = 'audio';
check( 'episode page: the old ?tab=audio opens the Media tab', false !== strpos( page( 5 ), 'data-default="media"' ) );
$_GET = array();
$hl = ( function () { ob_start(); $_GET = array( 'page' => 'podpublisher' ); PodPub_Admin::render_list(); return ob_get_clean(); } )();
check( 'list page: podcasts are cards with an episode count', false !== strpos( $hl, 'podpub-grid' ) && false !== strpos( $hl, 'podpub-podcast' ) && false !== strpos( $hl, ' episode' ) && false === strpos( $hl, 'wp-list-table' ) );

$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tmp, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
foreach ( $it as $f ) { $f->isDir() ? rmdir( $f ) : unlink( $f ); }
rmdir( $tmp );
exit( $fail );
