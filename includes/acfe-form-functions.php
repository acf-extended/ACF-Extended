<?php

if(!defined('ABSPATH')){
    exit;
}

/**
 * acfe_get_pretty_forms
 *
 * Similar to acf_get_pretty_post_types() but for ACFE Forms
 * Used in the Forms field type
 *
 * @param array $allowed
 *
 * @return array
 */
function acfe_get_pretty_forms($allowed = array()){
    
    $forms = acfe_get_module('form')->get_items();
    $choices = array();
    
    foreach($forms as $item){
        
        // fallback to name if empty title
        $item['title'] = !empty($item['title']) ? $item['title'] : $item['name'];
        
        if(empty($allowed) || in_array($item['name'], $allowed, true)){
            $choices[ $item['name'] ] = $item['title'];
        }
        
    }

    return $choices;

}


/**
 * acfe_get_form_token
 *
 * Decrypt and verify the submitted form token (_acf_form)
 *
 * - the token must be encrypted for the "acfe_form" context: tokens encrypted for another use are rejected
 * - the token expires after the acfe/form/token_ttl filter (one day by default, like the form nonce)
 * - internal keys are kept: the issue time and the render args (the form before it was loaded)
 *
 * @return array|false
 */
function acfe_get_form_token(){

    // get token
    $token = acf_maybe_get_POST('_acf_form');

    // invalid token
    if(empty($token) || !is_string($token)){
        return false;
    }

    // decrypt
    $token = wp_unslash($token);
    $form = acfe_decrypt($token, 'acfe_form');

    // invalid token (altered, another context...)
    if(!is_string($form)){
        return false;
    }

    // decode
    $form = json_decode($form, true);

    // invalid form
    if(empty($form) || !is_array($form)){
        return false;
    }

    // missing issue time
    if(!isset($form['_acfe_token_issued_at']) || !is_numeric($form['_acfe_token_issued_at'])){
        return false;
    }

    /**
     * acfe/form/token_ttl
     *
     * How long a form token remains valid after the form was rendered, in seconds
     * A non positive value rejects every token
     *
     * @param int $ttl
     */
    $ttl = apply_filters('acfe/form/token_ttl', DAY_IN_SECONDS);
    $ttl = (int) $ttl;

    // vars
    $age = time() - (int) $form['_acfe_token_issued_at'];

    // expired token
    if($ttl <= 0 || $age >= $ttl){
        return false;
    }

    // return token
    return $form;

}


/**
 * acfe_get_form_sent
 *
 * Get the submitted form from the form token (_acf_form), without internal keys
 *
 * @return array|false
 */
function acfe_get_form_sent(){

    // get token
    $form = acfe_get_form_token();

    // invalid token
    if(!$form){
        return false;
    }

    // remove internal keys
    unset($form['_acfe_token_issued_at']);
    unset($form['_acfe_render_args']);
    
    // return form
    return $form;

}


/**
 * acfe_is_form_success
 *
 * Check if a form was submitted and validated in the current request
 *
 * The form token alone is not enough: it is public and sent without nonce by anyone
 * The submission is recorded by acfe_module_form_front::save_post() once the nonce and the validation passed
 *
 * @param false $args
 *
 * @return bool
 */
function acfe_is_form_success($args = false){
    
    // acf pro is not loaded: acfe forms are not available
    if(!acfe_is_acf()){
        return false;
    }
    
    // get submitted form
    $form = acf_get_form_data('acfe/form/submitted');
    
    // no form found
    if(empty($form)){
        return false;
    }
    
    // argument
    if($args){
        
        // name
        if(is_string($args)){
            
            // compare
            return acfe_get($form, 'name') === $args;
            
        // array
        }elseif(is_array($args)){
            
            // cleanup keys that are subject to change (via hook or template tag)
            unset($form['settings'], $form['attributes'], $form['validation'], $form['success'], $form['render'], $form['uniqid'], $form['cid'], $form['map'], $form['render_id']);
            unset($args['settings'], $args['attributes'], $args['validation'], $args['success'], $args['render'], $args['uniqid'], $args['cid'], $args['map'], $args['render_id']);
            
            // compare
            return $form === $args;
            
        }
        
    }
    
    // return
    return true;
    
}


