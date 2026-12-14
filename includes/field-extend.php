<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_field_extend')):

class acfe_field_extend{
    
    /**
     * hooks trait
     */
    use acfe_field_trait;
    
    /**
     * vars
     */
    var $name     = '',
        $replace  = array(),
        $defaults = array(),
        $instance = '';

    /**
     * construct
     */
    function __construct(){

        // initialize
        $this->initialize();

        // field instance
        $this->instance = $this->get_field_type();

        // defaults
        if($this->defaults){
            $this->instance->defaults = array_merge($this->instance->defaults, $this->defaults);
        }
        
        // get hooks
        $hooks = array_merge(
            $this->get_acf_field_hooks(),
            $this->get_acfe_field_hooks(),
            $this->get_global_hooks()
        );
        
        // loop hooks
        foreach($hooks as $hook){
            
            // vars
            list($type, $tag, $method, $priority, $accepted_args) = $hook;
            $register = in_array($method, $this->replace, true) ? "replace_{$type}" : "add_{$type}"; // add_field_action() or replace_field_action()
            
            // register
            $this->{$register}($tag, array($this, $method), $priority, $accepted_args);
            
        }

    }


    /**
     * initialize
     */
    function initialize(){
        // ...
    }


    /**
     * get_field_type
     *
     * @return mixed
     */
    function get_field_type(){
        return acf_get_field_type($this->name);
    }

    
    /**
     * add_filter
     *
     * @param $tag
     * @param $function_to_add
     * @param $priority
     * @param $accepted_args
     */
    function add_filter($tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1){
        
        // bail early if no callable
        if(!is_callable($function_to_add)){
            return;
        }
        
        // add
        add_filter($tag, $function_to_add, $priority, $accepted_args);
        
    }
    
    
    /**
     * remove_filter
     *
     * @param $tag
     * @param $function_to_remove
     * @param $priority
     */
    function remove_filter($tag = '', $function_to_remove = '', $priority = 10){
        
        // bail early if no callable
        if(!is_callable($function_to_remove)){
            return;
        }
        
        // remove
        remove_filter($tag, $function_to_remove, $priority);
        
    }
    
    
    /**
     * replace_filter
     *
     * @param $tag
     * @param $function_to_replace
     * @param $priority
     * @param $accepted_args
     */
    function replace_filter($tag = '', $function_to_replace = '', $priority = 10, $accepted_args = 1){
        
        // check instance
        if(!$this->instance){
            $this->instance = $this->get_field_type();
        }
    
        // array
        if(is_array($function_to_replace)){
            $function_to_remove = array($this->instance, $function_to_replace[1]);
            $function_to_add = $function_to_replace;
        
        // string
        }else{
            $function_to_remove = array($this->instance, $function_to_replace);
            $function_to_add = array($this, $function_to_replace);
        
        }
    
        // bail early if no callable
        if(!is_callable($function_to_add)){
            return;
        }
        
        // replace
        $this->remove_filter($tag, $function_to_remove, $priority);
        $this->add_filter($tag, $function_to_add, $priority, $accepted_args);
        
    }
    
    
    /**
     * add_field_filter
     *
     * @param $tag
     * @param $function_to_add
     * @param $priority
     * @param $accepted_args
     */
    function add_field_filter($tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1){
        
        // append
        $tag .= '/type=' . $this->name;
        
        // add
        $this->add_filter($tag, $function_to_add, $priority, $accepted_args);
        
    }
    
    
    /**
     * remove_field_filter
     *
     * @param $tag
     * @param $function_to_remove
     * @param $priority
     */
    function remove_field_filter($tag = '', $function_to_remove = '', $priority = 10){
        
        // append
        $tag .= '/type=' . $this->name;
        
        // remove
        $this->remove_filter($tag, $function_to_remove, $priority);
        
    }
    
    
    /**
     * replace_field_filter
     *
     * @param $tag
     * @param $function_to_replace
     * @param $priority
     * @param $accepted_args
     */
    function replace_field_filter($tag = '', $function_to_replace = '', $priority = 10, $accepted_args = 1){
        
        // append
        $tag .= '/type=' . $this->name;
        
        // replace
        $this->replace_filter($tag, $function_to_replace, $priority, $accepted_args);
        
    }
    
    
    /**
     * add_action
     *
     * @param $tag
     * @param $function_to_add
     * @param $priority
     * @param $accepted_args
     */
    function add_action($tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1){
        
        // bail early if no callable
        if(!is_callable($function_to_add)){
            return;
        }
        
        // add
        add_action($tag, $function_to_add, $priority, $accepted_args);
        
    }
    
    
    /**
     * remove_action
     *
     * @param $tag
     * @param $function_to_remove
     * @param $priority
     */
    function remove_action($tag = '', $function_to_remove = '', $priority = 10){
        
        // bail early if no callable
        if(!is_callable($function_to_remove)){
            return;
        }
        
        // remove
        remove_action($tag, $function_to_remove, $priority);
        
    }
    
    
    /**
     * replace_action
     *
     * @param $tag
     * @param $function_to_replace
     * @param $priority
     * @param $accepted_args
     */
    function replace_action($tag = '', $function_to_replace = '', $priority = 10, $accepted_args = 1){
    
        // check instance
        if(!$this->instance){
            $this->instance = $this->get_field_type();
        }
    
        // array
        if(is_array($function_to_replace)){
            $function_to_remove = array($this->instance, $function_to_replace[1]);
            $function_to_add = $function_to_replace;
            
        // string
        }else{
            $function_to_remove = array($this->instance, $function_to_replace);
            $function_to_add = array($this, $function_to_replace);
            
        }
        
        // bail early if no callable
        if(!is_callable($function_to_add)){
            return;
        }
        
        // replace
        $this->remove_action($tag, $function_to_remove, $priority);
        $this->add_action($tag, $function_to_add, $priority, $accepted_args);
        
    }
    
    /**
     * add_field_action
     *
     * @param $tag
     * @param $function_to_add
     * @param $priority
     * @param $accepted_args
     */
    function add_field_action($tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1){
        
        // append
        $tag .= '/type=' . $this->name;
        
        // add
        $this->add_action($tag, $function_to_add, $priority, $accepted_args);
        
    }
    
    
    /**
     * remove_field_action
     *
     * @param $tag
     * @param $function_to_remove
     * @param $priority
     */
    function remove_field_action($tag = '', $function_to_remove = '', $priority = 10){
        
        // append
        $tag .= '/type=' . $this->name;
        
        // remove
        $this->remove_action($tag, $function_to_remove, $priority);
        
    }
    
    
    /**
     * replace_field_action
     *
     * @param $tag
     * @param $function_to_replace
     * @param $priority
     * @param $accepted_args
     */
    function replace_field_action($tag = '', $function_to_replace = '', $priority = 10, $accepted_args = 1){
        
        // append
        $tag .= '/type=' . $this->name;
        
        // replace
        $this->replace_action($tag, $function_to_replace, $priority, $accepted_args);
        
    }
    
}

endif;