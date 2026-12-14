<?php

if(!defined('ABSPATH')){
    exit;
}

// check setting
if(!acf_get_setting('acfe/modules/ui')){
    return;
}

// check setting
if(!acf_get_setting('acfe/modules/wp7_ui') || !acfe_is_wp('7.0')){
    return;
}

if(!class_exists('acfe_enhanced_ui_wp7')):
    
class acfe_enhanced_ui_wp7{
    
    /**
     * construct
     */
    function __construct(){
        
        add_action('admin_enqueue_scripts',           array($this, 'admin_enqueue_scripts'));
        add_action('acf/input/admin_enqueue_scripts', array($this, 'acf_input_admin_enqueue_scripts'));
        
    }
    
    
    /**
     * admin_enqueue_scripts
     *
     * @return void
     */
    function admin_enqueue_scripts(){
        
        // bail early on block editor
        if(acfe_is_block_editor()){
            return;
        }
        
        // bail early on acf internal pages (post types, field groups etc...)
        // except before acf 6.0. These pages used real acf input styles which need to be enhanced
        if(acfe_is_internal_page('acf') && acfe_is_acf('6.0')){
            return;
        }
        
        // enqueue
        wp_enqueue_style('acf-extended-ui-wp7');
        
    }
    
    
    /**
     * acf_input_admin_enqueue_scripts
     *
     * @return void
     */
    function acf_input_admin_enqueue_scripts(){
        
        // bail early in admin
        if(!is_admin()){
            return;
        }
        
        // bail early on block editor
        if(acfe_is_block_editor()){
            return;
        }
        
        // bail early on acf internal pages (post types, field groups etc...)
        // allow before acf 6.0. Internal acf pages used real acf input styles which need to be enhanced
        if(acfe_is_internal_page('acf') && acfe_is_acf('6.0')){
            return;
        }
        
        // enqueue
        wp_enqueue_style('acf-extended-ui-wp7-input');
        
    }
    

}

new acfe_enhanced_ui_wp7();

endif;