/**
 * acfe_get_form_actions
 *
 * Retrieve all actions output
 *
 * @return array
 */
function acfe_get_form_actions(){
    
    // get actions
    $actions = acf_get_form_data('acfe/form/actions');
    $actions = acfe_as_array($actions);
    
    // return
    return $actions;
    
}

/**
 * acfe_get_form_action
 *
 * Retrieve the latest action output
 *
 * @param      $path
 * @param null $default
 *
 * @return false|mixed|string|null
 */
function acfe_get_form_action($path = null, $default = null){
    
    // get actions
    $actions = acfe_get_form_actions();
    
    // no action
    if(empty($actions)){
        return $default;
    }
    
    // get last action
    $action = end($actions);
    
    // get by action by path
    if(!empty($path)){
        $action = acfe_get($actions, $path, $default);
    }
    
    return $action;
    
}


/**
 * acfe_enqueue_form
 *
 * Enqueue ACF scripts and append missing data when form is loaded with ajax
 *
 * @return void
 */
function acfe_enqueue_form(){
    
    // enqueue acf scripts
    acf_enqueue_scripts(array(
        'uploader' => true, // uploader for WYSIWYG field
    ));
    
    // append missing data
    acf_set_form_data('screen', 'acfe_form');
    acf_set_form_data('post_id', acfe_get_post_id());
    acf_set_form_data('validation', true);
    
}


/**
 * acfe_form_format_value
 *
 * @param $raw_value
 * @param $field
 * @param $deprecated
 *
 * @return mixed
 */
function acfe_form_format_value($raw_value, $field, $deprecated = null){
    
    // deprecated backwards compatibility
    if($deprecated !== null){
        $field = $deprecated; // second argument was $post_id
        acfe_deprecated_function('acfe_form_format_value($raw_value, $field, $deprecated) 3rd argument', '0.8.8', 'pass field array as 2nd argument');
    }
    
    // vars
    $form = acfe_get_context('form');
    $post_id = $form['post_id'];
    
    // check & delete store
    // this fix an issue where different group subfields with same name will output same value
    // this is because group subfields have singular name. ie: 'textarea' instead of 'group_textarea'
    $store = acf_get_store('values');
    if($store->has("{$post_id}:{$field['name']}:formatted")){
        $store->remove("{$post_id}:{$field['name']}:formatted");
    }
    
    // default format value
    $value = acf_format_value($raw_value, $post_id, $field);
    
    // filters
    $value = apply_filters("acfe/form/format_value", $value, $raw_value, $post_id, $field, $form);
    
    // return
    return $value;
    
}


/**
 * _acfe_form_format_value_variations
 *
 * @hook acfe/form/format_value
 */
add_filter('acfe/form/format_value', '_acfe_form_format_value_variations', 9, 5);
function _acfe_form_format_value_variations($value, $raw_value, $post_id, $field, $form){
    
    $value = apply_filters("acfe/form/format_value/form={$form['name']}",  $value, $raw_value, $post_id, $field, $form);
    $value = apply_filters("acfe/form/format_value/type={$field['type']}", $value, $raw_value, $post_id, $field, $form);
    $value = apply_filters("acfe/form/format_value/key={$field['key']}",   $value, $raw_value, $post_id, $field, $form);
    $value = apply_filters("acfe/form/format_value/name={$field['name']}", $value, $raw_value, $post_id, $field, $form);

    // format object/array value into a string
    $format_array = function($value) use(&$format_array){

        // format object value
        if(is_object($value)){
            $value = (array) $value;
        }
        
        // bail early
        if(!is_array($value)){
            return $value;
        }
        
        // vars
        $return = array();
        
        // loop value
        foreach($value as $i => $v){
            $return[] = (!is_numeric($i) ? "$i: " : '') . $format_array($v);
        }
        
        return implode(', ', $return);
        
    };

    // format array
    $value = $format_array($value);
    
    // return
    return $value;

}


