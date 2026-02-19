<?php
/**
 * Plugin Name: Quote Slideshow
 * Description: Display text quotes in a beautiful slideshow using a shortcode.
 * Version: 0.1.3
 * Author: Michel Romero
 * License: GPL2
 * Text Domain: quote-slideshow
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ─────────────────────────────────────────
   0. Load translations
───────────────────────────────────────── */
function qs_load_textdomain() {
    load_plugin_textdomain(
        'quote-slideshow',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages'
    );
}
add_action( 'init', 'qs_load_textdomain' );


/* ─────────────────────────────────────────
   1. Custom Post Type: qs_quote
───────────────────────────────────────── */
function qs_register_post_type() {
    register_post_type( 'qs_quote', [
        'labels' => [
            'name'          => __( 'Quotes',           'quote-slideshow' ),
            'singular_name' => __( 'Quote',            'quote-slideshow' ),
            'add_new_item'  => __( 'Add New Quote',    'quote-slideshow' ),
            'edit_item'     => __( 'Edit Quote',       'quote-slideshow' ),
            'new_item'      => __( 'New Quote',        'quote-slideshow' ),
            'view_item'     => __( 'View Quote',       'quote-slideshow' ),
            'search_items'  => __( 'Search Quotes',    'quote-slideshow' ),
            'not_found'     => __( 'No quotes found.', 'quote-slideshow' ),
            'menu_name'     => __( 'Quotes',           'quote-slideshow' ),
        ],
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => true,
        'menu_icon'    => 'dashicons-format-quote',
        'supports'     => [ 'title' ],
    ]);
}
add_action( 'init', 'qs_register_post_type' );


