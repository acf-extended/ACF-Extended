<?php

if(!defined('ABSPATH')){
    exit;
}

/**
 * acfe_get_post_types
 *
 * Query & retrieve post types
 *
 * @param array $args
 *
 * @return array
 */
function acfe_get_post_types($args = array()){
    
    // vars
    $return = array();
    
    // extract special args
    $include = acf_extract_var($args, 'include');
    $include = acfe_as_array($include);
    
    // get post types
    $posts_types = acf_get_post_types($args);
    
    // allow to retrieve post when has_archive is true
    if(!empty($args['has_archive'])){
        
        // check post has archive
        $post_archive = get_option('show_on_front') === 'posts' || (get_option('show_on_front') === 'page' && get_option('page_for_posts'));
        
        // append post
        if($post_archive && !in_array('post', $posts_types)){
            $posts_types[] = 'post';
        }
        
    }
    
    // loop
    foreach($posts_types as $post_type){
        
        // validate include
        if(!empty($include) && !in_array($post_type, $include)){
            continue;
        }
        
        // append
        $return[] = $post_type;
        
    }
    
    // return
    return $return;
    
}

/**
 * acfe_get_post_type_objects
 *
 * Query & retrieve post types objects
 *
 * @param array $args
 *
 * @return array
 */
function acfe_get_post_type_objects($args = array()){
    
    // vars
    $return = array();
    
    // get post types
    $posts_types = acfe_get_post_types($args);
    
    // loop
    foreach($posts_types as $post_type){
        
        // get object
        $object = get_post_type_object($post_type);
        
        // append
        $return[ $object->name ] = $object;
        
    }
    
    // return
    return $return;
    
}

/**
 * acfe_get_pretty_post_statuses
 *
 * Similar to acf_get_pretty_post_types() but for Post Statuses
 * Backward compatibility for acf_get_pretty_post_statuses() (introduced in ACF 6.1)
 *
 * @param array $posts_statuses
 *
 * @return array
 */
function acfe_get_pretty_post_statuses($posts_statuses = array()){
    
    // vars
    $ref = array();
    $return = array();
    
    // get post statuses
    if(empty($posts_statuses)){
        $posts_statuses = acfe_get_post_stati();
    }
    
    // loop
    foreach($posts_statuses as $post_status){
        
        // vars
        $label = acfe_get_post_status_label($post_status);
        
        // append to return
        $return[ $post_status ] = $label;
    
        // increase counter
        if(!isset($ref[ $label ])){
            $ref[ $label ] = 0;
        }
        
        $ref[ $label ]++;
        
    }
    
    // get slugs
    foreach(array_keys($return) as $slug){
        
        // vars
        $label = $return[ $slug ];
        
        // append slug
        if($ref[ $label ] > 1){
            $return[ $slug ] .= " ({$slug})";
        }
        
    }
    
    // return
    return $return;
    
}


/**
 * acfe_get_post_stati
 *
 * Backward compatibility for acf_get_post_stati() (introduced in ACF 6.1)
 *
 * @param $args
 *
 * @return array
 */
function acfe_get_post_stati($args = array()){
    
    $args['internal'] = false;
    
    $post_statuses = get_post_stati($args);
    
    unset($post_statuses['acf-disabled']);
    
    $post_statuses = (array) apply_filters('acf/get_post_stati', $post_statuses, $args);
    
    return $post_statuses;
}


/**
 * acfe_get_post_status_label
 *
 * Backward compatibility for acf_get_post_status_label() (introduced in ACF 6.1)
 *
 * @param $post_status
 *
 * @return string
 */
function acfe_get_post_status_label($post_status){
    
    $obj   = get_post_status_object($post_status);
    $label = is_object($obj) ? $obj->label : '';
    
    return $label;
    
}

/**
 * acfe_maybe_get_post_status_from_label
 *
 * Convert a post status label saved in 0.9.2.8 back to its slug
 * Labels are translated, so they are searched in the current language,
 * in english and in all installed languages
 *
 * Values which are registered post statuses, or which don't match any label,
 * are returned untouched (custom values, unregistered statuses...)
 *
 * @since 0.9.3
 *
 * @param $value
 *
 * @return mixed
 */
