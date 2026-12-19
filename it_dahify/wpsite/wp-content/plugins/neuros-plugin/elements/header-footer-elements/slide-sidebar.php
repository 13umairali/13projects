<?php
/*
 * Created by Artureanec
*/

namespace HFE\WidgetsManager\Widgets;

use Elementor\Group_Control_Image_Size;
use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Scheme_Color;
use Elementor\Scheme_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\REPEATER;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class Neuros_Slide_Sidebar_Widget extends Widget_Base {

    public function get_name() {
        return 'neuros_slide_sidebar';
    }

    public function get_title() {
        return esc_html__('Slide Sidebar Trigger', 'neuros_plugin');
    }

    public function get_icon() {
        return 'eicon-sidebar';
    }

    public function get_categories() {
        return ['hfe-widgets'];
    }

    public function get_script_depends() {
        return ['elementor_widgets'];
    }

    public function is_reload_preview_required() {
        return true;
    }

    protected function register_controls() {

        // ----------------------------- //
        // ---------- Content ---------- //
        // ----------------------------- //
        $this->start_controls_section(
            'section_content',
            [
                'label' => esc_html__('Slide Sidebar Trigger', 'neuros_plugin')
            ]
        );

        $this->add_control(
            'sidebar',
            [
                'label'         => esc_html__('Select Sidebar', 'neuros_plugin'),
                'type'          => Controls_Manager::SELECT,
                'default'       => 'sidebar-side',
                'options'       => neuros_get_all_sidebar_list()
            ]
        );

        $this->add_responsive_control(
            'alignment',
            [
                'label'     => esc_html__('Alignment', 'neuros_plugin'),
                'type'      => Controls_Manager::CHOOSE,
                'options'   => [
                    'left'      => [
                        'title'     => esc_html__('Left', 'neuros_plugin'),
                        'icon'      => 'eicon-text-align-left',
                    ],
                    'center'    => [
                        'title'     => esc_html__('Center', 'neuros_plugin'),
                        'icon'      => 'eicon-text-align-center',
                    ],
                    'right'     => [
                        'title'     => esc_html__('Right', 'neuros_plugin'),
                        'icon'      => 'eicon-text-align-right',
                    ]
                ],
                'selectors' => [
                    '{{WRAPPER}} .neuros-slide-sidebar-widget' => 'text-align: {{VALUE}};',
                ]
            ]
        );

        $this->add_control(
            'sidebar_logo_status',
            [
                'label'         => esc_html__('Sidebar Logo', 'neuros_plugin'),
                'type'          => Controls_Manager::SWITCHER,
                'label_off'     => esc_html__('Hide', 'neuros_plugin'),
                'label_on'      => esc_html__('Show', 'neuros_plugin'),
                'return_value'  => 'yes',
                'default'       => 'yes',
                'description'   => esc_html__('After changing this setting you need to Update changes to page via \'Apply\' button', 'neuros_plugin')
            ]
        );

        $this->add_control(
            'sidebar_logo',
            [
                'label'     => esc_html__('Sidebar Logo Image', 'neuros_plugin'),
                'type'      => Controls_Manager::MEDIA,
                'default'   => [
                    'url'           => neuros_get_theme_mod('sidebar_logo_image'),
                ],
                'condition' => [
                	'sidebar_logo_status' => 'yes'
                ]
            ]
        );

        $this->add_group_control(
            Group_Control_Image_Size::get_type(),
            [
                'name'      => 'sidebar_logo_size',
                'default'   => 'full',
                'condition' => [
                	'sidebar_logo_status' => 'yes'
                ]
            ]
        );

        $this->add_control(
            'sidebar_socials_status',
            [
                'label'         => esc_html__('Sidebar Socials', 'neuros_plugin'),
                'type'          => Controls_Manager::SWITCHER,
                'label_off'     => esc_html__('Hide', 'neuros_plugin'),
                'label_on'      => esc_html__('Show', 'neuros_plugin'),
                'return_value'  => 'yes',
                'default'       => 'yes',
                'description'   => esc_html__('After changing this setting you need to Update changes to page via \'Apply\' button', 'neuros_plugin')
            ]
        );

        $this->end_controls_section();

        // ----------------------------------- //
        // ---------- Icon Settings ---------- //
        // ----------------------------------- //
        $this->start_controls_section(
            'icon_section_settings',
            [
                'label' => esc_html__('Icon Settings', 'neuros_plugin'),
                'tab'   => Controls_Manager::TAB_STYLE
            ]
        );

        $this->add_responsive_control(
            'button_width',
            [
                'label'         => esc_html__('Button Width', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', '%', 'vw', 'rem'],
                'range'         => [
                    'px'            => [
                        'min' => 0,
                        'max' => 300
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .dropdown-trigger .dropdown-trigger-item' => 'width: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'button_height',
            [
                'label'         => esc_html__('Button Height', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', '%', 'vw', 'rem'],
                'range'         => [
                    'px'            => [
                        'min' => 0,
                        'max' => 300
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .dropdown-trigger .dropdown-trigger-item' => 'height: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'icon_size',
            [
                'label'         => esc_html__('Icon Size', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', '%', 'vw', 'rem'],
                'range'         => [
                    '%'             => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'em'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'px'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'rem'           => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'vw'            => [
                        'min' => 0,
                        'max' => 100
                    ]
                ],
                'selectors' => [
                    '{{WRAPPER}} .dropdown-trigger .dropdown-trigger-item' => 'font-size: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_control(
            'icon_color',
            [
                'label'     => esc_html__('Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dropdown-trigger .dropdown-trigger-item' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->end_controls_section();


        // ----------------------------------- //
        // ---------- Card Settings ---------- //
        // ----------------------------------- //
        $this->start_controls_section(
            'sidebar_card_section_settings',
            [
                'label' => esc_html__('Sidebar Settings', 'neuros_plugin'),
                'tab'   => Controls_Manager::TAB_STYLE
            ]
        );

        $this->add_responsive_control(
			'sidebar_logo_width',
			[
				'label' => esc_html__( 'Sidebar Logo Width', 'elementor' ),
				'type' => Controls_Manager::SLIDER,
				'default' => [
					'unit' => 'px'
				],
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'range' => [
					'%' => [
						'min' => 1,
						'max' => 100,
					],
					'px' => [
						'min' => 1,
						'max' => 1000,
					],
					'vw' => [
						'min' => 1,
						'max' => 100,
					],
				],
				'selectors' => [
					'#side-panel-{{ID}} .sidebar-logo-container img' => 'width: {{SIZE}}{{UNIT}};',
				],
			]
		);

        $this->add_control(
            'close_text',
            [
                'label'     => esc_html__('Close Button Text', 'neuros_plugin'),
                'type'      => Controls_Manager::TEXT,
                'default'   => esc_html__('Close', 'neuros_plugin'),
                'description'   => esc_html__('After changing this setting you need to Update changes to page via \'Apply\' button', 'neuros_plugin')
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'close_text_typography',
                'label'     => esc_html__('Close Button Typography', 'neuros_plugin'),
                'exclude'    => ['line_height'],
                'selector'  => '#side-panel-{{ID}} .slide-sidebar-close'
            ]
        );

        $this->add_control(
            'close_text_text_color',
            [
                'label'     => esc_html__('Close Button Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '#side-panel-{{ID}} .slide-sidebar-close' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'      => 'sidebar_close_background',
                'fields_options' => [
                    'background' => [
                        'label' => esc_html__( 'Slide Panel Close Background', 'neuros_plugin' )
                    ]                    
                ],
                'types'     => [ 'classic', 'gradient' ],
                'selector'  => '#side-panel-{{ID}}:before',
            ]
        );

        $this->add_control(
            'sidebar_close_background_bg_title',
            [
                'label'     => esc_html__('Slide Panel Background', 'neuros_plugin'),
                'type'      => Controls_Manager::HEADING,
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'      => 'sidebar_panel_background',
                'fields_options' => [
                    'background' => [
                        'label' => esc_html__( 'Slide Panel Background', 'neuros_plugin' )
                    ]                    
                ],
                'types'     => [ 'classic', 'gradient' ],
                'selector'  => '#side-panel-{{ID}}',
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'      => 'sidebar_gradient_background',
                'fields_options' => [
                    'background' => [
                        'label' => esc_html__( 'Slide Panel Gradient', 'neuros_plugin' )
                    ]                    
                ],
                'types'     => [ 'gradient' ],
                'selector'  => '#side-panel-{{ID}} .slide-sidebar-gradient:after',
            ]
        );

        $this->add_responsive_control(
            'sidebar_card_margin',
            [
                'label'         => esc_html__('Sidebar Margin', 'neuros_plugin'),
                'type'          => Controls_Manager::DIMENSIONS,
                'size_units'    => ['px', '%', 'em', 'rem', 'vw'],
                'selectors'     => [
                    '#side-panel-{{ID}}' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ],
                'separator'     => 'before'
            ]
        );

        $this->add_responsive_control(
            'sidebar_card_padding',
            [
                'label'         => esc_html__('Sidebar Padding', 'neuros_plugin'),
                'type'          => Controls_Manager::DIMENSIONS,
                'size_units'    => ['px', '%', 'em', 'rem', 'vw'],
                'selectors'     => [
                    '#side-panel-{{ID}} .slide-sidebar' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'sidebar_border_radius',
            [
                'label'         => esc_html__('Border Radius', 'neuros_plugin'),
                'type'          => Controls_Manager::DIMENSIONS,
                'size_units'    => ['px', 'em', '%', 'vw', 'vh', 'rem'],
                'selectors'     => [
                    '#side-panel-{{ID}}' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    '#side-panel-{{ID}} .slide-sidebar-gradient' => 'border-radius: 0 0 {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ]
            ]
        );        

        $this->end_controls_section();
    }

    protected function render() {
        $settings   = $this->get_settings();

        $widget_id  = $this->get_id();
        $sidebar    = !empty($settings['sidebar']) ? $settings['sidebar'] : 'sidebar-side';
        $close_text = $settings['close_text'];
        $sidebar_logo_status = $settings['sidebar_logo_status'];
        $sidebar_socials_status = $settings['sidebar_socials_status'];

        // ------------------------------------ //
        // ---------- Widget Content ---------- //
        // ------------------------------------ //
        echo '<div class="neuros-slide-sidebar-widget">';
            echo '<div class="dropdown-trigger" data-id="' . esc_attr($widget_id) . '">';
                echo '<div class="dropdown-trigger-item"></div>';
            echo '</div>';
        echo '</div>';

        if ( $sidebar_logo_status === 'yes' || $sidebar_socials_status === 'yes' || is_active_sidebar(esc_attr($sidebar)) ) {
            $slide_sidebar_classes = 'slide-sidebar-wrapper slide-sidebar-position-left';

            echo '<div class="' . esc_attr($slide_sidebar_classes) . '" id="side-panel-' . esc_attr($widget_id) . '">';
                echo '<div class="slide-sidebar-close">' . esc_html($close_text) . '</div>';
                echo '<div class="slide-sidebar">';
                    if( $sidebar_logo_status === 'yes' ) {
                        echo '<div class="sidebar-logo-container">';
                         	if( empty($settings['sidebar_logo']['id']) && !empty($settings['sidebar_logo']['url']) ) {
                        		echo neuros_get_sidebar_logo_output();
                        	} else {
                        		echo '<a class="logo-link" href="' . esc_url(home_url('/')) . '">';
	                        		echo Group_Control_Image_Size::get_attachment_image_html( $settings, 'sidebar_logo_size', 'sidebar_logo' );
	                        	echo '</a>';
                        	}                        	
                        echo '</div>';
                    }                    
                    echo '<div class="slide-sidebar-content">';
                        dynamic_sidebar(esc_attr($sidebar));
                    echo '</div>';
                    if( $sidebar_socials_status === 'yes' ) {
                        echo neuros_socials_output('wrapper-socials');
                    }                    
                echo '</div>';
                echo '<span class="slide-sidebar-gradient"></span>';
            echo '</div>';
        }

    }

    protected function content_template() {}

    public function render_plain_content() {}    
}