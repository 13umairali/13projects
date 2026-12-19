<?php
/*
 * Created by Artureanec
*/

# Get Featured Image Url
if (!function_exists('neuros_get_featured_image_url')) {
    function neuros_get_featured_image_url() {
        $featured_image_full_url = wp_get_attachment_image_src(get_post_thumbnail_id(), 'full');
        if (isset($featured_image_full_url[0]) && strlen($featured_image_full_url[0]) > 0) {
            return esc_url($featured_image_full_url[0]);
        } else {
            return false;
        }
    }
}

if (!function_exists('neuros_get_attachment_meta')) {
    function neuros_get_attachment_meta($attachment_id) {
        $attachment = get_post($attachment_id);
        return array(
            'alt'           => get_post_meta($attachment->ID, '_wp_attachment_image_alt', true),
            'caption'       => $attachment->post_excerpt,
            'description'   => $attachment->post_content,
            'href'          => get_permalink($attachment->ID),
            'src'           => $attachment->guid,
            'title'         => $attachment->post_title
        );
    }
}

# Social Links Output
if (!function_exists('neuros_socials_output')) {
    function neuros_socials_output($container_class = '') {

        $socials_output = '<ul' . (!empty($container_class) ? ' class="' . esc_attr($container_class) . '">' : '>');

        if (neuros_get_theme_mod('socials_target')) {
            $socials_target = '_blank';
        } else {
            $socials_target = '_self';
        }
        $social_items = json_decode(neuros_get_theme_mod('social_buttons'), true);
        if ( !empty($social_items) && is_array($social_items) ) {
            foreach ($social_items as $item) {
                if (!empty($item['icon_value']) || !empty($item['link'])) {
                    $socials_output .= '<li>';
                        $socials_output .= '<a href="' . ( !empty($item['link']) ? esc_url($item['link']) : '#' ) . '" target="' . esc_attr($socials_target) . '"' . ( !empty($item['icon_value']) ? ' class="fab ' . esc_attr($item['icon_value']) . '"' : '' ) . ( !empty($item['title']) ? ' title="' . esc_attr($item['title']) . '"' : '') . '></a>';
                    $socials_output .= '</li>';
                }
            }
        }

        $socials_output .= '</ul>';

        return $socials_output;
    }
}

// Breadcrumbs
if ( ! function_exists( 'neuros_breadcrumbs' ) ) {
    function neuros_breadcrumbs(){
        /* === OPTIONS === */
        $text['home']	    = esc_html__( 'Home', 'neuros' ); // text for the 'Home' link
        $text['category']   = esc_html__( 'Archive by Category "%s"', 'neuros' ); // text for a category page
        $text['search']     = esc_html__( 'Search for "%s"', 'neuros' ); // text for a search results page
        $text['taxonomy']   = esc_html__( 'Archive by %s "%s"', 'neuros' );
        $text['tag']	    = esc_html__( 'Posts Tagged "%s"', 'neuros' ); // text for a tag page
        $text['author']     = esc_html__( 'Articles Posted by %s', 'neuros' ); // text for an author page
        $text['404']	    = esc_html__( '404 Page', 'neuros' ); // text for the 404 page

        $show_current       = 1; // 1 - show current post/page/category title in breadcrumbs, 0 - don't show
        $show_on_home       = 1; // 1 - show breadcrumbs on the homepage, 0 - don't show
        $show_on_404   	    = 0; // 1 - show breadcrumbs on the 404, 0 - don't show
        $show_home_link     = 1; // 1 - show the 'Home' link, 0 - don't show
        $delimiter	        = "<span class='delimiter'></span>";
        $before		        = '<span class="current">'; // tag before the current crumb
        $after		        = '</span>'; // tag after the current crumb
        /* === END OF OPTIONS === */

        global $post;
        $home_link = esc_url( home_url( '/' ) );
        $link = '<a href="%1$s">%2$s</a>';
        $parent_id = '';
        if ( isset( $post->post_parent ) ) {
            $parent_id	= $parent_id_2 = $post->post_parent;
        }

        $frontpage_id = get_option( 'page_on_front' );

        if ( !$show_on_404 && is_404() ) {
            return;
        }

        if ( is_home() || is_front_page() ) {
            if ( $show_on_home == 1 ) {
                echo '<nav class="breadcrumbs"><a href="' . $home_link . '">' . $text['home'] . '</a></nav>';
            }
        } else if ( class_exists('WooCommerce') && is_woocommerce() ) {
            woocommerce_breadcrumb(array(
                'delimiter' => $delimiter,
                'wrap_before' => '<nav class="breadcrumbs">',
                'wrap_after' => '</nav>'
            ));
        } else {
            echo '<nav class="breadcrumbs">';
            if ( $show_home_link == 1 ) {
                echo '<a href="' . $home_link . '">' . $text['home'] . '</a>';
                if ( $frontpage_id == 0 || $parent_id != $frontpage_id ) { echo sprintf("%s", $delimiter ); }
            }

            if ( is_category() ) {
                $cat = get_category( get_query_var( 'cat' ) );
                $cat_name = isset( $cat->name ) ? $cat->name : '';
                $parent_cats = array();
                $has_parent_cat = false;
                $temp_cat = $cat;
                while ( true ) {
                    if ( isset( $temp_cat->parent ) && $temp_cat->parent ) {
                        array_push( $parent_cats, $temp_cat->parent );
                        $temp_cat = get_category( $temp_cat->parent );
                    } else {
                        break;
                    }
                }
                $parent_cats = array_reverse( $parent_cats );
                for ( $i = 0; $i < count( $parent_cats ); $i++ ) {
                    $cur_cat_obj = get_category( $parent_cats[ $i ] );
                    $cur_cat_name = isset( $cur_cat_obj->name ) ? $cur_cat_obj->name : '';
                    if ( ! empty( $cur_cat_name ) && isset( $cur_cat_obj->term_id ) ) {
                        $cur_cat_link = get_category_link( $cur_cat_obj->term_id );
                        if($has_parent_cat){
                            echo sprintf("%s", $delimiter);
                        }
                        printf( $link, $cur_cat_link, $cur_cat_name );
                        $has_parent_cat = true;
                    }
                }
                if ( $show_current == 1 ) {
                    if($has_parent_cat){
                        echo sprintf("%s", $delimiter);
                    }
                    echo sprintf("%s", $before) . sprintf( $text['category'], $cat_name );
                }
            } elseif ( is_tag() ) {
                echo sprintf("%s", $before) . sprintf( $text['tag'], single_tag_title( '', false ) ) . sprintf( "%s", $after );
            } elseif ( is_author() ) {
                global $author;
                $userdata = get_userdata( $author );
                echo sprintf("%s", $before) . esc_html( sprintf( $text['author'], $userdata->display_name ) ) . sprintf( "%s", $after );

            } elseif ( is_day() ) {
                echo sprintf( $link, get_year_link( get_the_time( 'Y' ) ), get_the_time( 'Y' ) ) . sprintf("%s", $delimiter);
                echo sprintf( $link, get_month_link( get_the_time( 'Y' ),get_the_time( 'm' ) ), get_the_time( 'F' ) ) . sprintf("%s", $delimiter);
                echo sprintf("%s", $before) . get_the_time( 'd' ) . sprintf( "%s", $after );

            } elseif ( is_month() ) {
                echo sprintf( $link, get_year_link( get_the_time( 'Y' ) ), get_the_time( 'Y' ) ) . sprintf("%s", $delimiter);
                echo sprintf("%s", $before) . get_the_time( 'F' ) . sprintf( "%s", $after );

            } elseif ( is_year() ) {
                echo sprintf("%s", $before) . get_the_time( 'Y' ) . sprintf( "%s", $after );

            } elseif ( has_post_format() && ! is_singular() ) {
                echo get_post_format_string( get_post_format() );
            } else if ( is_tax( array( 'neuros-portfolio', 'portfolio-category', 'neuros-team', 'team-category' ) ) ) {
                $tax_slug = get_query_var( 'taxonomy' );
                $term_slug = get_query_var( $tax_slug );
                $tax_obj = get_taxonomy( $tax_slug );
                $term_obj = get_term_by( 'slug', $term_slug, $tax_slug );
                $parent_terms = array();
                $has_parent_term = false;
                if ( isset( $tax_obj->hierarchical ) && $tax_obj->hierarchical ) {
                    $temp_term_obj = $term_obj;
                    while ( true ) {
                        if ( isset( $temp_term_obj->parent ) && $temp_term_obj->parent ) {
                            array_push( $parent_terms, $temp_term_obj->parent );
                            $temp_term_obj = get_term_by( 'id', $temp_term_obj->parent, $tax_slug );
                        } else {
                            break;
                        }
                    }
                    $parent_terms = array_reverse( $parent_terms );
                    for ( $i = 0; $i < count( $parent_terms ); $i++ ) {
                        $cur_term = get_term_by( 'id', $parent_terms[ $i ], $tax_slug );
                        $cur_term_name = isset( $cur_term->name ) ? $cur_term->name : '';
                        if ( ! empty( $cur_term_name ) && isset( $cur_term->term_id ) ) {
                            $cur_term_link = get_term_link( $cur_term->term_id, $tax_slug );
                            if($has_parent_term){
                                echo sprintf("%s", $delimiter);
                            }
                            printf( $link, $cur_term_link, $cur_term_name );
                            $has_parent_term = true;
                        }
                    }
                }
                if ( $show_current == 1 ) {
                    $singular_tax_label = isset( $tax_obj->labels ) && isset( $tax_obj->labels->singular_name ) ? $tax_obj->labels->singular_name : '';
                    $term_name = isset( $term_obj->name ) ? $term_obj->name : '';
                    if($has_parent_term){
                        echo sprintf("%s", $delimiter);
                    }
                    echo sprintf("%s", $before) . esc_html( sprintf( $text['taxonomy'], $singular_tax_label, $term_name ) );
                }
            } elseif ( is_archive() ) {
                if ( $show_current ) {
                    $post_type = get_post_type();
                    $post_type_obj = get_post_type_object( $post_type );

                    if( $post_type == 'neuros-portfolio' || $post_type == 'neuros-team' ){
                        $post_type_name = get_theme_mod($post_type.'_slug');
                    }

                    if( empty($post_type_name) ){
                        $post_type_name = isset( $post_type_obj->label ) ? $post_type_obj->label : '';
                    }

                    echo sprintf("%s", $before) . esc_html($post_type_name) . sprintf( "%s", $after );
                }
            } elseif ( is_search() ) {
                echo sprintf("%s", $before) . sprintf( $text['search'], get_search_query() ) . sprintf( "%s", $after );
            } elseif ( is_single() ) {
                $post_type = get_post_type();
                $post_type_obj = get_post_type_object( $post_type );

                if( $post_type == 'neuros-portfolio' || $post_type == 'neuros-team' ){
                    $post_type_label = get_theme_mod($post_type.'_slug');
                }

                if( empty($post_type_label) ){
                    $post_type_label = isset( $post_type_obj->label ) ? $post_type_obj->label : '';
                }

                $post_type_link = get_post_type_archive_link( $post_type );
                if ( $post_type_obj->has_archive ) {
                    printf( $link, $post_type_link, $post_type_label  );
                    echo sprintf("%s", $delimiter);
                }

                if ( $show_current ) {
                    if ( empty(get_the_title()) ) {
                        echo sprintf("%s", $before) . esc_html__('(no title)', 'neuros') . sprintf("%s", $after);
                    } else {
                        echo sprintf("%s", $before) . wp_kses( get_the_title(), array(
                                "b"			=> array(),
                                "em"		=> array(),
                                "sup"		=> array(),
                                "sub"		=> array(),
                                "strong"	=> array(),
                                "mark"		=> array(),
                                "br"		=> array()
                            )) . sprintf("%s", $after);
                    }
                }
            } elseif ( is_page() && ! $parent_id ) {
                if ( empty(get_the_title()) ) {
                    echo sprintf("%s", $before) . esc_html__('(no title)', 'neuros') . sprintf("%s", $after);
                } else {
                    echo sprintf("%s", $before) . wp_kses( get_the_title(), array(
                            "b"			=> array(),
                            "em"		=> array(),
                            "sup"		=> array(),
                            "sub"		=> array(),
                            "strong"	=> array(),
                            "mark"		=> array(),
                            "br"		=> array()
                        )) . sprintf("%s", $after);
                }
            } elseif ( is_page() && $parent_id ) {
                if ( $parent_id != $frontpage_id ) {
                    $breadcrumbs = array();
                    while ( $parent_id ) {
                        $page = get_page( $parent_id );
                        if ( $parent_id != $frontpage_id ) {
                            $breadcrumbs[] = sprintf( $link, get_permalink( $page->ID ), wp_kses( get_the_title( $page->ID ), array(
                                "b"			=> array(),
                                "em"		=> array(),
                                "sup"		=> array(),
                                "sub"		=> array(),
                                "strong"	=> array(),
                                "mark"		=> array(),
                                "br"		=> array()
                            )) );
                        }
                        $parent_id = $page->post_parent;
                    }
                    $breadcrumbs = array_reverse( $breadcrumbs );
                    for ( $i = 0; $i < count( $breadcrumbs ); $i++ ) {
                        echo sprintf("%s", $breadcrumbs[ $i ]);
                        if ( $i != count( $breadcrumbs ) -1 ) { echo sprintf("%s", $delimiter); }
                    }
                }
                if ( $show_current == 1 ) {
                    if ( $show_home_link == 1 || ($parent_id_2 != 0 && $parent_id_2 != $frontpage_id) ) { echo sprintf("%s", $delimiter); }
                    if ( empty(get_the_title()) ) {
                        echo sprintf("%s", $before) . esc_html__('(no title)', 'neuros') . sprintf("%s", $after);
                    } else {
                        echo sprintf("%s", $before) . wp_kses( get_the_title(), array(
                                "b"			=> array(),
                                "em"		=> array(),
                                "sup"		=> array(),
                                "sub"		=> array(),
                                "strong"	=> array(),
                                "mark"		=> array(),
                                "br"		=> array()
                            )) . sprintf("%s", $after);
                    }
                }
            } elseif ( is_404() ) {
                echo sprintf("%s", $before) . esc_html($text['404']) . sprintf( "%s", $after );
            }

            if ( get_query_var( 'paged' ) ) {
                echo sprintf("%s", $delimiter) . esc_html__( 'Page', 'neuros' ) . ' ' . get_query_var( 'paged' );
            }
            echo '</nav>';
        }
    }
}

