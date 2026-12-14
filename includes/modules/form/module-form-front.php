<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_module_form_front')):

class acfe_module_form_front{
    
    /**
     * construct
     */
    function __construct(){
        
        add_action('acf/validate_save_post',         array($this, 'validate_save_post'), 1);
        add_filter('acf/form/skip_ajax_grant_check', array($this, 'skip_ajax_grant_check'), 10, 2);
        add_action('wp',                             array($this, 'save_post'));
        
    }
    
    
    /**
     * validate_save_post
     *
     * acf/validate_save_post:1
     */
    function validate_save_post(){

        // get form
        $form = $this->get_form_submission();
        if(!$form){
            return;
        }

        // restrict submitted values to the rendered fields
        // runs before acf validation (priority 5), so validation and save read the same values
        acfe_form_restrict_inputs($form);

        // set form data
        // used in validation with acfe_add_validation_error()
        acf_set_form_data('acfe/form', $form);
        acf_set_form_data('post_id', $form['post_id']);

        // tags context
        acfe_add_context('form', $form);
        acfe_add_context('method', 'validate');
        
        // setup meta
        // field keys only, never used as literal meta
        // acf may be missing when the form only renders fields without inputs (message, tab...)
        $values = acf_maybe_get($_POST, 'acf');
        $values = wp_unslash($values);
        $values = acfe_filter_values($values);
        acfe_setup_meta($values, 'acfe/form/validation', true);

        // validate form
        do_action("acfe/form/validate_form", $form);
        
        // reset
        acfe_reset_meta();
        
    }
    
    
    /**
     * skip_ajax_grant_check
     *
     * acf/form/skip_ajax_grant_check
     *
     * ACF 6.8.13+ restriction is skipped for a valid form submission only: validate_save_post() restricts the values
     * on the next priority with acfe_form_restrict_inputs(), like on submit.
     *
     * @param bool  $skip
     * @param array $context
     *
     * @return bool
     */
    function skip_ajax_grant_check($skip, $context){
        
        // acfe form screen only
        if($skip || acfe_get($context, 'screen') !== 'acfe_form'){
            return $skip;
        }
        
        // valid form submission
        // restricted by validate_save_post()
        $form = $this->get_form_submission();
        if($form){
            $skip = true;
        }
        
        return $skip;
        
    }
    
    
    /**
     * save_post
     *
     * wp
     */
    function save_post(){

        // get form
        $form = $this->get_form_submission();
        if(!$form){
            return;
        }

        // default acf
        if(empty($_POST['acf'])){
            $_POST['acf'] = array();
        }
        
        // run kses on all acf data
        if($form['settings']['kses'] || !acf_allow_unfiltered_html()){
            
            // kses expects unslashed data
            $_POST['acf'] = acfe_kses_post_deep(wp_unslash($_POST['acf']));
            $_POST['acf'] = wp_slash($_POST['acf']); // slash data back
            
            // the choices validation also accepts the kses version of the choice keys
            // see acfe_form_get_choice_key()
            acf_set_form_data('acfe/form/kses', true);
            
        }
        
        // should show errors and die
        $show_errors = apply_filters("acfe/form/submit_show_errors", true, $form);

        // validate save post
        // pass via $this->validate_save_post()
        $valid = acf_validate_save_post($show_errors);

        // consume the nonce
        acf_verify_nonce('acfe_form');

        // invalid form
        if(!$valid){
            return;
        }
        
        // valid submission, acfe_is_form_success() relies on this flag
        acf_set_form_data('acfe/form/submitted', $form);

        // set form data
        acf_set_form_data('acfe/form', $form);
        acf_set_form_data('post_id', $form['post_id']);

        // tags context
        acfe_add_context('form', $form);
        acfe_add_context('method', 'submit');
        
        // track the attachments uploaded by this submission
        // actions can safely delete them, see acfe_get_form_uploaded_files()
        acf_set_form_data('acfe/form/uploaded_files', array());
        add_action('add_attachment', array($this, 'add_uploaded_file'));
        
        // files uploaded by the submission are private until an action attaches them to a post
        // see private_uploaded_file() and inherit_uploaded_file()
        $private_uploads = apply_filters("acfe/form/private_uploads", true, $form);
        if($private_uploads){
            add_filter('wp_insert_attachment_data', array($this, 'private_uploaded_file'), 10, 2);
        }
        
        // remove save post action
        add_filter('acf/pre_update_value', '__return_false', 99);
    
        // upload files but do not save post
        acf_save_post(false);
        
        // restore save post action
        remove_filter('acf/pre_update_value', '__return_false', 99);
        
        // stop tracking uploads
        remove_action('add_attachment', array($this, 'add_uploaded_file'));
        remove_filter('wp_insert_attachment_data', array($this, 'private_uploaded_file'), 10);

        // restrict again: uploads write attachment ids back into $_POST['acf'] at the $_FILES path
        acfe_form_restrict_inputs($form);

        // reset files to avoid duplicate upload
        $_FILES = array();
        
        // remove shortcode temporarly
        // https://github.com/elementor/elementor/issues/10998
        // https://github.com/Yoast/wordpress-seo/issues/14643
        remove_shortcode('acfe_form');
        
        // setup meta
        // field keys only, never used as literal meta
        $values = $_POST['acf'];
        $values = wp_unslash($values);
        $values = acfe_filter_values($values);
        acfe_setup_meta($values, 'acfe/form/submit', true);
    
        // uploaded files attached to a post by an action follow that post visibility
        add_filter('wp_insert_attachment_data', array($this, 'inherit_uploaded_file'), 10, 2);
        add_action('added_post_meta',           array($this, 'attach_uploaded_thumbnail'), 10, 4);
        add_action('updated_post_meta',         array($this, 'attach_uploaded_thumbnail'), 10, 4);
        
        // submit form
        do_action("acfe/form/submit_form", $form);
        
        // submit_success
        do_action("acfe/form/submit_success", $form);
        
        // stop following uploaded files
        remove_filter('wp_insert_attachment_data', array($this, 'inherit_uploaded_file'), 10);
        remove_action('added_post_meta',           array($this, 'attach_uploaded_thumbnail'), 10);
        remove_action('updated_post_meta',         array($this, 'attach_uploaded_thumbnail'), 10);
        
        // reset
        acfe_reset_meta();
        
        // re-add shortcode
        add_shortcode('acfe_form', array(acf_get_instance('acfe_module_form_shortcode'), 'render_shortcode'));
        
        // prevent refresh
        add_action('wp_print_footer_scripts', array($this, 'prevent_refresh'));
        
    }
    
    
    /**
     * add_uploaded_file
     *
     * add_attachment
     *
     * Record an attachment uploaded by the current submission
     * Hooked only while the submitted files are uploaded, see save_post()
     *
     * @param $attachment_id
     */
    function add_uploaded_file($attachment_id){
        
        // get files
        $files = acfe_get_form_uploaded_files();
        
        // append file
        $files[] = (int) $attachment_id;
        
        // update files
        acf_set_form_data('acfe/form/uploaded_files', $files);
        
    }
    
    
    /**
     * private_uploaded_file
     *
     * wp_insert_attachment_data
     *
     * WordPress treats an attachment with the inherit status and no parent as published:
     * listed by /wp/v2/media and reachable from its attachment page. A file uploaded by a submission
     * is never meant to be public on its own, so it is created private (still served by
     * wp_get_attachment_url() and listed in the media library)
     * Hooked only while the submitted files are uploaded, see save_post()
     *
     * @param $data
     * @param $postarr
     *
     * @return array
     */
    function private_uploaded_file($data, $postarr){
        
        // new attachment only
        if(empty($postarr['ID'])){
            $data['post_status'] = 'private';
        }
        
        return $data;
        
    }
    
    
    /**
     * inherit_uploaded_file
     *
     * wp_insert_attachment_data
     *
     * acf_connect_attachment_to_post() sets the parent of an uploaded file saved on a post:
     * switch it back to inherit, so it follows the post visibility (public post: public file, draft: hidden)
     * Hooked only while the actions run, see save_post()
     *
     * @param $data
     * @param $postarr
     *
     * @return array
     */
    function inherit_uploaded_file($data, $postarr){
        
        // vars
        $files = acfe_get_form_uploaded_files();
        $attachment_id = acf_maybe_get($postarr, 'ID');
        $attachment_id = (int) $attachment_id;
        
        // uploaded file of this submission attached to a post
        if(in_array($attachment_id, $files, true) && $data['post_status'] === 'private' && !empty($data['post_parent'])){
            $data['post_status'] = 'inherit';
        }
        
        return $data;
        
    }
    
    
    /**
     * attach_uploaded_thumbnail
     *
     * added_post_meta, updated_post_meta
     *
     * set_post_thumbnail() only writes _thumbnail_id: attach an uploaded file used as featured image
     * to its post, like the file and image fields do
     * Hooked only while the actions run, see save_post()
     *
     * @param $meta_id
     * @param $object_id
     * @param $meta_key
     * @param $meta_value
     */
    function attach_uploaded_thumbnail($meta_id, $object_id, $meta_key, $meta_value){
        
        // bail early
        if($meta_key !== '_thumbnail_id'){
            return;
        }
        
        // vars
        $files = acfe_get_form_uploaded_files();
        $attachment_id = (int) $meta_value;
        
        // uploaded file of this submission
        if(in_array($attachment_id, $files, true)){
            acf_connect_attachment_to_post($attachment_id, $object_id);
        }
        
    }


