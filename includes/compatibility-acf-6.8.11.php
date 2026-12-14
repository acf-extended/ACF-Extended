<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_compatibility_acf_6811')):

class acfe_compatibility_acf_6811{

    // vars
    var $stack = array();
    var $depth = 0;
    var $keys = array();


    /**
     * construct
     *
     * Backward compatibility of the acf 6.8.11 field lists, for older acf versions
     *
     * acf 6.8.11+ outputs the signed list of rendered top level field keys when acf_render_fields() is called
     * with a render id (5th argument). Older acf versions ignore that argument: during a form render (marker set
     * by start()), the keys of the fields rendered by acf_render_fields() are collected, then render_list()
     * outputs one signed list for the form
     *
     * acf/pre_render_fields and acf/render_fields wrap each acf_render_fields() call, acf/render_field only runs
     * for fields that acf/prepare_field didn't cancel. Fields rendered outside acf_render_fields()
     * (acf_render_field_wrap() alone...) are not collected, like acf 6.8.11 doesn't list them for the form
     *
     * Every hook returns early on acf 6.8.11+: the backward compatibility only runs on older acf versions
     */
    function __construct(){

        // form render
        add_filter('acfe/form/prepare_form',        array($this, 'prepare_form'), 0);
        add_filter('acfe/form/prepare_form',        array($this, 'prepare_form_after'), 999);
        add_action('acfe/form/render_after_fields', array($this, 'render_after_fields'), 999);
        add_action('acfe/form/render_after_form',   array($this, 'render_after_form'), 999);

        // fields render
        add_filter('acf/pre_render_fields',         array($this, 'pre_render_fields'), 0);
        add_action('acf/render_fields',             array($this, 'after_render_fields'), 999);
        add_action('acf/render_field',              array($this, 'collect_key'), 0);

    }


    /**
     * prepare_form
     *
     * acfe/form/prepare_form:0
     *
     * Set the form render id marker before the form is prepared: prepare_form renders the {render:field_xxx} tags
     * of a custom render
     *
     * @param $form
     *
     * @return mixed
     */
    function prepare_form($form){

        // acf 6.8.11+
        if(acfe_is_acf('6.8.11')){
            return $form;
        }

        // vars
        $render_id = acfe_get($form, 'render_id', false);

        // set marker
        $this->start($render_id);

        return $form;

    }


    /**
     * prepare_form_after
     *
     * acfe/form/prepare_form:999
     *
     * The form won't be rendered (prepare_form returned false): remove the marker
     *
     * @param $form
     *
     * @return mixed
     */
    function prepare_form_after($form){

        // acf 6.8.11+
        if(acfe_is_acf('6.8.11')){
            return $form;
        }

        // form not rendered
        if(!$form){
            $this->stop();
        }

        return $form;

    }


    /**
     * render_after_fields
     *
     * acfe/form/render_after_fields:999
     *
     * Output the signed list of the fields rendered by the form, inside the form element
     *
     * @param $form
     */
    function render_after_fields($form){

        // acf 6.8.11+
        if(acfe_is_acf('6.8.11')){
            return;
        }

        $this->render_list();

    }


    /**
     * render_after_form
     *
     * acfe/form/render_after_form:999
     *
     * Remove the marker once the form is rendered
     *
     * @param $form
     */
    function render_after_form($form){

        // acf 6.8.11+
        if(acfe_is_acf('6.8.11')){
            return;
        }

        $this->stop();

    }


    /**
     * start
     *
     * Set the form render id marker, which signs the list of the fields rendered by the form
     * A form can be rendered inside another form (success message): stop() restores the previous marker
     *
     * @param string $render_id
     */
    function start($render_id){

        // vars
        $previous = acf_get_form_data('acfe/form/render_id');

        // save previous marker
        $this->stack[] = $previous;

        // set marker
        acf_set_form_data('acfe/form/render_id', $render_id);

        // reset collected keys
        if(is_string($render_id) && $render_id !== ''){
            $this->keys[ $render_id ] = array();
        }

    }


    /**
     * stop
     *
     * Remove the form render id marker and restore the previous one
     */
    function stop(){

        // vars
        $render_id = acf_get_form_data('acfe/form/render_id');
        $previous = array_pop($this->stack);

        // remove collected keys
        if(is_string($render_id) && isset($this->keys[ $render_id ])){
            unset($this->keys[ $render_id ]);
        }

        // restore previous marker
        acf_set_form_data('acfe/form/render_id', $previous);

    }


    /**
     * render_list
     *
     * Output the signed list of the fields collected for the current form render id
     */
    function render_list(){

        // vars
        $render_id = acf_get_form_data('acfe/form/render_id');

        // no form render
        if(!is_string($render_id) || $render_id === '' || !isset($this->keys[ $render_id ])){
            return;
        }

        // output
        $this->output_list($this->keys[ $render_id ], $render_id);

    }


