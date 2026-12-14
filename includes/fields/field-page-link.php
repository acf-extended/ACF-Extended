<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_field_page_link')):

class acfe_field_page_link extends acfe_field_extend{
    
    /**
     * initialize
     */
    function initialize(){
        
        $this->name = 'page_link';
        
    }
    
    
    /**
     * validate_front_value
     *
     * @param $valid
     * @param $value
     * @param $field
     * @param $input
     * @param $form
     *
     * @return false
     */
    function validate_front_value($valid, $value, $field, $input, $form){
        
        // bail early
        if(!$this->pre_validate_front_value($valid, $value, $field, $form)){
            return $valid;
        }
        
        // vars
        $value = acfe_as_array($value);
        $args = $this->get_query_args($field, $form['post_id']);
        
        // loop values
        foreach($value as $v){
            
            // check value
            if(!$this->is_value_valid($v, $field, $args)){
                return false;
            }
            
        }
        
        // return
        return $valid;
        
    }
    
    
    /**
     * is_value_valid
     *
     * A value is valid when the field ajax query can return it: a post id or an archive url
     *
     * @param $value
     * @param $field
     * @param $args
     *
     * @return bool
     */
    function is_value_valid($value, $field, $args){
        
        // bail early
        if(empty($value)){
            return false;
        }
        
        // post id or archive url only
        if(!is_numeric($value) && !is_string($value)){
            return false;
        }
        
        // archive url
        if(!is_numeric($value)){
            return $this->is_archive_valid($value, $field, $args);
        }
        
        // post id
        return $this->is_post_valid($value, $field, $args);
        
    }
    
    
    /**
     * is_archive_valid
     *
     * @param $url
     * @param $field
     * @param $args
     *
     * @return bool
     */
    function is_archive_valid($url, $field, $args){
        
        // archives not allowed
        if(empty($field['allow_archives'])){
            return false;
        }
        
        // same urls as the field ajax query
        $links = array();
        $links[] = home_url();
        
        // post types
        $post_types = acf_get_array($args['post_type']);
        
        // loop post types
        foreach($post_types as $post_type){
            $links[] = get_post_type_archive_link($post_type);
        }
        
        // exact url only
        return in_array($url, $links, true);
        
    }
    
    
    /**
     * is_post_valid
     *
     * @param $id
     * @param $field
     * @param $args
     *
     * @return bool
     */
    function is_post_valid($id, $field, $args){
        
        // acf saves numeric values as int (acf_maybe_idval)
        $id = (int) $id;
        
        // bail early: get_post() returns the global post for an empty id (set during the submit)
        if($id <= 0){
            return false;
        }
        
        // check post exists
        $post = get_post($id);
        if(!$post){
            return false;
        }
        
        // posts allowed by the query filters
        // get_posts() uses 'include' in place of 'post__in'
        $allowed = acf_maybe_get($args, 'include');
        
        if(empty($allowed)){
            $allowed = acf_maybe_get($args, 'post__in');
        }
        
        // posts excluded by the query filters
        // get_posts() uses 'exclude' in place of 'post__not_in', and wp_query ignores both when 'post__in' is set
        $excluded = acf_maybe_get($args, 'exclude');
        
        if(empty($excluded)){
            $excluded = acf_maybe_get($args, 'post__not_in');
        }
        
        // check post is allowed
        if(!empty($allowed)){
            
            $allowed = wp_parse_id_list($allowed);
            
            if(!in_array($id, $allowed, true)){
                return false;
            }
            
        // check post is not excluded
        }elseif(!empty($excluded)){
            
            $excluded = wp_parse_id_list($excluded);
            
            if(in_array($id, $excluded, true)){
                return false;
            }
            
        }
        
        // restrict the query to this post
        unset($args['include']);
        $args['post__in'] = array($id);
        $args['posts_per_page'] = 1;
        $args['paged'] = 1;
        
        // query posts
        $groups = acf_get_grouped_posts($args);
        
        // acf 6.8.11+: remove posts the user can't read (acf/user_can_read_post filter)
        if(function_exists('acf_remove_unreadable_grouped_posts')){
            
            $readable = acf_remove_unreadable_grouped_posts($groups, $args, $field);
            $groups = $readable['groups'];
            
        }
        
        // check the post is in the results
        // a filter may query a single post ('p' takes precedence over 'post__in')
        foreach($groups as $posts){
            
            if(isset($posts[ $id ])){
                return true;
            }
            
        }
        
        // return
        return false;
        
    }
    
    
    /**
     * get_query_args
     *
     * Same args as acf_field_page_link::ajax_query()
     *
     * @param $field
     * @param $post_id
     *
     * @return array
     */
    function get_query_args($field, $post_id){
        
        // vars
        $args = array(
            'posts_per_page' => 20,
            'paged'          => 1,
        );
        
        // post types
        if(!empty($field['post_type'])){
            $args['post_type'] = acf_get_array($field['post_type']);
        }else{
            $args['post_type'] = acf_get_post_types();
        }
        
        // post status (acf 6.1+ setting)
        if(!empty($field['post_status'])){
            $args['post_status'] = acf_get_array($field['post_status']);
        }
        
        // taxonomies
        if(!empty($field['taxonomy'])){
            
            // vars
            $args['tax_query'] = array();
            $taxonomies = acf_decode_taxonomy_terms($field['taxonomy']);
            
            // loop taxonomies
            foreach($taxonomies as $taxonomy => $terms){
                
                $args['tax_query'][] = array(
                    'taxonomy' => $taxonomy,
                    'field'    => 'slug',
                    'terms'    => $terms,
                );
                
            }
            
        }
        
        // acf 6.8.7+: readable posts only
        if(function_exists('acf_ensure_perm_readable_post_status')){
            
            $args['perm'] = 'readable';
            $args['acf_field_post_types'] = acf_get_array($field['post_type']);
            $args = acf_ensure_perm_readable_post_status($args);
            
        }
        
        // cloned fields: the field ajax query loads the original field (wrapper data-key)
        $name = acf_maybe_get($field, '__name', $field['name']);
        $key = acf_maybe_get($field, '__key', $field['key']);
        
        // filters
        $args = apply_filters('acf/fields/page_link/query',            $args, $field, $post_id);
        $args = apply_filters("acf/fields/page_link/query/name={$name}", $args, $field, $post_id);
        $args = apply_filters("acf/fields/page_link/query/key={$key}",   $args, $field, $post_id);
        
        // acf 6.8.7+: a filter may have reset the post status to 'any'
        if(function_exists('acf_ensure_perm_readable_post_status')){
            $args = acf_ensure_perm_readable_post_status($args);
        }
        
        // return
        return $args;
        
    }
    
}

acf_new_instance('acfe_field_page_link');

endif;