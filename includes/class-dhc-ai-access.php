<?php
/** Local AI Access ownership and revision boundary. No public tool is added here. */
if ( ! defined( 'ABSPATH' ) ) exit;

class DHC_AI_Access {
    const STATE = 'dhc_ai_access_state_v1';
    const FILES = array( 'llms.txt', 'llms-full.txt' );
    const LIMIT = 524288;
    private static $locked = false;
    public static $prior_settings = null;

    public static function state() {
        $state = get_option( self::STATE, array() );
        return is_array( $state ) ? $state : array();
    }

    public static function enabled() { return empty( self::state()['disabled'] ); }

    public static function elementor_detected() {
        return defined( 'ELEMENTOR_VERSION' ) || class_exists( '\\Elementor\\Plugin', false );
    }

    private static function hash_file( $name ) {
        $path = ABSPATH . $name;
        clearstatcache( true, $path );
        if ( is_link( $path ) || ( file_exists( $path ) && ( ! is_file( $path ) || filesize( $path ) > self::LIMIT ) ) ) return 'unsafe';
        return file_exists( $path ) ? ( @hash_file( 'sha256', $path ) ?: 'unreadable' ) : null;
    }

    /** Existing files need exact provenance, never a filename or a marker alone. */
    public static function inventory() {
        $state = self::state();
        $items = array();
        $legacy = array();
        if ( empty( $state['hashes'] ) && ( file_exists( ABSPATH . 'llms.txt' ) || file_exists( ABSPATH . 'llms-full.txt' ) ) && class_exists( 'DHC_AI_Discovery', false ) ) {
            $rendered = DHC_AI_Discovery::init()->render_local_files();
            $legacy = array( 'llms.txt' => hash( 'sha256', $rendered['llms'] ), 'llms-full.txt' => hash( 'sha256', $rendered['full'] ) );
        }
        foreach ( self::FILES as $name ) {
            $hash = self::hash_file( $name );
            $owned = $hash && isset( $state['hashes'][$name] ) && hash_equals( $state['hashes'][$name], $hash );
            if ( ! $owned && $hash && isset( $legacy[$name] ) ) $owned = hash_equals( $legacy[$name], $hash );
            $disabled_owned = $hash === null && ! self::enabled() && isset( $state['disabled_files'][$name], $state['hashes'][$name] ) && hash_equals( $state['hashes'][$name], hash( 'sha256', $state['disabled_files'][$name] ) );
            $owned = $owned || $disabled_owned;
            $items[$name] = array(
                'provider' => $owned ? 'd2' : ( $hash ? 'unknown' : 'none' ),
                'configured' => $owned ? self::enabled() : null,
                'file_hash' => $hash,
                'state' => $owned ? ( self::enabled() ? 'not_verified' : 'disabled' ) : ( $hash ? 'managed_elsewhere' : 'not_verified' ),
            );
        }
        return $items;
    }

    public static function revision() {
        // Ownership and file changes invalidate a reviewed request, including local edits.
        return hash( 'sha256', wp_json_encode( array( self::state(), self::inventory(), self::elementor_detected(), get_option( 'dhc_ai_discovery_llms_settings', array() ), get_option( 'dhc_business_profile', array() ), get_option( 'dhc_llms_txt_raw', '' ), get_option( 'home', '' ) ) ) );
    }

    public static function report() {
        $items = self::inventory();
        $rows = array();
        foreach ( $items as $name => $item ) {
            $rows[] = array_merge( $item, array( 'capability' => $name, 'path' => '/' . $name, 'verified_public' => null ) );
        }
        foreach ( array( 'markdown', 'bot_rules', 'discovery', 'webmcp' ) as $capability ) {
            $rows[] = array( 'capability' => $capability, 'provider' => 'unknown', 'configured' => null,
                'verified_public' => null, 'state' => 'not_verified', 'path' => null,
                'detail' => self::elementor_detected() ? 'Elementor is installed. This connector cannot verify its feature settings.' : 'Provider and configuration have not been verified.' );
        }
        return array( 'schema_version' => 1, 'revision' => self::revision(), 'disabled' => ! self::enabled(),
            'observed_at' => gmdate( 'c' ), 'capabilities' => $rows,
            'elementor_detected' => self::elementor_detected(),
            'previous_available' => ! empty( self::state()['previous'] ),
            'last_operation' => self::state()['last_operation'] ?? null );
    }

