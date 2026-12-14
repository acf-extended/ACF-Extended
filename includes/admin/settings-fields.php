<?php

if(!defined('ABSPATH')){
    exit;
}

/**
 * Settings page fields
 *
 * Registered in their display order. Settings which don't exist in the installed ACF version are not displayed
 * ACFE Pro settings use 'pro' => true, and are only displayed with ACFE Pro
 */
 
// acf
acfe_register_settings_field(array(
    'label'         => 'Path',
    'name'          => 'path',
    'type'          => 'text',
    'description'   => 'Absolute path to ACF plugin folder including trailing slash.<br />Defaults to plugin_dir_path',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'URL',
    'name'          => 'url',
    'type'          => 'text',
    'description'   => 'URL to ACF plugin folder including trailing slash. Defaults to plugin_dir_url',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Show admin',
    'name'          => 'show_admin',
    'type'          => 'true_false',
    'description'   => 'Show/hide ACF menu item. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Strip slashes',
    'name'          => 'stripslashes',
    'type'          => 'true_false',
    'description'   => 'Runs the function stripslashes on all $_POST data. Some servers / WP installs may require this extra functionality. Defaults to false',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Local',
    'name'          => 'local',
    'type'          => 'true_false',
    'description'   => 'Enable/Disable local (PHP/json) fields. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Json',
    'name'          => 'json',
    'type'          => 'true_false',
    'description'   => 'Enable/Disable json fields. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Json folder (save)',
    'name'          => 'save_json',
    'type'          => 'text',
    'description'   => 'Absolute path to folder where json files will be created when field groups are saved.<br />Defaults to ‘acf-json’ folder within current theme',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Json folder (load)',
    'name'          => 'load_json',
    'type'          => 'text',
    'description'   => 'Array of absolutes paths to folders where field group json files can be read.<br />Defaults to an array containing at index 0, the ‘acf-json’ folder within current theme',
    'format'        => 'array',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Default language',
    'name'          => 'default_language',
    'type'          => 'text',
    'description'   => 'Language code of the default language. Defaults to an empty string.<br />If WPML is active, ACF will default this to the WPML default language setting',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Current language',
    'name'          => 'current_language',
    'type'          => 'text',
    'description'   => 'Language code of the current post’s language. Defaults to an empty string.<br />If WPML is active, ACF will default this to the WPML current language',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Capability',
    'name'          => 'capability',
    'type'          => 'text',
    'description'   => 'Capability used for ACF post types and if the current user can see the ACF menu item.<br />Defaults to ‘manage_options’.',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Uploader',
    'name'          => 'uploader',
    'type'          => 'text',
    'description'   => 'Default uploader of the File, Image and Icon Picker fields. Either wp or basic.<br />Defaults to wp',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Show updates',
    'name'          => 'show_updates',
    'type'          => 'true_false',
    'description'   => 'Enable/Disable updates to appear in plugin list and show/hide the ACF updates admin page.<br />Defaults to true.',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Show settings',
    'name'          => 'show_settings',
    'type'          => 'true_false',
    'description'   => 'Show/hide the settings tabs of the ACF Settings admin page. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enable Post Types',
    'name'          => 'enable_post_types',
    'type'          => 'true_false',
    'description'   => 'Enable/disable the ACF Post Types & Taxonomies UI. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enable Options Pages UI',
    'name'          => 'enable_options_pages_ui',
    'type'          => 'true_false',
    'description'   => 'Enable/disable the ACF Options Pages UI. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Auto load',
    'name'          => 'autoload',
    'type'          => 'true_false',
    'description'   => 'Whether the values saved by ACF in the options table are autoloaded.<br />Defaults to false',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'l10n',
    'name'          => 'l10n',
    'type'          => 'true_false',
    'description'   => 'Allows ACF to translate field and field group settings using the __() function.<br />Defaults to true. Useful to override translation without modifying the textdomain',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'l10n textdomain',
    'name'          => 'l10n_textdomain',
    'type'          => 'text',
    'description'   => 'Sets the text domain used when translating field and field group settings.<br />Defaults to an empty string. Strings will not be translated if this setting is empty',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Google API key',
    'name'          => 'google_api_key',
    'type'          => 'text',
    'description'   => 'Specify a Google Maps API authentication key to prevent usage limits.<br />Defaults to an empty string',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Google API client',
    'name'          => 'google_api_client',
    'type'          => 'text',
    'description'   => 'Specify a Google Maps API Client ID to prevent usage limits.<br />Not needed if using <code>google_api_key</code>. Defaults to an empty string',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enqueue Google Maps',
    'name'          => 'enqueue_google_maps',
    'type'          => 'true_false',
    'description'   => 'Allows ACF to enqueue and load the Google Maps API JS library.<br />Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enqueue Select2',
    'name'          => 'enqueue_select2',
    'type'          => 'true_false',
    'description'   => 'Allows ACF to enqueue and load the Select2 JS/CSS library.<br />Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Select2 version',
    'name'          => 'select2_version',
    'type'          => 'text',
    'description'   => 'Defines which version of Select2 library to enqueue. Either 3 or 4.<br />Defaults to 4 since ACF 5.6.0',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enqueue Date picker',
    'name'          => 'enqueue_datepicker',
    'type'          => 'true_false',
    'description'   => 'Allows ACF to enqueue and load the WP datepicker JS/CSS library.<br />Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enqueue Date Time picker',
    'name'          => 'enqueue_datetimepicker',
    'type'          => 'true_false',
    'description'   => 'Allows ACF to enqueue and load the datetimepicker JS/CSS library.<br />Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Row index offset',
    'name'          => 'row_index_offset',
    'type'          => 'text',
    'description'   => 'Defines the starting index used in all ‘loop’ and ‘row’ functions.<br />Defaults to 1 (1 is the first row), can be changed to 0 (0 is the first row)',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Remove WP meta box',
    'name'          => 'remove_wp_meta_box',
    'type'          => 'true_false',
    'description'   => 'Allows ACF to remove the default WP custom fields metabox. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Rest API enabled',
    'name'          => 'rest_api_enabled',
    'type'          => 'true_false',
    'description'   => 'Enables/disables the ACF REST API integration. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Rest API format',
    'name'          => 'rest_api_format',
    'type'          => 'text',
    'description'   => 'Defines how ACF formats field values in the REST API. Defaults to light',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Rest API Embed Links',
    'name'          => 'rest_api_embed_links',
    'type'          => 'true_false',
    'description'   => 'Enables/disables embed links for ACF fields in the REST API. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Preload Blocks',
    'name'          => 'preload_blocks',
    'type'          => 'true_false',
    'description'   => 'Allows ACF to preload the initial render html of ACF Blocks into the block editor. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enable Shortcode',
    'name'          => 'enable_shortcode',
    'type'          => 'true_false',
    'description'   => 'Enable the ACF shortcode. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enable Bidirection',
    'name'          => 'enable_bidirection',
    'type'          => 'true_false',
    'description'   => 'Enable/disable the ACF bidirectional relationships. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enable Block Bindings',
    'name'          => 'enable_block_bindings',
    'type'          => 'true_false',
    'description'   => 'Enable/disable the ACF Block Bindings source. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enable Meta Box Callback Edit',
    'name'          => 'enable_meta_box_cb_edit',
    'type'          => 'true_false',
    'description'   => 'Allows the meta box callback settings of ACF Post Types & Taxonomies to be edited. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enable Abilities',
    'name'          => 'enable_abilities',
    'type'          => 'true_false',
    'description'   => 'Let AI tools manage ACF data via the WordPress Abilities API. Defaults to true',
    'category'      => 'acf',
));

