<?php
defined( 'ABSPATH' ) || exit;

class SW_AI {

    private $api_url = 'https://openrouter.ai/api/v1/chat/completions';
    private $api_key;
    private $model;

    public function __construct() {
        $this->api_key = get_option( 'sw_api_key', '' );
        $this->model   = get_option( 'sw_model', 'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning-20260428:free' );
    }

    // $history — array of objects with ->message and ->response (from DB)
    public function send_message( $user_message, $history = [] ) {

        if ( empty( $this->api_key ) ) {
            return 'API key is missing. Please add it in SiteWhisper settings.';
        }

        $site_reader   = new SW_Site_Reader();
        $system_prompt = $site_reader->get_system_prompt();

        // Build messages array: system prompt + prior conversation + new message
        $messages = [
            [ 'role' => 'system', 'content' => $system_prompt ],
        ];

        // Inject last 5 exchanges only — keeps payload small and responses faster
        $recent = array_slice( $history, -5 );
        foreach ( $recent as $row ) {
            $messages[] = [ 'role' => 'user',      'content' => $row->message  ];
            $messages[] = [ 'role' => 'assistant', 'content' => $row->response ];
        }

        $messages[] = [ 'role' => 'user', 'content' => $user_message ];

        $body = json_encode([
            'model'    => $this->model,
            'messages' => $messages,
        ]);

        $response = wp_remote_post( $this->api_url, [
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key,
                'HTTP-Referer'  => get_site_url(),
            ],
            'body'    => $body,
            'timeout' => 60,
        ]);

        if ( is_wp_error( $response ) ) {
            $msg = $response->get_error_message();
            if ( strpos( $msg, 'timed out' ) !== false || strpos( $msg, 'cURL error 28' ) !== false ) {
                return 'Sorry, the response is taking too long. Please try again in a moment.';
            }
            return 'Connection error. Please try again.';
        }

        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        return $data['choices'][0]['message']['content'] ?? 'No response received.';
    }

}