    public static function can_write() {
        if ( ! self::enabled() ) return new WP_Error( 'ai_access_disabled', 'D2 AI Discovery is disabled locally.', array( 'status' => 409 ) );
        foreach ( self::inventory() as $item ) {
            if ( 'unknown' === $item['provider'] ) return new WP_Error( 'ai_access_owner_conflict', 'An existing LLM file has no matching D2 ownership record. Nothing was overwritten.', array( 'status' => 409 ) );
        }
        // Installed does not prove enabled. Fail closed rather than take over a virtual provider.
        if ( self::elementor_detected() && count( array_filter( self::inventory(), function( $item ) { return 'd2' === $item['provider']; } ) ) !== 2 ) return new WP_Error( 'ai_access_provider_unverified', 'Elementor agent settings need ownership review. D2 will not take over these endpoints.', array( 'status' => 409 ) );
        return true;
    }

    /** Prevent a dynamic handler from shadowing an external physical/virtual provider. */
    public static function can_serve( $name ) {
        if ( ! self::enabled() ) return false;
        $items = self::inventory();
        return isset( $items[$name] ) && 'unknown' !== $items[$name]['provider'] && ( ! self::elementor_detected() || 'd2' === $items[$name]['provider'] );
    }

    public static function with_lock( $callback ) {
        if ( self::$locked ) return $callback();
        $path = ABSPATH . '.dhc-ai-access.lock';
        if ( is_link( $path ) ) return new WP_Error( 'ai_access_lock', 'AI Access is busy or unavailable.', array( 'status' => 409 ) );
        $handle = @fopen( $path, 'c' );
        if ( ! $handle || ! flock( $handle, LOCK_EX | LOCK_NB ) ) {
            if ( $handle ) fclose( $handle );
            return new WP_Error( 'ai_access_lock', 'AI Access is busy or unavailable.', array( 'status' => 409 ) );
        }
        self::$locked = true;
        try { return $callback(); }
        finally { self::$locked = false; flock( $handle, LOCK_UN ); fclose( $handle ); }
    }

    /** Called by every automatic regeneration and editor write, while holding the local lock. */
    public static function write_files( $files ) {
        $allowed = self::can_write();
        if ( is_wp_error( $allowed ) ) return $allowed;
        $state = self::state();
        $before = array();
        foreach ( self::FILES as $name ) {
            $path = ABSPATH . $name;
            $before[$name] = is_file( $path ) ? file_get_contents( $path ) : null;
        }
        $written = array();
        $staged = array();
        try {
            // Prepare all bytes before replacing any public file.
            foreach ( $files as $path => $content ) {
                if ( ! in_array( basename( $path ), self::FILES, true ) || $path !== ABSPATH . basename( $path ) || ! is_string( $content ) || strlen( $content ) > self::LIMIT ) return new WP_Error( 'ai_access_file', 'Invalid AI Access file.' );
                $temp = @tempnam( ABSPATH, '.dhc-ai-access-' );
                if ( ! $temp ) return new WP_Error( 'write_failed', 'Could not stage AI Discovery files.', array( 'status' => 500 ) );
                $staged[$path] = $temp;
                if ( @file_put_contents( $temp, $content, LOCK_EX ) !== strlen( $content ) ) return new WP_Error( 'write_failed', 'Could not stage AI Discovery files.', array( 'status' => 500 ) );
                @chmod( $temp, 0644 );
            }
            foreach ( $staged as $path => $temp ) {
                $name = basename( $path );
                $expected = $before[$name] === null ? null : hash( 'sha256', $before[$name] );
                if ( self::hash_file( $name ) !== $expected || ! @rename( $temp, $path ) ) {
                    foreach ( $written as $done ) {
                        if ( self::hash_file( $done ) === hash( 'sha256', $files[ABSPATH . $done] ) ) {
                            if ( $before[$done] === null ) @unlink( ABSPATH . $done );
                            else {
                                $backup = @tempnam( ABSPATH, '.dhc-ai-access-' );
                                if ( $backup && @file_put_contents( $backup, $before[$done], LOCK_EX ) === strlen( $before[$done] ) ) { @chmod( $backup, 0644 ); @rename( $backup, ABSPATH . $done ); }
                                if ( $backup && file_exists( $backup ) ) @unlink( $backup );
                            }
                        }
                    }
                    return new WP_Error( 'ai_access_write_changed', 'The files changed or could not be replaced. Verify public output before retrying.', array( 'status' => 409 ) );
                }
                $written[] = $name;
            }
        } finally {
            foreach ( $staged as $temp ) if ( file_exists( $temp ) ) @unlink( $temp );
        }
        $hashes = array();
        foreach ( self::FILES as $name ) $hashes[$name] = self::hash_file( $name );
        $changed = ( $state['hashes'] ?? array() ) !== $hashes;
        if ( $changed && count( array_filter( $before, 'is_string' ) ) === 2 ) {
            $state['previous'] = array( 'files' => $before, 'settings' => self::$prior_settings ?? DHC_AI_Discovery::init()->get_editor_settings() );
        }
        $state['hashes'] = $hashes;
        update_option( self::STATE, $state, false );
        return array_map( function( $name ) { return ABSPATH . $name; }, $written );
    }