/**
 * acfe_form_restrict_inputs
 *
 * Restrict $_POST['acf'] and $_FILES['acf'] to the fields the form rendered, in place
 * Front-end equivalent of acf_restrict_save_input(), used by acf on admin screens
 *
 * - top level keys must be in a field list signed for the form render id (acf 6.8.11 field lists,
 *   or the acfe_compatibility_acf_6811 backward compatibility), or allowed by the acfe/form/allowed_field_keys filter
 * - the field must exist when restricting: unknown fields and empty keys are removed
 * - container values are restricted to their sub fields keys with acfe_form_restrict_input()
 *
 * Values are never modified, only keys are removed (like acf_restrict_save_input())
 *
 * @param array $form
 */
function acfe_form_restrict_inputs($form){

    // vars
    $render_id = acfe_get($form, 'render_id');
    $keys = acfe_form_get_allowed_field_keys($form);
    $allowed = array_flip($keys);

    // restrict values
    if(isset($_POST['acf'])){

        // vars
        $values = is_array($_POST['acf']) ? $_POST['acf'] : array();
        $restricted = array();

        // loop submitted keys
        foreach($values as $key => $value){

            // vars
            $key = (string) $key;

            // rendered and known field: restrict its sub values
            // other keys are removed:
            // - empty key: acf_get_field('') can resolve a field
            // - not rendered (basic uploader nonces acf[{field_key}_file_nonce] too: acf reads them from $_REQUEST)
            // - unknown field: its value can't be validated nor restricted
            //   acf containers save sub fields posted by name when the field is resolved later in the request
            if($key !== '' && isset($allowed[ $key ]) && ($field = acf_get_field($key))){
                $restricted[ $key ] = acfe_form_restrict_input($value, $field, $form);
            }

        }

        // update
        $_POST['acf'] = $restricted;

    }

    // uploads write back into $_POST['acf']
    acfe_restrict_uploaded_field_keys($keys);

    // basic uploader nonces are signed for the form render id (acf 6.8.11+)
    acfe_set_upload_render_ids($render_id);

}


/**
 * acfe_form_restrict_input
 *
 * Restrict a submitted field value to what the form rendered, before validation and save
 * Container fields (group, clone, repeater, flexible content) remove the keys that are not their sub fields keys
 * (sub fields posted by name, junk keys, invalid rows...), then restrict each sub field value
 *
 * acf validation only reads sub fields by key, while acf save falls back to their name. Restricted values
 * are validated and saved the same way
 *
 * Values are never modified, only keys are removed. Row keys are kept, as acf builds error inputs from them
 *
 * @param mixed $value submitted value
 * @param array $field
 * @param array $form
 *
 * @return mixed
 */
function acfe_form_restrict_input($value, $field, $form){
    return apply_filters("acfe/form/restrict_input", $value, $field, $form);
}


/**
 * _acfe_form_restrict_input_variations
 *
 * @hook acfe/form/restrict_input
 */
add_filter('acfe/form/restrict_input', '_acfe_form_restrict_input_variations', 9, 3);
function _acfe_form_restrict_input_variations($value, $field, $form){
    
    // variations
    $value = apply_filters("acfe/form/restrict_input/form={$form['name']}",   $value, $field, $form);
    $value = apply_filters("acfe/form/restrict_input/type={$field['type']}",  $value, $field, $form);
    $value = apply_filters("acfe/form/restrict_input/name={$field['_name']}", $value, $field, $form);
    $value = apply_filters("acfe/form/restrict_input/key={$field['key']}",    $value, $field, $form);
    
    return $value;
    
}


