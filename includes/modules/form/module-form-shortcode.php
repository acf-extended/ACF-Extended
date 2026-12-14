<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_module_form_shortcode')):

class acfe_module_form_shortcode{

    /**
     * construct
     */
    function __construct(){
    
        // shortcode
        add_action('init',                                  array($this, 'init'));
        add_filter('mce_external_plugins',                  array($this, 'mce_plugins'));
        add_filter('mce_css',                               array($this, 'mce_css'));

        // ajax
        add_action('wp_ajax_acfe/form/shortcode',           array($this, 'ajax_shortcode'), 20);
        add_action('wp_ajax_nopriv_acfe/form/shortcode',    array($this, 'ajax_shortcode'), 20);
        
    }
    
    
    /**
     * init
     */
    function init(){
    
        add_shortcode('acfe_form', array($this, 'render_shortcode'));
        
    }
    
    
    /**
     * render_shortcode
     *
     * @param $atts
     *
     * @return false|string
     */
    function render_shortcode($atts){
        
        // attributes array
        $atts = acfe_as_array($atts);
        
        // parse int|true|false|null
        $atts = acfe_parse_types($atts);
        
        // allowed array keys
        $args = $this->get_args();
        
        // form args
        // built from allowed and custom keys only: a disallowed key can't remove an allowed value
        $form = array();
        
        // loop atts
        foreach($atts as $key => $value){
            
            // clear template tags
            $value = acfe_clear_tags($value);
            
            // allowed: add the value to its path
            if(isset($args['allowed'][ $key ])){
                acfe_set($form, $args['allowed'][ $key ], $value);
                
            // custom key: [acfe_form my_key="12"], read with {form:my_key} or $form['my_key']
            // positional atts (numeric keys) and keys a shortcode can't produce (dots, uppercase) are removed
            }elseif(!isset($args['disallowed'][ $key ]) && is_string($key) && sanitize_key($key) === $key){
                $form[ $key ] = $value;
            }
            
        }

        // escape success message
        if(!empty($form['success']['message'])){
            
            // escape
            $message = acf_esc_html($form['success']['message']);

            // refuse the message if clearing the tags again doesn't match escape
            if(acfe_clear_tags($message) !== $message){
                $message = '';
            }

            // assign
            $form['success']['message'] = $message;
            
        }
        
        // render
        ob_start();

        acfe_form_shortcode($form);
        
        return ob_get_clean();
        
    }
    
    
    /**
     * mce_plugins
     *
     * mce_external_plugins
     *
     * TinyMCE plugins
     *
     * @param $plugins
     *
     * @return mixed
     */
    function mce_plugins($plugins){

        // suffix
        $min = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

        // add script
        $plugins['acfe_form'] = acfe_get_url("assets/inc/tinymce/acfe-form{$min}.js");

        // return
        return $plugins;
        
    }


    /**
     * mce_css
     *
     * @param $css
     *
     * @return string
     */
    function mce_css($css){

        // suffix
        $min = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

        // add stylesheet
        $css .= !empty($css) ? ',' : '';
        $css .= acfe_get_url("assets/inc/tinymce/acfe-form{$min}.css");

        // return
        return $css;

    }
    
    
    /**
     * ajax_shortcode
     *
     * wp_ajax_acfe/form/shortcode
     */
    function ajax_shortcode(){
        
        // validate
        if(!acfe_verify_ajax()){
            die();
        }
        
        // vars
        $args = acf_maybe_get_POST('args', array());
        $args = acfe_as_array($args);

        // title
        $title = __('Form', 'acfe');

        // args name
        if(!empty($args['name']) && is_string($args['name'])){
            $title .= ' "' . sanitize_title($args['name']) . '"';

        // args id
        }elseif(!empty($args['id']) && is_numeric($args['id'])){
            $title .= ' #' . $args['id'];
        }

        // render
        echo '<div class="acfe-form-placeholder">' . esc_attr($title) . '</div>';
        die;
        
    }


