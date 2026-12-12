<?php
/*
* Plugin Name: WP Booster: Background for Category
* Description: Sets background images for top-level categories. Images are chosen from the WordPress media library. Requires get_top_term() function.
* Version: 1.6
* Author: seojacky
* Author URI: https://t.me/big_jacky
* GitHub Plugin URI: https://github.com/seojacky/background-for-category
* Plugin URI: https://github.com/seojacky/background-for-category
* Text Domain: background-for-category
* License: GPLv2 or later
* License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

/* Exit if accessed directly */
if ( ! defined( 'ABSPATH' ) ) { return; }

define( 'BFC_VERSION', '1.6' );
define( 'BFC_FILE', __FILE__ );
define( 'BFC_DIR', __DIR__ );
define( 'BFC_FOLDER', trailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'BFC_SLUG', 'background-for-category' );

add_action( 'plugins_loaded', function() {
	load_plugin_textdomain( BFC_SLUG, false, dirname( plugin_basename( BFC_FILE ) ) . '/languages/' );
} );

/* Plugin settings links */
add_filter( 'plugin_action_links_' . plugin_basename( BFC_FILE ), function( $links ) {
	$links[] = '<a href="' .
		admin_url( 'admin.php?page=' . BFC_SLUG ) .
		'">' . __( 'Settings' ) . '</a>';
	$links[] = '<a href="https://t.me/big_jacky">' . __( 'Author' ) . '</a>';
	return $links;
} );

/* Plugin extra links */
add_filter( 'plugin_row_meta', function( $links, $file ) {
	if ( plugin_basename( BFC_FILE ) !== $file ) {
		return $links;
	}

	$meta_links = array(
		'<a href="https://github.com/seojacky/background-for-category#readme" target="_blank">' . __( 'FAQ', BFC_SLUG ) . '</a>',
		__( 'Rate us:', BFC_SLUG ) . " <span class='rating-stars'><a href='https://github.com/seojacky/background-for-category' target='_blank' data-rating='5' title='" . __( 'Fantastic!', BFC_SLUG ) . "'><span class='dashicons dashicons-star-filled' style='color:#ffb900 !important;'></span></a><span>",
	);

	return array_merge( $links, $meta_links );
}, 10, 2 );


/**
 * Admin notice if get_top_term() is missing
 */
add_action( 'admin_notices', 'background_for_category_admin_notice' );