    /**
     * prepare_args
     *
     * @param $form
     *
     * @return array
     */
    function prepare_args($form){

        // allow name/ID
        if(!is_array($form)){
            $form = is_numeric($form) ? array('ID' => $form) : array('name' => $form);
        }

        // cast as array
        $form = acfe_as_array($form);

        // sanitize lowercase id
        if(isset($form['id'])){
            $form['ID'] = acf_extract_var($form, 'id');
        }

        // return
        return $form;

    }


    /**
     * validate_args
     *
     * @param $form
     *
     * @return mixed
     */
    function validate_args($form){

        // cleanup vars
        acf_extract_vars($form, array('label', 'modified', 'local', 'local_file', '_valid'));

        // add post id
        if(!isset($form['post_id'])){
            $form['post_id'] = acfe_get_post_id();
        }

        // add uniqid
        if(!isset($form['uniqid'])){
            $form['uniqid'] = acf_uniqid("acfe_form_{$form['name']}");
        }

        // add cid (visible in the DOM)
        if(!isset($form['cid'])){
            $form['cid'] = uniqid();
        }

        // add render id
        // signs the list of rendered fields (acf_render_fields() render_id argument, acfe_compatibility_acf_6811 before acf 6.8.11)
        // never accepted from args
        $form['render_id'] = 'acfe_form/' . wp_generate_uuid4();

        // add map
        if(!isset($form['map'])){
            $form['map'] = array();
        }

        // return
        return $form;

    }


