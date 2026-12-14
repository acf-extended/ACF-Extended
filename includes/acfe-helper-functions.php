<?php

if(!defined('ABSPATH')){
    exit;
}

/**
 * acfe_verify_ajax
 *
 * Backport for ACF < 6.3.2
 * This is a copy of acf_verify_ajax() from ACF 6.8.10
 *
 * Returns true if the current AJAX request is valid.
 * It's action will also allow WPML to set the lang and avoid AJAX get_posts issues
 *
 * @since   5.2.3
 *
 * @param string  $nonce               The nonce to check.
 * @param string  $action              The action of the nonce.
 * @param boolean $action_is_field     If the action is a field, modify the action to match validate the field type.
 * @param string  $expected_field_type Optional field type the resolved field must be when $action_is_field is true. Prevents a nonce minted for one field type from being accepted by an AJAX handler that expects a different one. Defaults to empty (no type validation).
 * @return boolean
 */
function acfe_verify_ajax($nonce = '', $action = '', $action_is_field = false, $expected_field_type = ''){
    
    // Bail early if we don't have a nonce to check.
    if(empty($nonce) && empty($_REQUEST['nonce'])){
        return false;
    }
    
    // Build the action if we're trying to validate a specific field nonce.
    if($action_is_field){
        if(!acf_is_field_key($action)){
            return false;
        }
        
        $field = acf_get_field($action);
        
        if(empty($field['type'])){
            return false;
        }
        
        if(!empty($expected_field_type) && $field['type'] !== $expected_field_type){
            return false;
        }
        
        $action = 'acf_field_' . $field['type'] . '_' . $action;
    }
    
    $nonce_to_check = ! empty($nonce) ? $nonce : $_REQUEST['nonce'];
    $nonce_action   = ! empty($action) ? $action : 'acf_nonce';
    
    // Bail if nonce can't be verified.
    if(!wp_verify_nonce(sanitize_text_field($nonce_to_check), $nonce_action)){
        return false;
    }
    
    // Action for 3rd party customization (WPML).
    do_action('acf/verify_ajax');
    
    return true;
}


/**
 * acfe_add_validation_error
 *
 * Similar to acf_add_validation_error() but allows to use field name or field key
 * With only one argument, it is the message of a general error: acfe_add_validation_error('My error')
 *
 * @param string $selector field name or key, empty for a general error
 * @param string $message
 *
 * @return mixed
 */
function acfe_add_validation_error($selector = '', $message = ''){
    
    // general error: acfe_add_validation_error('message')
    if(func_num_args() === 1){
        $message = $selector;
        $selector = '';
    }
    
    $instance = acf_get_instance('ACFE_Validation_Error');
    
    return $instance->add_error($selector, $message);
    
}


/**
 * acfe_is_dev
 *
 * Check if the developer mode is enabled
 *
 * @return bool
 */
function acfe_is_dev(){
    
    // deprecated
    if(defined('ACFE_dev')){
        
        acfe_deprecated_constant('ACFE_dev', '0.8.8.7', 'ACFE_DEV');
        return ACFE_dev;
        
    }
    
    return acf_get_setting('acfe/dev', false) || (defined('ACFE_DEV') && ACFE_DEV);
    
}

/**
 * acfe_is_super_dev
 *
 * Only for awesome developers!
 *
 * @return bool
 */
function acfe_is_super_dev(){
    
    // deprecated
    if(defined('ACFE_super_dev')){
    
        acfe_deprecated_constant('ACFE_super_dev', '0.8.8.7', 'ACFE_SUPER_DEV');
        return ACFE_super_dev;
        
    }
    
    return acf_get_setting('acfe/super_dev', false) || (defined('ACFE_SUPER_DEV') && ACFE_SUPER_DEV);
    
}

/**
 * acfe_is_post_type_reserved
 *
 * Check if the post type is reserved
 *
 * @param $post_type
 *
 * @return bool
 */
function acfe_is_post_type_reserved($post_type){

    // sanitize post type as it will be stored
    $post_type = sanitize_key($post_type);

    // restricted post types
    $reserved = acfe_get_setting('reserved_post_types', array());
    
    // compare
    return in_array($post_type, $reserved);
    
}

