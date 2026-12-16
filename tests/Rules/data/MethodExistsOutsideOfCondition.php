<?php

// Static method introduced in a subsequent major (6.5.0) after a check that isn't used as a guard
$has_method = method_exists( 'WP_Block_Bindings_Registry', 'get_instance' );
$registry = WP_Block_Bindings_Registry::get_instance();
