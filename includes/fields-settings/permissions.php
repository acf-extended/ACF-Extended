<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_permissions')):

class acfe_permissions{
    
    /**
     * construct
     */
    function __construct(){
        
        // hook name
        $render_field_settings = acfe_is_acf('6.0') ? 'render_field_validation_settings' : 'render_field_settings';
        
        // loop field types
        foreach(acf_get_field_types() as $field_type){
            if(!empty($field_type->name)){
                add_action("acf/{$render_field_settings}/type={$field_type->name}", array($this, 'render_field_settings'));
            }
        }
        
        add_filter('acf/clone_field',   array($this, 'clone_field'), 10, 2);
        add_filter('acf/prepare_field', array($this, 'prepare_field'));
        
    }
    
    
    /**
     * render_field_settings
     *
     * @param $field
     *
     * @return void
     */
    function render_field_settings($field){
        
        $field_type = acf_get_field_type($field['type']);
        
        if(
            acf_is_filter_enabled('acfe/field_group/advanced')
            || acfe_get($field, 'acfe_permissions')
            || ($field_type && !empty($field_type->defaults['acfe_permissions']))
        ){
            
            // render permissions setting
            acf_render_field_setting($field, array(
                'label'         => __('Permissions', 'acfe'),
                'name'          => 'acfe_permissions',
                'key'           => 'acfe_permissions',
                'instructions'  => __('Restrict user roles that are allowed to view and edit this field', 'acfe'),
                'type'          => 'checkbox',
                'required'      => false,
                'default_value' => false,
                'choices'       => acfe_get_roles(),
                'layout'        => 'horizontal',
            ));
            
        }
        
    }
    
    
    /**
     * clone_field
     *
     * Collect the permissions of every clone the field is cloned through (nested clones included)
     *
     * @param $field
     * @param $clone_field
     *
     * @return mixed
     */
    function clone_field($field, $clone_field){
        
        // clone field has permissions
        if(!empty($clone_field['acfe_permissions'])){
            $field['_acfe_clone_permissions'][] = $clone_field['acfe_permissions'];
        }
        
        // return
        return $field;
        
    }
    
    
    /**
     * prepare_field
     *
     * @param $field
     *
     * @return false|mixed
     */
    function prepare_field($field){
        
        // field permissions
        if(!empty($field['acfe_permissions']) && !acfe_has_current_user_role($field['acfe_permissions'])){
            return false;
        }
        
        // clone fields permissions
        $clone_permissions = acfe_get($field, '_acfe_clone_permissions', array());
        
        // outermost clone field: read it again, its permissions may be added by a later acf/load_field filter
        // or the clone may have been loaded before the clone_field filter was added
        if(!empty($field['_clone']) && acf_is_field_key($field['_clone'])){
            
            $clone_field = acf_get_field($field['_clone']);
            
            // clone field has permissions
            if(!empty($clone_field['acfe_permissions'])){
                $clone_permissions[] = $clone_field['acfe_permissions'];
            }
            
        }
        
        // loop clone permissions
        foreach($clone_permissions as $roles){
            
            // user doesn't have the role
            if(!acfe_has_current_user_role($roles)){
                return false;
            }
            
        }
        
        // return field
        return $field;
        
    }
    
}

new acfe_permissions();

endif;