<?php

if(!defined('ABSPATH')){
    exit;
}

// check version
if(!acfe_is_acf('6.0')){
    return;
}

if(!class_exists('acfe_compatibility_acf_60')):

class acfe_compatibility_acf_60{
    
    /**
     * construct
     */
    function __construct(){
        
        add_action('acf/input/admin_head',                  array($this, 'admin_head'), 20);
        add_filter('admin_body_class',                      array($this, 'admin_body_class'));
        add_action('acf/field_group/admin_enqueue_scripts', array($this, 'field_group_enqueue_scripts'));
        add_action('admin_enqueue_scripts',                 array($this, 'admin_enqueue_navigation_icons'));
        add_filter('acf/validate_field',                    array($this, 'validate_field'));

    }
    
    
    /**
     * admin_head
     *
     * Remove foced 1 column screen on internal acf post types
     *
     * @return void
     */
    function admin_head(){
        
        if(!acfe_is_internal_post_type('acf')){
            return;
        }
        
        // remove filters
        acfe_remove_filter('get_user_option_screen_layout_acf-field-group',     array('acf_admin_field_group',     'screen_layout'));
        acfe_remove_filter('get_user_option_screen_layout_acf-post-type',       array('ACF_Admin_Post_type',       'screen_layout'));
        acfe_remove_filter('get_user_option_screen_layout_acf-taxonomy',        array('ACF_Admin_Taxonomy',        'screen_layout'));
        acfe_remove_filter('get_user_option_screen_layout_acf-ui-options-page', array('ACF_Admin_UI_Options_Page', 'screen_layout'));
        
    }


    /**
     * admin_body_class
     *
     * Fix ACF 6.0 > 6.1
     *
     * Add "acf-admin-page" to all acf internal page (post types, admin page). Starting ACF 6.1, acf add it automatically.
     * This class can now be used as a css selector for ACF 6.0+ admin page
     */
    function admin_body_class($classes){

        // fixed in acf 6.1
        if(acfe_is_acf('6.1')){
            return $classes;
        }

        // only on acf internal page
        if(!acfe_is_internal_page('acf')){
            return $classes;
        }

        $classes .= ' acf-admin-page';

        // return
        return $classes;

    }
    
    
    /**
     * field_group_enqueue_scripts
     *
     * Fix ACF 6.0 > 6.1
     *
     * Third party fields types had no icons in Field Group Edit screen
     */
    function field_group_enqueue_scripts(){

        // fixed in acf 6.1
        if(acfe_is_acf('6.1')){
            return;
        }

        // get icon url
        $icon = acf_get_url('assets/images/icons/icon-fields.svg');

        // generate css
        $css = '';
        $css .= ".field-type-icon::before{";
        $css .= "-webkit-mask-image: url({$icon});";
        $css .= "mask-image: url({$icon});";
        $css .= "}";

        wp_add_inline_style('acf-extended-admin', $css);
        
    }


    /**
     * admin_enqueue_navigation_icons
     *
     * Fix ACF 6.0 > 6.1
     *
     * Add ACF admin navigation icons to ACFE internal pages
     * Starting ACF 6.1, ACF add custom submenus into a "More" menu, which doesn't show icons anymore
     *
     * @return void
     */
    function admin_enqueue_navigation_icons(){

        // fixed in acf 6.1
        if(acfe_is_acf('6.1')){
            return;
        }

        // on acf + acfe internal page
        if(!acfe_is_internal_page()){
            return;
        }

        // pages rules
        $pages = array(
            'categories'                                   => acf_get_url('assets/images/field-type-icons/icon-field-taxonomy.svg'),
            'edit-tagsphptaxonomyacf-field-group-category' => acf_get_url('assets/images/field-type-icons/icon-field-taxonomy.svg'),
            'block-types'                                  => acf_get_url('assets/images/icons/icon-fields.svg'),
            'acfe-dbt'                                     => acf_get_url('assets/images/icons/icon-fields.svg'),
            'forms'                                        => acf_get_url('assets/images/field-type-icons/icon-field-post-object.svg'),
            'acfe-form'                                    => acf_get_url('assets/images/field-type-icons/icon-field-post-object.svg'),
            'options-pages'                                => acf_get_url('assets/images/field-type-icons/icon-field-group.svg'),
            'acfe-dop'                                     => acf_get_url('assets/images/field-type-icons/icon-field-group.svg'),
            'settings'                                     => acf_get_url('assets/images/icons/icon-settings.svg'),
            'acfe-settings'                                => acf_get_url('assets/images/icons/icon-settings.svg'),
            'tweaks'                                       => acf_get_url('assets/images/icons/icon-settings.svg'),
            'templates'                                    => acf_get_url('assets/images/field-type-icons/icon-field-wysiwyg.svg'),
            'acfe-template'                                => acf_get_url('assets/images/field-type-icons/icon-field-wysiwyg.svg'),
        );

        // generate css
        $css = '';

        // loop pages
        foreach($pages as $page => $icon){

            $css .= ".acf-admin-toolbar .acf-header-tab-{$page} i.acf-icon{";
            $css .= "display: inline-flex;";
            $css .= "-webkit-mask-image: url({$icon});";
            $css .= "mask-image: url({$icon});";
            $css .= "}";

        }

        // add inline css
        wp_add_inline_style('acf-extended-admin', $css);

    }


    /**
     * validate_field
     *
     * Since ACF 6.0
     *
     * acf_render_field_instructions() now allows a new 'hint' key alongside 'instructions'
     * acf_render_field_setting() now force to label location to 'field' (after field) if there is 'instructions'
     *
     * This code use a custom '_appended' on acf field settings to convert 'instructions' > 'hint'
     * And force ACF to correctly render the instructions in 'label' location
     *
     * @param $field
     *
     * @return array
     */
    function validate_field($field){

        // check custom _appended key
        if(acfe_get($field, '_appended') && acfe_get($field, 'instructions')){
            $field['hint'] = $field['instructions'];
            $field['instructions'] = '';
        }

        return $field;

    }
    
}

acf_new_instance('acfe_compatibility_acf_60');

endif;