function background_for_category_admin_notice() {
	if ( function_exists( 'get_top_term' ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<strong>Background for Category:</strong>
			<?php esc_html_e( 'Функция', BFC_SLUG ); ?> <code>get_top_term()</code> <?php esc_html_e( 'не найдена. Фоны для рубрик и постов работать не будут. Добавьте функцию в', BFC_SLUG ); ?> <code>functions.php</code> <?php esc_html_e( 'или установите соответствующий плагин.', BFC_SLUG ); ?>
		</p>
	</div>
	<?php
}


/**
 * Create top-level WP Booster menu if not yet registered by another plugin
 */
add_action( 'admin_menu', 'background_for_category_create_admin_menu', 8 );

function background_for_category_create_admin_menu() {
	global $admin_page_hooks;
	if ( isset( $admin_page_hooks['wp-booster'] ) ) {
		return;
	}
	add_menu_page(
		esc_html__( 'WP Booster', BFC_SLUG ),
		esc_html_x( 'WP Booster', 'Menu item', BFC_SLUG ),
		'manage_options',
		'wp-booster',
		'background_for_category_options_page_output',
		'dashicons-backup',
		92.3
	);
}

/* Hide duplicate first submenu item; add icon for Background for Category submenu link */
add_action( 'admin_head', function() {
	echo '<style>
	.toplevel_page_wp-booster li.wp-first-item { display: none; }
	.toplevel_page_wp-booster li a[href*="background-for-category"]::before {
		font-family: dashicons;
		content: "\f128";
		margin-right: 6px;
		font-size: 16px;
		vertical-align: middle;
		line-height: 1;
	}
	</style>';
} );

/* Add submenu page under WP Booster */
add_action( 'admin_menu', function() {
	add_submenu_page(
		'wp-booster',
		'Настройки Фона категории',
		'Фон категории',
		'manage_options',
		BFC_SLUG,
		'background_for_category_options_page_output'
	);
}, 99 );


/**
 * Enqueue WordPress media uploader on plugin settings page only
 */
add_action( 'admin_enqueue_scripts', 'background_for_category_enqueue_admin_scripts' );

function background_for_category_enqueue_admin_scripts( $hook ) {
	if ( 'wp-booster_page_' . BFC_SLUG !== $hook ) {
		return;
	}
	wp_enqueue_media();
}


/**
 * Output background CSS in <head>
 * Uses autoloaded option — zero extra DB queries when option is set
 */
add_action( 'wp_head', 'background_for_category', 5 );

function background_for_category( $post_id ) {
	$option         = get_option( 'background_for_category_option', array() );
	$default_bg_clr = isset( $option['input'] ) ? $option['input'] : '';

	$images        = get_option( 'background_for_category_images', array() );
	$attachment_id = 0;

	if ( is_home() || is_front_page() ) {
		$attachment_id = isset( $images['home'] ) ? intval( $images['home'] ) : 0;
	} else {
		// Per-post override set in the editor meta box.
		if ( is_singular() ) {
			$override_term = (int) get_post_meta( get_queried_object_id(), '_background_for_category_term', true );
			if ( $override_term && ! empty( $images[ $override_term ] ) ) {
				$attachment_id = intval( $images[ $override_term ] );
			}
		}

		if ( ! $attachment_id && function_exists( 'get_top_term' ) ) {
			$top_term = get_top_term( 'category', $post_id );
			if ( ! empty( $top_term ) ) {
				$attachment_id = isset( $images[ $top_term->term_id ] ) ? intval( $images[ $top_term->term_id ] ) : 0;
			}
		}
	}

	$color_css = $default_bg_clr ? esc_attr( $default_bg_clr ) . ' ' : '';

	if ( $attachment_id ) {
		$url = wp_get_attachment_url( $attachment_id );
		if ( $url ) {
			$meta     = wp_get_attachment_metadata( $attachment_id );
			$bg_width = ( is_array( $meta ) && ! empty( $meta['width'] ) ) ? $meta['width'] : 1920;
			echo '<style>body {background:' . $color_css . 'url(' . esc_url( $url ) . ') top center no-repeat !important;background-size:max(100%, ' . absint( $bg_width ) . 'px) auto !important;}</style>';
			return;
		}
	}

	if ( $color_css ) {
		echo '<style>body {background:' . $color_css . '!important;}</style>';
	}
}


/**
 * Meta box: choose which category background to use for a specific post or page
 */
add_action( 'add_meta_boxes', 'background_for_category_add_meta_box' );

function background_for_category_add_meta_box() {
	add_meta_box(
		'background_for_category_meta',
		'Фон категории',
		'background_for_category_meta_box_render',
		array( 'post', 'page' ),
		'side',
		'default'
	);
}

function background_for_category_meta_box_render( $post ) {
	$images   = get_option( 'background_for_category_images', array() );
	$selected = (int) get_post_meta( $post->ID, '_background_for_category_term', true );

	// Only categories that already have a background image assigned.
	$term_ids = array();
	foreach ( array_keys( $images ) as $key ) {
		if ( 'home' !== $key && intval( $key ) > 0 ) {
			$term_ids[] = intval( $key );
		}
	}

	$categories = array();
	if ( ! empty( $term_ids ) ) {
		$categories = get_categories( array(
			'include'    => $term_ids,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		) );
	}

	wp_nonce_field( 'background_for_category_meta_save', 'background_for_category_meta_nonce' );
	?>
	<select name="background_for_category_term" style="width:100%;">
		<option value="0"><?php echo esc_html( 'Автоматически' ); ?></option>
		<?php foreach ( $categories as $cat ) : ?>
			<option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php selected( $selected, $cat->term_id ); ?>><?php echo esc_html( $cat->name ); ?></option>
		<?php endforeach; ?>
	</select>
	<p class="description"><?php echo esc_html( 'В списке только рубрики, для которых задан фон в настройках плагина.' ); ?></p>
	<?php
}

add_action( 'save_post', 'background_for_category_meta_box_save' );

function background_for_category_meta_box_save( $post_id ) {
	if ( ! isset( $_POST['background_for_category_meta_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['background_for_category_meta_nonce'] ) ), 'background_for_category_meta_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$term_id = isset( $_POST['background_for_category_term'] ) ? absint( $_POST['background_for_category_term'] ) : 0;

	if ( $term_id ) {
		update_post_meta( $post_id, '_background_for_category_term', $term_id );
	} else {
		delete_post_meta( $post_id, '_background_for_category_term' );
	}
}


function background_for_category_options_page_output() {
	?>
	<style>textarea {
		border: 1px solid #b1aeae;
		box-shadow: 1px 1px 12px -2px;
	}</style>
	<div class="wrap">
		<h2><?php echo get_admin_page_title(); ?></h2>

		<div style="font-size: 12pt;">
			<b>Внимание!</b> Требует установки плагина или функции <b>get_top_term()</b>.<br>
			Плагин устанавливает фоны для рубрик верхнего уровня.<br>
			Выберите изображения из медиабиблиотеки для каждой рубрики и главной страницы.
		</div>
		<div style="font-size: 11pt; margin-top: 8px; color: #646970;">
			<b><?php esc_html_e( 'Ограничения:', BFC_SLUG ); ?></b>
			<?php esc_html_e( 'при нескольких рубриках у поста основная рубрика (Yoast/RankMath) игнорируется. Чтобы задать фон вручную, выберите рубрику в блоке «Фон категории» в редакторе записи или страницы.', BFC_SLUG ); ?>
			<a href="https://github.com/seojacky/background-for-category#readme" target="_blank"><?php esc_html_e( 'Подробнее в README', BFC_SLUG ); ?></a>
		</div>

		<form action="options.php" method="POST">
			<?php
				settings_fields( 'option_group' );
				do_settings_sections( 'background_for_category_page' );
				submit_button();
			?>
		</form>
	</div>
	<?php
}


/**
 * Register plugin settings
 */
add_action( 'admin_init', 'background_for_category_plugin_settings' );

function background_for_category_plugin_settings() {
	register_setting( 'option_group', 'background_for_category_option', 'background_for_categorysanitize_callback' );
	register_setting( 'option_group', 'background_for_category_images', 'background_for_category_images_sanitize' );

	add_settings_section( 'section_id', 'Основные настройки', '', 'background_for_category_page' );
	add_settings_section( 'section_images', 'Фоновые изображения', '', 'background_for_category_page' );

	add_settings_field( 'background_for_category_field1', 'Дефолтный цвет фона', 'fill_background_for_category_field1', 'background_for_category_page', 'section_id' );
	add_settings_field( 'background_for_category_images_field', 'Изображения', 'background_for_category_images_field_render', 'background_for_category_page', 'section_images' );
}

function fill_background_for_category_field1() {
	$option = get_option( 'background_for_category_option', array() );
	$val    = isset( $option['input'] ) ? $option['input'] : '';
	$preview_style = $val ? ' background-color:' . esc_attr( $val ) . ';' : '';
	?>
	<input type="text" name="background_for_category_option[input]" value="<?php echo esc_attr( $val ); ?>" />
	<div style="display:inline-block;margin-left:10px;height:20px;width:20px;border:1px solid #ccc;<?php echo $preview_style; ?>"></div>
	<div>Формат: #232323. Оставьте пустым, чтобы не задавать цвет.</div>
	<?php
}

function background_for_category_images_field_render() {
	$images = get_option( 'background_for_category_images', array() );

	$rows   = array();
	$rows[] = array(
		'key'   => 'home',
		'label' => 'Главная страница',
		'id'    => isset( $images['home'] ) ? intval( $images['home'] ) : 0,
	);

	$categories = get_categories( array(
		'parent'     => 0,
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	) );

	foreach ( $categories as $cat ) {
		$rows[] = array(
			'key'   => $cat->term_id,
			'label' => $cat->name,
			'id'    => isset( $images[ $cat->term_id ] ) ? intval( $images[ $cat->term_id ] ) : 0,
		);
	}

	echo '<table class="widefat striped" style="max-width:700px;">';
	echo '<thead><tr><th>Страница / Рубрика</th><th>Превью</th><th>Действия</th></tr></thead>';
	echo '<tbody>';

	foreach ( $rows as $row ) {
		$key         = esc_attr( $row['key'] );
		$att_id      = $row['id'];
		$preview_url = $att_id ? wp_get_attachment_image_url( $att_id, 'thumbnail' ) : '';
		$full_url    = $att_id ? wp_get_attachment_url( $att_id ) : '';
		$edit_url    = $att_id ? admin_url( 'post.php?post=' . $att_id . '&action=edit' ) : '';
		$has_image   = ! empty( $preview_url );

		echo '<tr>';
		echo '<td>' . esc_html( $row['label'] ) . '</td>';
		echo '<td style="white-space:nowrap;">';
		echo '<img src="' . esc_url( $preview_url ) . '" data-full="' . esc_url( $full_url ) . '" title="Открыть в полном размере" style="max-height:60px;max-width:120px;cursor:zoom-in;vertical-align:middle;' . ( $has_image ? '' : 'display:none;' ) . '" class="bfc-preview bfc-preview-' . $key . '" />';
		echo '<a href="' . esc_url( $edit_url ) . '" target="_blank" title="Открыть в медиатеке" class="bfc-edit-' . $key . '" style="margin-left:6px;text-decoration:none;vertical-align:middle;' . ( $has_image ? '' : 'display:none;' ) . '"><span class="dashicons dashicons-external"></span></a>';
		echo '</td>';
		echo '<td>';
		echo '<input type="hidden" name="background_for_category_images[' . $key . ']" value="' . esc_attr( $att_id ) . '" class="bfc-input-' . $key . '" />';
		echo '<button type="button" class="button bfc-select" data-key="' . $key . '">Выбрать</button> ';
		echo '<button type="button" class="button bfc-remove" data-key="' . $key . '"' . ( $has_image ? '' : ' style="display:none;"' ) . '>Удалить</button>';
		echo '</td>';
		echo '</tr>';
	}

	echo '</tbody></table>';
	?>
	<div id="bfc-lightbox" style="display:none;position:fixed;inset:0;z-index:160000;background:rgba(0,0,0,.85);cursor:zoom-out;align-items:center;justify-content:center;">
		<img src="" alt="" style="max-width:95vw;max-height:95vh;box-shadow:0 0 30px rgba(0,0,0,.6);" />
	</div>
	<script>
	(function($) {
		var editBase = <?php echo wp_json_encode( admin_url( 'post.php?action=edit&post=' ) ); ?>;

		$(document).on('click', '.bfc-preview', function() {
			var full = $(this).attr('data-full');
			if (!full) {
				return;
			}
			$('#bfc-lightbox img').attr('src', full);
			$('#bfc-lightbox').css('display', 'flex');
		});

		$(document).on('click', '#bfc-lightbox', function() {
			$(this).hide().find('img').attr('src', '');
		});

		$(document).on('keyup', function(e) {
			if ('Escape' === e.key) {
				$('#bfc-lightbox').hide().find('img').attr('src', '');
			}
		});

		$(document).on('click', '.bfc-select', function(e) {
			e.preventDefault();
			var key   = $(this).data('key');
			var frame = wp.media({
				title    : 'Выберите фоновое изображение',
				button   : { text: 'Использовать' },
				multiple : false,
				library  : { type: 'image' }
			});
			frame.on('select', function() {
				var attachment = frame.state().get('selection').first().toJSON();
				var thumb      = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
				$('.bfc-input-'   + key).val(attachment.id);
				$('.bfc-preview-' + key).attr('src', thumb).attr('data-full', attachment.url).show();
				$('.bfc-edit-'    + key).attr('href', editBase + attachment.id).show();
				$('[data-key="'   + key + '"].bfc-remove').show();
			});
			frame.open();
		});

		$(document).on('click', '.bfc-remove', function(e) {
			e.preventDefault();
			var key = $(this).data('key');
			$('.bfc-input-'   + key).val('');
			$('.bfc-preview-' + key).attr('src', '').attr('data-full', '').hide();
			$('.bfc-edit-'    + key).attr('href', '').hide();
			$(this).hide();
		});
	})(jQuery);
	</script>
	<?php
}

function background_for_category_images_sanitize( $input ) {
	if ( ! is_array( $input ) ) {
		return array();
	}
	$clean = array();
	foreach ( $input as $key => $val ) {
		$att_id = intval( $val );
		if ( $att_id <= 0 ) {
			continue;
		}
		if ( 'home' === $key ) {
			$clean['home'] = $att_id;
		} else {
			$clean[ intval( $key ) ] = $att_id;
		}
	}
	return $clean;
}

function background_for_categorysanitize_callback( $options ) {
	foreach ( $options as $name => &$val ) {
		if ( 'input' === $name ) {
			$val = htmlspecialchars( $val, ENT_QUOTES );
		}
	}

	return $options;
}
