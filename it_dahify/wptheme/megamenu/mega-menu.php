<?php
/*
 * Created by Artureanec
*/

function megamenu_add_theme_neuros_1731088309($themes) {
    $themes["neuros_1731088309"] = array(
        'title' => 'Neuros',
        'container_background_from' => 'rgba(0, 0, 0, 0)',
        'container_background_to' => 'rgba(0, 0, 0, 0)',
        'menu_item_align' => 'center',
        'menu_item_background_from' => 'rgba(0, 0, 0, 0)',
        'menu_item_background_hover_from' => 'rgba(241, 241, 241, 0)',
        'menu_item_background_hover_to' => 'rgba(241, 241, 241, 0)',
        'menu_item_spacing' => '17px',
        'menu_item_link_color' => 'rgb(51, 51, 51)',
        'menu_item_link_weight' => 'bold',
        'menu_item_link_text_transform' => 'uppercase',
        'menu_item_link_color_hover' => 'rgb(51, 51, 51)',
        'menu_item_link_weight_hover' => 'bold',
        'menu_item_link_padding_left' => '22px',
        'menu_item_link_padding_right' => '21px',
        'menu_item_link_border_radius_top_left' => '9999px',
        'menu_item_link_border_radius_top_right' => '9999px',
        'menu_item_link_border_radius_bottom_left' => '9999px',
        'menu_item_link_border_radius_bottom_right' => '9999px',
        'panel_background_from' => 'rgb(31, 31, 31)',
        'panel_background_to' => 'rgb(31, 31, 31)',
        'panel_width' => '850px',
        'panel_border_radius_top_left' => '20px',
        'panel_border_radius_top_right' => '20px',
        'panel_border_radius_bottom_left' => '20px',
        'panel_border_radius_bottom_right' => '20px',
        'panel_header_color' => 'rgb(245, 245, 245)',
        'panel_header_text_transform' => 'none',
        'panel_padding_left' => '37px',
        'panel_padding_right' => '31px',
        'panel_padding_top' => '25px',
        'panel_padding_bottom' => '25px',
        'panel_widget_padding_left' => '0px',
        'panel_widget_padding_right' => '0px',
        'panel_widget_padding_top' => '0px',
        'panel_widget_padding_bottom' => '0px',
        'panel_font_size' => '14px',
        'panel_font_color' => 'rgb(245, 245, 245)',
        'panel_font_family' => 'inherit',
        'panel_second_level_font_color' => 'rgb(245, 245, 245)',
        'panel_second_level_font_color_hover' => 'rgb(241, 79, 68)',
        'panel_second_level_text_transform' => 'none',
        'panel_second_level_font' => 'inherit',
        'panel_second_level_font_size' => '17px',
        'panel_second_level_font_weight' => 'normal',
        'panel_second_level_font_weight_hover' => 'normal',
        'panel_second_level_text_decoration' => 'none',
        'panel_second_level_text_decoration_hover' => 'none',
        'panel_second_level_padding_right' => '20px',
        'panel_second_level_padding_top' => '10px',
        'panel_second_level_padding_bottom' => '10px',
        'panel_third_level_font_color' => 'rgb(245, 245, 245)',
        'panel_third_level_font_color_hover' => 'rgb(241, 79, 68)',
        'panel_third_level_font' => 'inherit',
        'panel_third_level_font_size' => '14px',
        'panel_third_level_padding_right' => '20px',
        'panel_third_level_padding_top' => '10px',
        'panel_third_level_padding_bottom' => '10px',
        'flyout_width' => '265px',
        'flyout_menu_background_from' => 'rgb(31, 31, 31)',
        'flyout_menu_background_to' => 'rgb(31, 31, 31)',
        'flyout_border_radius_top_left' => '20px',
        'flyout_border_radius_top_right' => '20px',
        'flyout_border_radius_bottom_left' => '20px',
        'flyout_border_radius_bottom_right' => '20px',
        'flyout_padding_top' => '25px',
        'flyout_padding_bottom' => '25px',
        'flyout_link_padding_left' => '37px',
        'flyout_link_padding_right' => '31px',
        'flyout_link_padding_top' => '10px',
        'flyout_link_padding_bottom' => '10px',
        'flyout_link_height' => '25px',
        'flyout_background_from' => 'rgba(241, 241, 241, 0)',
        'flyout_background_to' => 'rgba(241, 241, 241, 0)',
        'flyout_background_hover_from' => 'rgba(241, 241, 241, 0)',
        'flyout_background_hover_to' => 'rgba(241, 241, 241, 0)',
        'flyout_link_size' => '17px',
        'flyout_link_color' => 'rgb(245, 245, 245)',
        'flyout_link_color_hover' => 'rgb(241, 79, 68)',
        'flyout_link_family' => 'inherit',
        'responsive_breakpoint' => '1279px',
        'line_height' => '1.5',
        'transitions' => 'on',
        'toggle_background_from' => '#222',
        'toggle_background_to' => '#222',
        'mobile_menu_padding_left' => '40px',
        'mobile_menu_padding_right' => '40px',
        'mobile_menu_padding_top' => '25px',
        'mobile_menu_item_height' => '34px',
        'mobile_background_from' => 'rgba(241, 241, 241, 0)',
        'mobile_background_to' => 'rgba(241, 241, 241, 0)',
        'mobile_menu_item_link_font_size' => '14px',
        'mobile_menu_item_link_color' => 'rgb(51, 51, 51)',
        'mobile_menu_item_link_text_align' => 'left',
        'mobile_menu_item_link_color_hover' => 'rgb(241, 79, 68)',
        'mobile_menu_item_background_hover_from' => 'rgba(241, 241, 241, 0)',
        'mobile_menu_item_background_hover_to' => 'rgba(241, 241, 241, 0)',
        'disable_mobile_toggle' => 'on',
        'custom_css' => '/** Push menu onto new line **/ 
        #{$wrap} { 
            clear: both;
            width: 100%;
            text-align: center;
        }
        #{$wrap} #{$menu} > li.mega-menu-item:last-child {
            margin: 0;
        }
        #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu,
        #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu {
            top: 100%;
        }
        #{$wrap} #{$menu} li.mega-align-bottom-left.mega-toggle-on > a.mega-menu-link {
            @include border-radius( $menu_item_link_border_radius_top_left, $menu_item_link_border_radius_top_right, $menu_item_link_border_radius_bottom_right, $menu_item_link_border_radius_bottom_left);
        }
        #{$wrap} #{$menu} li.mega-align-bottom-right.mega-toggle-on > a.mega-menu-link {
            @include border-radius( $menu_item_link_border_radius_top_left, $menu_item_link_border_radius_top_right, $menu_item_link_border_radius_bottom_right, $menu_item_link_border_radius_bottom_left);
        }
        /* Apply Hover Styling to active Mega Menu - Second Level Links */
        #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item.mega-current-menu-item > a.mega-menu-link,
        #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item.mega-current-menu-item > a.mega-menu-link {
            color: $panel_second_level_font_color_hover;
            font-weight: $panel_second_level_font_weight_hover;
            text-decoration: $panel_second_level_text_decoration_hover;
            @include background($panel_second_level_background_hover_from, $panel_second_level_background_hover_to);
        }
         
        /* Apply Hover Styling to active Mega Menu - Third Level Links */
        #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item li.mega-menu-item.mega-current-menu-item > a.mega-menu-link,
        #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item li.mega-menu-item.mega-current-menu-item > a.mega-menu-link {
            color: $panel_third_level_font_color_hover;
            font-weight: $panel_third_level_font_weight_hover;
            text-decoration: $panel_third_level_text_decoration_hover;
            @include background($panel_third_level_background_hover_from, $panel_third_level_background_hover_to);
        }
        /* Apply Hover Styling to active Flyout Links and ancestors */
        #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item > a.mega-menu-link,
        #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-ancestor > a.mega-menu-link,
        #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-page-ancestor > a.mega-menu-link {
            @include background($flyout_background_hover_from, $flyout_background_hover_to);
            font-weight: $flyout_link_weight_hover;
            text-decoration: $flyout_link_text_decoration_hover;
            color: $flyout_link_color_hover;
        }
        @include desktop {
            #{$wrap} #{$menu} > li.mega-menu-item {
                padding: 13px 0;
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item ul.mega-sub-menu {
                top: -25px;
                margin: 0 0 0 1px;
            }
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item > a.mega-menu-link,
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link {
                transition: all .3s;
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout > ul.mega-sub-menu:before,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu:before {
                content: \"\";
                display: block;
                position: absolute;
                width: 100%;
                bottom: 100%;
                left: 0;
                height: 1px;
            }
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item > a.mega-menu-link:before,
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:before {
                content: \"\\\e82b\";
                font: 400 normal 5px / 5px \"fontello\";
                line-height: 25.5px;
                bottom: 6px;
                position: absolute;
                display: block;
                left: 0;
                right: initial;
                width: 16px;
                opacity: 0;
                -webkit-transition: opacity 0.4s;
                transition: opacity 0.4s;
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:before {
                left: 36px;
            }
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item:hover > a.mega-menu-link,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item > a.mega-menu-link {
                padding: 10px 0px 10px 16px !important;
                &:before {
                    opacity: 1;
                }
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item:hover > a.mega-menu-link,
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item a.mega-menu-link{
                padding: 10px 31px 10px 53px !important;
                &:before {
                    opacity: 1;
                }
            }
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator:after,
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator:after {
                position: relative;
                bottom: 2px;
                content: \"\\\e801\" !important;
                font: 400 normal 5px / 5px \"fontello\";
                width: auto;
                height: 1em;
                text-align: center;
                -webkit-transition: transform 0.3s;
                transition: transform 0.3s;
            }
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item-has-children:hover > a.mega-menu-link > span.mega-indicator:after,
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item-has-children:hover > a.mega-menu-link > span.mega-indicator:after {
                -webkit-transform: rotate(-90deg);
                -ms-transform: rotate(-90deg);
                transform: rotate(-90deg);
            }
            
            /* Animated top menu items */
            #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link {
                overflow: hidden;
            }
            #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link > span.text-active {
                display: inline-block;
                -webkit-transition: transform 0.3s, opacity 0.3s;
                transition: transform 0.3s, opacity 0.3s;
            }
            #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link:hover > span.text-active {
                opacity: 0;
                -webkit-transform: translateY(-150%);
                -ms-transform: translateY(-150%);
                transform: translateY(-150%);
            }
            #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link > span:not(.text-active):not(.mega-indicator) {
                position: absolute;
                padding: inherit;
                left: 0;
                top: 0;
                opacity: 0;
                -webkit-transition: transform 0.3s, opacity 0.3s;
                transition: transform 0.3s, opacity 0.3s;
                -webkit-transform: translateY(150%);
                -ms-transform: translateY(150%);
                transform: translateY(150%);
            }
            #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link:hover > span:not(.text-active):not(.mega-indicator) {
                opacity: 1;
                -webkit-transform: translateY(0);
                -ms-transform: translateY(0);
                transform: translateY(0);
            }
        }

        @include mobile {
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link, 
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link,
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item li.mega-menu-item > a.mega-menu-link,      
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item li.mega-menu-item > a.mega-menu-link {
                font-size: 16px;
                font-weight: 600;
                padding: 8px 0;
                color: $mobile_menu_item_link_color;
            }
            #{$wrap} #{$menu} > li.mega-menu-item a.mega-menu-link:hover,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item.mega-current-menu-item > a.mega-menu-link, 
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item.mega-current-menu-item > a.mega-menu-link,
            #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item > a.mega-menu-link, 
            #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-ancestor > a.mega-menu-link, 
            #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-page-ancestor > a.mega-menu-link,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link:hover, 
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link:focus, 
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link:hover, 
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link:focus,
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:hover,
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:focus {
                font-weight: 600;
                color: $mobile_menu_item_link_color_hover;
        }
            #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link {
                font-weight: 700;
                padding: 0;
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu {
                background: transparent;
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu,
            #{$wrap} #{$menu} li.mega-menu-megamenu > ul.mega-sub-menu {
                padding: 5px 0 0 20px;
            }
            #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator:after {
                content: \"\\\e82b\" !important;
                font: 400 normal 5px / 20px \"fontello\";
                line-height: inherit;
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu > li.mega-menu-item h4.mega-block-title,
            #{$wrap} #{$menu} > li.mega-menu-megamenu ul.mega-sub-menu > li.mega-menu-item h4.mega-block-title, 
            #{$wrap} #{$menu} > li.mega-menu-megamenu ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item h4.mega-block-title {
                color: $mobile_menu_item_link_color;
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item ul.mega-sub-menu a.mega-menu-link {
                padding-left: 0;
                padding-right: 0;
            }
        }

    /* Theme icon styles */

    @include desktop {
        #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator {
            margin: 0 0 0 11px;
        }
        #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator:after {
            font: 400 normal 5px \"fontello\";
            line-height: inherit;
            content: \"\\\e82b\" !important;
            vertical-align: baseline;
            bottom: 2px;
        }
    }
    /* RTL Styles */
    body.rtl #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link {
        padding: $menu_item_link_padding_top $menu_item_link_padding_left $menu_item_link_padding_bottom $menu_item_link_padding_right;
    }
    body.rtl #{$wrap} #{$menu} > li.mega-menu-item {
        margin: 0 0 0 $menu_item_spacing;
    }
    body.rtl #{$wrap} #{$menu} > li.mega-menu-item:last-child {
        margin-left: 0;
    }
    body.rtl #{$wrap} #{$menu} ul.mega-sub-menu, 
    body.rtl #{$wrap} #{$menu} li.mega-menu-item, 
    body.rtl #{$wrap} #{$menu} li.mega-menu-row, 
    body.rtl #{$wrap} #{$menu} li.mega-menu-column, 
    body.rtl #{$wrap} #{$menu} a.mega-menu-link,
    body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column-standard > a.mega-menu-link, 
    body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link{
        text-align: right;
    }
    body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu {
        padding: $panel_padding_top $panel_padding_left $panel_padding_bottom $panel_padding_right;
    }
    body.rtl #{$wrap} #{$menu} li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-row .mega-menu-column {
        float: right;
    }
    body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu {
        padding: $flyout_padding_top $flyout_padding_left $flyout_padding_bottom $flyout_padding_right;
    }
    body.rtl #{$wrap} #{$menu} li.mega-menu-item-has-children li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator {
        float: left;
    }
    @include desktop {
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column-standard > a.mega-menu-link, 
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link {
            padding: $panel_second_level_padding_top $panel_second_level_padding_left $panel_second_level_padding_bottom $panel_second_level_padding_right;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link {
            padding: $flyout_link_padding_top $flyout_link_padding_left $flyout_link_padding_bottom $flyout_link_padding_right;
        }
        body.rtl #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator {
            margin: 0 11px 0 0;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link > span:not(.text-active):not(.mega-indicator) {
            left: initial;
            right: 0;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item:hover > a.mega-menu-link,
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item a.mega-menu-link{
            padding: 10px 53px 10px 31px !important;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item:hover > a.mega-menu-link,
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item > a.mega-menu-link {
            padding: 10px 16px 10px 0px !important;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item > a.mega-menu-link:before,
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:before {
            right: 0;
            left: initial;
            margin: 0 0 0 6px;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:before {
            right: 36px;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item-has-children:hover > a.mega-menu-link > span.mega-indicator:after,
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item-has-children:hover > a.mega-menu-link > span.mega-indicator:after {
            -webkit-transform: rotate(90deg);
            -ms-transform: rotate(90deg);
            transform: rotate(90deg);
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item ul.mega-sub-menu {
            margin: 0 1px 0 0;
            right: 100%;
        }
    }
    @include mobile {
        body.rtl #{$wrap} .mega-menu-toggle + #{$menu} {
            padding: $mobile_menu_padding_top $mobile_menu_padding_left $mobile_menu_padding_bottom $mobile_menu_padding_right;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-item {
            margin: 0;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link {
            padding: 0;
        }
        body.rtl #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator {
            float: left;
            margin: 0 6px 0 0;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu,
        body.rtl #{$wrap} #{$menu} li.mega-menu-megamenu > ul.mega-sub-menu {
            padding: 5px 20px 0 0;
        }
    }',
    );
return $themes;
}
add_filter("megamenu_themes", "megamenu_add_theme_neuros_1731088309");

function megamenu_add_theme_neuros_dark_1731522988($themes) {
    $themes["neuros_dark_1731522988"] = array(
        'title' => 'Neuros Dark',
        'container_background_from' => 'rgba(0, 0, 0, 0)',
        'container_background_to' => 'rgba(0, 0, 0, 0)',
        'menu_item_align' => 'center',
        'menu_item_background_from' => 'rgba(0, 0, 0, 0)',
        'menu_item_background_hover_from' => 'rgba(241, 241, 241, 0)',
        'menu_item_background_hover_to' => 'rgba(241, 241, 241, 0)',
        'menu_item_spacing' => '17px',
        'menu_item_link_color' => 'rgb(255, 255, 255)',
        'menu_item_link_weight' => 'bold',
        'menu_item_link_text_transform' => 'uppercase',
        'menu_item_link_color_hover' => 'rgb(255, 255, 255)',
        'menu_item_link_weight_hover' => 'bold',
        'menu_item_link_padding_left' => '22px',
        'menu_item_link_padding_right' => '21px',
        'menu_item_link_border_radius_top_left' => '9999px',
        'menu_item_link_border_radius_top_right' => '9999px',
        'menu_item_link_border_radius_bottom_left' => '9999px',
        'menu_item_link_border_radius_bottom_right' => '9999px',
        'panel_background_from' => 'rgb(31, 31, 31)',
        'panel_background_to' => 'rgb(31, 31, 31)',
        'panel_width' => '850px',
        'panel_border_radius_top_left' => '20px',
        'panel_border_radius_top_right' => '20px',
        'panel_border_radius_bottom_left' => '20px',
        'panel_border_radius_bottom_right' => '20px',
        'panel_header_color' => 'rgb(245, 245, 245)',
        'panel_header_text_transform' => 'none',
        'panel_padding_left' => '37px',
        'panel_padding_right' => '31px',
        'panel_padding_top' => '25px',
        'panel_padding_bottom' => '25px',
        'panel_widget_padding_left' => '0px',
        'panel_widget_padding_right' => '0px',
        'panel_widget_padding_top' => '0px',
        'panel_widget_padding_bottom' => '0px',
        'panel_font_size' => '14px',
        'panel_font_color' => 'rgb(245, 245, 245)',
        'panel_font_family' => 'inherit',
        'panel_second_level_font_color' => 'rgb(245, 245, 245)',
        'panel_second_level_font_color_hover' => 'rgb(241, 79, 68)',
        'panel_second_level_text_transform' => 'none',
        'panel_second_level_font' => 'inherit',
        'panel_second_level_font_size' => '17px',
        'panel_second_level_font_weight' => 'normal',
        'panel_second_level_font_weight_hover' => 'normal',
        'panel_second_level_text_decoration' => 'none',
        'panel_second_level_text_decoration_hover' => 'none',
        'panel_second_level_padding_right' => '20px',
        'panel_second_level_padding_top' => '10px',
        'panel_second_level_padding_bottom' => '10px',
        'panel_third_level_font_color' => 'rgb(245, 245, 245)',
        'panel_third_level_font_color_hover' => 'rgb(241, 79, 68)',
        'panel_third_level_font' => 'inherit',
        'panel_third_level_font_size' => '14px',
        'panel_third_level_padding_right' => '20px',
        'panel_third_level_padding_top' => '10px',
        'panel_third_level_padding_bottom' => '10px',
        'flyout_width' => '265px',
        'flyout_menu_background_from' => 'rgb(31, 31, 31)',
        'flyout_menu_background_to' => 'rgb(31, 31, 31)',
        'flyout_border_radius_top_left' => '20px',
        'flyout_border_radius_top_right' => '20px',
        'flyout_border_radius_bottom_left' => '20px',
        'flyout_border_radius_bottom_right' => '20px',
        'flyout_padding_top' => '25px',
        'flyout_padding_bottom' => '25px',
        'flyout_link_padding_left' => '37px',
        'flyout_link_padding_right' => '31px',
        'flyout_link_padding_top' => '10px',
        'flyout_link_padding_bottom' => '10px',
        'flyout_link_height' => '25px',
        'flyout_background_from' => 'rgba(241, 241, 241, 0)',
        'flyout_background_to' => 'rgba(241, 241, 241, 0)',
        'flyout_background_hover_from' => 'rgba(241, 241, 241, 0)',
        'flyout_background_hover_to' => 'rgba(241, 241, 241, 0)',
        'flyout_link_size' => '17px',
        'flyout_link_color' => 'rgb(245, 245, 245)',
        'flyout_link_color_hover' => 'rgb(241, 79, 68)',
        'flyout_link_family' => 'inherit',
        'responsive_breakpoint' => '1279px',
        'line_height' => '1.5',
        'transitions' => 'on',
        'toggle_background_from' => '#222',
        'toggle_background_to' => '#222',
        'mobile_menu_padding_left' => '40px',
        'mobile_menu_padding_right' => '40px',
        'mobile_menu_padding_top' => '25px',
        'mobile_menu_item_height' => '34px',
        'mobile_background_from' => 'rgba(241, 241, 241, 0)',
        'mobile_background_to' => 'rgba(241, 241, 241, 0)',
        'mobile_menu_item_link_font_size' => '14px',
        'mobile_menu_item_link_color' => 'rgb(255, 255, 255)',
        'mobile_menu_item_link_text_align' => 'left',
        'mobile_menu_item_link_color_hover' => 'rgb(241, 79, 68)',
        'mobile_menu_item_background_hover_from' => 'rgba(241, 241, 241, 0)',
        'mobile_menu_item_background_hover_to' => 'rgba(241, 241, 241, 0)',
        'disable_mobile_toggle' => 'on',
        'custom_css' => '/** Push menu onto new line **/ 
            #{$wrap} { 
                clear: both;
                width: 100%;
                text-align: center;
            }
            #{$wrap} #{$menu} > li.mega-menu-item:last-child {
                margin: 0;
            }
            #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu {
                top: 100%;
            }
            #{$wrap} #{$menu} li.mega-align-bottom-left.mega-toggle-on > a.mega-menu-link {
                @include border-radius( $menu_item_link_border_radius_top_left, $menu_item_link_border_radius_top_right, $menu_item_link_border_radius_bottom_right, $menu_item_link_border_radius_bottom_left);
            }
            #{$wrap} #{$menu} li.mega-align-bottom-right.mega-toggle-on > a.mega-menu-link {
                @include border-radius( $menu_item_link_border_radius_top_left, $menu_item_link_border_radius_top_right, $menu_item_link_border_radius_bottom_right, $menu_item_link_border_radius_bottom_left);
            }
            /* Apply Hover Styling to active Mega Menu - Second Level Links */
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item.mega-current-menu-item > a.mega-menu-link,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item.mega-current-menu-item > a.mega-menu-link {
                color: $panel_second_level_font_color_hover;
                font-weight: $panel_second_level_font_weight_hover;
                text-decoration: $panel_second_level_text_decoration_hover;
                @include background($panel_second_level_background_hover_from, $panel_second_level_background_hover_to);
            }
             
            /* Apply Hover Styling to active Mega Menu - Third Level Links */
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item li.mega-menu-item.mega-current-menu-item > a.mega-menu-link,
            #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item li.mega-menu-item.mega-current-menu-item > a.mega-menu-link {
                color: $panel_third_level_font_color_hover;
                font-weight: $panel_third_level_font_weight_hover;
                text-decoration: $panel_third_level_text_decoration_hover;
                @include background($panel_third_level_background_hover_from, $panel_third_level_background_hover_to);
            }
            /* Apply Hover Styling to active Flyout Links and ancestors */
            #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item > a.mega-menu-link,
            #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-ancestor > a.mega-menu-link,
            #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-page-ancestor > a.mega-menu-link {
                @include background($flyout_background_hover_from, $flyout_background_hover_to);
                font-weight: $flyout_link_weight_hover;
                text-decoration: $flyout_link_text_decoration_hover;
                color: $flyout_link_color_hover;
            }
            @include desktop {
                #{$wrap} #{$menu} > li.mega-menu-item {
                    padding: 13px 0;
                }
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item ul.mega-sub-menu {
                    top: -25px;
                    margin: 0 0 0 1px;
                }
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item > a.mega-menu-link,
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link {
                    transition: all .3s;
                }
                #{$wrap} #{$menu} > li.mega-menu-flyout > ul.mega-sub-menu:before,
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu:before {
                    content: \"\";
                    display: block;
                    position: absolute;
                    width: 100%;
                    bottom: 100%;
                    left: 0;
                    height: 1px;
                }
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item > a.mega-menu-link:before,
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:before {
                    content: \"\\\e82b\";
                    font: 400 normal 5px / 5px \"fontello\";
                    line-height: 25.5px;
                    bottom: 6px;
                    position: absolute;
                    display: block;
                    left: 0;
                    right: initial;
                    width: 16px;
                    opacity: 0;
                    -webkit-transition: opacity 0.4s;
                    transition: opacity 0.4s;
                }
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:before {
                    left: 36px;
                }
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item:hover > a.mega-menu-link,
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item > a.mega-menu-link {
                    padding: 10px 0px 10px 16px !important;
                    &:before {
                        opacity: 1;
                    }
                }
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item:hover > a.mega-menu-link,
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item a.mega-menu-link{
                    padding: 10px 31px 10px 53px !important;
                    &:before {
                        opacity: 1;
                    }
                }
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator:after,
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator:after {
                    position: relative;
                    bottom: 2px;
                    content: \"\\\e801\" !important;
                    font: 400 normal 5px / 5px \"fontello\";
                    width: auto;
                    height: 1em;
                    text-align: center;
                    -webkit-transition: transform 0.3s;
                    transition: transform 0.3s;
                }
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item-has-children:hover > a.mega-menu-link > span.mega-indicator:after,
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item-has-children:hover > a.mega-menu-link > span.mega-indicator:after {
                    -webkit-transform: rotate(-90deg);
                    -ms-transform: rotate(-90deg);
                    transform: rotate(-90deg);
                }
                
                /* Animated top menu items */
                #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link {
                    overflow: hidden;
                }
                #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link > span.text-active {
                    display: inline-block;
                    -webkit-transition: transform 0.3s, opacity 0.3s;
                    transition: transform 0.3s, opacity 0.3s;
                }
                #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link:hover > span.text-active {
                    opacity: 0;
                    -webkit-transform: translateY(-150%);
                    -ms-transform: translateY(-150%);
                    transform: translateY(-150%);
                }
                #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link > span:not(.text-active):not(.mega-indicator) {
                    position: absolute;
                    padding: inherit;
                    left: 0;
                    top: 0;
                    opacity: 0;
                    -webkit-transition: transform 0.3s, opacity 0.3s;
                    transition: transform 0.3s, opacity 0.3s;
                    -webkit-transform: translateY(150%);
                    -ms-transform: translateY(150%);
                    transform: translateY(150%);
                }
                #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link:hover > span:not(.text-active):not(.mega-indicator) {
                    opacity: 1;
                    -webkit-transform: translateY(0);
                    -ms-transform: translateY(0);
                    transform: translateY(0);
                }
            }

            @include mobile {
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link, 
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link,
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link,
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item li.mega-menu-item > a.mega-menu-link,      
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item li.mega-menu-item > a.mega-menu-link {
                    font-size: 16px;
                    font-weight: 600;
                    padding: 8px 0;
                    color: $mobile_menu_item_link_color;
                }
                #{$wrap} #{$menu} > li.mega-menu-item a.mega-menu-link:hover,
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item.mega-current-menu-item > a.mega-menu-link, 
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item.mega-current-menu-item > a.mega-menu-link,
                #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item > a.mega-menu-link, 
                #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-ancestor > a.mega-menu-link, 
                #{$wrap} #{$menu} li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-page-ancestor > a.mega-menu-link,
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link:hover, 
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link:focus, 
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link:hover, 
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link:focus,
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:hover,
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:focus {
                    font-weight: 600;
                    color: $mobile_menu_item_link_color_hover;
            }
                #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link {
                    font-weight: 700;
                    padding: 0;
                }
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu,
                #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu {
                    background: transparent;
                }
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu,
                #{$wrap} #{$menu} li.mega-menu-megamenu > ul.mega-sub-menu {
                    padding: 5px 0 0 20px;
                }
                #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator:after {
                    content: \"\\\e82b\" !important;
                    font: 400 normal 5px / 20px \"fontello\";
                    line-height: inherit;
                }
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu > li.mega-menu-item h4.mega-block-title,
                #{$wrap} #{$menu} > li.mega-menu-megamenu ul.mega-sub-menu > li.mega-menu-item h4.mega-block-title, 
                #{$wrap} #{$menu} > li.mega-menu-megamenu ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item h4.mega-block-title {
                    color: $mobile_menu_item_link_color;
                }
                #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item ul.mega-sub-menu a.mega-menu-link {
                    padding-left: 0;
                    padding-right: 0;
                }
            }

        /* Theme icon styles */

        @include desktop {
            #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator {
                margin: 0 0 0 11px;
            }
            #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator:after {
                font: 400 normal 5px \"fontello\";
                line-height: inherit;
                content: \"\\\e82b\" !important;
                vertical-align: baseline;
                bottom: 2px;
            }
        }
        /* RTL Styles */
    body.rtl #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link {
        padding: $menu_item_link_padding_top $menu_item_link_padding_left $menu_item_link_padding_bottom $menu_item_link_padding_right;
    }
    body.rtl #{$wrap} #{$menu} > li.mega-menu-item {
        margin: 0 0 0 $menu_item_spacing;
    }
    body.rtl #{$wrap} #{$menu} > li.mega-menu-item:last-child {
        margin-left: 0;
    }
    body.rtl #{$wrap} #{$menu} ul.mega-sub-menu, 
    body.rtl #{$wrap} #{$menu} li.mega-menu-item, 
    body.rtl #{$wrap} #{$menu} li.mega-menu-row, 
    body.rtl #{$wrap} #{$menu} li.mega-menu-column, 
    body.rtl #{$wrap} #{$menu} a.mega-menu-link,
    body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column-standard > a.mega-menu-link, 
    body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link{
        text-align: right;
    }
    body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu {
        padding: $panel_padding_top $panel_padding_left $panel_padding_bottom $panel_padding_right;
    }
    body.rtl #{$wrap} #{$menu} li.mega-menu-megamenu > ul.mega-sub-menu > li.mega-menu-row .mega-menu-column {
        float: right;
    }
    body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu {
        padding: $flyout_padding_top $flyout_padding_left $flyout_padding_bottom $flyout_padding_right;
    }
    body.rtl #{$wrap} #{$menu} li.mega-menu-item-has-children li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator {
        float: left;
    }
    @include desktop {
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column-standard > a.mega-menu-link, 
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-column > ul.mega-sub-menu > li.mega-menu-item > a.mega-menu-link {
            padding: $panel_second_level_padding_top $panel_second_level_padding_left $panel_second_level_padding_bottom $panel_second_level_padding_right;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link {
            padding: $flyout_link_padding_top $flyout_link_padding_left $flyout_link_padding_bottom $flyout_link_padding_right;
        }
        body.rtl #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator {
            margin: 0 11px 0 0;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link > span:not(.text-active):not(.mega-indicator) {
            left: initial;
            right: 0;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item:hover > a.mega-menu-link,
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item a.mega-menu-link{
            padding: 10px 53px 10px 31px !important;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item:hover > a.mega-menu-link,
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item.mega-current-menu-item > a.mega-menu-link {
            padding: 10px 16px 10px 0px !important;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item > a.mega-menu-link:before,
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:before {
            right: 0;
            left: initial;
            margin: 0 0 0 6px;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item a.mega-menu-link:before {
            right: 36px;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-megamenu > ul.mega-sub-menu li.mega-menu-item-has-children:hover > a.mega-menu-link > span.mega-indicator:after,
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item-has-children:hover > a.mega-menu-link > span.mega-indicator:after {
            -webkit-transform: rotate(90deg);
            -ms-transform: rotate(90deg);
            transform: rotate(90deg);
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu li.mega-menu-item ul.mega-sub-menu {
            margin: 0 1px 0 0;
            right: 100%;
        }
    }
    @include mobile {
        body.rtl #{$wrap} .mega-menu-toggle + #{$menu} {
            padding: $mobile_menu_padding_top $mobile_menu_padding_left $mobile_menu_padding_bottom $mobile_menu_padding_right;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-item {
            margin: 0;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-item > a.mega-menu-link {
            padding: 0;
        }
        body.rtl #{$wrap} #{$menu} li.mega-menu-item-has-children > a.mega-menu-link > span.mega-indicator {
            float: left;
            margin: 0 6px 0 0;
        }
        body.rtl #{$wrap} #{$menu} > li.mega-menu-flyout ul.mega-sub-menu,
        body.rtl #{$wrap} #{$menu} li.mega-menu-megamenu > ul.mega-sub-menu {
            padding: 5px 20px 0 0;
        }
    }',
    );
    return $themes;
}
add_filter("megamenu_themes", "megamenu_add_theme_neuros_dark_1731522988");

function megamenu_override_default_theme($value) {
  // change 'primary' to your menu location ID
  if ( !empty($value) && !isset($value['main']['theme']) ) {
    $value['main']['theme'] = 'neuros_1731088309'; // change my_custom_theme_key to the ID of your exported theme
  }
 
  return $value;
}
add_filter('default_option_megamenu_settings', 'megamenu_override_default_theme');