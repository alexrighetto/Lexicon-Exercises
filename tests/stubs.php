<?php
// Minimal Lexicon Core contracts used by the exercise tests.
namespace LexiconCore {
    class Core {
        public static $version = '0.6.14';
        public static function version() { return self::$version; }
    }
    class ModuleRegistry {
        public static $modules = array();
        public static function register( array $module ) { self::$modules[ $module['id'] ] = $module; }
    }
    class Settings {
        public static function get( $key, $default = false ) { return $default; }
    }
    class SettingsPage {
        public static function register( $args = array() ) {}
    }
    class Updater {
        public static function register( $args = array() ) {}
    }
    class FieldRequirements {
        public static $registered = array();
        public static function register( $module, $requirement ) {
            if ( empty( $requirement['id'] ) || empty( $requirement['post_type'] ) || empty( $requirement['acf_types'] ) ) {
                throw new \InvalidArgumentException( 'Invalid requirement.' );
            }
            self::$registered[ $requirement['id'] ] = array( 'module' => $module ) + $requirement;
        }
    }
    class FieldSetup {
        public static function mappings() { return $GLOBALS['len_mappings']; }
    }
    class FieldAuthorization {
        const DECISION_ALLOW = 'allow';
        const DECISION_DENY = 'deny';
        const DECISION_DELEGATE = 'delegate';
        public static function is_active() { return true; }
        public static function gate( $field_id, $context ) {
            if ( ! empty( $GLOBALS['len_denied_field'] ) && $GLOBALS['len_denied_field'] === $field_id ) {
                return array( 'allowed' => false );
            }
            if ( isset( $GLOBALS['len_policy_gate'] ) && is_array( $GLOBALS['len_policy_gate'] ) ) {
                return $GLOBALS['len_policy_gate'];
            }
            return array( 'allowed' => null, 'delegated' => true );
        }
        public static function decision( $result ) {
            if ( is_array( $result ) && isset( $result['decision'] ) ) { return $result['decision']; }
            if ( ! is_array( $result ) || ! array_key_exists( 'allowed', $result ) || null === $result['allowed'] ) { return self::DECISION_DELEGATE; }
            return $result['allowed'] ? self::DECISION_ALLOW : self::DECISION_DENY;
        }
    }
    class TypeMapping {
        public static $post_types = array();
        public static $taxonomies = array();
        public static function post_type( $id ) {
            if ( isset( self::$post_types[ $id ] ) ) { return self::$post_types[ $id ]; }
            if ( 'post_type.art_term' === $id ) { return 'art_term'; }
            if ( 'post_type.practical_exercises' === $id ) { return 'lexicon_exercise'; }
            if ( 'post_type.learning_paths' === $id ) { return 'la_learning_path'; }
            return $id;
        }
        public static function taxonomy( $id ) { return isset( self::$taxonomies[ $id ] ) ? self::$taxonomies[ $id ] : $id; }
    }
    class Tokens {
        public static $enqueued = 0;
        public static function enqueue() { self::$enqueued++; }
        public static function enqueue_components() { self::$enqueued++; }
    }
}

namespace LexiconCore\Account {
    class Progress {
        const ACTIVITY_STEP_COMPLETED = 'activity_step_completed';
        private static $events = array();
        public static function events( $user ) { return array_values( self::$events[ $user ] ?? array() ); }
        public static function record( $user, $event ) {
            self::$events[ $user ][ $event['event_key'] ] = $event;
            return $event;
        }
    }
}
