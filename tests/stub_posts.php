<?php
// The few WordPress functions the posts and page code uses, for tests that adopt feeds
// (adopting now makes a page and posts). Each is defined only if the test has not already.
if ( ! function_exists( 'current_user_can' ) ) { function current_user_can( $c ) { return true; } }
if ( ! function_exists( 'wp_date' ) ) { function wp_date( $f, $t ) { return gmdate( $f, $t ); } }
if ( ! function_exists( 'get_users' ) ) { function get_users( $a ) { return array(); } }
if ( ! function_exists( 'get_categories' ) ) { function get_categories( $a ) { return array(); } }
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $v ) { return json_encode( $v ); } }
if ( ! function_exists( 'get_option' ) ) { function get_option( $k, $d = false ) { return $d; } }
if ( ! function_exists( 'get_permalink' ) ) { function get_permalink( $id ) { return 'https://example.com/?p=' . $id; } }
if ( ! function_exists( 'wp_trash_post' ) ) { function wp_trash_post( $id ) { if ( isset( $GLOBALS['posts'][ $id ] ) ) { $GLOBALS['posts'][ $id ]->post_status = 'trash'; } } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $s ) { return $s; } }