/**
 * acfe_is_post_type_reserved_dev
 *
 * Check if the post type is reserved in dev mode
 *
 * @param $post_type
 *
 * @return bool
 */
function acfe_is_post_type_reserved_dev($post_type){

    return !acfe_is_super_dev() && acfe_is_post_type_reserved($post_type);
    
}

/**
 * acfe_is_taxonomy_reserved
 *
 * Check if the taxonomy is reserved
 *
 * @param $taxonomy
 *
 * @return bool
 */
function acfe_is_taxonomy_reserved($taxonomy){

    // sanitize taxonomy as it will be stored
    $taxonomy = sanitize_key($taxonomy);

    // restricted post types
    $reserved = acfe_get_setting('reserved_taxonomies', array());
    
    // compare
    return in_array($taxonomy, $reserved);
    
}

/**
 * acfe_is_taxonomy_reserved_dev
 *
 * Check if the taxonomy is reserved in dev mode
 *
 * @param $taxonomy
 *
 * @return bool
 */
function acfe_is_taxonomy_reserved_dev($taxonomy){

    return !acfe_is_super_dev() && acfe_is_taxonomy_reserved($taxonomy);
    
}

/**
 * acfe_update_setting
 *
 * Similar to acf_update_setting() but with the 'acfe' prefix
 *
 * @param $name
 * @param $value
 *
 * @return mixed
 */
function acfe_update_setting($name, $value){
    return acf_update_setting("acfe/{$name}", $value);
}

/**
 * acfe_append_setting
 *
 * Similar to acf_append_setting() but with the 'acfe' prefix
 *
 * @param $name
 * @param $value
 *
 * @return mixed
 */
function acfe_append_setting($name, $value){
    return acf_append_setting("acfe/{$name}", $value);
}

/**
 * acfe_get_setting
 *
 * Similar to acf_get_setting() but with the 'acfe' prefix
 *
 * @param      $name
 * @param null $value
 *
 * @return mixed
 */
function acfe_get_setting($name, $value = null){
    return acf_get_setting("acfe/{$name}", $value);
}

/**
 * acfe_unarray
 *
 * Retrieve and return only the first value of an array
 *
 * @param $val
 *
 * @return false|mixed
 */
function acfe_unarray($val){
    
    if(is_array($val)){
        return reset($val);
    }
    
    return $val;
}


/**
 * acfe_maybe_unserialize
 *
 * Same as maybe_unserialize() but never instantiates objects
 * Serialized objects are returned as __PHP_Incomplete_Class instances
 * Mirrors acf_maybe_unserialize() (ACF 6.1+) for older ACF versions
 *
 * @param mixed $data
 *
 * @return mixed
 */
function acfe_maybe_unserialize($data){
    
    // not serialized
    if(!is_serialized($data)){
        return $data;
    }
    
    // trim, like maybe_unserialize()
    $data = trim($data);
    
    // never instantiate objects (php 7.0+)
    if(PHP_VERSION_ID >= 70000){
        return @unserialize($data, array('allowed_classes' => false));
    }
    
    // php 5.6: unserialize() has no options argument
    return @unserialize($data);
    
}


/**
 * acfe_encrypt
 *
 * Encrypt and authenticate a string, bound to a context
 * A token encrypted for one context can't be decrypted for another (domain separation)
 *
 * Uses acf_encrypt() on acf 6.8.10+ (context argument added in 6.8.10, HMAC in 6.8.7), otherwise a copy
 * of its algorithm (AES-256-CBC + HMAC-SHA256), so tokens are the same with every acf version
 *
 * $token = acfe_encrypt(json_encode($data), 'acfe_form');
 *
 * @param string $data
 * @param string $context
 *
 * @return string|false
 */
function acfe_encrypt($data, $context){

    // acf 6.8.10+
    if(acfe_is_acf('6.8.10')){
        return acf_encrypt($data, $context);
    }

    // openssl required (no unauthenticated fallback)
    if(!function_exists('openssl_encrypt')){
        return false;
    }

    // vars
    $key = wp_hash("acf_encrypt|{$context}");
    $mac_key = wp_hash("acf_encrypt_mac|{$context}");
    $iv_length = openssl_cipher_iv_length('aes-256-cbc');
    $iv = openssl_random_pseudo_bytes($iv_length);

    if($iv === false){
        return false;
    }

    // encrypt
    $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);

    if($encrypted === false){
        return false;
    }

    // authenticate
    $payload = "{$encrypted}::{$iv}";
    $hmac = hash_hmac('sha256', "{$context}|{$payload}", $mac_key, true);

    return base64_encode($payload . $hmac);

}


