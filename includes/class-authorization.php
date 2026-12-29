<?php
namespace LexiconExercises;
defined( 'ABSPATH' ) || exit;

/**
 * Calls Lexicon Core 0.6.11+ FieldAuthorization::gate() for exercise reads.
 * While Core enforcement is inactive or has no policy, gate() delegates and
 * the existing public exercise behavior stays in force.
 */
final class Authorization {
    const MIN_VERSION = '0.6.11';

    public static function available(): bool {
        $class = '\LexiconCore\FieldAuthorization';
        if ( ! class_exists( $class ) || ! method_exists( $class, 'gate' ) || ! method_exists( $class, 'decision' ) ) {
            return false;
        }
        if ( class_exists( '\LexiconCore\Core' ) && method_exists( '\LexiconCore\Core', 'version' ) ) {
            try {
                if ( version_compare( (string) \LexiconCore\Core::version(), self::MIN_VERSION, '<' ) ) {
                    return false;
                }
            } catch ( \Throwable $e ) {
                return false;
            }
        }
        return true;
    }

    public static function active(): bool {
        if ( ! self::available() ) {
            return false;
        }
        $class = '\LexiconCore\FieldAuthorization';
        try {
            return method_exists( $class, 'is_active' ) && (bool) $class::is_active();
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    public static function editing( int $post_id ): bool {
        return function_exists( 'is_admin' ) && is_admin()
            && ! ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() )
            && function_exists( 'current_user_can' ) && current_user_can( 'edit_post', $post_id );
    }

    /** Existing post-level protection: password and Paid Memberships Pro access. */
    public static function lemma_allowed( int $post_id ): bool {
        if ( $post_id <= 0 ) {
            return true;
        }
        if ( function_exists( 'post_password_required' ) && post_password_required( $post_id ) ) {
            return false;
        }
        if ( function_exists( 'pmpro_has_membership_access' ) && ! pmpro_has_membership_access( $post_id ) ) {
            return false;
        }
        return true;
    }

    public static function gate( string $field_id, int $post_id, bool $lemma_allowed, array $context = array() ): ?bool {
        if ( class_exists( '\LexiconAtlas\Membership' ) && method_exists( '\LexiconAtlas\Membership', 'gate_policy' ) ) {
            try {
                return \LexiconAtlas\Membership::gate_policy( $field_id, $lemma_allowed, $post_id, $context );
            } catch ( \Throwable $e ) {
                // Fall through to the Core gate when the Atlas helper fails.
            }
        }
        if ( ! self::available() ) {
            return null;
        }
        $class = '\LexiconCore\FieldAuthorization';
        $user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
        $context = array_merge( array(
            'user_id'       => $user_id,
            'authenticated' => function_exists( 'is_user_logged_in' ) ? (bool) is_user_logged_in() : $user_id > 0,
            'lemma_allowed' => $lemma_allowed,
            'admin_editing' => $post_id > 0 && self::editing( $post_id ),
            'can_edit_post' => $post_id > 0 && function_exists( 'current_user_can' ) && current_user_can( 'edit_post', $post_id ),
        ), $context );
        try {
            $result = $class::gate( $field_id, $context );
            if ( ! is_array( $result ) ) {
                return self::active() ? false : null;
            }
            $decision = $class::decision( $result );
            if ( $decision === $class::DECISION_ALLOW ) {
                return true;
            }
            if ( $decision === $class::DECISION_DENY ) {
                return false;
            }
            return null;
        } catch ( \Throwable $e ) {
            return self::active() ? false : null;
        }
    }

    public static function allows( string $field_id, int $post_id, bool $legacy, ?bool $lemma_allowed = null, array $context = array() ): bool {
        $decision = self::gate( $field_id, $post_id, null === $lemma_allowed ? self::lemma_allowed( $post_id ) : $lemma_allowed, $context );
        return null === $decision ? $legacy : $decision;
    }

    public static function policies_saved(): void {
        if ( function_exists( 'do_action' ) ) {
            do_action( 'litespeed_purge_all' );
        }
    }
}