    /**
     * pre_render_fields
     *
     * acf/pre_render_fields:0
     *
     * @param $fields
     *
     * @return mixed
     */
    function pre_render_fields($fields){

        // acf 6.8.11+
        if(acfe_is_acf('6.8.11')){
            return $fields;
        }

        $this->depth++;

        return $fields;

    }


    /**
     * after_render_fields
     *
     * acf/render_fields:999
     */
    function after_render_fields(){

        // acf 6.8.11+
        if(acfe_is_acf('6.8.11')){
            return;
        }

        $this->depth--;

    }


    /**
     * collect_key
     *
     * acf/render_field:0
     *
     * Collect the top level key a field rendered by acf_render_fields() is submitted under, during a form render
     * Nested fields (repeater rows...) return an empty key, group and clone sub fields return the container key
     *
     * @param $field
     */
    function collect_key($field){

        // acf 6.8.11+ or outside acf_render_fields()
        if(acfe_is_acf('6.8.11') || $this->depth <= 0){
            return;
        }

        // vars
        $render_id = acf_get_form_data('acfe/form/render_id');

        // no form render
        if(!is_string($render_id) || $render_id === '' || !isset($this->keys[ $render_id ])){
            return;
        }

        // vars
        $key = acfe_get_field_root_key($field);

        if($key !== ''){
            $this->keys[ $render_id ][] = $key;
        }

    }


    /**
     * output_list
     *
     * Output the hidden input listing the top level field keys of a render, signed for the current user and the render id
     *
     * Copy of acf 6.8.11 _acf_render_field_list()
     *
     * @param $keys
     * @param $render_id
     */
    function output_list($keys, $render_id){

        // vars
        $keys = array_map('strval', $keys);
        $keys = array_unique($keys);
        $list = array();

        // loop keys
        // commas and pipes delimit the list
        foreach($keys as $key){

            if($key !== '' && strpbrk($key, ',|') === false){
                $list[] = $key;
            }

        }

        // nothing to sign
        if(!$list || !is_string($render_id) || $render_id === ''){
            return;
        }

        // vars
        sort($list);
        $csv = implode(',', $list);
        $action = $this->get_nonce_action($render_id, $csv);
        $nonce = wp_create_nonce($action);

        // input
        acf_hidden_input(array(
            'name'  => "_acf_fields[{$render_id}][]",
            'value' => "{$csv}|{$nonce}",
        ));

    }


    /**
     * get_verified_keys
     *
     * Retrieve the top level field keys from the submitted field lists that verify for any of the render ids
     *
     * Copy of acf 6.8.11 acf_get_verified_field_keys()
     *
     * @param $lists
     * @param $render_ids
     *
     * @return array
     */
    function get_verified_keys($lists, $render_ids){

        // vars
        $keys = array();

        // invalid lists
        if(!is_array($lists)){
            return $keys;
        }

        // vars
        $render_ids = array_map('strval', $render_ids);
        $render_ids = array_unique($render_ids);

        // loop render ids
        foreach($render_ids as $render_id){

            // no list for this render id
            if($render_id === '' || empty($lists[ $render_id ]) || !is_array($lists[ $render_id ])){
                continue;
            }

            // loop lists
            foreach($lists[ $render_id ] as $field_list){

                $list_keys = $this->get_list_keys($field_list, $render_id);
                $keys = array_merge($keys, $list_keys);

            }

        }

        // unique
        $keys = array_unique($keys);
        $keys = array_values($keys);

        return $keys;

    }


    /**
     * get_list_keys
     *
     * Retrieve the keys of a submitted field list ("key1,key2|nonce") if it verifies for the render id
     *
     * Copy of acf 6.8.11 _acf_get_verified_list_keys()
     *
     * @param $field_list
     * @param $render_id
     *
     * @return array
     */
    function get_list_keys($field_list, $render_id){

        // vars
        $pos = is_string($field_list) ? strrpos($field_list, '|') : false;

        // invalid list
        if(!$pos){
            return array();
        }

        // vars
        $csv = substr($field_list, 0, $pos);
        $nonce = substr($field_list, $pos + 1);
        $action = $this->get_nonce_action($render_id, $csv);

        // invalid nonce
        if(!wp_verify_nonce($nonce, $action)){
            return array();
        }

        return explode(',', $csv);

    }


    /**
     * get_nonce_action
     *
     * Retrieve the nonce action that signs a list of rendered field keys
     *
     * Copy of acf 6.8.11 _acf_get_field_list_nonce_action()
     *
     * @param $render_id
     * @param $csv
     *
     * @return string
     */
    function get_nonce_action($render_id, $csv){

        // vars
        $hash = hash('sha256', $csv);

        return "acf/fields/{$render_id}/{$hash}";

    }

}

acf_new_instance('acfe_compatibility_acf_6811');

endif;


