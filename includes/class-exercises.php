<?php
namespace LexiconExercises;
defined( 'ABSPATH' ) || exit;

/**
 * Exercise query, listing and single-page rendering.
 *
 * Exercises are stored once as the lexicon_exercise CPT and related to one or
 * more art terms through the ACF relationship field related_terms. Post types
 * and taxonomies resolve through Lexicon Core when the mapping service is
 * available. Canonical identifiers stay the backward-compatible defaults.
 */
final class Exercises {
    const POST_TYPE = 'lexicon_exercise';
    const FIELDS = array(
        'short_description'  => 'exercise.short_description',
        'learning_objective' => 'exercise.learning_objective',
        'materials'          => 'exercise.materials',
        'safety_precautions' => 'exercise.safety_precautions',
        'evaluation_criteria' => 'exercise.evaluation_criteria',
        'instructions'       => 'exercise.instructions',
        'exercise_steps'     => 'exercise.exercise_steps',
        'reference_images'   => 'exercise.reference_images',
        'estimated_duration' => 'exercise.estimated_duration',
        'difficulty'         => 'exercise.difficulty',
        'exercise_type'      => 'exercise.exercise_type',
        'medium'             => 'exercise.medium',
        'skill'              => 'exercise.skill',
        'subject'            => 'exercise.subject',
        'related_terms'      => 'exercise.related_terms',
    );

    /**
     * Resolve a post type through Core mapping with a canonical fallback.
     */
    public static function mapped_post_type( string $id_or_canonical, string $fallback ): string {
        if ( class_exists( '\\LexiconCore\\TypeMapping' ) && method_exists( '\\LexiconCore\\TypeMapping', 'post_type' ) ) {
            try {
                $resolved = \LexiconCore\TypeMapping::post_type( $id_or_canonical );
                if ( is_string( $resolved ) && '' !== $resolved ) {
                    return $resolved;
                }
            } catch ( \Throwable $e ) {
                // Keep the canonical default.
            }
        }
        return $fallback;
    }

    public static function post_type(): string {
        return self::mapped_post_type( 'post_type.practical_exercises', self::POST_TYPE );
    }

    public static function taxonomy( string $canonical ): string {
        if ( class_exists( '\\LexiconCore\\TypeMapping' ) && method_exists( '\\LexiconCore\\TypeMapping', 'taxonomy' ) ) {
            try {
                $resolved = \LexiconCore\TypeMapping::taxonomy( $canonical );
                if ( is_string( $resolved ) && '' !== $resolved ) {
                    return $resolved;
                }
            } catch ( \Throwable $e ) {
                // Keep the canonical default.
            }
        }
        return $canonical;
    }

    public static function is_post_type( $post_type, string $canonical ): bool {
        return is_scalar( $post_type ) && self::mapped_post_type( $canonical, $canonical ) === (string) $post_type;
    }

    public static function field_key( string $name ): string {
        $id = isset( self::FIELDS[ $name ] ) ? self::FIELDS[ $name ] : '';
        if ( '' === $id || ! class_exists( '\\LexiconCore\\FieldSetup' ) || ! method_exists( '\\LexiconCore\\FieldSetup', 'mappings' ) ) {
            return '';
        }
        try {
            $mappings = \LexiconCore\FieldSetup::mappings();
        } catch ( \Throwable $e ) {
            return '';
        }
        if ( ! is_array( $mappings ) || empty( $mappings[ $id ] ) || ! is_scalar( $mappings[ $id ] ) ) {
            return '';
        }
        $key = trim( (string) $mappings[ $id ] );
        return preg_match( '/^field_[a-zA-Z0-9_]+$/', $key ) ? $key : '';
    }

    public static function meta_key( string $name ): string {
        $key = self::field_key( $name );
        if ( '' === $key || ! function_exists( 'acf_get_field' ) ) {
            return $name;
        }
        try {
            $field = acf_get_field( $key );
        } catch ( \Throwable $e ) {
            return $name;
        }
        if ( is_array( $field ) && isset( $field['name'] ) && is_scalar( $field['name'] ) && '' !== trim( (string) $field['name'] ) ) {
            return trim( (string) $field['name'] );
        }
        return $name;
    }

    public static function value( string $name, int $post_id ) {
        $key = self::field_key( $name );
        if ( function_exists( 'get_field' ) ) {
            return get_field( '' !== $key ? $key : $name, $post_id );
        }
        if ( function_exists( 'get_post_meta' ) ) {
            return get_post_meta( $post_id, self::meta_key( $name ), true );
        }
        return '';
    }

    /**
     * Legacy difficulty select value kept in post meta. It is never migrated
     * or deleted automatically; templates use it only as a fallback.
     */
    public static function legacy_difficulty( int $post_id ): string {
        if ( $post_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
            return '';
        }
        $value = get_post_meta( $post_id, 'difficulty', true );
        return is_scalar( $value ) ? trim( (string) $value ) : '';
    }

    /**
     * Convert a taxonomy field value (term IDs, term objects or names) to labels.
     */
    public static function term_names( string $name, int $post_id, ?string $taxonomy = null ): array {
        if ( ! isset( self::FIELDS[ $name ] ) ) {
            return array();
        }
        if ( null === $taxonomy ) {
            $map = array(
                'difficulty'    => 'exercise_difficulty',
                'exercise_type' => 'exercise_type',
                'medium'        => 'exercise_medium',
                'skill'         => 'exercise_skill',
                'subject'       => 'subject',
            );
            $taxonomy = isset( $map[ $name ] ) ? $map[ $name ] : '';
        }
        if ( '' !== $taxonomy ) {
            $taxonomy = self::taxonomy( $taxonomy );
        }
        return self::term_names_from_value( self::value( $name, $post_id ), $taxonomy );
    }

    private static function term_names_from_value( $value, string $taxonomy ): array {
        $items = is_array( $value ) ? $value : array( $value );
        $out = array();
        foreach ( $items as $item ) {
            $name = '';
            if ( is_object( $item ) ) {
                if ( isset( $item->name ) && is_scalar( $item->name ) ) {
                    $name = (string) $item->name;
                } elseif ( isset( $item->post_title ) && is_scalar( $item->post_title ) ) {
                    $name = (string) $item->post_title;
                } elseif ( isset( $item->term_id ) && is_numeric( $item->term_id ) ) {
                    $name = self::term_name( (int) $item->term_id, $taxonomy );
                }
            } elseif ( is_numeric( $item ) && '' !== $taxonomy && function_exists( 'get_term' ) ) {
                $name = self::term_name( (int) $item, $taxonomy );
            } elseif ( is_scalar( $item ) && ! is_numeric( $item ) ) {
                $name = (string) $item;
            }
            $name = trim( $name );
            if ( '' !== $name ) {
                $out[] = $name;
            }
        }
        return array_values( array_unique( $out ) );
    }

    private static function term_name( int $term_id, string $taxonomy ): string {
        if ( $term_id <= 0 || '' === $taxonomy || ! function_exists( 'get_term' ) ) {
            return '';
        }
        try {
            $term = get_term( $term_id, $taxonomy );
        } catch ( \Throwable $e ) {
            return '';
        }
        if ( is_object( $term ) && isset( $term->name ) && is_scalar( $term->name ) ) {
            return trim( (string) $term->name );
        }
        return '';
    }

    private static function display_difficulty( int $post_id, bool $allowed ): string {
        if ( ! $allowed ) {
            return '';
        }
        $raw = self::value( 'difficulty', $post_id );
        $names = self::term_names_from_value( $raw, self::taxonomy( 'exercise_difficulty' ) );
        if ( count( $names ) > 0 ) {
            return $names[0];
        }
        if ( is_scalar( $raw ) && ! is_numeric( $raw ) && '' !== trim( (string) $raw ) ) {
            return trim( (string) $raw );
        }
        return self::legacy_difficulty( $post_id );
    }

