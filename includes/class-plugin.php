<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Lexicon Core registration, ACF-first field requirements and exercise read
 * services. ACF is the authoritative source for the lexicon_exercise post type,
 * field groups and related art term relationship. This plugin does not register
 * editorial data structures in PHP.
 */
final class LEN_Plugin {
    const CORE_MIN = '0.5.0';
    const FIELD_SETUP_MIN = '0.6.9';
    const TYPE_MAPPING_MIN = '0.7.0';
    const POST_TYPE = 'lexicon_exercise';
    const GROUP = 'exercises.exercise_entry';
    const REQUIREMENT_PREFIX = 'exercise.';

    public static function core_available(): bool {
        if ( ! class_exists( '\LexiconCore\Core' ) || ! class_exists( '\LexiconCore\ModuleRegistry' ) || ! class_exists( '\LexiconCore\Settings' ) || ! class_exists( '\LexiconCore\SettingsPage' ) || ! class_exists( '\LexiconCore\Updater' ) ) {
            return false;
        }
        return version_compare( \LexiconCore\Core::version(), self::CORE_MIN, '>=' );
    }

    public static function field_setup_available(): bool {
        if ( ! self::core_available() ) {
            return false;
        }
        if ( ! version_compare( \LexiconCore\Core::version(), self::FIELD_SETUP_MIN, '>=' ) ) {
            return false;
        }
        if ( ! class_exists( '\LexiconCore\FieldRequirements' ) || ! class_exists( '\LexiconCore\FieldSetup' ) ) {
            return false;
        }
        return method_exists( '\LexiconCore\FieldRequirements', 'register' ) && method_exists( '\LexiconCore\FieldSetup', 'mappings' );
    }

    public static function type_mapping_available(): bool {
        if ( ! class_exists( '\LexiconCore\TypeMapping' ) || ! method_exists( '\LexiconCore\TypeMapping', 'post_type' ) ) {
            return false;
        }
        if ( class_exists( '\LexiconCore\Core' ) && method_exists( '\LexiconCore\Core', 'version' ) ) {
            try {
                if ( ! version_compare( \LexiconCore\Core::version(), self::TYPE_MAPPING_MIN, '>=' ) ) {
                    return false;
                }
            } catch ( \Throwable $e ) {
                return false;
            }
        }
        return true;
    }

    public static function post_type(): string {
        return \LexiconExercises\Exercises::post_type();
    }

    public static function taxonomy( string $canonical ): string {
        return \LexiconExercises\Exercises::taxonomy( $canonical );
    }

    public static function on_plugins_loaded(): void {
        if ( ! self::core_available() ) {
            return;
        }
        try {
            self::register_module();
            if ( self::field_setup_available() ) {
                self::register_field_requirements();
            }
        } catch ( \Throwable $e ) {
            // The plugin keeps working without Core registration.
        }
    }

    public static function register_module(): void {
        \LexiconCore\ModuleRegistry::register( array(
            'id'          => 'lexicon-exercises',
            'name'        => 'Lexicon Workshop',
            'version'     => defined( 'LEN_VERSION' ) ? LEN_VERSION : '1.6.0',
            'description' => 'Practical learning activities linked to Lexicon terms.',
            'core_min'    => self::CORE_MIN,
            'plugin_file' => 'lexicon-exercises/lexicon-exercises.php',
            'status'      => 'active',
            'order'       => 70,
            'requires'    => array(
                'php'       => '7.4',
                'wordpress' => '6.2',
                'plugins'   => array(
                    'advanced-custom-fields/acf.php' => array( 'name' => 'ACF' ),
                ),
            ),
            'update'      => array(
                'repository'      => 'https://github.com/alexrighetto/Lexicon-Exercises',
                'plugin_file'     => 'lexicon-exercises/lexicon-exercises.php',
                'plugin_slug'     => 'lexicon-exercises',
                'asset'           => '/^lexicon-exercises\.zip$/',
                'branch'          => 'main',
                'check_period'    => 6,
                'token_constants' => array( 'LEXICON_EXERCISES_GITHUB_TOKEN' ),
            ),
        ) );
    }

