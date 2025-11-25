<?php
/**
 * Plugin Name: Vygen Buy Me a Coffee Multilingual
 * Plugin URI: https://vygen.be
 * Description: Display a Buy Me a Coffee button with multilingual support via Polylang (FR/EN)
 * Version: 1.1.0
 * Author: Jimmy - Vygen Solutions
 * Author URI: https://vygen.be
 * Text Domain: vygen-bmac
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 */

// Prevent direct access to this file
if (!defined('ABSPATH')) {
    exit;
}

// Define constants
define('VYGEN_BMAC_VERSION', '1.1.0');
define('VYGEN_BMAC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('VYGEN_BMAC_PLUGIN_URL', plugin_dir_url(__FILE__));

class Vygen_BMAC_Multilingual {
    
    public function __construct() {
        // Hook for settings page
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // Hook for shortcode
        add_shortcode('vygen_coffee', array($this, 'render_coffee_button'));
        
        // Hook for loading styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
        
        // Hook for automatic display on posts (if enabled)
        if (get_option('vygen_bmac_auto_display', '0') === '1') {
            add_filter('the_content', array($this, 'auto_display_on_posts'), 999);
        }
    }
    
    /**
     * Add menu to WordPress admin
     */
    public function add_admin_menu() {
        add_options_page(
            'Buy Me a Coffee Settings',
            'Buy Me a Coffee',
            'manage_options',
            'vygen-bmac-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Register settings with sanitization
     */
    public function register_settings() {
        register_setting('vygen_bmac_settings', 'vygen_bmac_url_fr', array(
            'sanitize_callback' => array($this, 'sanitize_url')
        ));
        register_setting('vygen_bmac_settings', 'vygen_bmac_url_en', array(
            'sanitize_callback' => array($this, 'sanitize_url')
        ));
        register_setting('vygen_bmac_settings', 'vygen_bmac_text_fr', array(
            'sanitize_callback' => 'sanitize_textarea_field'
        ));
        register_setting('vygen_bmac_settings', 'vygen_bmac_text_en', array(
            'sanitize_callback' => 'sanitize_textarea_field'
        ));
        register_setting('vygen_bmac_settings', 'vygen_bmac_button_text_fr', array(
            'sanitize_callback' => 'sanitize_text_field'
        ));
        register_setting('vygen_bmac_settings', 'vygen_bmac_button_text_en', array(
            'sanitize_callback' => 'sanitize_text_field'
        ));
        register_setting('vygen_bmac_settings', 'vygen_bmac_auto_display', array(
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => '0'
        ));
    }
    
    /**
     * Sanitize checkbox (security)
     */
    public function sanitize_checkbox($input) {
        return ($input === '1' || $input === 1 || $input === true) ? '1' : '0';
    }
    
    /**
     * Sanitize and validate Buy Me a Coffee URLs
     */
    public function sanitize_url($url) {
        // If empty, accept
        if (empty($url)) {
            return '';
        }
        
        // Clean the URL
        $url = esc_url_raw($url);
        
        // Verify it's a buymeacoffee.com URL
        $parsed = parse_url($url);
        
        if (!isset($parsed['host'])) {
            add_settings_error(
                'vygen_bmac_url',
                'invalid_url',
                '⚠️ Invalid URL. Please enter a valid URL.',
                'error'
            );
            return '';
        }
        
        // Accept buymeacoffee.com and www.buymeacoffee.com
        $allowed_hosts = array('buymeacoffee.com', 'www.buymeacoffee.com');
        
        if (!in_array($parsed['host'], $allowed_hosts)) {
            add_settings_error(
                'vygen_bmac_url',
                'invalid_domain',
                '⚠️ Only Buy Me a Coffee URLs (buymeacoffee.com) are allowed for security reasons.',
                'error'
            );
            return '';
        }
        
        return $url;
    }
    
    /**
     * Display settings page
     */
    public function render_settings_page() {
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        ?>
        <div class="wrap">
            <h1>⚙️ Buy Me a Coffee - Multilingual Configuration</h1>
            <p>Configure your Buy Me a Coffee links for each language (Polylang FR/EN)</p>
            
            <?php settings_errors(); ?>
            
            <form method="post" action="options.php">
                <?php settings_fields('vygen_bmac_settings'); ?>
                <?php do_settings_sections('vygen_bmac_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th colspan="2"><h2>🇫🇷 French Version</h2></th>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="vygen_bmac_url_fr">Buy Me a Coffee URL (FR)</label>
                        </th>
                        <td>
                            <input type="url" 
                                   id="vygen_bmac_url_fr" 
                                   name="vygen_bmac_url_fr" 
                                   value="<?php echo esc_attr(get_option('vygen_bmac_url_fr', '')); ?>" 
                                   class="regular-text"
                                   placeholder="https://buymeacoffee.com/jimmyvideos">
                            <p class="description">Example: https://buymeacoffee.com/jimmyvideos</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="vygen_bmac_text_fr">Introduction text (FR)</label>
                        </th>
                        <td>
                            <textarea id="vygen_bmac_text_fr" 
                                      name="vygen_bmac_text_fr" 
                                      rows="3" 
                                      class="large-text"
                                      placeholder="Cet article vous a aidé ? Soutenez mon travail ☕"><?php echo esc_textarea(get_option('vygen_bmac_text_fr', 'Cet article vous a aidé ? Soutenez mon travail ☕')); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="vygen_bmac_button_text_fr">Button text (FR)</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="vygen_bmac_button_text_fr" 
                                   name="vygen_bmac_button_text_fr" 
                                   value="<?php echo esc_attr(get_option('vygen_bmac_button_text_fr', 'Offrir un café ☕')); ?>" 
                                   class="regular-text">
                        </td>
                    </tr>
                    
                    <tr>
                        <th colspan="2"><h2>🇬🇧 English Version</h2></th>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="vygen_bmac_url_en">Buy Me a Coffee URL (EN)</label>
                        </th>
                        <td>
                            <input type="url" 
                                   id="vygen_bmac_url_en" 
                                   name="vygen_bmac_url_en" 
                                   value="<?php echo esc_attr(get_option('vygen_bmac_url_en', '')); ?>" 
                                   class="regular-text"
                                   placeholder="https://buymeacoffee.com/jimmyvideos">
                            <p class="description">Example: https://buymeacoffee.com/jimmyvideos</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="vygen_bmac_text_en">Introduction text (EN)</label>
                        </th>
                        <td>
                            <textarea id="vygen_bmac_text_en" 
                                      name="vygen_bmac_text_en" 
                                      rows="3" 
                                      class="large-text"
                                      placeholder="Did this article help you? Support my work ☕"><?php echo esc_textarea(get_option('vygen_bmac_text_en', 'Did this article help you? Support my work ☕')); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="vygen_bmac_button_text_en">Button text (EN)</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="vygen_bmac_button_text_en" 
                                   name="vygen_bmac_button_text_en" 
                                   value="<?php echo esc_attr(get_option('vygen_bmac_button_text_en', 'Buy me a coffee ☕')); ?>" 
                                   class="regular-text">
                        </td>
                    </tr>
                </table>
                
                <hr style="margin: 30px 0;">
                
                <h2>⚙️ Display Options</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="vygen_bmac_auto_display">Automatic display</label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" 
                                       id="vygen_bmac_auto_display" 
                                       name="vygen_bmac_auto_display" 
                                       value="1"
                                       <?php checked(get_option('vygen_bmac_auto_display', '0'), '1'); ?>>
                                <strong>Automatically display at the end of each post</strong>
                            </label>
                            <p class="description">
                                If enabled, the Buy Me a Coffee button will automatically display at the end of all your posts. 
                                It will NOT display on static pages.<br>
                                💡 <em>If disabled, you will need to use the <code>[vygen_coffee]</code> shortcode manually.</em>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button('💾 Save Settings'); ?>
            </form>
            
            <hr>
            
            <h2>📋 Usage</h2>
            <p>Use the following shortcode in your posts or footer:</p>
            <code style="background: #f0f0f0; padding: 10px; display: inline-block; font-size: 14px;">[vygen_coffee]</code>
            <p>The plugin automatically detects the active language (Polylang) and displays the appropriate content.</p>
        </div>
        <?php
    }
    
    /**
     * Load CSS styles
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'vygen-bmac-style',
            VYGEN_BMAC_PLUGIN_URL . 'assets/style.css',
            array(),
            VYGEN_BMAC_VERSION
        );
    }
    
    /**
     * Detect current language (Polylang)
     */
    private function get_current_language() {
        // If Polylang is active
        if (function_exists('pll_current_language')) {
            return pll_current_language();
        }
        
        // Fallback to French by default
        return 'fr';
    }
    
    /**
     * Render the Buy Me a Coffee button
     */
    public function render_coffee_button($atts) {
        $lang = $this->get_current_language();
        
        // Get options based on language
        if ($lang === 'en') {
            $url = get_option('vygen_bmac_url_en', '');
            $text = get_option('vygen_bmac_text_en', 'Did this article help you? Support my work ☕');
            $button_text = get_option('vygen_bmac_button_text_en', 'Buy me a coffee ☕');
        } else {
            // Fallback to French by default
            $url = get_option('vygen_bmac_url_fr', '');
            $text = get_option('vygen_bmac_text_fr', 'Cet article vous a aidé ? Soutenez mon travail ☕');
            $button_text = get_option('vygen_bmac_button_text_fr', 'Offrir un café ☕');
        }
        
        // If no URL configured, display nothing
        if (empty($url)) {
            return '';
        }
        
        // Double security check: verify URL is Buy Me a Coffee
        $parsed = parse_url($url);
        if (!isset($parsed['host']) || !in_array($parsed['host'], array('buymeacoffee.com', 'www.buymeacoffee.com'))) {
            return '<!-- Vygen BMAC: Invalid or insecure URL -->';
        }
        
        // Sanitize all outputs
        $url = esc_url($url);
        $text = wp_kses_post($text); // Allow basic HTML like <strong>, <em>
        $button_text = sanitize_text_field($button_text);
        
        // Generate HTML
        ob_start();
        ?>
        <div class="vygen-bmac-container">
            <div class="vygen-bmac-content">
                <p class="vygen-bmac-text"><?php echo $text; ?></p>
                <a href="<?php echo $url; ?>" 
                   class="vygen-bmac-button" 
                   target="_blank" 
                   rel="noopener noreferrer nofollow">
                    <?php echo esc_html($button_text); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Automatic display on posts (if enabled)
     */
    public function auto_display_on_posts($content) {
        // Verify we're on a post (not a page)
        if (is_single() && !is_page() && get_post_type() === 'post') {
            // Add button at the end of content
            $content .= $this->render_coffee_button(array());
        }
        
        return $content;
    }
}

// Initialize the plugin
new Vygen_BMAC_Multilingual();