acfe_register_settings_field(array(
    'label'         => 'Enable Schema',
    'name'          => 'enable_schema',
    'type'          => 'true_false',
    'description'   => 'Output fields as schema.org JSON-LD structured data. Defaults to false',
    'category'      => 'acf',
));

// acfe
acfe_register_settings_field(array(
    'label'         => 'Theme Folder',
    'name'          => 'acfe/theme_folder',
    'type'          => 'text',
    'description'   => 'Detected Theme Folder',
    'category'      => 'acfe',
));

acfe_register_settings_field(array(
    'label'         => 'Theme Path',
    'name'          => 'acfe/theme_path',
    'type'          => 'text',
    'description'   => 'Detected Theme Path',
    'category'      => 'acfe',
));

acfe_register_settings_field(array(
    'label'         => 'Theme URL',
    'name'          => 'acfe/theme_url',
    'type'          => 'text',
    'description'   => 'Detected Theme URL',
    'category'      => 'acfe',
));

// autosync
acfe_register_settings_field(array(
    'label'         => 'Json',
    'name'          => 'acfe/json',
    'type'          => 'true_false',
    'description'   => 'Whether Json AutoSync is enabled',
    'category'      => 'autosync',
));

acfe_register_settings_field(array(
    'label'         => 'Json: Load',
    'name'          => 'acfe/json_load',
    'type'          => 'text',
    'description'   => 'Json AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
));