    /**
     * get_form
     *
     * @param $form
     *
     * @return array|false
     */
    function get_form($form){

        // prepare args
        $form = $this->prepare_args($form);

        // get registered form
        $item = acfe_get_module('form')->get_item($form);
        if(!$item){
            return false;
        }

        // cleanup args (use registered item ID & name)
        acf_extract_vars($form, array('ID', 'name'));

        // parse args
        $form = acfe_parse_args_r($form, $item);

        // validate args
        $form = $this->validate_args($form);

        // return
        return $form;
    
    }


    /**
     * get_any_form
     *
     * @param $args
     *
     * @return array|mixed
     */
    function get_any_form($args){

        // try get registered form first
        $form = $this->get_form($args);
        if($form){
            return $form;
        }

        // prepare args
        $form = $this->prepare_args($args);

        // use default item args
        $form = acfe_get_module('form')->validate_item($form);

        // validate args
        $form = $this->validate_args($form);

        // return
        return $form;

    }
    
    
    /**
     * render_form
     *
     * @param $form
     */
    function render_form($form){
        
        // render args: the form before it is loaded
        // so template tags and actions values are applied only once
        $render_args = $form;
        
        // reset js data (the same cid can be rendered again in the same request)
        $this->reset_data($form);
        
        // tags context
        acfe_add_context('form', $form);
        acfe_add_context('method', 'load');
        
        // load form
        $form = apply_filters('acfe/form/load_form', $form);
        
        // validate
        if(!$form || empty($form['active'])){
            $this->reset_data($render_args);
            return;
        }
        
        // update context
        // used in prepare_field_attributes() & prepare_field_values()
        acfe_add_context('form', $form);
        
        // enqueue acf
        acf_enqueue_scripts();
        
        // js data
        $data = acfe_get_form_data($form);

        $data = wp_parse_args($data, array(
            'cid'               => $form['cid'],
            'name'              => $form['name'],
            'id'                => $form['ID'],
            'field_class'       => $form['attributes']['fields']['class'],
            'hide_error'        => $form['validation']['hide_error'],
            'hide_unload'       => $form['validation']['hide_unload'],
            'hide_revalidation' => $form['validation']['hide_revalidation'],
            'error_position'    => $form['validation']['errors_position'],
            'error_class'       => $form['validation']['errors_class'],
            'messages'          => $form['validation']['messages'],
            'scroll'            => $form['success']['scroll'],
            'hide_form'         => $form['success']['hide_form'],
            'success'           => false,
        ));
        
        // filters
        $data = apply_filters("acfe/form/set_form_data", $data, $form);
        
        // set js data
        // a filter can return false to remove it
        if($data){
            acfe_set_form_data($form, $data);
        }else{
            $this->reset_data($form);
        }
        
        // override acf.data.post_id
        add_action('wp_print_footer_scripts', array($this, 'override_acf_post_id'), 9);
        
        // render success only once
        // this allows to render the same form within the success message with [acfe_form]
        // do not execute in ajax so form displayed in success message using ajax submission doesn't display success twice
        if(acfe_is_form_success($form) && !acf_did('acfe/form/success') && !acf_is_ajax()){
            
            // render success
            $this->render_success($form);
            
            // add success class
            $form['attributes']['form']['class'] .= !empty($form['attributes']['form']['class']) ? ' ' : '';
            $form['attributes']['form']['class'] .= '-success';
            
            // hide form
            if($form['success']['hide_form']){
                return;
            }
            
        }
        
        // prepare form
        $form = apply_filters("acfe/form/prepare_form", $form);
        
        // validate
        if(!$form){
            return;
        }
        
        // add render args to the form token (render_before_form)
        // removed by acfe_get_form_sent()
        $form['_acfe_render_args'] = $render_args;
        
        // hooks
        do_action("acfe/form/render_before_form",   $form);
        do_action("acfe/form/render_before_fields", $form);
        do_action("acfe/form/render_fields",        $form);
        do_action("acfe/form/render_after_fields",  $form);
        
        if($form['attributes']['submit']){
            do_action("acfe/form/render_submit",    $form);
        }
        
        do_action("acfe/form/render_after_form",    $form);
        
    }
    
    
    /**
     * render_success
     *
     * @param $form
     *
     * @return void
     */
    function render_success($form){
        
        // posted values only after a valid form submission, see save_post()
        $setup_meta = !acfe_is_local_meta() && !empty($_POST['acf']) && acfe_is_form_success();
        
        if($setup_meta){

            // field keys only, never used as literal meta
            $values = $_POST['acf'];
            $values = wp_unslash($values);
            $values = acfe_filter_values($values);
            acfe_setup_meta($values, 'acfe/form/success', true);

        }
        
        // apply tags
        // wysiwyg is formatted later with acf_the_content filter in render_success()
        // escape shortcodes: acf_the_content runs [embed] even when the shortcode setting is disabled
        acfe_apply_tags($form['success']['wrapper'], array('context' => 'display'));
        acfe_apply_tags($form['success']['message'], array('context' => 'display', 'unformat' => 'wysiwyg', 'escape_shortcodes' => true));
        
        // hook
        do_action('acfe/form/render_success', $form);
        
        if($setup_meta){
            acfe_reset_meta();
        }
        
    }