/**
 * acfe_form_get_allowed_field_keys
 *
 * Retrieve the top level keys the form submission accepts: field keys of the lists signed for the form render id
 *
 * Fields rendered outside acf_render_fields() (custom html, acf_render_field_wrap() alone, javascript...)
 * must be allowed with the acfe/form/allowed_field_keys filter
 *
 * @param array $form
 *
 * @return array
 */
function acfe_form_get_allowed_field_keys($form){
    
    // vars
    $render_id = acfe_get($form, 'render_id');
    $keys = array();
    
    // verified rendered keys
    // a form rendered without render id (before this check existed) accepts no key
    if(is_string($render_id) && $render_id !== ''){
        
        $lists = acf_maybe_get_POST('_acf_fields');
        $lists = wp_unslash($lists);
        $keys = acfe_get_verified_field_keys($lists, array($render_id));
        
    }
    
    // filters
    $keys = apply_filters("acfe/form/allowed_field_keys",                      $keys, $form);
    $keys = apply_filters("acfe/form/allowed_field_keys/form={$form['name']}", $keys, $form);
    
    // normalize (a filter may return non scalar values)
    $keys = acfe_normalize_field_keys($keys);
    
    return $keys;
    
}


/**
 * acfe_validate_form_attachments
 *
 * Check the attachment ids submitted in a file, image or gallery field of a form
 * A field only accepts an attachment the user could select:
 * - an attachment loaded in the form when it was rendered
 * - an attachment of the media library when the user can upload files (wp uploader)
 *
 * New uploads (basic uploader) are posted as file attributes strings, validated by acf
 *
 * @param mixed $value submitted value
 * @param array $form
 *
 * @return bool
 */
function acfe_validate_form_attachments($value, $form){
    
    // vars
    $values = acfe_as_array($value);
    $loaded = null;
    
    // loop values
    foreach($values as $attachment_id){
        
        // nested value: never posted by the field
        // acf_idval() returns the nested array as is
        if(is_array($attachment_id) || is_object($attachment_id)){
            return false;
        }
        
        // new upload (file attributes) or empty value
        if(!is_numeric($attachment_id)){
            continue;
        }
        
        // vars
        $attachment_id = (int) $attachment_id;
        
        // get loaded attachments once
        if($loaded === null){
            $loaded = acfe_get_form_loaded_attachments($form);
        }
        
        // loaded in the form
        if(in_array($attachment_id, $loaded, true)){
            continue;
        }
        
        // media library
        if(current_user_can('upload_files') && get_post_type($attachment_id) === 'attachment'){
            continue;
        }
        
        // not allowed
        return false;
        
    }
    
    // return
    return true;
    
}


/**
 * acfe_form_get_choice_key
 *
 * Returns the choice key matching a submitted value, or null when the value is not a choice
 *
 * When kses ran on the submitted values (see acfe_module_form_front::save_post()), a choice key containing "&" or "<"
 * was submitted as its kses version ("a&b" became "a&amp;b"): that version matches the original key, which is also
 * the value the actions write
 *
 * @param mixed $value
 * @param array $choices
 *
 * @return int|string|null
 */
function acfe_form_get_choice_key($value, $choices){
    
    // vars
    $choices = acfe_as_array($choices);
    
    // nested value: never a choice
    if(!is_scalar($value)){
        return null;
    }
    
    // compare as strings, like array_diff() (a float key would be truncated to an integer)
    $value = (string) $value;
    
    // exact key
    if(array_key_exists($value, $choices)){
        return $value;
    }
    
    // kses didn't run on the submitted values (ajax validation, kses disabled with unfiltered_html)
    if(!acf_get_form_data('acfe/form/kses')){
        return null;
    }
    
    // loop keys
    foreach(array_keys($choices) as $key){
        
        // kses version of the key
        $kses_key = acfe_kses_post_deep($key);
        
        // found
        if((string) $kses_key === (string) $value){
            return $key;
        }
        
    }
    
    // not a choice
    return null;
    
}