function acfe_maybe_get_post_status_from_label($value){
    
    // array (checkbox, multiple select)
    if(is_array($value)){
        
        // loop values
        foreach(array_keys($value) as $k){
            $value[ $k ] = acfe_maybe_get_post_status_from_label($value[ $k ]);
        }
        
        // remove duplicates
        // labels in different languages may resolve to the same slug (Draft + Brouillon)
        $value = array_unique($value, SORT_REGULAR);
        $value = array_values($value);
        
        return $value;
        
    }
    
    // bail early
    if(!is_string($value) || $value === ''){
        return $value;
    }
    
    // value is a registered post status
    // checked first, so a slug always wins over a label
    if(get_post_status_object($value)){
        return $value;
    }
    
    // registered post statuses (current language)
    // same post statuses as acfe_get_pretty_post_statuses() choices, custom post statuses included
    $post_statuses = acfe_get_post_stati();
    
    // loop post statuses
    foreach($post_statuses as $post_status){
        
        // vars
        $label = acfe_get_post_status_label($post_status);
        
        // first matching label wins
        if($label !== '' && $label === $value){
            return $post_status;
        }
        
    }
    
    // check setting
    if(acfe_get_setting('compatibility/core_status_labels')){
        
        // core post statuses (english + installed languages)
        $labels = acfe_get_core_post_status_labels();
        
        if(isset($labels[ $value ])){
            return $labels[ $value ];
        }
        
    }
    
    // return
    return $value;
    
}


/**
 * acfe_get_core_post_status_labels
 *
 * Core post statuses labels in english and in all installed languages
 * (Settings > General > Site Language > Installed)
 *
 * Translations are read from the WordPress core .mo files, without switching locale.
 * The result is cached in a transient, invalidated when installed languages or WordPress version change.
 *
 * @since 0.9.3
 *
 * @return array label => slug
 */
function acfe_get_core_post_status_labels(){
    
    // already loaded
    $labels = wp_cache_get('core_post_status_labels', 'acfe');
    
    if(is_array($labels)){
        return $labels;
    }
    
    // core post statuses available in acfe_get_pretty_post_statuses()
    // see create_initial_post_types()
    $sources = array(
        'publish' => 'Published',
        'future'  => 'Scheduled',
        'draft'   => 'Draft',
        'pending' => 'Pending',
        'private' => 'Private',
    );
    
    // vars
    // get_available_languages() is filterable, so it might not return an array
    $languages = get_available_languages();
    $languages = acfe_as_array($languages);
    $version = get_bloginfo('version');
    
    // cache hash
    $hash = wp_json_encode($languages) . $version;
    $hash = md5($hash);
    
    // get cache
    $cache = get_transient('acfe_post_status_labels');
    $cache = acfe_as_array($cache);
    $cache_hash = acfe_get($cache, 'hash');
    $cache_labels = acfe_get($cache, 'labels');
    
    // valid cache
    if($cache_hash === $hash && is_array($cache_labels)){
        
        wp_cache_set('core_post_status_labels', $cache_labels, 'acfe');
        
        return $cache_labels;
        
    }
    
    // english labels
    $labels = array_flip($sources);
    
    // loop installed languages
    foreach($languages as $locale){
        
        // invalid locale
        if(!is_string($locale) || $locale === ''){
            continue;
        }
        
        // core translation file
        // is_readable() is also true for a directory, which would make fopen() throw a warning in MO
        $file = WP_LANG_DIR . "/{$locale}.mo";
        
        if(!is_file($file) || !is_readable($file)){
            continue;
        }
        
        // load translations
        $mo = new MO();
        
        if(!$mo->import_from_file($file)){
            continue;
        }
        
        // loop sources
        foreach($sources as $post_status => $source){
            
            // vars
            $label = $mo->translate($source, 'post status');
            
            // first label wins
            if(!isset($labels[ $label ])){
                $labels[ $label ] = $post_status;
            }
            
        }
        
    }
    
    // set cache
    set_transient('acfe_post_status_labels', array('hash' => $hash, 'labels' => $labels), MONTH_IN_SECONDS);
    wp_cache_set('core_post_status_labels', $labels, 'acfe');
    
    // return
    return $labels;
    
}