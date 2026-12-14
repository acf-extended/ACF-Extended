<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_field_repeater')):

class acfe_field_repeater extends acfe_field_extend{
    
    /**
     * initialize
     */
    function initialize(){
    
        $this->name = 'repeater';
        $this->defaults = array(
            'acfe_repeater_stylised_button' => 0,
        );
        
        $this->add_field_action('acf/render_field_settings', array($this, '_render_field_settings'), 0);
        
    }
    
    
    /**
     * _render_field_settings
     *
     * acf/render_field_settings:0
     *
     * @param $field
     */
    function _render_field_settings($field){
    
        // stylised button
        acf_render_field_setting($field, array(
            'label'         => __('Stylised Button', 'acfe'),
            'name'          => 'acfe_repeater_stylised_button',
            'key'           => 'acfe_repeater_stylised_button',
            'instructions'  => __('Better row button integration'),
            'type'          => 'true_false',
            'message'       => '',
            'default_value' => false,
            'ui'            => true,
        ));
        
    }
    
    
    /**
     * field_wrapper_attributes
     *
     * @param $wrapper
     * @param $field
     *
     * @return mixed
     */
    function field_wrapper_attributes($wrapper, $field){
    
        // stylised button
        if($field['acfe_repeater_stylised_button']){
            $wrapper['data-acfe-repeater-stylised-button'] = 1;
        }
    
        // lock sortable
        $lock = false;
        $lock = apply_filters("acfe/repeater/lock",                        $lock, $field);
        $lock = apply_filters("acfe/repeater/lock/name={$field['_name']}", $lock, $field);
        $lock = apply_filters("acfe/repeater/lock/key={$field['key']}",    $lock, $field);
    
        if($lock){
            $wrapper['data-acfe-repeater-lock'] = 1;
        }
    
        // remove actions
        $remove = false;
        $remove = apply_filters("acfe/repeater/remove_actions",                        $remove, $field);
        $remove = apply_filters("acfe/repeater/remove_actions/name={$field['_name']}", $remove, $field);
        $remove = apply_filters("acfe/repeater/remove_actions/key={$field['key']}",    $remove, $field);
    
        if($remove){
            $wrapper['data-acfe-repeater-remove-actions'] = 1;
        }
        
        // return
        return $wrapper;
        
    }
    
    
    /**
     * format_front_value
     *
     * @param $formatted
     * @param $unformatted
     * @param $post_id
     * @param $field
     * @param $form
     *
     * @return string
     */
    function format_front_value($formatted, $unformatted, $post_id, $field, $form){
        
        // vars
        $value = acfe_as_array($unformatted);
        $return = '';
        
        // loop values
        foreach($value as $i => $sub_fields){
            
            $array = array();
            $return .= "<br/>\n- ";
            
            // loop subfields keys
            foreach($sub_fields as $key => $val){
                
                // get subfield
                $sub_field = acf_get_field($key);
                
                // validate
                if($sub_field){
                    
                    // label
                    $label = !empty($sub_field['label']) ? $sub_field['label'] : $sub_field['name'];
                    
                    // value
                    $sub_field['name'] = $field['name'] . '_' . $i . '_' . $sub_field['name'];
                    $val = acfe_form_format_value($val, $sub_field);
                    
                    // append
                    $array[] = "{$label}: {$val}";
                    
                }
                
            }
            
            // merge
            $return .= implode('. ', $array);

        }

        // return
        return $return;

    }


    /**
     * restrict_front_input
     *
     * acfe/form/restrict_input/type=repeater
     *
     * Keep valid rows, and sub fields keys + pagination markers in each row
     * acf saves repeater sub fields posted by key, then by name
     *
     * @param $value
     * @param $field
     * @param $form
     *
     * @return mixed
     */
    function restrict_front_input($value, $field, $form){

        // no rows
        if(!is_array($value)){
            return $value;
        }

        // vars
        $sub_fields = acfe_get($field, 'sub_fields');
        $sub_fields = acfe_as_array($sub_fields);
        $allowed = array('acf_deleted', 'acf_reordered', 'acf_changed');
        $fields = array();
        $rows = array();

        // loop sub fields
        foreach($sub_fields as $sub_field){
            $fields[ $sub_field['key'] ] = $sub_field;
        }

        // loop rows
        foreach($value as $row_key => $row){

            // vars
            // acf validation skips row keys containing "_deleted" (pagination), but the non paginated save writes them
            // acf js never posts such row keys: deleted rows use the "acf_deleted" marker inside the row
            $row_key = (string) $row_key;
            $deleted = strpos($row_key, '_deleted') !== false;

            // invalid row (acf only saves array rows, the clone template is never saved)
            if(!is_array($row) || $deleted || $row_key === 'acfcloneindex'){
                continue;
            }

            // vars
            $restricted = array();

            // loop submitted keys
            foreach($row as $key => $sub_value){

                // vars
                $key = (string) $key;

                // sub field key
                if(isset($fields[ $key ])){
                    $restricted[ $key ] = acfe_form_restrict_input($sub_value, $fields[ $key ], $form);

                // pagination marker
                }elseif(in_array($key, $allowed, true)){
                    $restricted[ $key ] = $sub_value;
                }

            }

            $rows[ $row_key ] = $restricted;

        }

        return $rows;

    }

}

acf_new_instance('acfe_field_repeater');

endif;