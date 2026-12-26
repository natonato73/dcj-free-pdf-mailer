<?php
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['dcj_test_options'] = array();

function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function add_action() {}
function add_shortcode() {}
function register_activation_hook() {}
function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['dcj_test_options'] )
		? $GLOBALS['dcj_test_options'][ $key ]
		: $default;
}
function update_option( $key, $value ) {
	$GLOBALS['dcj_test_options'][ $key ] = $value;
	return true;
}
function add_option( $key, $value, $deprecated = '', $autoload = null ) {
	if ( array_key_exists( $key, $GLOBALS['dcj_test_options'] ) ) {
		return false;
	}
	$GLOBALS['dcj_test_options'][ $key ] = $value;
	return true;
}
function delete_option( $key ) {
	if ( ! array_key_exists( $key, $GLOBALS['dcj_test_options'] ) ) {
		return false;
	}
	unset( $GLOBALS['dcj_test_options'][ $key ] );
	return true;
}
function sanitize_key( $value ) {
	$value = strtolower( (string) $value );
	return preg_replace( '/[^a-z0-9_\-]/', '', $value );
}
function absint( $value ) { return abs( (int) $value ); }

require dirname( __DIR__ ) . '/dcj-free-pdf-mailer.php';

function dcj_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

$plugin = new DCJ_Free_PDF_Mailer();

$acquire = new ReflectionMethod( 'DCJ_Free_PDF_Mailer', 'acquire_submission_lock' );
$acquire->setAccessible( true );
$release = new ReflectionMethod( 'DCJ_Free_PDF_Mailer', 'release_submission_lock' );
$release->setAccessible( true );
$lock_name_method = new ReflectionMethod( 'DCJ_Free_PDF_Mailer', 'get_submission_lock_option_name' );
$lock_name_method->setAccessible( true );

$key = md5( 'dcj-083-ja' . 'double-submit@example.com' );

dcj_assert( true === $acquire->invoke( $plugin, $key ), 'first in-flight lock is acquired' );
dcj_assert( false === $acquire->invoke( $plugin, $key ), 'second concurrent lock is rejected' );
$release->invoke( $plugin, $key );
dcj_assert( true === $acquire->invoke( $plugin, $key ), 'lock can be acquired again after release' );
$release->invoke( $plugin, $key );

$lock_name = $lock_name_method->invoke( $plugin, $key );
$GLOBALS['dcj_test_options'][ $lock_name ] = time() - DCJ_Free_PDF_Mailer::SUBMISSION_LOCK_EXPIRE - 1;
dcj_assert( true === $acquire->invoke( $plugin, $key ), 'stale in-flight lock is recovered' );
dcj_assert(
	$GLOBALS['dcj_test_options'][ $lock_name ] > time() - 5,
	'stale lock timestamp is replaced with a fresh value'
);
$release->invoke( $plugin, $key );

// 1.8.3-rc1 uses the shared script instead of the older per-form inline handler.
$source = file_get_contents( dirname( __DIR__ ) . '/assets/js/dcj-fpm-recaptcha.js' );
$guard_pos = strpos( $source, "if (form.getAttribute('data-dcj-recaptcha-submitting') === '1')" );
$lock_pos = strpos( $source, "form.setAttribute('data-dcj-recaptcha-submitting', '1');" );
$disable_pos = strpos( $source, 'if (button) button.disabled = true;' );
$execute_pos = strpos( $source, 'window.grecaptcha.execute(siteKey' );
dcj_assert( false !== $guard_pos, 'repeat submit event has a shared client guard' );
dcj_assert( false !== $lock_pos && false !== $disable_pos && false !== $execute_pos, 'lock, disabled button and execution exist' );
dcj_assert( $lock_pos < $execute_pos && $disable_pos < $execute_pos, 'client lock and button disable precede reCAPTCHA' );
// Actual multi-form submissions and blocked retries are tested separately by recaptcha-client-tests.cjs.

echo "ALL TESTS PASSED\n";
