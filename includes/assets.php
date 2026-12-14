<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_assets')):

class acfe_assets{
    
    public $data = array();
    
    /**
     * construct
     */
    function __construct(){
        
        // Hooks
        add_action('init',                              array($this, 'init'));
        add_action('admin_enqueue_scripts',             array($this, 'admin_enqueue_scripts'));
        add_action('acf/admin_enqueue_scripts',         array($this, 'acf_admin_enqueue_scripts'));
        add_action('acf/input/admin_enqueue_scripts',   array($this, 'acf_input_admin_enqueue_scripts'));
        add_action('acf/enqueue_scripts',               array($this, 'acf_enqueue_scripts'), 99);
        
    }
    
    
    /**
     * init
     */
    function init(){
        
        // vars
        $version = ACFE_VERSION;
        $min = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';
    
        // register scripts
        wp_register_script('acf-extended',              acfe_get_url("assets/js/acfe{$min}.js"),                array('acf'),                               $version);
        wp_register_script('acf-extended-input',        acfe_get_url("assets/js/acfe-input{$min}.js"),          array('acf-extended', 'acf-input'),         $version);
        wp_register_script('acf-extended-admin',        acfe_get_url("assets/js/acfe-admin{$min}.js"),          array('acf-extended'),                      $version);
        wp_register_script('acf-extended-field-group',  acfe_get_url("assets/js/acfe-field-group{$min}.js"),    array('acf-extended', 'acf-field-group'),   $version);
        wp_register_script('acf-extended-ui',           acfe_get_url("assets/js/acfe-ui{$min}.js"),             array('acf-extended'),                      $version);
    
        // register styles
        wp_register_style('acf-extended',               acfe_get_url("assets/css/acfe{$min}.css"),              array(),                                    $version);
        wp_register_style('acf-extended-input',         acfe_get_url("assets/css/acfe-input{$min}.css"),        array(),                                    $version);
        wp_register_style('acf-extended-admin',         acfe_get_url("assets/css/acfe-admin{$min}.css"),        array(),                                    $version);
        wp_register_style('acf-extended-admin-input',   acfe_get_url("assets/css/acfe-admin-input{$min}.css"),  array(),                                    $version);
        wp_register_style('acf-extended-field-group',   acfe_get_url("assets/css/acfe-field-group{$min}.css"),  array(),                                    $version);
        wp_register_style('acf-extended-ui',            acfe_get_url("assets/css/acfe-ui{$min}.css"),           array(),                                    $version);
        wp_register_style('acf-extended-ui-wp7',        acfe_get_url("assets/css/acfe-ui-wp7{$min}.css"),       array(),                                    $version);
        wp_register_style('acf-extended-ui-wp7-input',  acfe_get_url("assets/css/acfe-ui-wp7-input{$min}.css"), array('acf-input'),                         $version);
        
    }
    
    
    /**
     * admin_enqueue_scripts
     *
     * All WP admin pages
     */
    function admin_enqueue_scripts(){
    
        // admin
        wp_enqueue_style('acf-extended-admin');
        
        // disallow on acf internal pages (allow before acf 6.0)
        if(!acfe_is_internal_page('acf') || !acfe_is_acf('6.0')){
            wp_enqueue_style('acf-extended-admin-input');
        }
    
        // field groups
        if(acf_is_screen(array('edit-acf-field-group', 'acf-field-group'))){
            wp_enqueue_style('acf-extended-field-group');
        }
        
    }
    
    
    /**
     * acf_admin_enqueue_scripts
     *
     * acf/admin_enqueue_scripts
     *
     * When acf_enqueue_script('acf') is used
     */
    function acf_admin_enqueue_scripts(){
        
        // global
        wp_enqueue_style('acf-extended');
        wp_enqueue_script('acf-extended');
        
    }
    
    
    /**
     * acf_input_admin_enqueue_scripts
     *
     * acf/input/admin_enqueue_scripts
     *
     * When acf_enqueue_scripts() is used (including acf-input.js)
     */
    function acf_input_admin_enqueue_scripts(){
    
        // input
        wp_enqueue_style('acf-extended-input');
        wp_enqueue_script('acf-extended-input');
    
        // admin
        if(is_admin()){
            wp_enqueue_script('acf-extended-admin');
        }
    
        // field group
        if(acf_is_screen(array('acf-field-group'))){
            wp_enqueue_script('acf-extended-field-group');
        }
        
    }
    
