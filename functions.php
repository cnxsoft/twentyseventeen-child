<?php
function my_theme_enqueue_styles() {
    $parent_style = 'parent-style'; // This is 'twentyfifteen-style' for the Twenty Fifteen theme.
    wp_enqueue_style( $parent_style, get_template_directory_uri() . '/style.css' );
}
add_action( 'wp_enqueue_scripts', 'my_theme_enqueue_styles' );

/* JLA - Set excerpts length to 150 words */
function custom_excerpt_length( $length ) {
	return 150;
}
add_filter( 'excerpt_length', 'custom_excerpt_length', 999 );

function catch_that_image() {
  global $post, $posts;
  $first_img = '';
  ob_start();
  ob_end_clean();
  $output = preg_match_all('/<img.+src=[\'"]([^\'"]+)[\'"].*>/i', $post->post_content, $matches);
  if ($output) {
    $first_img = $matches [1] [0];
  }
  if(empty($first_img)){ //Defines a default image
    $first_img = "/images/default.jpg";
  }
  return $first_img;
}

add_filter('document_title_parts', 'dq_override_post_title', 10);
function dq_override_post_title($title){
   // change title for singular blog post
    if( is_singular( 'post' ) ){
        $title['site'] = ''; //optional
    } else {
        $title['tagline'] = '';
    }
    return $title;
}
/* Remove Continue reading link */
function twentyseventeen_excerpt_more_child( $link ) {
        return ' [...]';
}
add_filter( 'excerpt_more', 'twentyseventeen_excerpt_more_child', 999);

/* Add nofollow to link to comments */
function add_nofollow_to_comments_popup_link () {
	return ' rel="nofollow"';
}
add_filter ( 'comments_popup_link_attributes', 'add_nofollow_to_comments_popup_link' ); 

/* Preload first image to please PageSpeed - Disabled since I can't find how to generate the proper URL   
function preload_first_image() {
  if (!is_feed() && is_singular() && has_post_thumbnail()) {
    global $post;
  
    $image_id = get_post_thumbnail_id($post->ID);
    $image_url = wp_get_attachment_image_src($image_id, 'medium')[0];
    
    echo '<link rel="preload" href="' . $image_url . '" as="image">';
  }
}
add_action('wp_head', 'preload_first_image');
*/


/* Disable BIG image scaling introduced in WP 5.3 */
add_filter( 'big_image_size_threshold', '__return_false' );


/* Enable shortcodes in widgets */
add_filter( 'widget_text', 'shortcode_unautop');
add_filter( 'widget_text', 'do_shortcode', 11);

/* Trim description for OG plugin */
add_filter( 'og_og_description_value', function( $value ) {
    return wp_trim_words( $value );
});

/* Let Contributor Role to Upload Media */
if ( current_user_can('contributor') && !current_user_can('upload_files') )
    add_action('admin_init', 'allow_contributor_uploads');
function allow_contributor_uploads() {
    $contributor = get_role('contributor');
    $contributor->add_cap('upload_files');
}

/* display featured post thumbnails in WordPress feeds */
add_filter( 'the_excerpt_rss', 'cnx_ThumbnailsFeeds' );
add_filter( 'the_content_feed', 'cnx_ThumbnailsFeeds' );
function cnx_ThumbnailsFeeds( $content ) {
  global $post;
  if( is_feed() ) {
    if ( has_post_thumbnail( $post->ID ) ){
      $prepend = '<div>' . get_the_post_thumbnail( $post->ID, 'medium', array( 'style' => 'margin-bottom: 10px;' ) ) . '</div>';
      $content = $prepend . $content;
    }
  }
  return $content;
}

/* Move pagination before author box, related content... */
add_filter( 'the_content', function( $content ) {
    return $content . wp_link_pages( array( 'echo' => FALSE ) );
}, -1 ); // Lower number = higher priority.


