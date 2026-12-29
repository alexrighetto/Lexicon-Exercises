<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Lexicon Core registration, ACF-first field requirements and CPT setup.
 * ACF PRO remains required for field definitions and Field Setup validation.
 */
final class LEN_Plugin {
    const CORE_MIN = '0.5.0';
    const FIELD_SETUP_MIN = '0.6.9';
    const POST_TYPE = 'lexicon_exercise';
    const GROUP = 'exercises.exercise_entry';
    const REQUIREMENT_PREFIX = 'exercise.';
    const FIELD_GROUP_KEY = 'group_lexicon_exercises';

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
            'name'        => 'Lexicon Exercises',
            'version'     => defined( 'LEN_VERSION' ) ? LEN_VERSION : '1.0.0',
            'description' => 'Practical art exercises linked to Lexicon art terms.',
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
            'post_type'  => array( self::POST_TYPE ),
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
                'description'   => 'Formatted step-by-step exercise instructions.',
                'acf_types'     => array( 'wysiwyg' ),
                'return_format' => 'html',
                'validation'    => array( 'html' ),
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
                'description'   => 'Exercise difficulty level.',
                'acf_types'     => array( 'select' ),
                'return_format' => 'string',
                'validation'    => array( 'string' ),
                'choices'       => array( 'beginner', 'intermediate', 'advanced' ),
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

    public static function labels(): array {
        return array(
            'name'               => 'Exercises',
            'singular_name'      => 'Exercise',
            'add_new_item'       => 'Add New Exercise',
            'edit_item'          => 'Edit Exercise',
            'new_item'           => 'New Exercise',
            'view_item'          => 'View Exercise',
            'search_items'       => 'Search Exercises',
            'not_found'          => 'No exercises found',
            'menu_name'          => 'Exercises',
        );
    }

    public static function register_post_type(): void {
        if ( ! function_exists( 'register_post_type' ) ) {
            return;
        }
        register_post_type( self::POST_TYPE, array(
            'labels'             => self::labels(),
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_rest'       => true,
            'has_archive'        => false,
            'rewrite'            => array( 'slug' => 'exercise', 'with_front' => false ),
            'menu_icon'          => 'dashicons-hammer',
            'supports'           => array( 'title', 'page-attributes' ),
            'capability_type'    => 'post',
            'map_meta_cap'       => true,
        ) );
    }