/**
 * acfe_decrypt
 *
 * Decrypt a string encrypted with acfe_encrypt() for the same context
 * Returns false when the token is malformed, altered or encrypted for another context
 *
 * Uses acf_decrypt() on acf 6.8.10+, otherwise a copy of its algorithm
 *
 * @param string $data
 * @param string $context
 *
 * @return string|false
 */
function acfe_decrypt($data, $context){

    // invalid token
    if(!is_string($data)){
        return false;
    }

    // acf 6.8.10+
    if(acfe_is_acf('6.8.10')){
        return acf_decrypt($data, $context);
    }

    // openssl required
    if(!function_exists('openssl_decrypt')){
        return false;
    }

    // decode
    $raw = base64_decode($data, true);

    if($raw === false || strlen($raw) <= 32){
        return false;
    }

    // vars
    $key = wp_hash("acf_encrypt|{$context}");
    $mac_key = wp_hash("acf_encrypt_mac|{$context}");
    $hmac = substr($raw, -32);
    $payload = substr($raw, 0, -32);
    $expected = hash_hmac('sha256', "{$context}|{$payload}", $mac_key, true);

    // altered token or another context
    if(!hash_equals($expected, $hmac)){
        return false;
    }

    // malformed payload
    if(strpos($payload, '::') === false){
        return false;
    }

    // decrypt
    list($encrypted, $iv) = explode('::', $payload, 2);

    return openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);

}


/**
 * acfe_get_ip
 *
 * @return mixed
 */
function acfe_get_ip(){
    
    // default
    $ip = false;
    
    // try cloudflare first
    if(!empty($_SERVER['HTTP_CF_CONNECTING_IP'])){
        $ip = filter_var(wp_unslash($_SERVER['HTTP_CF_CONNECTING_IP']), FILTER_VALIDATE_IP);
        
    // http client
    }elseif(!empty($_SERVER['HTTP_CLIENT_IP'])){
        $ip = filter_var(wp_unslash($_SERVER['HTTP_CLIENT_IP']), FILTER_VALIDATE_IP);
        
    // proxy pass
    }elseif(!empty($_SERVER['HTTP_X_FORWARDED_FOR'])){
        
        // can include more than 1 ip, first is the public one.
        $ips = explode(',', wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']));
        
        if(is_array($ips)){
            $ip = filter_var($ips[0], FILTER_VALIDATE_IP);
        }
        
    // remote addr
    }elseif(!empty($_SERVER['REMOTE_ADDR'])){
        $ip = filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP);
        
    }
    
    // default
    $ip = $ip !== false ? $ip : '127.0.0.1';
    
    // fix potential csv return
    $ip_array = explode(',', $ip);
    $ip_array = array_map('trim', $ip_array);
    
    // return first ip
    $ip = $ip_array[0];
    $ip = apply_filters('acfe/load_ip', $ip);
    
    // return
    return $ip;
    
}

/**
 * acfe_var_export
 *
 * export php code
 *
 * @param $code
 * @param $esc
 *
 * @return array|string|string[]|null
 */
function acfe_var_export($code, $esc = true){
    
    $str_replace = array(
        "  "            => "    ",
        "'!!__(!!\'"    => "__('",
        "!!\', !!\'"    => "', '",
        "!!\')!!'"      => "')",
        "array ("       => "array(",
        " NULL,"        => " null,",
    );
    
    $preg_replace = array(
        '/([ \r\n]+?)array/'    => ' array',
        '/array\(\n\)/'         => 'array()',
        '/array\(\n([ ]+)\)/'   => 'array()',
        '/[0-9]+ => /'          => '',
        //'/[0-9]+ => array/'   => 'array',
    );
    
    // code
    $code = var_export($code, true);
    
    // change double spaces to tabs
    $code = str_replace(array_keys($str_replace), array_values($str_replace), $code);
    
    // correctly formats "=> array("
    $code = preg_replace(array_keys($preg_replace), array_values($preg_replace), $code);
    
    // esc_textarea
    if($esc){
        $code = esc_textarea($code);
    }
    
    // return
    return $code;
    
}