    public static function prepare_edit( $callback ) {
        if ( self::$locked ) return $callback();
        return self::with_lock( function() use ( $callback ) {
            $allowed = self::can_write();
            if ( is_wp_error( $allowed ) ) return $allowed;
            $state = self::state();
            if ( empty( $state['hashes'] ) ) {
                foreach ( self::inventory() as $name => $item ) {
                    if ( 'd2' === $item['provider'] ) $state['hashes'][$name] = $item['file_hash'];
                }
                if ( ! empty( $state['hashes'] ) ) update_option( self::STATE, $state, false );
            }
            $old_settings = get_option( 'dhc_ai_discovery_llms_settings', array() );
            $old_profile = get_option( 'dhc_business_profile', array() );
            $old_ai_profile = get_option( 'dhc_ai_business_profile', array() );
            $old_raw = get_option( 'dhc_llms_txt_raw', '' );
            self::$prior_settings = DHC_AI_Discovery::init()->get_editor_settings();
            try {
                $result = $callback();
                $failed = is_wp_error( $result ) || ( is_array( $result ) && isset( $result['files'] ) && is_wp_error( $result['files'] ) );
                if ( $failed ) {
                    update_option( 'dhc_ai_discovery_llms_settings', $old_settings, false );
                    update_option( 'dhc_business_profile', $old_profile, false );
                    update_option( 'dhc_ai_business_profile', $old_ai_profile, false );
                    update_option( 'dhc_llms_txt_raw', $old_raw, false );
                }
                return $result;
            } finally { self::$prior_settings = null; }
        } );
    }

    public static function resume() {
        return self::with_lock( function() {
            $state = self::state();
            if ( empty( $state['disabled'] ) ) return true;
            if ( self::elementor_detected() ) return new WP_Error( 'ai_access_provider_unverified', 'Review Elementor ownership before re-enabling D2 output.', array( 'status' => 409 ) );
            $files = array();
            foreach ( self::FILES as $name ) {
                if ( self::hash_file( $name ) !== null || empty( $state['disabled_files'][$name] ) ) return new WP_Error( 'ai_access_resume_conflict', 'Both endpoints must be free and have a retained D2 version before resuming. No external file was changed.', array( 'status' => 409 ) );
                $files[ABSPATH . $name] = $state['disabled_files'][$name];
            }
            $state['disabled'] = false;
            update_option( self::STATE, $state, false );
            $result = self::write_files( $files );
            if ( is_wp_error( $result ) ) {
                $state['disabled'] = true;
                update_option( self::STATE, $state, false );
                return $result;
            }
            return true;
        } );
    }

    /** Explicit local emergency stop, even if Hub or subscription service is unavailable. */
    public static function disable() {
        return self::with_lock( function() {
            $state = self::state();
            $state['disabled'] = true;
            update_option( self::STATE, $state, false );
            foreach ( self::inventory() as $name => $item ) {
                if ( 'd2' === $item['provider'] && $item['file_hash'] !== null && isset( $state['hashes'][$name] ) && hash_equals( $state['hashes'][$name], (string) self::hash_file( $name ) ) ) {
                    $state['disabled_files'][$name] = file_get_contents( ABSPATH . $name );
                    update_option( self::STATE, $state, false );
                }
                if ( 'd2' === $item['provider'] && $item['file_hash'] !== null && isset( $state['hashes'][$name] ) && hash_equals( $state['hashes'][$name], (string) self::hash_file( $name ) ) && ! @unlink( ABSPATH . $name ) ) return new WP_Error( 'ai_access_disable_partial', 'Dynamic output stopped, but an owned static file could not be removed. Check hosting permissions and purge caches.', array( 'status' => 500 ) );
            }
            return true;
        } );
    }
}
