<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('acfe_field_taxonomy_terms')):

class acfe_field_taxonomy_terms extends acfe_field{
    
    // vars
    var $save_post_terms = array();
    var $selected_term_ids = array();
    
    /**
     * initialize
     */
    function initialize(){
        
        $this->name = 'acfe_taxonomy_terms';
        $this->label = __('Taxonomy Terms', 'acfe');
        $this->category = 'relational';
        $this->defaults = array(
            'taxonomy'              => array(),
            'allow_terms'           => array(),
            'field_type'            => 'checkbox',
            'choices'               => array(),
            'default_value'         => '',
            'return_format'         => 'id',
            'ui'                    => 0,
            'multiple'              => 0,
            'allow_null'            => 0,
            'ajax'                  => 0,
            'placeholder'           => '',
            'search_placeholder'    => '',
            'layout'                => '',
            'toggle'                => 0,
            'load_terms'            => 0,
            'save_terms'            => 0,
            'allow_custom'          => 0,
            'other_choice'          => 0,
        );
    
        // actions
        $this->add_action('acf/save_post',                                         array($this, 'save_post'), 15, 1);
        $this->add_action('acf/save_post',                                         array($this, 'reset_selected_term_ids'), 99, 0);
        
        // ajax
        $this->add_action('wp_ajax_acfe/fields/taxonomy_terms/allow_query',        array($this, 'ajax_query_allowed_terms'));
    
        $this->add_action('wp_ajax_acf/fields/acfe_taxonomy_terms/query',          array($this, 'ajax_query'));
        $this->add_action('wp_ajax_nopriv_acf/fields/acfe_taxonomy_terms/query',   array($this, 'ajax_query'));
        
    }
    
    
    /**
     * ajax_query_allowed_terms
     *
     * wp_ajax_acfe/fields/taxonomy_terms/allow_query
     */
    function ajax_query_allowed_terms(){
        
        // validate
        if(!acfe_verify_ajax() || !acf_current_user_can_admin()){
            die();
        }
        
        // get choices
        $response = $this->get_ajax_query_allowed_terms($_POST);
        
        // return
        acf_send_ajax_results($response);
            
    }
    
    
    /**
     * get_ajax_query_allowed_terms
     *
     * @param $options
     *
     * @return array[]
     */
    function get_ajax_query_allowed_terms($options = array()){
        
        // defaults
        $options = acf_parse_args($options, array(
            'post_id'       => 0,
            's'             => '',
            'field_key'     => '',
            'paged'         => 1,
            'taxonomies'    => array(),
            'level'         => false,
        ));
        
        // search
        $s = null;
        
        if($options['s'] !== ''){
            
            // strip slashes (search may be integer)
            $s = strval($options['s']);
            $s = wp_unslash($s);
            
        }
        
        // Get grouped terms
        $terms = acf_get_grouped_terms(array(
            'taxonomy' => $options['taxonomies']
        ));
        
        if($options['level'] >= 1){
            
            // vars
            $terms_final = array();
            
            // loop over values
            foreach($terms as $group => $_terms){
                
                foreach($_terms as $term_id => $term){
                    
                    if(acfe_get_term_level($term_id, $term->taxonomy) === $options['level']){
                        $terms_final[ $group ][ $term_id ] = $term;
                    }
                    
                }
                
            }
            
            $terms = $terms_final;
            
        }
        
        $groups = acf_get_choices_from_grouped_terms($terms, 'name');
        
        // vars
        $results = array();
        
        // loop
        foreach(array_keys($groups) as $group_title){
            
            // vars
            $terms = acf_extract_var($groups, $group_title);
            
            // data
            $data = array(
                'text'      => $group_title,
                'children'  => array()
            );
            
            $done = array();
            
            // append to $data
            $i=0; foreach($terms as $term_id => $name){ $i++;
            
                $term = get_term($term_id);
                
                if($i === 1){
                    
                    $id = 'all_' . $term->taxonomy;
                    $text = 'All ';
                    $taxonomy = get_taxonomy($term->taxonomy);
                    
                    if($options['level'] >= 1){
                        
                        $id .= '|' . $options['level'];
                        $text .= acfe_number_suffix($options['level']) . ' Level ';
                        
                    }
                    
                    $text .= $taxonomy->label;
                    
                    $data['children'][] = array(
                        'id'    => $id,
                        'text'  => '(' . $text . ')'
                    );
                    
                }
                
                if($term->parent !== 0){
                    
                    $_term = get_term($term->parent);
                    
                    if(!in_array($_term->term_id . '_childs', $done)){
    
                        $_term_choice = acf_get_choice_from_term($_term, 'name');
    
                        $data['children'][] = array(
                            'id' => $_term->term_id . '_childs',
                            'text' => $_term_choice['text'] . ' (Direct childs)'
                        );
    
                        $done[] = $_term->term_id . '_childs';
                        
                    }
    
                    if(!in_array($_term->term_id . '_all_childs', $done)){
        
                        $_term_choice = acf_get_choice_from_term($_term, 'name');
        
                        $data['children'][] = array(
                            'id' => $_term->term_id . '_all_childs',
                            'text' => $_term_choice['text'] . ' (All childs)'
                        );
        
                        $done[] = $_term->term_id . '_all_childs';
        
                    }
                    
                }
                
                $data['children'][] = array(
                    'id' => $term_id, 
                    'text' => $name
                );
                
            }
            
            // search: keep the entries whose text, or the group title, contains the search
            if(is_string($s)){
                
                $children = array();
                
                foreach($data['children'] as $child){
                    
                    // term names are stored with entities (&amp;)
                    $text = html_entity_decode($child['text'], ENT_QUOTES, 'UTF-8');
                    
                    if(stripos($text, $s) !== false || stripos($group_title, $s) !== false){
                        $children[] = $child;
                    }
                    
                }
                
                $data['children'] = $children;
                
            }
            
            // append to $results
            if(!empty($data['children'])){
                $results[] = $data;
            }
            
        }
        
        // vars
        $response = array(
            'results' => $results
        );
        
        // return
        return $response;
            
    }
    
    
    /**
     * ajax_query
     *
     * wp_ajax_acf/fields/acfe_taxonomy_terms/query
     */
    function ajax_query(){
        
        // vars
        $nonce = acf_request_arg('nonce', '');
        $key   = acf_request_arg('field_key', '');
        
        // validate
        if(!acfe_verify_ajax($nonce, $key, true, 'acfe_taxonomy_terms')){
            die();
        }
        
        // get choices
        $response = $this->get_ajax_query($_POST);
        
        // return
        acf_send_ajax_results($response);
        
    }
    
    
    /**
     * get_ajax_query
     *
     * @param $options
     *
     * @return array|array[]|false
     */
    function get_ajax_query($options = array()){
        
        // defaults
        $options = acf_parse_args($options, array(
            'post_id'   => 0,
            's'         => '',
            'field_key' => '',
            'paged'     => 0,
            'include'   => '',
        ));
        
        // load field
        $field = acf_get_field($options['field_key']);
        
        if(!$field){
            return false;
        }
        
        // Args
        $args = array();
        
        // vars
        $results = array();
        
        // include
        if(!empty($options['include'])){
            $args['include'] = $options['include'];
        }
    
        // search
        if($options['s'] !== ''){
        
            // strip slashes (search may be integer)
            $s = wp_unslash(strval($options['s']));
            
            // update vars
            $args['search'] = $s;
        
        }
        
        // if there is an include set
        // we will unset search to avoid attempting to further filter by the search term.
        if(isset($args['include'])){
            unset($args['s']);
        }
        
        //vars
        $name = $field['name'];
        $key = $field['key'];
        $post_id = $options['post_id'];
    
        // filters
        $args = apply_filters("acfe/fields/taxonomy_terms/query",               $args, $field, $post_id);
        $args = apply_filters("acfe/fields/taxonomy_terms/query/name={$name}",  $args, $field, $post_id);
        $args = apply_filters("acfe/fields/taxonomy_terms/query/key={$key}",    $args, $field, $post_id);
        
        $terms = $this->get_terms($field, $args);
        
        if(!empty($terms)){
            
            $keys = array_keys($terms);
            $single_taxonomy = false;
            
            if(count($keys) === 1){
                $single_taxonomy = true;
            }
            
            foreach($terms as $taxonomy => $term){
    
                $data = array(
                    'text'      => $taxonomy,
                    'children'  => array()
                );
    
                foreach($term as $term_id => $term_name){
        
                    $data['children'][] = array(
                        'id'    => $term_id,
                        'text'  => $term_name
                    );
        
                }
                
                $results[] = $data;
                
            }
    
            if($single_taxonomy){
                $results = $results[0]['children'];
            }
            
        }
        
        // vars
        $response = array(
            'results' => $results
        );
        
        // return
        return $response;
        
    }
    
    
    /**
     * render_field_settings
     *
     * @param $field
     */
    function render_field_settings($field){
        
        if(isset($field['default_value'])){
            $field['default_value'] = acf_encode_choices($field['default_value'], false);
        }
        
        // Allow Taxonomy
        acf_render_field_setting($field, array(
            'label'         => __('Allow Taxonomy','acf'),
            'instructions'  => '',
            'type'          => 'select',
            'name'          => 'taxonomy',
            'choices'       => acf_get_taxonomy_labels(),
            'multiple'      => 1,
            'ui'            => 1,
            'allow_null'    => 1,
            'placeholder'   => __("All taxonomies",'acf'),
        ));
        
        // Allow Terms
        $choices = array();
        $field['taxonomy'] = acfe_as_array($field['taxonomy']);
        
        if(!empty($field['allow_terms'])){
            
            foreach($field['allow_terms'] as $id){
                
                // All terms
                if(acfe_starts_with($id, 'all_')){
                    
                    $taxonomy = substr($id, 4);
                    
                    $level = false;
                    
                    if(stripos($taxonomy, '|') !== false){
                        
                        $level = explode('|', $taxonomy);
                        $taxonomy = $level[0];
                        $level = $level[1];
                        
                        $level = acfe_number_suffix($level) . ' Level ';
                        
                    }
                    
                    if(!empty($field['taxonomy']) && !in_array($taxonomy, $field['taxonomy'])){
                        continue;
                    }
                    
                    $taxonomy = get_taxonomy($taxonomy);
                    
                    // unregistered taxonomy
                    if(!$taxonomy){
                        continue;
                    }
                    
                    $value = '(All ' . $level . $taxonomy->label . ')';
                    
                }

                // Terms all childs
                elseif(acfe_ends_with($id, '_all_childs')){
    
                    $term_id = substr($id, 0, -11);
                    $term = get_term($term_id);
                    
                    // deleted term or unregistered taxonomy
                    if(!$term || is_wp_error($term)){
                        continue;
                    }
                    
                    $taxonomy = $term->taxonomy;
    
                    if(!empty($field['taxonomy']) && !in_array($taxonomy, $field['taxonomy'])){
                        continue;
                    }
    
                    $value = $term->name . ' (All childs)';
    
                }
                
                // Terms childs
                elseif(acfe_ends_with($id, '_childs')){
                    
                    $term_id = substr($id, 0, -7);
                    $term = get_term($term_id);
                    
                    // deleted term or unregistered taxonomy
                    if(!$term || is_wp_error($term)){
                        continue;
                    }
                    
                    $taxonomy = $term->taxonomy;
                    
                    if(!empty($field['taxonomy']) && !in_array($taxonomy, $field['taxonomy'])){
                        continue;
                    }
                    
                    $value = $term->name . ' (Direct childs)';
                    
                }
                
                // Term
                else{
                
                    $term = get_term($id);
                    
                    // deleted term or unregistered taxonomy
                    if(!$term || is_wp_error($term)){
                        continue;
                    }
                    
                    $taxonomy = $term->taxonomy;
                    
                    if(!empty($field['taxonomy']) && !in_array($taxonomy, $field['taxonomy'])){
                        continue;
                    }
                    
                    $term_data = acf_get_choice_from_term($term, 'name');
                    
                    $value = $term_data['text'];
                
                }
                
                // append to choices
                $choices[ $id ] = $value;
                
            }
            
        }
        
        acf_render_field_setting($field, array(
            'label'         => __('Allow Terms','acf'),
            'instructions'  => '',
            'type'          => 'select',
            'name'          => 'allow_terms',
            'choices'       => $choices,
            'multiple'      => 1,
            'ui'            => 1,
            'allow_null'    => 1,
            'ajax'          => 1,
            'placeholder'   => __("All terms",'acf'),
            'ajax_action'   => 'acfe/fields/taxonomy_terms/allow_query',
        ));
        
        // Select: Terms level
        acf_render_field_setting($field, array(
            'label'         => __('Terms_level','acf'),
            'instructions'  => '',
            'name'          => 'allow_level',
            'type'          => 'number',
            'append'        => 'levels',
            'min'           => 0,
            'placeholder'   => __('All','acf'),
            '_append'       => 'allow_terms',
            'value'         => false
        ));
        
        // field_type
        acf_render_field_setting($field, array(
            'label'         => __('Appearance','acf'),
            'instructions'  => __('Select the appearance of this field', 'acf'),
            'type'          => 'select',
            'name'          => 'field_type',
            'optgroup'      => true,
            'choices'       => array(
                'checkbox'      => __('Checkbox', 'acf'),
                'radio'         => __('Radio Buttons', 'acf'),
                'select'        => _x('Select', 'noun', 'acf')
            )
        ));
        
        // default_value
        acf_render_field_setting($field, array(
            'label'         => __('Default Value','acf'),
            'instructions'  => __('Enter each default value on a new line','acf'),
            'name'          => 'default_value',
            'type'          => 'textarea',
        ));
        
        // return_format
        acf_render_field_setting($field, array(
            'label'         => __('Return Value', 'acf'),
            'instructions'  => '',
            'type'          => 'radio',
            'name'          => 'return_format',
            'choices'       => array(
                'object'        => __('Term object', 'acfe'),
                'name'          => __('Term name', 'acfe'),
                'id'            => __('Term ID', 'acfe'),
            ),
            'layout'        => 'horizontal',
        ));
        
        // Select: ui
        acf_render_field_setting($field, array(
            'label'         => __('Stylised UI','acf'),
            'instructions'  => '',
            'name'          => 'ui',
            'type'          => 'true_false',
            'ui'            => 1,
            'conditions'    => array(
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'select',
                    ),
                ),
            )
        ));
        
        // Select: allow_null
        acf_render_field_setting($field, array(
            'label'         => __('Allow Null?','acf'),
            'instructions'  => '',
            'name'          => 'allow_null',
            'type'          => 'true_false',
            'ui'            => 1,
            'conditions'    => array(
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'select',
                    ),
                ),
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'radio',
                    ),
                ),
            )
        ));
    
        // Select: Placeholder
        acf_render_field_setting($field, array(
            'label'             => __('Placeholder','acf'),
            'instructions'      => __('Appears within the input','acf'),
            'type'              => 'text',
            'name'              => 'placeholder',
            'placeholder'       => _x('Select', 'verb', 'acf'),
            'conditional_logic' => array(
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'select',
                    ),
                    array(
                        'field'     => 'ui',
                        'operator'  => '==',
                        'value'     => '0',
                    ),
                    array(
                        'field'     => 'allow_null',
                        'operator'  => '==',
                        'value'     => '1',
                    ),
                    array(
                        'field'     => 'multiple',
                        'operator'  => '==',
                        'value'     => '0',
                    ),
                ),
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'select',
                    ),
                    array(
                        'field'     => 'ui',
                        'operator'  => '==',
                        'value'     => '1',
                    ),
                    array(
                        'field'     => 'allow_null',
                        'operator'  => '==',
                        'value'     => '1',
                    ),
                ),
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'select',
                    ),
                    array(
                        'field'     => 'ui',
                        'operator'  => '==',
                        'value'     => '1',
                    ),
                    array(
                        'field'     => 'multiple',
                        'operator'  => '==',
                        'value'     => '1',
                    ),
                ),
            )
        ));
    
        // Select: Search Placeholder
        acf_render_field_setting($field, array(
            'label'             => __('Search Input Placeholder','acf'),
            'instructions'      => __('Appears within the search input','acf'),
            'type'              => 'text',
            'name'              => 'search_placeholder',
            'placeholder'       => '',
            'conditional_logic' => array(
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'select',
                    ),
                    array(
                        'field'     => 'ui',
                        'operator'  => '==',
                        'value'     => '1',
                    ),
                    array(
                        'field'     => 'multiple',
                        'operator'  => '==',
                        'value'     => '0',
                    ),
                ),
            )
        ));
        
        // Select: multiple
        acf_render_field_setting($field, array(
            'label'         => __('Select multiple values?','acf'),
            'instructions'  => '',
            'name'          => 'multiple',
            'type'          => 'true_false',
            'ui'            => 1,
            'conditions'    => array(
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'select',
                    ),
                ),
            )
        ));
        
        // Select: ajax
        acf_render_field_setting($field, array(
            'label'         => __('Use AJAX to lazy load choices?','acf'),
            'instructions'  => '',
            'name'          => 'ajax',
            'type'          => 'true_false',
            'ui'            => 1,
            'conditions'    => array(
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'select',
                    ),
                    array(
                        'field'     => 'ui',
                        'operator'  => '==',
                        'value'     => 1,
                    ),
                ),
            )
        ));
        
        // Checkbox: layout
        acf_render_field_setting($field, array(
            'label'         => __('Layout','acf'),
            'instructions'  => '',
            'type'          => 'radio',
            'name'          => 'layout',
            'layout'        => 'horizontal', 
            'choices'       => array(
                'vertical'      => __("Vertical",'acf'),
                'horizontal'    => __("Horizontal",'acf')
            ),
            'conditions'    => array(
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'checkbox',
                    ),
                ),
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'radio',
                    ),
                ),
            )
        ));
        
        // Checkbox: toggle
        acf_render_field_setting($field, array(
            'label'         => __('Toggle','acf'),
            'instructions'  => __('Prepend an extra checkbox to toggle all choices','acf'),
            'name'          => 'toggle',
            'type'          => 'true_false',
            'ui'            => 1,
            'conditions'    => array(
                array(
                    array(
                        'field'     => 'field_type',
                        'operator'  => '==',
                        'value'     => 'checkbox',
                    ),
                ),
            )
        ));
        
        // save_terms
        acf_render_field_setting($field, array(
            'label'         => __('Save Terms','acf'),
            'instructions'  => __('Connect selected terms to the post','acf'),
            'name'          => 'save_terms',
            'type'          => 'true_false',
            'ui'            => 1,
        ));
        
        // load_terms
        acf_render_field_setting($field, array(
            'label'         => __('Load Terms','acf'),
            'instructions'  => __('Load value from posts terms','acf'),
            'name'          => 'load_terms',
            'type'          => 'true_false',
            'ui'            => 1,
        ));
        
    }
    
    
    /**
     * update_field
     *
     * @param $field
     *
     * @return mixed
     */
    function update_field($field){
        
        $field['default_value'] = acf_decode_choices($field['default_value'], true);
        
        if($field['field_type'] === 'radio'){
            $field['default_value'] = acfe_unarray($field['default_value']);
        }
        
        return $field;
        
    }
    
    
    /**
     * prepare_field
     *
     * @param $field
     *
     * @return mixed
     */
    function prepare_field($field){
        
        // value
        $value = acfe_get($field, 'value');
        $value = acfe_as_array($value);
        
        // choices
        $field['choices'] = array();
    
        // field type
        $field['type'] = $field['field_type'];
    
        // normal choices
        if($field['type'] !== 'select' || !$field['ui'] || !$field['ajax'] || isset($field['ajax_action'])){
            
            //vars
            $name = $field['_name'];
            $key = $field['key'];
            $post_id = acfe_get_post_id();
    
            // filters
            $args = array();
            $args = apply_filters("acfe/fields/taxonomy_terms/query",               $args, $field, $post_id);
            $args = apply_filters("acfe/fields/taxonomy_terms/query/name={$name}",  $args, $field, $post_id);
            $args = apply_filters("acfe/fields/taxonomy_terms/query/key={$key}",    $args, $field, $post_id);
    
            $choices = $this->get_terms($field, $args);
    
            $keys = array_keys($choices);
            
            // Single Term
            if(count($keys) === 1){
                $choices = $choices[ $keys[0] ];
            }
            
            $field['choices'] = $choices;
            
        // ajax choices
        }else{
            
            if(!isset($field['ajax_action'])){
                $field['ajax_action'] = 'acf/fields/acfe_taxonomy_terms/query';
            }
    
            $all_terms = array();
            $terms = array_unique($value);
    
            foreach($terms as $term_id){
        
                $term = get_term($term_id);
        
                if(is_a($term, 'WP_Term')){
                    $all_terms[] = $term;
                }
        
            }
    
            if(!empty($all_terms)){
        
                $terms = $this->filter_terms($all_terms, $field);
        
                foreach($terms as $taxonomy => $term){
                    foreach($term as $term_id => $term_name){
                
                        $field['choices'][ $term_id ] = $term_name;
                
                    }
                }
        
            }
            
        }
    
        // allow custom
        if($field['allow_custom']){
            
            foreach($value as $v){
                
                $found = false;
                
                foreach($field['choices'] as $taxonomy => $term){
                    if(isset($term[ $v ])){
                        $found = true;
                        break;
                    }
                }
                
                if(!$found){
                    $field['choices'][ $v ] = $v;
                    $field['custom_choices'][ $v ] = $v;
                }
            
            }
        
        }
        
        // unarray values if radio
        if($field['type'] === 'radio'){
            
            $values = acfe_as_array($field['value']);
            
            // check if value exists in choices and select it (in case of allowed terms)
            foreach($values as $value){
                
                if(isset($field['choices'][ $value ])){
                    $field['value'] = $value;
                    break;
                }
                
            }
            
            // unarray
            $field['value'] = acfe_unarray($field['value']);
        
        }
        
        // Ajax nonce
        if($field['field_type'] === 'select' && $field['ajax'] && empty($field['nonce']) && acf_is_field_key($field['key'])){
            
            // assign key
            // handle case where field is a clone
            $key = !empty($field['_clone']) && isset($field['__key']) ? $field['__key'] : $field['key'];
            
            // assign nonce
            $field['nonce'] = wp_create_nonce('acf_field_' . $this->name . '_' . $key);
            
        }
        
        return $field;
        
    }
    
    
    /**
     * load_value
     *
     * @param $value
     * @param $post_id
     * @param $field
     *
     * @return false|mixed|WP_Error|WP_Term
     */
    function load_value($value, $post_id, $field){
    
        // bail early if there is no post id
        if(!$post_id){
            return $value;
        }
    
        // bail early when local meta
        if(acfe_is_local_post_id($post_id)){
            return $value;
        }
    
        // bail early front-end form
        if(acfe_starts_with($post_id, 'acfe_form')){
            return $value;
        }
        
        // load_terms
        if($field['load_terms']){
            
            // get valid terms
            $value = acfe_as_array($value);
            
            $taxonomy = $field['taxonomy'];
            
            if(empty($taxonomy)){
                $taxonomy = acf_get_taxonomies();
            }
            
            // get terms
            $object_id = $this->get_object_id($post_id);
            $term_ids = wp_get_object_terms($object_id, $taxonomy, array('fields' => 'ids', 'orderby' => 'none'));
            
            // bail early if no terms
            if(empty($term_ids) || is_wp_error($term_ids)){
                return false;
            }
            
            // sort
            if(!empty($value)){
                
                $order = array();
                
                foreach($term_ids as $i => $v){
                    $order[ $i ] = array_search($v, $value);
                }
                
                array_multisort($order, $term_ids);
                
            }
            
            // update value
            $value = $term_ids;
            
        }
        
        // return
        return $value;
        
    }
    
    
    /**
     * update_value
     *
     * @param $value
     * @param $post_id
     * @param $field
     *
     * @return array|mixed
     */
    function update_value($value, $post_id, $field){
        
        // vars
        if(is_array($value)){
            $value = array_filter($value);
        }
    
        // bail early if there is no post id
        if(!$post_id){
            return $value;
        }
        
        // bail early when local meta
        if(acfe_is_local_post_id($post_id)){
            return $value;
        }
    
        // bail early front-end form
        if(acfe_starts_with($post_id, 'acfe_form')){
            return $value;
        }
        
        // save_terms
        if($field['save_terms']){
            
            // vars
            $taxonomies = $field['taxonomy'];
            
            if(empty($taxonomies)){
                $taxonomies = acf_get_taxonomies();
            }
            
            // taxonomies the current user may not save terms to (acf 6.8.13+)
            $refused = $this->get_refused_taxonomies($post_id, $taxonomies, $field);
            
            // keep the stored terms of refused taxonomies
            if($refused){
                $value = $this->keep_refused_terms($value, $post_id, $field, $taxonomies, $refused);
            }
            
            // force value to array
            $term_ids = acfe_as_array($value);
            
            // convert to int
            $term_ids = array_map('intval', $term_ids);
            
            foreach($taxonomies as $taxonomy){
                
                // the object terms of a refused taxonomy don't change
                if(in_array($taxonomy, $refused, true)){
                    continue;
                }
                
                $terms = array();
                
                foreach($term_ids as $term_id){
                    
                    $term = get_term($term_id);
                    
                    if($term && !is_wp_error($term) && $term->taxonomy === $taxonomy){
                        $terms[] = $term_id;
                    }
                    
                }
                
                // get existing term id's (from a previously saved field)
                $old_term_ids = isset($this->save_post_terms[ $taxonomy ]) ? $this->save_post_terms[ $taxonomy ] : array();
                
                // append
                $this->save_post_terms[ $taxonomy ] = array_merge($old_term_ids, $terms);
                
            }
            
            // if called directly from frontend update_field()
            if(!did_action('acf/save_post')){
                
                $this->save_post($post_id);
                return $value;
                
            }
            
        }
        
        // return
        return $value;
        
    }
    
    
    /**
     * format_value
     *
     * @param $value
     * @param $post_id
     * @param $field
     *
     * @return array|false|mixed|string[]
     */
    function format_value($value, $post_id, $field){
    
        // Bail early
        if(empty($value)){
            return $value;
        }
    
        // Vars
        $is_array = is_array($value);
        $value = acfe_as_array($value);
    
        // Loop
        foreach($value as &$v){
        
            // Retrieve Object
            $object = get_term($v);
        
            if(!$object || is_wp_error($object)) continue;
        
            // Return: Object
            if($field['return_format'] === 'object'){
                $v = $object;
    
            // Return: Name
            }elseif($field['return_format'] === 'name'){
                $v = $object->name;
            }
        
        }
    
        // Do not return array
        if(!$is_array){
            $value = acfe_unarray($value);
        }
    
        // Return
        return $value;
        
    }
    
    
    /**
     * format_front_value
     *
     * @param $formatted
     * @param $unformatted
     * @param $post_id
     * @param $field
     * @param $form
     *
     * @return string
     */
    function format_front_value($formatted, $unformatted, $post_id, $field, $form){
        
        // vars
        $value = acfe_as_array($unformatted);
        $array = array();
        
        // loop values
        foreach($value as $term_id){
            
            // get term
            $term = get_term($term_id);
            
            // validate
            if($term && !is_wp_error($term)){
                $array[] = $term->name;
            }
            
        }
        
        // merge
        return implode(', ', $array);
        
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
        
        // cast array
        $value = acfe_as_array($value);
        
        // field key
        // handle case where field is a clone: seamless clone sub fields have a composite key unknown to acf_get_field()
        $field_key = !empty($field['_clone']) && isset($field['__key']) ? $field['__key'] : $field['key'];
        
        // loop values
        foreach($value as $v){
            
            // get term
            $term = get_term($v);
            
            // check post exists
            if(!$term || is_wp_error($term)){
                return false;
            }
            
            // query terms
            $query = $this->get_ajax_query(array(
                'field_key' => $field_key,
                'post_id'   => $form['post_id'],
                'include'   => $v,
            ));
            
            // bail early
            if(empty($query)){
                return false;
            }
            
            // get results
            $results = acfe_get($query, 'results');
            $results = acfe_as_array($results);
            
            // loop results
            $found = false;
            foreach($results as $result){
                if((int) $result['id'] === (int) $v){
                    $found = true;
                    break;
                }
            }
            
            // term not found
            if(!$found){
                return false;
            }
            
        }
        
        // return
        return $valid;
        
    }
    
    
    /**
     * save_post
     *
     * @param $post_id
     */
    function save_post($post_id){
        
        // bail ealry if no terms
        if(empty($this->save_post_terms)){
            return;
        }
    
        // object id
        $object_id = $this->get_object_id($post_id);
        
        // loop
        foreach($this->save_post_terms as $taxonomy => $term_ids){
            
            // save
            wp_set_object_terms($object_id, $term_ids, $taxonomy, false);
            
        }
        
        // reset array ( WP saves twice )
        $this->save_post_terms = array();
        
    }
    
    
    /**
     * get_object_id
     *
     * Returns the object ID used for the term relationships of a post ID, decoded like the ACF Taxonomy field does:
     * "woo_order_123", "attachment_5", "menu_5" and "menu_item_5" use their object. Options pages, widgets and blocks keep
     * their non-numeric ID, which WordPress casts to object 0.
     * Multisite site IDs ("blog_5", "site_5") keep their ID too: their number is a site, not an object of the current site.
     *
     * @param $post_id
     *
     * @return int|string
     */
    function get_object_id($post_id){
        
        // vars
        $decoded = acf_decode_post_id($post_id);
        
        // site ids aren't objects of the current site
        if($decoded['type'] === 'blog'){
            return $post_id;
        }
        
        // return
        return $decoded['id'];
        
    }
    
    
    /**
     * get_refused_taxonomies
     *
     * Returns the taxonomies the current user may not save terms to, with the rule of the ACF 6.8.13 Taxonomy field.
     * Only values submitted through a form or the REST API are checked, not update_field(), WP-CLI or cron.
     * Posts and orders need the taxonomy's assign_terms capability, except in front-end forms (acf_form() and ACFE forms).
     * Users, comments and terms share the term relationships table with posts, so when a post type uses the taxonomy,
     * they need edit access to every post type that uses it, and its assign_terms capability.
     * Other objects aren't checked.
     *
     * @param $post_id
     * @param $taxonomies
     * @param $field
     *
     * @return array
     */
    function get_refused_taxonomies($post_id, $taxonomies, $field){
        
        // acf 6.8.13+, like the acf taxonomy field
        if(!acfe_is_acf('6.8.13')){
            return array();
        }
        
        // vars
        $check = (bool) acf_get_data('acf_saving_submitted_values');
        $is_form = (bool) acf_get_data('acf_saving_front_end_form');
        $decoded = acf_decode_post_id($post_id);
        $name = $field['_name'];
        $key = $field['key'];
        $refused = array();
        
        // loop taxonomies
        foreach($taxonomies as $taxonomy){
            
            // vars
            $allowed = true;
            $tax = get_taxonomy($taxonomy);
            
            // terms in a taxonomy that doesn't exist can't be saved anyway
            if($check && $tax){
                
                switch($decoded['type']){
                    
                    case 'user':
                    case 'comment':
                    case 'term': {
                        $allowed = $this->can_save_terms_to_shared_object($tax);
                        break;
                    }
                    
                    case 'post':
                    case 'woo_order': {
                        $allowed = $is_form || current_user_can($tax->cap->assign_terms);
                        break;
                    }
                    
                }
                
            }
            
            // filters
            $allowed = apply_filters("acfe/fields/taxonomy_terms/allow_save_terms",               $allowed, $post_id, $taxonomy, $field);
            $allowed = apply_filters("acfe/fields/taxonomy_terms/allow_save_terms/name={$name}",  $allowed, $post_id, $taxonomy, $field);
            $allowed = apply_filters("acfe/fields/taxonomy_terms/allow_save_terms/key={$key}",    $allowed, $post_id, $taxonomy, $field);
            
            if(!$allowed){
                $refused[] = $taxonomy;
            }
            
        }
        
        // return
        return $refused;
        
    }
    
    
    /**
     * keep_refused_terms
     *
     * Returns the value to save when the current user may not save terms to some taxonomies, like the ACF 6.8.13 Taxonomy field.
     * Outside rows, refused taxonomies keep their stored terms, and when every taxonomy is refused, the field keeps its stored value.
     * In Repeater and Flexible Content rows, which can move, a submitted term of a refused taxonomy is only kept when the field
     * already had it selected in any row.
     *
     * @param $value
     * @param $post_id
     * @param $field
     * @param $taxonomies
     * @param $refused
     *
     * @return mixed
     */
    function keep_refused_terms($value, $post_id, $field, $taxonomies, $refused){
        
        // vars
        $is_submitted = (bool) acf_get_data('acf_saving_submitted_values');
        $is_in_row = $is_submitted && $this->is_in_row($field);
        $allowed = array_diff($taxonomies, $refused);
        $kept = array();
        
        // outside rows: refused taxonomies keep their stored terms
        if(!$is_in_row){
            
            $stored_post_id = _acf_get_stored_values_post_id($post_id);
            $stored = acf_get_metadata_by_field($stored_post_id, $field);
            
            // every taxonomy is refused: keep the stored value
            if(empty($allowed)){
                return $stored;
            }
            
            $kept = $this->get_term_ids_in_taxonomies($value, $allowed);
            $stored_ids = $this->get_term_ids_in_taxonomies($stored, $refused);
            $kept = array_merge($kept, $stored_ids);
            
        // rows: refused taxonomies only keep the terms already selected
        }else{
            
            $selected = $this->get_selected_term_ids($post_id, $field, $taxonomies);
            $term_ids = acfe_as_array($value);
            
            // loop term ids
            foreach($term_ids as $term_id){
                
                $is_allowed = (bool) $this->get_term_ids_in_taxonomies($term_id, $allowed);
                $is_selected = is_numeric($term_id) && in_array((int) $term_id, $selected, true);
                
                if($is_allowed || $is_selected){
                    $kept[] = $term_id;
                }
                
            }
            
        }
        
        // single value (radio, select)
        if(!is_array($value)){
            return isset($kept[0]) ? $kept[0] : '';
        }
        
        // return
        return $kept;
        
    }
    
    
    /**
     * get_term_ids_in_taxonomies
     *
     * Returns the term IDs of a value whose term belongs to one of the taxonomies.
     *
     * @param $value
     * @param $taxonomies
     *
     * @return array
     */
    function get_term_ids_in_taxonomies($value, $taxonomies){
        
        // vars
        $term_ids = acfe_as_array($value);
        $found = array();
        
        // loop term ids
        foreach($term_ids as $term_id){
            
            if(!is_numeric($term_id)){
                continue;
            }
            
            $term = get_term((int) $term_id);
            
            if($term && !is_wp_error($term) && in_array($term->taxonomy, $taxonomies, true)){
                $found[] = $term_id;
            }
            
        }
        
        // return
        return $found;
        
    }
    
    
    /**
     * get_selected_term_ids
     *
     * Returns the term IDs a field had selected on an object before the current save, in any row, plus the object terms
     * it loads with Load Terms on posts. The stored IDs are read once per object and field, before its first row is saved,
     * and kept until the save finishes (see reset_selected_term_ids()), like the ACF 6.8.13 Taxonomy field.
     *
     * @param $post_id
     * @param $field
     * @param $taxonomies
     *
     * @return array
     */
    function get_selected_term_ids($post_id, $field, $taxonomies){
        
        // vars
        $stored_post_id = _acf_get_stored_values_post_id($post_id);
        $cache_key = "{$stored_post_id}:{$field['key']}";
        
        // read the stored ids once
        if(!isset($this->selected_term_ids[ $cache_key ])){
            
            $ids = array();
            $meta = acf_get_meta($stored_post_id);
            $meta = acfe_as_array($meta);
            
            // loop meta
            foreach($meta as $name => $meta_value){
                
                // a value of this field, in any row (a seamless clone may reference the cloned field key)
                $reference = acfe_get($meta, "_{$name}");
                
                if($reference !== $field['key'] && (empty($field['__key']) || $reference !== $field['__key'])){
                    continue;
                }
                
                $meta_value = acfe_as_array($meta_value);
                
                foreach($meta_value as $id){
                    if(is_numeric($id)){
                        $ids[] = (int) $id;
                    }
                }
                
            }
            
            $this->selected_term_ids[ $cache_key ] = $ids;
            
        }
        
        // vars
        $ids = $this->selected_term_ids[ $cache_key ];
        
        // values saved without a field key reference: the row's own stored value, read before this row is saved
        $own = acf_get_metadata_by_field($stored_post_id, $field);
        $own = acfe_as_array($own);
        
        foreach($own as $id){
            if(is_numeric($id)){
                $ids[] = (int) $id;
            }
        }
        
        // load terms: only posts and orders have terms of their own
        $decoded = acf_decode_post_id($stored_post_id);
        
        if($field['load_terms'] && in_array($decoded['type'], array('post', 'woo_order'), true) && is_numeric($decoded['id']) && $decoded['id']){
            
            $existing = array_filter($taxonomies, 'taxonomy_exists');
            $term_ids = wp_get_object_terms((int) $decoded['id'], $existing, array('fields' => 'ids'));
            
            if(is_array($term_ids)){
                $term_ids = array_map('intval', $term_ids);
                $ids = array_merge($ids, $term_ids);
            }
            
        }
        
        // return
        return $ids;
        
    }
    
    
    /**
     * reset_selected_term_ids
     *
     * acf/save_post:99
     */
    function reset_selected_term_ids(){
        $this->selected_term_ids = array();
    }
    
    
    /**
     * can_save_terms_to_shared_object
     *
     * Checks whether the current user may save terms in a taxonomy to a user, comment or term.
     * Those terms are also assigned to the post with the same ID, so when a post type uses the taxonomy, the current user
     * needs to be able to edit every post of every post type that uses it, and to assign its terms.
     * Same as the private method of the ACF 6.8.13 Taxonomy field.
     *
     * @param $tax
     *
     * @return bool
     */
    function can_save_terms_to_shared_object($tax){
        
        // vars
        $uses_post_type = false;
        $object_types = (array) $tax->object_type;
        
        // loop object types
        foreach($object_types as $object_type){
            
            // attachment taxonomies can be registered for a mime type, such as "attachment:image"
            $object_type = (string) $object_type;
            $post_type = strtok($object_type, ':');
            
            if(!$post_type || !post_type_exists($post_type)){
                continue;
            }
            
            // vars
            $uses_post_type = true;
            $post_type_object = get_post_type_object($post_type);
            $cap = $post_type_object->cap;
            
            // post types without map_meta_cap don't have the published and private capabilities
            if(!$post_type_object->map_meta_cap){
                
                if(!$this->has_primitive_cap($cap->edit_post)){
                    return false;
                }
                
                continue;
                
            }
            
            foreach(array('edit_others_posts', 'edit_published_posts', 'edit_private_posts') as $name){
                if(!current_user_can($cap->$name)){
                    return false;
                }
            }
            
        }
        
        // no post can have terms in a taxonomy no post type uses
        if(!$uses_post_type){
            return true;
        }
        
        // return
        return current_user_can($tax->cap->assign_terms);
        
    }
    
    
    /**
     * has_primitive_cap
     *
     * Checks whether the current user has a primitive capability, as WP_User::has_cap() does after mapping.
     * current_user_can() treats a default-named edit_post capability as a meta capability that needs a post ID.
     * Same as the private method of the ACF 6.8.13 Taxonomy field.
     *
     * @param $cap
     *
     * @return bool
     */
    function has_primitive_cap($cap){
        
        // vars
        $user = wp_get_current_user();
        $cap = (string) $cap;
        
        if(!$user->exists() || $cap === '' || $cap === 'do_not_allow'){
            return false;
        }
        
        if(is_multisite() && is_super_admin($user->ID)){
            return true;
        }
        
        // this filter is documented in wp-includes/class-wp-user.php
        $capabilities = apply_filters('user_has_cap', $user->allcaps, array($cap), array($cap, $user->ID), $user);
        
        // return
        return !empty($capabilities[ $cap ]);
        
    }
    
    
    /**
     * is_in_row
     *
     * Checks whether a field is saved in a Repeater or Flexible Content row, at any depth.
     * Rows add their index to the names of their sub fields ("rows_0_terms"), while Group and Clone sub fields only add
     * their parent's name. Same as the private method of the ACF 6.8.13 Taxonomy field.
     *
     * @param $field
     *
     * @return bool
     */
    function is_in_row($field){
        
        // vars
        $name = isset($field['name']) ? (string) $field['name'] : '';
        $_name = isset($field['_name']) ? (string) $field['_name'] : '';
        
        if($_name === ''){
            return true;
        }
        
        if($name === $_name){
            return false;
        }
        
        // vars
        $suffix = "_{$_name}";
        $length = strlen($suffix);
        $prefix = (string) substr($name, 0, -$length);
        
        // a name that doesn't end with the field's own name was changed by other code
        if($prefix === '' || $prefix . $suffix !== $name){
            return true;
        }
        
        // return
        return (bool) preg_match('/(^|_)\d+(_|$)/', $prefix);
        
    }
    
    
    /**
     * get_terms
     *
     * @param $field
     * @param $args
     *
     * @return array
     */
    function get_terms($field, $args = array()){
        
        // taxonomy
        $field['taxonomy'] = acfe_as_array($field['taxonomy']);
        
        // choices
        $choices = array();
        
        // get allowed taxonomies
        $taxonomies = $field['taxonomy'];
        $taxonomies = array_filter($taxonomies, 'taxonomy_exists');
        $taxonomies = array_values($taxonomies);
        
        // append all taxonomies if empty
        $taxonomies = acf_get_taxonomy_labels($taxonomies);
        $taxonomies = array_keys($taxonomies);
        
        // parse args
        $args = wp_parse_args($args, array(
            'taxonomy' => $taxonomies
        ));
        
        // get terms
        $all_terms = acf_get_terms($args);
        
        if(empty($all_terms)){
            return $choices;
        }
        
        // add to choices
        $choices = $this->filter_terms($all_terms, $field);
        
        return $choices;
        
    }
    
    
    /**
     * filter_terms
     *
     * @param $all_terms
     * @param $field
     *
     * @return array
     */
    function filter_terms($all_terms, $field){
        
        if(empty($field['taxonomy']) && empty($field['allow_terms'])){
            
            $terms = wp_list_pluck($all_terms, 'term_id');
            $terms = array_unique($terms);
            
            $choices = $this->convert_terms_to_choices($terms, $field);
            
            return $choices;
            
        }
        
        $terms = array();
        
        // Filter taxonomy terms
        if(!empty($field['taxonomy'])){
            
            $allowed_tax_terms = array();
            
            foreach($all_terms as $term){
                
                if(in_array($term->taxonomy, $field['taxonomy'])){
                    $allowed_tax_terms[] = $term;
                }
                
            }
            
            $all_terms = $allowed_tax_terms;
            
        }
        
        if(empty($field['allow_terms'])){
            
            $terms = $all_terms;
            
        // Filter allowed terms
        }else{
            
            // Add term level
            foreach($all_terms as $term_id => &$_term){
                
                $level = acfe_get_term_level($_term->term_id, $_term->taxonomy);
                $_term->level = $level;
                
            }
            
            foreach($field['allow_terms'] as $id){
                
                // All terms
                if(acfe_starts_with($id, 'all_')){
                    
                    $taxonomy = substr($id, 4);
                    
                    $level = false;
                    
                    if(stripos($taxonomy, '|') !== false){
                        
                        $level = explode('|', $taxonomy);
                        $taxonomy = $level[0];
                        $level = $level[1];
                        
                    }
                    
                    if(!empty($field['taxonomy']) && !in_array($taxonomy, $field['taxonomy'])){
                        continue;
                    }
                    
                    $keep = array();
                    
                    if($level){
                        
                        foreach($all_terms as $all_term){
                            if((int) $all_term->level === (int) $level && $all_term->taxonomy === $taxonomy){
                                $keep[] = $all_term;
                            }
                        }
                        
                    }else{
                        
                        foreach($all_terms as $all_term){
                            if($all_term->taxonomy === $taxonomy){
                                $keep[] = $all_term;
                            }
                        }
                        
                    }
                    
                    $terms = array_merge($terms, $keep);
                    
                }
                
                // Terms all childs
                elseif(acfe_ends_with($id, '_all_childs')){
                    
                    $term_id = substr($id, 0, -11);
                    $term = get_term($term_id);
                    
                    // deleted term or unregistered taxonomy
                    if(!$term || is_wp_error($term)){
                        continue;
                    }
                    
                    $taxonomy = $term->taxonomy;
                    
                    if(!empty($field['taxonomy']) && !in_array($taxonomy, $field['taxonomy'])){
                        continue;
                    }
                    
                    $keep = array();
                    
                    foreach($all_terms as $all_term){
                        
                        if($all_term->taxonomy === $taxonomy){
                            
                            $term_childs = get_term_children($term_id, $taxonomy);
                            
                            if(in_array($all_term->term_id, $term_childs)){
                                $keep[] = $all_term;
                            }
                            
                        }
                        
                    }
                    
                    // sort into hierachial order
                    // only when no term is lost: the sort drops the terms whose parent was not queried (search or include)
                    if(is_taxonomy_hierarchical($taxonomy)){
                        
                        $sorted = _get_term_children($term_id, $keep, $taxonomy);
                        $sorted = acfe_as_array($sorted);
                        
                        if(count($sorted) === count($keep)){
                            $keep = $sorted;
                        }
                        
                    }
                    
                    $terms = array_merge($terms, $keep);
                    
                }
                
                // Terms direct childs
                elseif(acfe_ends_with($id, '_childs')){
                    
                    $term_id = substr($id, 0, -7);
                    $term = get_term($term_id);
                    
                    // deleted term or unregistered taxonomy
                    if(!$term || is_wp_error($term)){
                        continue;
                    }
                    
                    $taxonomy = $term->taxonomy;
                    
                    if(!empty($field['taxonomy']) && !in_array($taxonomy, $field['taxonomy'])){
                        continue;
                    }
                    
                    $keep = array();
                    
                    foreach($all_terms as $all_term){
                        if((int) $all_term->parent === (int) $term_id && $all_term->taxonomy === $taxonomy){
                            $keep[] = $all_term;
                        }
                    }
                    
                    $terms = array_merge($terms, $keep);
                    
                }
                
                // Term
                else{
                    
                    $term = get_term($id);
                    
                    // deleted term or unregistered taxonomy
                    if(!$term || is_wp_error($term)){
                        continue;
                    }
                    
                    $taxonomy = $term->taxonomy;
                    
                    if(!empty($field['taxonomy']) && !in_array($taxonomy, $field['taxonomy'])){
                        continue;
                    }
                    
                    $keep = array();
                    
                    // keep the term only when the query returned it (search or include)
                    foreach($all_terms as $all_term){
                        if((int) $all_term->term_id === (int) $term->term_id){
                            $keep[] = $all_term;
                        }
                    }
                    
                    $terms = array_merge($terms, $keep);
                    
                }
                
            }
            
        }
        
        $terms = wp_list_pluck($terms, 'term_id');
        
        $terms = array_unique($terms);
        
        $choices = $this->convert_terms_to_choices($terms, $field);
        
        return $choices;
        
    }
    
    
    /**
     * convert_terms_to_choices
     *
     * @param $terms
     * @param $field
     *
     * @return array
     */
    function convert_terms_to_choices($terms, $field){
        
        $choices = array();
        
        if(empty($terms)){
            return $choices;
        }
        
        // get terms grouped by taxonomy
        //
        // array(
        //     Category => array(
        //         25 => WP_Term Object(...),
        //         26 => WP_Term Object(...),
        //     )
        // )
        $terms = acf_get_grouped_terms(array(
            'include' => $terms,
            'orderby' => 'include'
        ));
        
        // list terms grouped by taxonomy with names
        //
        // array(
        //     Category => array(
        //         25 => Category 1,
        //         26 => - Sub Category A,
        //     )
        // )
        $choices = acf_get_choices_from_grouped_terms($terms, 'name');
        
        //vars
        $name = $field['_name'];
        $key = $field['key'];
        $post_id = acfe_get_post_id();
        
        foreach($choices as $taxonomy => &$terms){
            
            foreach($terms as $term_id => &$text){
                
                //vars
                $term = get_term($term_id);
                
                // filters
                $text = apply_filters("acfe/fields/taxonomy_terms/result",              $text, $term, $field, $post_id);
                $text = apply_filters("acfe/fields/taxonomy_terms/result/name={$name}", $text, $term, $field, $post_id);
                $text = apply_filters("acfe/fields/taxonomy_terms/result/key={$key}",   $text, $term, $field, $post_id);
                
            }
            
        }
        
        return $choices;
        
    }
    
    
    /**
     * translate_field
     *
     * @param $field
     *
     * @return mixed
     */
    function translate_field($field){
        
        $field['placeholder'] = acf_translate($field['placeholder']);
        $field['search_placeholder'] = acf_translate($field['search_placeholder']);
        
        return $field;
        
    }
    
    
    /**
     * get_rest_schema
     *
     * @param $field
     *
     * @return array
     */
    function get_rest_schema(array $field){
        
        $schema = array(
            'type'     => array('string', 'array', 'null'),
            'required' => isset($field['required']) && $field['required'],
            'items'    => array(
                'type' => 'string',
            ),
        );
        
        return $schema;
        
    }

}

// initialize
acf_register_field_type('acfe_field_taxonomy_terms');

endif;