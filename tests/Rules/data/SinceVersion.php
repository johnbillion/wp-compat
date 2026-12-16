<?php

// ============= //
// Failing usage //
// ============= //

// Method introduced in a point release of the tested major (6.0.3)
$query = new WP_Date_Query( [] );
$query->sanitize_relation( 'AND' );

// Method introduced in a subsequent major (6.1.0)
$cache = new WP_Object_Cache();
$cache->flush_group( 'foo' );

// Method introduced in a subsequent major (6.1.0) surrounded by an uneffective conditional
if ( class_exists( 'WP_Object_Cache' ) ) {
	$cache = new WP_Object_Cache();
	$cache->flush_group( 'foo' );
}

// Function introduced in a subsequent major (6.1.0)
get_template_hierarchy( 'foo' );

// Inherited method introduced in a subsequent major (6.1.0)
class My_Date_Query extends WP_Date_Query {}
class Best_Date_Query extends My_Date_Query {}
$query = new Best_Date_Query( [] );
$query->sanitize_relation( 'AND' );

// Static method introduced in a subsequent major (6.5.0)
$registry = WP_Block_Bindings_Registry::get_instance();

// Second call to a function introduced in a subsequent major (6.1.0) after an earlier guard that does not apply to the second call
if ( function_exists( 'get_template_hierarchy' ) ) {
	get_template_hierarchy( 'foo' );
}
get_template_hierarchy( 'foo' );

class Another_Date_Query extends WP_Date_Query {
	public function foo() {
		// Calling a method on this instance introduced in a subsequent major (6.1.0)
		$this->sanitize_relation( 'AND' );
	}
}
$query = new Another_Date_Query( [] );
$query->foo();

// Filter introduced in a subsequent major (6.1.0)
add_filter( 'ajax_term_search_results', 'custom_filter_callback' );

// Action introduced in a subsequent major (6.3.0)
add_action( 'wp_cache_set_last_changed', 'custom_action_callback' );

// Parameter introduced in a subsequent major (6.1.0)
load_textdomain( 'domain', '/path/to/file', 'en_US' );

// Method parameter introduced in a subsequent major (6.3.0)
$theme_json = new WP_Theme_JSON();
$theme_json->sanitize( [], [], [], [] );

// Named parameter introduced in a subsequent major (6.1.0)
load_textdomain( 'domain', '/path/to/file', locale: 'en_US' );

// Filter parameter introduced in a subsequent major (6.3.0)
add_filter( 'pre_trash_post', 'custom_filter_callback', 10, 3 );

// Action parameter introduced in a subsequent major (6.4.0)
add_action( '_wp_put_post_revision', 'custom_action_callback', 10, 2 );

// Key of an array parameter introduced in a subsequent major (6.7.0)
register_meta( 'post', 'my_meta_key', [ 'label' => 'My meta key' ] );

// Key of a named array parameter introduced in a subsequent major (6.1.0)
wp_get_attachment_image( 1, 'thumbnail', false, attr: [ 'decoding' => 'async' ] );

// Key of an array parameter of a method introduced in a subsequent major (6.6.0)
$theme_json = new WP_Theme_JSON();
$theme_json->get_stylesheet( [], null, [ 'skip_root_layout_styles' => true ] );

// Key introduced in a subsequent major (6.7.0) added to the array before it's passed
$meta_args = [ 'type' => 'string' ];
$meta_args['label'] = 'My meta key';
register_meta( 'post', 'my_meta_key', $meta_args );

// Static method introduced in a subsequent major (6.5.0) guarded by a check for a different method
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_registered' ) ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
}

// Static method introduced in a subsequent major (6.5.0) guarded by a check on a different class
if ( method_exists( 'WP_Block_Type_Registry', 'get_instance' ) ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
}

// Static method introduced in a subsequent major (6.5.0) called in the else branch of a check
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) ) {
	$registry = null;
} else {
	$registry = WP_Block_Bindings_Registry::get_instance();
}

// Static method introduced in a subsequent major (6.5.0) called in the elseif branch of a check
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) ) {
	$registry = null;
} elseif ( wp_doing_ajax() ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
}

// Static method introduced in a subsequent major (6.5.0) guarded by a negated check
if ( ! method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
}

// Static method introduced in a subsequent major (6.5.0) guarded by one side of an || check
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) || wp_doing_ajax() ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
}


// ============= //
// Passing usage //
// ============= //

class TestClass {}
$test_instance = new TestClass();

// Function introduced in a subsequent major (6.1.0) correctly guarded
if ( function_exists( 'get_template_hierarchy' ) ) {
	get_template_hierarchy( 'foo' );
}

// Method introduced in a point release of the tested major (6.0.3) correctly guarded
$query = new WP_Date_Query( [] );
if ( method_exists( $query, 'sanitize_relation' ) ) {
	$query->sanitize_relation( 'AND' );
}

// Method introduced in a point release of the tested major (6.0.3) correctly guarded
if ( method_exists( 'WP_Date_Query', 'sanitize_relation' ) ) {
	$query = new WP_Date_Query( [] );
	$query->sanitize_relation( 'AND' );
}

