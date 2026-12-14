<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_field')):

class acfe_field extends acf_field{
    
    /**
     * hooks trait
     */
    use acfe_field_trait;

    /**
     * construct
     */
    function __construct(){

        // parent construct
        parent::__construct();

        // acfe field hooks
        $hooks = $this->get_acfe_field_hooks();
        
        // loop hooks
        foreach($hooks as $hook){
            
            // vars
            list($type, $tag, $method, $priority, $accepted_args) = $hook;
            
            // register
            $this->{"add_{$type}"}($tag, array($this, $method), $priority, $accepted_args);
            
        }

    }

}

endif;
