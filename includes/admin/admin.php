<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_admin')):

class acfe_admin{
    
    /**
     * construct
     */
    function __construct(){

        // acf-updates & acf-tools pages
        add_action('admin_menu',                                        array($this, 'admin_menu'));
        add_action('admin_menu',                                        array($this, 'admin_menu_acf_settings'), 25); // acf-settings tabs (ACF 6.8.12)

        // acf internal post types
        add_action('acfe/load_posts/post_type=acf-field-group',         array($this, 'load_internal_acf_post_type')); // ACF 6.0
        add_action('acfe/load_posts/post_type=acf-post-type',           array($this, 'load_internal_acf_post_type')); // ACF 6.1
        add_action('acfe/load_posts/post_type=acf-taxonomy',            array($this, 'load_internal_acf_post_type')); // ACF 6.1
        add_action('acfe/load_posts/post_type=acf-ui-options-page',     array($this, 'load_internal_acf_post_type')); // ACF 6.2
        add_action('acfe/load_post/post_type=acf-field-group',          array($this, 'load_internal_acf_post_type'));
        add_action('acfe/load_post/post_type=acf-post-type',            array($this, 'load_internal_acf_post_type'));
        add_action('acfe/load_post/post_type=acf-taxonomy',             array($this, 'load_internal_acf_post_type'));
        add_action('acfe/load_post/post_type=acf-ui-options-page',      array($this, 'load_internal_acf_post_type'));
        
        // acfe internal post types
        add_action('acfe/load_posts/post_type=acfe-dbt',                array($this, 'load_internal_acfe_post_type'));
        add_action('acfe/load_posts/post_type=acfe-template',           array($this, 'load_internal_acfe_post_type'));
        add_action('acfe/load_posts/post_type=acfe-form',               array($this, 'load_internal_acfe_post_type'));
        add_action('acfe/load_post/post_type=acfe-dbt',                 array($this, 'load_internal_acfe_post_type'));
        add_action('acfe/load_post/post_type=acfe-template',            array($this, 'load_internal_acfe_post_type'));
        add_action('acfe/load_post/post_type=acfe-form',                array($this, 'load_internal_acfe_post_type'));
        
        // acfe internal taxonomies
        add_action('acfe/load_terms/taxonomy=acf-field-group-category', array($this, 'load_internal_acfe_taxonomy'));
        add_action('acfe/load_term/taxonomy=acf-field-group-category',  array($this, 'load_internal_acfe_taxonomy'));
        
        
    }
    
    
    /**
     * admin_menu
     *
     * Intercept ACF Updates & Tools pages
     */
    function admin_menu(){
        
        // get updates/tools pages
        $updates       = get_plugin_page_hookname('acf-settings-updates', 'edit.php?post_type=acf-field-group');
        $tools         = get_plugin_page_hookname('acf-tools',            'edit.php?post_type=acf-field-group');
        $acfe_settings = get_plugin_page_hookname('acfe-settings',        'edit.php?post_type=acf-field-group');
        
        // actions
        add_action("load-{$updates}",       array($this, 'load_internal_acf_page'));
        add_action("load-{$tools}",         array($this, 'load_internal_acf_page'));
        add_action("load-{$acfe_settings}", array($this, 'load_internal_acfe_page'));
        
    }
    
    
    /**
     * admin_menu_acf_settings
     *
     * ACF 6.8.12 settings page registers one admin page per tab (acf-settings-tab-{key})
     * Priority 21: after ACF registered the tabs (priority 20), so the memoized tabs list includes third party tabs
     */
    function admin_menu_acf_settings(){
        
        // acf settings page
        if(!class_exists('ACF\Settings_Page\Settings_Page')){
            return;
        }
        
        // get settings page instance
        $settings_page = acf_get_instance('ACF\Settings_Page\Settings_Page');
        
        // get_page_slugs() was added in acf 6.8.12
        if(!method_exists($settings_page, 'get_page_slugs')){
            return;
        }
        
        // get tabs slugs
        $slugs = $settings_page->get_page_slugs();
        
        // loop slugs
        foreach($slugs as $slug){
            
            $hook = get_plugin_page_hookname($slug, 'edit.php?post_type=acf-field-group');
            add_action("load-{$hook}", array($this, 'load_internal_acf_page'));
            
        }
        
    }
    
    
    /**
     * load_internal_acf_page
     *
     * @return void
     */
    function load_internal_acf_page(){
        
        acf_enable_filter('acfe/internal_page');
        acf_enable_filter('acfe/acf_internal_page');

    }
    
    
    /**
     * load_internal_acf_post_type
     *
     * @return void
     */
    function load_internal_acf_post_type(){
        
        acf_enable_filter('acfe/internal_page');
        acf_enable_filter('acfe/internal_post_type');
        acf_enable_filter('acfe/acf_internal_page');
        acf_enable_filter('acfe/acf_internal_post_type');
        
    }
    
    /**
     * load_internal_acfe_page
     *
     * @return void
     */
    function load_internal_acfe_page(){
        
        acf_enable_filter('acfe/internal_page');
        acf_enable_filter('acfe/acfe_internal_page');
        
    }
    
    
    /**
     * load_internal_acfe_post_type
     *
     * @return void
     */
    function load_internal_acfe_post_type(){
        
        acf_enable_filter('acfe/internal_page');
        acf_enable_filter('acfe/internal_post_type');
        acf_enable_filter('acfe/acfe_internal_page');
        acf_enable_filter('acfe/acfe_internal_post_type');
    }
    
    
    /**
     * load_internal_acfe_taxonomy
     *
     * @return void
     */
    function load_internal_acfe_taxonomy(){
        
        acf_enable_filter('acfe/internal_page');
        acf_enable_filter('acfe/internal_taxonomy');
        acf_enable_filter('acfe/acfe_internal_page');
        acf_enable_filter('acfe/acfe_internal_taxonomy');
        
    }
    
}

acf_new_instance('acfe_admin');

endif;