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
        'instructions'       => 'exercise.instructions',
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
        foreach ( array( 'short_description', 'learning_objective', 'materials', 'instructions', 'difficulty', 'estimated_duration', 'reference_images', 'exercise_type', 'medium', 'skill', 'subject' ) as $name ) {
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
     * Lightweight summary used by the listing and future Learning Paths.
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
        return array(
            'id'                 => $post_id,
            'title'              => $title,
            'url'                => function_exists( 'get_permalink' ) ? (string) get_permalink( $post_id ) : '',
            'short_description'  => $description,
            'estimated_duration' => $duration,
            'difficulty'         => $difficulty,
            'taxonomies'         => $taxonomies,
        );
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
        return '<section class="lx-callout lx-callout--practice lx-exercises" aria-label="' . esc_attr( 'Practical Exercises' ) . '">'
            . '<h2 class="lx-exercises-heading">' . esc_html( 'Practical Exercises' ) . '</h2>'
            . '<ul class="lx-list lx-list--bullet lx-exercises-list">' . $html . '</ul>'
            . '</section>';
    }

    public static function render_single( int $post_id ): string {
        if ( ! self::can_view( $post_id ) ) {
            return '';
        }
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
        foreach ( array( 'exercise_type' => 'Exercise Type', 'medium' => 'Medium', 'skill' => 'Skill', 'subject' => 'Subject' ) as $name => $heading ) {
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

        foreach ( array( 'learning_objective' => 'Learning Objective', 'materials' => 'Materials' ) as $name => $heading ) {
            if ( ! $allowed( $name ) ) {
                continue;
            }
            $text = $plain( self::value( $name, $post_id ) );
            if ( '' !== $text ) {
                $parts[] = '<h2 class="lx-exercises-section-title">' . esc_html( $heading ) . '</h2>'
                    . '<p class="lx-exercises-text">' . nl2br( esc_html( $text ) ) . '</p>';
            }
        }

        if ( $allowed( 'instructions' ) ) {
            $instructions = self::value( 'instructions', $post_id );
            if ( is_string( $instructions ) && '' !== trim( wp_strip_all_tags( $instructions ) ) ) {
                $body = function_exists( 'wp_kses_post' ) ? wp_kses_post( $instructions ) : $instructions;
                $parts[] = '<h2 class="lx-exercises-section-title">' . esc_html( 'Instructions' ) . '</h2>'
                    . '<div class="lx-exercises-instructions">' . $body . '</div>';
            }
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

        return '<div class="lx-scope lx-exercises lx-exercises-single">' . implode( '', $parts ) . '</div>';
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
