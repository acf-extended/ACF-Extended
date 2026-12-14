<?php

if(!defined('ABSPATH')){
    exit;
}

if(!trait_exists('acfe_field_trait')):

/**
 * acfe_field_trait
 *
 * Shared logic between acfe_field (new field types) and acfe_field_extend (enhancements of existing ACF field types)
 */
trait acfe_field_trait{
    
    
    /**
     * get_acf_field_hooks
     *
     * @return array[]
     */
    function get_acf_field_hooks(){
        
        $hooks = array(
            
            // value
            array('field_filter', 'acf/load_value',                         'load_value',                        10, 3),
            array('field_filter', 'acf/update_value',                       'update_value',                      10, 3),
            array('field_filter', 'acf/format_value',                       'format_value',                      10, 4),
            array('field_filter', 'acf/validate_value',                     'validate_value',                    10, 4),
            array('field_action', 'acf/delete_value',                       'delete_value',                      10, 3),
            
            // field
            array('field_filter', 'acf/validate_rest_value',                'validate_rest_value',               10, 3),
            array('field_filter', 'acf/validate_field',                     'validate_field',                    10, 1),
            array('field_filter', 'acf/load_field',                         'load_field',                        10, 1),
            array('field_filter', 'acf/update_field',                       'update_field',                      10, 1),
            array('field_filter', 'acf/duplicate_field',                    'duplicate_field',                   10, 1),
            array('field_action', 'acf/delete_field',                       'delete_field',                      10, 1),
            array('field_action', 'acf/render_field',                       'render_field',                      9,  1),
            array('field_action', 'acf/render_field_settings',              'render_field_settings',             9,  1),
            array('field_filter', 'acf/prepare_field',                      'prepare_field',                     10, 1),
            array('field_filter', 'acf/translate_field',                    'translate_field',                   10, 1),
            
            // field global settings
            array('field_action', 'acf/field_group/render_field_settings_tab/validation',   'render_required_setting', 5, 1), // acf 6.2.10+
            array('field_action', 'acf/field_group/render_field_settings_tab/presentation', 'render_bindings_setting', 5, 1), // acf 6.3.6+
        
        );
        
        // acf 6.1+
        if(function_exists('acf_get_combined_field_type_settings_tabs')){
            
            /**
             * $tabs default: array(
             *     'general'           => 'General',
             *     'validation'        => 'Validation',
             *     'presentation'      => 'Presentation',
             *     'conditional_logic' => 'Conditional Logic',
             *     'advanced'          => 'Advanced',
             * )
             */
            $tabs = acf_get_combined_field_type_settings_tabs();
            
            // loop tabs
            foreach(array_keys($tabs) as $tab){
                $hooks[] = array('field_action', "acf/field_group/render_field_settings_tab/{$tab}", "render_field_{$tab}_settings", 9, 1);
            }
            
        // acf 6.0
        }elseif(acfe_is_acf('6.0')){
            
            $tabs = array('general', 'validation', 'presentation', 'conditional_logic');
            
            // loop tabs
            foreach($tabs as $tab){
                $hooks[] = array('field_action', "acf/render_field_{$tab}_settings", "render_field_{$tab}_settings", 9, 1);
            }
            
        }
        
        return $hooks;
        
    }
    

    /**
     * get_acfe_field_hooks
     *
     * @return array[]
     */
    function get_acfe_field_hooks(){

        return array(
            array('field_filter', 'acfe/form/format_value',        'format_front_value',       10, 5),
            array('field_filter', 'acfe/form/validate_value',      'validate_front_value',     10, 5),
            array('field_filter', 'acfe/form/restrict_input',      'restrict_front_input',     10, 3),
            array('field_filter', 'acfe/field_wrapper_attributes', 'field_wrapper_attributes', 10, 2),
            array('field_filter', 'acfe/load_fields',              'load_fields',              10, 2),
        );

    }
    
    
    /**
     * get_global_hooks
     *
     * @return array[]
     */
    function get_global_hooks(){

        return array(
            
            // input actions
            array('action',       'acf/input/admin_enqueue_scripts',        'input_admin_enqueue_scripts',       10, 0),
            array('action',       'acf/input/admin_head',                   'input_admin_head',                  10, 0),
            array('action',       'acf/input/form_data',                    'input_form_data',                   10, 1),
            array('filter',       'acf/input/admin_l10n',                   'input_admin_l10n',                  10, 1),
            array('action',       'acf/input/admin_footer',                 'input_admin_footer',                10, 1),
            
            // field group actions
            array('action',       'acf/field_group/admin_enqueue_scripts',  'field_group_admin_enqueue_scripts', 10, 0),
            array('action',       'acf/field_group/admin_head',             'field_group_admin_head',            10, 0),
            array('action',       'acf/field_group/admin_footer',           'field_group_admin_footer',          10, 0),
        
        );

    }


    /**
     * pre_validate_front_value
     *
     * @param $valid
     * @param $value
     * @param $field
     * @param $form
     *
     * @return mixed|null
     */
    function pre_validate_front_value($valid, $value, $field, $form){

        // already invalid
        if(!$valid || (is_string($valid) && !empty($valid))){
            return false;
        }

        // empty value (numeric values such as '0' are validated)
        if(acf_is_empty($value)){
            return false;
        }

        // default validation
        $validate = true;

        // variations
        $validate = apply_filters("acfe/form/pre_validate_value/form={$form['name']}",   $validate, $field, $form);
        $validate = apply_filters("acfe/form/pre_validate_value/type={$field['type']}",  $validate, $field, $form);
        $validate = apply_filters("acfe/form/pre_validate_value/name={$field['_name']}", $validate, $field, $form);
        $validate = apply_filters("acfe/form/pre_validate_value/key={$field['key']}",    $validate, $field, $form);

        // return
        return $validate;

    }

}

endif;