    /**
     * get_form_submission
     *
     * @return array|false
     */
    function get_form_submission(){

        // get nonce
        $nonce = acf_maybe_get_POST('_acf_nonce');

        // verify nonce
        if(!acfe_is_front() || !$nonce || !wp_verify_nonce($nonce, 'acfe_form')){
            return false;
        }

        // get form
        $form = acfe_get_form_sent();
        if(!$form){
            return false;
        }

        // the form item was trashed or deleted after the form was rendered
        // local items (php, json) have no id
        $form_id = acfe_get($form, 'ID', 0);
        $form_id = (int) $form_id;

        if($form_id > 0){

            $status = get_post_status($form_id);

            if(!in_array($status, array('publish', 'acf-disabled'), true)){
                return false;
            }

        }

        // return
        return $form;

    }
    
    
    /**
     * get_data
     *
     * Get the form js data (acf.data.acfe.forms)
     *
     * @param $form
     * @param $path
     * @param $default
     *
     * @return mixed
     */
    function get_data($form, $path = null, $default = null){
        
        // no cid
        if(!$form['cid']){
            return $default;
        }

        return acfe_get_localize_data("forms.{$form['cid']}" . ($path ? ".{$path}" : ''), $default);
        
    }
    
    
    /**
     * set_data
     *
     * Set the form js data (acf.data.acfe.forms)
     *
     * set_data($form, array('key' => 'value')) replaces the form data
     * set_data($form, 'key.sub', 'value') sets the value at the path
     *
     * @param $form
     * @param $path
     * @param $value
     *
     * @return void
     */
    function set_data($form, $path = null, $value = null){
        
        // no cid
        if(!$form['cid']){
            return;
        }
        
        // whole form data
        if(is_array($path)){
            $value = $path;
            $path = null;
        }
        
        acfe_set_localize_data("forms.{$form['cid']}" . ($path ? ".{$path}" : ''), $value);
        
    }
    
    
    /**
     * reset_data
     *
     * Remove the form js data
     *
     * @param $form
     *
     * @return void
     */
    function reset_data($form){
        
        if($form['cid']){
            acfe_unset_localize_data("forms.{$form['cid']}");
        }
        
    }
    
    
    /**
     * override_acf_post_id
     *
     * wp_print_footer_scripts
     *
     * Override acf.data.post_id to use page id and not form post_id
     * Multiple acfe_form() in a WP_Query loop will assign acf.data.post_id to the last post
     *
     * @return void
     */
    function override_acf_post_id(){
        
        // only once
        if(!acf_did('acfe/form/override_acf_post_id')){
            acf_set_form_data('post_id', acfe_get_post_id());
        }
        
    }
    
    
    /**
     * prevent_refresh
     *
     * wp_print_footer_scripts
     *
     * Avoid multiple submissions on page refresh
     *
     * @return void
     */
    function prevent_refresh(){
        ?>
        <script>
        if(window.history.replaceState){
            window.history.replaceState(null, null, window.location.href);
        }
        </script>
        <?php
    }


