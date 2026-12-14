<?php

if(!defined('ABSPATH')){
    exit;
}

// check version
if(acfe_is_acf('6.4.3')){
    return;
}

if(!class_exists('acfe_compatibility_acf_643')):

class acfe_compatibility_acf_643{
    
    /**
     * construct
     *
     * Backward compatibility of acf.escHtml() DOMPurify, for acf < 6.4.3
     *
     * acf 6.4.3+ acf.escHtml() sanitizes html with DOMPurify (bundled in acf.js)
     * Older acf versions only escape <script> tags: acfe.escHtml() uses our DOMPurify copy instead
     */
    function __construct(){
        
        add_action('init', array($this, 'register_scripts'), 11);
        
    }
    
    
    /**
     * register_scripts
     *
     * init:11
     *
     * Register DOMPurify and add it to the acf-extended dependencies (registered by acfe_assets on init:10)
     *
     * @return void
     */
    function register_scripts(){
        
        // vars
        $min = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';
        $url = acfe_get_url("assets/inc/purify/purify{$min}.js");
        
        // register dompurify
        wp_register_script('acf-extended-purify', $url, array(), ACFE_VERSION);
        
        // get acf-extended script
        $scripts = wp_scripts();
        $script = $scripts->query('acf-extended', 'registered');
        
        // add dependency
        if($script && !in_array('acf-extended-purify', $script->deps, true)){
            $script->deps[] = 'acf-extended-purify';
        }
        
    }
    
}

acf_new_instance('acfe_compatibility_acf_643');

endif;