// Single Post Media Output
if (!function_exists('neuros_post_media_output')) {
    function neuros_post_media_output($link = false, $columns = 1, $listing_type = 'classic', $is_case_study = false) {
        $post_format    = get_post_format();
        switch ( $columns ) {
            case 2:
                $max_width = 960;
                $max_height = 718;
                $img_size_desktop = 'neuros_post_grid_2_columns';
                $img_size_mobile = 'neuros_post_thumbnail_mobile';
                $img_size_table = 'neuros_post_grid_4_columns';
                break;
            case 3:
                $max_width = 640;
                $max_height = 478;
                $img_size_desktop = 'neuros_post_grid_3_columns';
                $img_size_mobile = 'neuros_post_thumbnail_mobile';
                $img_size_table = 'neuros_post_grid_4_columns';
                break;
            case 4:
                $max_width = 500;
                $max_height = 374;
                $img_size_desktop = 'neuros_post_grid_4_columns';
                $img_size_mobile = 'neuros_post_thumbnail_mobile';
                $img_size_table = 'neuros_post_grid_4_columns';
                break;
            case 5:
                $max_width = 384;
                $max_height = 287;
                $img_size_desktop = 'neuros_post_grid_5_columns';
                $img_size_mobile = 'neuros_post_thumbnail_mobile';
                $img_size_table = 'neuros_post_grid_4_columns';
                break;
            case 6:
                $max_width = 320;
                $max_height = 239;
                $img_size_desktop = 'neuros_post_grid_6_columns';
                $img_size_mobile = 'neuros_post_thumbnail_mobile';
                $img_size_table = 'neuros_post_grid_4_columns';
                break;
            default:
                if( $listing_type == 'classic' ) {
                    $max_width = 1340;
                    $max_height = 638;
                    $img_size_desktop = 'post-thumbnail';
                    $img_size_mobile = 'neuros_post_thumbnail_mobile';
                    $img_size_table = 'neuros_post_thumbnail_tablet';
                }
                else {
                    $max_width = 960;
                    $max_height = 718;
                    if( $is_case_study ) {
                        $img_size_desktop = 'neuros_portfolio_grid_1_columns';
                        $img_size_mobile = 'neuros_post_grid_3_columns';
                        $img_size_table = 'neuros_post_grid_4_columns';
                    } else {
                        $img_size_desktop = 'neuros_post_grid_2_columns';
                        $img_size_mobile = 'neuros_post_thumbnail_mobile';
                        $img_size_table = 'neuros_post_grid_4_columns';
                    }                    
                }                
        }
        if ( empty($post_format) ) {
            $post_format = 'standard';
        }
        if (
            $post_format == 'video' && neuros_post_options() && class_exists('RWMB_Loader') &&
            (
                ( neuros_get_post_option('post_media_video_type') == 'link' && !empty(neuros_get_post_option('post_media_video_url')) ) ||
                ( neuros_get_post_option('post_media_video_type') == 'self' && !empty(neuros_get_post_option('post_media_video_select')) )
            )
        ) {
            $poster_id = get_post_thumbnail_id();
            $poster_src = wp_get_attachment_image_url($poster_id, $img_size_desktop);
            if (neuros_get_post_option('post_media_video_type') == 'link' && !empty(neuros_get_post_option('post_media_video_url'))) {
                $out = wp_video_shortcode(array(
                    'src'       => rwmb_get_value('post_media_video_url'),
                    'height'    => $max_height,
                    'width'     => $max_width,
                    'poster'    => $poster_src
                ));
            } elseif (neuros_get_post_option('post_media_video_type') == 'self' && !empty(neuros_get_post_option('post_media_video_select'))) {
                $videos = rwmb_meta('post_media_video_select');
                foreach ($videos as $video) {
                    $out = wp_video_shortcode(array(
                        'src'       => $video['src'],
                        'height'    => $max_height,
                        'width'     => $max_width,
                        'poster'    => $poster_src
                    ));
                }
            }
        } elseif ( $post_format == 'gallery' && neuros_post_options() && class_exists('RWMB_Loader') && !empty(neuros_get_post_option('post_media_gallery_select')) && is_array(neuros_get_post_option('post_media_gallery_select')) ) {
            $slider_options = [
                'items'                 => 1,
                'nav'                   => true,
                'navText'               => ['<span class="nav-button-inner"></span>', '<span class="nav-button-inner"></span>'],
                'dots'                  => false,
                'autoplay'              => false,
                'loop'                  => true,
                'dotsContainer'         => false,
                'autoHeight'            => false
            ];
            $out = '<div class="wp-post-gallery post-gallery-carousel owl-carousel owl-theme" data-slider-options="' . esc_attr(wp_json_encode($slider_options)) . '">';
            foreach (neuros_get_post_option('post_media_gallery_select') as $key => $image) {
                $src = $image['sizes'][$img_size_desktop]['url'];
                $title = $image['title'];
                $alt = !empty($image['alt']) ? $image['alt'] : $title;
                $out .= '<div class="item">';
                    $out .= '<picture>';
                        $out .= '<source media="(max-width: 575px)" sizes="(max-width: 575px) 575px" srcset="' . $image['sizes'][$img_size_mobile]['url'] . ' 575w">';
                        $out .= '<source media="(max-width: 991px)" sizes="(max-width: 991px) 991px" srcset="' . $image['sizes'][$img_size_table]['url'] . ' 991w">';
                        $out .= '<img alt="' . esc_attr($alt) . '" title="' . esc_attr($title) . '" src="' . esc_url($src) . '" class="attachment-' . esc_attr($img_size_desktop) . ' size-' . esc_attr($img_size_desktop) . ' wp-post-image" />';
                    $out .= '</picture>';
                $out .= '</div>';
            }
            $out .= '</div>';
        } elseif ( $post_format == 'quote' && neuros_post_options() && !empty(neuros_get_post_option('post_media_quote_text')) ) {
            $out = $link ? '<a href="' . esc_url(get_the_permalink()) . '" class="post-quote">' : '<div class="post-quote">';
                $out .= !empty(neuros_get_post_option('post_media_quote_text')) ? '<div class="post-quote-text">' . esc_html(neuros_get_post_option('post_media_quote_text')) . '</div>' : '';
                $out .= !empty(neuros_get_post_option('post_media_quote_author')) ? '<div class="post-quote-author">' . esc_html(neuros_get_post_option('post_media_quote_author')) . '</div>' : '';
            $out .= $link ? '</a>' : '</div>';
        } else {
            $id = get_post_thumbnail_id();
            $out = '';
            if ( $id ) {
                $src = wp_get_attachment_image_url($id, $img_size_desktop);
                $title = get_post($id)->post_title;
                $alt = ( !empty(get_post_meta($id, '_wp_attachment_image_alt', true)) ) ? get_post_meta($id, '_wp_attachment_image_alt', true) : $title;

                $out .= $link ? '<a href="' . esc_url(get_the_permalink()) . '">' : '';
                    $out .= '<picture>';
                        $out .= '<source media="(max-width: 575px)" sizes="(max-width: 575px) 575px" srcset="' . wp_get_attachment_image_url($id, $img_size_mobile) . ' 575w">';
                        $out .= '<source media="(max-width: 991px)" sizes="(max-width: 991px) 991px" srcset="' . wp_get_attachment_image_url($id, $img_size_table) . ' 991w">';
                        $out .= '<img alt="' . esc_attr($alt) . '" title="' . esc_attr($title) . '" src="' . esc_url($src) . '" class="attachment-' . esc_attr($img_size_desktop) . ' size-' . esc_attr($img_size_desktop) . ' wp-post-image" />';
                    $out .= '</picture>';
                $out .= $link ? '</a>' : '';
            }
        }

        return $out;
    }
}

// Single Project Video Output
if (!function_exists('neuros_project_video_output')) {
    function neuros_project_video_output() {
        $out = '';
        if (
            neuros_post_options() && class_exists('RWMB_Loader') &&
            (
                ( neuros_get_post_option('post_media_video_type') == 'link' && !empty(neuros_get_post_option('post_media_video_url')) ) ||
                ( neuros_get_post_option('post_media_video_type') == 'self' && !empty(neuros_get_post_option('post_media_video_select')) )
            )
        ) {
            $poster_src = '';
            $post_media_video_poster = neuros_get_post_option('post_media_video_poster');
            if( !empty($post_media_video_poster) && is_array($post_media_video_poster)) {
                $poster_src = reset($post_media_video_poster);
                $poster_src = $poster_src['full_url'];
            }
            $out .= '<div class="single-post-gallery-image-item">';
            if (neuros_get_post_option('post_media_video_type') == 'link' && !empty(neuros_get_post_option('post_media_video_url'))) {
                $out .= wp_video_shortcode(array(
                    'src'       => rwmb_get_value('post_media_video_url'),
                    'height'    => 653,
                    'width'     => 835,
                    'poster'    => $poster_src
                ));
            } elseif (neuros_get_post_option('post_media_video_type') == 'self' && !empty(neuros_get_post_option('post_media_video_select'))) {
                $videos = rwmb_meta('post_media_video_select');
                foreach ($videos as $video) {
                    $out .= wp_video_shortcode(array(
                        'src'       => $video['src'],
                        'height'    => 653,
                        'width'     => 835,
                        'poster'    => $poster_src
                    ));
                }
            }
            $out .= '</div>';
        }

        return $out;
    }
}

