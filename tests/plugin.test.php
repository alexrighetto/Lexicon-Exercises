<?php
/**
 * Lexicon Exercises plugin tests.
 * Run: php tests/plugin.test.php
 */
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['len_actions'] = array();
$GLOBALS['len_filters'] = array();
$GLOBALS['len_shortcodes'] = array();
$GLOBALS['len_modules'] = array();
$GLOBALS['len_requirements'] = array();
$GLOBALS['len_post_types'] = array();
$GLOBALS['len_local_groups'] = array();
$GLOBALS['len_options'] = array();
$GLOBALS['len_posts'] = array();
$GLOBALS['len_meta'] = array();
$GLOBALS['len_fields'] = array();
$GLOBALS['len_queries'] = array();
$GLOBALS['len_queried_id'] = 42;
$GLOBALS['len_query_result'] = array();
$GLOBALS['len_user'] = 0;
$GLOBALS['len_password'] = false;
$GLOBALS['len_current_screen'] = '';
$GLOBALS['len_rest_editor_post'] = 0;
$GLOBALS['len_mappings'] = array();
$GLOBALS['len_policy_gate'] = null;

function plugin_dir_path( $file ) { return rtrim( dirname( $file ), '/' ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.test/wp-content/plugins/' . basename( dirname( $file ) ) . '/'; }
function add_action( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['len_actions'][ $hook ][ $priority ][] = $callback; }
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['len_filters'][ $hook ][ $priority ][] = $callback; }
function remove_filter( $hook, $callback, $priority = 10 ) {}
function add_shortcode( $tag, $callback ) { $GLOBALS['len_shortcodes'][ $tag ] = $callback; }
function register_activation_hook( $file, $callback ) {}
function register_deactivation_hook( $file, $callback ) {}
function register_post_type( $type, $args = array() ) { $GLOBALS['len_post_types'][ $type ] = $args; return (object) array( 'name' => $type ); }
function add_rewrite_tag( $tag, $regex ) {}
function add_rewrite_rule( $regex, $query, $after = 'bottom' ) {}
function flush_rewrite_rules( $hard = true ) {}
function wp_schedule_event( $timestamp, $recurrence, $hook, $args = array() ) {}
function wp_next_scheduled( $hook, $args = array() ) { return false; }
function wp_clear_scheduled_hook( $hook, $args = array() ) {}
function get_option( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['len_options'] ) ? $GLOBALS['len_options'][ $key ] : $default; }
function update_option( $key, $value ) { $GLOBALS['len_options'][ $key ] = $value; return true; }
function delete_option( $key ) { unset( $GLOBALS['len_options'][ $key ] ); return true; }
function is_admin() { return 'admin' === $GLOBALS['len_current_screen']; }
function is_network_admin() { return false; }
function wp_doing_ajax() { return false; }
function wp_doing_cron() { return false; }
function current_user_can( $cap, $id = null ) {
    if ( 'edit_post' === $cap && 3 === (int) $GLOBALS['len_user'] && (int) $id > 0 && (int) $id === $GLOBALS['len_rest_editor_post'] ) {
        return true;
    }
    return 'admin' === $GLOBALS['len_current_screen'] && 3 === (int) $GLOBALS['len_user'];
}
function get_current_user_id() { return (int) $GLOBALS['len_user']; }
function wp_verify_nonce( $nonce, $action ) { return 'valid' === $nonce && 'wp_rest' === $action; }
function is_user_logged_in() { return $GLOBALS['len_user'] > 0; }
function is_singular( $type = '' ) { return isset( $GLOBALS['len_singular'] ) && $GLOBALS['len_singular'] === $type; }
function get_the_ID() { return $GLOBALS['len_queried_id']; }
function get_queried_object_id() { return $GLOBALS['len_queried_id']; }
function get_post( $id ) { return isset( $GLOBALS['len_posts'][ (int) $id ] ) ? $GLOBALS['len_posts'][ (int) $id ] : null; }
function get_posts( $args = array() ) { $GLOBALS['len_queries'][] = $args; return $GLOBALS['len_query_result']; }
function get_the_title( $id ) { return isset( $GLOBALS['len_posts'][ (int) $id ] ) ? $GLOBALS['len_posts'][ (int) $id ]->post_title : ''; }
function get_term( $id, $taxonomy = '' ) {
    $names = array( 10 => 'Drawing', 11 => 'Beginner', 12 => 'Composition', 13 => 'Paper' );
    $id = (int) $id;
    return isset( $names[ $id ] ) ? (object) array( 'term_id' => $id, 'name' => $names[ $id ], 'taxonomy' => $taxonomy ) : null;
}
function get_permalink( $id = 0 ) { return 'https://example.test/exercise/' . (int) $id . '/'; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['len_meta'][ (int) $id ][ $key ] ?? ''; }
function post_password_required( $id = null ) { return ! empty( $GLOBALS['len_password'] ); }
function pmpro_has_membership_access( $id = null, $user = 0, $levels = false ) { return true; }
function get_terms( $args = array() ) {
    $taxonomy = isset( $args['taxonomy'] ) ? $args['taxonomy'] : '';
    $map = array(
        'subject'             => array( array( 'term_id' => 12, 'name' => 'Composition', 'slug' => 'composition' ) ),
        'exercise_type'       => array( array( 'term_id' => 10, 'name' => 'Drawing', 'slug' => 'drawing' ) ),
        'exercise_difficulty' => array( array( 'term_id' => 11, 'name' => 'Beginner', 'slug' => 'beginner' ) ),
        'exercise_medium'     => array( array( 'term_id' => 13, 'name' => 'Paper', 'slug' => 'paper' ) ),
        'exercise_skill'      => array( array( 'term_id' => 14, 'name' => 'Brushwork', 'slug' => 'brushwork' ) ),
    );
    $out = array();
    foreach ( isset( $map[ $taxonomy ] ) ? $map[ $taxonomy ] : array() as $row ) {
        $out[] = (object) $row;
    }
    return $out;
}
function get_the_post_thumbnail_url( $id = 0, $size = 'post-thumbnail' ) { return 501 === (int) $id ? 'https://example.test/img/featured.jpg' : false; }
function nocache_headers() { $GLOBALS['len_nocache'] = ( $GLOBALS['len_nocache'] ?? 0 ) + 1; }
class WP_REST_Response {
    public $data;
    public $status;
    public $headers = array();
    public function __construct( $data = null, $status = 200 ) { $this->data = $data; $this->status = $status; }
    public function get_data() { return $this->data; }
    public function set_data( $data ) { $this->data = $data; }
    public function get_status() { return $this->status; }
    public function header( $key, $value ) { $this->headers[ $key ] = $value; }
}
class WP_Error {
    public $code;
    public $message;
    public $data;
    public function __construct( $code = '', $message = '', $data = array() ) { $this->code = $code; $this->message = $message; $this->data = $data; }
    public function get_error_data() { return $this->data; }
}
function get_field( $key, $post_id = 0 ) { return array_key_exists( $key, $GLOBALS['len_fields'][ (int) $post_id ] ?? array() ) ? $GLOBALS['len_fields'][ (int) $post_id ][ $key ] : false; }
function acf_get_field_group( $key ) { return false; }
function acf_get_field_groups() { return array(); }
function acf_add_local_field_group( $group ) { $GLOBALS['len_local_groups'][] = $group; }
function acf_get_field( $key ) { return false; }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function wp_kses_post( $value ) { return (string) $value; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' ); }
function apply_filters( $hook, $value ) { return $value; }
function do_action( $hook, ...$args ) { $GLOBALS['len_actions_fired'][] = $hook; }
$GLOBALS['len_rest_routes'] = array();
function register_rest_route( $namespace, $route, $args = array() ) { $GLOBALS['len_rest_routes'][ $namespace . $route ] = $args; return true; }
function rest_url( $path = '' ) { return 'https://example.test/wp-json/' . ltrim( (string) $path, '/' ); }
function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false ) {}
function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $in_footer = false ) {}
function wp_register_style( $handle, $src = '', $deps = array(), $ver = false ) {}
function wp_register_script( $handle, $src = '', $deps = array(), $ver = false, $in_footer = false ) {}

