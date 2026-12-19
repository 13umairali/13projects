<?php
/*
 * Created by Artureanec
*/

$sidebar_args             = neuros_get_sidebar_args();
$neuros_sidebar_name      = $sidebar_args['sidebar_name'];
$neuros_sidebar_position  = $sidebar_args['sidebar_position'];
$additional_class         = $sidebar_args['additional_class'];

if ($neuros_sidebar_position !== 'none' && is_active_sidebar($neuros_sidebar_name) ) {
    echo '<aside class="sidebar sidebar-position-' . esc_attr($neuros_sidebar_position) . esc_attr($additional_class) . '" id="simple-sidebar-default">';
        dynamic_sidebar($neuros_sidebar_name);
        echo '<div class="shop-hidden-sidebar-close"></div>';
    echo "</aside>";
    if ( $additional_class == ' simple-sidebar' ) {
        echo '<div class="simple-sidebar-trigger" data-id="default"></div>';
    }
}