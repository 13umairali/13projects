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

class Neuros_Cart_Widget extends Widget_Base {

    public function get_name() {
        return 'neuros_cart';
    }

    public function get_title() {
        return esc_html__('Product Cart', 'neuros_plugin');
    }

    public function get_icon() {
        return 'eicon-cart';
    }

    public function get_categories() {
        return ['hfe-widgets'];
    }

    protected function register_controls() {

        // ----------------------------- //
        // ---------- Content ---------- //
        // ----------------------------- //
        $this->start_controls_section(
            'section_content',
            [
                'label' => esc_html__('Product Cart', 'neuros_plugin')
            ]
        );

        $this->add_responsive_control(
            'alignment',
            [
                'label'     => esc_html__('Text Alignment', 'neuros_plugin'),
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
                    '{{WRAPPER}} .mini-cart-panel' => 'text-align: {{VALUE}};',
                ]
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
            'icon_box_size',
            [
                'label'         => esc_html__('Icon Box Size', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', 'vw', 'rem'],
                'range'         => [
                    'em'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'px'            => [
                        'min' => 0,
                        'max' => 1000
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
                    '{{WRAPPER}} .mini-cart .mini-cart-trigger' => 'min-width: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};'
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
                    '{{WRAPPER}} .mini-cart .mini-cart-count:before' => 'font-size: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'icon_border_radius',
            [
                'label'         => esc_html__('Icon Border Radius', 'neuros_plugin'),
                'type'          => Controls_Manager::DIMENSIONS,
                'size_units'    => ['px', 'em', '%', 'vw', 'vh', 'rem'],
                'selectors'     => [
                    '{{WRAPPER}} .mini-cart .mini-cart-trigger' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );

        $this->start_controls_tabs('content_icon_tabs');
            // ------ Normal Tab ------ //
            $this->start_controls_tab(
                'tab_icon_normal',
                [
                    'label'     => esc_html__('Normal', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'icon_color_normal',
                    [
                        'label'     => esc_html__('Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart a.mini-cart-trigger' => 'color: {{VALUE}};'
                        ]
                    ]
                );

                $this->add_control(
                    'icon_bg_color_normal',
                    [
                        'label'     => esc_html__('Background Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart a.mini-cart-trigger' => 'background-color: {{VALUE}};'
                        ]
                    ]
                );

            $this->end_controls_tab();

            // ------ Hover Tab ------ //
            $this->start_controls_tab(
                'tab_icon_hover',
                [
                    'label'     => esc_html__('Hover', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'icon_color_hover',
                    [
                        'label'     => esc_html__('Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart:hover a.mini-cart-trigger' => 'color: {{VALUE}};'
                        ]
                    ]
                );

                $this->add_control(
                    'icon_bg_color_hover',
                    [
                        'label'     => esc_html__('Background Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart:hover a.mini-cart-trigger' => 'background-color: {{VALUE}};'
                        ]
                    ]
                );

            $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->end_controls_section();

        // ----------------------------------- //
        // ---------- Card Settings ---------- //
        // ----------------------------------- //
        $this->start_controls_section(
            'card_section_settings',
            [
                'label' => esc_html__('Card Settings', 'neuros_plugin'),
                'tab'   => Controls_Manager::TAB_STYLE
            ]
        );

        $this->add_responsive_control(
            'card_width',
            [
                'label'         => esc_html__('Card Width', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', 'vw', 'rem'],
                'range'         => [
                    'em'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'px'            => [
                        'min' => 0,
                        'max' => 1000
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
                    '{{WRAPPER}} .mini-cart .mini-cart-panel' => 'width: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_control(
            'card_background_color',
            [
                'label'     => esc_html__('Card Background Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel' => 'background-color: {{VALUE}};'
                ]
            ]
        );

        $this->add_control(
            'card_title_color',
            [
                'label'     => esc_html__('Card Background Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-title' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'card_padding',
            [
                'label'         => esc_html__('Padding', 'neuros_plugin'),
                'type'          => Controls_Manager::DIMENSIONS,
                'size_units'    => ['px', 'em', '%', 'vw', 'rem'],
                'selectors'     => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'      => 'card_border',
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel',
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'         => esc_html__('Border Radius', 'neuros_plugin'),
                'type'          => Controls_Manager::DIMENSIONS,
                'size_units'    => ['px', 'em', '%', 'vw', 'vh', 'rem'],
                'selectors'     => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'      => 'card_shadow',
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel',
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'card_title_typography',
                'label'     => esc_html__('Card Title Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel .mini-cart-title'
            ]
        );

        $this->end_controls_section();


        // ----------------------------------- //
        // ---------- Item Settings ---------- //
        // ----------------------------------- //
        $this->start_controls_section(
            'item_section_settings',
            [
                'label' => esc_html__('Item Settings', 'neuros_plugin'),
                'tab'   => Controls_Manager::TAB_STYLE
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name' => 'item_separator_color',
                'fields_options' => [
                    'background' => [
                        'label' => esc_html__( 'Separator Color', 'neuros_plugin' )
                    ]                    
                ],
                'types' => [ 'gradient' ],
                'selector' => '{{WRAPPER}} .mini-cart .mini-cart-panel .total:before'
            ]
        );

        $this->add_responsive_control(
            'item_spacing',
            [
                'label'         => esc_html__('Space Between Items', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', 'vw', 'rem', '%'],
                'range'         => [
                    'em'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'px'            => [
                        'min' => 0,
                        'max' => 1000
                    ],
                    'rem'           => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'vw'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    '%'            => [
                        'min' => 0,
                        'max' => 100
                    ]
                ],
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li:not(:first-child)' => 'margin-top: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_control(
            'item_name_heading',
            [
                'label'     => esc_html__( 'Item Name', 'neuros_plugin' ),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before'
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'item_name_typography',
                'label'     => esc_html__('Item Name Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel .woocommerce-mini-cart-item__title'
            ]
        );

        $this->start_controls_tabs('content_name_tabs');
            // ------ Normal Tab ------ //
            $this->start_controls_tab(
                'tab_item_name_normal',
                [
                    'label'     => esc_html__('Normal', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'item_name_color',
                    [
                        'label'     => esc_html__('Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li a' => 'color: {{VALUE}};'
                        ]
                    ]
                );

            $this->end_controls_tab();

            // ------ Hover Tab ------ //
            $this->start_controls_tab(
                'tab_item_name_hover',
                [
                    'label'     => esc_html__('Hover', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'item_name_color_hover',
                    [
                        'label'     => esc_html__('Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li a:hover' => 'color: {{VALUE}};'
                        ]
                    ]
                );

            $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->add_control(
            'item_count_hr',
            [
                'type' => Controls_Manager::DIVIDER,
            ]
        );

        $this->add_control(
            'item_count_heading',
            [
                'label' => esc_html__( 'Item Count', 'neuros_plugin' ),
                'type'  => Controls_Manager::HEADING
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'item_count_typography',
                'label'     => esc_html__('Item Count Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .content-woocommerce-wrapper .quantity'
            ]
        );

        $this->add_control(
            'item_count_color',
            [
                'label'     => esc_html__('Item Count Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .content-woocommerce-wrapper .quantity' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_control(
            'item_price_hr',
            [
                'type' => Controls_Manager::DIVIDER,
            ]
        );

        $this->add_control(
            'item_price_heading',
            [
                'label' => esc_html__( 'Item Price', 'neuros_plugin' ),
                'type'  => Controls_Manager::HEADING
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'item_price_typography',
                'label'     => esc_html__('Item Price Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .quantity .amount'
            ]
        );

        $this->add_control(
            'item_price_color',
            [
                'label'     => esc_html__('Item Price Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .quantity .amount' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_control(
            'item_rating_hr',
            [
                'type' => Controls_Manager::DIVIDER,
            ]
        );

        $this->add_control(
            'item_rating_heading',
            [
                'label' => esc_html__( 'Item Rating', 'neuros_plugin' ),
                'type'  => Controls_Manager::HEADING
            ]
        );

        $this->add_responsive_control(
            'item_rating_size',
            [
                'label'         => esc_html__('Icon Rating Size', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', '%', 'vw', 'rem'],
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .star-rating' => 'font-size: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_control(
            'item_rating_color',
            [
                'label'     => esc_html__('Item Rating Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .star-rating:before' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_control(
            'item_rating_active_color',
            [
                'label'     => esc_html__('Item Rating Active Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .star-rating span' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_control(
            'item_subtotal_price_hr',
            [
                'type' => Controls_Manager::DIVIDER,
            ]
        );

        $this->add_control(
            'item_subtotal_price_heading',
            [
                'label' => esc_html__( 'Subtotal Item Price', 'neuros_plugin' ),
                'type'  => Controls_Manager::HEADING
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'item_subtotal_price_typography',
                'label'     => esc_html__('Subtotal Item Price Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .subtotal'
            ]
        );

        $this->add_control(
            'item_subtotal_price_color',
            [
                'label'     => esc_html__('Subtotal Item Price Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li .subtotal' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_control(
            'item_delete_hr',
            [
                'type' => Controls_Manager::DIVIDER,
            ]
        );

        $this->add_control(
            'item_delete_heading',
            [
                'label' => esc_html__( 'Delete Button', 'neuros_plugin' ),
                'type'  => Controls_Manager::HEADING
            ]
        );

        $this->add_responsive_control(
            'item_delete_size',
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
                        'max' => 1000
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
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li a.remove_from_cart_button:before' => 'font-size: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->start_controls_tabs('content_delete_tabs');
            // ------ Normal Tab ------ //
            $this->start_controls_tab(
                'tab_delete_normal',
                [
                    'label'     => esc_html__('Normal', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'icon_delete_normal',
                    [
                        'label'     => esc_html__('Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li a.remove_from_cart_button' => 'color: {{VALUE}};'
                        ]
                    ]
                );

            $this->end_controls_tab();

            // ------ Hover Tab ------ //
            $this->start_controls_tab(
                'tab_delete_hover',
                [
                    'label'     => esc_html__('Hover', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'icon_delete_hover',
                    [
                        'label'     => esc_html__('Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart .mini-cart-panel .cart_list li a.remove_from_cart_button:hover' => 'color: {{VALUE}};'
                        ]
                    ]
                );

            $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->end_controls_section();


        // ----------------------------------- //
        // -------- Subtotal Settings -------- //
        // ----------------------------------- //
        $this->start_controls_section(
            'subtotal_section_settings',
            [
                'label' => esc_html__('Subtotal Settings', 'neuros_plugin'),
                'tab'   => Controls_Manager::TAB_STYLE
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'subtotal_title_typography',
                'label'     => esc_html__('Label Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel .total strong'
            ]
        );

        $this->add_control(
            'subtotal_title_color',
            [
                'label'     => esc_html__('Label Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .total strong' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'subtotal_price_typography',
                'label'     => esc_html__('Price Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .mini-cart .mini-cart-panel .total .amount',
                'separator' => 'before'
            ]
        );

        $this->add_control(
            'subtotal_price_color',
            [
                'label'     => esc_html__('Price Color', 'neuros_plugin'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .total .amount' => 'color: {{VALUE}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'subtotal_spacing',
            [
                'label'         => esc_html__('Space Before Subtotal', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', 'vw', 'rem', '%'],
                'range'         => [
                    'em'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'px'            => [
                        'min' => 0,
                        'max' => 1000
                    ],
                    'rem'           => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'vw'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    '%'            => [
                        'min' => 0,
                        'max' => 100
                    ]
                ],
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .total' => 'margin-top: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->end_controls_section();

        // ------------------------------------- //
        // ---------- Button Settings ---------- //
        // ------------------------------------- //
        $this->start_controls_section(
            'button_section_settings',
            [
                'label' => esc_html__('Button Settings', 'neuros_plugin'),
                'tab'   => Controls_Manager::TAB_STYLE
            ]
        );

        $this->add_responsive_control(
            'button_spacing',
            [
                'label'         => esc_html__('Space Before Buttons', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', 'vw', 'rem', '%'],
                'range'         => [
                    'em'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'px'            => [
                        'min' => 0,
                        'max' => 1000
                    ],
                    'rem'           => [
                        'min' => 0,
                        'max' => 100
                    ],
                    'vw'            => [
                        'min' => 0,
                        'max' => 100
                    ],
                    '%'            => [
                        'min' => 0,
                        'max' => 100
                    ]
                ],
                'selectors' => [
                    '{{WRAPPER}} .mini-cart .mini-cart-panel .woocommerce-mini-cart-buttons' => 'padding-top: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'button_border_radius',
            [
                'label'         => esc_html__('Button Radius', 'neuros_plugin'),
                'type'          => Controls_Manager::DIMENSIONS,
                'size_units'    => ['px', 'em', '%', 'vw', 'vh', 'rem'],
                'selectors'     => [
                    '{{WRAPPER}} .woocommerce-mini-cart-buttons a.button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'
                ]
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'button_typography',
                'label'     => esc_html__('Button Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .woocommerce-mini-cart-buttons a.button'
            ]
        );

        $this->add_control(
            'cart_button_border_style',
            [
                'label' => esc_html__( 'Cart Button Border Style', 'neuros_plugin' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'gradient',
                'options' => [
                    'gradient' => esc_html__( 'Gradient', 'neuros_plugin' ),
                    'solid' => esc_html__( 'Solid', 'neuros_plugin' ),
                ],
                'prefix_class' => 'neuros-button-border-style-',
            ]
        );

        $this->add_control(
            'cart_button_background_style',
            [
                'label' => esc_html__( 'Cart Button Background Style', 'neuros_plugin' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'solid',
                'options' => [
                    'gradient' => esc_html__( 'Gradient', 'neuros_plugin' ),
                    'solid' => esc_html__( 'Solid', 'neuros_plugin' ),
                ],
                'prefix_class' => 'neuros-button-bakground-style-',
            ]
        );

        $this->start_controls_tabs('button_settings_tabs');
            // ------ Normal Tab ------ //
            $this->start_controls_tab(
                'tab_button_normal',
                [
                    'label' => esc_html__('Normal', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'cart_button_color',
                    [
                        'label'     => esc_html__('Card Button Text Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout)' => 'color: {{VALUE}};'
                        ]
                    ]
                );

                $this->add_control(
                    'checkout_button_color',
                    [
                        'label'     => esc_html__('Checkout Button Text Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button.checkout' => 'color: {{VALUE}};'
                        ]
                    ]
                );

                $this->add_control(
                    'checkout_background_color',
                    [
                        'label'     => esc_html__('Checkout Background Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button.checkout' => 'background-color: {{VALUE}};'
                        ]
                    ]
                );

                $this->add_control(
                    'cart_button_border_color',
                    [
                        'label'     => esc_html__('Cart Button Border Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout)' => 'border-color: {{VALUE}};'
                        ],
                        'condition' => [
                            'cart_button_border_style' => 'solid'
                        ]
                    ]
                );

                $this->add_group_control(
                    Group_Control_Background::get_type(),
                    [
                        'name' => 'cart_button_border_color_gradient',
                        'fields_options' => [
                            'background' => [
                                'label' => esc_html__( 'Cart Button Border Color Gradient', 'neuros_plugin' )
                            ]                    
                        ],
                        'types' => [ 'gradient' ],
                        'selector' => '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout):after',
                        'condition' => [
                            'cart_button_border_style' => 'gradient'
                        ]
                    ]
                );

                $this->add_control(
                    'cart_button_background_color',
                    [
                        'label'     => esc_html__('Cart Button Background Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout)' => 'background-color: {{VALUE}};',
                        ],
                        'condition' => [
                            'cart_button_background_style' => 'solid'
                        ]
                    ]
                );

                $this->add_group_control(
                    Group_Control_Background::get_type(),
                    [
                        'name' => 'cart_button_bg_color_gradient',
                        'fields_options' => [
                            'background' => [
                                'label' => esc_html__( 'Cart Button Background Color Gradient', 'neuros_plugin' )
                            ]                    
                        ],
                        'types' => [ 'gradient' ],
                        'selector' => '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout) .button-inner:before',
                        'condition' => [
                            'cart_button_background_style' => 'gradient'
                        ]
                    ]
                );

                $this->add_group_control(
                    Group_Control_Box_Shadow::get_type(),
                    [
                        'name' => 'cart_button_box_shadow',
                        'selector' => '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout)'
                    ]
                );

            $this->end_controls_tab();

            // ------ Hover Tab ------ //
            $this->start_controls_tab(
                'tab_button_hover',
                [
                    'label' => esc_html__('Hover', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'cart_button_hover',
                    [
                        'label'     => esc_html__('Card Button Text Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout):hover' => 'color: {{VALUE}};'
                        ]
                    ]
                );

                $this->add_control(
                    'checkout_button_hover',
                    [
                        'label'     => esc_html__('Checkout Button Text Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button.checkout:hover' => 'color: {{VALUE}};'
                        ]
                    ]
                );

                $this->add_control(
                    'checkout_background_hover',
                    [
                        'label'     => esc_html__('Checkout Background Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button.checkout:hover' => 'background-color: {{VALUE}};'
                        ]
                    ]
                );

                $this->add_control(
                    'cart_button_border_hover',
                    [
                        'label'     => esc_html__('Cart Button Border Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout):hover' => 'border-color: {{VALUE}};'
                        ],
                        'condition' => [
                            'cart_button_border_style' => 'solid'
                        ]
                    ]
                );

                $this->add_group_control(
                    Group_Control_Background::get_type(),
                    [
                        'name' => 'cart_button_border_color_gradient_hover',
                        'fields_options' => [
                            'background' => [
                                'label' => esc_html__( 'Cart Button Border Color Gradient', 'neuros_plugin' )
                            ]                    
                        ],
                        'types' => [ 'gradient' ],
                        'selector' => '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout):hover:after',
                        'condition' => [
                            'cart_button_border_style' => 'gradient'
                        ]
                    ]
                );

                $this->add_control(
                    'cart_button_background_hover',
                    [
                        'label'     => esc_html__('Cart Button Background Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout):hover' => 'background-color: {{VALUE}};',
                        ],
                        'condition' => [
                            'cart_button_background_style' => 'solid'
                        ]
                    ]
                );

                $this->add_group_control(
                    Group_Control_Background::get_type(),
                    [
                        'name' => 'cart_button_bg_color_gradient_hover',
                        'fields_options' => [
                            'background' => [
                                'label' => esc_html__( 'Cart Button Background Color Gradient', 'neuros_plugin' )
                            ]                    
                        ],
                        'types' => [ 'gradient' ],
                        'selector' => '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout) .button-inner:after',
                        'condition' => [
                            'cart_button_background_style' => 'gradient'
                        ]
                    ]
                );

                $this->add_group_control(
                    Group_Control_Box_Shadow::get_type(),
                    [
                        'name' => 'cart_button_box_shadow_hover',
                        'selector' => '{{WRAPPER}} .mini-cart-panel .woocommerce-mini-cart-buttons a.button:not(.checkout):hover'
                    ]
                );

            $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->end_controls_section();
    }

    protected function render() {

        // ------------------------------------ //
        // ---------- Widget Content ---------- //
        // ------------------------------------ //
        ?>
            <div class="mini-cart">
                <a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="mini-cart-trigger">
                    <i class="mini-cart-count">
                    <?php
                        if ( WC()->cart && WC()->cart->cart_contents_count > 0 ) {
                            echo '<span>' . WC()->cart->cart_contents_count . '</span>';
                        }
                    ?>
                    </i>
                </a>
                <div class="mini-cart-panel woocommerce">
                	<h4 class="mini-cart-title"><?php echo esc_html__('Cart Items', 'neuros_plugin'); ?></h4>
                    <?php 
	                    if ( WC()->cart ) {
	                    	woocommerce_mini_cart();
	                    }
                     ?>
                </div>
            </div>
        <?php
    }

    protected function content_template() {}

    public function render_plain_content() {}
}