    /**
     * get_args
     *
     * @return array
     */
    function get_args(){

        // prepare args
        $args = array(
            'ID'                    => 'ID',
            'id'                    => 'ID', // shortcode attribute names are lowercased
            'post_id'               => 'post_id',
            'uniqid'                => 'uniqid',
            'cid'                   => 'cid',
            'map'                   => 'map',

            // internal keys: never accepted from args
            'render_id'             => false,
            'label'                 => false,
            'modified'              => false,
            'local'                 => false,
            'local_file'            => false,
            '_acfe_render_args'     => false,
            '_acfe_token_issued_at' => false,
            '_valid'                => false,
            'acfe_autosync'         => false,
        );

        // get module
        $module = acfe_get_module('form');

        // get item args paths
        $paths = acfe_array_keys_dot($module->item);

        // collapse dot notation to underscore notation
        foreach($paths as $path){

            // collapse
            $key = str_replace('.', '_', $path);

            /**
             * append paths:
             *
             * $args['settings_location'] = 'settings.location';
             * $args['attributes_submit'] = 'attributes.submit';
             * $args['validation_messages'] = 'validation.messages';
             * ...
             */
            $args[ $key ] = $path;

        }

        // append deprecated args
        $args = array_merge($args, array(
            // render
            'custom_html_enabled'             => 'render',
            'custom_html'                     => 'render',
            'html_before_fields'              => 'render',
            'html_after_fields'               => 'render',

            // attributes
            'form_submit'                     => false,
            'submit_value'                    => 'attributes.submit.value',
            'html_submit_button'              => 'attributes.submit.button',
            'html_submit_spinner'             => 'attributes.submit.spinner',
            'field_el'                        => 'attributes.fields.element',
            'fields_attributes'               => 'attributes.fields',
            'fields_attributes_wrapper_class' => 'attributes.fields.wrapper_class',
            'fields_attributes_class'         => 'attributes.fields.class',
            'form'                            => 'attributes.form.element',
            'form_attributes'                 => 'attributes.form',
            'form_attributes_id'              => 'attributes.form.id',
            'form_attributes_class'           => 'attributes.form.class',

            // validation
            'hide_error'                      => 'validation.hide_error',
            'hide_unload'                     => 'validation.hide_unload',
            'hide_revalidation'               => 'validation.hide_revalidation',
            'errors_position'                 => 'validation.errors_position',
            'errors_class'                    => 'validation.errors_class',

            // success
            'updated_message'                 => 'success.message',
            'html_updated_message'            => 'success.wrapper',
            'updated_hide_form'               => 'success.hide_form',
            'return'                          => false,

            // settings
            'field_groups_rules'              => 'settings.location',
            'post_field_groups'               => false,
            'honeypot'                        => 'settings.honeypot',
            'kses'                            => 'settings.kses',
            'uploader'                        => 'settings.uploader',

            // attributes (placement)
            'label_placement'                 => 'attributes.fields.label',
            'instruction_placement'           => 'attributes.fields.instruction',
        ));

        // default allowed paths
        $allowed_args = array(
            'ID',
            'name',
            'attributes.submit.value',
            'attributes.form.class',
            'attributes.form.id',
            'success.message',
        );

        // get allowed paths
        $allowed_args = (array) apply_filters('acfe/form/shortcode/allowed_args', $allowed_args);
        $allowed_args = array_filter($allowed_args, 'is_string'); // keep string paths only

        // prepare allowed/disallowed arrays
        $allowed = array();
        $disallowed = array();

        // loop
        foreach($args as $key => $path){

            // allowed
            if(in_array($path, $allowed_args, true)){
                $allowed[ $key ] = $path;

            // disallowed
            }else{
                $disallowed[ $key ] = $path;
            }

        }

        // return
        return array(
            'allowed'    => $allowed,
            'disallowed' => $disallowed,
        );

    }
    
}

acf_new_instance('acfe_module_form_shortcode');

endif;