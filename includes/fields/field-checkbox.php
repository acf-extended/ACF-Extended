<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_field_checkbox')):

class acfe_field_checkbox extends acfe_field_extend{
    
    /**
     * initialize
     */
    function initialize(){
        
        $this->name = 'checkbox';
        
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
        $array = array();
        
        // loop values
        foreach($value as $v){
            
            // choice key of the submitted value (kses version included)
            // unknown values keep the previous lookup
            $key = acfe_form_get_choice_key($v, $field['choices']);
            if($key === null){
                $key = $v;
            }
            
            // label
            $array[] = acfe_get($field['choices'], $key, $v);
            
        }
        
        // merge
        return implode(', ', $array);
    
    }
    
    
    /**
     * validate_front_value
     *
     * @param $valid
     * @param $value
     * @param $field
     * @param $input
     * @param $form
     *
     * @return false
     */
    function validate_front_value($valid, $value, $field, $input, $form){
        
        // bail early
        if(!$this->pre_validate_front_value($valid, $value, $field, $form)){
            return $valid;
        }
        
        // custom value allowed
        if(!empty($field['allow_custom'])){
            return $valid;
        }
        
        // vars
        $value = acfe_as_array($value);
        $choices = acfe_as_array($field['choices']);
        
        // acf passes the slashed $_POST values to the validation
        // unslash before comparing, like acf_strlen() or the acf email validation
        $value = wp_unslash($value);
        
        // empty choices
        if(empty($choices)){
            return false; // value is always invalid as there no choice is allowed
        }
        
        // loop values
        foreach($value as $v){
            
            // choice key of the submitted value (kses version included)
            $key = acfe_form_get_choice_key($v, $choices);
            
            // not a choice
            if($key === null){
                return false;
            }
            
        }
        
        // return
        return $valid;
        
    }
    
}

acf_new_instance('acfe_field_checkbox');

endif;