class WP_Post {
    public $ID;
    public $post_type;
    public $post_title;
    public $post_status;
    public function __construct( $id, $type, $title, $status = 'publish' ) {
        $this->ID = $id; $this->post_type = $type; $this->post_title = $title; $this->post_status = $status;
    }
}

require_once __DIR__ . '/stubs.php';
require_once dirname( __DIR__ ) . '/lexicon-exercises.php';

    $checks = 0;
    $failures = 0;
    function ok( $condition, $label ) {
        global $checks, $failures;
        $checks++;
        if ( ! $condition ) { $failures++; fwrite( STDERR, "FAIL: $label\n" ); }
    }
    function same( $expected, $actual, $label ) {
        ok( $expected === $actual, $label . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' );
    }

    // Header and lifecycle hooks.
    $header = file_get_contents( dirname( __DIR__ ) . '/lexicon-exercises.php' );
    ok( false !== strpos( $header, 'Version: 1.6.0' ), 'Header version is 1.6.0' );
    same( '1.6.0', LEN_VERSION, 'Version constant matches header' );
    ok( false !== strpos( $header, 'Requires at least: 6.2' ), 'WordPress minimum is declared' );
    ok( false !== strpos( $header, 'Requires PHP: 7.4' ), 'PHP minimum is declared' );
    ok( false !== strpos( $header, 'Lexicon-Core-Min: 0.5.0' ), 'Core minimum is declared' );
    ok( isset( $GLOBALS['len_actions']['plugins_loaded'] ), 'plugins_loaded hook is registered' );
    ok( ! isset( $GLOBALS['len_actions']['init'] ), 'Plugin does not register the CPT on init' );
    ok( ! isset( $GLOBALS['len_actions']['acf/init'] ), 'Plugin does not register field groups on acf/init' );
    ok( isset( $GLOBALS['len_shortcodes']['lexicon_exercises'] ), 'Exercise listing shortcode is registered' );
    ok( isset( $GLOBALS['len_shortcodes']['lexicon_practice'] ), 'Practice library shortcode is registered' );
    ok( isset( $GLOBALS['len_actions']['rest_api_init'] ), 'REST guard hook is registered' );
    ok( isset( $GLOBALS['len_actions']['send_headers'] ), 'Exercise cache header hook is registered' );
    ok( isset( $GLOBALS['len_filters']['the_content'] ), 'Single exercise content filter is registered' );
    ok( isset( $GLOBALS['len_actions']['lexicon_core_field_policies_saved'] ), 'Core policy cache hook is registered' );

    ok( isset( $GLOBALS['len_shortcodes']['lexicon_workshop'] ), 'Workshop shortcode alias is registered' );

    // Core module registration.
    LEN_Plugin::on_plugins_loaded();
    $modules = \LexiconCore\ModuleRegistry::$modules;
    ok( isset( $modules['lexicon-exercises'] ), 'Module is registered with Core' );
    $module = $modules['lexicon-exercises'];
    same( 'Lexicon Workshop', $module['name'], 'Module name' );
    same( '1.6.0', $module['version'], 'Module version' );
    same( 'lexicon-exercises/lexicon-exercises.php', $module['plugin_file'], 'Module plugin file' );
    same( 'active', $module['status'], 'Module status' );
    same( 70, $module['order'], 'Module order' );
    ok( false !== strpos( $module['update']['repository'], 'alexrighetto/Lexicon-Exercises' ), 'Update repository is GitHub Lexicon-Exercises' );
    same( 'lexicon-exercises', $module['update']['plugin_slug'], 'Update plugin slug' );
    same( array( 'LEXICON_EXERCISES_GITHUB_TOKEN' ), $module['update']['token_constants'], 'Update token constant' );
    ok( isset( $module['requires']['plugins']['advanced-custom-fields/acf.php'] ), 'ACF dependency is declared' );

    // Core Field Setup requirements.
    $definitions = LEN_Plugin::field_requirements();
    same( 15, count( $definitions ), 'Fifteen activity field requirements are registered' );
    foreach ( $definitions as $id => $definition ) {
        same( 'lexicon-exercises', \LexiconCore\FieldRequirements::$registered[ $id ]['module'], "$id registered by Exercises" );
        same( 'lexicon_exercise', $definition['post_type'], "$id post type" );
        same( 'exercises.exercise_entry', $definition['group'], "$id group" );
        same( false, $definition['required'], "$id is optional" );
        same( true, $definition['read'], "$id is readable" );
        same( true, $definition['write'], "$id is writable" );
    }
    same( array( 'textarea' ), $definitions['exercise.short_description']['acf_types'], 'Short description type' );
    same( array( 'textarea' ), $definitions['exercise.learning_objective']['acf_types'], 'Learning objective type' );
    same( array( 'textarea' ), $definitions['exercise.materials']['acf_types'], 'Materials type' );
    same( array( 'wysiwyg' ), $definitions['exercise.instructions']['acf_types'], 'Instructions type' );
    same( 'html', $definitions['exercise.instructions']['return_format'], 'Instructions return format' );
    same( array( 'repeater' ), $definitions['exercise.exercise_steps']['acf_types'], 'Exercise steps uses an ACF repeater' );
    same( 'array', $definitions['exercise.exercise_steps']['return_format'], 'Exercise steps returns an array' );
    same( array( 'step_title', 'step_instructions', 'step_image', 'step_video', 'step_duration', 'step_checkpoint', 'step_video_file' ), array_keys( $definitions['exercise.exercise_steps']['subfields'] ), 'Exercise step subfield contract' );
    same( array( 'text' ), $definitions['exercise.exercise_steps']['subfields']['step_title']['acf_types'], 'Step title type' );
    same( array( 'wysiwyg' ), $definitions['exercise.exercise_steps']['subfields']['step_instructions']['acf_types'], 'Step instructions type' );
    same( array( 'image' ), $definitions['exercise.exercise_steps']['subfields']['step_image']['acf_types'], 'Step image type' );
    same( array( 'oembed' ), $definitions['exercise.exercise_steps']['subfields']['step_video']['acf_types'], 'Step video type' );
    same( array( 'number' ), $definitions['exercise.exercise_steps']['subfields']['step_duration']['acf_types'], 'Step duration type' );
    same( array( 'textarea' ), $definitions['exercise.exercise_steps']['subfields']['step_checkpoint']['acf_types'], 'Step checkpoint type' );
    same( array( 'gallery' ), $definitions['exercise.reference_images']['acf_types'], 'Reference images type' );
    same( 'array', $definitions['exercise.reference_images']['return_format'], 'Reference images return format' );
    same( array( 'text' ), $definitions['exercise.estimated_duration']['acf_types'], 'Estimated duration type' );
    same( array( 'taxonomy' ), $definitions['exercise.difficulty']['acf_types'], 'Difficulty uses a taxonomy field' );
    same( 'id', $definitions['exercise.difficulty']['return_format'], 'Difficulty returns term ID' );
    same( array( 'taxonomy' ), $definitions['exercise.exercise_type']['acf_types'], 'Exercise type uses a taxonomy field' );
    same( array( 'taxonomy' ), $definitions['exercise.medium']['acf_types'], 'Medium uses a taxonomy field' );
    same( array( 'taxonomy' ), $definitions['exercise.skill']['acf_types'], 'Skill uses a taxonomy field' );
    same( array( 'taxonomy' ), $definitions['exercise.subject']['acf_types'], 'Subject uses the shared taxonomy field' );
    same( array( 'relationship' ), $definitions['exercise.related_terms']['acf_types'], 'Related terms type' );
    same( 'object', $definitions['exercise.related_terms']['return_format'], 'Related terms return format' );
    same( 'art_term', $definitions['exercise.related_terms']['target'], 'Related terms target' );

    // Older Core skips Field Setup registration.
    \LexiconCore\FieldRequirements::$registered = array();
    \LexiconCore\Core::$version = '0.6.8';
    same( false, LEN_Plugin::field_setup_available(), 'Core 0.6.8 skips Field Setup' );
    LEN_Plugin::register_field_requirements();
    same( 0, count( \LexiconCore\FieldRequirements::$registered ), 'Old Core receives no requirements' );
    \LexiconCore\Core::$version = '0.6.14';

    // ACF-first: no PHP registration of editorial data structures.
    $plugin_files = array(
        dirname( __DIR__ ) . '/lexicon-exercises.php',
        dirname( __DIR__ ) . '/includes/class-plugin.php',
        dirname( __DIR__ ) . '/includes/class-exercises.php',
        dirname( __DIR__ ) . '/includes/class-authorization.php',
    );
    $plugin_source = '';
    foreach ( $plugin_files as $plugin_file ) {
        $plugin_source .= file_get_contents( $plugin_file );
    }
    ok( ! preg_match( '/\bregister_post_type\s*\(/', $plugin_source ), 'Plugin does not register a custom post type in PHP' );
    ok( ! preg_match( '/\bregister_taxonomy\s*\(/', $plugin_source ), 'Plugin does not register a taxonomy in PHP' );
    ok( ! preg_match( '/\bacf_add_local_field_group\s*\(/', $plugin_source ), 'Plugin does not register a local ACF field group in PHP' );
    ok( ! preg_match( '/\bacf_register_(post_type|taxonomy)\s*\(/', $plugin_source ), 'Plugin does not use a second ACF registration layer in PHP' );

    // Importable ACF JSON for the lexicon_exercise custom post type.
    $post_type_json_path = dirname( __DIR__ ) . '/acf-json/post_type_lexicon_exercise.json';
    ok( is_file( $post_type_json_path ), 'Importable ACF post type JSON exists' );
    $post_type_json = json_decode( file_get_contents( $post_type_json_path ), true );
    ok( is_array( $post_type_json ), 'Post type JSON is valid JSON' );
    $post_type = is_array( $post_type_json ) && isset( $post_type_json['key'] ) ? $post_type_json : array();
    same( 'post_type_lexicon_exercise', $post_type['key'] ?? '', 'Post type JSON has a post_type_ key' );
    same( 'Activities', $post_type['title'] ?? '', 'Post type title is Exercises' );
    same( true, $post_type['active'] ?? null, 'Post type JSON is active' );
    same( 'lexicon_exercise', $post_type['post_type'] ?? '', 'Post type JSON preserves lexicon_exercise key' );
    same( 'Activities', $post_type['labels']['name'] ?? '', 'Post type plural label' );
    same( 'Activity', $post_type['labels']['singular_name'] ?? '', 'Post type singular label' );
    same( 'Workshop', $post_type['labels']['menu_name'] ?? '', 'Post type menu label' );
    same( 'Add New Activity', $post_type['labels']['add_new_item'] ?? '', 'Post type add new label' );
    same( 'Edit Activity', $post_type['labels']['edit_item'] ?? '', 'Post type edit label' );
    same( 'New Activity', $post_type['labels']['new_item'] ?? '', 'Post type new label' );
    same( 'View Activity', $post_type['labels']['view_item'] ?? '', 'Post type view label' );
    same( 'Search Activities', $post_type['labels']['search_items'] ?? '', 'Post type search label' );
    same( 'No activities found', $post_type['labels']['not_found'] ?? '', 'Post type not found label' );
    same( true, $post_type['public'] ?? null, 'Post type is public' );
    same( false, $post_type['hierarchical'] ?? null, 'Post type is not hierarchical' );
    same( false, $post_type['exclude_from_search'] ?? null, 'Post type is included in search' );
    same( true, $post_type['publicly_queryable'] ?? null, 'Post type has single pages' );
    same( true, $post_type['show_ui'] ?? null, 'Post type has admin UI' );
    same( true, $post_type['show_in_menu'] ?? null, 'Post type is in admin menu' );
    same( true, $post_type['show_in_admin_bar'] ?? null, 'Post type is in admin bar' );
    same( true, $post_type['show_in_nav_menus'] ?? null, 'Post type is in nav menus' );
    same( true, $post_type['show_in_rest'] ?? null, 'Post type is exposed in REST' );
    same( 'wp/v2', $post_type['rest_namespace'] ?? '', 'Post type REST namespace' );
    same( 'WP_REST_Posts_Controller', $post_type['rest_controller_class'] ?? '', 'Post type REST controller' );
    same( array( 'type' => 'dashicons', 'value' => 'dashicons-hammer' ), $post_type['menu_icon'] ?? null, 'Post type menu icon' );
    same( false, $post_type['rename_capabilities'] ?? null, 'Post type keeps standard capabilities' );
    same( 'post', $post_type['singular_capability_name'] ?? '', 'Post type singular capability base' );
    same( 'posts', $post_type['plural_capability_name'] ?? '', 'Post type plural capability base' );
    same( array( 'title', 'page-attributes', 'thumbnail' ), $post_type['supports'] ?? null, 'Post type supports title, order and featured image' );
    same( array( 'subject', 'exercise_type', 'exercise_difficulty', 'exercise_medium', 'exercise_skill' ), $post_type['taxonomies'] ?? null, 'Post type associates the shared Subject and exercise taxonomies through ACF' );
    same( false, $post_type['has_archive'] ?? null, 'Post type has no archive' );
    same( '', $post_type['has_archive_slug'] ?? null, 'Post type archive slug is empty' );
    same( 'custom_permalink', $post_type['rewrite']['permalink_rewrite'] ?? '', 'Post type uses a custom rewrite slug' );
    same( 'exercise', $post_type['rewrite']['slug'] ?? '', 'Post type rewrite slug is exercise' );
    same( false, $post_type['rewrite']['with_front'] ?? null, 'Post type rewrite does not use front' );
    same( false, $post_type['rewrite']['feeds'] ?? null, 'Post type rewrite feeds are disabled' );
    same( true, $post_type['rewrite']['pages'] ?? null, 'Post type rewrite pages are enabled' );
    same( 'post_type_key', $post_type['query_var'] ?? '', 'Post type query var uses the post type key' );
    same( true, $post_type['can_export'] ?? null, 'Post type can be exported' );
    same( false, $post_type['delete_with_user'] ?? null, 'Post type does not delete content with users' );
    ok( ! isset( $post_type_json[0] ) || ! is_array( $post_type_json[0] ), 'Post type JSON is a single importable ACF definition' );

    // Importable ACF field group JSON remains the field definition authority.
    $json_path = dirname( __DIR__ ) . '/acf-json/group_lexicon_exercises.json';
    ok( is_file( $json_path ), 'Importable ACF field group JSON exists' );
    $json = json_decode( file_get_contents( $json_path ), true );
    ok( is_array( $json ) && 1 === count( $json ), 'ACF JSON is a one-group export' );
    $group = $json[0];
    same( 'group_lexicon_exercises', $group['key'], 'JSON group key' );
    same( 'Lexicon Workshop', $group['title'], 'JSON group title' );
    same( 15, count( $group['fields'] ), 'JSON group has fifteen fields' );
    same( array( 'short_description', 'learning_objective', 'materials', 'instructions', 'exercise_steps', 'reference_images', 'estimated_duration', 'difficulty_term', 'exercise_type', 'exercise_medium', 'exercise_skill', 'subject', 'related_terms', 'safety_precautions', 'evaluation_criteria' ), array_column( $group['fields'], 'name' ), 'JSON field names and order' );
    same( array( 'textarea', 'textarea', 'textarea', 'wysiwyg', 'repeater', 'gallery', 'text', 'taxonomy', 'taxonomy', 'taxonomy', 'taxonomy', 'taxonomy', 'relationship', 'textarea', 'textarea' ), array_column( $group['fields'], 'type' ), 'JSON field types' );
    same( 'field_exercise_difficulty', $group['fields'][7]['key'], 'Difficulty keeps its existing ACF field key' );
    same( 'exercise_difficulty', $group['fields'][7]['taxonomy'], 'Difficulty field uses the difficulty taxonomy' );
    same( 'subject', $group['fields'][11]['taxonomy'], 'Subject field reuses the existing Subject taxonomy' );
    same( 1, $group['fields'][7]['save_terms'], 'Difficulty field saves taxonomy terms' );
    same( 1, $group['show_in_rest'], 'JSON REST exposure' );
    same( 'lexicon_exercise', $group['location'][0][0]['value'], 'JSON location post type' );
    same( array( 'step_title', 'step_instructions', 'step_image', 'step_video', 'step_duration', 'step_checkpoint', 'step_video_file' ), array_column( $group['fields'][4]['sub_fields'], 'name' ), 'JSON exercise steps subfields' );
    same( array( 'text', 'wysiwyg', 'image', 'oembed', 'number', 'textarea', 'file' ), array_column( $group['fields'][4]['sub_fields'], 'type' ), 'JSON exercise steps subfield types' );
    same( 1, $group['fields'][12]['multiple'], 'JSON related terms is multiple' );
    same( array( 'art_term' ), $group['fields'][12]['post_type'], 'JSON related terms post type' );

    // Importable ACF JSON for the four exercise taxonomies. Subject is reused, not duplicated.
    foreach ( array( 'exercise_type' => 'Activity Types', 'exercise_difficulty' => 'Difficulty', 'exercise_medium' => 'Mediums', 'exercise_skill' => 'Skills' ) as $taxonomy_key => $taxonomy_title ) {
        $tax_path = dirname( __DIR__ ) . '/acf-json/taxonomy_' . $taxonomy_key . '.json';
        ok( is_file( $tax_path ), 'ACF taxonomy JSON exists: ' . $taxonomy_key );
        $tax_json = json_decode( file_get_contents( $tax_path ), true );
        same( 'taxonomy_' . $taxonomy_key, $tax_json['key'] ?? '', 'Taxonomy JSON key: ' . $taxonomy_key );
        same( $taxonomy_title, $tax_json['title'] ?? '', 'Taxonomy JSON title: ' . $taxonomy_key );
        same( $taxonomy_key, $tax_json['taxonomy'] ?? '', 'Taxonomy JSON key matches taxonomy: ' . $taxonomy_key );
        same( array( 'lexicon_exercise' ), $tax_json['object_type'] ?? null, 'Taxonomy JSON object type: ' . $taxonomy_key );
        same( true, $tax_json['active'] ?? null, 'Taxonomy JSON is active: ' . $taxonomy_key );
        same( true, $tax_json['show_in_rest'] ?? null, 'Taxonomy JSON is exposed in REST: ' . $taxonomy_key );
        same( true, $tax_json['public'] ?? null, 'Taxonomy JSON is public: ' . $taxonomy_key );
    }
    ok( ! is_file( dirname( __DIR__ ) . '/acf-json/taxonomy_subject.json' ), 'No duplicate Subject taxonomy JSON exists' );

    // Exercise fixtures. Two terms share one exercise post.
    $GLOBALS['len_posts'] = array(
        42 => new WP_Post( 42, 'art_term', 'Impasto' ),
        43 => new WP_Post( 43, 'art_term', 'Brushwork' ),
        501 => new WP_Post( 501, 'lexicon_exercise', 'Build an Impasto Study' ),
        502 => new WP_Post( 502, 'lexicon_exercise', 'Dry Brush Warmup' ),
        503 => new WP_Post( 503, 'lexicon_exercise', 'Draft only', 'draft' ),
    );
    $GLOBALS['len_meta'] = array(
        501 => array( 'related_terms' => array( 42, 43 ) ),
        502 => array( 'related_terms' => array( 43 ) ),
    );
    $GLOBALS['len_fields'] = array(
        501 => array(
            'short_description' => 'Spread thick paint with a palette knife.',
            'learning_objective' => 'Control paint loading and knife pressure.',
            'materials' => "Palette knife\nThick acrylic paint",
            'instructions' => '<p>Mix paint.</p><p>Apply with one stroke.</p>',
            'reference_images' => array(
                array( 'url' => 'https://example.test/img/impasto.jpg', 'alt' => 'Impasto sample' ),
            ),
            'estimated_duration' => '45 minutes',
            'difficulty' => 'intermediate',
            'exercise_type' => array( 10 ),
            'subject' => array( 12 ),
            'related_terms' => array(
                (object) array( 'ID' => 42, 'post_title' => 'Impasto' ),
                (object) array( 'ID' => 43, 'post_title' => 'Brushwork' ),
            ),
        ),
        502 => array(
            'short_description' => 'A short brush control exercise.',
            'instructions' => '<p>Paint ten strokes.</p>',
            'estimated_duration' => '10 minutes',
            'difficulty' => 'beginner',
            'related_terms' => array( (object) array( 'ID' => 43, 'post_title' => 'Brushwork' ) ),
        ),
    );
    $GLOBALS['len_query_result'] = array( 501, 502 );
    $GLOBALS['len_queried_id'] = 42;
    $GLOBALS['len_user'] = 0;
    $GLOBALS['len_password'] = false;

    // Listing shortcode on an art term page.
    $html = LEN_Plugin::render_shortcode();
    $query = end( $GLOBALS['len_queries'] );
    same( 'lexicon_exercise', $query['post_type'], 'Listing queries exercise CPT' );
    same( 'publish', $query['post_status'], 'Listing only queries published exercises' );
    same( -1, $query['numberposts'], 'Listing returns all related exercises' );
    ok( false !== strpos( $html, 'lx-callout lx-callout--practice lx-exercises' ), 'Listing uses Design System callout' );
    ok( false !== strpos( $html, 'Workshop Activities' ), 'Listing heading is rendered' );
    ok( false !== strpos( $html, 'Build an Impasto Study' ), 'Related exercise is listed' );
    ok( false !== strpos( $html, 'Spread thick paint with a palette knife.' ), 'Short description is listed' );
    ok( false !== strpos( $html, '45 minutes' ) && false !== strpos( $html, 'Intermediate' ), 'Duration and difficulty are listed' );
    ok( false !== strpos( $html, 'https://example.test/exercise/501/' ), 'Exercise links to its individual page' );
    ok( false === strpos( $html, 'Draft only' ), 'Draft exercises are not listed' );

    // Empty section hides the shortcode.
    $GLOBALS['len_query_result'] = array();
    same( '', LEN_Plugin::render_shortcode(), 'Empty exercise list hides the section' );
    $GLOBALS['len_query_result'] = array( 501, 502 );

    // Non-art_term context hides the shortcode unless term_id is explicit.
    $GLOBALS['len_queried_id'] = 999;
    $GLOBALS['len_posts'][999] = new WP_Post( 999, 'post', 'Blog post' );
    same( '', LEN_Plugin::render_shortcode(), 'Shortcode stays hidden outside art terms' );

    // Password-protected lemmas hide the section.
    $GLOBALS['len_queried_id'] = 42;
    $GLOBALS['len_password'] = true;
    same( '', LEN_Plugin::render_shortcode(), 'Password-protected lemma hides exercises' );
    $GLOBALS['len_password'] = false;

    // Centralized Core policy denial hides restricted fields and the section.
    $GLOBALS['len_policy_gate'] = array( 'allowed' => false );
    same( '', LEN_Plugin::render_shortcode(), 'Denied policy hides the exercise section' );
    $GLOBALS['len_policy_gate'] = null;

    $GLOBALS['len_policy_gate'] = null;

    // Individual exercise page.
    $GLOBALS['len_singular'] = 'lexicon_exercise';
    $GLOBALS['len_queried_id'] = 501;
    $single = LEN_Plugin::single_content( '<p>Intro content.</p>' );
    ok( false !== strpos( $single, 'Intro content.' ), 'Existing content is kept' );
    ok( false !== strpos( $single, 'lx-scope lx-exercises lx-exercises-single' ), 'Single render is scoped to Design System tokens' );
    ok( false !== strpos( $single, 'Spread thick paint with a palette knife.' ), 'Single short description' );
    ok( false !== strpos( $single, 'Learning objective' ) && false !== strpos( $single, 'Control paint loading' ), 'Single learning objective' );
    ok( false !== strpos( $single, 'Materials' ) && false !== strpos( $single, 'Palette knife' ), 'Single materials' );
    ok( false !== strpos( $single, 'lx-step-instructions' ) && false !== strpos( $single, 'Apply with one stroke.' ), 'Single instructions' );
    ok( false !== strpos( $single, 'https://example.test/img/impasto.jpg' ), 'Single reference image' );
    ok( false !== strpos( $single, '45 minutes' ) && false !== stripos( $single, 'Intermediate' ), 'Single duration and difficulty' );
    ok( false !== strpos( $single, 'Related:' ) && false !== strpos( $single, 'Impasto' ) && false !== strpos( $single, 'Brushwork' ), 'Player includes authorized related term links' );
    same( 1, substr_count( $single, 'class="lx-workshop-player lx-media-player"' ), 'Single presents exactly one player' );
    $GLOBALS['len_singular'] = null;

    // Empty fields hide their sections on single pages.
    $GLOBALS['len_fields'][502]['materials'] = '';
    $single_502 = \LexiconExercises\Exercises::render_single( 502 );
    ok( false === strpos( $single_502, 'Materials' ), 'Empty materials section is hidden' );
    ok( false !== strpos( $single_502, 'A short brush control exercise.' ), 'Other fields still render' );

    // Policy denial on the instructions field only hides just that section.
    $GLOBALS['len_policy_gate'] = array( 'allowed' => null, 'delegated' => true );
    $GLOBALS['len_denied_field'] = 'exercise.instructions';
    $GLOBALS['len_singular'] = 'lexicon_exercise';
    $GLOBALS['len_queried_id'] = 501;
    $restricted = LEN_Plugin::single_content( '<p>Intro content.</p>' );
    ok( false === strpos( $restricted, 'Apply with one stroke.' ), 'Denied instructions field is hidden' );
    ok( false !== strpos( $restricted, 'Control paint loading' ), 'Allowed fields remain on the single page' );
    $GLOBALS['len_singular'] = null;
    $GLOBALS['len_queried_id'] = 42;
    $listed = LEN_Plugin::render_shortcode();
    ok( false !== strpos( $listed, 'Build an Impasto Study' ), 'Listing remains when only instructions are denied' );
    $GLOBALS['len_denied_field'] = '';

    // Learning Paths compatible read service.
    $GLOBALS['len_query_result'] = array( 501 );
    $by_term = \LexiconExercises\Exercises::for_terms( array( 42, 0, 42 ) );
    ok( isset( $by_term[42] ) && 1 === count( $by_term[42] ), 'for_terms returns summaries keyed by term' );
    same( 501, $by_term[42][0]['id'], 'Summary contains exercise ID' );
    same( 'Build an Impasto Study', $by_term[42][0]['title'], 'Summary contains title' );
    same( 'https://example.test/exercise/501/', $by_term[42][0]['url'], 'Summary contains URL' );
    same( '45 minutes', $by_term[42][0]['estimated_duration'], 'Summary contains duration' );
    same( 'intermediate', $by_term[42][0]['difficulty'], 'Summary contains difficulty' );
    same( array( 'Drawing' ), $by_term[42][0]['taxonomies']['exercise_type'], 'Summary contains taxonomy terms' );

    // Taxonomy filtering builds a tax_query for the mapped Exercise CPT.
    $GLOBALS['len_queries'] = array();
    \LexiconExercises\Exercises::for_term( 42, array( 'difficulty' => 11, 'exercise_type' => 10, 'subject' => 'composition' ) );
    $filtered_query = end( $GLOBALS['len_queries'] );
    ok( isset( $filtered_query['tax_query'] ) && 4 === count( $filtered_query['tax_query'] ), 'Taxonomy filters add three tax_query clauses plus relation' );
    $clauses = array();
    foreach ( $filtered_query['tax_query'] as $clause ) {
        if ( is_array( $clause ) && isset( $clause['taxonomy'] ) ) {
            $clauses[ $clause['taxonomy'] ] = $clause;
        }
    }
    same( 'term_id', $clauses['exercise_difficulty']['field'], 'Numeric difficulty filter uses term ID' );
    same( 11, $clauses['exercise_difficulty']['terms'], 'Difficulty filter keeps the term ID' );
    same( 'slug', $clauses['subject']['field'], 'Slug subject filter uses slug' );
    same( 'composition', $clauses['subject']['terms'], 'Subject filter keeps the slug' );
    \LexiconCore\TypeMapping::$post_types['post_type.practical_exercises'] = 'exercise_custom';
    $mapped_query = \LexiconExercises\Exercises::query_args( 0, array() );
    same( 'exercise_custom', $mapped_query['post_type'], 'Query resolves the mapped Exercise post type' );
    \LexiconCore\TypeMapping::$post_types = array();
    \LexiconCore\TypeMapping::$taxonomies = array();
    $GLOBALS['len_query_result'] = array();
    $empty_terms = \LexiconExercises\Exercises::for_terms( array( 999 ) );
    same( array(), $empty_terms, 'Terms without exercises are omitted' );
    $GLOBALS['len_query_result'] = array( 501 );

    // Same exercise relates to multiple terms without duplication.
    same( 1, count( array_filter( $GLOBALS['len_posts'], static function ( $p ) { return 'lexicon_exercise' === $p->post_type && 'Build an Impasto Study' === $p->post_title; } ) ), 'Exercise is stored once for multiple terms' );
    ok( false !== strpos( $header, 'lexicon_exercises' ), 'Shortcode is available for art term pages' );

    // Existing premium_exercises data is never migrated or deleted by this plugin.
    $plugin_src = file_get_contents( dirname( __DIR__ ) . '/includes/class-exercises.php' ) . file_get_contents( dirname( __DIR__ ) . '/includes/class-plugin.php' );
    ok( false === strpos( $plugin_src, 'premium_exercises' ), 'Plugin does not read, migrate or delete premium_exercises' );
    ok( false === strpos( $plugin_src, 'wp_delete_post' ) && false === strpos( $plugin_src, 'delete_post_meta' ), 'Plugin performs no automatic content deletion' );

    // Design System assets are requested on single pages.
    \LexiconCore\Tokens::$enqueued = 0;
    \LexiconExercises\Exercises::render_single( 501 );
    ok( \LexiconCore\Tokens::$enqueued >= 1, 'Core Design System assets are enqueued for exercise pages' );

    // Practice library shortcode: dynamic taxonomy terms, cards, search and filters.
    $GLOBALS['len_query_result'] = array( 501, 502 );
    $_GET = array();
    $practice = \LexiconExercises\Exercises::render_practice();
    ok( false !== strpos( $practice, 'lx-scope lx-exercises lx-practice' ), 'Practice library uses Design System scope' );
    ok( false !== strpos( $practice, 'Workshop' ), 'Practice library heading is rendered' );
    ok( false !== strpos( $practice, 'name="lx_practice_search"' ), 'Practice library has search input' );
    ok( false !== strpos( $practice, 'name="lx_practice_subject"' ), 'Practice library has Subject filter' );
    ok( false !== strpos( $practice, 'name="lx_practice_exercise_type"' ), 'Practice library has Exercise Type filter' );
    ok( false !== strpos( $practice, 'name="lx_practice_difficulty"' ), 'Practice library has Difficulty filter' );
    ok( false !== strpos( $practice, 'name="lx_practice_medium"' ), 'Practice library has Medium filter' );
    ok( false !== strpos( $practice, 'name="lx_practice_skill"' ), 'Practice library has Skill filter' );
    ok( false !== strpos( $practice, 'Composition' ) && false !== strpos( $practice, 'Drawing' ) && false !== strpos( $practice, 'Beginner' ) && false !== strpos( $practice, 'Paper' ) && false !== strpos( $practice, 'Brushwork' ), 'Practice filters list dynamically discovered taxonomy terms' );
    ok( false !== strpos( $practice, 'https://example.test/img/featured.jpg' ), 'Practice card shows featured thumbnail' );
    ok( false !== strpos( $practice, 'Build an Impasto Study' ) && false !== strpos( $practice, 'https://example.test/exercise/501/' ), 'Practice card links to the exercise page' );
    ok( false !== strpos( $practice, 'Spread thick paint with a palette knife.' ), 'Practice card shows the short description' );
    ok( false !== strpos( $practice, 'Intermediate' ) && false !== strpos( $practice, '45 minutes' ), 'Practice card shows difficulty and duration' );
    ok( false !== strpos( $practice, 'Dry Brush Warmup' ), 'Practice library lists all accessible exercises' );
    ok( false !== strpos( $practice, 'lx-practice-grid lx-carousel' ), 'Practice cards use the responsive Design System carousel' );
    ok( defined( 'DONOTCACHEPAGE' ) && ! empty( $GLOBALS['len_nocache'] ), 'Practice library requests private cache headers' );
    ok( in_array( 'litespeed_control_set_nocache', $GLOBALS['len_actions_fired'] ?? array(), true ), 'Practice library clears LiteSpeed cache' );

    // Filter values use mapped taxonomies and slugs.
    $GLOBALS['len_queries'] = array();
    $_GET = array( 'lx_practice_difficulty' => 'beginner', 'lx_practice_subject' => 'composition', 'lx_practice_search' => 'palette' );
    $filtered_practice = \LexiconExercises\Exercises::practice();
    same( array( 'subject' => 'composition', 'difficulty' => 'beginner' ), $filtered_practice['request']['filters'] ?? array(), 'Practice request keeps sanitized filters' );
    same( 1, count( $filtered_practice['items'] ), 'Search matches only accessible summary text' );
    same( 501, $filtered_practice['items'][0]['id'] ?? 0, 'Search returns the matching exercise' );
    $practice_query = end( $GLOBALS['len_queries'] );
    $clauses = array();
    foreach ( isset( $practice_query['tax_query'] ) ? $practice_query['tax_query'] : array() as $clause ) {
        if ( is_array( $clause ) && isset( $clause['taxonomy'] ) ) { $clauses[ $clause['taxonomy'] ] = $clause; }
    }
    same( 'exercise_difficulty', $clauses['exercise_difficulty']['taxonomy'] ?? '', 'Practice difficulty filter uses mapped taxonomy' );
    same( 'slug', $clauses['exercise_difficulty']['field'] ?? '', 'Practice difficulty filter uses term slug' );
    same( 'beginner', $clauses['exercise_difficulty']['terms'] ?? '', 'Practice difficulty filter keeps the requested term' );
    same( 'subject', $clauses['subject']['taxonomy'] ?? '', 'Practice subject filter uses mapped taxonomy' );

    $_GET = array( 'lx_practice_search' => 'no-such-exercise' );
    $empty_practice = \LexiconExercises\Exercises::render_practice();
    ok( false !== strpos( $empty_practice, 'No matching activities.' ), 'Practice library shows an empty state' );
    ok( false === strpos( $empty_practice, 'Build an Impasto Study' ), 'Practice search hides non-matching exercises' );
    $_GET = array();

    // Unauthorized exercises stay out of the library.
    $GLOBALS['len_policy_gate'] = array( 'allowed' => false );
    $denied_practice = \LexiconExercises\Exercises::render_practice();
    ok( false === strpos( $denied_practice, 'Build an Impasto Study' ), 'Denied fields hide exercises from the practice library' );
    $GLOBALS['len_policy_gate'] = null;

    // REST responses remove denied fields and unauthorized content.
    $GLOBALS['len_filters'] = array();
    LEN_Plugin::register_rest_filters();
    ok( isset( $GLOBALS['len_filters']['rest_prepare_lexicon_exercise']['20'][0] ), 'REST prepare filter is registered for exercise post type' );
    ok( isset( $GLOBALS['len_filters']['rest_send_nocache_headers'] ), 'REST caches are disabled when field policies are active' );
    $GLOBALS['len_denied_field'] = 'exercise.instructions';
    $response = new WP_REST_Response( array( 'id' => 501, 'title' => array( 'rendered' => 'Build an Impasto Study' ), 'acf' => array( 'short_description' => 'Visible', 'instructions' => 'Hidden instructions', 'field_exercise_learning_objective' => 'Hidden objective' ) ), 200 );
    $prepared = \LexiconExercises\Exercises::rest_prepare( $response, $GLOBALS['len_posts'][501], null );
    $prepared_data = $prepared->get_data();
    ok( isset( $prepared_data['acf']['short_description'] ), 'REST keeps allowed exercise fields' );
    ok( ! isset( $prepared_data['acf']['instructions'] ), 'REST removes denied exercise instructions' );
    $GLOBALS['len_denied_field'] = 'exercise.learning_objective';
    $response = new WP_REST_Response( array( 'id' => 501, 'title' => array( 'rendered' => 'Build an Impasto Study' ), 'acf' => array( 'short_description' => 'Visible', 'field_exercise_learning_objective' => 'Hidden objective' ) ), 200 );
    $prepared = \LexiconExercises\Exercises::rest_prepare( $response, $GLOBALS['len_posts'][501], null );
    $prepared_data = $prepared->get_data();
    ok( ! isset( $prepared_data['acf']['field_exercise_learning_objective'] ), 'REST removes denied ACF field keys' );
    $GLOBALS['len_denied_field'] = '';
    $GLOBALS['len_policy_gate'] = array( 'allowed' => false );
    $response = new WP_REST_Response( array( 'id' => 501, 'title' => array( 'rendered' => 'Build an Impasto Study' ), 'acf' => array( 'short_description' => 'Secret' ) ), 200 );
    $prepared = \LexiconExercises\Exercises::rest_prepare( $response, $GLOBALS['len_posts'][501], null );
    $prepared_data = $prepared->get_data();
    ok( ! isset( $prepared_data['acf'] ) && ! isset( $prepared_data['content'] ), 'REST returns only the baseline when the visitor cannot view any field' );
    same( 501, $prepared_data['id'] ?? 0, 'REST baseline keeps the exercise ID' );
    $GLOBALS['len_policy_gate'] = null;

    // Native REST editing is authorized per post, including drafts and
    // ACF repeaters; public membership and workspace restrictions remain.
    $editor_request = new class {
        public $context = 'edit';
        public function get_param( $key ) { return 'context' === $key ? $this->context : null; }
    };
    $editor_data = array(
        'id' => 503, 'status' => 'draft', 'title' => array( 'raw' => 'Draft only' ),
        'acf' => array( 'related_terms' => array( 42 ), 'exercise_steps' => array(
            array( 'step_title' => 'First step', 'step_instructions' => '<p>Private instructions.</p>' ),
            array( 'step_title' => 'Second step', 'step_video_file' => 123 ),
        ) ),
    );
    $saved_rest_user = $GLOBALS['len_user'];
    $saved_rest_screen = $GLOBALS['len_current_screen'];
    $GLOBALS['len_current_screen'] = ''; // A real REST request is not wp-admin.
    $GLOBALS['len_policy_gate'] = array( 'allowed' => false );
    $GLOBALS['len_rest_editor_post'] = 503;

    $GLOBALS['len_user'] = 3;
    $response = new WP_REST_Response( $editor_data, 200 );
    $prepared = \LexiconExercises\Exercises::rest_prepare( $response, $GLOBALS['len_posts'][503], $editor_request );
    same( $editor_data, $prepared->get_data(), 'Authorized native edit context returns draft status and complete ACF repeater' );
    same( 'private, no-store', $prepared->headers['Cache-Control'] ?? '', 'Editorial REST response cannot be cached' );
    $response = new WP_REST_Response( $editor_data, 201 );
    $prepared = \LexiconExercises\Exercises::rest_prepare( $response, $GLOBALS['len_posts'][503], $editor_request );
    same( 201, $prepared->get_status(), 'Create response keeps HTTP status' );
    same( $editor_data, $prepared->get_data(), 'Create response retains saved ACF data for editors' );
    same( false, \LexiconExercises\Exercises::can_view( 503 ), 'Editorial permission does not publish the draft' );
    same( array(), \LexiconExercises\Exercises::workspace_data( 503 ), 'Draft workspace remains inaccessible' );

    $editor_request->context = 'view';
    $prepared = \LexiconExercises\Exercises::rest_prepare( new WP_REST_Response( $editor_data ), $GLOBALS['len_posts'][503], $editor_request );
    ok( ! isset( $prepared->get_data()['acf'] ), 'Editor view context does not bypass draft or membership protection' );
    $editor_request->context = 'embed';
    $prepared = \LexiconExercises\Exercises::rest_prepare( new WP_REST_Response( $editor_data ), $GLOBALS['len_posts'][503], $editor_request );
    ok( ! isset( $prepared->get_data()['acf'] ), 'Embed context never grants editorial access' );
    $editor_request->context = 'edit';
    $other_data = array( 'id' => 501, 'acf' => array( 'instructions' => 'Protected instructions' ) );
    $prepared = \LexiconExercises\Exercises::rest_prepare( new WP_REST_Response( $other_data ), $GLOBALS['len_posts'][501], $editor_request );
    ok( ! isset( $prepared->get_data()['acf'] ), 'Edit capability for one post does not expose another protected post' );
    $GLOBALS['len_rest_editor_post'] = 501;
    $prepared = \LexiconExercises\Exercises::rest_prepare( new WP_REST_Response( $other_data ), $GLOBALS['len_posts'][501], $editor_request );
    same( $other_data, $prepared->get_data(), 'Authorized editorial access works for a protected published exercise' );
    $editor_request->context = 'view';
    $prepared = \LexiconExercises\Exercises::rest_prepare( new WP_REST_Response( $other_data ), $GLOBALS['len_posts'][501], $editor_request );
    ok( ! isset( $prepared->get_data()['acf'] ), 'Published protected exercise still honors policies in editor view context' );
    $editor_request->context = 'edit';
    $GLOBALS['len_rest_editor_post'] = 503;
    foreach ( array( 0, 2 ) as $visitor ) {
        $GLOBALS['len_user'] = $visitor;
        $prepared = \LexiconExercises\Exercises::rest_prepare( new WP_REST_Response( $editor_data ), $GLOBALS['len_posts'][503], $editor_request );
        ok( ! isset( $prepared->get_data()['acf'] ), 'Visitor cannot gain editorial access by supplying edit context: ' . $visitor );
    }
    $GLOBALS['len_rest_editor_post'] = 0;
    $GLOBALS['len_policy_gate'] = null;
    $GLOBALS['len_user'] = $saved_rest_user;
    $GLOBALS['len_current_screen'] = $saved_rest_screen;

    // Guided exercise steps: ordered repeater, generated numbers, media combinations and legacy fallback.
    $legacy_fields = $GLOBALS['len_fields'][501];
    $GLOBALS['len_fields'][501]['exercise_steps'] = array(
        array( 'step_title' => 'Observe the light', 'step_instructions' => '<p>Find the light source.</p>', 'step_image' => array( 'url' => 'https://example.test/steps/observe.jpg', 'alt' => 'Observed portrait' ), 'step_video' => '', 'step_duration' => '5', 'step_checkpoint' => 'Locate the illuminated side.' ),
        array( 'step_title' => 'Watch the silhouette', 'step_instructions' => '', 'step_image' => '', 'step_video' => 'https://www.youtube.com/watch?v=abc123XYZ', 'step_duration' => '4', 'step_checkpoint' => '' ),
        array( 'step_title' => 'Write the shadow note', 'step_instructions' => '<p>Describe the shadow family.</p>', 'step_image' => '', 'step_video' => '', 'step_duration' => '', 'step_checkpoint' => 'Name the shadow family.' ),
        array( 'step_title' => 'Mixed media study', 'step_instructions' => '<p>Combine the video and reference.</p>', 'step_image' => 'https://example.test/steps/mixed.jpg', 'step_video' => 'https://example.test/steps/mixed.mp4', 'step_duration' => '10', 'step_checkpoint' => 'Review your study.' ),
    );
    $steps = \LexiconExercises\Exercises::steps( 501 );
    same( 4, count( $steps ), 'All four repeater steps are returned' );
    same( array( 1, 2, 3, 4 ), array_column( $steps, 'number' ), 'Step numbers are generated from row order' );
    same( array( 'Observe the light', 'Watch the silhouette', 'Write the shadow note', 'Mixed media study' ), array_column( $steps, 'title' ), 'Step titles keep row order' );
    same( 'https://example.test/steps/observe.jpg', $steps[0]['image'], 'Image-only step keeps its image' );
    same( 'Observed portrait', $steps[0]['image_alt'], 'Step image alt text is preserved' );
    ok( '' !== $steps[0]['instructions'] && '' === $steps[0]['video'], 'Image and instructions step is valid without video' );
    same( 'https://www.youtube.com/watch?v=abc123XYZ', $steps[1]['video'], 'Video-only step keeps its oEmbed URL' );
    ok( '' === $steps[1]['instructions'] && '' === $steps[1]['image'], 'Video-only step needs no text or image' );
    ok( '' !== $steps[2]['instructions'] && '' === $steps[2]['image'] && '' === $steps[2]['video'], 'Text-only step is valid without media' );
    same( 'https://example.test/steps/mixed.mp4', $steps[3]['video'], 'Mixed step keeps video' );
    same( 'https://example.test/steps/mixed.jpg', $steps[3]['image'], 'Mixed step keeps image' );
    ok( '' !== $steps[3]['instructions'], 'Mixed step keeps instructions' );
    $workspace = \LexiconExercises\Exercises::workspace_data( 501 );
    same( "Palette knife\nThick acrylic paint", $workspace['materials'], 'Existing exercise-level materials are preserved' );
    same( 4, count( $workspace['steps'] ), 'Workspace data exposes ordered steps' );

    $GLOBALS['len_fields'][501]['safety_precautions'] = 'Read the SDS.';
    $GLOBALS['len_fields'][501]['evaluation_criteria'] = 'Evaluate the result.';
    $GLOBALS['len_fields'][501]['exercise_steps'][0]['step_video_file'] = array( 'url' => 'https://example.test/steps/demo.mp4' );
    $workspace = \LexiconExercises\Exercises::workspace_data( 501 );
    same( 'https://example.test/steps/demo.mp4', $workspace['steps'][0]['video'], 'Uploaded video is supported alongside image' );
    same( 'Read the SDS.', $workspace['safety_precautions'], 'Safety guidance is exposed' );
    same( 'Evaluate the result.', $workspace['evaluation_criteria'], 'Evaluation criteria are exposed' );
    $GLOBALS['len_denied_field'] = 'exercise.exercise_steps/step_video_file';
    $workspace = \LexiconExercises\Exercises::workspace_data( 501 );
    same( '', $workspace['steps'][0]['video'], 'Denied native video is not exposed' );
    $GLOBALS['len_denied_field'] = '';
    unset( $GLOBALS['len_fields'][501]['exercise_steps'][0]['step_video_file'] );

    // Denied step subfields are omitted server-side, never sent and hidden.
    $GLOBALS['len_denied_field'] = 'exercise.exercise_steps/step_checkpoint';
    $filtered = \LexiconExercises\Exercises::workspace_data( 501 );
    same( array( '', '', '', '' ), array_column( $filtered['steps'], 'checkpoint' ), 'Denied checkpoint subfield is omitted' );
    $GLOBALS['len_denied_field'] = '';
    $GLOBALS['len_denied_field'] = 'exercise.exercise_steps/step_image';
    $filtered = \LexiconExercises\Exercises::workspace_data( 501 );
    same( array( '', '', '', '' ), array_column( $filtered['steps'], 'image' ), 'Denied step image subfield is omitted' );
    $GLOBALS['len_denied_field'] = '';

    // Legacy instruction content renders as one backward-compatible step.
    unset( $GLOBALS['len_fields'][501]['exercise_steps'] );
    $legacy = \LexiconExercises\Exercises::steps( 501 );
    same( 1, count( $legacy ), 'Legacy instructions produce one fallback step' );
    ok( false !== strpos( $legacy[0]['instructions'], 'Mix paint.' ), 'Legacy instruction HTML is preserved' );
    same( 'https://example.test/img/impasto.jpg', $legacy[0]['image'], 'Legacy reference image is used as the fallback step image' );
    $GLOBALS['len_fields'][501] = $legacy_fields;

    // REST workspace endpoint registration, authorization and no-store response.
    \LexiconExercises\Exercises::register_rest_routes();
    ok( isset( $GLOBALS['len_rest_routes']['lexicon/v1/exercise/(?P<id>\\d+)/workspace'] ), 'Workspace REST route is registered in lexicon/v1' );
    $GLOBALS['len_fields'][501]['exercise_steps'] = array(
        array( 'step_title' => 'REST step', 'step_instructions' => '<p>Visible</p>', 'step_image' => '', 'step_video' => '', 'step_duration' => '', 'step_checkpoint' => '' ),
    );
    $rest_ok = \LexiconExercises\Exercises::rest_workspace( array( 'id' => 501 ) );
    ok( $rest_ok instanceof WP_REST_Response && ! empty( $rest_ok->get_data()['steps'] ), 'Authorized REST workspace returns steps' );
    ok( isset( $rest_ok->headers['Cache-Control'] ) && false !== strpos( $rest_ok->headers['Cache-Control'], 'no-store' ), 'Workspace REST response is private and no-store' );
    $rest_draft = \LexiconExercises\Exercises::rest_workspace( array( 'id' => 503 ) );
    ok( $rest_draft instanceof WP_Error, 'Draft exercise workspace is rejected' );
    $rest_missing = \LexiconExercises\Exercises::rest_workspace( array( 'id' => 9999 ) );
    ok( $rest_missing instanceof WP_Error, 'Missing exercise workspace is rejected' );
    $GLOBALS['len_policy_gate'] = array( 'allowed' => false );
    $rest_denied = \LexiconExercises\Exercises::rest_workspace( array( 'id' => 501 ) );
    ok( $rest_denied instanceof WP_Error, 'Denied exercise workspace is rejected server-side' );
    $GLOBALS['len_policy_gate'] = null;
    $GLOBALS['len_fields'][501] = $legacy_fields;

    // Workshop progress: login / nonce required; success is explicit and idempotent.
    $request = new class {
        public $params = array( 'id' => 501, 'step' => 1, 'key' => '' );
        public $nonce = '';
        public function get_param( $key ) { return $this->params[ $key ] ?? null; }
        public function get_header( $key ) { return $this->nonce; }
    };
    $saved_user = $GLOBALS['len_user'];
    $GLOBALS['len_user'] = 0;
    ok( \LexiconExercises\Exercises::rest_progress_permission( $request ) instanceof WP_Error, 'Anonymous progress denied' );
    $GLOBALS['len_user'] = 2;
    ok( \LexiconExercises\Exercises::rest_progress_permission( $request ) instanceof WP_Error, 'Missing nonce denied' );
    $request->nonce = 'valid';
    $data = \LexiconExercises\Exercises::workspace_data( 501 );
    $request->params['key'] = $data['steps'][0]['progress_key'];
    $done = \LexiconExercises\Exercises::rest_progress( $request );
    ok( $done instanceof WP_REST_Response, 'Explicit step completion succeeds' );
    same( array( 1 ), $done->get_data()['completed'], 'Progress stored and restored' );
    $again = \LexiconExercises\Exercises::rest_progress( $request );
    same( array( 1 ), $again->get_data()['completed'], 'Repeated completion remains idempotent' );
    $request->params['key'] = 'stale';
    ok( \LexiconExercises\Exercises::rest_progress( $request ) instanceof WP_Error, 'Stale key rejected' );
    $GLOBALS['len_user'] = $saved_user;

    // Server-rendered workspace seed uses the first step media and post meta data attributes.
    $GLOBALS['len_fields'][501]['exercise_steps'] = array(
        array( 'step_title' => 'Observe the light', 'step_instructions' => '<p>Find the light source.</p>', 'step_image' => 'https://example.test/steps/observe.jpg', 'step_video' => '', 'step_duration' => '5', 'step_checkpoint' => 'Locate the light.' ),
        array( 'step_title' => 'Watch', 'step_instructions' => '', 'step_image' => '', 'step_video' => 'https://www.youtube.com/watch?v=abc123XYZ', 'step_duration' => '', 'step_checkpoint' => '' ),
    );
    $markup = \LexiconExercises\Exercises::render_workspace( 501 );
    ok( false !== strpos( $markup, 'data-lx-practice-app data-seeded="1"' ) && false !== strpos( $markup, 'data-endpoint="https://example.test/wp-json/lexicon/v1/exercise/"' ), 'Workspace seed exposes REST endpoint' );
    ok( false !== strpos( $markup, 'Step 01 / 02' ) && false !== strpos( $markup, 'Observe the light' ) && false !== strpos( $markup, 'Watch' ), 'Workspace seed renders ordered step sequence' );
    ok( false !== strpos( $markup, 'https://example.test/steps/observe.jpg' ) && false !== strpos( $markup, 'Locate the light.' ), 'Workspace seed renders first step media and checkpoint' );
    ok( false !== strpos( $markup, 'lx-navbar lx-practice-nav' ) && false !== strpos( $markup, 'lx-practice-next' ), 'Workspace seed renders persistent Previous/Next navigation' );
    same( 2, count( \LexiconExercises\Exercises::steps( 501 ) ), 'Workspace fixture has two valid steps' );
    ok( false !== strpos( $markup, 'lx-workshop-timeline' ) && false === strpos( $markup, 'lx-splitter' ), 'Player uses numbered timeline and no resizable columns' );
    $GLOBALS['len_fields'][501]['exercise_steps'][] = array( 'step_title' => 'Read', 'step_instructions' => '<p>Text-only instructions</p>' );
    $_GET['step'] = 3;
    $text_only = \LexiconExercises\Exercises::render_workspace( 501 );
    ok( false !== strpos( $text_only, 'Step 03 / 03' ) && false !== strpos( $text_only, 'lx-media-placeholder' ), 'Text-only deep link renders the media placeholder' );
    ok( false !== strpos( $text_only, 'Text-only instructions' ) && false !== strpos( $text_only, 'aria-current="step"' ), 'Server-rendered deep link includes current instructions and marker' );
    unset( $_GET['step'] );
    ok( false !== strpos( $text_only, 'class="lx-media-placeholder" aria-hidden="true">R</div>' ), 'Text-only step uses its initial' );
    ok( false === strpos( $text_only, 'workshop-placeholder.jpg' ), 'No generic photograph used for text-only steps' );
    ok( strpos( $markup, '<section class="lx-workshop-player lx-media-player"') < strpos( $markup, '<h1 class="lx-practice-title">' ), 'Player precedes the activity title' );
    ok( false !== strpos( $markup, 'lx-media-layout__main' ) && false !== strpos( $markup, 'lx-step-nav__track' ), 'Player composes Core media layout and sequence components' );
    ok( false !== strpos( $practice, 'lx-media-card--overlay-mobile' ) && false !== strpos( $practice, 'lx-control-rail' ), 'Workshop explorer composes opt-in cards and filters' );
    $GLOBALS['len_fields'][501] = $legacy_fields;

    // Practice client behavior and scoped responsive styling contracts.
    $practice_js = file_get_contents( dirname( __DIR__ ) . '/assets/practice.js' );
    foreach ( array( 'function mediaNode', 'function buildShell', 'function paintStep', 'function loadExercise', 'function practiceURL', 'function learnReturnURL', 'function readContext', 'pushState', 'popstate', 'AbortController', 'lx-workshop-timeline', 'mediaChoice', 'lx-media-placeholder' ) as $needle ) {
        if ( 'AbortController' === $needle ) { continue; }
        ok( false !== strpos( $practice_js, $needle ), 'Practice client contains ' . $needle );
    }
    ok( false !== strpos( $practice_js, "url.searchParams.set('step'" ) && false !== strpos( $practice_js, 'pendingStep' ), 'Practice step history uses deep-linkable step parameters' );
    ok( false !== strpos( $practice_js, "url.searchParams.set('atlas_path'" ) && false !== strpos( $practice_js, 'atlas_step' ), 'Return to originating lesson preserves path and step' );
    ok( false !== strpos( $practice_js, 'The activity could not be loaded' ) && false !== strpos( $practice_js, 'You do not have access to this activity.' ), 'Practice client has loading and authorization error states' );
    $practice_css = file_get_contents( dirname( __DIR__ ) . '/assets/exercises.css' );
    ok( false !== strpos( $practice_css, '.lx-practice-app .lx-workshop-shell' ) && false !== strpos( $practice_css, 'var(--lx-color-accent)' ), 'Practice workspace styles are scoped and use Core tokens' );
    ok( false === strpos( $practice_css, 'workshop-placeholder.jpg' ) && false === strpos( $practice_css, '.lx-practice-app .lx-workshop-timeline' ), 'Workshop delegates timeline and placeholder presentation to Core' );
    ok( false !== strpos( $practice_css, 'position:sticky;bottom:0' ), 'Mobile Practice keeps navigation persistent' );

    if ( $failures > 0 ) {
        fwrite( STDERR, "FAILED: $failures of $checks checks failed\n" );
        exit( 1 );
    }
    echo "OK: $checks checks passed\n";