// Method introduced in a point release of the tested major (6.0.3) with additional code after the guard
$query = new WP_Date_Query( [] );
if ( method_exists( $query, 'sanitize_relation' ) ) {
	do_something_unrelated();

	for ( $i = 0; $i < 10; $i++ ) {
		$query->sanitize_relation( 'AND' );
	}
}

// Inherited method introduced in a subsequent major (6.1.0) correctly guarded
if ( method_exists( 'Best_Date_Query', 'sanitize_relation' ) ) {
	$query = new Best_Date_Query( [] );
	$query->sanitize_relation( 'AND' );
}

// Method introduced in the tested version (6.0.0)
$locale = new WP_Locale();
$locale->get_list_item_separator();

// Method introduced in a prior major (5.9.0)
$debug = new WP_Debug_Data();
$debug->get_mysql_var( 'foo' );

// Function introduced in a prior major (5.8.0)
get_adjacent_image_link();

// Static method introduced in a prior major (3.7.0)
$should_upgrade = Core_Upgrader::should_update_to_version( 'foo' );

function boop(): void {
	if ( ! function_exists( 'get_template_hierarchy' ) ) {
		return;
	}

	// Function introduced in a subsequent major (6.1.0) correctly guarded
	get_template_hierarchy( 'foo' );
}
boop();

function beep(): void {
	if ( ! method_exists( 'Best_Date_Query', 'sanitize_relation' ) ) {
		return;
	}

	// Method introduced in a subsequent major (6.1.0) but guarded by a return
	if ( method_exists( 'WP_Date_Query', 'sanitize_relation' ) ) {
		$query = new WP_Date_Query( [] );
		$query->sanitize_relation( 'AND' );
	}
}
beep();

// Key of an array parameter introduced in a prior major (5.9.0)
register_post_type( 'my_post_type', [ 'rest_namespace' => 'my-plugin/v1' ] );

// Key introduced in a subsequent major (6.7.0) which is only conditionally present
$conditional_meta_args = [ 'type' => 'string' ];
if ( wp_rand() ) {
	$conditional_meta_args['label'] = 'My meta key';
}
register_meta( 'post', 'my_meta_key', $conditional_meta_args );

// Variable function name:
$function_name = $_GET['foo'];
$function_name();

// Variable method name:
$method_name = $_GET['foo'];
TestClass::$method_name();
$test_instance->$method_name();

// Concatenated method name:
$concat = $_GET['foo'];
TestClass::{'template_args_' . $concat}();
$test_instance->{'template_args_' . $concat}();

// Encapsed string method name:
$foo = $_GET['foo'];
TestClass::{"template_args_$foo"}();
$test_instance->{"template_args_$foo"}();

// Closure:
$my_closure = function() {};
$my_closure();

// Filter introduced in a prior major (2.1.0)
add_filter( '_get_page_link', 'custom_page_link_callback' );

// Action introduced in a prior major (2.2.0)
add_action( '_admin_menu', 'custom_admin_menu_callback' );

// Filter that does not exist
add_filter( 'non_existent_filter', 'custom_non_existent_callback' );

// Filter with variable name
$filter_name = $_GET['filter'];
add_filter( $filter_name, 'custom_filter_callback' );

// Function call without using parameter introduced in a subsequent major (6.1.0)
load_textdomain( 'domain', '/path/to/file' );

// Method call without using parameter introduced in a subsequent major (6.3.0)
$theme_json = new WP_Theme_JSON();
$theme_json->sanitize( [] );

// Filter call without using parameter introduced in a subsequent major (6.3.0)
add_filter( 'pre_trash_post', 'custom_filter_callback', 10, 1 );

// Action call without using parameter introduced in a subsequent major (6.4.0)
add_action( '_wp_put_post_revision', 'custom_action_callback', 10, 1 );

// Static method introduced in a subsequent major (6.5.0) correctly guarded
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
}

// Static method introduced in a subsequent major (6.5.0) correctly guarded using a class constant
if ( method_exists( WP_Block_Bindings_Registry::class, 'get_instance' ) ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
}

// Static method introduced in a subsequent major (6.5.0) correctly guarded with an else branch
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
} else {
	$registry = null;
}

// Static method introduced in a subsequent major (6.5.0) correctly guarded by one side of an && check
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) && wp_doing_ajax() ) {
	$registry = WP_Block_Bindings_Registry::get_instance();
}

// Static method introduced in a subsequent major (6.5.0) correctly guarded and called within the condition
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) && WP_Block_Bindings_Registry::get_instance() ) {
	$registry = null;
}

// Static method introduced in a subsequent major (6.5.0) correctly guarded and called within a nested block
if ( method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) ) {
	if ( wp_doing_ajax() ) {
		$registry = WP_Block_Bindings_Registry::get_instance();
	}
}

// Static method introduced in a subsequent major (6.5.0) correctly guarded by a ternary
$registry = method_exists( 'WP_Block_Bindings_Registry', 'get_instance' ) ? WP_Block_Bindings_Registry::get_instance() : null;
