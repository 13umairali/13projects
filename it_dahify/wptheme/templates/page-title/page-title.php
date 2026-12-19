<?php
    defined( 'ABSPATH' ) or die();

/**
 * Partial template file for displaying & configuring the Page Title area in the default header.
 *
 * Displays a block with a background and decorative elements. Can display the page
 * or post name, breadcrumbs, and vertical additional text.
 *
 * @package WordPress
 * @subpackage Neuros
 * @author Artureanec
 * @since Neuros 1.0
 * @version 1.0
 */
?>

<!-- Page Title -->
<div class="page-title-container">
    <div class="page-title-bg"></div>
    <div class="page-title-row">
        <div class="page-title-wrapper">
            <div class="page-title-box">                
                <?php
                    if ( neuros_get_prefered_option('page_title_heading_customize') == 'on' && neuros_get_prepared_option('page_title_heading_icon_status', '', 'page_title_heading_customize') == 'on') {
                        echo neuros_get_page_title_image_output();
                    }
                ?>
                <h1 class="page-title"><?php echo wp_kses(neuros_get_page_title(), 'post'); ?></h1>
            </div>            
        </div>
    </div>
    <?php
        if ( !empty(neuros_get_prefered_option('page_title_additional_text')) ) {
            echo '<div class="page-title-additional">' . esc_html(neuros_get_prefered_option('page_title_additional_text')) . '</div>';
        }
        if ( neuros_get_prefered_option('page_title_breadcrumbs_status') == 'on' ) {
            echo '<div class="breadcrumbs-wrapper">';
                neuros_breadcrumbs();
            echo '</div>';
        }
    ?>
</div>