    /**
     * Whether at least one display field of the exercise is allowed for the
     * current visitor. Empty sections are hidden separately during rendering.
     */
    public static function can_view( int $post_id ): bool {
        if ( $post_id <= 0 || ! function_exists( 'get_post' ) ) {
            return false;
        }
        $post = get_post( $post_id );
        if ( ! $post || ! isset( $post->post_type ) || self::post_type() !== $post->post_type ) {
            return false;
        }
        if ( isset( $post->post_status ) && 'publish' !== $post->post_status ) {
            return false;
        }
        $lemma = Authorization::lemma_allowed( $post_id );
        if ( ! $lemma ) {
            return false;
        }
        foreach ( array( 'short_description', 'learning_objective', 'materials', 'safety_precautions', 'evaluation_criteria', 'instructions', 'exercise_steps', 'difficulty', 'estimated_duration', 'reference_images', 'exercise_type', 'medium', 'skill', 'subject' ) as $name ) {
            if ( isset( self::FIELDS[ $name ] ) && Authorization::allows( self::FIELDS[ $name ], $post_id, true, $lemma ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Build safe query arguments for exercise filtering.
     *
     * Supported args: term_id (art term relationship), and taxonomy filters
     * keyed by canonical name: exercise_type, difficulty, medium, skill,
     * subject. Generic taxonomy + term/slug is also accepted.
     */
    public static function query_args( int $term_id, array $args = array() ): array {
        $query = array(
            'post_type'      => self::post_type(),
            'post_status'    => 'publish',
            'numberposts'    => -1,
            'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
            'fields'         => 'ids',
        );
        if ( $term_id > 0 ) {
            $key = self::meta_key( 'related_terms' );
            $query['meta_query'] = array(
                'relation' => 'OR',
                array( 'key' => $key, 'value' => ':' . $term_id . ';', 'compare' => 'LIKE' ),
                array( 'key' => $key, 'value' => '\"' . $term_id . '\"', 'compare' => 'LIKE' ),
            );
        }
        $tax_query = array( 'relation' => 'AND' );
        $known = array(
            'exercise_type'       => 'exercise_type',
            'difficulty'          => 'exercise_difficulty',
            'exercise_difficulty' => 'exercise_difficulty',
            'medium'              => 'exercise_medium',
            'exercise_medium'     => 'exercise_medium',
            'skill'               => 'exercise_skill',
            'exercise_skill'      => 'exercise_skill',
            'subject'             => 'subject',
        );
        foreach ( $known as $arg_key => $canonical ) {
            if ( ! array_key_exists( $arg_key, $args ) ) {
                continue;
            }
            $value = $args[ $arg_key ];
            if ( is_array( $value ) ) {
                $values = array_values( array_filter( array_map( 'sanitize_exercise_scalar', $value ), static function ( $item ) {
                    return '' !== $item;
                } ) );
                if ( count( $values ) === 0 ) {
                    continue;
                }
                $value = count( $values ) === 1 ? $values[0] : $values;
            } else {
                $value = sanitize_exercise_scalar( $value );
                if ( '' === $value ) {
                    continue;
                }
            }
            $field = is_numeric( $value ) || ( is_array( $value ) && count( array_filter( $value, 'is_numeric' ) ) === count( $value ) ) ? 'term_id' : 'slug';
            if ( 'term_id' === $field ) {
                $value = is_array( $value ) ? array_map( 'intval', $value ) : (int) $value;
            }
            $tax_query[] = array(
                'taxonomy' => self::taxonomy( $canonical ),
                'field'    => $field,
                'terms'    => $value,
            );
        }
        if ( isset( $args['taxonomy'] ) && is_scalar( $args['taxonomy'] ) ) {
            $taxonomy = preg_replace( '/[^a-z0-9_-]/', '', strtolower( trim( (string) $args['taxonomy'] ) ) );
            $term = isset( $args['term'] ) ? $args['term'] : ( isset( $args['slug'] ) ? $args['slug'] : '' );
            if ( '' !== $taxonomy && is_scalar( $term ) && '' !== trim( (string) $term ) ) {
                $term = trim( (string) $term );
                $field = function_exists( 'get_term_by' ) && function_exists( 'taxonomy_exists' ) && taxonomy_exists( $taxonomy ) && get_term_by( 'slug', $term, $taxonomy ) ? 'slug' : ( is_numeric( $term ) ? 'term_id' : 'slug' );
                $tax_query[] = array(
                    'taxonomy' => $taxonomy,
                    'field'    => $field,
                    'terms'    => is_numeric( $term ) && 'term_id' === $field ? (int) $term : $term,
                );
            }
        }
        if ( count( $tax_query ) > 1 ) {
            $query['tax_query'] = $tax_query;
        }
        if ( function_exists( 'apply_filters' ) ) {
            $query = apply_filters( 'lexicon_exercises_query_args', $query, $args, $term_id );
        }
        return is_array( $query ) ? $query : array();
    }

    private static function query_ids( array $query_args ): array {
        $ids = function_exists( 'get_posts' ) ? get_posts( $query_args ) : array();
        if ( ! is_array( $ids ) ) {
            return array();
        }
        $out = array();
        foreach ( $ids as $id ) {
            $id = (int) $id;
            if ( $id > 0 ) {
                $out[] = $id;
            }
        }
        return $out;
    }

    /**
     * Published exercises matching taxonomy or relationship filters, with access checks.
     */
    public static function query( array $args = array() ): array {
        $term_id = isset( $args['term_id'] ) && is_numeric( $args['term_id'] ) ? (int) $args['term_id'] : 0;
        $query_args = self::query_args( $term_id, $args );
        $out = array();
        foreach ( self::query_ids( $query_args ) as $id ) {
            if ( self::can_view( $id ) ) {
                $out[] = self::summary( $id );
            }
        }
        if ( function_exists( 'apply_filters' ) ) {
            $out = apply_filters( 'lexicon_exercises_query', $out, $args );
        }
        return is_array( $out ) ? array_values( $out ) : array();
    }

    /**
     * Published exercises related to one art term, filtered by access.
     */
    public static function for_term( int $term_id, array $args = array() ): array {
        if ( $term_id <= 0 || ! function_exists( 'get_posts' ) ) {
            return array();
        }
        $args['term_id'] = $term_id;
        $out = array();
        foreach ( self::query_ids( self::query_args( $term_id, $args ) ) as $id ) {
            if ( $id > 0 && self::can_view( $id ) ) {
                $out[] = self::summary( $id );
            }
        }
        if ( function_exists( 'apply_filters' ) ) {
            $out = apply_filters( 'lexicon_exercises_for_term', $out, $term_id );
        }
        return is_array( $out ) ? array_values( $out ) : array();
    }

    /**
     * Exercise summaries for Learning Paths and other read consumers.
     * Returns an array keyed by art term ID.
     */
    public static function for_terms( array $term_ids ): array {
        $out = array();
        foreach ( array_unique( array_map( 'intval', $term_ids ) ) as $term_id ) {
            if ( $term_id <= 0 ) {
                continue;
            }
            $items = self::for_term( $term_id );
            if ( $items ) {
                $out[ $term_id ] = $items;
            }
        }
        return $out;
    }

    /**
     * Lightweight summary used by the Practice library and Learning Paths.
     */
    public static function summary( int $post_id ): array {
        $lemma = Authorization::lemma_allowed( $post_id );
        $allowed = static function ( string $name ) use ( $post_id, $lemma ): bool {
            return isset( self::FIELDS[ $name ] ) && Authorization::allows( self::FIELDS[ $name ], $post_id, true, $lemma );
        };
        $title = function_exists( 'get_the_title' ) ? trim( wp_strip_all_tags( (string) get_the_title( $post_id ) ) ) : '';
        $description = $allowed( 'short_description' ) && is_string( self::value( 'short_description', $post_id ) )
            ? trim( wp_strip_all_tags( (string) self::value( 'short_description', $post_id ) ) ) : '';
        $duration = $allowed( 'estimated_duration' ) && is_scalar( self::value( 'estimated_duration', $post_id ) )
            ? trim( (string) self::value( 'estimated_duration', $post_id ) ) : '';
        $difficulty = self::display_difficulty( $post_id, $allowed( 'difficulty' ) );
        $taxonomies = array();
        foreach ( array( 'exercise_type', 'medium', 'skill', 'subject' ) as $name ) {
            if ( $allowed( $name ) ) {
                $taxonomies[ $name ] = self::term_names( $name, $post_id );
            }
        }
        $thumbnail = self::thumbnail_url( $post_id, $allowed( 'reference_images' ) );
        return array(
            'id'                 => $post_id,
            'title'              => $title,
            'url'                => function_exists( 'get_permalink' ) ? (string) get_permalink( $post_id ) : '',
            'thumbnail'          => $thumbnail,
            'short_description'  => $description,
            'estimated_duration' => $duration,
            'difficulty'         => $difficulty,
            'taxonomies'         => $taxonomies,
        );
    }

    /** Featured image URL, with the first allowed reference image as fallback. */
    private static function thumbnail_url( int $post_id, bool $reference_allowed ): string {
        if ( function_exists( 'get_the_post_thumbnail_url' ) ) {
            $thumb = get_the_post_thumbnail_url( $post_id, 'medium' );
            if ( is_string( $thumb ) && '' !== trim( $thumb ) ) {
                return trim( $thumb );
            }
        }
        if ( ! $reference_allowed ) {
            return '';
        }
        $images = self::value( 'reference_images', $post_id );
        if ( ! is_array( $images ) ) {
            return '';
        }
        foreach ( $images as $image ) {
            if ( is_array( $image ) && isset( $image['url'] ) && is_scalar( $image['url'] ) && '' !== trim( (string) $image['url'] ) ) {
                return trim( (string) $image['url'] );
            }
            if ( is_numeric( $image ) && function_exists( 'wp_get_attachment_url' ) ) {
                $url = wp_get_attachment_url( (int) $image );
                if ( is_string( $url ) && '' !== trim( $url ) ) {
                    return trim( $url );
                }
            }
            if ( is_string( $image ) && '' !== trim( $image ) ) {
                return trim( $image );
            }
        }
        return '';
    }

    private static function safe_url( $url ): string {
        if ( ! is_string( $url ) ) {
            return '';
        }
        $url = trim( $url );
        if ( '' === $url ) {
            return '';
        }
        if ( function_exists( 'esc_url_raw' ) ) {
            $url = (string) esc_url_raw( $url, array( 'http', 'https' ) );
        }
        return preg_match( '#^https?://#i', $url ) ? $url : '';
    }

    private static function image_from_value( $value ): array {
        $url = '';
        $alt = '';
        if ( is_array( $value ) ) {
            if ( isset( $value['sizes']['large']['url'] ) && is_string( $value['sizes']['large']['url'] ) ) {
                $url = $value['sizes']['large']['url'];
            } elseif ( isset( $value['url'] ) && is_string( $value['url'] ) ) {
                $url = $value['url'];
            }
            if ( isset( $value['alt'] ) && is_scalar( $value['alt'] ) ) {
                $alt = trim( wp_strip_all_tags( (string) $value['alt'] ) );
            }
        } elseif ( is_numeric( $value ) && (int) $value > 0 ) {
            $id = (int) $value;
            if ( function_exists( 'wp_get_attachment_image_url' ) ) {
                $url = (string) wp_get_attachment_image_url( $id, 'large' );
            }
            if ( '' === $url && function_exists( 'wp_get_attachment_url' ) ) {
                $url = (string) wp_get_attachment_url( $id );
            }
            if ( '' !== $url && function_exists( 'get_post_meta' ) ) {
                $alt = trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );
            }
        } elseif ( is_string( $value ) ) {
            $url = $value;
        }
        return array( 'url' => self::safe_url( $url ), 'alt' => $alt );
    }

    private static function video_from_value( $value ): string {
        if ( is_array( $value ) ) {
            $value = isset( $value['url'] ) ? $value['url'] : '';
        }
        if ( ! is_string( $value ) ) {
            return '';
        }
        $value = trim( $value );
        if ( '' === $value ) {
            return '';
        }
        if ( false !== stripos( $value, '<iframe' ) && preg_match( '/src=["\']([^"\']+)["\']/i', $value, $match ) ) {
            $value = html_entity_decode( $match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        }
        return self::safe_url( $value );
    }

    private static function step_field_allowed( string $name, int $post_id, bool $lemma ): bool {
        return Authorization::allows( 'exercise.exercise_steps/' . $name, $post_id, true, $lemma );
    }

    /**
     * Ordered guided exercise steps. Step numbers are generated from row
     * order. Stored legacy instructions render as one fallback step until the
     * editor replaces them with the exercise_steps repeater.
     */
    public static function steps( int $post_id ): array {
        if ( $post_id <= 0 ) {
            return array();
        }
        $lemma = Authorization::lemma_allowed( $post_id );
        if ( ! Authorization::allows( 'exercise.exercise_steps', $post_id, true, $lemma ) ) {
            return array();
        }
        $rows = self::value( 'exercise_steps', $post_id );
        $steps = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $title = self::step_field_allowed( 'step_title', $post_id, $lemma ) && isset( $row['step_title'] ) && is_scalar( $row['step_title'] )
                ? trim( wp_strip_all_tags( (string) $row['step_title'] ) ) : '';
            $instructions = '';
            if ( self::step_field_allowed( 'step_instructions', $post_id, $lemma ) && isset( $row['step_instructions'] ) && is_string( $row['step_instructions'] ) ) {
                $instructions = function_exists( 'wp_kses_post' ) ? wp_kses_post( $row['step_instructions'] ) : $row['step_instructions'];
                if ( '' === trim( wp_strip_all_tags( $instructions ) ) ) {
                    $instructions = '';
                }
            }
            $image = self::step_field_allowed( 'step_image', $post_id, $lemma )
                ? self::image_from_value( isset( $row['step_image'] ) ? $row['step_image'] : null ) : array( 'url' => '', 'alt' => '' );
            $video = self::step_field_allowed( 'step_video', $post_id, $lemma )
                ? self::video_from_value( isset( $row['step_video'] ) ? $row['step_video'] : null ) : '';
            if ( self::step_field_allowed( 'step_video_file', $post_id, $lemma ) && ! empty( $row['step_video_file'] ) ) {
                $file = $row['step_video_file'];
                if ( is_numeric( $file ) && function_exists( 'wp_get_attachment_url' ) ) {
                    $file = wp_get_attachment_url( (int) $file );
                }
                $uploaded = self::video_from_value( $file );
                if ( self::video_is_direct( $uploaded ) ) { $video = $uploaded; }
            }
            $duration = '';
            if ( self::step_field_allowed( 'step_duration', $post_id, $lemma ) && isset( $row['step_duration'] ) && is_scalar( $row['step_duration'] ) ) {
                $duration = trim( (string) $row['step_duration'] );
            }
            $checkpoint = self::step_field_allowed( 'step_checkpoint', $post_id, $lemma ) && isset( $row['step_checkpoint'] ) && is_scalar( $row['step_checkpoint'] )
                ? trim( wp_strip_all_tags( (string) $row['step_checkpoint'] ) ) : '';
            if ( '' === $title && '' === $instructions && '' === $image['url'] && '' === $video && '' === $checkpoint ) {
                continue;
            }
            $steps[] = array(
                'title'        => $title,
                'instructions' => $instructions,
                'image'        => $image['url'],
                'image_alt'    => $image['alt'],
                'video'        => $video,
                'duration'     => $duration,
                'checkpoint'   => $checkpoint,
            );
        }
        if ( count( $steps ) === 0 ) {
            $instructions = '';
            if ( Authorization::allows( 'exercise.instructions', $post_id, true, $lemma ) ) {
                $legacy = self::value( 'instructions', $post_id );
                if ( is_string( $legacy ) && '' !== trim( wp_strip_all_tags( $legacy ) ) ) {
                    $instructions = function_exists( 'wp_kses_post' ) ? wp_kses_post( $legacy ) : $legacy;
                }
            }
            $image = array( 'url' => '', 'alt' => '' );
            if ( Authorization::allows( 'exercise.reference_images', $post_id, true, $lemma ) ) {
                $images = self::value( 'reference_images', $post_id );
                if ( is_array( $images ) ) {
                    foreach ( $images as $candidate ) {
                        $resolved = self::image_from_value( $candidate );
                        if ( '' !== $resolved['url'] ) {
                            $image = $resolved;
                            break;
                        }
                    }
                }
            }
            if ( '' !== $instructions || '' !== $image['url'] ) {
                $steps[] = array(
                    'title'        => '',
                    'instructions' => $instructions,
                    'image'        => $image['url'],
                    'image_alt'    => $image['alt'],
                    'video'        => '',
                    'duration'     => '',
                    'checkpoint'   => '',
                );
            }
        }
        foreach ( $steps as $index => &$step ) {
            $step['number'] = $index + 1;
        }
        unset( $step );
        return array_values( $steps );
    }

    /**
     * Authorized data for the guided Practice workspace. Denied fields are
     * omitted server-side and are never delivered to the browser.
     */
    public static function workspace_data( int $post_id ): array {
        if ( $post_id <= 0 || ! self::can_view( $post_id ) ) {
            return array();
        }
        $lemma = Authorization::lemma_allowed( $post_id );
        $allowed = static function ( string $name ) use ( $post_id, $lemma ): bool {
            return isset( self::FIELDS[ $name ] ) && Authorization::allows( self::FIELDS[ $name ], $post_id, true, $lemma );
        };
        $plain = static function ( $value ): string {
            return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : '';
        };
        $data = array(
            'id'                 => $post_id,
            'title'              => function_exists( 'get_the_title' ) ? trim( wp_strip_all_tags( (string) get_the_title( $post_id ) ) ) : '',
            'url'                => function_exists( 'get_permalink' ) ? (string) get_permalink( $post_id ) : '',
            'short_description'  => $allowed( 'short_description' ) ? $plain( self::value( 'short_description', $post_id ) ) : '',
            'learning_objective' => $allowed( 'learning_objective' ) ? $plain( self::value( 'learning_objective', $post_id ) ) : '',
            'materials'          => $allowed( 'materials' ) ? $plain( self::value( 'materials', $post_id ) ) : '',
            'safety_precautions' => $allowed( 'safety_precautions' ) ? $plain( self::value( 'safety_precautions', $post_id ) ) : '',
            'evaluation_criteria' => $allowed( 'evaluation_criteria' ) ? $plain( self::value( 'evaluation_criteria', $post_id ) ) : '',
            'estimated_duration' => $allowed( 'estimated_duration' ) ? $plain( self::value( 'estimated_duration', $post_id ) ) : '',
            'difficulty'         => self::display_difficulty( $post_id, $allowed( 'difficulty' ) ),
            'steps'              => self::steps( $post_id ),
        );
        $data['progress'] = self::progress_state( $post_id, $data['steps'] );
        if ( $data['progress']['available'] ) {
            foreach ( $data['steps'] as $index => &$step ) {
                $step['progress_key'] = self::progress_key( $post_id, $index, $step );
            }
            unset( $step );
        }
        if ( function_exists( 'apply_filters' ) ) {
            $data = apply_filters( 'lexicon_exercises_workspace_data', $data, $post_id );
        }
        return is_array( $data ) ? $data : array();
    }

    /** Only the current authenticated user's explicit self-reported steps. */
    public static function progress_state( int $post_id, array $steps ): array {
        $user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
        $available = $user_id > 0 && class_exists( '\\LexiconCore\\Account\\Progress' ) && defined( '\LexiconCore\Account\Progress::ACTIVITY_STEP_COMPLETED' )
            && is_callable( array( '\LexiconCore\Account\Progress', 'events' ) );
        $completed = array();
        if ( $available ) {
            $keys = array();
            foreach ( \LexiconCore\Account\Progress::events( $user_id ) as $event ) {
                if ( 'activity_step_completed' === $event['type'] && $post_id === (int) $event['object_id'] ) {
                    $keys[ $event['event_key'] ] = true;
                }
            }
            foreach ( $steps as $index => $step ) {
                if ( isset( $keys[ self::progress_key( $post_id, $index, $step ) ] ) ) { $completed[] = $index + 1; }
            }
        }
        return array( 'available' => $available, 'completed' => $completed );
    }

    /** A changed or reordered step cannot inherit completion from different material. */
    private static function progress_key( int $post_id, int $index, array $step ): string {
        return 'activity:' . $post_id . ':' . ( $index + 1 ) . ':' . substr( hash( 'sha256', serialize( $step ) ), 0, 32 );
    }

    public static function rest_progress_permission( $request ) {
        if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) {
            return new \WP_Error( 'lx_workshop_login', 'Sign in to save progress.', array( 'status' => 401 ) );
        }
        if ( ! function_exists( 'wp_verify_nonce' ) || ! wp_verify_nonce( $request->get_header( 'x_wp_nonce' ), 'wp_rest' ) ) {
            return new \WP_Error( 'lx_workshop_nonce', 'The request could not be verified.', array( 'status' => 403 ) );
        }
        return true;
    }

    public static function rest_progress( $request ) {
        $permission = self::rest_progress_permission( $request );
        if ( true !== $permission ) { return $permission; }
        $id = (int) $request->get_param( 'id' );
        $step_number = (int) $request->get_param( 'step' );
        if ( ! self::can_view( $id ) || ! Authorization::lemma_allowed( $id ) ) {
            return new \WP_Error( 'lx_workshop_forbidden', 'Activity not available.', array( 'status' => 403 ) );
        }
        $steps = self::steps( $id );
        if ( $step_number < 1 || ! isset( $steps[ $step_number - 1 ] ) ) {
            return new \WP_Error( 'lx_workshop_step', 'Step not available.', array( 'status' => 400 ) );
        }
        $progress = self::progress_state( $id, $steps );
        if ( ! $progress['available'] || ! is_callable( array( '\LexiconCore\Account\Progress', 'record' ) ) ) {
            return new \WP_Error( 'lx_workshop_progress', 'Progress is not available.', array( 'status' => 501 ) );
        }
        $key = self::progress_key( $id, $step_number - 1, $steps[ $step_number - 1 ] );
        // Reject stale workspaces after an editor changes the sequence.
        if ( $key !== (string) $request->get_param( 'key' ) ) {
            return new \WP_Error( 'lx_workshop_changed', 'The activity has changed. Reload and try again.', array( 'status' => 409 ) );
        }
        $result = \LexiconCore\Account\Progress::record( (int) get_current_user_id(), array(
            'type' => 'activity_step_completed', 'object_id' => $id,
            'step_id' => $step_number, 'event_key' => $key,
        ) );
        if ( ! is_array( $result ) ) {
            return new \WP_Error( 'lx_workshop_save', 'Progress could not be saved.', array( 'status' => 500 ) );
        }
        $response = new \WP_REST_Response( self::progress_state( $id, $steps ), 200 );
        $response->header( 'Cache-Control', 'private, no-store' );
        return $response;
    }

    /** REST nonce for signed-in state, never cached. */
    private static function nonce_attribute(): string {
        return function_exists( 'is_user_logged_in' ) && is_user_logged_in() && function_exists( 'wp_create_nonce' )
            ? ' data-rest-nonce="' . esc_attr( wp_create_nonce( 'wp_rest' ) ) . '"' : '';
    }

    private static function rest_base_url(): string {
        if ( function_exists( 'rest_url' ) ) {
            return (string) rest_url( 'lexicon/v1/exercise/' );
        }
        return '/wp-json/lexicon/v1/exercise/';
    }

    public static function register_rest_routes(): void {
        if ( ! function_exists( 'register_rest_route' ) ) {
            return;
        }
        register_rest_route( 'lexicon/v1', '/exercise/(?P<id>\d+)/workspace', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( self::class, 'rest_workspace' ),
                'permission_callback' => '__return_true',
            ),
        ) );
        register_rest_route( 'lexicon/v1', '/exercise/(?P<id>\d+)/progress', array(
            'methods' => 'POST', 'callback' => array( self::class, 'rest_progress' ),
            'permission_callback' => array( self::class, 'rest_progress_permission' ),
            'args' => array(
                'step' => array( 'required' => true, 'type' => 'integer', 'minimum' => 1 ),
                'key' => array( 'required' => true, 'type' => 'string' ),
            ),
        ) );
    }