// Single Portfolio Gallery Output
if (!function_exists('neuros_media_gallery_output')) {
    function neuros_media_gallery_output($metabox_name = null, $link = false) {
        $out = '';
        if ( !empty($metabox_name) ) {
            if (neuros_post_options() && class_exists('RWMB_Loader') && !empty(neuros_get_post_option($metabox_name)) && is_array(neuros_get_post_option($metabox_name))) {
                foreach (neuros_get_post_option($metabox_name) as $key => $image) {
                    if ( isset($image['sizes']['neuros_portfolio_thumbnail']) ) {
                        $src = $image['sizes']['neuros_portfolio_thumbnail']['url'];
                    } elseif ( isset($image['sizes']['medium_large']) ) {
                        $src = $image['sizes']['medium_large']['url'];
                    } else {
                        $src = $image['full_url'];
                    }
                    $srcset = ( !empty($image['sizes']['neuros_post_thumbnail_mobile']) ? $image['sizes']['neuros_post_thumbnail_mobile']['url'] : $image['full_url'] )  . ' 575w, ' . $src . ' 991w';
                    $sizes = '(max-width: 575px) 575px';
                    $title = $image['title'];
                    $alt = !empty($image['alt']) ? $image['alt'] : $title;
                    $out .= '<div class="single-post-gallery-image-item"><img src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '" title="' . esc_attr($title) . '" srcset="' . esc_attr($srcset) . '" sizes="' . esc_attr($sizes) . '" class="attachment-neuros_gallery_item wp-post-image" /></div>';
                }
            } elseif(has_post_thumbnail()) {
                $id = get_post_thumbnail_id();
                if ( !empty(wp_get_attachment_image_url($id, 'neuros_portfolio_thumbnail')) ) {
                    $src = wp_get_attachment_image_url($id, 'neuros_portfolio_thumbnail');
                } else {
                    $src = wp_get_attachment_image_url($id, 'medium_large');
                }
                $srcset = wp_get_attachment_image_url($id, 'neuros_post_thumbnail_mobile') . ' 575w, ' . $src . ' 991w';
                $sizes = '(max-width: 575px) 575px';
                $title = get_post($id)->post_title;
                $alt = (!empty(get_post_meta($id, '_wp_attachment_image_alt', true))) ? get_post_meta($id, '_wp_attachment_image_alt', true) : $title;
                $out = $link ? '<a href="' . esc_url(get_the_permalink()) . '">' : '';
                $out .= '<div class="single-post-gallery-image-item"><img alt="' . esc_attr($alt) . '" title="' . esc_attr($title) . '" srcset="' . esc_attr($srcset) . '" sizes="' . esc_attr($sizes) . '" src="' . esc_url($src) . '" class="attachment-neuros_gllery_item wp-post-image" /></div>';
                $out .= $link ? '</a>' : '';
            }
        }

        return $out;
    }
}

// Portfolio Grid Media Output
if ( !function_exists('neuros_portfolio_grid_media_output') ) {
    function neuros_portfolio_grid_media_output($post_id = null, $columns = 3, $type = '') {
        $out = '';
        $id = get_post_thumbnail_id($post_id);
        if ( !$id ) {
            return '';
        }
        $title = get_post($id)->post_title;
        $alt = ( !empty(get_post_meta($id, '_wp_attachment_image_alt', true)) ) ? get_post_meta($id, '_wp_attachment_image_alt', true) : $title;
        switch ( $columns ) {
            case 2:
                if ( $type == 'masonry' ) {
                    $img_size_desktop = 'neuros_portfolio_masonry_2_columns';
                    $img_size_mobile = 'neuros_portfolio_masonry_3_columns';
                    $img_size_table = 'neuros_portfolio_masonry_4_columns';
                } elseif ( $type == 'slider' ) {
                    $img_size_desktop = 'neuros_portfolio_grid_2_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_3_columns';
                } else {
                    $img_size_desktop = 'neuros_portfolio_grid_2_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_4_columns';
                }
                break;
            case 3:
                if ( $type == 'masonry' ) {
                    $img_size_desktop = 'neuros_portfolio_masonry_3_columns';
                    $img_size_mobile = 'neuros_portfolio_masonry_3_columns';
                    $img_size_table = 'neuros_portfolio_masonry_5_columns';
                } elseif ( $type == 'slider' ) {
                    $img_size_desktop = 'neuros_portfolio_grid_2_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_3_columns';
                } else {
                    $img_size_desktop = 'neuros_portfolio_grid_3_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_5_columns';
                }
                break;
            case 4:
                if ( $type == 'masonry' ) {
                    $img_size_desktop = 'neuros_portfolio_masonry_4_columns';
                    $img_size_mobile = 'neuros_portfolio_masonry_3_columns';
                    $img_size_table = 'neuros_portfolio_masonry_4_columns';
                } elseif ( $type == 'slider' ) {
                    $img_size_desktop = 'neuros_portfolio_grid_2_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_3_columns';
                } else {
                    $img_size_desktop = 'neuros_portfolio_grid_4_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_3_columns';
                }
                break;
            case 5:
                if ( $type == 'masonry' ) {
                    $img_size_desktop = 'neuros_portfolio_masonry_5_columns';
                    $img_size_mobile = 'neuros_portfolio_masonry_3_columns';
                    $img_size_table = 'neuros_portfolio_masonry_4_columns';
                } elseif ( $type == 'slider' ) {
                    $img_size_desktop = 'neuros_portfolio_grid_2_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_3_columns';
                } else {
                    $img_size_desktop = 'neuros_portfolio_grid_5_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_4_columns';
                }
                break;
            case 6:
                if ( $type == 'masonry' ) {
                    $img_size_desktop = 'neuros_portfolio_masonry_6_columns';
                    $img_size_mobile = 'neuros_portfolio_masonry_3_columns';
                    $img_size_table = 'neuros_portfolio_masonry_5_columns';
                } elseif ( $type == 'slider' ) {
                    $img_size_desktop = 'neuros_portfolio_grid_2_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_3_columns';
                } else {
                    $img_size_desktop = 'neuros_portfolio_grid_6_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_5_columns';
                }
                break;
            default:
                if ( $type == 'masonry' ) {
                    $img_size_desktop = 'neuros_portfolio_masonry_1_columns';
                    $img_size_mobile = 'neuros_portfolio_masonry_3_columns';
                    $img_size_table = 'neuros_portfolio_masonry_2_columns';
                } elseif ( $type == 'slider' ) {
                    $img_size_desktop = 'neuros_portfolio_grid_1_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_2_columns';
                } elseif ( $type == 'modern' ) {
                    $img_size_desktop = 'neuros_project_modern_1_columns';
                    $img_size_mobile = 'neuros_post_thumbnail_mobile';
                    $img_size_table = 'neuros_post_thumbnail_tablet';
                } else {
                    $img_size_desktop = 'neuros_portfolio_grid_1_columns';
                    $img_size_mobile = 'neuros_portfolio_grid_3_columns';
                    $img_size_table = 'neuros_portfolio_grid_2_columns';
                }
        }

        $src = wp_get_attachment_image_url($id, $img_size_desktop);
        $srcset = wp_get_attachment_image_url($id, $img_size_mobile) . ' 575w, ' . wp_get_attachment_image_url($id, $img_size_table) . ' 991w, ' . $src . ' 1340w';
        $sizes = '(max-width: 575px) 575px, (max-width: 991px) 991px';

        $out .= '<img alt="' . esc_attr($alt) . '" srcset="' . esc_attr($srcset) . '" sizes="' . esc_attr($sizes) . '" src="' . esc_url($src) . '" class="attachment-' . esc_attr($img_size_desktop) . ' size-' . esc_attr($img_size_desktop) . ' wp-post-image" />';

        return $out;
    }
}

// Single Team Member Media Output
if (!function_exists('neuros_team_member_media_output')) {
    function neuros_team_member_media_output($link = false, $single = false) {
        $out = '';
        if ( !empty(get_post_thumbnail_id()) ) {
            $id = get_post_thumbnail_id();
            $image_size = $single == true ? 'neuros_team_thumbnail' : 'full';
            $src = wp_get_attachment_image_url($id, $image_size);
            $title = get_post($id)->post_title;
            $alt = ( !empty(get_post_meta($id, '_wp_attachment_image_alt', true)) ) ? get_post_meta($id, '_wp_attachment_image_alt', true) : $title;

            $out = $link ? '<a href="' . esc_url(get_the_permalink()) . '" class="team-item-link">' : '';
                $out .= '<img alt="' . esc_attr($alt) . '" title="' . esc_attr($title) . '" src="' . esc_url($src) . '" class="attachment-neuros_team_thumbnail size-' . esc_attr($image_size) . ' wp-post-image" />';
            $out .= $link ? '</a>' : '';
        }

        return $out;
    }
}

// Single Team Member Logo Output
if (!function_exists('neuros_team_member_logo_output')) {
    function neuros_team_member_logo_output() {
        $out = '';

        if ( !empty(neuros_get_post_option('team_member_logo_image')) ) {
            $logo_width = $logo_height = $logo_url = $title = $alt = '';
            $logo_metadata = rwmb_meta( 'team_member_logo_image', array( 'size' => 'full' ) );
            foreach ( $logo_metadata as $logo_meta ) {
                $logo_width = (isset($logo_meta['width']) ? intval($logo_meta['width']) : '');
                $logo_height = (isset($logo_meta['height']) ? intval($logo_meta['height']) : '');
                $logo_url = $logo_meta['url'];
                $title = $logo_meta['title'];
                $alt = !empty($logo_meta['alt']) ? $logo_meta['alt'] : $title;
            }
            if ( !empty($logo_url) ) {
                $out .= '<div class="team-achievements-logo">';
                    $out .= '<img width="' . esc_attr($logo_width) . '" height="' . esc_attr($logo_height) . '" src="' . esc_url($logo_url) . '" alt="' . esc_attr($alt) . '" />';
                $out .= '</div>';
            }
        }

        return $out;
    }
}

// Single Case Study Logo Output
if (!function_exists('neuros_case_study_logo_output')) {
    function neuros_case_study_logo_output() {
        $out = '';

        if ( !empty(neuros_get_post_option('case_study_logo')) ) {
            $logo_width = $logo_height = $logo_url = $title = $alt = '';
            $logo_metadata = rwmb_meta( 'case_study_logo', array( 'size' => 'full' ) );
            foreach ( $logo_metadata as $logo_meta ) {
                $logo_width = (isset($logo_meta['width']) ? intval($logo_meta['width']) : '');
                $logo_height = (isset($logo_meta['height']) ? intval($logo_meta['height']) : '');
                $logo_url = $logo_meta['url'];
                $title = $logo_meta['title'];
                $alt = !empty($logo_meta['alt']) ? $logo_meta['alt'] : $title;
            }
            if ( !empty($logo_url) ) {
                $out .= '<img width="' . esc_attr($logo_width) . '" height="' . esc_attr($logo_height) . '" src="' . esc_url($logo_url) . '" alt="' . esc_attr($alt) . '" />';
            }
        }

        return $out;
    }
}