/* Do not display categories in footer, only tags */
/**
     * Prints HTML with meta information for the categories, tags and comments.
     */
    function twentyseventeen_entry_footer() {

        /* translators: used between list items, there is a space after the comma */
        $separate_meta = __( ', ', 'twentyseventeen' );

        // Get Tags for posts.
        $tags_list = get_the_tag_list( '', $separate_meta );

        // We don't want to output .entry-footer if it will be empty, so make sure its not.
        if ( ( $tags_list ) || get_edit_post_link() ) {

            echo '<footer class="entry-footer">';

            if ( 'post' === get_post_type() ) {
               if ( $tags_list ) {
                    echo '<span class="cat-tags-links">';

                    if ( $tags_list && ! is_wp_error( $tags_list ) ) {
                        echo '<span class="tags-links">' . twentyseventeen_get_svg( array( 'icon' => 'hashtag' ) ) . '<span class="screen-reader-text">' . __( 'Tags', 'twentyseventeen' ) . '</span>' . $tags_list . '</span>';
                    }

                    echo '</span>';
                }
            }

            twentyseventeen_edit_link();

            echo '</footer> <!-- .entry-footer -->';
        } 

  if (function_exists('adrotate_group') || function_exists('yarpp_related')) {
    echo '<footer id="entry-subFooter" class="one">';
    if(function_exists('adrotate_group')) {
      echo '<div class="one-half">';
      if (!wp_is_mobile()) {
        echo adrotate_group(4);
      } else {
	 if ( function_exists( 'amp_is_request' ) &&  amp_is_request() ) {
             echo adrotate_group(14);
         } else {
             echo adrotate_group(12);
	 }
      }
      echo '</div>';
    } 
    if(function_exists('yarpp_related')) {
      echo '<div class="one-half">';
      yarpp_related(array('post_type' => 'post'));
      echo '</div>'; 
    }
    echo '</footer>';
  }
}

/**
 * Remove dashicons CSS from the page, only load if user is logged in
 */
function dashicons_admin_only() {
    if(!is_user_logged_in()) {
        global $wp_styles;
        wp_dequeue_style('dashicons');
        $wp_styles->registered['dashicons']->src = '';
    }
}
add_action( 'wp_print_styles', 'dashicons_admin_only' );

/* Delay Cookie banner */
function wt_cli_defer_scripts( $tag, $handle, $src ) {
	$defer = array( 
	  'cookie-law-info',
	);
	if ( in_array( $handle, $defer ) ) {
	   return '<script src="' . $src . '" id="'.$handle.'-js" defer="defer"></script>' . "\n";
	}
	return $tag;
} 
add_filter( 'script_loader_tag', 'wt_cli_defer_scripts', 10, 3 );

/* Titles of tag pages start with News about */
add_filter( 'get_the_archive_title', function ($title) {    
        if ( is_tag() ) {    
            $title = single_tag_title( '', false );    
        }
        return $title;    
    });

/* Only show AMP page (Standard) to mobile clients */
/* add_filter( 'option_amp-options', function ( $value ) {
	if ( wp_is_mobile() ) {
		$value['theme_support'] = 'standard';
	}
	return $value;
}, 99999 ); */

/* Disable Libre Franklin Google font */
/* Remove Google Fonts from being imported from Google:
 * This will remove Franklin Libre and any other Google fonts
 * imported from the partent theme.
 * https://codex.wordpress.org/Function_Reference/wp_dequeue_style
 * */

add_action( 'wp_print_styles', 'remove_google_fonts', 1);
function remove_google_fonts() {
   wp_dequeue_style( 'twentyseventeen-fonts' );
}
/* A child theme's functions.php runs before the parent.
 * To remove a filter you have to run it later during init
 * */
function remove_google_fonts_preconnect() {
    remove_filter('wp_resource_hints', 'twentyseventeen_resource_hints');
}
add_filter('init', 'remove_google_fonts_preconnect');


/* Disable prefetch of Google Fonts API and s.w.org
 * https://wordpress.org/support/topic/remove-the-new-dns-prefetch-code/
 * https://developer.wordpress.org/reference/functions/wp_resource_hints/
 * Remove broken call to Google API
 * Remove call to WordPress.org for Emoji support
 * Remove it one step after the fonts '2'
 * */
remove_action( 'wp_head', 'wp_resource_hints', 2 );

/* Remove Parent Theme's editor style that imports the Google Fonts API
 * */
add_action( 'admin_init', 'my_remove_parent_styles' );
function my_remove_parent_styles() {
        remove_editor_styles();
}

/* Convert Gravatar profile photo to WebP for performance */
function use_webp_public_service($avatar) {
	$avatar = str_replace(array("www.gravatar.com", "0.gravatar.com", "1.gravatar.com", "2.gravatar.com"), "secure.gravatar.com", $avatar);
    $avatar = str_replace("https://secure.gravatar.com", "https://gravatar.webp.se", $avatar);
	return $avatar;
}
add_filter('get_avatar', 'use_webp_public_service');

