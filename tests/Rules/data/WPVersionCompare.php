<?php

namespace WPCompat\Tests\WPVersionCompare;

use WP_CLI;
use WP_CLI\Utils;

// ============= //
// Failing usage //
// ============= //

// Function introduced in 6.1.0 guarded on an older version
if ( Utils\wp_version_compare( '5.9', '>=' ) ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 in the branch for older versions
if ( Utils\wp_version_compare( '6.1', '<' ) ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 in the else branch of a check for newer versions
if ( Utils\wp_version_compare( '6.1', '>=' ) ) {
	$foo = 'bar';
} else {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 when only one side of `||` is checked
if ( Utils\wp_version_compare( '6.1', '>=' ) || wp_rand() ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 after a check that doesn't exit early
function fails_without_exit(): void {
	if ( Utils\wp_version_compare( '6.1', '<' ) ) {
		WP_CLI::warning( 'Requires WordPress 6.1.' );
	}

	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 after a call to `WP_CLI::error()` that doesn't exit
function fails_with_non_exiting_error(): void {
	if ( Utils\wp_version_compare( '6.1', '<' ) ) {
		WP_CLI::error( 'Requires WordPress 6.1.', false );
	}

	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 after a call to `WP_CLI::error()` with a variable `$exit` argument
function fails_with_variable_exit_error( bool $exit ): void {
	if ( Utils\wp_version_compare( '6.1', '<' ) ) {
		WP_CLI::error( 'Requires WordPress 6.1.', $exit );
	}

	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 after a call to `WP_CLI::error()` with an exit code of zero
function fails_with_zero_exit_error(): void {
	if ( Utils\wp_version_compare( '6.1', '<' ) ) {
		WP_CLI::error( 'Requires WordPress 6.1.', 0 );
	}

	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 after a call to `WP_CLI::error()` that doesn't exit, using named arguments
function fails_with_named_non_exiting_error(): void {
	if ( Utils\wp_version_compare( '6.1', '<' ) ) {
		WP_CLI::error( exit: false, message: 'Requires WordPress 6.1.' );
	}

	get_template_hierarchy( 'foo' );
}

// Static method introduced in 6.5.0 guarded on an older version
if ( Utils\wp_version_compare( '6.1', '>=' ) ) {
	\WP_Block_Bindings_Registry::get_instance();
}

// Key introduced in 6.7.0 guarded on an older version
if ( Utils\wp_version_compare( '6.5', '>=' ) ) {
	register_meta( 'post', 'my_meta_key', [ 'label' => 'My meta key' ] );
}


// ============= //
// Passing usage //
// ============= //

// Function introduced in 6.1.0 correctly guarded
if ( Utils\wp_version_compare( '6.1', '>=' ) ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 correctly guarded using the fully qualified name
if ( \WP_CLI\Utils\wp_version_compare( '6.1', '>=' ) ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 correctly guarded with a strict comparison
if ( Utils\wp_version_compare( '6.1', '>' ) ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 correctly guarded on a higher version
if ( Utils\wp_version_compare( '6.2', 'ge' ) ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 correctly guarded alongside another condition
if ( wp_rand() && Utils\wp_version_compare( '6.1', '>=' ) ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 in the else branch of a check for older versions
if ( Utils\wp_version_compare( '6.1', '<' ) ) {
	$foo = 'bar';
} else {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 in the else branch of a negated check
if ( ! Utils\wp_version_compare( '6.1', '>=' ) ) {
	$foo = 'bar';
} elseif ( wp_rand() ) {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 nested inside a correct guard
if ( Utils\wp_version_compare( '6.1', '>=' ) ) {
	foreach ( [ 1, 2 ] as $i ) {
		if ( wp_rand() ) {
			get_template_hierarchy( 'foo' );
		}
	}
}

// Static method introduced in 6.5.0 correctly guarded
if ( Utils\wp_version_compare( '6.5', '>=' ) ) {
	\WP_Block_Bindings_Registry::get_instance();
}

// Parameter introduced in 6.1.0 correctly guarded
if ( Utils\wp_version_compare( '6.1', '>=' ) ) {
	load_textdomain( 'domain', '/path/to/file', 'en_US' );
}

// Key introduced in 6.7.0 correctly guarded
if ( Utils\wp_version_compare( '6.7', '>=' ) ) {
	register_meta( 'post', 'my_meta_key', [ 'label' => 'My meta key' ] );
}

// Filter introduced in 6.1.0 correctly guarded
if ( Utils\wp_version_compare( '6.1', '>=' ) ) {
	add_filter( 'ajax_term_search_results', 'custom_filter_callback' );
}

// Function introduced in 6.1.0 after `WP_CLI::error()` on older versions
function passes_after_error(): void {
	if ( Utils\wp_version_compare( '6.1', '<' ) ) {
		WP_CLI::error( 'Requires WordPress 6.1.' );
	}

	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 after `WP_CLI::error()` with a non-zero exit code on older versions
function passes_after_error_with_exit_code(): void {
	if ( Utils\wp_version_compare( '6.1', '<' ) ) {
		WP_CLI::error( 'Requires WordPress 6.1.', 2 );
	}

	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 after an early return on older versions
function passes_after_return(): void {
	if ( Utils\wp_version_compare( '6.1', '<' ) ) {
		return;
	}

	if ( wp_rand() ) {
		get_template_hierarchy( 'foo' );
	}
}

// Function introduced in 6.1.0 after an exception on older versions
function passes_after_throw(): void {
	if ( Utils\wp_version_compare( '6.1', 'lt' ) ) {
		throw new \Exception( 'Requires WordPress 6.1.' );
	}

	get_template_hierarchy( 'foo' );
}
