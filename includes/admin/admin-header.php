<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_admin_header')):

class acfe_admin_header{
    
    // vars
    public $headerbar = array();
    
    /**
     * construct
     */
    function __construct(){
        
        add_action('in_admin_header',           array($this, 'in_admin_header'), 20);
        add_action('admin_head',                array($this, 'admin_head'));
        add_action('admin_enqueue_scripts',     array($this, 'admin_enqueue_add_icon'));
        add_action('admin_enqueue_scripts',     array($this, 'admin_enqueue_wpcontent_padding'));

    }


    /**
     * in_admin_header
     *
     * Add global navigation for any acf version (including before ACF 6.0)
     *
     * @return void
     */
    function in_admin_header(){

        // acfe internal page only
        if(!acfe_is_internal_page('acfe')){
            return;
        }

        // safeguard: only load when global navigation is NOT already loaded
        // this function is declared in /advanced-custom-fields-pro/includes/admin/views/global/navigation.php
        if(function_exists('acf_print_menu_section')){
            return;
        }

        // screen child of post_type=acf-field-group already include the global navigation
        // example: edit-tags.php?taxonomy=acf-field-group-category&post_type=acf-field-group
        // example: edit.php?post_type=acf-field-group&page=acfe-settings
        $screen = get_current_screen();
        if($screen && $screen->post_type === 'acf-field-group'){
            return;
        }

        // get view
        acf_get_view(acfe_get_global_navigation_path());

    }


    /**
     * admin_head
     *
     * Remove the ACF headerbar on ACFE modules, and display the ACFE one with ACF 6.0+
     *
     */
    function admin_head(){

        // acf 6.0+
        if(!acfe_is_acf('6.0')){
            return;
        }

        // acfe internal post type
        if(acfe_is_internal_post_type('acfe')){

            // remove the acf headerbar global/header.php
            // without it, acf renders its own headerbar on any post type object
            global $acf_page_title;
            $acf_page_title = '';

            $this->post_type_headerbar();

        // acfe internal taxonomy
        }elseif(acfe_is_internal_taxonomy('acfe')){

            // remove the acf headerbar global/header.php
            // without it, acf renders its own headerbar on any post type object
            global $acf_page_title;
            $acf_page_title = '';

            $this->taxonomy_headerbar();

        // acfe internal page (settings)
        }elseif(acfe_is_internal_page('acfe')){

            $this->page_headerbar();

        }

    }


    /**
     * admin_enqueue_add_icon
     *
     * Add "+" icon for internal acfe post types admin header
     *
     * @return void
     */
    function admin_enqueue_add_icon(){

        // acf 6.0+
        if(!acfe_is_acf('6.0')){
            return;
        }

        // acfe internal page only
        if(!acfe_is_internal_page('acfe')){
            return;
        }

        // get icon url
        $icon = acf_get_url('assets/images/icons/icon-add.svg');

        // generate css
        $css = '';
        $css .= ".acf-icon.acf-icon-plus{";
        $css .= "-webkit-mask-image: url({$icon});";
        $css .= "mask-image: url({$icon});";
        $css .= "}";

        // add inline css
        wp_add_inline_style('acf-extended-admin', $css);

    }


