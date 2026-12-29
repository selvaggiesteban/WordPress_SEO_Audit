<?php
/**
 * Elementor post creation - converts HTML to Elementor data format.
 */

if (!defined('ABSPATH'))
    exit;

class SAG_Elementor
{

    /**
     * Check if Elementor is available
     */
    public static function is_available()
    {
        return defined('ELEMENTOR_VERSION') || did_action('elementor/loaded');
    }

    /**
     * Convert HTML content to Elementor data and save to post
     */
    public function convert_post_to_elementor($post_id, $html_content, $images = array())
    {
        if (!self::is_available()) {
            return false;
        }

        // Parse HTML into Elementor widgets
        $widgets = $this->html_to_widgets($html_content, $images);

        // Wrap widgets in section → column structure
        $elementor_data = array(
            array(
                'id' => $this->generate_element_id(),
                'elType' => 'section',
                'settings' => array(
                    'structure' => '10', // Full width single column
                    'content_width' => array(
                        'size' => 1140,
                        'unit' => 'px',
                    ),
                ),
                'elements' => array(
                    array(
                        'id' => $this->generate_element_id(),
                        'elType' => 'column',
                        'settings' => array(
                            '_column_size' => 100,
                            '_inline_size' => null,
                        ),
                        'elements' => $widgets,
                        'isInner' => false,
                    ),
                ),
                'isInner' => false,
            ),
        );

        // Save Elementor data
        update_post_meta($post_id, '_elementor_data', wp_json_encode($elementor_data));
        update_post_meta($post_id, '_elementor_edit_mode', 'builder');
        update_post_meta($post_id, '_elementor_version', ELEMENTOR_VERSION ?? '3.20.0');
        update_post_meta($post_id, '_elementor_template_type', 'wp-post');

        // Set Elementor page settings
        update_post_meta($post_id, '_elementor_page_settings', array(
            'hide_title' => '',
        ));

        return true;
    }

    /**
     * Parse HTML content into Elementor widget elements
     */
    private function html_to_widgets($html, $images = array())
    {
        $widgets = array();

        // Use DOMDocument to parse HTML
        $dom = new DOMDocument();
        @$dom->loadHTML(
            '<?xml encoding="utf-8" ?>' . $html,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        $body = $dom->getElementsByTagName('body')->item(0);
        $root = $body ?: $dom->documentElement;

        if (!$root) {
            // Fallback: create a single text-editor widget
            $widgets[] = $this->create_text_widget($html);
            return $widgets;
        }

        // Iterate over top-level elements
        foreach ($root->childNodes as $node) {
            if ($node->nodeType !== XML_ELEMENT_NODE)
                continue;

            $tag = strtolower($node->nodeName);
            $content = $dom->saveHTML($node);

            switch ($tag) {
                case 'h1':
                    $widgets[] = $this->create_heading_widget(
                        $node->textContent,
                        'h1',
                        '32'
                    );
                    break;

                case 'h2':
                    $widgets[] = $this->create_heading_widget(
                        $node->textContent,
                        'h2',
                        '26'
                    );
                    break;

                case 'h3':
                    $widgets[] = $this->create_heading_widget(
                        $node->textContent,
                        'h3',
                        '22'
                    );
                    break;

                case 'h4':
                case 'h5':
                case 'h6':
                    $widgets[] = $this->create_heading_widget(
                        $node->textContent,
                        $tag,
                        '18'
                    );
                    break;

                case 'img':
                    $src = $node->getAttribute('src');
                    $alt = $node->getAttribute('alt');
                    $widgets[] = $this->create_image_widget($src, $alt);
                    break;

                case 'div':
                    // Check for image placeholder
                    if ($node->getAttribute('class') === 'sag-image-placeholder') {
                        $position = $node->getAttribute('data-position');
                        $img_data = $this->find_image_by_position($images, $position);
                        if ($img_data) {
                            $widgets[] = $this->create_image_widget(
                                $img_data['url'] ?? '',
                                $img_data['alt_text'] ?? ''
                            );
                        }
                    } else {
                        $widgets[] = $this->create_text_widget($content);
                    }
                    break;

                default:
                    // p, ul, ol, table, etc. → text-editor widget
                    $widgets[] = $this->create_text_widget($content);
                    break;
            }
        }

        return $widgets;
    }

    /**
     * Create an Elementor heading widget
     */
    private function create_heading_widget($text, $tag = 'h2', $size = '26')
    {
        return array(
            'id' => $this->generate_element_id(),
            'elType' => 'widget',
            'widgetType' => 'heading',
            'settings' => array(
                'title' => $text,
                'header_size' => $tag,
                'title_color' => '',
                'typography_typography' => '',
                'typography_font_size' => array(
                    'size' => intval($size),
                    'unit' => 'px',
                ),
            ),
            'elements' => array(),
        );
    }

    /**
     * Create an Elementor text-editor widget
     */
    private function create_text_widget($html)
    {
        return array(
            'id' => $this->generate_element_id(),
            'elType' => 'widget',
            'widgetType' => 'text-editor',
            'settings' => array(
                'editor' => $html,
            ),
            'elements' => array(),
        );
    }

    /**
     * Create an Elementor image widget
     */
    private function create_image_widget($url, $alt = '')
    {
        return array(
            'id' => $this->generate_element_id(),
            'elType' => 'widget',
            'widgetType' => 'image',
            'settings' => array(
                'image' => array(
                    'url' => $url,
                    'alt' => $alt,
                    'id' => '',
                ),
                'image_size' => 'full',
                'align' => 'center',
                'caption_source' => 'none',
            ),
            'elements' => array(),
        );
    }

    /**
     * Find image data by position
     */
    private function find_image_by_position($images, $position)
    {
        foreach ($images as $img) {
            if (isset($img['position']) && $img['position'] === $position) {
                return $img;
            }
        }
        return null;
    }

    /**
     * Generate a unique Elementor element ID
     */
    private function generate_element_id()
    {
        return substr(md5(uniqid(mt_rand(), true)), 0, 8);
    }
}
