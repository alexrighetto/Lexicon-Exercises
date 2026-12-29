<?php
/**
 * Plugin Name: Lexicon Exercises
 * Plugin URI: https://github.com/alexrighetto/Lexicon-Exercises
 * Description: Practical art exercises linked to Lexicon art terms.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Lexicon-Core-Min: 0.5.0
 * Author: Alex Righetto
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/alexrighetto/Lexicon-Exercises
 * Text Domain: lexicon-exercises
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'LEN_VERSION' ) ) { define( 'LEN_VERSION', '1.0.0' ); }
if ( ! defined( 'LEN_FILE' ) ) { define( 'LEN_FILE', __FILE__ ); }
if ( ! defined( 'LEN_DIR' ) ) { define( 'LEN_DIR', __DIR__ . '/' ); }

require_once __DIR__ . '/includes/class-plugin.php';
require_once __DIR__ . '/includes/class-exercises.php';
require_once __DIR__ . '/includes/class-authorization.php';

add_action( 'plugins_loaded', array( 'LEN_Plugin', 'on_plugins_loaded' ), 10 );
add_action( 'lexicon_core_field_policies_saved', array( '\LexiconExercises\Authorization', 'policies_saved' ) );
add_action( 'init', array( 'LEN_Plugin', 'register_post_type' ) );
add_action( 'acf/init', array( 'LEN_Plugin', 'register_field_group' ) );
add_shortcode( 'lexicon_exercises', array( 'LEN_Plugin', 'render_shortcode' ) );
add_action( 'wp_enqueue_scripts', array( 'LEN_Plugin', 'enqueue_assets' ) );
add_filter( 'the_content', array( 'LEN_Plugin', 'single_content' ), 20 );