/* Limit the number of sitemap entries for Yoast SEO */
function max_entries_per_sitemap() {
    return 100;
}
add_filter( 'wpseo_sitemap_entries_per_page', 'max_entries_per_sitemap' );

/*  Add Author Tracking */
// Determine author name (reusable function)
function get_wp_author_name() {
    $author_name = '';
    if (is_single() || is_page()) {
        global $post;
        $author_name = get_the_author_meta('display_name', $post->post_author);
    } elseif (is_author()) {
        $author_name = get_queried_object()->display_name; // For author archives
    }
    return !empty($author_name) ? $author_name : '';
}

// For standard pages: Inject gtag call directly
add_action('wp_head', function() {
    if (!is_amp_endpoint()) { // Avoid AMP pages
        $author_name = get_wp_author_name();
        if (!empty($author_name)) {
            ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof gtag !== 'undefined') {
                    gtag('set', 'author_name', '<?php echo esc_js($author_name); ?>');
                    gtag('event', 'page_view', {
                        'author_name': '<?php echo esc_js($author_name); ?>'
                    });
                }
            });
            </script>
            <?php
        }
    }
});

// For AMP pages: Use Site Kit's AMP gtag filter to add author_name
add_filter('googlesitekit_amp_gtag_opt', function($options) {
    $author_name = get_wp_author_name();
    if (!empty($author_name)) {
        $options['author_name'] = $author_name; // Add as a global parameter
        return $options;
    }
    return $options;
});

// Admins, contributors, authors must login before commenting. This is used to prevent spam comments from impersonators
function cnx_protected_email_check($email) {
    $protected_roles = ['administrator', 'editor', 'author', 'contributor'];
    $email = trim($email);
    if (is_user_logged_in() || $email === '') {
        return false;
    }
    $user = get_user_by('email', $email);
    return $user && array_intersect($protected_roles, (array) $user->roles);
}

// wpDiscuz (AJAX) - return a JSON error the JS can display
add_action('wpdiscuz_before_comment_post', function () {
    $email = isset($_POST['wc_email']) ? sanitize_email(wp_unslash($_POST['wc_email'])) : '';
    if (cnx_protected_email_check($email)) {
        wp_send_json_error('This email address belongs to a site team member. Please log in to comment, or use a different email address.');
    }
});

// Standard WordPress comment form (non-AJAX)
add_filter('preprocess_comment', function ($commentdata) {
    if (cnx_protected_email_check($commentdata['comment_author_email'])) {
        wp_die(
            'This email address belongs to a site team member. Please <a href="' . esc_url(wp_login_url(get_permalink($commentdata['comment_post_ID']))) . '">log in</a> to comment, or use a different email address.',
            'Login required',
            ['response' => 403, 'back_link' => true]
        );
    }
    return $commentdata;
});

// Remove ?p= from HTML since we perform a managed challenge (CloudFlare) on these
remove_action('wp_head', 'wp_shortlink_wp_head', 10);
remove_action('template_redirect', 'wp_shortlink_header', 11);

// Prevent saving posts with ChatGPT UTM code
add_filter('wp_insert_post_data', function ($data) {
    // Only act on saves from the Classic Editor screen
    if (($_POST['action'] ?? '') !== 'editpost' || $data['post_type'] !== 'post'
        || $data['post_status'] === 'inherit') {
        return $data;
    }

    $forbidden = ['badword', 'another phrase']; // your list

    $raw = wp_unslash($data['post_title'] . ' ' . $data['post_content'] . ' ' . $data['post_excerpt']);
    $errors = [];

    // Links: blocked for everyone
    if (stripos($raw, 'utm_source=chatgpt.com') !== false) {
        $errors[] = 'utm_source=chatgpt.com';
    }

    // Words: editors and admins are exempt
    if (!current_user_can('edit_others_posts')) {
        $text = wp_strip_all_tags($raw);
        foreach ($forbidden as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/iu', $text)) {
                $errors[] = $word;
            }
        }
    }

    if ($errors) {
        wp_die('Not saved. Please remove: ' . esc_html(implode(', ', $errors)),
            'Save blocked', ['response' => 400, 'back_link' => true]);
    }
    return $data;
}, 10, 1);
?>