// Single Project Logo Output
if (!function_exists('neuros_project_logo_output')) {
    function neuros_project_logo_output() {
        $out = '';

        if ( !empty(neuros_get_post_option('project_logo_image')) ) {
            $logo_width = $logo_height = $logo_url = $title = $alt = '';
            $logo_metadata = rwmb_meta( 'project_logo_image', array( 'size' => 'full' ) );
            foreach ( $logo_metadata as $logo_meta ) {
                $logo_width = (isset($logo_meta['width']) ? intval($logo_meta['width']) : '');
                $logo_height = (isset($logo_meta['height']) ? intval($logo_meta['height']) : '');
                $logo_url = $logo_meta['url'];
                $title = $logo_meta['title'];
                $alt = !empty($logo_meta['alt']) ? $logo_meta['alt'] : $title;
            }
            if ( !empty($logo_url) ) {
                $out .= '<div class="project-logo">';
                    $out .= '<img width="' . esc_attr($logo_width) . '" height="' . esc_attr($logo_height) . '" src="' . esc_url($logo_url) . '" alt="' . esc_attr($alt) . '" />';
                $out .= '</div>';
            }
        }

        return $out;
    }
}

// Get all Taxonomy Terms Array
if ( !function_exists('neuros_get_all_taxonomy_terms') ) {
    function neuros_get_all_taxonomy_terms($post_type = null, $taxonomy = null) {
        $terms_arr = [];
        if ( !empty($post_type) && !empty($taxonomy) ) {
            $terms = get_terms(
                [
                    'taxonomy' => $taxonomy,
                    'type' => $post_type,
                    'child_of' => 0,
                    'parent' => '',
                    'orderby' => 'name',
                    'order' => 'ASC',
                    'hierarchical' => 1,
                    'exclude' => '',
                    'include' => '',
                    'number' => 0,
                    'pad_counts' => false
                ]
            );
            if (!empty($terms)) {
                foreach ($terms as $key => $term) {
                    $terms_arr[$term->slug] = $term->name;
                }
            }
        }

        return $terms_arr;
    }
}

// Get Post Categories
if ( !function_exists('neuros_post_categories_output') ) {
    function neuros_post_categories_output( $link = false, $separator = '' ) {
        $categories = get_the_category();
        $categ_code = array();
        if ( is_array($categories) && count($categories) > 0 ) {
            $counter = 0;
            foreach ($categories as $category) {
                $counter++;
                if ( $link ) {
                    $categ_code[] = '<a class="post-category-item" href="' . esc_url(get_category_link($category->cat_ID)) . '">' . esc_html($category->name) . '</a>';
                    if($separator !== '' && $counter < count($categories)) {
                        $categ_code[] = '<span class="category-separator">' . esc_html($separator) . '</span>';
                    }
                } else {
                    $categ_code[] = '<span class="post-category-item">' . esc_html($category->name) . '</span>';
                    if($separator !== '' && $counter < count($categories)) {
                        $categ_code[] = '<span class="category-separator">' . esc_html($separator) . '</span>';
                    }
                }
            }
            return '<div class="post-categories">' . join('', $categ_code) . '</div>';
        } else {
            return false;
        }
    }
};

// Get Case Studies Categories
if ( !function_exists('neuros_case_studies_categories_output') ) {
    function neuros_case_studies_categories_output( $link = false ) {
        $categories = get_the_terms( null, 'neuros_case_study_category' );
        $categ_code = array();
        if ( is_array($categories) && count($categories) > 0 ) {
            foreach ($categories as $category) {
                if ( $link ) {
                    $categ_code[] = '<a class="post-category-item" href="' . esc_url(get_category_link($category->cat_ID)) . '">' . esc_html($category->name) . '</a>';
                } else {
                    $categ_code[] = '<span class="post-category-item">' . esc_html($category->name) . '</span>';
                }
            }
            return '<div class="post-categories">' . join('', $categ_code) . '</div>';
        } else {
            return false;
        }
    }
}

// Get all post of type list
if ( !function_exists('neuros_get_all_post_list') ) {
    function neuros_get_all_post_list($type = '') {
        $post_list = [];
        if ( !empty($type) ) {
            $all_posts = get_posts(
                [
                    'post_type'     => sanitize_key($type),
                    'numberposts'   => '-1'
                ]
            );

            if ($all_posts > 0) {
                foreach ($all_posts as $post) {
                    setup_postdata($post);
                    $post_list[$post->ID] = $post->post_title;
                }
            } else {
                $post_list = array(
                    'no_posts' => esc_html__('No Posts Were Found', 'neuros')
                );
            }
        }

        return $post_list;
    }
}

// Get Post Tags
if ( !function_exists('neuros_post_tags_output') ) {
    function neuros_post_tags_output($separator = '') {
        if ( !empty(get_the_tag_list()) ) {
            return get_the_tag_list('<div class="post-meta-item post-meta-item-tags">', $separator, '</div>');
        } else {
            return false;
        }
    }
};

// Get Services Tags
if ( !function_exists('neuros_services_tags_output') ) {
    function neuros_services_tags_output($separator = '') {
        $tags = get_the_terms( null, 'neuros_services_tag' );
        $tegs_code = array();
        if ( is_array($tags) && count($tags) > 0 ) {
            foreach ($tags as $tag) {
                $tegs_code[] = '<a href="' . esc_url(get_term_link($tag->term_id)) . '" rel="tag">' . esc_html($tag->name) . '</a>';
            }
            return '<div class="post-meta-item post-meta-item-tags">' . join($separator, $tegs_code) . '</div>';
        } else {
            return false;
        }
    }
};

// Get Case Studies Tags
if ( !function_exists('neuros_case_studies_tags_output') ) {
    function neuros_case_studies_tags_output($separator = '') {
        $tags = get_the_terms( null, 'neuros_case_study_tag' );
        $tegs_code = array();
        if ( is_array($tags) && count($tags) > 0 ) {
            foreach ($tags as $tag) {
                $tegs_code[] = '<a href="' . esc_url(get_term_link($tag->term_id)) . '" rel="tag">' . esc_html($tag->name) . '</a>';
            }
            return '<div class="post-meta-item post-meta-item-tags">' . join($separator, $tegs_code) . '</div>';
        } else {
            return false;
        }
    }
};

// Get Post Date
if ( !function_exists('neuros_post_date_output') ) {
    function neuros_post_date_output( $link = false, $listing_type = 'classic' ) {
        if ( !empty(get_the_date()) ) {
            if( $listing_type !== 'list' ) {
                if ( $link ) {
                    $date = '<a href="' . get_day_link(get_post_time('Y'), get_post_time('m'), get_post_time('j')) . '">' . get_the_date() . '</a>';
                } else {
                    $date = get_the_date();
                }
                return '<div class="post-meta-item post-meta-item-date">' . wp_kses($date, array('a' => array('href' => true))) . '</div>';
            } else {
                $date = '<span class="post-meta-item-day">' . get_the_date('d') . '</span><span class="post-meta-item-month-year">' . get_the_date('M Y') . '</span>';
                if ( $link ) {
                    return '<div class="post-meta-item post-meta-item-date"><a href="' . get_day_link(get_post_time('Y'), get_post_time('m'), get_post_time('j')) . '">' . wp_kses($date, array('a' => array('href' => true), 'span' => array('class' => true))) . '</a></div>';
                } 
                return '<div class="post-meta-item post-meta-item-date">' . wp_kses($date, array('a' => array('href' => true), 'span' => array('class' => true))) . '</div>';
            }            
        } else {
            return false;
        }
    }
};

// Get Case Study Post Date
if ( !function_exists('neuros_case_study_date_output') ) {
    function neuros_case_study_date_output( $link = false, $listing_type = 'grid' ) {
        if ( !empty(get_the_date()) ) {
            $date = '<span class="post-meta-item-month-year">' . ( $listing_type === 'grid' ? get_the_date('M') : get_the_date('F') ) . ' / ' . get_the_date('y') . '</span>' . 
            '<span class="post-meta-item-day">' . get_the_date('d') . '</span>';
            if ( $link ) {
                return '<div class="post-meta-item post-meta-item-date"><a href="' . get_day_link(get_post_time('Y'), get_post_time('m'), get_post_time('j')) . '">' . wp_kses($date, array('a' => array('href' => true), 'span' => array('class' => true))) . '</a></div>';
            } 
            return '<div class="post-meta-item post-meta-item-date"><span>' . wp_kses($date, array('a' => array('href' => true), 'span' => array('class' => true))) . '</span></div>';
        } else {
            return false;
        }
    }
};

// Get Post Author
if ( !function_exists('neuros_post_author_output') ) {
    function neuros_post_author_output( $link = false, $beforeText = '' ) {
        if ( !empty(get_the_author_meta('display_name')) ) {
            if ( $link ) {
                $author = '<a href="' . esc_url(get_author_posts_url(get_the_author_meta('ID'), get_the_author_meta('nickname'))) . '">' . get_the_author_meta('display_name') . '</a>';
            } else {
                $author = get_the_author_meta('display_name');
            }
            return '<div class="post-meta-item post-meta-item-author">' . (!empty($beforeText) ? esc_html($beforeText) . ' ' : '') . wp_kses($author, array('a' => array('href' => true))) . '</div>';
        } else {
            return false;
        }
    }
};

