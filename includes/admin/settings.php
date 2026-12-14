<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_admin_settings')):

class acfe_admin_settings{
    
    // vars
    public $defaults = array();
    public $updated = array();
    
    /**
     * construct
     */
    function __construct(){
        
        add_action('acf/init', array($this, 'acf_pre_init'), 1);
        add_action('acf/init', array($this, 'acf_post_init'), 100);
        
    }
    
    
    /**
     * acf_pre_init
     *
     * acf/init:1
     *
     * Store the raw settings values, before the code hooked on acf/init updates them
     */
    function acf_pre_init(){
        $this->defaults = acf()->settings;
    }
    
    
    /**
     * acf_post_init
     *
     * acf/init:100
     *
     * Store the final settings values, passed thru the acf/settings/{name} filters
     */
    function acf_post_init(){
        
        // get settings
        $settings = acf()->settings;
        $settings = acfe_as_array($settings);
        
        // loop settings
        foreach($settings as $name => $value){
            $this->updated[ $name ] = acf_get_setting($name, $value);
        }
        
    }
    
}

// instantiate
acf_new_instance('acfe_admin_settings');

endif;

// register store
acf_register_store('acfe-settings-fields');


/**
 * acfe_register_settings_field
 *
 * Register a setting displayed on the Settings page
 * Settings are displayed in their registration order. Registering an existing name replaces the setting at the same position
 *
 * @param $field
 *
 * @return bool
 */
function acfe_register_settings_field($field){
    
    // validate
    $field = wp_parse_args($field, array(
        'label'         => '',
        'name'          => '',
        'type'          => 'text',  // text | true_false
        'description'   => '',
        'format'        => '',      // array: comma separated values | json: json object or array
        'category'      => '',      // acf | acfe | autosync | modules | fields
        'pro'           => false,   // only displayed with ACFE Pro
    ));
    
    // name is required
    if(empty($field['name'])){
        return false;
    }
    
    // add to store
    acf_get_store('acfe-settings-fields')->set($field['name'], $field);
    
    return true;
    
}


/**
 * acfe_get_settings_fields
 *
 * Retrieve all the registered settings
 *
 * @return array
 */
function acfe_get_settings_fields(){
    return acf_get_store('acfe-settings-fields')->get();
}


/**
 * acfe_get_settings_field
 *
 * Retrieve a registered setting by its name
 *
 * @param $name
 *
 * @return array|null
 */
function acfe_get_settings_field($name){
    return acf_get_store('acfe-settings-fields')->get($name);
}


/**
 * acfe_query_settings_fields
 *
 * Retrieve the registered settings matching the query (ie: array('category' => 'acf'))
 *
 * @param $query
 *
 * @return array
 */
function acfe_query_settings_fields($query = array()){
    return acf_get_store('acfe-settings-fields')->query($query);
}