    /** REST callback for one guided exercise workspace; authorization is server-side. */
    public static function rest_workspace( $request ) {
        $id = is_object( $request ) && method_exists( $request, 'get_param' )
            ? (int) $request->get_param( 'id' )
            : ( isset( $request['id'] ) ? (int) $request['id'] : 0 );
        if ( function_exists( 'nocache_headers' ) && ! headers_sent() ) {
            nocache_headers();
        }
        if ( $id <= 0 ) {
            if ( class_exists( '\\WP_Error' ) ) {
                return new \WP_Error( 'lx_exercise_invalid', 'Exercise not found.', array( 'status' => 404 ) );
            }
            return array();
        }
        $data = self::workspace_data( $id );
        if ( ! $data ) {
            if ( class_exists( '\\WP_Error' ) ) {
                return new \WP_Error( 'lx_exercise_forbidden', 'This exercise is not available.', array( 'status' => 403 ) );
            }
            return array();
        }
        if ( class_exists( '\\WP_REST_Response' ) ) {
            $response = new \WP_REST_Response( $data, 200 );
            if ( method_exists( $response, 'header' ) ) {
                $response->header( 'Cache-Control', 'private, no-store, no-cache, must-revalidate' );
            }
            return $response;
        }
        return $data;
    }

    private static function step_kind( array $step ): string {
        $has_video = ! empty( $step['video'] );
        $has_image = ! empty( $step['image'] );
        $has_text = ! empty( $step['instructions'] );
        if ( $has_video && $has_image ) { return 'Video + image'; }
        if ( $has_video ) { return 'Video demonstration'; }
        if ( $has_image && $has_text ) { return 'Image + instructions'; }
        if ( $has_image ) { return 'Reference image'; }
        if ( $has_text ) { return 'Instructions'; }
        if ( ! empty( $step['checkpoint'] ) ) { return 'Checkpoint'; }
        return 'Step';
    }