// Recent Posts
if (!function_exists('neuros_recent_posts_output')) {
    function neuros_recent_posts_output($args = array(
        'orderby'               => 'rand',
        'numberposts'           => '3',
        'post_type'             => 'post',
        'order'                 => 'desc',
        'show_media'            => 'on',
        'show_category'         => 'on',
        'show_title'            => 'on',
        'show_date'             => 'on',
        'show_author'           => 'on',
        'show_excerpt'          => 'off',
        'excerpt_length'        => '120',
        'show_tags'             => 'off',
        'show_more'             => 'on',
    )) {
        global $post;
        extract($args);

        $currentID = get_the_ID();
        $args = array(
            'post_type'             => $post_type,
            'post__not_in'          => array($currentID),
            'post_status'           => 'publish',
            'orderby'               => $orderby,
            'order'                 => $order,
            'posts_per_page'        => absint($numberposts),
            'ignore_sticky_posts'   => 1,
            'suppress_filters'      => false
        );

        $recent_posts = get_posts($args);

        $wrapper_class = ' archive-listing-wrapper grid-listing columns-' . esc_attr($numberposts);
        $item_class = 'post grid-item grid-blog-item-wrapper';

        if (!empty($recent_posts)) {
            echo '
                <div class="recent-posts-wrapper">
                    <div class="container">';
                        if ( neuros_get_prefered_option('recent_posts_customize') == 'on' ) {
                            $recent_posts_heading = neuros_get_prepared_option('recent_posts_section_heading', '', 'recent_posts_customize');
                            echo '<h3 class="recent-posts-wrapper-title">';
                                echo esc_html($recent_posts_heading);
                            echo '</h3>';
                        } else {
                            echo '<h3 class="recent-posts-wrapper-title">' . esc_html__('Recent Posts', 'neuros') . '</h3>';
                        }

                        echo '<div class="recent-posts' . esc_attr($wrapper_class) . '">';
            $i = 1;
            foreach( $recent_posts as $post ){
                setup_postdata($post);
                $post_format = get_post_format();
                $neuros_excerpt = substr(get_the_excerpt(), 0, $excerpt_length);

                echo '<div class="' . esc_attr($item_class) . '">';
                    echo '<div class="blog-item">';

                        if ( !empty(neuros_post_media_output()) && $show_media == 'on' ) {
                            echo '<div class="post-media-wrapper">';
                                echo neuros_post_media_output(true, $numberposts);
                            echo '</div>';
                        }

                        if ( !($post_format == 'quote' && neuros_post_options() && !empty(neuros_get_post_option('post_media_quote_text'))) ) {
                            if (
                                ( !empty(neuros_post_date_output()) && $show_date == 'on' ) ||
                                ( !empty(neuros_post_author_output()) && $show_author == 'on' )
                            ) {
                                echo '<div class="post-meta-header">';
                                    echo '<div class="post-meta-items-wrapper">';
                                        echo '<div class="post-meta-items">';
                                            if ( !empty(neuros_post_date_output()) && $show_date == 'on' ) {
                                                echo neuros_post_date_output(true);
                                            }
                                            if ( !empty(neuros_post_author_output()) && $show_author == 'on' ) {
                                                echo neuros_post_author_output(true);
                                            }
                                        echo '</div>';
                                    echo '</div>';
                                echo '</div>';
                            }

                            if ( !empty(get_the_title()) && $show_title == 'on' ) {
                                echo '<h4 class="post-title"><a href="' . esc_url(get_the_permalink()) . '">' . get_the_title() . '</a></h4>';
                            }

                            if ( $show_excerpt == 'on' && !empty($neuros_excerpt) ) {
                                echo '<div class="post-content">' . esc_html($neuros_excerpt) . '</div>';
                            }

                            if ( !empty(neuros_post_categories_output()) && $post_format != 'quote' && $show_category == 'on' ) {
                                echo '<div class="post-labels">';
                                    echo neuros_post_categories_output(true);
                                echo '</div>';
                            }

                            if ( !empty(neuros_post_tags_output()) && $show_tags == 'on' ) {
                                echo neuros_post_tags_output(', ');
                            }

                            if ($show_more == 'on') {
                                echo '<div class="post-more-button">';
                                    echo '<a href="' . esc_url(get_the_permalink()) . '">';
                                        echo '<span>' . esc_html__('Read More', 'neuros') . '</span>';
                                        echo '<svg viewBox="0 0 13 20"><polyline points="0.5 19.5 3 19.5 12.5 10 3 0.5" /></svg>';
                                    echo '</a>';
                                echo '</div>';
                            }
                        }

                    echo '</div>';
                echo '</div>';

                $i++;
            }
            wp_reset_postdata();
            echo '
                        </div>
                    </div>
                </div>
            ';
        }
    }
}

// Get Taxonomy List
if ( !function_exists('neuros_taxonomy_output') ) {
    function neuros_taxonomy_output( $taxonomy = 'category', $separator = ', ', $link = false, $pid = null ) {
        $pid        = empty($pid) ? get_the_id() : $pid;
        $terms_arr  = wp_get_post_terms($pid, $taxonomy);
        $terms      = '';

        if ( is_wp_error($terms_arr) ) {
            return $terms;
        }
        for ($i = 0; $i < count($terms_arr); $i++) {
            $term_obj   = $terms_arr[$i];
            $term_slug  = $term_obj->slug;
            $term_name  = $term_obj->name;
            if ( $link ) {
                $term_link = get_term_link($term_slug, $taxonomy);
                $terms .= '<a href="' . esc_url($term_link) . '" class="taxonomy">' . esc_html($term_name) . '</a>' . ( $i < (count($terms_arr) - 1) ? esc_html($separator) : '' );
            } else {
                $terms .= '<span class="taxonomy">' . esc_html($term_name) . '</span>' . ( $i < (count($terms_arr) - 1) ? esc_html($separator) : '' );
            }

        }
        return $terms;
    }
}

// Get Post Navigation
if (!function_exists('neuros_post_navigation')) {
    function neuros_post_navigation($args = array()) {
        $def_args = array(
            'additional_classes'    => '',
            'prev_label'            => esc_html__('Prev post', 'neuros'),
            'next_label'            => esc_html__('Next post', 'neuros'),
            'show_labels'           => true,
            'show_posts'            => true,
            'show_archive_icon'     => true,
            'show_taxonomies'       => true,
            'taxonomy_name'         => 'category',
            'taxonomy_separator'    => ', ',
            'taxonomy_link'         => true,
            'show_thumbs'           => true
        );
        $curr_args = array_merge($def_args, $args);

        $first_post_loop = get_posts( 'post_type='.get_post_type().'&numberposts=1&order=ASC' );
        $first_post = $first_post_loop[0];

        $last_post_loop = get_posts( 'post_type='.get_post_type().'&numberposts=1' );
        $last_post = $last_post_loop[0];

        $next_post = get_next_post() ? get_next_post() : $first_post;
        $prev_post = get_previous_post() ? get_previous_post() : $last_post;

        $out = '';

        if ( get_next_post() || get_previous_post() ) {
            $out .= '<nav class="navigation post-navigation' . ( !empty($curr_args['additional_classes']) ? ' ' . esc_attr($curr_args['additional_classes']) : '' ) . '">';
                $out .= '<ul class="post-navigation-list">';
                if ( $prev_post ) {
                    $out .= '<li class="post-navigation-item prev-post">';
                        if ( $curr_args['show_labels'] === true ) {
                            $out .= '<div class="post-navigation-link">';
                                $out .= '<a href="' . get_permalink($prev_post) . '">' . esc_html($curr_args['prev_label']) . '</a>';
                            $out .= '</div>';
                        }
                        if ( $curr_args['show_posts'] === true ) {
                            $out .= '<div class="post-navigation-block">';
                                if ( $curr_args['show_thumbs'] === true ) {
                                    $thumbnail = get_the_post_thumbnail_url($prev_post->ID, array(135, 135));
                                    if ( !empty($thumbnail) ) {
                                        $out .= '<a href="' . get_permalink($prev_post) . '" class="post-navigation-image">';
                                            $out .= '<img src="' . esc_url($thumbnail) . '" alt="' . esc_attr($prev_post->post_title) . '"/>';
                                        $out .= '</a>';
                                    }
                                }
                                $out .= '<div class="post-navigation-content">';                                    
                                    if ( $curr_args['show_taxonomies'] === true ) {
                                        $prev_categories = neuros_taxonomy_output($curr_args['taxonomy_name'], $curr_args['taxonomy_separator'], $curr_args['taxonomy_link'], $prev_post->ID);
                                        if( !empty($prev_categories) ) {
                                            $out .= '<div class="post-navigation-categories">';
                                                $out .= sprintf('%s', $prev_categories);
                                            $out .= '</div>';
                                        }
                                    }
                                    $out .= '<div class="post-navigation-title">';
                                        $out .= '<a href="' . get_permalink( $prev_post ) . '" title="' . esc_attr($prev_post->post_title) . '">';
                                            if ( function_exists('wpm') ) {
                                                $out .= wpm_translate_string(wp_kses_post( wp_trim_words($prev_post->post_title, neuros_get_theme_mod('project_single_navigation_max_length'), '') ));
                                            } else {
                                                $out .= wp_kses_post( wp_trim_words($prev_post->post_title, neuros_get_theme_mod('project_single_navigation_max_length'), '') );
                                            }
                                        $out .= '</a>';
                                    $out .= '</div>';
                                $out .= '</div>';
                            $out .= '</div>';
                        }
                    $out .= '</li>';
                } else {
                    $out .= '<li class="post-navigation-item prev-post disabled"></li>';
                }

                if ( !empty( get_post_type_archive_link( get_post()->post_type ) ) && $curr_args['show_archive_icon'] === true ) {
                    $icon_class = $curr_args['show_labels'] && $curr_args['show_posts'] ? ' with-labels' : '';
                    $out .= '<li class="post-navigation-item archive-icon-link' . esc_attr($icon_class) . '">';
                        $out .= '<a href="' . get_post_type_archive_link(get_post()->post_type) . '" class="archive-icon"></a>';
                    $out .= '</li>';
                }

                if ( $next_post ) {
                    $out .= '<li class="post-navigation-item next-post">';
                        if ( $curr_args['show_labels'] === true ) {
                            $out .= '<div class="post-navigation-link">';
                                $out .= '<a href="' . get_permalink($next_post) . '">' . esc_html($curr_args['next_label']) . '</a>';
                            $out .= '</div>';
                        }
                        if ( $curr_args['show_posts'] === true ) {
                            $out .= '<div class="post-navigation-block">';
                                $out .= '<div class="post-navigation-content">';                                    
                                    if ( $curr_args['show_taxonomies'] === true ) {
                                        $next_categories = neuros_taxonomy_output($curr_args['taxonomy_name'], $curr_args['taxonomy_separator'], $curr_args['taxonomy_link'], $next_post->ID);
                                        if ( !empty($next_categories) ) {
                                            $out .= '<div class="post-navigation-categories">';
                                                $out .= sprintf('%s', $next_categories);
                                            $out .= '</div>';
                                        }
                                    }
                                    $out .= '<div class="post-navigation-title">';
                                        $out .= '<a href="' . get_permalink( $next_post ) . '" title="' . esc_attr($next_post->post_title) . '">';
                                            if ( function_exists('wpm') ) {
                                                $out .= wpm_translate_string(wp_kses_post( wp_trim_words($next_post->post_title, neuros_get_theme_mod('project_single_navigation_max_length'), '') ));
                                            } else {
                                                $out .= wp_kses_post( wp_trim_words($next_post->post_title, neuros_get_theme_mod('project_single_navigation_max_length'), '') );
                                            }
                                        $out .= '</a>';
                                    $out .= '</div>';
                                $out .= '</div>';
                                if ( $curr_args['show_thumbs'] === true ) {
                                    $thumbnail = get_the_post_thumbnail_url($next_post->ID, array(135, 135));
                                    if ( !empty($thumbnail) ) {
                                        $out .= '<a href="' . get_permalink( $next_post ) . '" class="post-navigation-image">';
                                            $out .= '<img src="' . esc_url($thumbnail) . '" alt="' . esc_attr($next_post->post_title) . '" />';
                                        $out .= '</a>';
                                    }
                                }
                            $out .= '</div>';
                        }
                    $out .= '</li>';
                } else {
                    $out .= '<li class="post-navigation-item next-post disabled"></li>';
                }
                $out .= '</ul>';
            $out .= '</nav>';
        }

        return $out;
    }
}

// Return URL to the current page
if (!function_exists('neuros_get_current_url')) {
    function neuros_get_current_url() {
        global $wp;
        return home_url(add_query_arg(array(), $wp->request));
    }
}

// Double Menu Walker
class Neuros_Double_Menu_Walker extends Walker_Nav_Menu {
    public function end_el( &$output, $item, $depth = 0, $args = null ) {
        if ( isset( $args->item_spacing ) && 'discard' === $args->item_spacing ) {
            $t = '';
            $n = '';
        } else {
            $t = "\t";
            $n = "\n";
        }
        $output .= "</li>{$n}";
        if ( !empty($args->center) && $item->ID == $args->center ) {
            $output .= '</ul>';
            global $elementor_menu_logo;
            if ( isset($elementor_menu_logo) ) {
                $output .= $elementor_menu_logo;
            } else {
                $output .= neuros_get_logo_output(false);
            }

            $output .= '<ul' . ($args->menu_class ? ' class="' . esc_attr($args->menu_class) . '"' : '') . '>';
        }
    }
}

