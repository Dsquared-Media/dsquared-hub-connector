<?php
/** Read-only Connector diagnostics for the WordPress Abilities API. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DHC_Abilities {
    public static function init() {
        add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
        add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
    }

    public static function register_category() {
        if ( function_exists( 'wp_register_ability_category' ) ) {
            wp_register_ability_category( 'dsquared-hub', array(
                'label' => 'Dsquared Hub Connector',
                'description' => 'Read-only diagnostics for this website’s Hub Connector.',
            ) );
        }
    }

    public static function register_abilities() {
        if ( ! function_exists( 'wp_register_ability' ) ) { return; }
        wp_register_ability( 'dsquared-hub/connector-status', array(
            'label' => 'Hub Connector status',
            'description' => 'Read the installed Connector version, crawler schedule and bounded diagnostics. Does not run a crawl or expose credentials.',
            'category' => 'dsquared-hub',
            'input_schema' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => new stdClass() ),
            'output_schema' => array( 'type' => 'object', 'properties' => array(
                'plugin_version' => array( 'type' => 'string' ),
                'crawler_next_run' => array( 'type' => array( 'integer', 'null' ) ),
                'crawler_diagnostics' => array( 'type' => 'object' ),
            ), 'required' => array( 'plugin_version', 'crawler_next_run', 'crawler_diagnostics' ), 'additionalProperties' => false ),
            'permission_callback' => array( __CLASS__, 'can_read' ),
            'execute_callback' => array( __CLASS__, 'status' ),
            'meta' => array( 'show_in_rest' => true, 'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ) ),
        ) );
    }

    public static function can_read( $input = null ) { return current_user_can( 'manage_options' ); }

    public static function status( $input = null ) {
        // Only these bounded operational fields leave the site. Never return
        // active crawl state, request/response bodies, URLs or connector keys.
        $diagnostic = DHC_Crawler::get_diagnostics();
        $out = array();
        foreach ( array( 'last_attempt_at', 'last_result', 'last_locked_at', 'error_code' ) as $key ) {
            if ( isset( $diagnostic[ $key ] ) && is_string( $diagnostic[ $key ] ) ) {
                $out[ $key ] = substr( sanitize_text_field( $diagnostic[ $key ] ), 0, 100 );
            }
        }
        foreach ( array( 'http_status', 'requested_pages', 'effective_pages' ) as $key ) {
            if ( isset( $diagnostic[ $key ] ) && is_numeric( $diagnostic[ $key ] ) ) { $out[ $key ] = (int) $diagnostic[ $key ]; }
        }
        $next = wp_next_scheduled( DHC_Crawler::CRON_HOOK );
        return array( 'plugin_version' => DHC_VERSION, 'crawler_next_run' => $next ? (int) $next : null, 'crawler_diagnostics' => (object) $out );
    }
}