    public static function field_group_is_active(): bool {
        if ( function_exists( 'acf_get_field_group' ) ) {
            $group = acf_get_field_group( self::FIELD_GROUP_KEY );
            if ( is_array( $group ) && ( ! isset( $group['active'] ) || ! empty( $group['active'] ) ) ) {
                return true;
            }
        }
        if ( function_exists( 'acf_get_field_groups' ) ) {
            try {
                $groups = acf_get_field_groups();
            } catch ( \Throwable $e ) {
                $groups = array();
            }
            if ( is_array( $groups ) ) {
                foreach ( $groups as $group ) {
                    if ( is_array( $group ) && isset( $group['key'] ) && self::FIELD_GROUP_KEY === $group['key'] && ( ! isset( $group['active'] ) || ! empty( $group['active'] ) ) ) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    /**
     * Temporary compatibility fallback until the administrator imports the
     * optional ACF JSON group. ACF remains the definition authority.
     */
    public static function register_field_group(): void {
        if ( ! function_exists( 'acf_add_local_field_group' ) ) {
            return;
        }
        if ( self::field_group_is_active() ) {
            return;
        }
        acf_add_local_field_group( self::fallback_field_group() );
    }

    public static function fallback_field_group(): array {
        $fields = array();
        foreach ( self::field_definitions() as $definition ) {
            $field = array(
                'key'          => $definition['key'],
                'label'        => $definition['label'],
                'name'         => $definition['name'],
                'type'         => $definition['type'],
                'required'     => $definition['required'],
                'instructions' => $definition['instructions'],
            );
            if ( ! empty( $definition['choices'] ) ) {
                $field['choices'] = $definition['choices'];
            }
            if ( isset( $definition['return_format'] ) ) {
                $field['return_format'] = $definition['return_format'];
            }
            if ( isset( $definition['post_type'] ) ) {
                $field['post_type'] = $definition['post_type'];
            }
            if ( ! empty( $definition['multiple'] ) ) {
                $field['multiple'] = 1;
            }
            $fields[] = $field;
        }
        return array(
            'key'          => self::FIELD_GROUP_KEY,
            'title'        => 'Lexicon Exercises',
            'fields'       => $fields,
            'location'     => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => self::POST_TYPE ) ) ),
            'show_in_rest' => 1,
            'active'       => true,
            'position'     => 'normal',
        );
    }

    /**
     * Field definitions shared by the fallback group and the importable JSON.
     */
    public static function field_definitions(): array {
        return array(
            array(
                'key'           => 'field_exercise_short_description',
                'label'         => 'Short description',
                'name'          => 'short_description',
                'type'          => 'textarea',
                'required'      => 0,
                'instructions'  => 'Short summary shown in the exercise listing.',
            ),
            array(
                'key'           => 'field_exercise_learning_objective',
                'label'         => 'Learning objective',
                'name'          => 'learning_objective',
                'type'          => 'textarea',
                'required'      => 0,
                'instructions'  => 'What the learner can do after completing the exercise.',
            ),
            array(
                'key'           => 'field_exercise_materials',
                'label'         => 'Materials',
                'name'          => 'materials',
                'type'          => 'textarea',
                'required'      => 0,
                'instructions'  => 'Materials and tools needed for the exercise.',
            ),
            array(
                'key'           => 'field_exercise_instructions',
                'label'         => 'Instructions',
                'name'          => 'instructions',
                'type'          => 'wysiwyg',
                'required'      => 0,
                'instructions'  => 'Step-by-step exercise instructions.',
                'return_format' => 'html',
            ),
            array(
                'key'           => 'field_exercise_reference_images',
                'label'         => 'Reference images',
                'name'          => 'reference_images',
                'type'          => 'gallery',
                'required'      => 0,
                'instructions'  => 'Optional reference images for the exercise.',
                'return_format' => 'array',
            ),
            array(
                'key'           => 'field_exercise_estimated_duration',
                'label'         => 'Estimated duration',
                'name'          => 'estimated_duration',
                'type'          => 'text',
                'required'      => 0,
                'instructions'  => 'Estimated completion time, for example 45 minutes.',
            ),
            array(
                'key'           => 'field_exercise_difficulty',
                'label'         => 'Difficulty',
                'name'          => 'difficulty',
                'type'          => 'select',
                'required'      => 0,
                'instructions'  => 'Exercise difficulty level.',
                'return_format' => 'value',
                'choices'       => array(
                    'beginner'     => 'Beginner',
                    'intermediate' => 'Intermediate',
                    'advanced'     => 'Advanced',
                ),
            ),
            array(
                'key'           => 'field_exercise_related_terms',
                'label'         => 'Related art terms',
                'name'          => 'related_terms',
                'type'          => 'relationship',
                'required'      => 0,
                'instructions'  => 'Select one or more art terms. The same exercise appears under each selected term without duplicating content.',
                'return_format' => 'object',
                'post_type'     => array( 'art_term' ),
                'multiple'      => 1,
            ),
        );
    }

    public static function render_shortcode( $attributes = array() ): string {
        return \LexiconExercises\Exercises::render_list( is_array( $attributes ) ? $attributes : array() );
    }

    public static function single_content( $content ) {
        if ( ! function_exists( 'is_singular' ) || ! is_singular( LEN_Plugin::POST_TYPE ) ) {
            return $content;
        }
        $post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
        if ( $post_id <= 0 ) {
            return $content;
        }
        return $content . \LexiconExercises\Exercises::render_single( $post_id );
    }

    public static function enqueue_assets(): void {
        if ( ! function_exists( 'is_singular' ) || ! is_singular( self::POST_TYPE ) ) {
            return;
        }
        \LexiconExercises\Exercises::enqueue_assets();
    }
}