// Logo Output
if ( !function_exists('neuros_get_logo_output') ) {
    function neuros_get_logo_output($is_mobile = false, $additional_classes = '') {
        $classes = 'logo';
        $classes .= ( !empty($additional_classes) ? ' ' . esc_attr($additional_classes) : '' );
        $classes .= ( neuros_get_prefered_option('header_logo_retina') ? ' retina-logo' : ' non-retina-logo' );

        $logo_width = $logo_height = $logo_url = '';

        if ( class_exists('RWMB_Loader') && neuros_get_post_option('header_logo_customize') == 'on' ) {
            if ( $is_mobile && !empty(neuros_get_post_option('header_logo_mobile_image')) ) {
                $logo_metadata = rwmb_meta( 'header_logo_mobile_image', array( 'size' => 'full' ) );
                foreach ( $logo_metadata as $logo_meta ) {
                    $logo_width = (isset($logo_meta['width']) ? intval($logo_meta['width']) : '');
                    $logo_height = (isset($logo_meta['height']) ? intval($logo_meta['height']) : '');
                    $logo_url = $logo_meta['url'];
                }
                if ( neuros_get_post_option('header_logo_mobile_retina') == 1 ) {
                    $logo_width = $logo_width / 2;
                    $logo_height = $logo_height / 2;
                }
            } elseif ( $is_mobile && !empty(neuros_get_post_option('header_logo_image')) ) {
                $logo_metadata = rwmb_meta( 'header_logo_image', array( 'size' => 'full' ) );
                foreach ( $logo_metadata as $logo_meta ) {
                    $logo_width = (isset($logo_meta['width']) ? round(intval($logo_meta['width']) * 0.8671) : '');
                    $logo_height = (isset($logo_meta['height']) ? round(intval($logo_meta['height']) * 0.8671) : '');
                    $logo_url = $logo_meta['url'];
                }
                if ( neuros_get_post_option('header_logo_retina') == 1 ) {
                    $logo_width = $logo_width / 2;
                    $logo_height = $logo_height / 2;
                }
            } else {
                $logo_metadata = rwmb_meta( 'header_logo_image', array( 'size' => 'full' ) );
                foreach ( $logo_metadata as $logo_meta ) {
                    $logo_width = (isset($logo_meta['width']) ? intval($logo_meta['width']) : '');
                    $logo_height = (isset($logo_meta['height']) ? intval($logo_meta['height']) : '');
                    $logo_url = $logo_meta['url'];
                    if ( neuros_get_post_option('header_logo_retina') == 1 ) {
                        $logo_width = $logo_width / 2;
                        $logo_height = $logo_height / 2;
                    }
                }
            }
        } else {
            if ( $is_mobile && !empty(neuros_get_theme_mod('header_logo_mobile_image')) ) {
                $logo_metadata = wp_get_attachment_metadata(attachment_url_to_postid(neuros_get_theme_mod('header_logo_mobile_image')));
                $logo_width = (isset($logo_metadata['width']) ? $logo_metadata['width'] : 0);
                $logo_height = (isset($logo_metadata['height']) ? $logo_metadata['height'] : 0);
                $logo_url = neuros_get_theme_mod('header_logo_mobile_image');
                if ( neuros_get_theme_mod('header_logo_mobile_retina') == true ) {
                    $logo_width = $logo_width / 2;
                    $logo_height = $logo_height / 2;
                }
            } elseif ( $is_mobile && !empty(neuros_get_theme_mod('header_logo_image')) ) {
                $logo_metadata = wp_get_attachment_metadata(attachment_url_to_postid(neuros_get_theme_mod('header_logo_image')));
                $logo_width = (isset($logo_metadata['width']) ? round($logo_metadata['width'] * 0.8671) : 0);
                $logo_height = (isset($logo_metadata['height']) ? round($logo_metadata['height'] * 0.8671) : 0);
                $logo_url = neuros_get_theme_mod('header_logo_image');
                if ( neuros_get_theme_mod('header_logo_retina') == true ) {
                    $logo_width = $logo_width / 2;
                    $logo_height = $logo_height / 2;
                }
            } else {
                $logo_metadata = wp_get_attachment_metadata(attachment_url_to_postid(neuros_get_theme_mod('header_logo_image')));
                $logo_width = (isset($logo_metadata['width']) ? $logo_metadata['width'] : 0);
                $logo_height = (isset($logo_metadata['height']) ? $logo_metadata['height'] : 0);
                $logo_url = neuros_get_theme_mod('header_logo_image');
                if ( neuros_get_theme_mod('header_logo_retina') == true ) {
                    $logo_width = $logo_width / 2;
                    $logo_height = $logo_height / 2;
                }
            }
        }

        $output = '<div class="' . esc_attr($classes) . '">';
            $output .= '<a class="logo-link" href="' . esc_url(home_url('/')) . '">';
                if ( !empty($logo_url) ) {
                    $output .= '<img width="' . esc_attr($logo_width) . '" height="' . esc_attr($logo_height) . '" src="' . esc_url($logo_url) . '" alt="' . get_bloginfo('name', 'display') . '" />';
                } else {
                    $output .= '<span class="logo-site-name">' . get_bloginfo('name', 'display') . '</span>';
                }
            $output .= '</a>';
        $output .= '</div>';

        return wp_kses(wp_unslash($output), array(
            'div'   => array(
                'class'     => true
            ),
            'span'  => array(
                'class'     => true
            ),
            'a'     => array(
                'class'     => true,
                'href'      => true
            ),
            'img'   => array(
                'class'     => true,
                'src'       => true,
                'width'     => true,
                'height'    => true,
                'alt'       => true
            )
        ));
    }
}

// Side Panel Logo Output
if ( !function_exists('neuros_get_sidebar_logo_output') ) {
    function neuros_get_sidebar_logo_output($additional_classes = '') {
        $classes = 'logo';
        $classes .= ( !empty($additional_classes) ? ' ' . esc_attr($additional_classes) : '' );
        $classes .= ( neuros_get_prefered_option('sidebar_logo_retina') ? ' retina-logo' : ' non-retina-logo' );

        $logo_width = $logo_height = $logo_url = '';

        if ( class_exists('RWMB_Loader') && neuros_get_post_option('sidebar_logo_status') == 'on' && !empty(neuros_get_post_option('sidebar_logo_image'))) {
            $logo_metadata = rwmb_meta( 'sidebar_logo_image', array( 'size' => 'full' ) );
            foreach ( $logo_metadata as $logo_meta ) {
                $logo_width = (isset($logo_meta['width']) ? intval($logo_meta['width']) : '');
                $logo_height = (isset($logo_meta['height']) ? intval($logo_meta['height']) : '');
                $logo_url = $logo_meta['url'];
                if ( neuros_get_post_option('sidebar_logo_retina') == 1 ) {
                    $logo_width = $logo_width / 2;
                    $logo_height = $logo_height / 2;
                }
            }
        } else {
            $logo_metadata = wp_get_attachment_metadata(attachment_url_to_postid(neuros_get_theme_mod('sidebar_logo_image')));
            $logo_width = (isset($logo_metadata['width']) ? $logo_metadata['width'] : 0);
            $logo_height = (isset($logo_metadata['height']) ? $logo_metadata['height'] : 0);
            $logo_url = neuros_get_theme_mod('sidebar_logo_image');
            if ( neuros_get_theme_mod('sidebar_logo_retina') == true ) {
                $logo_width = $logo_width / 2;
                $logo_height = $logo_height / 2;
            }
        }

        $output = '<div class="' . esc_attr($classes) . '">';
            $output .= '<a class="logo-link" href="' . esc_url(home_url('/')) . '">';
                if ( !empty($logo_url) ) {
                    $output .= '<img width="' . esc_attr(intval($logo_width)) . '" height="' . esc_attr(intval($logo_height)) . '" src="' . esc_url($logo_url) . '" alt="' . get_bloginfo('name', 'display') . '" />';
                } else {
                    $output .= '<span class="logo-site-name">' . get_bloginfo('name', 'display') . '</span>';
                }
            $output .= '</a>';
        $output .= '</div>';

        return wp_kses(wp_unslash($output), array(
            'div'   => array(
                'class'     => true
            ),
            'span'  => array(
                'class'     => true
            ),
            'a'     => array(
                'class'     => true,
                'href'      => true
            ),
            'img'   => array(
                'class'     => true,
                'src'       => true,
                'width'     => true,
                'height'    => true,
                'alt'       => true
            )
        ));
    }
}

// Page Title Image Output
if ( !function_exists('neuros_get_page_title_image_output') ) {
    function neuros_get_page_title_image_output($additional_classes = '') {
        $classes = 'page-title-box-icon';
        $classes .= ( !empty($additional_classes) ? ' ' . esc_attr($additional_classes) : '' );
        $classes .= ( neuros_get_prefered_option('page_title_heading_icon_retina') ? ' retina-logo' : ' non-retina-logo' );

        $logo_width = $logo_height = $logo_url = '';

        if ( class_exists('RWMB_Loader') && !empty(neuros_get_post_option('page_title_heading_icon_image'))) {
            $logo_metadata = rwmb_meta( 'page_title_heading_icon_image', array( 'size' => 'full' ) );
            foreach ( $logo_metadata as $logo_meta ) {
                $logo_width = (isset($logo_meta['width']) ? intval($logo_meta['width']) : '');
                $logo_height = (isset($logo_meta['height']) ? intval($logo_meta['height']) : '');
                $logo_url = $logo_meta['url'];
                if ( neuros_get_post_option('page_title_heading_icon_retina') == 1 ) {
                    $logo_width = $logo_width / 2;
                    $logo_height = $logo_height / 2;
                }
            }
        } else {
            $logo_metadata = wp_get_attachment_metadata(attachment_url_to_postid(neuros_get_theme_mod('page_title_heading_icon_image')));
            $logo_width = (isset($logo_metadata['width']) ? $logo_metadata['width'] : 0);
            $logo_height = (isset($logo_metadata['height']) ? $logo_metadata['height'] : 0);
            $logo_url = neuros_get_theme_mod('page_title_heading_icon_image');
            if ( neuros_get_theme_mod('page_title_heading_icon_retina') == true ) {
                $logo_width = $logo_width / 2;
                $logo_height = $logo_height / 2;
            }
        }
        $output = '';
        if ( !empty($logo_url) ) {
            $output .= '<img class="' . esc_attr($classes) . '" width="' . esc_attr(intval($logo_width)) . '" height="' . esc_attr(intval($logo_height)) . '" src="' . esc_url($logo_url) . '" alt="' . esc_attr__('Page Title icon', 'neuros') . '" />';
        } else {
            return '';
        }

        return wp_kses($output, array(
            'img'   => array(
                'class'     => true,
                'src'       => true,
                'width'     => true,
                'height'    => true,
                'alt'       => true
            )
        ));
    }
}

// Error Logo Output
if ( !function_exists('neuros_get_error_logo_output') ) {
    function neuros_get_error_logo_output($additional_classes = '') {
        $classes = 'logo';
        $classes .= ( !empty($additional_classes) ? ' ' . esc_attr($additional_classes) : '' );
        $classes .= ' retina-logo';

        $logo_width = $logo_height = $logo_url = '';

        if (!empty(neuros_get_theme_mod('error_logo_image'))) {
            $logo_url = neuros_get_theme_mod('error_logo_image');
            if (attachment_url_to_postid(neuros_get_theme_mod('error_logo_image'))) {
                $logo_metadata = wp_get_attachment_metadata(attachment_url_to_postid(neuros_get_theme_mod('error_logo_image')));            
                $logo_width = (isset($logo_metadata['width']) ? $logo_metadata['width'] : 0);
                $logo_height = (isset($logo_metadata['height']) ? $logo_metadata['height'] : 0);                
                $logo_width = $logo_width / 2;
                $logo_height = $logo_height / 2;
            } else {
                $logo_width = 43;
                $logo_height = 23;
            }            
        } 
        $output = '<div class="' . esc_attr($classes) . '">';
            $output .= '<a class="logo-link" href="' . esc_url(home_url('/')) . '">';
                if ( !empty($logo_url) ) {
                    $output .= '<img width="' . esc_attr(intval($logo_width)) . '" height="' . esc_attr(intval($logo_height)) . '" src="' . esc_url($logo_url) . '" alt="' . get_bloginfo('name', 'display') . '" />';
                } else {
                    $output .= '<span class="logo-site-name">' . get_bloginfo('name', 'display') . '</span>';
                }
            $output .= '</a>';
        $output .= '</div>';

        return wp_kses($output, array(
            'div'   => array(
                'class'     => true
            ),
            'span'  => array(
                'class'     => true
            ),
            'a'     => array(
                'class'     => true,
                'href'      => true
            ),
            'img'   => array(
                'class'     => true,
                'src'       => true,
                'width'     => true,
                'height'    => true,
                'alt'       => true
            )
        ));
    }
}

