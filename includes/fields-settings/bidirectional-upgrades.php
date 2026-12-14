<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_bidirectional_upgrades')):

class acfe_bidirectional_upgrades{
    
    /**
     * construct
     */
    function __construct(){
        
        add_action('acfe/do_upgrade', array($this, 'upgrade_0_9_3'), 10);
        
    }
    
    
    /**
     * upgrade_0_9_3
     *
     * acfe/do_upgrade:10
     *
     * Delete the orphan fields and field groups created by the bidirectional setting
     * when a related field couldn't be found (local json/php only, or deleted)
     *
     * @param $db_version
     */
    function upgrade_0_9_3($db_version){
        
        // check already done
        if(acf_version_compare($db_version, '>=', '0.9.3')){
            return;
        }
        
        // get orphans
        $fields = $this->get_orphan_fields();
        $field_groups = $this->get_orphan_field_groups();
        
        // vars
        $deleted_fields = 0;
        $deleted_field_groups = 0;
        
        // loop fields
        foreach($fields as $field){
            
            // delete post
            $deleted = wp_delete_post($field['ID'], true);
            
            if($deleted){
                acf_flush_field_cache($field);
                $deleted_fields++;
            }
            
        }
        
        // loop field groups
        foreach($field_groups as $field_group){
            
            // delete post
            $deleted = wp_delete_post($field_group['ID'], true);
            
            if($deleted){
                acf_flush_field_group_cache($field_group);
                $deleted_field_groups++;
            }
            
        }
        
        // log
        if($deleted_fields || $deleted_field_groups){
            acf_log("[ACF Extended] 0.9.3 Upgrade: Bidirectional orphans deleted (fields: {$deleted_fields}, field groups: {$deleted_field_groups})");
        }
        
    }
    
    
    /**
     * get_orphan_fields
     *
     * Retrieve the orphan fields created by the bidirectional setting:
     * - the 'acfe_bidirectional_related' setting select saved as a field
     * - the blank fields saved in place of a related field which couldn't be found
     *
     * @return array
     */
    function get_orphan_fields(){
        
        // all post statuses (including trash)
        $post_status = get_post_stati();
        
        // setting select candidates (any parent)
        $setting_ids = get_posts(array(
            'post_type'      => 'acf-field',
            'post_status'    => $post_status,
            'post_name__in'  => array('acfe_bidirectional_related', 'acfe_bidirectional_related__trashed'),
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'orderby'        => 'ID',
            'order'          => 'ASC',
        ));
        
        // blank field candidates (top level fields, legit fields always have a parent)
        $top_level_ids = get_posts(array(
            'post_type'      => 'acf-field',
            'post_status'    => $post_status,
            'post_parent'    => 0,
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'orderby'        => 'ID',
            'order'          => 'ASC',
        ));
        
        // merge candidates
        $post_ids = array_merge($setting_ids, $top_level_ids);
        $post_ids = array_unique($post_ids);
        
        // vars
        $fields = array();
        
        // loop candidates
        foreach($post_ids as $post_id){
            
            // get raw field from db
            $field = acf_get_raw_field($post_id);
            
            if(!$field){
                continue;
            }
            
            // not an orphan
            if(!$this->is_orphan_setting_field($field) && !$this->is_orphan_related_field($field)){
                continue;
            }
            
            // never delete a field which has sub fields
            if($this->has_child_fields($post_id)){
                continue;
            }
            
            $fields[] = $field;
            
        }
        
        return $fields;
        
    }
    
    
    /**
     * get_orphan_field_groups
     *
     * Retrieve the blank field groups created by the bidirectional setting
     * when the field group of a related field couldn't be found
     *
     * @return array
     */
    function get_orphan_field_groups(){
        
        // all post statuses (including trash)
        $post_status = get_post_stati();
        
        // get field groups
        $post_ids = get_posts(array(
            'post_type'      => 'acf-field-group',
            'post_status'    => $post_status,
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'orderby'        => 'ID',
            'order'          => 'ASC',
        ));
        
        // vars
        $field_groups = array();
        
        // loop field groups
        foreach($post_ids as $post_id){
            
            // get post
            $post = get_post($post_id);
            
            if(!$post){
                continue;
            }
            
            // orphans are created active, then possibly trashed (a disabled field group is a user choice)
            if(!in_array($post->post_status, array('publish', 'trash'), true)){
                continue;
            }
            
            // orphans have no title, no excerpt and no parent
            if($post->post_title !== '' || $post->post_excerpt !== '' || (int) $post->post_parent !== 0){
                continue;
            }
            
            // settings must be readable (a corrupted post content would look like an empty location)
            $settings = acfe_maybe_unserialize($post->post_content);
            
            if(!is_array($settings)){
                continue;
            }
            
            // get raw field group from db
            $field_group = acf_get_raw_field_group($post_id);
            
            if(!$field_group){
                continue;
            }
            
            // orphans have no location
            if(!empty($field_group['location'])){
                continue;
            }
            
            // never delete a field group which has fields
            if($this->has_child_fields($post_id)){
                continue;
            }
            
            $field_groups[] = $field_group;
            
        }
        
        return $field_groups;
        
    }
    
    
    /**
     * is_orphan_setting_field
     *
     * The 'acfe_bidirectional_related' setting select saved as a field by
     * field_settings_default_value() when a related field couldn't be found
     *
     * @param $field
     *
     * @return bool
     */
    function is_orphan_setting_field($field){
        
        // vars
        $key = $field['key'];
        $key = acfe_rtrim($key, '__trashed'); // wp appends '__trashed' to trashed posts post_name
        $type = acf_maybe_get($field, 'type');
        $pattern = '/^acf_fields\[[^\[\]]+\]\[acfe_bidirectional\]\[acfe_bidirectional_related\]$/';
        $name = (string) $field['name'];
        
        // key
        if($key !== 'acfe_bidirectional_related'){
            return false;
        }
        
        // label & type
        if($field['label'] !== '' || $type !== 'select'){
            return false;
        }
        
        // name is the setting input name: acf_fields[123][acfe_bidirectional][acfe_bidirectional_related]
        return preg_match($pattern, $name) === 1;
        
    }
    
    
    /**
     * is_orphan_related_field
     *
     * The blank text field saved by field_settings_update() in place
     * of a related field which couldn't be found
     *
     * @param $field
     *
     * @return bool
     */
    function is_orphan_related_field($field){
        
        // vars
        $key = $field['key'];
        $key = acfe_rtrim($key, '__trashed'); // wp appends '__trashed' to trashed posts post_name
        $post_id = (string) $field['ID'];
        $type = acf_maybe_get($field, 'type');
        $setting = acf_maybe_get($field, 'acfe_bidirectional');
        
        // empty key: wordpress uses the post id as slug
        if($key !== '' && $key !== $post_id){
            return false;
        }
        
        // no label, no name, no parent
        if($field['label'] !== '' || $field['name'] !== '' || (int) $field['parent'] !== 0){
            return false;
        }
        
        // default type with the bidirectional setting only
        return $type === 'text' && is_array($setting);
        
    }
    
    
    /**
     * has_child_fields
     *
     * @param $post_id
     *
     * @return bool
     */
    function has_child_fields($post_id){
        
        // all post statuses (including trash)
        $post_status = get_post_stati();
        
        // get first child field
        $children = get_posts(array(
            'post_type'      => 'acf-field',
            'post_status'    => $post_status,
            'post_parent'    => $post_id,
            'posts_per_page' => 1,
            'fields'         => 'ids',
        ));
        
        return !empty($children);
        
    }
    
}

acf_new_instance('acfe_bidirectional_upgrades');

endif;