/**
 * acfe_esc_print_r
 *
 * print_r() a value and escape the whole output with esc_html(),
 * including array keys and object property names
 *
 * @param $value
 *
 * @return string
 */
function acfe_esc_print_r($value){
    
    // print value
    $value = print_r($value, true);
    
    // escape
    $value = esc_html($value);
    
    // return
    return $value;
    
}

/**
 * acfe_kses_post_deep
 *
 * Back-port of acf_kses_post_deep added in ACF 6.8.13
 *
 * @param $data
 *
 * @return mixed
 */
function acfe_kses_post_deep($data){
    
    // acf 6.8.13+
    if(function_exists('acf_kses_post_deep')){
        return acf_kses_post_deep($data);
    }
    
    // sanitize each value
    return map_deep($data, function($value){
        
        // encode bare ampersands
        if(is_string($value) && strpos($value, '&') !== false){
            $value = wp_kses_normalize_entities($value);
        }
        
        // kses
        return wp_kses_post($value);
        
    });
    
}

/**
 * acfe_parse_types
 *
 * cousin of acf_parse_type() but also handle 'false' | 'true' | 'null' values
 *
 * @param $v
 * @param $filters
 *
 * @return array|bool|int|mixed|string|null
 */
function acfe_parse_types($v, $filters = array('trim', 'int', 'bool', 'null')){
    
    // validate filters
    $filters = acfe_as_array($filters);
    
    // check array
    if(is_array($v) && !empty($v)){
        
        $v = array_map(function($v) use($filters){
            return acfe_parse_types($v, $filters);
        }, $v);
    
    // check if string
    }elseif(is_string($v)){
        
        // trim ('word ' = 'word')
        if(in_array('trim', $filters)){
            $v = trim($v);
        }
        
        // convert int strings to int ('123' = 123)
        if(in_array('int', $filters) && is_numeric($v) && strval(intval($v)) === $v){
            $v = intval($v);
            
        // convert ('false' = false)
        }elseif(in_array('bool', $filters) && strtolower($v) === 'false'){
            $v = false;
    
        // convert ('true' = true)
        }elseif(in_array('bool', $filters) && strtolower($v) === 'true'){
            $v = true;
    
        // convert ('null' = null)
        }elseif(in_array('null', $filters) && strtolower($v) === 'null'){
            $v = null;
            
        }
        
    }
    
    // return
    return $v;
    
}

/**
 * acfe_unparse_types
 *
 * reverse of acfe_parse_types
 *
 * @param $v
 * @param $filters
 *
 * @return array|mixed|string
 */
function acfe_unparse_types($v, $filters = array('int', 'bool', 'null')){
    
    // validate filters
    $filters = acfe_as_array($filters);
    
    // check array
    if(is_array($v) && !empty($v)){
        
        $v = array_map(function($v) use($filters){
            return acfe_unparse_types($v, $filters);
        }, $v);
        
    // others
    }else{
    
        // convert int strings to int (123 = '123')
        if(in_array('int', $filters) && is_int($v)){
            $v = strval($v);
        
        // convert (false = 'false')
        }elseif(in_array('bool', $filters) && $v === false){
            $v = 'false';
        
        // convert (true = 'true')
        }elseif(in_array('bool', $filters) && $v === true){
            $v = 'true';
        
        // convert (null = 'null')
        }elseif(in_array('null', $filters) && $v === null){
            $v = 'null';
        
        }
        
    }
    
    // return
    return $v;
    
}


/**
 * acfe_redirect
 *
 * @param $location
 * @param $status
 *
 * @return void
 */
function acfe_redirect($location, $status = 302){
    
    // filter
    $location = apply_filters('acfe/redirect', $location, $status);
    
    // do not redirect
    if($location === false){
        return;
    }
    
    // sanitize
    $location = trim($location);
    
    // empty location
    // redirect to 'current page'
    if(empty($location)){
        
        global $wp;
        if(!isset($wp->request)){
            return;
        }
        
        $location = home_url($wp->request);
        
    }
    
    wp_redirect($location);
    exit;
    
}