// Logo Output
if ( !function_exists('neuros_icon_picker_popover') ) {
    function neuros_icon_picker_popover($fa_brands = true, $fa_regular = false, $fa_solid = false, $fontello = false) {
        $icon_container = '<div class="iconpicker-popover popover bottomLeft">';
            $icon_container .= '<div class="arrow"></div>';
            $icon_container .= '<div class="popover-title">';
                $icon_container .= '<input type="search" class="form-control iconpicker-search" placeholder="' . esc_attr__('Type to filter', 'neuros') . '">';
            $icon_container .= '</div>';
            $icon_container .= '<div class="popover-content">';
                $icon_container .= '<div class="iconpicker">';
                    $icon_container .= '<div class="iconpicker-items">';
                    $icon_container .= '<i data-type="iconpicker-item" title="None" class="" style="font-size:12px;font-style:normal;">None</i>';
                    if ( $fa_brands ) {
                        $icons = neuros_get_fa_brands_icons();
                        sort( $icons );
                        foreach ( $icons as $icon ) {
                            $icon_container .= '<i data-type="iconpicker-item" title=".fa-' . esc_attr($icon) . '" class="fab fa-' . esc_attr($icon) . '"></i>';
                        }
                    }
                    if ( $fa_regular ) {
                        $icons = neuros_get_fa_regular_icons();
                        sort( $icons );
                        foreach ( $icons as $icon ) {
                            $icon_container .= '<i data-type="iconpicker-item" title=".fa-' . esc_attr($icon) . '" class="fa fa-' . esc_attr($icon) . '"></i>';
                        }
                    }
                    if ( $fa_solid ) {
                        $icons = neuros_get_fa_solid_icons();
                        sort( $icons );
                        foreach ( $icons as $icon ) {
                            $icon_container .= '<i data-type="iconpicker-item" title=".fa-' . esc_attr($icon) . '" class="fas fa-' . esc_attr($icon) . '"></i>';
                        }
                    }
                    if ( $fontello ) {
                        $icons = neuros_get_all_fontello_icons();
                        sort( $icons );
                        foreach ( $icons as $icon ) {
                            $icon_container .= '<i data-type="iconpicker-item" title=".icon-' . esc_attr($icon) . '" class="fontello icon-' . esc_attr($icon) . '"></i>';
                        }
                    }

                    $icon_container .= '</div> <!-- /.iconpicker-items -->';
                $icon_container .= '</div> <!-- /.iconpicker -->';
            $icon_container .= '</div> <!-- /.popover-content -->';
        $icon_container .= '</div> <!-- /.iconpicker-popover -->';

        return $icon_container;
    }
}

// Get Page Title
if ( !function_exists('neuros_get_page_title') ) {
    function neuros_get_page_title() {
        if ( is_home() ) {
            $page_title = esc_html__('Home', 'neuros');
        } elseif ( class_exists('WooCommerce') && is_product() ) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('woo_single_product_title')), get_the_title());
        } elseif ( class_exists('WooCommerce') && is_product_category()  ) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('woo_product_categories_title')), single_term_title('', false));
        } elseif ( class_exists('WooCommerce') && is_product_tag() ) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('woo_product_tags_title')), single_term_title('', false));
        } elseif ( class_exists('WooCommerce') && is_search() ) {
            $page_title = sprintf(esc_html__('Search Results By "%s"', 'neuros'), get_search_query());
        } elseif (is_archive()) {
            if ( class_exists('WooCommerce') && is_woocommerce() ) {
                $page_title = get_the_title();
            } elseif ( !empty(get_queried_object()) && get_queried_object()->name == 'neuros_portfolio') {
                $page_title = sprintf(esc_html(neuros_get_theme_mod('portfolio_archive_page_title')), post_type_archive_title('', false));
            } elseif ( !empty(get_queried_object()) && get_queried_object()->name == 'neuros_project') {
                $page_title = sprintf(esc_html(neuros_get_theme_mod('project_archive_page_title')), post_type_archive_title('', false));
            } elseif ( !empty(get_queried_object()) && get_queried_object()->name == 'neuros_case_study') {
                $page_title = sprintf(esc_html(neuros_get_theme_mod('case_studies_archive_page_title')), post_type_archive_title('', false));
            } elseif ( !empty(get_queried_object()) && get_queried_object()->name == 'neuros_team_member') {
                $page_title = sprintf(esc_html(neuros_get_theme_mod('team_archive_page_title')), post_type_archive_title('', false));
            } elseif ( !empty(get_queried_object()) && get_queried_object()->name == 'neuros_vacancy') {
                $page_title = sprintf(esc_html(neuros_get_theme_mod('vacancy_archive_page_title')), post_type_archive_title('', false));
            } elseif ( !empty(get_queried_object()) && get_queried_object()->name == 'neuros_service') {
                $page_title = sprintf(esc_html(neuros_get_theme_mod('service_archive_page_title')), post_type_archive_title('', false));
            } else {
                $page_title = get_the_archive_title();
            }
        } elseif (is_search()) {
            $page_title = sprintf(esc_html__('Search Results By "%s"', 'neuros'), get_search_query());
        } elseif (is_singular('neuros_portfolio')) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('portfolio_single_page_title')), get_the_title());
        } elseif (is_singular('neuros_project')) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('project_single_page_title')), get_the_title());
        } elseif (is_singular('neuros_case_study')) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('case_studies_single_page_title')), get_the_title());
        } elseif (is_singular('neuros_team_member')) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('team_single_page_title')), get_the_title());
        } elseif (is_singular('neuros_vacancy')) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('vacancy_single_page_title')), get_the_title());
        } elseif (is_singular('neuros_service')) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('service_single_page_title')), get_the_title());
        } elseif (is_single()) {
            $page_title = sprintf(stripslashes(neuros_get_theme_mod('post_page_title')), get_the_title());
        } else {
            $page_title = get_the_title();
        }

        return $page_title;
    }
}