/**
 * acfe_get_verified_field_keys
 *
 * Retrieve the top level field keys from submitted field lists that verify for any of the given render ids
 * A verified key proves the server rendered that field for the current user and render id
 *
 * $lists = acf_maybe_get_POST('_acf_fields');
 * $lists = wp_unslash($lists);
 * $keys = acfe_get_verified_field_keys($lists, array($form['render_id']));
 *
 * @param mixed $lists      submitted lists, indexed by render id
 * @param array $render_ids
 *
 * @return array
 */
function acfe_get_verified_field_keys($lists, $render_ids){

    // vars
    $render_ids = acfe_as_array($render_ids);

    // acf 6.8.11+
    if(acfe_is_acf('6.8.11')){
        return acf_get_verified_field_keys($lists, $render_ids);
    }

    // older acf versions
    return acf_get_instance('acfe_compatibility_acf_6811')->get_verified_keys($lists, $render_ids);

}


/**
 * acfe_get_field_root_key
 *
 * Retrieve the top level key a field input is submitted under, relative to a base prefix
 * Seamless clone sub fields are submitted under the clone key. Nested fields (repeater rows...) return an empty string
 *
 * Copy of acf 6.8.11 acf_get_field_root_key()
 *
 * @param array  $field field array, before acf_prepare_field() (or a rendered field, which keeps its prefix)
 * @param string $base  base input prefix
 *
 * @return string
 */
function acfe_get_field_root_key($field, $base = 'acf'){

    // acf 6.8.11+
    if(acfe_is_acf('6.8.11')){
        return acf_get_field_root_key($field, $base);
    }

    // vars
    $prefix = isset($field['prefix']) ? $field['prefix'] : 'acf';

    // invalid prefix
    if(!is_string($prefix) || $base === ''){
        return '';
    }

    // submitted under its own key
    if($prefix === $base){
        return empty($field['key']) ? '' : (string) $field['key'];
    }

    // submitted under its container key: {base}[{key}]
    $pattern = '/^' . preg_quote($base, '/') . '\[([^\]]+)\]$/';

    if(preg_match($pattern, $prefix, $matches)){
        return $matches[1];
    }

    return '';

}


/**
 * acfe_normalize_field_keys
 *
 * Normalize a list of field keys, typically after a filter: drop non scalar and empty values, cast to strings, remove duplicates
 *
 * Copy of acf 6.8.11 acf_normalize_field_keys()
 *
 * @param mixed $keys
 *
 * @return array
 */
function acfe_normalize_field_keys($keys){

    // acf 6.8.11+
    if(acfe_is_acf('6.8.11')){
        return acf_normalize_field_keys($keys);
    }

    // vars
    $keys = (array) $keys;
    $keys = array_filter($keys, 'is_scalar');
    $keys = array_map('strval', $keys);
    $keys = array_filter($keys);
    $keys = array_unique($keys);
    $keys = array_values($keys);

    return $keys;

}


/**
 * acfe_restrict_uploaded_field_keys
 *
 * Restrict $_FILES['acf'] to the given top level keys, in place
 * Uploads write the attachment id back into $_POST['acf'], so they must be restricted to the same keys
 *
 * Copy of acf 6.8.11 acf_restrict_uploaded_field_keys()
 *
 * @param array $keys allowed top level keys
 */
function acfe_restrict_uploaded_field_keys($keys){

    // acf 6.8.11+
    if(acfe_is_acf('6.8.11')){
        acf_restrict_uploaded_field_keys($keys);
        return;
    }

    // no files
    if(!isset($_FILES['acf'])){
        return;
    }

    // invalid files
    if(!is_array($_FILES['acf'])){
        $_FILES['acf'] = array();
        return;
    }

    // vars
    $keys = acfe_normalize_field_keys($keys);
    $keys = array_flip($keys);

    // loop file attributes (name, type, tmp_name, error, size)
    foreach($_FILES['acf'] as $attribute => $branches){
        $_FILES['acf'][ $attribute ] = is_array($branches) ? array_intersect_key($branches, $keys) : array();
    }

}


/**
 * acfe_set_upload_render_ids
 *
 * Set the render ids that basic uploader nonces are verified against in this save
 *
 * Alias of acf 6.8.11 acf_set_upload_render_ids(). Older acf versions don't bind basic uploader nonces
 * to a render id: nothing to set
 *
 * Empty or non string render ids are ignored. Without any valid render id nothing is set, so acf keeps
 * its default verification (post id, submitted field lists)
 *
 * @param array $render_ids
 */
function acfe_set_upload_render_ids($render_ids){

    // vars
    $render_ids = acfe_as_array($render_ids);
    $valid = array();

    // loop render ids
    foreach($render_ids as $render_id){

        if(is_string($render_id) && $render_id !== ''){
            $valid[] = $render_id;
        }

    }

    // acf 6.8.11+
    if($valid && acfe_is_acf('6.8.11')){
        acf_set_upload_render_ids($valid);
    }

}
