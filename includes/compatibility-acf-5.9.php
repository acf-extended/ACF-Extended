<?php

if(!defined('ABSPATH')){
    exit;
}

// check version
if(!acfe_is_acf('5.9', '5.10')){
    return;
}

if(!class_exists('acfe_compatibility_acf_59')):

class acfe_compatibility_acf_59{
    
    /**
     * construct
     */
    function __construct(){

        add_action('current_screen',                                 array($this, 'current_screen'));
        add_action('after_plugin_row_' . plugin_basename(ACFE_FILE), array($this, 'after_plugin_row'), 5, 3);
        
    }


    /**
     * current_screen
     *
     * @param $screen
     *
     * @return void
     */
    function current_screen($screen){

        // global
        global $pagenow;

        // check screen
        if($pagenow === 'plugins.php' || $pagenow === 'plugin-install.php'){
            acf_log('[ACF Extended] Support of ACF Pro 5.9 (2020) will be dropped on March 2027. Please upgrade to ACF Pro 5.10 or higher to maintain compatibility with future versions of ACF Extended.');
        }

    }
    
    
    /**
     * after_plugin_row
     *
     * @param $plugin_file
     * @param $plugin_data
     * @param $status
     *
     * @return void
     */
    function after_plugin_row($plugin_file, $plugin_data, $status){
        
        // vars
        $colspan = version_compare($GLOBALS['wp_version'], '5.5', '<') ? 3 : 4;
        
        // message
        $message = __('Support of ACF Pro 5.9 (2020) will be dropped on March 2027. Please upgrade to ACF Pro 5.10 or higher to maintain compatibility with future versions of %s.', 'acfe');
        $message = sprintf($message, 'ACF Extended');
        
        // class
        $class = 'acfe-plugin-tr';
        if(isset($plugin_data['update']) && !empty($plugin_data['update'])){
            $class .= ' acfe-plugin-tr-update';
        }
        
        ?>
        <style>
            .plugins tr[data-plugin='<?php echo $plugin_file; ?>'] th,
            .plugins tr[data-plugin='<?php echo $plugin_file; ?>'] td{
                box-shadow:none;
            }
        </style>
        
        <tr class="plugin-update-tr active <?php echo $class; ?>">
            <td colspan="<?php echo $colspan; ?>" class="plugin-update colspanchange">
                <div class="update-message notice inline notice-error notice-alt">
                    <p><?php echo $message; ?></p>
                </div>
            </td>
        </tr>
        <?php
        
    }
    
}

acf_new_instance('acfe_compatibility_acf_59');

endif;


/**
 * acf_request_arg
 *
 * Backward compatibility for acf_request_arg() (introduced in ACF 5.9.2)
 *
 * @param $name
 * @param $default
 *
 * @return mixed
 */
if(!function_exists('acf_request_arg')){

function acf_request_arg($name = '', $default = null){
    return isset($_REQUEST[ $name ]) ? $_REQUEST[ $name ] : $default;
}

}