// Header Output
if ( !function_exists('neuros_standard_header') ) {
    function neuros_standard_header() {
        defined( 'ABSPATH' ) or die();

        // Overlay
        echo '<div class="body-overlay"></div>';

        if ( neuros_get_prefered_option('page_loader_status') == 'on' ) { ?>
            <!-- Page Pre Loader -->
            <div class="page-loader-container">
                <div class="page-loader">
                    <div class="page-loader-inner">
                        <?php
                            if ( !empty(neuros_get_prefered_option('page_loader_image')) ) {
                                $loader_image_metadata = wp_get_attachment_metadata(attachment_url_to_postid(neuros_get_prefered_option('page_loader_image')));
                                $loader_image_width = (isset($loader_image_metadata['width']) ? $loader_image_metadata['width'] : 0);
                                $loader_image_height = (isset($loader_image_metadata['height']) ? $loader_image_metadata['height'] : 0);
                                $loader_image_url = neuros_get_theme_mod('page_loader_image');

                                echo '<img width="' . esc_attr($loader_image_width) . '" height="' . esc_attr($loader_image_height) . '" src="' . esc_url($loader_image_url) . '" alt="' . esc_attr__('Page Loader Image', 'neuros') . '"  class="page-loader-logo" />';
                            } else {
                                echo '<svg viewBox="0 0 48 25" xmlns="http://www.w3.org/2000/svg"><path d="M11.9792 18.6581C11.9792 21.966 9.29754 24.6477 5.98958 24.6477C2.68163 24.6477 0 21.966 0 18.6581C0 15.3501 2.68163 12.6685 5.98958 12.6685C9.29754 12.6685 11.9792 15.3501 11.9792 18.6581Z"/><path d="M23.9583 5.98958C23.9583 9.29754 21.2767 11.9792 17.9688 11.9792C14.6608 11.9792 11.9792 9.29754 11.9792 5.98958C11.9792 2.68163 14.6608 0 17.9688 0C21.2767 0 23.9583 2.68163 23.9583 5.98958Z"/><path d="M35.5851 19.0104C35.5851 22.3184 32.9035 25 29.5956 25C26.2876 25 23.606 22.3184 23.606 19.0104C23.606 15.7025 26.2876 13.0208 29.5956 13.0208C32.9035 13.0208 35.5851 15.7025 35.5851 19.0104Z"/><path d="M47.212 7.03125C47.212 10.3392 44.5304 13.0208 41.2224 13.0208C37.9145 13.0208 35.2328 10.3392 35.2328 7.03125C35.2328 3.72329 37.9145 1.04167 41.2224 1.04167C44.5304 1.04167 47.212 3.72329 47.212 7.03125Z"/><path d="M17.6164 13.0208C13.5294 13.0208 12.1553 17.4683 11.9792 19.1712L5.65257 12.8446C7.35549 12.6684 11.8382 11.1534 11.9792 6.5027C21.7034 6.22083 24.0171 6.38525 23.9583 6.5027C23.6765 11.4353 28.6407 12.9033 30.6373 13.0208L23.606 19.1712C23.3124 17.4683 21.7034 13.0208 17.6164 13.0208Z"/></svg>';
                            }
                        ?>
                    </div>
                </div>
            </div>
        <?php }

        if ( !did_action('elementor/loaded') || !function_exists('hfe_init') ) {

            if ( neuros_get_prefered_option('header_search_status') == 'on' ) { ?>
                <!-- Search Panel -->
                <div class="site-search" id="site-search-default">
                    <div class="site-search-close"></div>
                    <?php
                        $search_args = array(
                            'echo'          => true,
                            'aria_label'    => 'global'
                        );
                        get_search_form($search_args);
                    ?>
                </div>
            <?php }

                // Mobile Header Panel
            if ( neuros_get_prefered_option('header_status') == 'on' ) {
                echo '<!-- Mobile Menu Panel -->';
                get_template_part('templates/header/header-mobile-aside');
            }

            // Compact Menu Block
            if ( neuros_get_prefered_option('header_status') == 'on' && neuros_get_prefered_option('header_menu_style') === 'compact' && neuros_get_prefered_option('header_menu_status') == 'on' ) {
                get_template_part('templates/header/header-alter-menu');
            }

            // Side Panel
            if ( neuros_get_prefered_option('side_panel_status') == 'on' && 
                (is_active_sidebar('sidebar-side') || neuros_get_prefered_option('sidebar_logo_status') == 'on' || neuros_get_prefered_option('side_panel_socials_status') == 'on') ) { ?>
                <div class="slide-sidebar-wrapper slide-sidebar-position-left" id="side-panel-default">
                    <div class="slide-sidebar-close"><?php echo esc_html__('Close', 'neuros'); ?></div>
                    <div class="slide-sidebar">
                        <?php 
                            if ( neuros_get_prefered_option('sidebar_logo_status') == 'on' ) {
                                // Side Panel Logo
                                echo '<div class="sidebar-logo-container">' . neuros_get_sidebar_logo_output() . '</div>';
                            }
                        ?>
                        <div class="slide-sidebar-content">
                            <?php dynamic_sidebar('sidebar-side'); ?>
                        </div>
                        <?php
                            if( neuros_get_prefered_option('side_panel_socials_status') == 'on' ) {
                                echo neuros_socials_output('wrapper-socials');
                            }
                        ?>
                    </div>
                    <span class="slide-sidebar-gradient"></span>
                </div>
            <?php
            }
        }

        echo '<div class="body-container">';

            if ( neuros_get_prefered_option('body_lines_status') == 'on' ) { ?>
                <div class="body-lines">
                    <div class="body-line body-line-l1"></div>
                    <div class="body-line body-line-l2"></div>
                    <div class="body-line body-line-r1"></div>
                    <div class="body-line body-line-r2"></div>
                </div>
            <?php }

            if ( !did_action('elementor/loaded') || !function_exists('hfe_init') ) { 

                // Top Page Block
                
                if ( neuros_get_prefered_option('top_bar_status') == 'on' ||
                     neuros_get_prefered_option('header_status') == 'on' || 
                     neuros_get_prefered_option('page_title_status') == 'on' ) {
                    $top_page_wrapper_classes = 'top-page-wrapper';
                    if ( !empty(neuros_get_prefered_option('header_style')) ) {
                        $top_page_wrapper_classes .= ' header-' . esc_attr(neuros_get_prefered_option('header_style'));
                    }
                    if ( !empty(neuros_get_prefered_option('page_top_border_radius')) ) {
                        $top_page_wrapper_classes .= ' top-page-wrapper-br-' . esc_attr(neuros_get_prefered_option('page_top_border_radius'));
                    }
                    if ( neuros_get_prefered_option('page_title_status') != 'on' ) {
                        $top_page_wrapper_classes .= ' no-page-title';
                    }
                    if ( !empty(neuros_get_prefered_option('header_position')) ) {
                        $top_page_wrapper_classes .= ' header-position-' . esc_attr(neuros_get_prefered_option('header_position'));
                    }
                    echo '<div class="' . esc_attr($top_page_wrapper_classes) . '">';
                }

                if ( neuros_get_prefered_option('top_bar_status') == 'on' ||
                     neuros_get_prefered_option('header_status') == 'on' ) {
                    $header_wrapper_classes = 'header-wrapper';
                    if ( !empty(neuros_get_prefered_option('header_position')) ) {
                        $header_wrapper_classes .= ' header-position-' . esc_attr(neuros_get_prefered_option('header_position'));
                    }
                    if ( neuros_get_prefered_option('header_status') != 'on' ) {
                        $header_wrapper_classes .= ' no-header';
                    }
                    echo '<div class="' . esc_attr($header_wrapper_classes) . '">';
                }

                // Top Bar

                if ( neuros_get_prefered_option('top_bar_status') == 'on' ) {
                    get_template_part( 'templates/top-bar/top-bar' );
                }

                // Mobile Sticky Header

                if( neuros_get_prefered_option('header_status') == 'on' && neuros_get_prefered_option('sticky_header_status') == 'on' ) {
                    $mobile_sticky_header_classes = 'mobile-header sticky-header';
                    echo '<div class="' . esc_attr($mobile_sticky_header_classes) . '">';
                        get_template_part( 'templates/header/header-mobile' );
                    echo '</div>';
                }

                // Mobile Header
            
                if( neuros_get_prefered_option('header_status') == 'on' ) {
                    $mobile_classes = 'mobile-header';
                    if ( !empty(neuros_get_prefered_option('header_position')) ) {
                        $mobile_classes .= ' mobile-header-position-' . esc_attr(neuros_get_prefered_option('header_position'));
                    }
                    if ( !empty(neuros_get_prefered_option('sticky_header_status')) ) {
                        $mobile_classes .= ' sticky-header-' . esc_attr(neuros_get_prefered_option('sticky_header_status'));
                    }
                    if ( !empty(neuros_get_prefered_option('header_style')) ) {
                        $mobile_classes .= ' mobile-header-' . esc_attr(neuros_get_prefered_option('header_style'));
                    }
                    echo '<div class="' . esc_attr($mobile_classes) . '">';
                        get_template_part( 'templates/header/header-mobile' );
                    echo '</div>';
                }

                if ( neuros_get_prefered_option('header_status') == 'on' ) {
                    if(neuros_get_prefered_option('sticky_header_status') == 'on') { ?>
                        <!-- Sticky Header -->
                        <?php
                        $sticky_header_classes = 'header sticky-header';
                        if ( !empty(neuros_get_prefered_option('header_style')) ) {
                            $sticky_header_classes .= ' header-' . esc_attr(neuros_get_prefered_option('header_style'));
                        }
                        if ( !empty(neuros_get_prefered_option('header_menu_style')) ) {
                            $sticky_header_classes .= ' header-menu-style-' . esc_attr(neuros_get_prefered_option('header_menu_style'));
                        }
                        if ( neuros_get_prepared_option('sticky_header_blur', '', 'sticky_header_status') === 'on' ) {
                            $sticky_header_classes .= ' sticky-header-blur-on';
                        }
                        $header_button_border_style = neuros_get_prepared_option('header_button_border_style', 'standard_button_border_style', 'header_customize');
                        if ( !empty($header_button_border_style) ) {
                            $sticky_header_classes .= ' neuros-button-border-style-' . esc_attr($header_button_border_style);
                        }
                        $header_button_background_style = neuros_get_prepared_option('header_button_background_style', 'standard_button_background_style', 'header_customize');
                        if ( !empty($header_button_background_style) ) {
                            $sticky_header_classes .= ' neuros-button-bakground-style-' . esc_attr($header_button_background_style);
                        }
                        echo '<header class="' . esc_attr($sticky_header_classes) . '">';
                            if(neuros_get_prefered_option('header_menu_style') !== 'compact') {
                                switch (neuros_get_prefered_option('header_style')) {                            
                                    case 'type-2' :
                                        get_template_part('templates/header/header-2');
                                        break;
                                    case 'type-3' :
                                        get_template_part('templates/header/header-3');
                                        break;
                                    case 'type-4' :
                                        get_template_part('templates/header/header-4');
                                        break;
                                    default :
                                        get_template_part('templates/header/header-1');
                                        break;
                                }
                            } else {
                                get_template_part('templates/header/header-alter');
                            }
                        ?>
                        <?php echo '</header>'; 
                    } ?>
                    <!-- Header -->
                    <?php

                    $header_classes = 'header';
                    if ( !empty(neuros_get_prefered_option('header_style')) ) {
                        $header_classes .= ' header-' . esc_attr(neuros_get_prefered_option('header_style'));
                    }
                    if ( !empty(neuros_get_prefered_option('header_position')) ) {
                        $header_classes .= ' header-position-' . esc_attr(neuros_get_prefered_option('header_position'));
                    }
                    
                    $page_for_posts = get_option( 'page_for_posts' );
                    if( is_singular() || 
                        (class_exists('WooCommerce') && is_woocommerce()) ||
                        (is_home() && $page_for_posts)) {
                            if(neuros_get_post_option('header_position') == 'default' && 
                                !empty(neuros_get_theme_mod('header_transparent')) && 
                                neuros_get_theme_mod('header_position') == 'over') {
                                $header_classes .= ' header-transparent';
                            } elseif( !empty(neuros_get_post_option('header_transparent')) && neuros_get_post_option('header_position') == 'over' ) {
                                $header_classes .= ' header-transparent';
                            }
                    } else {
                        if ( !empty(neuros_get_prefered_option('header_transparent')) && neuros_get_prefered_option('header_position') == 'over' ) {
                            $header_classes .= ' header-transparent';
                        }
                    }
                    
                    if ( !empty(neuros_get_prefered_option('sticky_header_status')) ) {
                        $header_classes .= ' sticky-header-' . esc_attr(neuros_get_prefered_option('sticky_header_status'));
                    }

                    if ( !empty(neuros_get_prefered_option('header_menu_style')) ) {
                        $header_classes .= ' header-menu-style-' . esc_attr(neuros_get_prefered_option('header_menu_style'));
                    }
                    $header_button_border_style = neuros_get_prepared_option('header_button_border_style', 'standard_button_border_style', 'header_customize');
                    if ( !empty($header_button_border_style) ) {
                        $header_classes .= ' neuros-button-border-style-' . esc_attr($header_button_border_style);
                    }
                    $header_button_background_style = neuros_get_prepared_option('header_button_background_style', 'standard_button_background_style', 'header_customize');
                    if ( !empty($header_button_background_style) ) {
                        $header_classes .= ' neuros-button-bakground-style-' . esc_attr($header_button_background_style);
                    }
                    echo '<header class="' . esc_attr($header_classes) . '">';
                        if(neuros_get_prefered_option('header_menu_style') !== 'compact') {
                            switch (neuros_get_prefered_option('header_style')) {
                                case 'type-2' :
                                    get_template_part('templates/header/header-2');
                                    break;
                                case 'type-3' :
                                    get_template_part('templates/header/header-3');
                                    break;
                                case 'type-4' :
                                    get_template_part('templates/header/header-4');
                                    break;
                                default :
                                    get_template_part('templates/header/header-1');
                                    break;
                            }
                        } else {
                            get_template_part('templates/header/header-alter');
                        }
                    echo '</header>';
                }

                if ( neuros_get_prefered_option('top_bar_status') == 'on' ||
                     neuros_get_prefered_option('header_status') == 'on' ) {
                    echo '</div>';
                }

                // Page Title
                if (neuros_get_prefered_option('page_title_status') == 'on') {
                    get_template_part( 'templates/page-title/page-title' );
                }

                if ( neuros_get_prefered_option('top_bar_status') == 'on' ||
                     neuros_get_prefered_option('header_status') == 'on' || 
                     neuros_get_prefered_option('page_title_status') == 'on' ) {
                    echo '</div>';
                }
            }
    }
}
add_action('wp_body_open', 'neuros_standard_header');

// Footer Output
if ( !function_exists('neuros_standard_footer') ) {
    function neuros_standard_footer() {
        defined( 'ABSPATH' ) or die();

        if ( (!did_action('elementor/loaded') || !function_exists('hfe_init')) && !is_404() ) {
            if ( neuros_get_prefered_option('footer_status') == 'on' ) {
                $footer_classes = 'footer';
                $footer_classes .= !empty(neuros_get_prefered_option('footer_style')) ? ' footer-' . esc_attr(neuros_get_prefered_option('footer_style')) : '';
                $footer_classes .= !empty(neuros_get_prefered_option('footer_border_radius')) ? ' footer-br-' . esc_attr(neuros_get_prefered_option('footer_border_radius')) : '';
                ?>

                <!-- Footer -->
                <?php
                echo '<footer class="footer-wrapper">';
                    echo '<div class="' . esc_attr($footer_classes) . '">';
                        echo '<span class="footer-bg"></span>';
                        get_template_part('templates/footer/footer-1');
                    echo '</div>';
                echo '</footer>';
            }
        }

        if( neuros_get_prefered_option('footer_scrolltop_status') == 'on' ) {
            echo '<div class="footer-scroll-top">';
                echo '<button class="fontello icon-arrow-top" aria-label="Scroll Up"></button>';
            echo '</div>';
        }
        
        if ( !is_404() ) {
            echo '</div>';
            echo '<!-- /.body-container -->';
        }        
    }
}

add_action('wp_footer', 'neuros_standard_footer');