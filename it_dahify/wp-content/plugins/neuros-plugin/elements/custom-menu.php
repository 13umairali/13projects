<?php
/*
 * Created by Artureanec
*/

namespace Neuros\Widgets;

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

class Neuros_Custom_Menu_Widget extends Widget_Base {

    public function get_name() {
        return 'neuros_custom_menu';
    }

    public function get_title() {
        return esc_html__('Custom Menu', 'neuros_plugin');
    }

    public function get_icon() {
        return 'eicon-nav-menu';
    }

    public function get_categories() {
        return ['neuros_widgets'];
    }

    protected function register_controls() {

        // ----------------------------- //
        // ---------- Content ---------- //
        // ----------------------------- //
        $this->start_controls_section(
            'section_content',
            [
                'label' => esc_html__('Custom Menu', 'neuros_plugin')
            ]
        );

        $this->add_control(
            'menu_style',
            [
                'label'     => esc_html__('Menu Style', 'neuros_plugin'),
                'type'      => Controls_Manager::SELECT,
                'default'   => '',
                'options'   => [
                    ''      => esc_html__('Default', 'neuros_plugin'),
                    'inline'  => esc_html__('Inline', 'neuros_plugin'),
                ],
                'prefix_class' => 'neuros-menu-style-'
            ]
        );

        $this->add_responsive_control(
            'columns_number',
            [
                'label'     => esc_html__('Columns Number', 'neuros_plugin'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px'        => [
                        'min'       => 0,
                        'max'       => 3
                    ]
                ],
                'default'   => [
                    'unit'      => 'px',
                    'size'      => 1
                ],
                'selectors' => [
                    '{{WRAPPER}} ul' => '-webkit-column-count: {{SIZE}}; column-count: {{SIZE}};',
                ],
                'condition' => [    
                    'menu_style!' => 'inline'
                ]
            ]
        );

        $this->add_responsive_control(
            'column_gap',
            [
                'label'     => esc_html__('Column Gap', 'neuros_plugin'),
                'type'      => Controls_Manager::SLIDER,
                'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                'range'     => [
                    'px'        => [
                        'min'       => 0,
                        'max'       => 200
                    ]
                ],
                'default'   => [
                    'unit'      => 'px',
                    'size'      => 30
                ],
                'selectors' => [
                    '{{WRAPPER}} ul' => '-webkit-column-gap: {{SIZE}}{{UNIT}}; column-gap: {{SIZE}}{{UNIT}};',
                ],
                'condition' => [
                	'menu_style!' => 'inline',
                    'columns_number!' => 1
                ]
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'text',
            [
                'label'         => esc_html__('Link Text', 'neuros_plugin'),
                'type'          => Controls_Manager::TEXT,
                'placeholder'   => esc_html__('Enter Link Text', 'neuros_plugin')
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'         => esc_html__( 'Link', 'neuros_plugin' ),
                'type'          => Controls_Manager::URL,
                'placeholder'   => esc_url( 'https://your-link.com' ),
                'default'       => [
                    'url'           => ''
                ]
            ]
        );

        $this->add_control(
            'items',
            [
                'label'         => esc_html__('Menu Items', 'neuros_plugin'),
                'type'          => Controls_Manager::REPEATER,
                'fields'        => $repeater->get_controls(),
                'title_field'   => '{{{text}}}',
                'prevent_empty' => false,
                'default'       => [
                    [
                        'text'      => ''
                    ]
                ]
            ]
        );

        $this->add_responsive_control(
            'menu_align',
            [
                'label'     => esc_html__('Alignment', 'neuros_plugin'),
                'type'      => Controls_Manager::CHOOSE,
                'options'   => [
                    'left'          => [
                        'title'         => esc_html__('Left', 'neuros_plugin'),
                        'icon'          => 'eicon-text-align-left',
                    ],
                    'center'        => [
                        'title'         => esc_html__('Center', 'neuros_plugin'),
                        'icon'          => 'eicon-text-align-center',
                    ],
                    'right'         => [
                        'title'         => esc_html__('Right', 'neuros_plugin'),
                        'icon'          => 'eicon-text-align-right',
                    ]
                ],
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}}'   => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        // ----------------------------------- //
        // ---------- Items Settings ---------- //
        // ----------------------------------- //
        $this->start_controls_section(
            'section_items_settings',
            [
                'label' => esc_html__('Menu Items Settings', 'neuros_plugin'),
                'tab'   => Controls_Manager::TAB_STYLE
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'items_typography',
                'label'     => esc_html__('Labels Typography', 'neuros_plugin'),
                'selector'  => '{{WRAPPER}} .neuros-custom-menu-widget li'
            ]
        );

        $this->start_controls_tabs('controls_settings_tabs');

            // ------------------------ //
            // ------ Normal Tab ------ //
            // ------------------------ //
            $this->start_controls_tab(
                'tab_control_normal',
                [
                    'label' => esc_html__('Normal', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'labels_color',
                    [
                        'label'     => esc_html__('Link Text Color', 'neuros_plugin'),
                        'type'      => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .neuros-custom-menu-widget li a:not(:hover)' => 'color: {{VALUE}};'
                        ]
                    ]
                );

            $this->end_controls_tab();

            // ----------------------- //
            // ------ Hover Tab ------ //
            // ----------------------- //
            $this->start_controls_tab(
                'tab_control_hover',
                [
                    'label' => esc_html__('Hover', 'neuros_plugin')
                ]
            );

                $this->add_control(
                    'labels_color_hover',
                    [
                        'label' => esc_html__('Link Text Color', 'neuros_plugin'),
                        'type' => Controls_Manager::COLOR,
                        'selectors' => [
                            '{{WRAPPER}} .neuros-custom-menu-widget li a:hover' => 'color: {{VALUE}};'
                        ]
                    ]
                );

            $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_responsive_control(
            'items_margin',
            [
                'label'         => esc_html__('Space Between Items', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', '%'],
                'selectors'     => [
                    '{{WRAPPER}}:not(.neuros-menu-style-inline) .neuros-custom-menu-widget li:not(:first-child)' => 'margin-top: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}}.neuros-menu-style-inline .neuros-custom-menu-widget' => 'gap: {{SIZE}}{{UNIT}};'
                ]
            ]
        );

        $this->add_responsive_control(
            'items_vert_margin',
            [
                'label'         => esc_html__('Vertical Space Between Items', 'neuros_plugin'),
                'type'          => Controls_Manager::SLIDER,
                'size_units'    => ['px', 'em', '%'],
                'selectors'     => [
                    '{{WRAPPER}}.neuros-menu-style-inline .neuros-custom-menu-widget' => 'row-gap: {{SIZE}}{{UNIT}};'
                ],
                'condition' => [
                    'menu_style' => 'inline'
                ]
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings   = $this->get_settings();
        $items      = $settings['items'];

        // ------------------------------------ //
        // ---------- Widget Content ---------- //
        // ------------------------------------ //
        ?>

        <ul class="neuros-custom-menu-widget">
            <?php
                foreach ($items as $item) {
                    $this->remove_render_attribute( 'link' );
                    if ( empty( $item['link']['url'] ) ) {
                        $item['link']['url'] = '#';
                    }
                    $this->add_link_attributes( 'link', $item['link'] );
                    if ( !empty($item['text']) ) {
                        echo '<li><a ' . $this->get_render_attribute_string('link') . '>' . esc_html($item['text']) . '</a></li>';
                    }
                }
            ?>
        </ul>

        <?php
    }

    protected function content_template() {}

    public function render_plain_content() {}
}