    /**
     * acf_enqueue_scripts
     *
     * acf/enqueue_scripts:99
     *
     * When acf_enqueue_script('acf') is used (late)
     */
    function acf_enqueue_scripts(){
        
        // text
        $text = array(
            'Apply'                                                            => __('Apply', 'acfe'),
            'Close'                                                            => __('Close', 'acfe'),
            'Update'                                                           => __('Update', 'acfe'),
            'Read more'                                                        => __('Read more', 'acfe'),
            'Details'                                                          => __('Details', 'acfe'),
            'Debug'                                                            => __('Debug', 'acfe'),
            'Local file is different from the version in database.'            => __('Local file is different from the version in database.', 'acfe'),
            'Do you want to replace the local file with the current settings?' => __('Do you want to replace the local file with the current settings?', 'acfe'),
        );
        
        $text = apply_filters('acfe/localize_text', $text);
        
        acf_localize_text($text);
        
        // data
        $data = array(
            'version'           => ACFE_VERSION,
            'home_url'          => home_url(),
            'is_admin'          => is_admin(),
            'is_user_logged_in' => is_user_logged_in(),
        );
        
        $data = apply_filters('acfe/localize_data', $data);
        
        // set data
        $this->set_data($data);
        
    }
    
    
    /**
     * get_data
     *
     * @param $path
     * @param $default
     *
     * @return mixed
     */
    function get_data($path = null, $default = null){
        return !$path ? $this->data : acfe_get($this->data, $path, $default);
    }
    
    
    /**
     * set_data
     *
     * set_data(array('key' => 'value')) merges the array into the data
     * set_data('key.sub', 'value') sets the value at the path
     *
     * @param $path
     * @param $value
     *
     * @return void
     */
    function set_data($path = null, $value = null){
        
        // merge array
        if(is_array($path)){
            $this->data = array_merge($this->data, $path);
            
        // set value at path
        }elseif($path !== null && $path !== ''){
            acfe_set($this->data, $path, $value);
        }
        
        $this->localize();
        
    }
    
    
    /**
     * unset_data
     *
     * @param $path
     *
     * @return void
     */
    function unset_data($path = null){
        
        if($path !== null && $path !== ''){
            acfe_unset($this->data, $path);
        }
        
        $this->localize();
        
    }
    
    
    /**
     * localize
     *
     * Passes the data to acf, which prints it in the footer as acf.data.acfe
     * Called on each change, so acf always has the latest data
     *
     * @return void
     */
    function localize(){
        
        acf_localize_data(array(
            'acfe' => $this->data
        ));
        
    }
    
}

acf_new_instance('acfe_assets');

endif;


/**
 * acfe_get_localize_data
 *
 * Retrieves data from acf.data.acfe
 *
 * @param $path
 * @param $default
 *
 * @return mixed
 */
function acfe_get_localize_data($path = null, $default = null){
    return acf_get_instance('acfe_assets')->get_data($path, $default);
}


/**
 * acfe_set_localize_data
 *
 * Adds data to acf.data.acfe
 *
 * acfe_set_localize_data(array('key' => 'value'))
 * acfe_set_localize_data('key.sub', 'value')
 *
 * @param $path
 * @param $value
 *
 * @return void
 */
function acfe_set_localize_data($path = null, $value = null){
    acf_get_instance('acfe_assets')->set_data($path, $value);
}


/**
 * acfe_unset_localize_data
 *
 * Removes data from acf.data.acfe
 *
 * @param $path
 *
 * @return void
 */
function acfe_unset_localize_data($path){
    acf_get_instance('acfe_assets')->unset_data($path);
}


/**
 * acfe_localize_data
 *
 * @return void
 *
 * @deprecated
 */
function acfe_localize_data(){
    acfe_deprecated_function('acfe_localize_data()', '0.9.3', 'acfe_set_localize_data()');
    acf_get_instance('acfe_assets')->localize();
}


/**
 * acfe_append_localize_data
 *
 * @param $path
 * @param $value
 *
 * @return void
 *
 * @deprecated
 */
function acfe_append_localize_data($path = null, $value = null){
    acfe_deprecated_function('acfe_append_localize_data()', '0.9.0.5', 'acfe_set_localize_data()');
    acfe_set_localize_data($path, $value);
}