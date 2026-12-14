<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_field_button')):

class acfe_field_button extends acfe_field{
    
    /**
     * initialize
     */
    function initialize(){

        $this->name = 'acfe_button';
        $this->label = __('Button', 'acfe');
        $this->category = 'basic';
        $this->defaults = array(
            'button_value'  => __('Submit', 'acfe'),
            'button_type'   => 'button',
            'button_before' => '',
            'button_after'  => '',
            'button_class'  => 'acf-button button button-secondary',
            'button_id'     => '',
            'button_ajax'   => 0,
        );
        
        $this->add_action('wp_ajax_acfe/fields/button',        array($this, 'ajax_request'), 99);
        $this->add_action('wp_ajax_nopriv_acfe/fields/button', array($this, 'ajax_request'), 99);

    }
    
    
    /**
     * ajax_request
     */
    function ajax_request(){
        
        // vars
        $nonce = acf_request_arg('nonce', '');
        $key   = acf_request_arg('field_key', '');
        
        // bail early
        if(!acfe_verify_ajax($nonce, $key, true, 'acfe_button')){
            die();
        }
        
        // vars
        $field_key = acf_maybe_get_POST('field_key', '');
        $post_id = acf_maybe_get_POST('post_id', 0);
        
        // raw values, unslashed
        $acf = acf_maybe_get($_POST, 'acf', array());
        $acf = wp_unslash($acf);
        
        // get field
        $field = acf_get_field($field_key);
        
        // field not found
        if(!$field){
            die();
        }
        
        // setup meta
        // field keys only, never used as literal meta
        $acf = acfe_filter_values($acf);
        acfe_setup_meta($acf, 'acfe/button', true);
            
            // actions
            do_action("acfe/fields/button",                       $field, $post_id);
            do_action("acfe/fields/button/name={$field['name']}", $field, $post_id);
            do_action("acfe/fields/button/key={$field_key}",      $field, $post_id);
        
        // reset
        acfe_reset_meta();
        
        die();
        
    }
    
    
    /**
     * render_field_settings
     *
     * @param $field
     */
    function render_field_settings($field){
        
        // Value
        acf_render_field_setting($field, array(
            'label'         => __('Button value', 'acfe'),
            'instructions'  => __('Set a default button value', 'acfe'),
            'type'          => 'text',
            'name'          => 'button_value',
        ));
        
        // Type
        acf_render_field_setting($field, array(
            'label'         => __('Button type', 'acfe'),
            'instructions'  => __('Choose the button type', 'acfe'),
            'type'          => 'radio',
            'name'          => 'button_type',
            'layout'        => 'horizontal',
            'choices'       => array(
                'button'        => __('Button', 'acfe'),
                'submit'        => __('Input', 'acfe'),
            ),
        ));
        
        // class
        acf_render_field_setting($field, array(
            'label'         => __('Button attributes', 'acfe'),
            'instructions'  => '',
            'type'          => 'text',
            'name'          => 'button_class',
            'prepend'       => __('class', 'acf'),
        ));
        
        // id
        acf_render_field_setting($field, array(
            'label'         => '',
            'instructions'  => '',
            'type'          => 'text',
            'name'          => 'button_id',
            'prepend'       => __('id', 'acf'),
            '_append'       => 'button_class'
        ));
        
        // Before HTML
        acf_render_field_setting($field, array(
            'label'         => __('Before HTML', 'acfe'),
            'instructions'  => __('Custom HTML before the button', 'acfe'),
            'type'          => 'acfe_code_editor',
            'name'          => 'button_before',
            'rows'          => 4,
        ));
        
        // After HTML
        acf_render_field_setting($field, array(
            'label'         => __('After HTML', 'acfe'),
            'instructions'  => __('Custom HTML after the button', 'acfe'),
            'type'          => 'acfe_code_editor',
            'name'          => 'button_after',
            'rows'          => 4,
        ));
        
        // Ajax
        acf_render_field_setting($field, array(
            'label'         => __('Ajax Request', 'acfe'),
            'instructions'  => __('Trigger ajax event on click', 'acfe') . '. <a href="https://www.acf-extended.com/features/fields/button" target="_blank">' . __('See documentation', 'acfe') . '</a>',
            'name'          => 'button_ajax',
            'type'          => 'true_false',
            'ui'            => 1,
        ));
        
    }
    
    
    /**
     * render_field
     *
     * @param $field
     */
    function render_field($field){
        
        // before html
        if($field['button_before']){
            echo acf_esc_html($field['button_before']);
        }
        
        // attributes
        $attrs = array(
            'type'  => 'submit',
            'id'    => $field['button_id'],
            'class' => $field['button_class'],
            'name'  => $field['name'],
            'value' => $field['button_value'],
        );
        
        // ajax
        if($field['button_ajax']){
            $attrs['data-ajax'] = true;
            $attrs['data-nonce'] = wp_create_nonce('acf_field_' . $field['type'] . '_' . $field['key']);
        }
        
        // button
        if($field['button_type'] === 'button'){
            echo '<button ' . acf_esc_atts($attrs) . '>' . esc_attr($field['button_value']) . '</button>';
        
        // input submit
        }elseif($field['button_type'] === 'submit'){
            echo '<input ' . acf_esc_atts($attrs) . ' />';
        }
        
        // after html
        if($field['button_after']){
            echo acf_esc_html($field['button_after']);
        }
        
    }
    
    
    /**
     * translate_field
     *
     * @param $field
     *
     * @return mixed
     */
    function translate_field($field){
    
        $field['button_value'] = acf_translate($field['button_value']);
        
        return $field;
        
    }
    
}

// initialize
acf_register_field_type('acfe_field_button');

endif;