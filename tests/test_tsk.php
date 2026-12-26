<?php
// Time splits from The Split Kit: saved data, event links, offset, skipped blocks.
define( 'ABSPATH', __DIR__ );
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function esc_url_raw( $s ) { return $s; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
class WP_Error { public function __construct( $c = '', $m = '' ) { $this->m = $m; } public function get_error_message() { return $this->m; } }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
$GLOBALS['reply'] = null;
$GLOBALS['asked'] = array();
function wp_safe_remote_get( $url, $args ) { $GLOBALS['asked'][] = array( $url, $args ); return $GLOBALS['reply']; }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
foreach ( array( 'p20', 'details', 'splits-import', 'tsk' ) as $c ) {
	require __DIR__ . '/../plugin/includes/class-podpub-' . $c . '.php';
}

$fail = 0;
function ok( $cond, $msg ) { global $fail; echo ( $cond ? 'ok   ' : 'FAIL ' ) . $msg . "\n"; if ( ! $cond ) { $fail = 1; } }
function run( $text, $offset = '' ) {
	$e = array();
	$w = array();
	$r = PodPub_SplitsImport::parse( $text, $e, $w, $offset );
	return array( $r, implode( ' | ', $e ), implode( ' | ', $w ) );
}
$feed = '2b62ef49-fcff-523c-b81a-0a7dde2b0609';
$ev   = 'd6888f47-9255-4019-9ba1-35fdc1072378';
function block( $title, $start, $dur, $more = array() ) {
	global $feed;
	return $more + array( 'title' => $title, 'startTime' => $start, 'duration' => $dur, 'feedGuid' => $feed, 'itemGuid' => 'item-' . $title, 'feedUrl' => 'https://example.com/f.xml', 'settings' => array( 'split' => 95 ), 'value' => array( 'destinations' => array( array( 'split' => 100 ) ) ) );
}
$data = array(
	'status'   => 'success',
	'settings' => array( 'broadcastMode' => 'edit', 'splits' => 95 ),
	'blocks'   => array(
		array( 'title' => 'Show', 'settings' => array( 'split' => 95, 'default' => true ), 'value' => array( 'destinations' => array() ) ),
		block( 'One', 1132.643, 227.213 ),
		block( 'Two', 2196.431, 201.096 ),
		null,
	),
);
$json = json_encode( $data );

list( $r, $e, $w ) = run( $json );
ok( '' === $e && 2 === count( $r ), 'saved data gives two splits, the default block is not one' );
ok( '1133' === $r[0]['start'] && '227' === $r[0]['duration'] && '95' === $r[0]['remote_percent'] && $feed === $r[0]['feed_guid'] && 'item-One' === $r[0]['item_guid'], 'times are whole seconds; percentage and GUIDs kept' );
$errors = array();
$out    = PodPub_P20::timesplits( array( 'timesplits' => $r ), array( 'recipients' => array( 1 ) ), $errors );
ok( ! $errors && 2 === count( $out ), 'the rows pass the normal time split checks' );

list( $r ) = run( $json, '+1:05' );
ok( '1198' === $r[0]['start'], 'an offset is added' );
list( $r, $e, $w ) = run( $json, '-2000' );
ok( 1 === count( $r ) && '196' === $r[0]['start'] && false !== strpos( $w, '"One"' ), 'a split pushed before the start is left out and named' );
list( $r, $e ) = run( $json, 'soon' );
ok( '' !== $e, 'a bad offset is refused' );

$d = $data;
$d['blocks'] = array(
	$data['blocks'][0],
	block( 'Zero', 0, 10 ),
	block( 'No length', 50, null ),
	block( 'No start', null, 10 ),
	block( 'Own pay', 60, 10, array( 'feedGuid' => '' ) ),
	array( 'title' => 'Just a chapter', 'startTime' => 70, 'duration' => 5 ),
	block( 'Over', 5, 10 ),
	block( 'Default', 200, 10, array( 'settings' => array( 'default' => true ) ) ),
	block( 'Bad guid', 300, 10, array( 'feedGuid' => 'nope' ) ),
);
list( $r, $e, $w ) = run( json_encode( $d ) );
ok( 2 === count( $r ) && '0' === $r[0]['start'], 'a start of 0 is kept' );
foreach ( array( 'No length', 'No start', 'Own pay', 'Bad guid' ) as $n ) {
	ok( false !== strpos( $w, $n ), 'left out and named: ' . $n );
}
ok( false === strpos( $w, 'Just a chapter' ) && false === strpos( $w, '"Default"' ), 'chapter and default blocks are passed over quietly' );
ok( false !== strpos( $w, 'starts before' ), 'an overlap is reported' );
$d['settings']['includeDefault'] = true;
list( $r ) = run( json_encode( $d ) );
ok( 3 === count( $r ) && '100' === $r[2]['remote_percent'], 'includeDefault keeps default blocks; no percentage means 100' );

$GLOBALS['reply'] = array( 'code' => 200, 'body' => $json );
list( $r, $e ) = run( 'https://www.thesplitkit.com/live/' . $ev );
ok( '' === $e && 2 === count( $r ), 'an event link is fetched' );
ok( PodPub_TSK::API . $ev === $GLOBALS['asked'][0][0] && 0 === $GLOBALS['asked'][0][1]['redirection'], 'only the GUID goes to the fixed address, no redirects' );
list( $r ) = run( $ev );
ok( 2 === count( $r ), 'a bare event GUID works' );
$n = count( $GLOBALS['asked'] );
list( $r, $e ) = run( 'https://evil.example/live/' . $ev );
ok( '' !== $e && count( $GLOBALS['asked'] ) === $n, 'another site is refused and not fetched' );
foreach ( array( new WP_Error( 'x', 'timed out' ), array( 'code' => 500, 'body' => '' ), array( 'code' => 200, 'body' => '<html>' ) ) as $bad ) {
	$GLOBALS['reply'] = $bad;
	list( $r, $e ) = run( $ev );
	ok( ! $r && false !== strpos( $e, 'saved copy' ), 'a failed fetch is an error that offers the file way' );
}
list( $r, $e, $w ) = run( "start,duration,feed_guid\n10,20,$feed", '5' );
ok( '10' === $r[0]['start'] && false !== strpos( $w, 'offset' ), 'other imports are unchanged; the offset is ignored with a note' );

exit( $fail );
