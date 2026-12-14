<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_admin_settings_ui')):

class acfe_admin_settings_ui{
    
    // vars
    public $defaults = array();
    public $updated = array();
    
    /**
     * construct
     */
    function __construct(){
        
        add_action('admin_menu',                array($this, 'admin_menu'));
        add_action('acfe/admin_settings/load',  array($this, 'load'));
        add_action('acfe/admin_settings/html',  array($this, 'html'));
        
    }
    
    
    /**
     * admin_menu
     *
     * Register the Settings submenu page (titled "Tweaks") under the ACF menu
     */
    function admin_menu(){
        
        // acf menu is hidden
        if(!acf_get_setting('show_admin')){
            return;
        }
        
        // vars
        $title = __('Tweaks', 'acfe');
        $capability = acf_get_setting('capability');
        
        // add page
        $page = add_submenu_page('edit.php?post_type=acf-field-group', $title, $title, $capability, 'acfe-settings', array($this, 'menu_html'));
        
        // page added
        if($page){
            add_action("load-{$page}", array($this, 'menu_load'));
        }
        
    }
    
    
    /**
     * menu_load
     *
     * load-{$page}
     */
    function menu_load(){
        do_action('acfe/admin_settings/load');
    }
    
    
    /**
     * menu_html
     *
     * Settings page callback
     */
    function menu_html(){
        do_action('acfe/admin_settings/html');
    }
    
    
    /**
     * load
     *
     * acfe/admin_settings/load
     *
     * Retrieve the settings values and enqueue the page assets
     */
    function load(){
        
        // get settings values
        $instance = acf_get_instance('acfe_admin_settings');
        
        $this->defaults = $instance->defaults;
        $this->updated = $instance->updated;
        
        // enqueue
        acf_enqueue_scripts();
        
        // footer
        add_action('admin_footer', array($this, 'admin_footer'));
        
    }
    
    
    /**
     * admin_footer
     *
     * admin_footer
     *
     * Remove the 'post-type-acf-field-group' body class that WP adds on the ACF submenu pages
     */
    function admin_footer(){
        ?>
        <script type="text/javascript">
        (function($) {
            $('body').removeClass('post-type-acf-field-group');
        })(jQuery);
        </script>
        <?php
    }
    
    
    /**
     * html
     *
     * acfe/admin_settings/html
     *
     * Render the Settings page
     * The sidebar column is only rendered when the acfe/admin_settings/render_sidebar action is used
     */
    function html(){
        
        // sidebar
        $sidebar = has_action('acfe/admin_settings/render_sidebar');
        
        // post body class
        $class = $sidebar ? 'metabox-holder columns-2' : 'metabox-holder';
        
        ?>
        <div class="wrap" id="acfe-admin-settings">
            
            <h1><?php _e('Tweaks', 'acfe'); ?></h1>
            
            <?php do_action('acfe/admin_settings/render_before'); ?>
            
            <div id="poststuff">
                <div id="post-body" class="<?php echo $class; ?>">
                    
                    <?php if($sidebar){ ?>
                        
                        <!-- sidebar -->
                        <div id="postbox-container-1" class="postbox-container">
                            <?php do_action('acfe/admin_settings/render_sidebar'); ?>
                        </div>
                        
                    <?php } ?>
                    
                    <!-- metabox -->
                    <div id="postbox-container-2" class="postbox-container">
                        <?php $this->render_metabox(); ?>
                    </div>
                    
                </div>
            </div>
            
            <?php do_action('acfe/admin_settings/render_after'); ?>
            
        </div>
        <?php
    }
    
    
    /**
     * render_metabox
     *
     * Render the settings metabox, with one tab per category
     */
    function render_metabox(){
        ?>
        <div class="postbox acf-postbox">
            
            <div class="postbox-header">
                <h2 class="hndle ui-sortable-handle"><span><?php _e('Tweaks', 'acfe'); ?></span></h2>
            </div>
            
            <div class="inside acf-fields -left">
                
                <?php $this->render_fields(); ?>
                
                <script type="text/javascript">
                if(typeof acf !== 'undefined'){
                    acf.newPostbox({
                        'id': 'acfe-settings',
                        'label': 'left'
                    });
                }
                </script>
                
            </div>
            
        </div>
        <?php
    }
    
    
    /**
     * render_fields
     *
     * Render the tab, the table head and the settings rows of each category
     */
    function render_fields(){
        
        // vars
        $categories = $this->get_categories();
        $columns = $this->get_columns();
        
        // loop categories
        foreach($categories as $category => $label){
            
            // get prepared settings
            $fields = $this->get_fields($category);
            
            // no settings to display
            if(empty($fields)){
                continue;
            }
            
            // count changed settings
            $count = 0;
            
            // loop fields
            foreach($fields as $field){
                
                if($field['diff']){
                    $count++;
                }
                
            }
            
            // badge class
            $class = $count > 0 ? 'acfe-tab-badge' : 'acfe-tab-badge acf-hidden';
            
            // tab
            acf_render_field_wrap(array(
                'type'      => 'tab',
                'label'     => esc_html($label) . ' <span class="' . $class . '">' . $count . '</span>',
                'key'       => 'field_acfe_settings_tabs',
                'wrapper'   => array(
                    'data-no-preference' => true,
                ),
            ));
            
            // thead
            acf_render_field_wrap(array(
                'type'      => 'acfe_dynamic_render',
                'label'     => '',
                'key'       => "field_acfe_settings_thead_{$category}",
                'wrapper'   => array(
                    'class' => 'acfe-settings-thead',
                ),
                'render'    => function($field) use($columns){
                    
                    // loop columns
                    foreach($columns as $column){
                        echo '<div>' . esc_html($column) . '</div>';
                    }
                    
                },
            ));
            
            // loop fields
            foreach($fields as $field){
                $this->render_field($field);
            }
            
        }
        
    }
    
    
    /**
     * render_field
     *
     * Render a setting row
     *
     * @param $field
     */
    function render_field($field){
        
        // icon
        $icon = acfe_is_wp('5.5') ? 'dashicons-info-outline' : 'dashicons-info';
        
        ?>
        <div class="acf-field">
            <div class="acf-label">
                <span class="acfe-field-tooltip acfe-js-tooltip dashicons <?php echo $icon; ?>" title="<?php echo esc_attr($field['name']); ?>"></span>
                <label><?php echo esc_html($field['label']); ?></label>
                <?php if($field['description']){ ?>
                    <p class="description"><?php echo wp_kses_post($field['description']); ?></p>
                <?php } ?>
            </div>
            <div class="acf-input">
                <?php $this->render_field_columns($field); ?>
            </div>
        </div>
        <?php
    }
    
    
    /**
     * render_field_columns
     *
     * Render the columns of a setting row: default value and registered value
     * Additional columns can be rendered with the acfe/admin_settings/render_field_columns action
     *
     * @param $field
     */
    function render_field_columns($field){
        ?>
        <div><?php echo $field['default']; ?></div>
        <div><?php echo $field['updated']; ?></div>
        <?php
        
        // additional columns
        do_action('acfe/admin_settings/render_field_columns', $field);
        
    }
    
    
    /**
     * get_categories
     *
     * Retrieve the settings categories, displayed as tabs (name => label)
     * A category is only displayed when settings are registered with its name
     *
     * @return array
     */
    function get_categories(){
        
        // categories
        $categories = array(
            'acf'       => 'ACF',
            'acfe'      => 'ACFE',
            'autosync'  => 'AutoSync',
            'modules'   => __('Modules', 'acfe'),
            'fields'    => __('Fields', 'acfe'),
        );
        
        // filter
        $categories = apply_filters('acfe/admin_settings/categories', $categories);
        
        return $categories;
        
    }
    
    
    /**
     * get_columns
     *
     * Retrieve the columns labels, displayed in the table head of each tab
     *
     * @return array
     */
    function get_columns(){
        
        // columns
        $columns = array(
            __('Default', 'acfe'),
            __('Registered', 'acfe'),
        );
        
        // filter
        $columns = apply_filters('acfe/admin_settings/columns', $columns);
        
        return $columns;
        
    }
    
    
    /**
     * get_fields
     *
     * Retrieve the prepared settings of a category
     * Settings which can't be displayed are removed (see prepare_setting())
     *
     * @param $category
     *
     * @return array
     */
    function get_fields($category){
        
        // vars
        $fields = array();
        $rows = acfe_query_settings_fields(array('category' => $category));
        
        // loop rows
        foreach($rows as $row){
            
            // prepare
            $field = $this->prepare_setting($row);
            
            // setting can be displayed
            if($field){
                $fields[] = $field;
            }
            
        }
        
        return $fields;
        
    }
    
    
    /**
     * validate_setting
     *
     * Merge the setting with the default arguments
     *
     * @param $setting
     *
     * @return array
     */
    function validate_setting($setting){
        
        $setting = wp_parse_args($setting, array(
            'label'         => '',
            'name'          => '',
            'type'          => '',
            'description'   => '',
            'format'        => '',
            'category'      => '',
            'pro'           => false,
            'default'       => '',
            'updated'       => '',
            'diff'          => false,
        ));
        
        return $setting;
        
    }
    
    
    /**
     * prepare_setting
     *
     * Prepare a setting for render: format the default & registered values, and flag local code changes
     *
     * @param $setting
     *
     * @return array|false false when the setting requires ACFE Pro, or doesn't exist in the installed ACF version
     */
    function prepare_setting($setting){
        
        // validate
        $setting = $this->validate_setting($setting);
        
        // vars
        $name = $setting['name'];
        
        // acfe pro setting
        if($setting['pro'] && (!defined('ACFE_PRO') || !ACFE_PRO)){
            return false;
        }
        
        // setting doesn't exist in the installed acf version
        if(!array_key_exists($name, $this->defaults)){
            return false;
        }
        
        // vars
        $default = acf_maybe_get($this->defaults, $name);
        $updated = acf_maybe_get($this->updated, $name);
        
        // array emptied by local code
        if($setting['format'] === 'array' && empty($updated) && $default !== $updated){
            $updated = array(__('(empty)', 'acfe'));
        }
        
        // format values
        $setting['default'] = $this->format_value($default, $setting);
        $setting['updated'] = $this->format_value($updated, $setting);
        
        // changed by local code
        if($this->has_local_code($name)){
            
            $setting['updated'] .= '<span class="acfe-settings-local">' . esc_html__('(Local code)', 'acfe') . '</span>';
            $setting['diff'] = true;
            
        }
        
        // filter
        $setting = apply_filters('acfe/admin_settings/prepare_setting', $setting);
        
        return $setting;
        
    }
    
    
    /**
     * format_value
     *
     * Format a setting value as html
     * true_false: check icon. text: one line per value (comma separated string or array), nested arrays as json, booleans and null as text
     *
     * @param $value
     * @param $setting
     *
     * @return string
     */
    function format_value($value, $setting){
        
        // true false
        if($setting['type'] === 'true_false'){
            return $value ? '<span class="dashicons dashicons-saved"></span>' : '<span class="dashicons dashicons-no-alt"></span>';
        }
        
        // empty
        if(empty($value)){
            return '<span class="dashicons dashicons-no-alt"></span>';
        }
        
        // comma separated string
        if(!is_array($value)){
            $value = explode(',', $value);
        }
        
        // vars
        $html = '';
        
        // loop values
        foreach($value as $key => $row){
            
            // nested array
            if(is_array($row)){
                $row = wp_json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                
            // boolean
            }elseif(is_bool($row)){
                $row = $row ? 'true' : 'false';
                
            // null
            }elseif($row === null){
                $row = 'null';
            }
            
            // associative array
            if(!is_numeric($key)){
                $row = "{$key} = {$row}";
            }
            
            $html .= '<div class="acf-js-tooltip acfe-settings-text" title="' . esc_attr($row) . '"><code>' . esc_html($row) . '</code></div>';
            
        }
        
        return $html;
        
    }
    
    
    /**
     * has_local_code
     *
     * Check if the setting value was changed by local code (acf_update_setting() or acf/settings/{name} filter)
     *
     * @param $name
     *
     * @return bool
     */
    function has_local_code($name){
        
        // vars
        $default = acf_maybe_get($this->defaults, $name);
        $updated = acf_maybe_get($this->updated, $name);
        $local = $default !== $updated;
        
        // filter
        $local = apply_filters('acfe/admin_settings/has_local_code', $local, $name);
        
        return $local;
        
    }
    
}

// instantiate
acf_new_instance('acfe_admin_settings_ui');

endif;