/**
 * acfe_doing_action
 *
 * Returns the current priority of a running action.
 * From acf_doing_action(), but also works with ACF 5.8
 *
 * @param $action
 *
 * @return false|int
 */
function acfe_doing_action($action){
    global $wp_filter;
    if(isset($wp_filter[ $action ])){
        return $wp_filter[ $action ]->current_priority();
    }
    return false;
}


/**
 * acfe_log
 *
 * Similar to acf_log(), but better handle true/false/null inside arrays
 *
 * @return void
 */
function acfe_log(){
    
    // vars
    $args = func_get_args();
    
    // parse value: make true/false/null/empty string visible in the log
    $parse = function(&$value){

        // boolean
        if($value === true || $value === false){
            $value = $value ? '(true)' : '(false)';

        // null
        }elseif($value === null){
            $value = '(null)';

        // empty string
        }elseif($value === ''){
            $value = '""';
        }

    };

    // loop arguments
    foreach($args as $i => $arg){

        // array: parse every nested value
        if(is_array($arg)){
            array_walk_recursive($arg, $parse);

        // single value
        }else{
            $parse($arg);
        }

        // array | object
        if(is_array($arg) || is_object($arg)){
            $arg = print_r($arg, true);
        }

        // update
        $args[ $i ] = $arg;

    }

    // log
    error_log(implode(' ', $args));

}


/**
 * acfe_filter_values
 *
 * Keep only the field keys of submitted acf values, before passing them to acfe_setup_meta()
 * This makes sure acf_setup_meta() & acfe_setup_meta() correctly setup acf meta
 *
 * @param array $acf submitted acf values
 *
 * @return array
 */
function acfe_filter_values($acf){
    
    // vars
    $acf = acfe_as_array($acf);
    $filtered = array();
    
    // loop submitted keys
    foreach($acf as $key => $value){
        
        if(acf_is_field_key($key)){
            $filtered[ $key ] = $value;
        }
        
    }
    
    return $filtered;
    
}


/**
 * acfe_get_field_object
 *
 * Alias of get_field_object(), but allows field key as selector, which finds the correct existing meta_name.
 * This allows to retrieve an ACF Group subfield, just with its field key (which is not possible with the native get_field_object())
 * Meta names that were not written by this field on this object are skipped, see acfe_is_field_meta_name()
 *
 * @param $selector
 * @param $post_id
 * @param $format_value
 * @param $load_value
 * @param $escape_html
 *
 * @return array|false
 */
function acfe_get_field_object($selector, $post_id = false, $format_value = true, $load_value = true, $escape_html = false){
    
    // allow to find selector
    if(acf_is_field_key($selector)){
        
        // vars
        $meta_name = false;
        $post_id = acf_get_valid_post_id($post_id);
        
        // acf_get_meta() returns the local meta when set (validation, submit, tags) or the object meta
        $meta = acf_get_meta($post_id);
        $meta = acfe_as_array($meta);
        
        // loop meta: find the meta name referencing the field key (_meta_name = field_key)
        // keep the last match (ie: repeater last row)
        foreach($meta as $meta_key => $meta_value){
            
            if(is_string($meta_key) && acfe_starts_with($meta_key, '_') && $meta_value === $selector){
                
                // candidate meta name
                $name = acfe_ltrim($meta_key, '_');
                
                // skip meta names not written by this field on this object
                // ie: another option post id sharing the prefix, or a sub meta referencing the same field key
                if(acfe_is_field_meta_name($name, $selector, $meta)){
                    $meta_name = $name;
                }
                
            }
            
        }
        
        // field key not referenced in meta: the field has no value (not posted/saved)
        // return the field with a null value, instead of loading its default value by its unprefixed name
        if(!$meta_name){
            
            $field = get_field_object($selector, $post_id, false, false);
            
            // force null value, in case a value was set in the field array (local field or acf/load_field filter)
            if($field && $load_value){
                $field['value'] = null;
            }
            
            return $field;
            
        }
        
        // assign meta name selector
        $selector = $meta_name;
        
    }
    
    // return original get_field_object
    return get_field_object($selector, $post_id, $format_value, $load_value, $escape_html);
}


