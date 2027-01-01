<?php
/**
 * Plugin Name: Lexicon Workshop
 * Plugin URI: https://github.com/alexrighetto/Lexicon-Exercises
 * Description: Practical learning activities linked to Lexicon terms.
 * Version: 1.4.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Lexicon-Core-Min: 0.5.0
 * Author: Alex Righetto
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/alexrighetto/Lexicon-Exercises
 * Text Domain: lexicon-exercises
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'LEN_VERSION' ) ) { define( 'LEN_VERSION', '1.4.0' ); }
if ( ! defined( 'LEN_FILE' ) ) { define( 'LEN_FILE', __FILE__ ); }
if ( ! defined( 'LEN_DIR' ) ) { define( 'LEN_DIR', __DIR__ . '/' ); }

require_once __DIR__ . '/includes/class-plugin.php';
require_once __DIR__ . '/includes/class-exercises.php';
require_once __DIR__ . '/includes/class-authorization.php';

add_action( 'plugins_loaded', array( 'LEN_Plugin', 'on_plugins_loaded' ), 10 );
add_action( 'lexicon_core_field_policies_saved', array( '\LexiconExercises\Authorization', 'policies_saved' ) );
add_shortcode( 'lexicon_exercises', array( 'LEN_Plugin', 'render_shortcode' ) );
add_shortcode( 'lexicon_practice', array( 'LEN_Plugin', 'render_practice_shortcode' ) );
add_shortcode( 'lexicon_workshop', array( 'LEN_Plugin', 'render_practice_shortcode' ) );
add_action( 'rest_api_init', array( 'LEN_Plugin', 'register_rest_filters' ) );
require_once __DIR__ . '/includes/asset-loader.php';
add_action( 'wp_enqueue_scripts', '\\LexiconExercises\\lexicon_exercises_enqueue_assets' );
add_action( 'send_headers', array( 'LEN_Plugin', 'cache_headers' ), PHP_INT_MAX );
add_filter( 'the_content', array( 'LEN_Plugin', 'single_content' ), 20 );