    /**
     * Administrator-managed exercise field requirements, registered with Core
     * Field Setup so mappings and centralized membership policies share one ID.
     */
    public static function field_requirements(): array {
        $base = array(
            'post_type'  => self::POST_TYPE,
            'required'   => false,
            'read'       => true,
            'write'      => true,
            'group'      => self::GROUP,
        );
        return array(
            self::REQUIREMENT_PREFIX . 'short_description' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'short_description',
                'label'         => 'Short description',
                'description'   => 'Short summary shown in the exercise listing.',
                'acf_types'     => array( 'textarea' ),
                'return_format' => 'string',
                'validation'    => array( 'string' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'learning_objective' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'learning_objective',
                'label'         => 'Learning objective',
                'description'   => 'What the learner can do after completing the exercise.',
                'acf_types'     => array( 'textarea' ),
                'return_format' => 'string',
                'validation'    => array( 'string' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'materials' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'materials',
                'label'         => 'Materials',
                'description'   => 'Materials and tools needed for the exercise.',
                'acf_types'     => array( 'textarea' ),
                'return_format' => 'string',
                'validation'    => array( 'string' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'instructions' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'instructions',
                'label'         => 'Instructions',
                'description'   => 'Legacy formatted exercise instructions. Kept for backward-compatible fallback rendering when exercise steps are empty.',
                'acf_types'     => array( 'wysiwyg' ),
                'return_format' => 'html',
                'validation'    => array( 'html' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'exercise_steps' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'exercise_steps',
                'label'         => 'Activity Steps',
                'description'   => 'Ordered guided exercise steps. Step numbers are generated automatically from row order.',
                'acf_types'     => array( 'repeater' ),
                'return_format' => 'array',
                'validation'    => array( 'array', 'subfields' ),
                'subfields'     => array(
                    'step_title'        => array(
                        'label'         => 'Step title',
                        'acf_types'     => array( 'text' ),
                        'required'      => false,
                        'return_format' => 'string',
                        'validation'    => array( 'string' ),
                    ),
                    'step_instructions' => array(
                        'label'         => 'Step description',
                        'acf_types'     => array( 'wysiwyg' ),
                        'required'      => false,
                        'return_format' => 'html',
                        'validation'    => array( 'html' ),
                    ),
                    'step_image'        => array(
                        'label'         => 'Step image',
                        'acf_types'     => array( 'image' ),
                        'required'      => false,
                        'return_format' => 'array',
                        'validation'    => array( 'array' ),
                    ),
                    'step_video'        => array(
                        'label'         => 'Step video',
                        'acf_types'     => array( 'oembed' ),
                        'required'      => false,
                        'return_format' => 'string',
                        'validation'    => array( 'string' ),
                    ),
                    'step_duration'     => array(
                        'label'         => 'Step duration',
                        'acf_types'     => array( 'number' ),
                        'required'      => false,
                        'return_format' => 'number',
                        'validation'    => array( 'number' ),
                    ),
                    'step_checkpoint'   => array(
                        'label'         => 'Step checkpoint',
                        'acf_types'     => array( 'textarea' ),
                        'required'      => false,
                        'return_format' => 'string',
                        'validation'    => array( 'string' ),
                    ),
                    'step_video_file' => array(
                        'label' => 'Step video file', 'acf_types' => array( 'file' ),
                        'required' => false, 'return_format' => 'array', 'validation' => array( 'array' ),
                    ),
                ),
            ) ),
            self::REQUIREMENT_PREFIX . 'reference_images' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'reference_images',
                'label'         => 'Reference images',
                'description'   => 'Optional reference images for the exercise.',
                'acf_types'     => array( 'gallery' ),
                'return_format' => 'array',
                'validation'    => array( 'array' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'estimated_duration' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'estimated_duration',
                'label'         => 'Estimated duration',
                'description'   => 'Estimated completion time, for example 45 minutes.',
                'acf_types'     => array( 'text' ),
                'return_format' => 'string',
                'validation'    => array( 'string' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'difficulty' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'difficulty',
                'label'         => 'Difficulty',
                'description'   => 'Exercise difficulty taxonomy term. The old select field values stay stored and are read as a fallback.',
                'acf_types'     => array( 'taxonomy' ),
                'return_format' => 'id',
                'validation'    => array( 'integer' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'exercise_type' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'exercise_type',
                'label'         => 'Activity Type',
                'description'   => 'Exercise type taxonomy terms.',
                'acf_types'     => array( 'taxonomy' ),
                'return_format' => 'id',
                'validation'    => array( 'array' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'medium' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'medium',
                'label'         => 'Medium',
                'description'   => 'Exercise medium taxonomy terms.',
                'acf_types'     => array( 'taxonomy' ),
                'return_format' => 'id',
                'validation'    => array( 'array' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'skill' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'skill',
                'label'         => 'Skill',
                'description'   => 'Exercise skill taxonomy terms.',
                'acf_types'     => array( 'taxonomy' ),
                'return_format' => 'id',
                'validation'    => array( 'array' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'subject' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'subject',
                'label'         => 'Subject',
                'description'   => 'Reuses the existing Subject taxonomy terms.',
                'acf_types'     => array( 'taxonomy' ),
                'return_format' => 'id',
                'validation'    => array( 'array' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'related_terms' => array_merge( $base, array(
                'id'            => self::REQUIREMENT_PREFIX . 'related_terms',
                'label'         => 'Related art terms',
                'description'   => 'Art terms that show this exercise. ACF relationship storing multiple art_term IDs.',
                'acf_types'     => array( 'relationship' ),
                'return_format' => 'object',
                'validation'    => array( 'object' ),
                'target'        => 'art_term',
            ) ),
            self::REQUIREMENT_PREFIX . 'safety_precautions' => array_merge( $base, array(
                'id' => self::REQUIREMENT_PREFIX . 'safety_precautions', 'label' => 'Safety Precautions',
                'description' => 'Optional activity guidance.', 'acf_types' => array( 'textarea' ),
                'return_format' => 'string', 'validation' => array( 'string' ),
            ) ),
            self::REQUIREMENT_PREFIX . 'evaluation_criteria' => array_merge( $base, array(
                'id' => self::REQUIREMENT_PREFIX . 'evaluation_criteria', 'label' => 'Evaluation Criteria',
                'description' => 'Optional activity guidance.', 'acf_types' => array( 'textarea' ),
                'return_format' => 'string', 'validation' => array( 'string' ),
            ) ),
        );
    }

    public static function register_field_requirements(): void {
        if ( ! self::field_setup_available() ) {
            return;
        }
        foreach ( self::field_requirements() as $requirement ) {
            try {
                \LexiconCore\FieldRequirements::register( 'lexicon-exercises', $requirement );
            } catch ( \Throwable $e ) {
                // Keep exercise behavior working if Core rejects a requirement.
            }
        }
    }

    public static function render_shortcode( $attributes = array() ): string {
        return \LexiconExercises\Exercises::render_list( is_array( $attributes ) ? $attributes : array() );
    }

    public static function render_practice_shortcode( $attributes = array() ): string {
        return \LexiconExercises\Exercises::render_practice( is_array( $attributes ) ? $attributes : array() );
    }

    /** Strip denied fields from exercise REST responses and disable REST caches when policies apply. */
    public static function register_rest_filters(): void {
        if ( function_exists( 'add_filter' ) ) {
            add_filter( 'rest_prepare_' . self::post_type(), array( '\LexiconExercises\Exercises', 'rest_prepare' ), 20, 3 );
            if ( \LexiconExercises\Authorization::active() ) {
                add_filter( 'rest_send_nocache_headers', '__return_true' );
            }
        }
        \LexiconExercises\Exercises::register_rest_routes();
    }

    /** Send no-cache headers for singular exercise pages when access can vary by visitor. */
    public static function cache_headers(): void {
        if ( ! \LexiconExercises\Authorization::active() && ! function_exists( 'pmpro_has_membership_access' ) && ! ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() ) ) {
            return;
        }
        if ( ( function_exists( 'is_singular' ) && is_singular( self::post_type() ) ) || ( function_exists( 'is_page' ) && ( is_page( 'practice' ) || is_page( 'workshop' ) ) ) ) {
            \LexiconExercises\Exercises::protect_page_cache();
        }
    }

    public static function single_content( $content ) {
        if ( ! function_exists( 'is_singular' ) || ! is_singular( LEN_Plugin::post_type() ) ) {
            return $content;
        }
        $post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
        if ( $post_id <= 0 ) {
            return $content;
        }
        return $content . \LexiconExercises\Exercises::render_single( $post_id );
    }

    public static function enqueue_assets(): void {
        $deps = array();
        if ( class_exists( '\\LexiconAtlas\\Workspace' ) && method_exists( '\\LexiconAtlas\\Workspace', 'enqueue' ) ) {
            try {
                \LexiconAtlas\Workspace::enqueue();
                $deps[] = 'lexicon-workspace';
            } catch ( \Throwable $e ) {
                $deps = array();
            }
        }
        if ( defined( 'LEN_FILE' ) && function_exists( 'plugin_dir_url' ) && function_exists( 'wp_enqueue_style' ) ) {
            $version = defined( 'LEN_VERSION' ) ? LEN_VERSION : '1.6.0';
            wp_enqueue_style( 'lexicon-exercises', plugin_dir_url( LEN_FILE ) . 'assets/exercises.css', array(), $version );
            if ( function_exists( 'wp_enqueue_script' ) ) {
                wp_enqueue_script( 'lexicon-exercises-practice', plugin_dir_url( LEN_FILE ) . 'assets/practice.js', $deps, $version, true );
            }
        }
        if ( function_exists( 'is_singular' ) && is_singular( self::post_type() ) ) {
            \LexiconExercises\Exercises::enqueue_assets();
        }
        if ( function_exists( 'is_page' ) && ( is_page( 'practice' ) || is_page( 'workshop' ) ) ) {
            \LexiconExercises\Exercises::enqueue_assets();
        }
    }
}