/**
 * acfe_is_field_meta_name
 *
 * Check that a meta name referencing a field key was written by this field on this object
 * - The meta name ends with the field name: "my_field", "my_group_my_field", "my_repeater_0_my_field", "my_clone_my_field"
 * - The meta name starts with a top level meta: a meta named like the field it references ("my_group", "my_repeater", "my_clone", "my_field")
 *
 * This skips the metas of another option post id sharing the prefix, as acf_get_option_meta() reads options by prefix
 * (ie: the "my_options" post id also reads "my_options_fr_my_field" as "fr_my_field")
 * And the sub metas referencing the same field key (ie: date range picker "my_field_start")
 *
 * @param $meta_name
 * @param $field_key
 * @param $meta
 *
 * @return bool
 */
function acfe_is_field_meta_name($meta_name, $field_key, $meta){
    
    // get field
    $field = acf_get_field($field_key);
    
    // unknown field: keep the meta name
    if(!$field){
        return true;
    }
    
    // vars
    $field_name = $field['name'];
    
    // meta name must end with the field name
    if($meta_name !== $field_name && !acfe_ends_with($meta_name, "_{$field_name}")){
        return false;
    }
    
    // vars
    $root = '';
    $parts = explode('_', $meta_name);
    
    // loop parts: try each root of the meta name ("my", "my_group", "my_group_my_field")
    foreach($parts as $i => $part){
        
        // root meta name
        $root = $i === 0 ? $part : "{$root}_{$part}";
        
        // root meta reference
        $root_key = acf_maybe_get($meta, "_{$root}");
        
        // root meta is not a field reference
        if($root === '' || !is_string($root_key) || !acf_is_field_key($root_key)){
            continue;
        }
        
        // root meta is named like the field it references: top level meta
        $root_field = acf_get_field($root_key);
        
        if($root_field && $root_field['name'] === $root){
            return true;
        }
        
    }
    
    // no top level meta found
    return false;
    
}


/**
 * acfe_get_acf_fields_tree
 *
 * Build the tree of allowed field keys, used with acfe_filter_values_by_tree()
 * Field keys are top level fields, or sub fields of an allowed parent type (any depth)
 * true: the field is allowed with its whole value
 * array: parent of allowed sub fields, only these sub fields are allowed
 * Sub fields of any other parent type are not allowed
 *
 * Example with $allowed_parent_type = array('group'),
 * and field keys: field_text (top level), field_sub_text (in field_group) and field_sub_sub_text (in field_group > field_sub_group)
 *
 * array(
 *     'field_text'  => true,
 *     'field_group' => array(
 *         'field_sub_text'  => true,
 *         'field_sub_group' => array(
 *             'field_sub_sub_text' => true,
 *         ),
 *     ),
 * )
 *
 * @param $acf_fields          array Field keys
 * @param $allowed_parent_type array Parent field types allowed to hold allowed sub fields (ie: array('group')). Empty: only top level fields
 *
 * @return array
 */
function acfe_get_acf_fields_tree($acf_fields = array(), $allowed_parent_type = array()){
    
    // vars
    $tree = array();
    $acf_fields = acfe_as_array($acf_fields);
    $allowed_parent_type = acfe_as_array($allowed_parent_type);
    
    // loop acf fields
    foreach($acf_fields as $field_key){
        
        // get field
        $field = acf_get_field($field_key);
        if(!$field){
            continue;
        }
        
        // build path from top level: allowed parents > field
        $path = array($field['key']);
        $parent = acf_get_field($field['parent']);
        
        while($parent && in_array($parent['type'], $allowed_parent_type, true)){
            $path = acfe_prepend($path, $parent['key']);
            $parent = acf_get_field($parent['parent']);
        }
        
        // parent is not an allowed type (repeater, flexible content, clone...): not allowed
        if($parent){
            continue;
        }
        
        // add path to tree
        $node = &$tree;
        
        // loop path
        foreach($path as $i => $key){
            
            // a parent is already fully allowed
            if(isset($node[ $key ]) && $node[ $key ] === true){
                break;
            }
            
            // last key: fully allowed
            if($i === count($path) - 1){
                $node[ $key ] = true;
                break;
            }
            
            // parent: allow children only
            if(!isset($node[ $key ])){
                $node[ $key ] = array();
            }
            
            $node = &$node[ $key ];
            
        }
        
        unset($node);
        
    }
    
    return $tree;
    
}