/* ─────────────────────────────────────────
   2. Meta Box: Author & Tag
───────────────────────────────────────── */
function qs_add_meta_boxes() {
    add_meta_box(
        'qs_meta',
        __( 'Quote Details', 'quote-slideshow' ),
        'qs_meta_box_html',
        'qs_quote',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'qs_add_meta_boxes' );

function qs_meta_box_html( $post ) {
    wp_nonce_field( 'qs_save_meta', 'qs_nonce' );
    $author = get_post_meta( $post->ID, '_qs_author', true );
    $tag    = get_post_meta( $post->ID, '_qs_tag',    true );
    ?>
    <p>
        <label for="qs_author">
            <strong><?php esc_html_e( 'Attribution', 'quote-slideshow' ); ?></strong>
            <?php esc_html_e( '(person or source)', 'quote-slideshow' ); ?>
        </label><br>
        <input type="text" id="qs_author" name="qs_author"
               value="<?php echo esc_attr( $author ); ?>"
               style="width:100%;margin-top:4px;"
               placeholder="<?php esc_attr_e( 'e.g. Albert Einstein', 'quote-slideshow' ); ?>">
    </p>
    <p>
        <label for="qs_tag">
            <strong><?php esc_html_e( 'Tag / Group', 'quote-slideshow' ); ?></strong>
            <?php esc_html_e( '(optional — used to filter with the shortcode)', 'quote-slideshow' ); ?>
        </label><br>
        <input type="text" id="qs_tag" name="qs_tag"
               value="<?php echo esc_attr( $tag ); ?>"
               style="width:100%;margin-top:4px;"
               placeholder="<?php esc_attr_e( 'e.g. motivation', 'quote-slideshow' ); ?>">
    </p>
    <?php
}

function qs_save_meta( $post_id ) {
    if ( ! isset( $_POST['qs_nonce'] ) || ! wp_verify_nonce( $_POST['qs_nonce'], 'qs_save_meta' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    if ( isset( $_POST['qs_author'] ) )
        update_post_meta( $post_id, '_qs_author', sanitize_text_field( $_POST['qs_author'] ) );
    if ( isset( $_POST['qs_tag'] ) )
        update_post_meta( $post_id, '_qs_tag', sanitize_text_field( $_POST['qs_tag'] ) );
}
add_action( 'save_post_qs_quote', 'qs_save_meta' );


/* ─────────────────────────────────────────
   3. Settings — defaults & registration
───────────────────────────────────────── */
function qs_get_settings() {
    $defaults = [
        // Behaviour
        'enabled'      => 1,
        'order'        => 'random',
        'count'        => 10,
        'autoplay'     => 5000,
        'tag'          => '',
        // Appearance
        'theme'        => 'dark',
        'bg_color'     => '',       // empty = use theme default
        'text_color'   => '',
        'accent_color' => '',
        'max_width'    => '760px',
        'quote_align'  => 'center',
        'author_align' => 'center',
    ];
    return wp_parse_args( get_option( 'qs_settings', [] ), $defaults );
}

function qs_register_settings() {
    register_setting( 'qs_settings_group', 'qs_settings', 'qs_sanitize_settings' );
}
add_action( 'admin_init', 'qs_register_settings' );

function qs_sanitize_settings( $input ) {
    $clean = [];

    // Behaviour
    $clean['enabled']      = ! empty( $input['enabled'] ) ? 1 : 0;
    $clean['order']        = in_array( $input['order']   ?? '', [ 'random', 'newest', 'oldest' ] ) ? $input['order']  : 'random';
    $clean['count']        = max( 0, intval( $input['count']    ?? 10   ) );
    $clean['autoplay']     = max( 0, intval( $input['autoplay'] ?? 5000 ) );
    $clean['tag']          = sanitize_text_field( $input['tag'] ?? '' );

    // Appearance
    $clean['theme']        = in_array( $input['theme'] ?? '', [ 'dark', 'light' ] ) ? $input['theme'] : 'dark';
    $clean['bg_color']     = sanitize_hex_color( $input['bg_color']     ?? '' ) ?: '';
    $clean['text_color']   = sanitize_hex_color( $input['text_color']   ?? '' ) ?: '';
    $clean['accent_color'] = sanitize_hex_color( $input['accent_color'] ?? '' ) ?: '';
    $clean['max_width']    = sanitize_text_field( $input['max_width']   ?? '760px' );
    $clean['quote_align']  = in_array( $input['quote_align']  ?? '', [ 'left', 'center', 'right' ] ) ? $input['quote_align']  : 'center';
    $clean['author_align'] = in_array( $input['author_align'] ?? '', [ 'left', 'center', 'right' ] ) ? $input['author_align'] : 'center';

    return $clean;
}


/* ─────────────────────────────────────────
   4. Settings page
───────────────────────────────────────── */
function qs_add_settings_page() {
    add_submenu_page(
        'edit.php?post_type=qs_quote',
        __( 'Slideshow Settings', 'quote-slideshow' ),
        __( 'Settings',           'quote-slideshow' ),
        'manage_options',
        'qs-settings',
        'qs_settings_page_html'
    );
}
add_action( 'admin_menu', 'qs_add_settings_page' );

function qs_settings_page_html() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    if ( isset( $_GET['settings-updated'] ) ) {
        add_settings_error( 'qs_messages', 'qs_saved',
            __( 'Settings saved.', 'quote-slideshow' ), 'updated' );
    }
    settings_errors( 'qs_messages' );

    $s = qs_get_settings();

    // Helper: render an alignment picker (3 buttons: left / center / right)
    $alignment_picker = function( $name, $value ) {
        $options = [ 'left' => '&#8676;', 'center' => '&#8644;', 'right' => '&#8677;' ];
        $labels  = [
            'left'   => __( 'Left',   'quote-slideshow' ),
            'center' => __( 'Center', 'quote-slideshow' ),
            'right'  => __( 'Right',  'quote-slideshow' ),
        ];
        echo '<div style="display:flex;gap:4px;">';
        foreach ( $options as $opt => $icon ) {
            $checked = $value === $opt ? 'checked' : '';
            printf(
                '<label style="cursor:pointer;padding:4px 10px;border:1px solid #ccc;border-radius:3px;background:%s;" title="%s">
                    <input type="radio" name="qs_settings[%s]" value="%s" %s style="display:none;"> %s
                 </label>',
                $value === $opt ? '#2271b1' : '#fff',
                esc_attr( $labels[ $opt ] ),
                esc_attr( $name ),
                esc_attr( $opt ),
                $checked,
                esc_html( $labels[ $opt ] )
            );
        }
        echo '</div>';
        // Inline JS to highlight the selected button without a page reload
        echo '<script>
        (function(){
            var wrap = document.currentScript.previousElementSibling;
            wrap.querySelectorAll("label").forEach(function(lbl){
                lbl.addEventListener("click", function(){
                    wrap.querySelectorAll("label").forEach(function(l){ l.style.background="#fff"; l.style.color=""; });
                    lbl.style.background="#2271b1"; lbl.style.color="#fff";
                });
            });
        })();
        </script>';
    };
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <p style="color:#666;">
            <?php esc_html_e( 'These settings control the slideshow injected before the footer and serve as defaults for the [quote_slideshow] shortcode.', 'quote-slideshow' ); ?>
        </p>

        <form method="post" action="options.php">
            <?php settings_fields( 'qs_settings_group' ); ?>

            <!-- ── Behaviour ────────────────────────────────── -->
            <h2><?php esc_html_e( 'Behaviour', 'quote-slideshow' ); ?></h2>
            <table class="form-table" role="presentation">

                <tr>
                    <th scope="row"><?php esc_html_e( 'Show before footer', 'quote-slideshow' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="qs_settings[enabled]"
                                   value="1" <?php checked( 1, $s['enabled'] ); ?>>
                            <?php esc_html_e( 'Automatically inject the slideshow before the footer', 'quote-slideshow' ); ?>
                        </label>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="qs_order"><?php esc_html_e( 'Order', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <select id="qs_order" name="qs_settings[order]">
                            <option value="random" <?php selected( $s['order'], 'random' ); ?>><?php esc_html_e( 'Random',       'quote-slideshow' ); ?></option>
                            <option value="newest" <?php selected( $s['order'], 'newest' ); ?>><?php esc_html_e( 'Newest first', 'quote-slideshow' ); ?></option>
                            <option value="oldest" <?php selected( $s['order'], 'oldest' ); ?>><?php esc_html_e( 'Oldest first', 'quote-slideshow' ); ?></option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="qs_count"><?php esc_html_e( 'Number of quotes', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <input type="number" id="qs_count" name="qs_settings[count]"
                               value="<?php echo esc_attr( $s['count'] ); ?>"
                               min="0" step="1" style="width:80px;">
                        <p class="description"><?php esc_html_e( 'Set to 0 to show all published quotes.', 'quote-slideshow' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="qs_autoplay"><?php esc_html_e( 'Autoplay interval (ms)', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <input type="number" id="qs_autoplay" name="qs_settings[autoplay]"
                               value="<?php echo esc_attr( $s['autoplay'] ); ?>"
                               min="0" step="500" style="width:100px;">
                        <p class="description"><?php esc_html_e( 'Milliseconds between slides. Set to 0 to disable autoplay.', 'quote-slideshow' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="qs_tag"><?php esc_html_e( 'Filter by tag', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <input type="text" id="qs_tag" name="qs_settings[tag]"
                               value="<?php echo esc_attr( $s['tag'] ); ?>"
                               style="width:200px;"
                               placeholder="<?php esc_attr_e( 'e.g. motivation', 'quote-slideshow' ); ?>">
                        <p class="description"><?php esc_html_e( 'Leave blank to show quotes from all tags.', 'quote-slideshow' ); ?></p>
                    </td>
                </tr>

            </table>

            <!-- ── Appearance ───────────────────────────────── -->
            <h2><?php esc_html_e( 'Appearance', 'quote-slideshow' ); ?></h2>
            <table class="form-table" role="presentation">

                <tr>
                    <th scope="row"><label for="qs_theme"><?php esc_html_e( 'Base theme', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <select id="qs_theme" name="qs_settings[theme]">
                            <option value="dark"  <?php selected( $s['theme'], 'dark'  ); ?>><?php esc_html_e( 'Dark',  'quote-slideshow' ); ?></option>
                            <option value="light" <?php selected( $s['theme'], 'light' ); ?>><?php esc_html_e( 'Light', 'quote-slideshow' ); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e( 'Used when no custom colors are set below.', 'quote-slideshow' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="qs_bg_color"><?php esc_html_e( 'Background color', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <input type="color" id="qs_bg_color" name="qs_settings[bg_color]"
                               value="<?php echo esc_attr( $s['bg_color'] ?: ( $s['theme'] === 'light' ? '#f9f7f2' : '#1a1a2e' ) ); ?>">
                        <button type="button" class="button button-small qs-clear-color" data-target="qs_bg_color">
                            <?php esc_html_e( 'Reset', 'quote-slideshow' ); ?>
                        </button>
                        <p class="description"><?php esc_html_e( 'Leave at theme default or pick a custom color.', 'quote-slideshow' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="qs_text_color"><?php esc_html_e( 'Text color', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <input type="color" id="qs_text_color" name="qs_settings[text_color]"
                               value="<?php echo esc_attr( $s['text_color'] ?: ( $s['theme'] === 'light' ? '#2c2c3a' : '#e8e8f0' ) ); ?>">
                        <button type="button" class="button button-small qs-clear-color" data-target="qs_text_color">
                            <?php esc_html_e( 'Reset', 'quote-slideshow' ); ?>
                        </button>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="qs_accent_color"><?php esc_html_e( 'Accent color', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <input type="color" id="qs_accent_color" name="qs_settings[accent_color]"
                               value="<?php echo esc_attr( $s['accent_color'] ?: '#888888' ); ?>">
                        <button type="button" class="button button-small qs-clear-color" data-target="qs_accent_color">
                            <?php esc_html_e( 'Reset', 'quote-slideshow' ); ?>
                        </button>
                        <p class="description"><?php esc_html_e( 'Used for the navigation buttons and dots.', 'quote-slideshow' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="qs_max_width"><?php esc_html_e( 'Max width', 'quote-slideshow' ); ?></label></th>
                    <td>
                        <input type="text" id="qs_max_width" name="qs_settings[max_width]"
                               value="<?php echo esc_attr( $s['max_width'] ); ?>"
                               style="width:120px;" placeholder="760px">
                        <p class="description"><?php esc_html_e( 'Any valid CSS value: 760px, 80%, 60rem…', 'quote-slideshow' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><?php esc_html_e( 'Quote alignment', 'quote-slideshow' ); ?></th>
                    <td><?php $alignment_picker( 'quote_align', $s['quote_align'] ); ?></td>
                </tr>

                <tr>
                    <th scope="row"><?php esc_html_e( 'Author alignment', 'quote-slideshow' ); ?></th>
                    <td><?php $alignment_picker( 'author_align', $s['author_align'] ); ?></td>
                </tr>

            </table>

            <?php submit_button( __( 'Save Settings', 'quote-slideshow' ) ); ?>
        </form>
    </div>

    <script>
    // Highlight selected alignment buttons on page load
    document.querySelectorAll('.form-table input[type="radio"]:checked').forEach(function(radio) {
        radio.closest('label').style.background = '#2271b1';
        radio.closest('label').style.color = '#fff';
    });
    </script>
    <?php
}


/* ─────────────────────────────────────────
   5. Shortcode  [quote_slideshow]
───────────────────────────────────────── */
function qs_shortcode( $atts ) {
    $s = qs_get_settings();

    $atts = shortcode_atts([
        'tag'          => $s['tag'],
        'count'        => $s['count'],
        'order'        => $s['order'],
        'autoplay'     => $s['autoplay'],
        'theme'        => $s['theme'],
        'bg_color'     => $s['bg_color'],
        'text_color'   => $s['text_color'],
        'accent_color' => $s['accent_color'],
        'max_width'    => $s['max_width'],
        'quote_align'  => $s['quote_align'],
        'author_align' => $s['author_align'],
    ], $atts, 'quote_slideshow' );

    $order   = $atts['order'] === 'oldest' ? 'ASC' : 'DESC';
    $orderby = $atts['order'] === 'random' ? 'rand' : 'date';

    $args = [
        'post_type'      => 'qs_quote',
        'post_status'    => 'publish',
        'posts_per_page' => intval( $atts['count'] ) ?: -1,
        'orderby'        => $orderby,
        'order'          => $order,
    ];

    if ( $atts['tag'] ) {
        $args['meta_query'] = [[
            'key'     => '_qs_tag',
            'value'   => sanitize_text_field( $atts['tag'] ),
            'compare' => '=',
        ]];
    }

    $quotes = get_posts( $args );
    if ( empty( $quotes ) ) {
        return '<p class="qs-empty">' . esc_html__( 'No quotes found.', 'quote-slideshow' ) . '</p>';
    }

    static $instance = 0;
    $instance++;
    $id       = 'qs-slideshow-' . $instance;
    $theme    = $atts['theme'] === 'light' ? 'qs-light' : 'qs-dark';
    $autoplay = intval( $atts['autoplay'] );

    // Build inline custom properties so each slideshow instance can have its own colors
    $css_props = '';
    if ( $atts['bg_color'] )     $css_props .= '--qs-bg:'     . esc_attr( $atts['bg_color'] )     . ';';
    if ( $atts['text_color'] )   $css_props .= '--qs-color:'  . esc_attr( $atts['text_color'] )   . ';';
    if ( $atts['accent_color'] ) $css_props .= '--qs-accent:' . esc_attr( $atts['accent_color'] ) . ';';
    if ( $atts['max_width'] )    $css_props .= '--qs-width:'  . esc_attr( $atts['max_width'] )    . ';';

    $label_controls = esc_attr__( 'Slideshow controls', 'quote-slideshow' );
    $label_dots     = esc_attr__( 'Slides',             'quote-slideshow' );
    $label_prev     = esc_attr__( 'Previous quote',     'quote-slideshow' );
    $label_next     = esc_attr__( 'Next quote',         'quote-slideshow' );

    ob_start();
    ?>
    <div id="<?php echo esc_attr( $id ); ?>"
         class="qs-slideshow <?php echo esc_attr( $theme ); ?>"
         style="<?php echo $css_props; ?>"
         data-autoplay="<?php echo esc_attr( $autoplay ); ?>">

        <div class="qs-track">
            <?php foreach ( $quotes as $i => $q ) :
                $author = get_post_meta( $q->ID, '_qs_author', true );
            ?>
            <div class="qs-slide<?php echo $i === 0 ? ' qs-active' : ''; ?>"
                 aria-hidden="<?php echo $i === 0 ? 'false' : 'true'; ?>">
                <blockquote class="qs-blockquote">
                    <p class="qs-text"
                       style="text-align:<?php echo esc_attr( $atts['quote_align'] ); ?>">
                        <?php echo esc_html( $q->post_title ); ?>
                    </p>
                    <?php if ( $author ) : ?>
                    <footer class="qs-author"
                            style="text-align:<?php echo esc_attr( $atts['author_align'] ); ?>">
                        — <?php echo esc_html( $author ); ?>
                    </footer>
                    <?php endif; ?>
                </blockquote>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="qs-controls" role="group" aria-label="<?php echo $label_controls; ?>">
            <button class="qs-btn qs-prev" aria-label="<?php echo $label_prev; ?>">&#8592;</button>
            <span class="qs-counter"></span>
            <button class="qs-btn qs-next" aria-label="<?php echo $label_next; ?>">&#8594;</button>
        </div>

        <div class="qs-dots" role="tablist" aria-label="<?php echo $label_dots; ?>">
            <?php foreach ( $quotes as $i => $q ) :
                /* translators: %d is the slide number */
                $slide_label = esc_attr( sprintf( __( 'Slide %d', 'quote-slideshow' ), $i + 1 ) );
            ?>
            <button class="qs-dot<?php echo $i === 0 ? ' qs-dot-active' : ''; ?>"
                    role="tab"
                    aria-label="<?php echo $slide_label; ?>"></button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'quote_slideshow', 'qs_shortcode' );


/* ─────────────────────────────────────────
   6. Inject before footer (if enabled)
───────────────────────────────────────── */
function qs_inject_before_footer() {
    $s = qs_get_settings();
    if ( empty( $s['enabled'] ) ) return;
    echo do_shortcode( '[quote_slideshow]' );
}
add_action( 'get_footer', 'qs_inject_before_footer' );


/* ─────────────────────────────────────────
   7. Enqueue CSS & JS (front-end only)
───────────────────────────────────────── */
function qs_enqueue_assets() {
    if ( ! is_admin() ) {
        wp_enqueue_style(
            'quote-slideshow',
            plugin_dir_url( __FILE__ ) . 'quote-slideshow.css',
            [],
            '0.1.3'
        );
        wp_enqueue_script(
            'quote-slideshow',
            plugin_dir_url( __FILE__ ) . 'quote-slideshow.js',
            [],
            '0.1.3',
            true
        );
    }
}
add_action( 'wp_enqueue_scripts', 'qs_enqueue_assets' );
