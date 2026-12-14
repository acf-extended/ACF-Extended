<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('ACFE_Validation_Error')):

class ACFE_Validation_Error{
    
    // vars
    var $inputs = array();
    var $queue = array();
    var $validated = false;
    var $run = 0;
    
    /**
     * construct
     */
    function __construct(){
        
        add_action('acf/validate_save_post', array($this, 'add_queued_errors'), 6); // acf validates values on 5
        add_filter('acf/validate_value',     array($this, 'record_input'),      999, 4);
        
    }
    
    
    /**
     * maybe_reset
     *
     * Reset the recorded inputs and the queued errors when a new acf/validate_save_post run starts
     */
    function maybe_reset(){
        
        // current run
        $run = did_action('acf/validate_save_post');
        
        // new run
        if($run !== $this->run){
            $this->run = $run;
            $this->reset();
        }
        
    }
    
    
    /**
     * reset
     *
     * maybe_reset()
     */
    function reset(){
        
        $this->inputs = array();
        $this->queue = array();
        $this->validated = false;
        
    }
    
    
    /**
     * record_input
     *
     * acf/validate_value:999
     *
     * Record the input of each validated field, and the order of its rows (repeater, flexible content)
     *
     * @param $valid
     * @param $value
     * @param $field
     * @param $input
     *
     * @return mixed
     */
    function record_input($valid, $value, $field, $input){
        
        // new validation run
        $this->maybe_reset();
        
        // vars
        $rows = array();
        
        // multiple rows field
        if(is_array($value) && acf_get_field_type_prop($field['type'], 'have_rows') !== 'single'){
            
            // loop rows
            foreach($value as $i => $row){
                
                // have_rows() skips disabled flexible content layouts
                $disabled = is_array($row) && !empty($row['acf_fc_layout_disabled']);
                
                if($i !== 'acfcloneindex' && !$disabled){
                    $rows[] = $i;
                }
                
            }
            
        }
        
        $this->inputs[] = array(
            'input' => $input,
            'key'   => $field['key'],
            '__key' => acfe_get($field, '__key'),
            '_name' => $field['_name'],
            'rows'  => $rows,
        );
        
        return $valid;
        
    }
    
    
    /**
     * add_queued_errors
     *
     * acf/validate_save_post:6
     *
     * Add the errors queued before acf validated the values
     */
    function add_queued_errors(){
        
        // new validation run
        $this->maybe_reset();
        
        // values are validated: next errors are added right away
        $this->validated = true;
        
        // vars
        $queue = $this->queue;
        $this->queue = array();
        
        // loop errors
        foreach($queue as $error){
            $this->match_error($error);
        }
        
    }
    
    
    /**
     * add_error
     *
     * acfe_add_validation_error()
     *
     * @param $selector
     * @param $message
     *
     * @return mixed
     */
    function add_error($selector = '', $message = ''){
        
        // new validation run
        $this->maybe_reset();
        
        // general error
        if(empty($selector)){
            return acf_add_validation_error('', $message);
        }
        
        // vars
        $field = false;
        $error = array(
            'key'      => '',
            'name'     => '',
            'sub_name' => '',
            'loops'    => array(),
            'parent'   => false,
            'message'  => $message,
        );
        
        // check active loop
        $row = acf_get_loop();
        
        // get sub field from the active loop
        if($row){
            $field = acf_get_sub_field($selector, $row['field']);
        }
        
        // sub field found (field name or key)
        if($field){
            
            $error['sub_name'] = $field['name'];
            $error['loops'] = $this->get_loops();
            
            // outermost repeater or flexible content, used when the row input is not found
            foreach($error['loops'] as $loop){
                
                if($loop['multiple']){
                    $error['parent'] = $loop['key'];
                    break;
                }
                
            }
            
            // exact row: loops on the submitted values only (local meta, checked now as it is reset later)
            $outermost = $error['loops'][0];
            
            if(!acfe_is_local_post_id($outermost['post_id'])){
                $error['loops'] = array();
            }
            
        // selector is a field key
        }elseif(acf_is_field_key($selector)){
            
            $field = array('key' => $selector);
            
        // selector is a field name
        }else{
            
            $error['name'] = $selector;
            
            // get field by name
            // in validation hooks, the local meta of the submitted values gives the field key
            $field = acf_maybe_get_field($selector, false, false);
            
            // seamless clone sub field: its reference is the original field, validated with another key
            if($field && $field['_name'] !== $selector){
                $field = acf_get_field($selector);
            }
            
        }
        
        // field not found: add general error
        // inside validation, a field name is also matched with the submitted fields
        if(!$field && !doing_action('acf/validate_save_post')){
            return acf_add_validation_error('', $message);
        }
        
        $error['key'] = $field ? $field['key'] : '';
        
        // outside validation
        if(!doing_action('acf/validate_save_post')){
            $this->add_error_filter($error);
            
        // values not validated yet
        }elseif(!$this->validated){
            $this->queue[] = $error;
            
        // values validated
        }else{
            $this->match_error($error);
        }
        
        return false;
        
    }
    
    
    /**
     * get_loops
     *
     * Get the active have_rows() loop and its parent loops, from the outermost one
     *
     * @return array
     */
    function get_loops(){
        
        // vars
        $loops = array();
        $i = -1;
        $loop = acf_get_loop($i);
        
        while($loop){
            
            // single or multiple rows loop
            $have_rows = acf_get_field_type_prop($loop['field']['type'], 'have_rows');
            
            array_unshift($loops, array(
                'key'      => $loop['field']['key'],
                'name'     => $loop['name'],
                'i'        => (int) $loop['i'],
                'count'    => count($loop['value']),
                'multiple' => $have_rows !== 'single',
                'post_id'  => $loop['post_id'],
            ));
            
            // get previous loop
            $i--;
            $prev = acf_get_loop($i);
            
            // previous loop is the parent of this loop
            // have_rows() names a child loop "{parent}_{i}_{sub field}" and keeps the parent post id
            $is_parent = false;
            
            if($prev && is_array($prev['field'])){
                
                $name = "{$prev['name']}_{$prev['i']}_{$loop['field']['name']}";
                $is_parent = $loop['name'] === $name && $loop['post_id'] == $prev['post_id'];
                
            }
            
            // move up to the parent loop
            $loop = $is_parent ? $prev : false;
            
        }
        
        return $loops;
        
    }
    
    
    /**
     * match_error
     *
     * Add the error to the inputs of its field
     *
     * @param $error
     */
    function match_error($error){
        
        // exact row of the loops
        $inputs = $this->get_row_inputs($error);
        
        // field name: submitted top level field with this name, or sub field of a top level seamless clone
        if(!$inputs && $error['name'] !== ''){
            
            foreach($this->inputs as $row){
                
                // seamless clone sub field: acf[clone][clone_sub], its key is prefixed and the original key is in __key
                $clone = substr($row['input'], 4);
                $clone = strtok($clone, ']');
                $seamless = $row['__key'] && $row['key'] !== $row['__key'] && $row['input'] === "acf[{$clone}][{$row['key']}]";
                
                if($row['_name'] === $error['name'] && ($row['input'] === "acf[{$row['key']}]" || $seamless)){
                    $inputs[] = $row['input'];
                }
                
            }
            
        }
        
        // field, or outermost repeater or flexible content of the loops
        // when cloned seamlessly, it is validated with a prefixed key and keeps its original key in __key
        if(!$inputs){
            
            $key = $error['parent'] ? $error['parent'] : $error['key'];
            
            foreach($this->inputs as $row){
                
                if($row['key'] === $key || ($error['parent'] && $row['__key'] === $key)){
                    $inputs[] = $row['input'];
                }
                
            }
            
        }
        
        // field name not found: general error
        if(!$inputs && $error['key'] === ''){
            acf_add_validation_error('', $error['message']);
        }
        
        $inputs = array_unique($inputs);
        
        // loop inputs
        foreach($inputs as $input){
            $this->set_error($input, $error['message']);
        }
        
    }
    
    
    /**
     * get_row_inputs
     *
     * Follow the loops from the outermost one to build the input of the field in the current row
     *
     * @param $error
     *
     * @return array
     */
    function get_row_inputs($error){
        
        // not in a loop of the submitted values
        if(!$error['loops']){
            return array();
        }
        
        // vars
        $prefixes = array('');
        $parent = false;
        
        // loop loops
        foreach($error['loops'] as $loop){
            
            // loop field name in its parent row
            $name = $loop['name'];
            
            if($parent){
                $length = strlen("{$parent['name']}_{$parent['i']}_");
                $name = substr($name, $length);
            }
            
            // vars
            $next = array();
            
            // loop prefixes
            foreach($prefixes as $prefix){
                
                $rows = $this->get_inputs($prefix, $loop['key'], $name);
                
                // loop inputs
                foreach($rows as $row){
                    
                    // single row loop (group, clone)
                    if(!$loop['multiple']){
                        $next[] = $row['input'];
                        continue;
                    }
                    
                    // submitted rows must match the loop rows
                    if(count($row['rows']) !== $loop['count'] || !isset($row['rows'][ $loop['i'] ])){
                        continue;
                    }
                    
                    $next[] = "{$row['input']}[{$row['rows'][ $loop['i'] ]}]";
                    
                }
                
            }
            
            $prefixes = $next;
            $parent = $loop;
            
        }
        
        // vars
        $inputs = array();
        
        // loop row prefixes
        foreach($prefixes as $prefix){
            
            $rows = $this->get_inputs($prefix, $error['key'], $error['sub_name']);
            
            foreach($rows as $row){
                $inputs[] = $row['input'];
            }
            
        }
        
        return $inputs;
        
    }
    
    
    /**
     * get_inputs
     *
     * Get the recorded inputs of a field below a prefix. When several match, keep those with the same name,
     * otherwise the closest ones (a seamless clone sub field is validated one level deeper, below its clone)
     *
     * @param $prefix
     * @param $key
     * @param $name
     *
     * @return array
     */
    function get_inputs($prefix, $key, $name){
        
        // vars
        $rows = array();
        $named = array();
        
        // loop recorded inputs
        foreach($this->inputs as $row){
            
            // below the prefix
            if($prefix !== '' && strpos($row['input'], "{$prefix}[") !== 0){
                continue;
            }
            
            // field key, or original key when cloned seamlessly
            if($row['key'] !== $key && $row['__key'] !== $key){
                continue;
            }
            
            $rows[] = $row;
            
            if($row['_name'] === $name){
                $named[] = $row;
            }
            
        }
        
        if($named){
            return $named;
        }
        
        // vars
        $closest = array();
        $min = false;
        
        // keep the closest inputs
        foreach($rows as $row){
            
            $depth = substr_count($row['input'], '[');
            
            if($min === false || $depth < $min){
                $min = $depth;
                $closest = array();
            }
            
            if($depth === $min){
                $closest[] = $row;
            }
            
        }
        
        return $closest;
        
    }
    
    
    /**
     * set_error
     *
     * Add a validation error, or replace the message of the input error, like a validate_value filter would
     *
     * @param $input
     * @param $message
     */
    function set_error($input, $message){
        
        // vars
        $validation = acf()->validation;
        $errors = acfe_as_array($validation->errors);
        
        // loop errors
        foreach(array_keys($errors) as $i){
            
            if($errors[ $i ]['input'] === $input){
                $validation->errors[ $i ]['message'] = $message;
                return;
            }
            
        }
        
        acf_add_validation_error($input, $message);
        
    }
    
    
    /**
     * add_error_filter
     *
     * Outside acf/validate_save_post, add the error when acf validates the field
     *
     * @param $error
     */
    function add_error_filter($error){
        
        // vars
        $message = $error['message'];
        $parent = $error['parent'];
        $key = $parent ? $parent : $error['key'];
        
        // add validation error
        add_filter("acf/validate_value/key={$key}", function() use($message){
            return $message;
        });
        
        // repeater or flexible content parent
        // when cloned seamlessly, it is validated with a prefixed key and keeps its original key in __key
        if($parent){
            
            add_filter('acf/validate_value', function($valid, $value, $field) use($parent, $message){
                
                if(acfe_get($field, '__key') === $parent){
                    $valid = $message;
                }
                
                return $valid;
                
            }, 10, 3);
            
        }
        
    }
    
}

acf_new_instance('ACFE_Validation_Error');

endif;