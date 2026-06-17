<?php

defined( 'ABSPATH' ) || exit;

class SW_Chat_UI {

    public function __construct() {
        $this->init();
    }

    private function init() {

        // Start session early — used as fallback if cookies unavailable
        if ( ! session_id() ) {
            session_start();
        }

        add_action( 'wp_footer',          [ $this, 'render_chat' ] );
        add_action( 'wp_ajax_sw_send_message',        [ $this, 'handle_message' ] );
        add_action( 'wp_ajax_nopriv_sw_send_message', [ $this, 'handle_message' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_sw_get_history',        [ $this, 'get_history' ] );
        add_action( 'wp_ajax_nopriv_sw_get_history', [ $this, 'get_history' ] );
    }

    // Reliable session ID: prefer a long-lived cookie, fall back to PHP session
    private function get_session_id() {
        $cookie_name = 'sw_session_id';

        if ( isset( $_COOKIE[ $cookie_name ] ) && ! empty( $_COOKIE[ $cookie_name ] ) ) {
            return sanitize_text_field( $_COOKIE[ $cookie_name ] );
        }

        // Create a new cookie-based ID
        $id = wp_generate_password( 32, false );
        setcookie( $cookie_name, $id, time() + ( 30 * DAY_IN_SECONDS ), COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
        $_COOKIE[ $cookie_name ] = $id; // available in same request

        return $id;
    }

    public function enqueue_assets() {
        wp_enqueue_style(  'sw-chat', SW_URL . 'assets/chat.css', [], SW_VERSION );
        wp_enqueue_script( 'sw-chat', SW_URL . 'assets/chat.js',  [], SW_VERSION, true );

        wp_localize_script( 'sw-chat', 'SW', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'sw_nonce' ),
        ]);
    }

    public function render_chat() {
        $site_name       = get_bloginfo( 'name' );
        $chatbot_name    = get_option( 'sw_chatbot_name', 'SiteWhisper' );
        $welcome_message = get_option( 'sw_welcome_message', 'Hi! How can I help you?' );
        ?>

        <!-- Chat Bubble -->
        <div id="sw-bubble">
            <span id="sw-bubble-icon">💬</span>
            <span id="sw-bubble-text">Ask me about <?php echo esc_html( $site_name ); ?></span>
        </div>

        <!-- Chat Window -->
        <div id="sw-window" style="display:none;">

            <!-- Header -->
            <div id="sw-header">
                <span><?php echo esc_html( $chatbot_name ); ?></span>
                <button id="sw-close">✕</button>
            </div>

            <!-- Messages Area -->
            <div id="sw-messages">
                <div class="sw-message sw-bot">
                    <?php echo esc_html( $welcome_message ); ?>
                </div>
            </div>

            <!-- Input Area -->
            <div id="sw-input-area">
                <input type="text" id="sw-input" placeholder="Type your message..." />
                <button id="sw-send">Send</button>
            </div>

        </div>

        <?php
    }

    public function handle_message() {

        check_ajax_referer( 'sw_nonce', 'nonce' );

        $session_id = $this->get_session_id();
        $message    = sanitize_text_field( $_POST['message'] ?? '' );

        if ( empty( $message ) ) {
            wp_send_json_error( 'Empty message.' );
        }

        // Build prior conversation history to give the AI memory
        $history = $this->get_session_history( $session_id );

        $ai       = new SW_AI();
        $response = $ai->send_message( $message, $history );

        $this->save_to_log( $session_id, $message, $response );

        wp_send_json_success( $response );
    }

    private function save_to_log( $session_id, $message, $response ) {
        global $wpdb;

        $wpdb->insert(
            $wpdb->prefix . 'sw_chat_logs',
            [
                'session_id' => $session_id,
                'message'    => $message,
                'response'   => $response,
            ]
        );
    }

    private function get_session_history( $session_id ) {
        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT message, response FROM {$wpdb->prefix}sw_chat_logs WHERE session_id = %s ORDER BY id ASC",
                $session_id
            )
        );
    }

    public function get_history() {

        check_ajax_referer( 'sw_nonce', 'nonce' );

        $session_id = $this->get_session_id();
        $history    = $this->get_session_history( $session_id );

        wp_send_json_success( $history );
    }
}