    /**
     * get_form_validation
     *
     * @deprecated
     *
     * @return array|false
     */
    function get_form_validation(){
        return $this->get_form_submission();
    }
    
    
    /**
     * get_form_data
     *
     * @deprecated
     *
     * @return array|false
     */
    function get_form_data(){
        return acfe_get_form_sent();
    }
    
    
}

acf_new_instance('acfe_module_form_front');

endif;

/**
 * acfe_form
 *
 * @param $form
 */
function acfe_form($form = array()){

    // get form
    $form = acfe_get_any_form($form);

    // render form
    acf_get_instance('acfe_module_form_front')->render_form($form);

}

/**
 * acfe_form_shortcode
 *
 * @param $form
 */
function acfe_form_shortcode($form = array()){

    // get form
    $form = acfe_get_form($form);
    if(!$form){
        return;
    }

    // render form
    acf_get_instance('acfe_module_form_front')->render_form($form);
}


/**
 * acfe_get_form
 *
 * @param $form
 *
 * @return mixed
 */
function acfe_get_form($form = array()){
    return acf_get_instance('acfe_module_form_front')->get_form($form);
}


/**
 * acfe_get_any_form
 *
 * @param $form
 *
 * @return mixed
 */
function acfe_get_any_form($form = array()){
    return acf_get_instance('acfe_module_form_front')->get_any_form($form);
}


/**
 * acfe_get_form_data
 *
 * Get the form js data (acf.data.acfe.forms)
 *
 * @param $form
 * @param $path
 * @param $default
 *
 * @return mixed
 */
function acfe_get_form_data($form, $path = null, $default = null){
    return acf_get_instance('acfe_module_form_front')->get_data($form, $path, $default);
}


/**
 * acfe_set_form_data
 *
 * Set the form js data (acf.data.acfe.forms)
 *
 * @param $form
 * @param $path
 * @param $value
 *
 * @return void
 */
function acfe_set_form_data($form, $path = null, $value = null){
    acf_get_instance('acfe_module_form_front')->set_data($form, $path, $value);
}


/**
 * acfe_get_form_uploaded_files
 *
 * Get the attachment ids uploaded by the current form submission
 *
 * @return array
 */
function acfe_get_form_uploaded_files(){
    $files = acf_get_form_data('acfe/form/uploaded_files');
    return acfe_as_array($files);
}