/**
 * acfe_filter_values_by_tree
 *
 * Only keep the values of an allowed field keys tree, see acfe_get_acf_fields_tree()
 * true: keep the whole value
 * array: parent, only keep its allowed sub fields (other sub fields are not posted, so left untouched)
 * Any other key is removed (non allowed field, field key nested inside a field value, file nonce...)
 *
 * @param $acf  array Acf values ($_POST['acf'])
 * @param $tree array
 *
 * @return array
 */
function acfe_filter_values_by_tree($acf = array(), $tree = array()){
    
    // vars
    $result = array();
    $tree = acfe_as_array($tree);
    
    // bail early
    if(!is_array($acf)){
        return $result;
    }
    
    // loop tree
    foreach($tree as $tree_key => $tree_value){
        
        // not posted
        if(!isset($acf[ $tree_key ])){
            continue;
        }
        
        // fully allowed
        if($tree_value === true){
            $result[ $tree_key ] = $acf[ $tree_key ];
            continue;
        }
        
        // parent: only allowed sub fields
        // skip the parent when none of them is posted, so the parent meta is left untouched
        $sub_acf = acfe_filter_values_by_tree($acf[ $tree_key ], $tree_value);
        
        if($sub_acf){
            $result[ $tree_key ] = $sub_acf;
        }
        
    }
    
    return $result;
    
}


/**
 * acfe_maybe_get_REQUEST
 *
 * Similar to acf_maybe_get_POST() but works with $_REQUEST
 *
 * @param string $key
 * @param null   $default
 *
 * @return mixed|null
 *
 * @deprecated 0.9.3 Use acf_request_arg() instead
 */
function acfe_maybe_get_REQUEST($key = '', $default = null){
    
    acfe_deprecated_function('acfe_maybe_get_REQUEST()', '0.9.3', 'acf_request_arg()');
    
    return isset($_REQUEST[ $key ]) ? $_REQUEST[ $key ] : $default;
    
}


/**
 * acfe_filter_acf_values_by_keys
 *
 * Keep only the given field keys values from an acf values array ($_POST['acf'])
 * Field keys are top level fields, or sub fields of group fields (any depth)
 *
 * @deprecated 0.9.3 Use acfe_get_acf_fields_tree() and acfe_filter_values_by_tree() instead
 *
 * @param $acf
 * @param $field_keys
 *
 * @return array
 */
function acfe_filter_acf_values_by_keys($acf = array(), $field_keys = array()){
    
    acfe_deprecated_function('acfe_filter_acf_values_by_keys()', '0.9.3', 'acfe_get_acf_fields_tree() and acfe_filter_values_by_tree()');
    
    // allowed fields tree: top level fields and group parents of sub fields
    $tree = acfe_get_acf_fields_tree($field_keys, array('group'));
    
    // only keep allowed fields values
    return acfe_filter_values_by_tree($acf, $tree);
    
}


/**
 * acfe_get_value_from_acf_values_by_key
 *
 * Retrieve a field value by its field key
 * When acf values are passed, they are set up as local meta first, then the value is read with acfe_get_field_object()
 * Otherwise the value is retrieved from the current local meta or object meta
 *
 * @deprecated 0.9.3 Use acfe_get_field_object() instead
 *
 * @param $acf
 * @param $field_key
 *
 * @return mixed|null
 */
function acfe_get_value_from_acf_values_by_key($acf = array(), $field_key = ''){
    
    acfe_deprecated_function('acfe_get_value_from_acf_values_by_key()', '0.9.3', 'acfe_get_field_object()');
    
    // vars
    $post_id = false;
    $setup_meta = !empty($acf) && is_array($acf);
    
    // setup acf values as local meta
    // use a unique post id to avoid acf values store cache from a previous call
    if($setup_meta){
        $post_id = 'acfe/get_value/' . uniqid();
        acfe_setup_meta($acf, $post_id);
    }
    
    // get field with its unformatted value
    $field = acfe_get_field_object($field_key, $post_id, false, true); // format_value = false, load_value = true
    
    // reset local meta
    if($setup_meta){
        acfe_reset_meta();
    }
    
    // field not found
    if(empty($field)){
        return null;
    }
    
    // return value
    return $field['value'];
    
}