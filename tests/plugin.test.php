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
function current_user_can( $cap, $id = null ) { return 'admin' === $GLOBALS['len_current_screen'] && 3 === (int) $GLOBALS['len_user']; }
function get_current_user_id() { return (int) $GLOBALS['len_user']; }
function is_user_logged_in() { return $GLOBALS['len_user'] > 0; }
function is_singular( $type = '' ) { return isset( $GLOBALS['len_singular'] ) && $GLOBALS['len_singular'] === $type; }
function get_the_ID() { return $GLOBALS['len_queried_id']; }
function get_queried_object_id() { return $GLOBALS['len_queried_id']; }
function get_post( $id ) { return isset( $GLOBALS['len_posts'][ (int) $id ] ) ? $GLOBALS['len_posts'][ (int) $id ] : null; }
function get_posts( $args = array() ) { $GLOBALS['len_queries'][] = $args; return $GLOBALS['len_query_result']; }
function get_the_title( $id ) { return isset( $GLOBALS['len_posts'][ (int) $id ] ) ? $GLOBALS['len_posts'][ (int) $id ]->post_title : ''; }
function get_permalink( $id = 0 ) { return 'https://example.test/exercise/' . (int) $id . '/'; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['len_meta'][ (int) $id ][ $key ] ?? ''; }
function post_password_required( $id = null ) { return ! empty( $GLOBALS['len_password'] ); }
function pmpro_has_membership_access( $id = null, $user = 0, $levels = false ) { return true; }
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
function do_action( $hook ) {}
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
    ok( false !== strpos( $header, 'Version: 1.0.0' ), 'Header version is 1.0.0' );
    same( '1.0.0', LEN_VERSION, 'Version constant matches header' );
    ok( false !== strpos( $header, 'Requires at least: 6.2' ), 'WordPress minimum is declared' );
    ok( false !== strpos( $header, 'Requires PHP: 7.4' ), 'PHP minimum is declared' );
    ok( false !== strpos( $header, 'Lexicon-Core-Min: 0.5.0' ), 'Core minimum is declared' );
    ok( isset( $GLOBALS['len_actions']['plugins_loaded'] ), 'plugins_loaded hook is registered' );
    ok( isset( $GLOBALS['len_actions']['init'] ), 'init hook is registered' );
    ok( isset( $GLOBALS['len_actions']['acf/init'] ), 'ACF init hook is registered' );
    ok( isset( $GLOBALS['len_shortcodes']['lexicon_exercises'] ), 'Exercise listing shortcode is registered' );
    ok( isset( $GLOBALS['len_filters']['the_content'] ), 'Single exercise content filter is registered' );
    ok( isset( $GLOBALS['len_actions']['lexicon_core_field_policies_saved'] ), 'Core policy cache hook is registered' );

    // Core module registration.
    LEN_Plugin::on_plugins_loaded();
    $modules = \LexiconCore\ModuleRegistry::$modules;
    ok( isset( $modules['lexicon-exercises'] ), 'Module is registered with Core' );
    $module = $modules['lexicon-exercises'];
    same( 'Lexicon Exercises', $module['name'], 'Module name' );
    same( '1.0.0', $module['version'], 'Module version' );
    same( 'lexicon-exercises/lexicon-exercises.php', $module['plugin_file'], 'Module plugin file' );
    same( 'active', $module['status'], 'Module status' );
    same( 70, $module['order'], 'Module order' );
    ok( false !== strpos( $module['update']['repository'], 'alexrighetto/Lexicon-Exercises' ), 'Update repository is GitHub Lexicon-Exercises' );
    same( 'lexicon-exercises', $module['update']['plugin_slug'], 'Update plugin slug' );
    same( array( 'LEXICON_EXERCISES_GITHUB_TOKEN' ), $module['update']['token_constants'], 'Update token constant' );
    ok( isset( $module['requires']['plugins']['advanced-custom-fields/acf.php'] ), 'ACF dependency is declared' );

    // Core Field Setup requirements.
    $definitions = LEN_Plugin::field_requirements();
    same( 8, count( $definitions ), 'Eight exercise field requirements are registered' );
    foreach ( $definitions as $id => $definition ) {
        same( 'lexicon-exercises', \LexiconCore\FieldRequirements::$registered[ $id ]['module'], "$id registered by Exercises" );
        same( array( 'lexicon_exercise' ), $definition['post_type'], "$id post type" );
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
    same( array( 'gallery' ), $definitions['exercise.reference_images']['acf_types'], 'Reference images type' );
    same( 'array', $definitions['exercise.reference_images']['return_format'], 'Reference images return format' );
    same( array( 'text' ), $definitions['exercise.estimated_duration']['acf_types'], 'Estimated duration type' );
    same( array( 'select' ), $definitions['exercise.difficulty']['acf_types'], 'Difficulty type' );
    same( array( 'beginner', 'intermediate', 'advanced' ), $definitions['exercise.difficulty']['choices'], 'Difficulty choices' );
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

    // Custom Post Type.
    LEN_Plugin::register_post_type();
    ok( isset( $GLOBALS['len_post_types']['lexicon_exercise'] ), 'CPT lexicon_exercise is registered' );
    $cpt = $GLOBALS['len_post_types']['lexicon_exercise'];
    same( true, $cpt['public'], 'CPT is public' );
    same( true, $cpt['publicly_queryable'], 'CPT has single pages' );
    same( true, $cpt['show_in_rest'], 'CPT is exposed in REST' );
    same( false, $cpt['has_archive'], 'CPT has no archive' );
    same( 'exercise', $cpt['rewrite']['slug'], 'CPT rewrite slug' );
    same( array( 'title', 'page-attributes' ), $cpt['supports'], 'CPT supports title and order only' );

    // ACF fallback group and importable JSON.
    $GLOBALS['len_local_groups'] = array();
    LEN_Plugin::register_field_group();
    same( 1, count( $GLOBALS['len_local_groups'] ), 'Fallback ACF group is registered when JSON is not active' );
    $fallback = $GLOBALS['len_local_groups'][0];
    same( 'group_lexicon_exercises', $fallback['key'], 'Fallback group key' );
    same( 'Lexicon Exercises', $fallback['title'], 'Fallback group title' );
    same( 8, count( $fallback['fields'] ), 'Fallback group has eight fields' );
    same( array( 'short_description', 'learning_objective', 'materials', 'instructions', 'reference_images', 'estimated_duration', 'difficulty', 'related_terms' ), array_column( $fallback['fields'], 'name' ), 'Fallback field names and order' );
    same( array( 'textarea', 'textarea', 'textarea', 'wysiwyg', 'gallery', 'text', 'select', 'relationship' ), array_column( $fallback['fields'], 'type' ), 'Fallback field types' );
    same( 1, $fallback['fields'][7]['multiple'], 'Related terms allows multiple terms' );
    same( array( 'art_term' ), $fallback['fields'][7]['post_type'], 'Related terms targets art_term' );
    same( array( 'post_type', '==', 'lexicon_exercise' ), array_values( $fallback['location'][0][0] ), 'Fallback group location' );

    $json_path = dirname( __DIR__ ) . '/acf-json/group_lexicon_exercises.json';
    ok( is_file( $json_path ), 'Importable ACF JSON exists' );
    $json = json_decode( file_get_contents( $json_path ), true );
    ok( is_array( $json ) && 1 === count( $json ), 'ACF JSON is a one-group export' );
    $group = $json[0];
    same( 'group_lexicon_exercises', $group['key'], 'JSON group key' );
    same( array( 'short_description', 'learning_objective', 'materials', 'instructions', 'reference_images', 'estimated_duration', 'difficulty', 'related_terms' ), array_column( $group['fields'], 'name' ), 'JSON field names match fallback' );
    same( array( 'textarea', 'textarea', 'textarea', 'wysiwyg', 'gallery', 'text', 'select', 'relationship' ), array_column( $group['fields'], 'type' ), 'JSON field types match fallback' );
    same( 1, $group['show_in_rest'], 'JSON REST exposure' );
    same( 'lexicon_exercise', $group['location'][0][0]['value'], 'JSON location post type' );
    same( 1, $group['fields'][7]['multiple'], 'JSON related terms is multiple' );
    same( array( 'art_term' ), $group['fields'][7]['post_type'], 'JSON related terms post type' );

    $GLOBALS['len_options']['field_group_lexicon_exercises'] = 'group_lexicon_exercises';
    $GLOBALS['len_local_groups'] = array();
    ok( false !== strpos( $header, "add_action( 'acf/init'" ), 'ACF init registration remains conditional on the active import' );
    LEN_Plugin::register_field_group();
    same( 1, count( $GLOBALS['len_local_groups'] ), 'Fallback is still safe without an imported group' );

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
    ok( false !== strpos( $html, 'Practical Exercises' ), 'Listing heading is rendered' );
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
    ok( false !== strpos( $single, 'Learning Objective' ) && false !== strpos( $single, 'Control paint loading' ), 'Single learning objective' );
    ok( false !== strpos( $single, 'Materials' ) && false !== strpos( $single, 'Palette knife' ), 'Single materials' );
    ok( false !== strpos( $single, 'Instructions' ) && false !== strpos( $single, 'Apply with one stroke.' ), 'Single instructions' );
    ok( false !== strpos( $single, 'https://example.test/img/impasto.jpg' ), 'Single reference image' );
    ok( false !== strpos( $single, '45 minutes' ) && false !== strpos( $single, 'Intermediate' ), 'Single duration and difficulty' );
    ok( false !== strpos( $single, 'Related Art Terms' ) && false !== strpos( $single, 'Impasto' ) && false !== strpos( $single, 'Brushwork' ), 'Single related art terms' );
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

    if ( $failures > 0 ) {
        fwrite( STDERR, "FAILED: $failures of $checks checks failed\n" );
        exit( 1 );
    }
    echo "OK: $checks checks passed\n";