acfe_register_settings_field(array(
    'label'         => 'Json: Save',
    'name'          => 'acfe/json_save',
    'type'          => 'text',
    'description'   => 'Json AutoSync saving path',
    'category'      => 'autosync',
));

acfe_register_settings_field(array(
    'label'         => 'PHP',
    'name'          => 'acfe/php',
    'type'          => 'true_false',
    'description'   => 'Whether PHP AutoSync is enabled',
    'category'      => 'autosync',
));

acfe_register_settings_field(array(
    'label'         => 'PHP: Load',
    'name'          => 'acfe/php_load',
    'type'          => 'text',
    'description'   => 'PHP AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
));

acfe_register_settings_field(array(
    'label'         => 'PHP: Save',
    'name'          => 'acfe/php_save',
    'type'          => 'text',
    'description'   => 'PHP AutoSync saving path',
    'category'      => 'autosync',
));

// autosync: block types
acfe_register_settings_field(array(
    'label'         => 'Block Types Json: Load',
    'name'          => 'acfe/json_load/block_types',
    'type'          => 'text',
    'description'   => 'Block Types Json AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Block Types Json: Save',
    'name'          => 'acfe/json_save/block_types',
    'type'          => 'text',
    'description'   => 'Block Types Json AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Block Types PHP: Load',
    'name'          => 'acfe/php_load/block_types',
    'type'          => 'text',
    'description'   => 'Block Types PHP AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Block Types PHP: Save',
    'name'          => 'acfe/php_save/block_types',
    'type'          => 'text',
    'description'   => 'Block Types PHP AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

// autosync: forms
acfe_register_settings_field(array(
    'label'         => 'Forms Json: Load',
    'name'          => 'acfe/json_load/forms',
    'type'          => 'text',
    'description'   => 'Forms Json AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Forms Json: Save',
    'name'          => 'acfe/json_save/forms',
    'type'          => 'text',
    'description'   => 'Forms Json AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Forms PHP: Load',
    'name'          => 'acfe/php_load/forms',
    'type'          => 'text',
    'description'   => 'Forms PHP AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Forms PHP: Save',
    'name'          => 'acfe/php_save/forms',
    'type'          => 'text',
    'description'   => 'Forms PHP AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

// autosync: options pages
acfe_register_settings_field(array(
    'label'         => 'Options Pages Json: Load',
    'name'          => 'acfe/json_load/options_pages',
    'type'          => 'text',
    'description'   => 'Options Pages Json AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Options Pages Json: Save',
    'name'          => 'acfe/json_save/options_pages',
    'type'          => 'text',
    'description'   => 'Options Pages Json AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Options Pages PHP: Load',
    'name'          => 'acfe/php_load/options_pages',
    'type'          => 'text',
    'description'   => 'Options Pages PHP AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Options Pages PHP: Save',
    'name'          => 'acfe/php_save/options_pages',
    'type'          => 'text',
    'description'   => 'Options Pages PHP AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

// autosync: post types
acfe_register_settings_field(array(
    'label'         => 'Post Types Json: Load',
    'name'          => 'acfe/json_load/post_types',
    'type'          => 'text',
    'description'   => 'Post Types Json AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Post Types Json: Save',
    'name'          => 'acfe/json_save/post_types',
    'type'          => 'text',
    'description'   => 'Post Types Json AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Post Types PHP: Load',
    'name'          => 'acfe/php_load/post_types',
    'type'          => 'text',
    'description'   => 'Post Types PHP AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Post Types PHP: Save',
    'name'          => 'acfe/php_save/post_types',
    'type'          => 'text',
    'description'   => 'Post Types PHP AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

// autosync: taxonomies
acfe_register_settings_field(array(
    'label'         => 'Taxonomies Json: Load',
    'name'          => 'acfe/json_load/taxonomies',
    'type'          => 'text',
    'description'   => 'Taxonomies Json AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Taxonomies Json: Save',
    'name'          => 'acfe/json_save/taxonomies',
    'type'          => 'text',
    'description'   => 'Taxonomies Json AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Taxonomies PHP: Load',
    'name'          => 'acfe/php_load/taxonomies',
    'type'          => 'text',
    'description'   => 'Taxonomies PHP AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Taxonomies PHP: Save',
    'name'          => 'acfe/php_save/taxonomies',
    'type'          => 'text',
    'description'   => 'Taxonomies PHP AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

// autosync: templates
acfe_register_settings_field(array(
    'label'         => 'Templates Json: Load',
    'name'          => 'acfe/json_load/templates',
    'type'          => 'text',
    'description'   => 'Templates Json AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Templates Json: Save',
    'name'          => 'acfe/json_save/templates',
    'type'          => 'text',
    'description'   => 'Templates Json AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Templates PHP: Load',
    'name'          => 'acfe/php_load/templates',
    'type'          => 'text',
    'description'   => 'Templates PHP AutoSync load paths (array)',
    'format'        => 'array',
    'category'      => 'autosync',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Templates PHP: Save',
    'name'          => 'acfe/php_save/templates',
    'type'          => 'text',
    'description'   => 'Templates PHP AutoSync saving path',
    'category'      => 'autosync',
    'pro'           => true,
));

// modules
acfe_register_settings_field(array(
    'label'         => 'Author',
    'name'          => 'acfe/modules/author',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Author module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Block Types',
    'name'          => 'acfe/modules/block_types',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Block Types module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Categories',
    'name'          => 'acfe/modules/categories',
    'type'          => 'true_false',
    'description'   => 'Enable/disable the Field Group Categories taxonomy. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Classic Editor',
    'name'          => 'acfe/modules/classic_editor',
    'type'          => 'true_false',
    'description'   => 'Enable the Classic Editor module. Defaults to false',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Developer mode',
    'name'          => 'acfe/dev',
    'type'          => 'true_false',
    'description'   => 'Show/hide the advanced WP post meta box. Defaults to false',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Force Sync',
    'name'          => 'acfe/modules/force_sync',
    'type'          => 'true_false',
    'description'   => 'Enable the Force Sync module. Defaults to false',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Force Sync: Delete',
    'name'          => 'acfe/modules/force_sync/delete',
    'type'          => 'true_false',
    'description'   => 'Sync deleted field groups files. Force Sync must be enabled. Defaults to false',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Forms',
    'name'          => 'acfe/modules/forms',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Forms module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Forms: Shortcode Preview',
    'name'          => 'acfe/modules/forms/shortcode_preview',
    'type'          => 'text',
    'description'   => 'Display <code>[acfe_form]</code> shortcode preview in editors. Defaults to false',
    'format'        => 'array',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Forms: Top Level',
    'name'          => 'acfe/modules/forms/top_level',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Forms module as top level menu. Defaults to false',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Global Field Condition',
    'name'          => 'acfe/modules/global_field_condition',
    'type'          => 'true_false',
    'description'   => 'Enable the Global Field Condition module. Defaults to true',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Multilingual',
    'name'          => 'acfe/modules/multilang',
    'type'          => 'true_false',
    'description'   => 'Enable/disable Multilang compatibility module for WPML & Polylang. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Options',
    'name'          => 'acfe/modules/options',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Options module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Options Pages',
    'name'          => 'acfe/modules/options_pages',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Options Pages module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Performance',
    'name'          => 'acfe/modules/performance',
    'type'          => 'text',
    'description'   => 'Performance engine (ultra or hybrid), or a configuration array written as json. Defaults to false',
    'format'        => 'json',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Post Types',
    'name'          => 'acfe/modules/post_types',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Post Types module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Rewrite Rules',
    'name'          => 'acfe/modules/rewrite_rules',
    'type'          => 'true_false',
    'description'   => 'Enable the Rewrite Rules UI. Defaults to true',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Screen Layouts',
    'name'          => 'acfe/modules/screen_layouts',
    'type'          => 'true_false',
    'description'   => 'Enable the Columns Screen Layouts. Defaults to true',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Scripts',
    'name'          => 'acfe/modules/scripts',
    'type'          => 'true_false',
    'description'   => 'Enable the Scripts UI. Defaults to true',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Scripts Demo',
    'name'          => 'acfe/modules/scripts/demo',
    'type'          => 'true_false',
    'description'   => 'Enable Demo Scripts. Defaults to false',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'Taxonomies',
    'name'          => 'acfe/modules/taxonomies',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Taxonomies module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'Templates',
    'name'          => 'acfe/modules/templates',
    'type'          => 'true_false',
    'description'   => 'Enable the Templates module. Defaults to true',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'UI Enhancements',
    'name'          => 'acfe/modules/ui',
    'type'          => 'true_false',
    'description'   => 'Show/hide All UI enhancements module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'UI Enhancements: Attachment',
    'name'          => 'acfe/modules/attachment_ui',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Attachment UI enhancements module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'UI Enhancements: Field Group',
    'name'          => 'acfe/modules/field_group_ui',
    'type'          => 'true_false',
    'description'   => 'Enable the enhanced Field Group UI module. Defaults to true',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'UI Enhancements: Post',
    'name'          => 'acfe/modules/post_ui',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Post UI enhancements module. Defaults to true',
    'category'      => 'modules',
    'pro'           => true,
));

acfe_register_settings_field(array(
    'label'         => 'UI Enhancements: Settings',
    'name'          => 'acfe/modules/settings_ui',
    'type'          => 'true_false',
    'description'   => 'Show/hide the WP Settings UI enhancements module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'UI Enhancements: Term',
    'name'          => 'acfe/modules/term_ui',
    'type'          => 'true_false',
    'description'   => 'Show/hide the Term UI enhancements module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'UI Enhancements: User',
    'name'          => 'acfe/modules/user_ui',
    'type'          => 'true_false',
    'description'   => 'Show/hide the User UI enhancements module. Defaults to true',
    'category'      => 'modules',
));

acfe_register_settings_field(array(
    'label'         => 'UI Enhancements: WP 7.0',
    'name'          => 'acfe/modules/wp7_ui',
    'type'          => 'true_false',
    'description'   => 'Enable the WordPress 7.0 UI enhancements module. Defaults to true',
    'category'      => 'modules',
));

// fields
acfe_register_settings_field(array(
    'label'         => 'reCaptcha: Secret key',
    'name'          => 'acfe/field/recaptcha/secret_key',
    'type'          => 'text',
    'description'   => 'The default reCaptcha secret key',
    'category'      => 'fields',
));

acfe_register_settings_field(array(
    'label'         => 'reCaptcha: Site key',
    'name'          => 'acfe/field/recaptcha/site_key',
    'type'          => 'text',
    'description'   => 'The default reCaptcha site key',
    'category'      => 'fields',
));

acfe_register_settings_field(array(
    'label'         => 'reCaptcha: Version',
    'name'          => 'acfe/field/recaptcha/version',
    'type'          => 'text',
    'description'   => 'The default reCaptcha version',
    'category'      => 'fields',
));

acfe_register_settings_field(array(
    'label'         => 'reCaptcha: V2 size',
    'name'          => 'acfe/field/recaptcha/v2/size',
    'type'          => 'text',
    'description'   => 'The default reCaptcha v2 size',
    'category'      => 'fields',
));

acfe_register_settings_field(array(
    'label'         => 'reCaptcha: V2 theme',
    'name'          => 'acfe/field/recaptcha/v2/theme',
    'type'          => 'text',
    'description'   => 'The default reCaptcha v2 theme',
    'category'      => 'fields',
));

acfe_register_settings_field(array(
    'label'         => 'reCaptcha: V3 hide logo',
    'name'          => 'acfe/field/recaptcha/v3/hide_logo',
    'type'          => 'true_false',
    'description'   => 'Show/hide reCaptcha v3 logo',
    'category'      => 'fields',
));

acfe_register_settings_field(array(
    'label'         => 'Compatibility: Field Group',
    'name'          => 'acfe/compatibility/legacy_field_group',
    'type'          => 'true_false',
    'description'   => 'Enforce legacy Field Group settings structure when migrating to ACFE 0.9.2.6+',
    'category'      => 'fields',
));

acfe_register_settings_field(array(
    'label'         => 'Compatibility: Title/Toggle',
    'name'          => 'acfe/compatibility/legacy_title_toggle',
    'type'          => 'true_false',
    'description'   => 'Enforce legacy Flexible Content Title/Toggle settings when migrating to ACF 6.5+',
    'category'      => 'fields',
));

acfe_register_settings_field(array(
    'label'         => 'Compatibility: Post Status Labels',
    'name'          => 'acfe/compatibility/core_status_labels',
    'type'          => 'true_false',
    'description'   => 'Also search WordPress core post status labels in english and in all installed languages when converting post status labels saved in ACFE 0.9.2.8 back to slugs. Defaults to false',
    'category'      => 'fields',
));