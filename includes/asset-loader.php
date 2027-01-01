<?php
namespace LexiconExercises;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Whether the current request can render an exercise or the practice library.
 */
function lexicon_exercises_page_needs_assets(): bool {
    if ( ! function_exists( 'is_singular' ) ) {
        return false;
    }
    if ( is_singular( \LEN_Plugin::post_type() ) || ( function_exists( 'is_page' ) && ( is_page( 'practice' ) || is_page( 'workshop' ) ) ) ) {
        return true;
    }
    if ( ! is_singular() || ! function_exists( 'get_queried_object_id' ) || ! function_exists( 'get_post_field' ) ) {
        return false;
    }
    $content = get_post_field( 'post_content', (int) get_queried_object_id() );
    return is_string( $content ) && ( false !== strpos( $content, '[lexicon_exercises' ) || false !== strpos( $content, '[lexicon_practice' ) || false !== strpos( $content, '[lexicon_workshop' ) );
}

/**
 * Register and enqueue Exercises assets only on pages that render them.
 *
 * Uses the Core Asset Manager when available. Falls back to native WordPress
 * enqueueing for older Core versions; assets are still page-scoped.
 */
function lexicon_exercises_enqueue_assets(): void {
    if ( ! lexicon_exercises_page_needs_assets() ) {
        return;
    }

    if ( class_exists( '\\LexiconCore\\Tokens' ) ) {
        foreach ( array( 'enqueue', 'enqueue_components' ) as $method ) {
            if ( method_exists( '\\LexiconCore\\Tokens', $method ) ) {
                try {
                    \LexiconCore\Tokens::$method();
                } catch ( \Throwable $e ) {
                    // Missing Core assets must not hide the exercises.
                }
            }
        }
    }

    // Opt-in media kit; the lemma list shortcode does not use media cards.
    if ( ! is_singular( 'art_term' ) && is_callable( array( '\LexiconCore\MediaComponents', 'enqueue' ) ) ) {
        \LexiconCore\MediaComponents::enqueue();
    }

    $deps = array();
    if ( class_exists( '\\LexiconAtlas\\Workspace' ) && method_exists( '\\LexiconAtlas\\Workspace', 'enqueue' ) ) {
        try {
            \LexiconAtlas\Workspace::enqueue();
            $deps[] = 'lexicon-workspace';
        } catch ( \Throwable $e ) {
            $deps = array();
        }
    }

    $src = plugin_dir_url( LEN_FILE ) . 'assets/exercises.css';
    $js  = plugin_dir_url( LEN_FILE ) . 'assets/practice.js';
    $ver = defined( 'LEN_VERSION' ) ? LEN_VERSION : '1.6.0';

    if ( function_exists( 'lexicon_asset_register' ) ) {
        lexicon_asset_register( 'lexicon-exercises', array(
            'type'      => 'style',
            'handle'    => 'lexicon-exercises',
            'src'       => $src,
            'version'   => $ver,
            'strategy'  => 'immediate',
            'condition' => __NAMESPACE__ . '\\lexicon_exercises_page_needs_assets',
        ) );
        lexicon_asset_register( 'lexicon-exercises-practice', array(
            'type'      => 'script',
            'handle'    => 'lexicon-exercises-practice',
            'src'       => $js,
            'deps'      => $deps,
            'version'   => $ver,
            'strategy'  => 'deferred',
            'condition' => __NAMESPACE__ . '\\lexicon_exercises_page_needs_assets',
        ) );
        return;
    }

    if ( function_exists( 'wp_enqueue_style' ) ) {
        wp_enqueue_style( 'lexicon-exercises', $src, array(), $ver );
    }
    if ( function_exists( 'wp_enqueue_script' ) ) {
        wp_enqueue_script( 'lexicon-exercises-practice', $js, $deps, $ver, true );
    }
}
