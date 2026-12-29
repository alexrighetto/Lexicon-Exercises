<?php
namespace LexiconExercises;
defined( 'ABSPATH' ) || exit;

/**
 * Exercise query, listing and single-page rendering.
 *
 * Exercises are stored once as the lexicon_exercise CPT and related to one or
 * more art terms through the ACF relationship field related_terms. The read
 * methods for_term() and for_terms() are the stable service layer for a future
 * Learning Paths integration.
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
        'related_terms'      => 'exercise.related_terms',
    );

    public static function field_key( string $name ): string {
        $id = isset( self::FIELDS[ $name ] ) ? self::FIELDS[ $name ] : '';
        if ( '' === $id || ! class_exists( '\LexiconCore\FieldSetup' ) || ! method_exists( '\LexiconCore\FieldSetup', 'mappings' ) ) {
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
     * Whether at least one display field of the exercise is allowed for the
     * current visitor. Empty sections are hidden separately during rendering.
     */
    public static function can_view( int $post_id ): bool {
        if ( $post_id <= 0 || ! function_exists( 'get_post' ) ) {
            return false;
        }
        $post = get_post( $post_id );
        if ( ! $post || ! isset( $post->post_type ) || self::POST_TYPE !== $post->post_type ) {
            return false;
        }
        if ( isset( $post->post_status ) && 'publish' !== $post->post_status ) {
            return false;
        }
        $lemma = Authorization::lemma_allowed( $post_id );
        if ( ! $lemma ) {
            return false;
        }
        foreach ( array( 'short_description', 'learning_objective', 'materials', 'instructions', 'difficulty', 'estimated_duration', 'reference_images' ) as $name ) {
            if ( isset( self::FIELDS[ $name ] ) && Authorization::allows( self::FIELDS[ $name ], $post_id, true, $lemma ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Published exercises related to one art term, filtered by access.
     */
    public static function for_term( int $term_id ): array {
        if ( $term_id <= 0 || ! function_exists( 'get_posts' ) ) {
            return array();
        }
        $key = self::meta_key( 'related_terms' );
        $ids = get_posts( array(
            'post_type'      => self::POST_TYPE,
            'post_status'    => 'publish',
            'numberposts'    => -1,
            'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
            'fields'         => 'ids',
            'meta_query'     => array(
                'relation' => 'OR',
                array( 'key' => $key, 'value' => ':' . $term_id . ';', 'compare' => 'LIKE' ),
                array( 'key' => $key, 'value' => '"' . $term_id . '"', 'compare' => 'LIKE' ),
            ),
        ) );
        $out = array();
        if ( is_array( $ids ) ) {
            foreach ( $ids as $id ) {
                $id = (int) $id;
                if ( $id > 0 && self::can_view( $id ) ) {
                    $out[] = self::summary( $id );
                }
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
        $difficulty = $allowed( 'difficulty' ) && is_scalar( self::value( 'difficulty', $post_id ) )
            ? trim( (string) self::value( 'difficulty', $post_id ) ) : '';
        return array(
            'id'                 => $post_id,
            'title'              => $title,
            'url'                => function_exists( 'get_permalink' ) ? (string) get_permalink( $post_id ) : '',
            'short_description'  => $description,
            'estimated_duration' => $duration,
            'difficulty'         => $difficulty,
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
            if ( ! $term || ! isset( $term->post_type ) || 'art_term' !== $term->post_type ) {
                return '';
            }
        }
        $items = self::for_term( $term_id );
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
        if ( $allowed( 'difficulty' ) ) {
            $difficulty = $plain( self::value( 'difficulty', $post_id ) );
            if ( '' !== $difficulty ) {
                $facts[] = '<div><dt>' . esc_html( 'Difficulty' ) . '</dt><dd>' . esc_html( ucfirst( $difficulty ) ) . '</dd></div>';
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
        if ( ! class_exists( '\LexiconCore\Tokens' ) ) {
            return;
        }
        foreach ( array( 'enqueue', 'enqueue_components' ) as $method ) {
            if ( method_exists( '\LexiconCore\Tokens', $method ) ) {
                try {
                    \LexiconCore\Tokens::$method();
                } catch ( \Throwable $e ) {
                    // Missing Core assets must not hide the exercises.
                }
            }
        }
    }
}