/**
 * acfe_get_form_loaded_attachments
 *
 * Retrieve the attachment ids loaded in the file, image and gallery fields when the form was rendered
 * The values come from the form map, saved in the encrypted form token: they were displayed to the user
 *
 * @param array $form
 *
 * @return int[]
 */
function acfe_get_form_loaded_attachments($form){
    
    // vars
    $map = acfe_get($form, 'map', array());
    $map = acfe_as_array($map);
    $values = array();
    
    // loop map
    foreach($map as $field_key => $setting){
        
        // loaded value
        if(is_array($setting) && isset($setting['value'])){
            $values[ $field_key ] = $setting['value'];
        }
        
    }
    
    // vars
    $attachments = array();
    
    // walk values
    _acfe_walk_form_loaded_attachments($values, $attachments);
    
    // return
    return $attachments;
    
}


/**
 * _acfe_walk_form_loaded_attachments
 *
 * Collect the attachment ids of file, image and gallery values, in nested values too (repeater rows, group sub fields...)
 *
 * @param array $values
 * @param int[] $attachments
 */
function _acfe_walk_form_loaded_attachments($values, &$attachments){
    
    // loop values
    foreach($values as $key => $value){
        
        // vars
        $field = false;
        
        // field key
        if(is_string($key) && acf_is_field_key($key)){
            
            // get field
            $field = acf_get_field($key);
            
            // seamless clone composite key: {clone_key}_{field_key}
            if(!$field){
                
                $pos = strrpos($key, 'field_');
                
                if($pos > 0){
                    $sub_key = substr($key, $pos);
                    $field = acf_get_field($sub_key);
                }
                
            }
            
        }
        
        // file, image or gallery value
        if($field && in_array($field['type'], array('file', 'image', 'gallery'), true)){
            
            // a single attachment array (formatted value)
            if(is_array($value) && isset($value['ID'])){
                $value = array($value);
            }
            
            // vars
            $ids = acfe_as_array($value);
            
            // loop ids
            foreach($ids as $id){
                
                // attachment array
                if(is_array($id)){
                    $id = acfe_get($id, 'ID');
                }
                
                if(is_numeric($id)){
                    $attachments[] = (int) $id;
                }
                
            }
            
            continue;
            
        }
        
        // nested values
        if(is_array($value)){
            _acfe_walk_form_loaded_attachments($value, $attachments);
        }
        
    }
    
}


/**
 * acfe_import_form
 *
 * @param $args
 *
 * @return array|mixed|WP_Error
 */
function acfe_import_form($args){
    
    // json string
    if(is_string($args)){
        $args = json_decode($args, true);
    }
    
    // validate array
    if(!is_array($args) || empty($args)){
        return new WP_Error('acfe_import_form_invalid_input', __("Input is invalid: Must be a json string or an array."));
    }
    
    // module
    $module = acfe_get_module('form');
    
    /**
     * single item
     *
     * array(
     *     'title' => 'My Form',
     *     'acfe_form_name' => 'my-form',
     *     'acfe_form_actions' => array(...)
     * )
     */
    if(isset($args['title'])){
        
        $args = array(
            $args
        );
        
    }
    
    // vars
    $result = array();
    
    // loop
    foreach($args as $key => $item){
        
        // prior 0.9
        // old import had name as key
        if(!is_numeric($key) && !isset($item['name'])){
            $item['name'] = $key;
        }
        
        // name still missing
        // retrieve from old key acfe_form_name
        if(!isset($item['name'])){
            $item['name'] = acfe_get($item, 'acfe_form_name');
        }
        
        // search database for existing item
        $post = $module->get_item_post($item['name']);
        if($post){
            $item['ID'] = $post->ID;
        }
        
        // import item
        $item = $module->import_item($item);
        
        $return = array(
            'success' => true,
            'post_id' => $item['ID'],
            'message' => 'Form "' . get_the_title($item['ID']) . '" successfully imported.',
        );
        
        $result[] = $return;
        
    }
    
    if(count($result) === 1){
        $result = $result[0];
    }
    
    return $result;
    
}