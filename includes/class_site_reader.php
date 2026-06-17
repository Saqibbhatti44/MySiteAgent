<?php
defined( 'ABSPATH' ) || exit;

class SW_Site_Reader {

    public function get_site_content() {
        $include_all    = get_option( 'sw_include_all_pages', '0' );
        $selected_pages = get_option( 'sw_selected_pages', [] );

        if ( $include_all === '1' ) {
            $pages = get_pages( [ 'post_status' => 'publish' ] );
        } elseif ( ! empty( $selected_pages ) ) {
            $pages = get_pages( [
                'post_status' => 'publish',
                'include'     => $selected_pages,
            ]);
        } else {
            // Nothing configured — fall back to all published pages
            $pages = get_pages( [ 'post_status' => 'publish' ] );
        }

        if ( empty( $pages ) ) {
            return '';
        }

        $content = '';
        foreach ( $pages as $page ) {
            $page_text = '';

            // 1. Standard post_content (rendered for Gutenberg/shortcodes)
            if ( ! empty( $page->post_content ) ) {
                $rendered  = apply_filters( 'the_content', $page->post_content );
                $page_text .= wp_strip_all_tags( $rendered ) . ' ';
            }

            // 2. ACF fields — read all custom fields if ACF is active
            if ( function_exists( 'get_fields' ) ) {
                $fields = get_fields( $page->ID );
                if ( ! empty( $fields ) ) {
                    $page_text .= $this->extract_acf_text( $fields );
                }
            }

            $page_text = preg_replace( '/\s{2,}/', ' ', trim( $page_text ) );

            if ( empty( $page_text ) ) {
                continue;
            }

            $content .= 'Page: ' . $page->post_title . "\n" . $page_text . "\n\n";
        }

        // Guard against token limits (~12k chars ≈ ~3k tokens)
        $limit = 12000;
        if ( strlen( $content ) > $limit ) {
            $content = substr( $content, 0, $limit ) . "\n\n[Content truncated to stay within limits.]";
        }

        return $content;
    }

    // Recursively pull readable text out of ACF field values
    private function extract_acf_text( $fields ) {
        $text = '';

        foreach ( $fields as $key => $value ) {

            // Skip internal ACF keys and non-content fields
            if ( strpos( $key, '_' ) === 0 ) {
                continue;
            }

            if ( is_string( $value ) && ! empty( $value ) ) {
                // Strip any HTML (e.g. from WYSIWYG fields)
                $text .= wp_strip_all_tags( $value ) . ' ';

            } elseif ( is_array( $value ) ) {
                // Repeater / flexible content / group — recurse
                $text .= $this->extract_acf_text( $value );

            } elseif ( is_object( $value ) ) {
                // ACF relationship / post object — use the post title
                if ( isset( $value->post_title ) ) {
                    $text .= $value->post_title . ' ';
                }
            }
            // Skip integers/booleans (IDs, toggles) and arrays of IDs (gallery)
        }

        return $text;
    }

    public function get_system_prompt() {
        $site_name    = get_bloginfo( 'name' );
        $site_content = $this->get_site_content();

        $prompt  = "You are a smart, friendly assistant for '{$site_name}' website.\n\n";
        $prompt .= "YOUR RULES:\n";
        $prompt .= "- Only answer based on the site content provided below.\n";
        $prompt .= "- Keep answers short, clear and helpful.\n";
        $prompt .= "- If the answer is not in the content, say: 'I don't have that information. Please contact us directly.'\n";
        $prompt .= "- Never make up information that is not in the content.\n";
        $prompt .= "- Be friendly and professional in tone.\n";
        $prompt .= "- If user greets you, greet back briefly then ask how you can help.\n";
        $prompt .= "- Do not mention that you are an AI unless directly asked.\n\n";
        $prompt .= "SITE CONTENT:\n";
        $prompt .= $site_content;

        return $prompt;
    }

}
