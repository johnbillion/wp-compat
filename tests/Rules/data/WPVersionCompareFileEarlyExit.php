<?php

namespace WPCompat\Tests\WPVersionCompareFileEarlyExit;

use WP_CLI\Utils;

if ( Utils\wp_version_compare( '6.1', '<' ) ) {
	return;
}

// ============= //
// Failing usage //
// ============= //

// PHP declares functions and classes when the file is compiled, so they exist even when the
// file returns early and can be called from elsewhere.

// Function introduced in 6.1.0 inside a function declared after the early return
function fails_in_function(): void {
	get_template_hierarchy( 'foo' );
}

// Function introduced in 6.1.0 inside a method of a class declared after the early return
class FailsInClass {
	public function method(): void {
		get_template_hierarchy( 'foo' );
	}
}

// Function introduced in 6.1.0 inside a method of a trait declared after the early return
trait FailsInTrait {
	public function method(): void {
		get_template_hierarchy( 'foo' );
	}
}

// PHPStan only analyses trait methods in the context of a class that uses the trait
class UsesFailsInTrait {
	use FailsInTrait;
}


// ============= //
// Passing usage //
// ============= //

// Function introduced in 6.1.0 at the top level after the early return
get_template_hierarchy( 'foo' );

// Function introduced in 6.1.0 inside a closure created after the early return
$closure = function (): void {
	get_template_hierarchy( 'foo' );
};