    private static function video_is_direct( string $url ): bool {
        $path = function_exists( 'wp_parse_url' ) ? (string) wp_parse_url( $url, PHP_URL_PATH ) : (string) parse_url( $url, PHP_URL_PATH );
        return (bool) preg_match( '/\.(mp4|m4v|webm|ogv|ogg)$/i', $path );
    }

    /** Server-rendered guided workspace for single exercise pages and no-JS fallback. */
    public static function render_workspace( int $post_id ): string {
        $data = self::workspace_data( $post_id );
        if ( ! $data ) {
            return '';
        }
        self::enqueue_assets();
        $steps = isset( $data['steps'] ) && is_array( $data['steps'] ) ? $data['steps'] : array();
        $first = isset( $steps[0] ) ? $steps[0] : array();
        $total = count( $steps );
        $number = $total > 0 ? 1 : 0;
        $title = isset( $first['title'] ) && '' !== $first['title'] ? $first['title'] : ( $total > 0 ? 'Step 1' : 'No steps available' );
        $json = function_exists( 'wp_json_encode' ) ? wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) : json_encode( $data );
        $learn_url = class_exists( '\\LexiconAtlas\\Workspace' ) && method_exists( '\\LexiconAtlas\\Workspace', 'page_url' ) ? \LexiconAtlas\Workspace::page_url( 'learn' ) : '';
        $html = '<div class="lx-practice-embedded" data-lx-practice-app data-seeded="1" data-endpoint="' . esc_url( self::rest_base_url() ) . '" data-learn-url="' . esc_url( $learn_url ) . '"' . self::nonce_attribute() . '>';
        $html .= '<script type="application/json" class="lx-practice-seed">' . $json . '</script>';
        $html .= '<div class="lx-practice-workspace" data-lx-practice-workspace>';
        $html .= '<div class="lx-practice-shell" data-lx-resizable="practice">';
        $html .= '<aside class="lx-practice-left lx-panel" aria-label="Activity steps">';
        $html .= '<a class="lx-practice-back" href="' . esc_url( $data['url'] ) . '">Activity overview</a>';
        $html .= '<h1 class="lx-practice-title">' . esc_html( $data['title'] ) . '</h1>';
        $meta = array();
        if ( ! empty( $data['estimated_duration'] ) ) { $meta[] = esc_html( $data['estimated_duration'] ); }
        if ( $total > 0 ) { $meta[] = esc_html( $total . ' ' . ( 1 === $total ? 'step' : 'steps' ) ); }
        if ( $meta ) { $html .= '<p class="lx-practice-meta">' . implode( ' · ', $meta ) . '</p>'; }
        $html .= '<ol class="lx-practice-steps">';
        foreach ( $steps as $index => $step ) {
            $label = '' !== $step['title'] ? $step['title'] : 'Step ' . ( $index + 1 );
            $html .= '<li><button type="button" class="lx-practice-step' . ( 0 === $index ? ' is-active' : '' ) . '" data-step-index="' . (int) $index . '"' . ( 0 === $index ? ' aria-current="step"' : '' ) . '>'
                . '<span class="lx-step-number">' . esc_html( sprintf( '%02d', $index + 1 ) ) . '</span>'
                . '<span class="lx-step-copy"><span class="lx-step-title">' . esc_html( $label ) . '</span><span class="lx-step-kind">' . esc_html( self::step_kind( $step ) ) . '</span></span></button></li>';
        }
        $html .= '</ol><div class="lx-panel-foot"><span class="lx-step-count">' . esc_html( $total > 0 ? 'Step 01 / ' . sprintf( '%02d', $total ) : 'No steps' ) . '</span></div></aside>';
        $html .= '<div class="lx-splitter" role="separator" aria-orientation="vertical" aria-label="Resize step sequence" tabindex="0" data-resize="left"></div>';
        $html .= '<main class="lx-practice-center lx-panel">';
        $html .= '<div class="lx-step-topline"><span>' . esc_html( $total > 0 ? 'Step ' . sprintf( '%02d', $number ) . ' / ' . sprintf( '%02d', $total ) : 'Guided activity' ) . '</span></div>';
        $html .= '<h2 class="lx-step-heading">' . esc_html( $title ) . '</h2>';
        $html .= '<div class="lx-step-media">';
        if ( ! empty( $first['video'] ) ) {
            if ( self::video_is_direct( $first['video'] ) ) {
                $html .= '<video class="lx-step-video" controls preload="metadata" src="' . esc_url( $first['video'] ) . '"></video>';
            } else {
                $html .= '<a class="lx-step-video-link" href="' . esc_url( $first['video'] ) . '" target="_blank" rel="noopener">Watch video demonstration ↗</a>';
            }
        }
        if ( ! empty( $first['image'] ) ) {
            $html .= '<figure class="lx-step-figure"><img class="lx-step-image" src="' . esc_url( $first['image'] ) . '" alt="' . esc_attr( isset( $first['image_alt'] ) ? $first['image_alt'] : '' ) . '" loading="eager"></figure>';
        }
        if ( empty( $first['video'] ) && empty( $first['image'] ) ) {
            $body = ! empty( $first['instructions'] ) ? $first['instructions'] : '<p>Follow the instructions for this step.</p>';
            $html .= '<div class="lx-step-text">' . $body . '</div>';
        }
        $html .= '</div>';
        if ( ! empty( $first['image'] ) || ! empty( $first['video'] ) ) {
            $html .= '<div class="lx-step-caption"><span>' . esc_html( self::step_kind( $first ) ) . '</span> · ' . esc_html( $data['title'] ) . '</div>';
        }
        $html .= '</main>';
        $html .= '<div class="lx-splitter" role="separator" aria-orientation="vertical" aria-label="Resize instructions" tabindex="0" data-resize="right"></div>';
        $html .= '<aside class="lx-practice-right lx-panel" aria-label="Step instructions and checkpoint">';
        foreach ( array( 'learning_objective' => 'Learning Objective', 'safety_precautions' => 'Safety Precautions' ) as $field => $label ) {
            if ( ! empty( $data[ $field ] ) ) {
                $html .= '<section class="lx-practice-section"><h2>' . esc_html( $label ) . '</h2><p class="lx-practice-materials">' . nl2br( esc_html( $data[ $field ] ) ) . '</p></section>';
            }
        }
        if ( ! empty( $first['instructions'] ) ) {
            $html .= '<section class="lx-practice-section"><h2>Instructions</h2><div class="lx-step-instructions">' . $first['instructions'] . '</div></section>';
        }
        if ( ! empty( $data['materials'] ) ) {
            $html .= '<section class="lx-practice-section"><h2>Materials</h2><p class="lx-practice-materials">' . nl2br( esc_html( $data['materials'] ) ) . '</p></section>';
        }
        if ( ! empty( $data['evaluation_criteria'] ) ) {
            $html .= '<section class="lx-practice-section"><h2>Evaluation Criteria</h2><p class="lx-practice-materials">' . nl2br( esc_html( $data['evaluation_criteria'] ) ) . '</p></section>';
        }
        if ( ! empty( $first['checkpoint'] ) ) {
            $html .= '<section class="lx-checkpoint"><h2>Before moving on</h2><p>' . nl2br( esc_html( $first['checkpoint'] ) ) . '</p></section>';
        }
        $html .= '</aside></div>';
        $html .= '<footer class="lx-navbar lx-practice-nav">';
        $html .= '<button type="button" class="lx-practice-prev" disabled><span aria-hidden="true">‹</span> Previous</button>';
        $html .= '<div class="lx-practice-nav-title"><span class="lx-practice-nav-count">' . esc_html( $total > 0 ? sprintf( '%02d', $number ) . ' / ' . sprintf( '%02d', $total ) : '' ) . '</span> · <span class="lx-practice-nav-current">' . esc_html( $title ) . '</span></div>';
        $html .= '<button type="button" class="lx-practice-next"' . ( $number >= $total ? ' disabled' : '' ) . '>Next <span aria-hidden="true">›</span></button>';
        $html .= '</footer></div></div>';
        return $html;
    }

    /**
     * Mapped taxonomies used by the Practice library filters.
     */
    public static function practice_taxonomies(): array {
        return array(
            'subject'       => array( 'canonical' => 'subject', 'label' => 'Subject' ),
            'exercise_type' => array( 'canonical' => 'exercise_type', 'label' => 'Activity Type' ),
            'difficulty'    => array( 'canonical' => 'exercise_difficulty', 'label' => 'Difficulty' ),
            'medium'        => array( 'canonical' => 'exercise_medium', 'label' => 'Medium' ),
            'skill'         => array( 'canonical' => 'exercise_skill', 'label' => 'Skill' ),
        );
    }

    /**
     * Terms discovered dynamically from the mapped taxonomies. No term values
     * are hardcoded and no taxonomy is registered by the plugin.
     */
    public static function practice_terms(): array {
        $out = array();
        if ( ! function_exists( 'get_terms' ) ) {
            return $out;
        }
        foreach ( self::practice_taxonomies() as $key => $definition ) {
            $taxonomy = self::taxonomy( $definition['canonical'] );
            if ( function_exists( 'taxonomy_exists' ) && ! taxonomy_exists( $taxonomy ) ) {
                continue;
            }
            try {
                $terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true, 'orderby' => 'name', 'order' => 'ASC' ) );
            } catch ( \Throwable $e ) {
                $terms = array();
            }
            if ( function_exists( 'is_wp_error' ) && is_wp_error( $terms ) ) {
                continue;
            }
            if ( ! is_array( $terms ) ) {
                continue;
            }
            foreach ( $terms as $term ) {
                if ( ! is_object( $term ) || ! isset( $term->term_id, $term->name ) ) {
                    continue;
                }
                $name = trim( (string) $term->name );
                if ( '' === $name ) {
                    continue;
                }
                $slug = isset( $term->slug ) && is_scalar( $term->slug ) ? trim( (string) $term->slug ) : '';
                $out[ $key ][] = array( 'id' => (int) $term->term_id, 'name' => $name, 'slug' => $slug );
            }
        }
        return $out;
    }

    /**
     * Sanitized Practice library filters from the URL or shortcode attributes.
     */
    public static function practice_request( array $attributes = array() ): array {
        $request = array( 'search' => '', 'filters' => array() );
        foreach ( self::practice_taxonomies() as $key => $definition ) {
            $value = '';
            $param = 'lx_practice_' . $key;
            if ( isset( $_GET[ $param ] ) && is_scalar( $_GET[ $param ] ) ) {
                $value = sanitize_exercise_scalar( $_GET[ $param ] );
            } elseif ( isset( $attributes[ $key ] ) && is_scalar( $attributes[ $key ] ) ) {
                $value = sanitize_exercise_scalar( $attributes[ $key ] );
            }
            if ( '' !== $value ) {
                $request['filters'][ $key ] = $value;
            }
        }
        if ( isset( $_GET['lx_practice_search'] ) && is_scalar( $_GET['lx_practice_search'] ) ) {
            $request['search'] = sanitize_exercise_scalar( $_GET['lx_practice_search'] );
        } elseif ( isset( $attributes['search'] ) && is_scalar( $attributes['search'] ) ) {
            $request['search'] = sanitize_exercise_scalar( $attributes['search'] );
        }
        return $request;
    }

    /**
     * Accessible published exercises for the Practice library. Search matches
     * only summary fields that the visitor may read.
     */
    public static function practice( array $attributes = array() ): array {
        $request = self::practice_request( $attributes );
        $items = self::query( $request['filters'] );
        if ( '' !== $request['search'] ) {
            $needle = strtolower( $request['search'] );
            $items = array_values( array_filter( $items, static function ( $item ) use ( $needle ) {
                if ( ! is_array( $item ) ) {
                    return false;
                }
                $haystack = strtolower( ( isset( $item['title'] ) ? $item['title'] : '' ) . ' ' . ( isset( $item['short_description'] ) ? $item['short_description'] : '' ) );
                return false !== strpos( $haystack, $needle );
            } ) );
        }
        return array( 'request' => $request, 'terms' => self::practice_terms(), 'items' => array_values( $items ) );
    }

    /**
     * Do not expose personalized exercise pages to shared page caches.
     */
    public static function protect_page_cache(): void {
        if ( ! Authorization::active() && ! function_exists( 'pmpro_has_membership_access' ) && ! ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() ) ) {
            return;
        }
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }
        if ( function_exists( 'do_action' ) ) {
            do_action( 'litespeed_control_set_nocache', 'Lexicon exercises' );
        }
        if ( function_exists( 'nocache_headers' ) && ! headers_sent() ) {
            nocache_headers();
        }
    }

    private static function rest_field_id( string $key ): string {
        $key = ltrim( $key, '_' );
        $map = array(
            'short_description'              => 'exercise.short_description',
            'field_exercise_short_description' => 'exercise.short_description',
            'learning_objective'             => 'exercise.learning_objective',
            'field_exercise_learning_objective' => 'exercise.learning_objective',
            'materials'                      => 'exercise.materials',
            'field_exercise_materials'       => 'exercise.materials',
            'safety_precautions' => 'exercise.safety_precautions',
            'field_exercise_safety_precautions' => 'exercise.safety_precautions',
            'evaluation_criteria' => 'exercise.evaluation_criteria',
            'field_exercise_evaluation_criteria' => 'exercise.evaluation_criteria',
            'step_video_file' => 'exercise.exercise_steps/step_video_file',
            'field_exercise_step_video_file' => 'exercise.exercise_steps/step_video_file',
            'instructions'                   => 'exercise.instructions',
            'field_exercise_instructions'    => 'exercise.instructions',
            'reference_images'               => 'exercise.reference_images',
            'field_exercise_reference_images' => 'exercise.reference_images',
            'exercise_steps'                 => 'exercise.exercise_steps',
            'field_exercise_steps'           => 'exercise.exercise_steps',
            'step_title'                     => 'exercise.exercise_steps/step_title',
            'field_exercise_step_title' => 'exercise.exercise_steps/step_title',
            'step_instructions'              => 'exercise.exercise_steps/step_instructions',
            'field_exercise_step_instructions' => 'exercise.exercise_steps/step_instructions',
            'step_image'                     => 'exercise.exercise_steps/step_image',
            'field_exercise_step_image' => 'exercise.exercise_steps/step_image',
            'step_video'                     => 'exercise.exercise_steps/step_video',
            'field_exercise_step_video' => 'exercise.exercise_steps/step_video',
            'step_duration'                  => 'exercise.exercise_steps/step_duration',
            'field_exercise_step_duration' => 'exercise.exercise_steps/step_duration',
            'step_checkpoint'                => 'exercise.exercise_steps/step_checkpoint',
            'field_exercise_step_checkpoint' => 'exercise.exercise_steps/step_checkpoint',
            'estimated_duration'             => 'exercise.estimated_duration',
            'field_exercise_estimated_duration' => 'exercise.estimated_duration',
            'difficulty'                     => 'exercise.difficulty',
            'difficulty_term'                => 'exercise.difficulty',
            'field_exercise_difficulty'      => 'exercise.difficulty',
            'exercise_type'                  => 'exercise.exercise_type',
            'field_exercise_type'            => 'exercise.exercise_type',
            'medium'                         => 'exercise.medium',
            'exercise_medium'                => 'exercise.medium',
            'field_exercise_medium'          => 'exercise.medium',
            'skill'                          => 'exercise.skill',
            'exercise_skill'                 => 'exercise.skill',
            'field_exercise_skill'           => 'exercise.skill',
            'subject'                        => 'exercise.subject',
            'field_exercise_subject'         => 'exercise.subject',
            'related_terms'                  => 'exercise.related_terms',
            'field_exercise_related_terms'   => 'exercise.related_terms',
        );
        return isset( $map[ $key ] ) ? $map[ $key ] : '';
    }

    /**
     * Remove denied fields from exercise REST responses. A visitor who cannot
     * view any exercise field receives only the minimal baseline object.
     * Authenticated editorial REST requests may read the fields WordPress
     * and ACF expose for editing, independent of consumer membership policies.
     */
    public static function rest_prepare( $response, $post = null, $request = null ) {
        if ( ! is_object( $post ) || ! isset( $post->post_type ) || ! self::is_post_type( $post->post_type, 'lexicon_exercise' ) ) {
            return $response;
        }
        $id = isset( $post->ID ) ? (int) $post->ID : 0;
        if ( $id <= 0 ) {
            return $response;
        }
        // WordPress authorizes edit context per post. Never infer editorial
        // access from a logged-in user, an admin screen, or context alone.
        if ( is_object( $request ) && method_exists( $request, 'get_param' )
            && 'edit' === $request->get_param( 'context' )
            && function_exists( 'is_user_logged_in' ) && is_user_logged_in()
            && function_exists( 'current_user_can' ) && current_user_can( 'edit_post', $id ) ) {
            if ( is_object( $response ) && method_exists( $response, 'header' ) ) {
                $response->header( 'Cache-Control', 'private, no-store' );
            }
            return $response;
        }
        $data = is_object( $response ) && method_exists( $response, 'get_data' ) ? $response->get_data() : array();
        if ( ! is_array( $data ) ) {
            $data = array();
        }
        if ( ! self::can_view( $id ) ) {
            $baseline = array(
                'id'   => $id,
                'slug' => isset( $post->post_name ) ? (string) $post->post_name : '',
                'link' => function_exists( 'get_permalink' ) ? (string) get_permalink( $id ) : '',
            );
            if ( isset( $data['title'] ) ) {
                $baseline['title'] = $data['title'];
            }
            return self::rest_response( $baseline, $response );
        }
        $lemma = Authorization::lemma_allowed( $id );
        $filter = static function ( array $group ) use ( $id, $lemma ): array {
            foreach ( $group as $key => $value ) {
                $field_id = self::rest_field_id( (string) $key );
                if ( '' !== $field_id && ! Authorization::allows( $field_id, $id, true, $lemma ) ) {
                    unset( $group[ $key ] );
                    continue;
                }
                if ( 'exercise.exercise_steps' === $field_id && is_array( $value ) ) {
                    foreach ( $value as $index => $row ) {
                        if ( ! is_array( $row ) ) { continue; }
                        foreach ( $row as $subkey => $subvalue ) {
                            $sub_id = self::rest_field_id( (string) $subkey );
                            if ( '' !== $sub_id && ! Authorization::allows( $sub_id, $id, true, $lemma ) ) {
                                unset( $group[ $key ][ $index ][ $subkey ] );
                            }
                        }
                    }
                }
            }
            return $group;
        };
        foreach ( $data as $key => $value ) {
            if ( 'acf' === $key && is_array( $value ) ) {
                $data[ $key ] = $filter( $value );
                continue;
            }
            $filtered = $filter( array( $key => $value ) );
            if ( ! array_key_exists( $key, $filtered ) ) { unset( $data[ $key ] ); }
            else { $data[ $key ] = $filtered[ $key ]; }
        }
        if ( is_object( $response ) && method_exists( $response, 'set_data' ) ) {
            $response->set_data( $data );
            return $response;
        }
        return $data;
    }

    private static function rest_response( array $data, $response ) {
        if ( class_exists( '\\WP_REST_Response' ) ) {
            $status = is_object( $response ) && method_exists( $response, 'get_status' ) ? $response->get_status() : 200;
            $fresh = new \WP_REST_Response( $data, $status );
            if ( is_object( $response ) && isset( $response->headers ) && is_array( $response->headers ) ) {
                $fresh->headers = $response->headers;
            }
            return $fresh;
        }
        if ( is_object( $response ) && method_exists( $response, 'set_data' ) ) {
            $response->set_data( $data );
            return $response;
        }
        return $data;
    }

    /**
     * Render the dedicated Practice library shortcode.
     */
    public static function render_practice( array $attributes = array() ): string {
        self::protect_page_cache();
        $library = self::practice( $attributes );
        $request = $library['request'];
        $terms = $library['terms'];
        $items = $library['items'];
        self::enqueue_assets();
        $page_url = function_exists( 'get_permalink' ) && function_exists( 'get_queried_object_id' ) && get_queried_object_id()
            ? (string) get_permalink( get_queried_object_id() ) : '';
        $header = class_exists( '\\LexiconAtlas\\Workspace' ) && method_exists( '\\LexiconAtlas\\Workspace', 'header' )
            ? \LexiconAtlas\Workspace::header( 'practice' ) : '';
        $learn_url = class_exists( '\\LexiconAtlas\\Workspace' ) && method_exists( '\\LexiconAtlas\\Workspace', 'page_url' ) ? \LexiconAtlas\Workspace::page_url( 'learn' ) : '';

        $html = $header . '<section class="lx-scope lx-exercises lx-practice lx-practice-app" aria-label="' . esc_attr( 'Workshop' ) . '" data-lx-practice-app data-endpoint="' . esc_url( self::rest_base_url() ) . '" data-page-url="' . esc_url( $page_url ) . '" data-learn-url="' . esc_url( $learn_url ) . '"' . self::nonce_attribute() . '>'
            . '<div class="lx-practice-library" data-lx-practice-library>'
            . '<h1 class="lx-practice-heading">' . esc_html( 'Workshop' ) . '</h1>'
            . '<form class="lx-practice-form" method="get">';
        $html .= '<div class="lx-practice-field"><label for="lx-practice-search">' . esc_html( 'Search' ) . '</label>'
            . '<input type="search" id="lx-practice-search" name="lx_practice_search" value="' . esc_attr( $request['search'] ) . '" placeholder="' . esc_attr( 'Search activities' ) . '"></div>';
        foreach ( self::practice_taxonomies() as $key => $definition ) {
            if ( empty( $terms[ $key ] ) ) {
                continue;
            }
            $selected = isset( $request['filters'][ $key ] ) ? $request['filters'][ $key ] : '';
            $id = 'lx-practice-' . $key;
            $html .= '<div class="lx-practice-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $definition['label'] ) . '</label>'
                . '<select id="' . esc_attr( $id ) . '" name="lx_practice_' . esc_attr( $key ) . '">'
                . '<option value="">' . esc_html( 'All ' . $definition['label'] ) . '</option>';
            foreach ( $terms[ $key ] as $term ) {
                $value = '' !== $term['slug'] ? $term['slug'] : (string) $term['id'];
                $is_selected = (string) $selected === (string) $value || (string) $selected === (string) $term['id'];
                $html .= '<option value="' . esc_attr( $value ) . '"' . ( $is_selected ? ' selected' : '' ) . '>' . esc_html( $term['name'] ) . '</option>';
            }
            $html .= '</select></div>';
        }
        $html .= '<button type="submit" class="lx-practice-submit">' . esc_html( 'Search' ) . '</button></form>';

        if ( count( $items ) === 0 ) {
            $html .= '<p class="lx-practice-empty">' . esc_html( 'No matching activities.' ) . '</p>';
        } else {
            $html .= '<div class="lx-grid lx-grid--3 lx-practice-grid">';
            foreach ( $items as $item ) {
                if ( ! is_array( $item ) || empty( $item['title'] ) ) {
                    continue;
                }
                $html .= '<article class="lx-practice-card" data-exercise-id="' . (int) $item['id'] . '">';
                if ( ! empty( $item['thumbnail'] ) ) {
                    $html .= '<img class="lx-practice-thumbnail" src="' . esc_url( $item['thumbnail'] ) . '" alt="" loading="lazy" decoding="async">';
                }
                $html .= '<div class="lx-practice-body">';
                $url = ! empty( $item['url'] ) ? (string) $item['url'] : '';
                if ( '' !== $url ) {
                    $html .= '<h2 class="lx-practice-title"><a href="' . esc_url( $url ) . '" data-open-exercise="' . (int) $item['id'] . '">' . esc_html( $item['title'] ) . '</a></h2>';
                } else {
                    $html .= '<h2 class="lx-practice-title">' . esc_html( $item['title'] ) . '</h2>';
                }
                if ( ! empty( $item['short_description'] ) ) {
                    $html .= '<p class="lx-practice-description">' . esc_html( $item['short_description'] ) . '</p>';
                }
                $meta = array();
                if ( ! empty( $item['taxonomies']['exercise_type'] ) ) {
                    foreach ( $item['taxonomies']['exercise_type'] as $type ) {
                        $icon = is_callable( array( '\\LexiconCore\\Icons', 'render' ) ) ? \LexiconCore\Icons::render( strtolower( $type ) ) : '';
                        $meta[] = $icon . esc_html( $type );
                    }
                }
                if ( ! empty( $item['difficulty'] ) ) {
                    $meta[] = esc_html( ucfirst( $item['difficulty'] ) );
                }
                if ( ! empty( $item['estimated_duration'] ) ) {
                    $meta[] = esc_html( $item['estimated_duration'] );
                }
                if ( count( $meta ) > 0 ) {
                    $html .= '<p class="lx-practice-meta">' . implode( ' · ', $meta ) . '</p>';
                }
                $html .= '</div></article>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';
        $html .= '<div class="lx-practice-workspace" data-lx-practice-workspace hidden aria-live="polite"></div>';
        return $html . '</section>';
    }

    public static function render_list( array $attributes = array() ): string {
        if ( ! function_exists( 'get_queried_object_id' ) || ! function_exists( 'get_post' ) ) {
            return '';
        }
        $term_id = isset( $attributes['term_id'] ) && is_numeric( $attributes['term_id'] ) ? (int) $attributes['term_id'] : 0;
        if ( $term_id <= 0 ) {
            $term_id = (int) get_queried_object_id();
            if ( ! $term_id && function_exists( 'get_the_ID' ) ) {
                $term_id = (int) get_the_ID();
            }
            $term = $term_id ? get_post( $term_id ) : null;
            if ( ! $term || ! isset( $term->post_type ) || ! self::is_post_type( $term->post_type, 'art_term' ) ) {
                return '';
            }
        }
        $items = self::for_term( $term_id, $attributes );
        if ( ! $items ) {
            return '';
        }
        self::enqueue_assets();
        $html = '';
        foreach ( $items as $item ) {
            if ( ! is_array( $item ) || empty( $item['title'] ) ) {
                continue;
            }
            $meta = array();
            if ( ! empty( $item['estimated_duration'] ) ) {
                $meta[] = esc_html( $item['estimated_duration'] );
            }
            if ( ! empty( $item['difficulty'] ) ) {
                $meta[] = esc_html( ucfirst( $item['difficulty'] ) );
            }
            $meta_html = $meta ? ' <span class="lx-exercises-meta">' . esc_html( '·' ) . ' ' . implode( ' · ', $meta ) . '</span>' : '';
            $description = ! empty( $item['short_description'] ) ? '<p class="lx-exercises-description">' . esc_html( $item['short_description'] ) . '</p>' : '';
            $url = ! empty( $item['url'] ) ? (string) $item['url'] : '';
            $title_html = '' !== $url
                ? '<a class="lx-exercises-link" href="' . esc_url( $url ) . '">' . esc_html( $item['title'] ) . '</a>'
                : '<strong class="lx-exercises-title">' . esc_html( $item['title'] ) . '</strong>';
            $html .= '<li class="lx-exercises-item"><div class="lx-exercises-head">' . $title_html . $meta_html . '</div>' . $description . '</li>';
        }
        if ( '' === $html ) {
            return '';
        }
        return '<section class="lx-callout lx-callout--practice lx-exercises" aria-label="' . esc_attr( 'Workshop Activities' ) . '">'
            . '<h2 class="lx-exercises-heading">' . esc_html( 'Workshop Activities' ) . '</h2>'
            . '<ul class="lx-list lx-list--bullet lx-exercises-list">' . $html . '</ul>'
            . '</section>';
    }

    public static function render_single( int $post_id ): string {
        if ( ! self::can_view( $post_id ) ) {
            return '';
        }
        self::protect_page_cache();
        self::enqueue_assets();
        $lemma = Authorization::lemma_allowed( $post_id );
        $allowed = static function ( string $name ) use ( $post_id, $lemma ): bool {
            return isset( self::FIELDS[ $name ] ) && Authorization::allows( self::FIELDS[ $name ], $post_id, true, $lemma );
        };
        $parts = array();
        $plain = static function ( $value ): string {
            return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : '';
        };

        if ( $allowed( 'short_description' ) ) {
            $text = $plain( self::value( 'short_description', $post_id ) );
            if ( '' !== $text ) {
                $parts[] = '<p class="lx-exercises-description">' . esc_html( $text ) . '</p>';
            }
        }

        $facts = array();
        if ( $allowed( 'estimated_duration' ) ) {
            $duration = $plain( self::value( 'estimated_duration', $post_id ) );
            if ( '' !== $duration ) {
                $facts[] = '<div><dt>' . esc_html( 'Estimated duration' ) . '</dt><dd>' . esc_html( $duration ) . '</dd></div>';
            }
        }
        $difficulty = self::display_difficulty( $post_id, $allowed( 'difficulty' ) );
        if ( '' !== $difficulty ) {
            $facts[] = '<div><dt>' . esc_html( 'Difficulty' ) . '</dt><dd>' . esc_html( ucfirst( $difficulty ) ) . '</dd></div>';
        }
        foreach ( array( 'exercise_type' => 'Activity Type', 'medium' => 'Medium', 'skill' => 'Skill', 'subject' => 'Subject' ) as $name => $heading ) {
            if ( ! $allowed( $name ) ) {
                continue;
            }
            $names = self::term_names( $name, $post_id );
            if ( count( $names ) > 0 ) {
                $facts[] = '<div><dt>' . esc_html( $heading ) . '</dt><dd>' . esc_html( implode( ', ', $names ) ) . '</dd></div>';
            }
        }
        if ( $facts ) {
            $parts[] = '<dl class="lx-key-facts lx-exercises-facts">' . implode( '', $facts ) . '</dl>';
        }

        if ( $allowed( 'learning_objective' ) ) {
            $text = $plain( self::value( 'learning_objective', $post_id ) );
            if ( '' !== $text ) {
                $parts[] = '<h2 class="lx-exercises-section-title">' . esc_html( 'Learning Objective' ) . '</h2>'
                    . '<p class="lx-exercises-text">' . nl2br( esc_html( $text ) ) . '</p>';
            }
        }

        $workspace = self::render_workspace( $post_id );
        if ( '' !== $workspace ) {
            $parts[] = $workspace;
        }

        if ( $allowed( 'reference_images' ) ) {
            $images = self::value( 'reference_images', $post_id );
            $figures = '';
            if ( is_array( $images ) ) {
                foreach ( $images as $image ) {
                    $url = '';
                    $alt = '';
                    if ( is_array( $image ) ) {
                        $url = isset( $image['url'] ) && is_scalar( $image['url'] ) ? trim( (string) $image['url'] ) : '';
                        $alt = isset( $image['alt'] ) && is_scalar( $image['alt'] ) ? trim( (string) $image['alt'] ) : '';
                    } elseif ( is_numeric( $image ) && function_exists( 'wp_get_attachment_url' ) ) {
                        $url = (string) wp_get_attachment_url( (int) $image );
                        $alt = function_exists( 'get_post_meta' ) ? (string) get_post_meta( (int) $image, '_wp_attachment_image_alt', true ) : '';
                    } elseif ( is_string( $image ) ) {
                        $url = trim( $image );
                    }
                    if ( '' === $url ) {
                        continue;
                    }
                    $figures .= '<figure class="lx-exercises-figure"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy"></figure>';
                }
            }
            if ( '' !== $figures ) {
                $parts[] = '<h2 class="lx-exercises-section-title">' . esc_html( 'Reference Images' ) . '</h2>'
                    . '<div class="lx-grid lx-grid--2 lx-exercises-images">' . $figures . '</div>';
            }
        }

        if ( $allowed( 'related_terms' ) ) {
            $terms = self::value( 'related_terms', $post_id );
            $links = '';
            if ( is_array( $terms ) ) {
                foreach ( $terms as $term ) {
                    $id = 0;
                    $title = '';
                    if ( is_object( $term ) && isset( $term->ID ) ) {
                        $id = (int) $term->ID;
                        $title = isset( $term->post_title ) ? (string) $term->post_title : '';
                    } elseif ( is_numeric( $term ) ) {
                        $id = (int) $term;
                        $title = function_exists( 'get_the_title' ) ? (string) get_the_title( $id ) : '';
                    }
                    if ( $id <= 0 || '' === trim( $title ) ) {
                        continue;
                    }
                    $url = function_exists( 'get_permalink' ) ? get_permalink( $id ) : '';
                    if ( is_string( $url ) && '' !== $url ) {
                        $links .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></li>';
                    } else {
                        $links .= '<li>' . esc_html( $title ) . '</li>';
                    }
                }
            }
            if ( '' !== $links ) {
                $parts[] = '<h2 class="lx-exercises-section-title">' . esc_html( 'Related Art Terms' ) . '</h2>'
                    . '<ul class="lx-list lx-list--bullet lx-exercises-terms">' . $links . '</ul>';
            }
        }

        $header = class_exists( '\\LexiconAtlas\\Workspace' ) && method_exists( '\\LexiconAtlas\\Workspace', 'header' )
            ? \LexiconAtlas\Workspace::header( 'practice' ) : '';
        return $header . '<div class="lx-scope lx-exercises lx-exercises-single">' . implode( '', $parts ) . '</div>';
    }

    public static function enqueue_assets(): void {
        if ( ! class_exists( '\\LexiconCore\\Tokens' ) ) {
            return;
        }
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
}

if ( ! function_exists( __NAMESPACE__ . '\\sanitize_exercise_scalar' ) ) {
    /**
     * Normalize one scalar filter value without requiring WordPress helpers.
     */
    function sanitize_exercise_scalar( $value ): string {
        if ( ! is_scalar( $value ) ) {
            return '';
        }
        return trim( (string) $value );
    }
}