    /**
     * admin_enqueue_wpcontent_padding
     *
     * ACF 6.8.12 removed the -20px margin of the global navigation and headerbar
     * We need to put it back for acfe internal pages
     *
     * @return void
     */
    function admin_enqueue_wpcontent_padding(){

        // acf 6.8.12+
        if(!acfe_is_acf('6.8.12')){
            return;
        }

        // acfe internal page only
        if(!acfe_is_internal_page('acfe')){
            return;
        }

        // generate css
        // same paddings as wp core #wpcontent: 20px, 10px below 782px
        $css = '';
        $css .= "#wpwrap #wpcontent{padding-left:0;}";
        $css .= "#wpwrap #wpbody{padding-left:20px;}";
        $css .= ".rtl #wpwrap #wpcontent{padding-right:0;}";
        $css .= ".rtl #wpwrap #wpbody{padding-left:0;padding-right:20px;}";
        $css .= "@media screen and (max-width:782px){";
        $css .= "#wpwrap #wpbody{padding-left:10px;}";
        $css .= ".rtl #wpwrap #wpbody{padding-left:0;padding-right:10px;}";
        $css .= "}";

        // add inline css
        wp_add_inline_style('acf-extended-admin', $css);

    }
    
    
    /**
     * page_headerbar
     *
     * ACFE internal pages (settings): native WP page title, without button
     */
    function page_headerbar(){
        
        // page title registered with add_submenu_page()
        $title = get_admin_page_title();
        
        // enable
        $this->enable_headerbar($title);
        
    }
    
    
    /**
     * post_type_headerbar
     *
     * List screen: same title and add new button as the native WP title
     * Edit & add screens: native WP title and a save changes button
     */
    function post_type_headerbar(){

        $screen = get_current_screen();
        
        // get post type object
        $object = get_post_type_object($screen->post_type);
        
        // edit & add screens
        if($screen->base === 'post'){
            
            // title
            $title = $object->labels->edit_item;
            
            if($screen->action === 'add'){
                $title = $object->labels->add_new_item;
            }
            
            // enable with save changes button
            $this->enable_headerbar($title, false, 'post');
            return;
            
        }
        
        // add new button
        $button = false;
        
        if(current_user_can($object->cap->create_posts)){
            
            $button = array(
                'label' => $object->labels->add_new, // same label as the acf headerbar
                'url'   => admin_url("post-new.php?post_type={$screen->post_type}"),
                'class' => '',
            );
            
        }
        
        // enable
        $this->enable_headerbar($object->labels->name, $button);
        
    }
    
    
    /**
     * taxonomy_headerbar
     *
     * List screen: same title and add new button as the native WP title
     * Edit screen: native WP title and a save changes button
     */
    function taxonomy_headerbar(){

        $screen = get_current_screen();
        
        // get taxonomy object
        $object = get_taxonomy($screen->taxonomy);
        
        // edit screen with save changes button
        // term.php shares the 'edit-{taxonomy}' screen id with the list
        if($screen->base === 'term'){
            $this->enable_headerbar($object->labels->edit_item, false, 'edittag');
            return;
        }
        
        // add new button
        // only with the enhanced term ui, which binds this class to toggle the add term form
        // the enhanced term ui then skips its own button (see acfe_enhanced_ui_term::terms_footer())
        $button = false;
        
        if(acf_get_setting('acfe/modules/ui') && acf_get_setting('acfe/modules/term_ui') && current_user_can($object->cap->edit_terms)){
            
            $button = array(
                'label' => $object->labels->add_new_item,
                'url'   => '#',
                'class' => 'acfe-bt-admin-button-add',
            );
            
        }
        
        // enable
        $this->enable_headerbar($object->labels->name, $button);
        
    }
    
    
    /**
     * enable_headerbar
     *
     * Display the ACF 6.0+ headerbar (white banner with the title and the add new or save changes button)
     * The native WP title is hidden with the 'acfe-headerbar' body class (see admin-header.css)
     *
     * @param $title
     * @param $button  add new link (list screens)
     * @param $form    form id submitted by the save changes button (edit screens)
     */
    function enable_headerbar($title, $button = false, $form = false){
        
        // set headerbar
        $this->headerbar = array(
            'title'  => $title,
            'button' => $button,
            'form'   => $form,
        );
        
        // add marker for the enhanced term ui
        acf_enable_filter('acfe/acf_headerbar');
        
        // hooks
        add_filter('admin_body_class', array($this, 'headerbar_body_class'));
        add_action('in_admin_header',  array($this, 'render_headerbar'), 20); // after the acf navigation (priority 10)
        
    }
    
    
    /**
     * headerbar_body_class
     *
     * @param $classes
     *
     * @return string
     */
    function headerbar_body_class($classes){
        
        $classes .= ' acfe-headerbar';
        
        return $classes;
        
    }
    
    
    /**
     * render_headerbar
     *
     * Same markup as advanced-custom-fields-pro/includes/admin/views/global/header.php
     */
    function render_headerbar(){
        
        // edit screens
        if($this->headerbar['form']){
            $this->render_headerbar_editor();
            return;
        }
        
        // vars
        $title = $this->headerbar['title'];
        $button = $this->headerbar['button'];
        $class = 'acf-btn acf-btn-sm';
        
        // button class
        if(!empty($button['class'])){
            $class .= " {$button['class']}";
        }
        
        ?>
        <div class="acf-headerbar">
            
            <h1 class="acf-page-title"><?php echo esc_html($title); ?></h1>
            
            <?php if($button){ ?>
                <a href="<?php echo esc_url($button['url']); ?>" class="<?php echo esc_attr($class); ?>"><i class="acf-icon acf-icon-plus"></i><?php echo esc_html($button['label']); ?></a>
            <?php } ?>
        
        </div>
        <?php
        
    }
    
    
    /**
     * render_headerbar_editor
     *
     * Same markup as advanced-custom-fields-pro/includes/admin/views/global/form-top.php
     * Without the 'submitpost' id, already used by the WP publish metabox
     */
    function render_headerbar_editor(){
        
        // vars
        $title = $this->headerbar['title'];
        $form = $this->headerbar['form'];
        
        // button attributes
        $atts = array(
            'form'  => $form,
            'class' => 'acf-btn acf-publish',
            'type'  => 'submit',
        );
        
        // post: same name as the publish metabox main button (see wp-admin/includes/meta-boxes.php)
        // use the global post, as acfe_module_post::admin_enqueue_scripts() sets its status to 'publish'
        // get_post() would return a fresh copy with the real status (acf-disabled)
        if($form === 'post'){
            
            global $post;
            $atts['name'] = 'publish';
            
            if($post && in_array($post->post_status, array('publish', 'future', 'private'), true)){
                $atts['name'] = 'save';
            }
            
        }
        
        ?>
        <div class="acf-headerbar acf-headerbar-field-editor">
            <div class="acf-headerbar-inner">
                
                <div class="acf-headerbar-content">
                    <h1 class="acf-page-title"><?php echo esc_html($title); ?></h1>
                </div>
                
                <div class="acf-headerbar-actions">
                    <button <?php echo acf_esc_attrs($atts); ?>><?php _e('Save Changes'); ?></button>
                </div>
            
            </div>
        </div>
        <?php
        
    }
    
}

acf_new_instance('acfe_admin_header');

endif;
