<?php
/**
 * Plugin Name: ArchWorld Custom Extensions
 * Description: Adds custom CSS, a Projects custom post type, and Elementor custom widgets support.
 * Version: 1.0.0
 * Author: ArchWorld
 * Text Domain: archworld-plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ARCHWORLD_PLUGIN_VERSION', '1.0.0' );
define( 'ARCHWORLD_PLUGIN_FILE', __FILE__ );
define( 'ARCHWORLD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ARCHWORLD_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Get a file version based on its modification time, falls back to plugin version.
 *
 * @param string $relative_path File path relative to plugin root (e.g. assets/css/style.css).
 * @return string
 */
function archworld_get_asset_version( $relative_path ) {
	$absolute = ARCHWORLD_PLUGIN_PATH . ltrim( $relative_path, '/' );
	if ( file_exists( $absolute ) ) {
		return (string) filemtime( $absolute );
	}
	return ARCHWORLD_PLUGIN_VERSION;
}

/**
 * Load frontend custom stylesheet from assets/css/style.css.
 */
function archworld_enqueue_custom_styles() {
	wp_enqueue_style(
		'archworld-custom-style',
		ARCHWORLD_PLUGIN_URL . 'assets/css/style.css',
		array(),
		archworld_get_asset_version( 'assets/css/style.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'archworld_enqueue_custom_styles' );
add_action( 'elementor/editor/after_enqueue_styles', 'archworld_enqueue_custom_styles' );

/**
 * Build script handle name from a js filename.
 *
 * @param string $file_path Absolute js file path.
 * @return string
 */
function archworld_get_script_handle_from_path( $file_path ) {
	$file_name = wp_basename( $file_path, '.js' );
	return 'archworld-script-' . sanitize_key( $file_name );
}

/**
 * Register scripts/styles used by Elementor widgets.
 */
function archworld_register_elementor_widget_assets() {
	$script_files = glob( ARCHWORLD_PLUGIN_PATH . 'assets/js/*.js' );
	if ( ! empty( $script_files ) ) {
		foreach ( $script_files as $script_file ) {
			$handle      = archworld_get_script_handle_from_path( $script_file );
			$file_name   = wp_basename( $script_file );
			$relative    = 'assets/js/' . $file_name;
			wp_register_script(
				$handle,
				ARCHWORLD_PLUGIN_URL . $relative,
				array(),
				archworld_get_asset_version( $relative ),
				true
			);

			if ( 'archworld-script-projects-grid' === $handle ) {
				wp_localize_script(
					$handle,
					'archworldProjectsGrid',
					array(
						'ajaxUrl' => admin_url( 'admin-ajax.php' ),
						'nonce'   => wp_create_nonce( 'archworld_projects_grid_nonce' ),
					)
				);
			}
		}
	}

}
add_action( 'elementor/frontend/after_register_scripts', 'archworld_register_elementor_widget_assets' );
add_action( 'wp_enqueue_scripts', 'archworld_register_elementor_widget_assets' );

/**
 * Register Projects custom post type.
 */
function archworld_register_projects_cpt() {
	$labels = array(
		'name'                  => 'المشاريع',
		'singular_name'         => 'مشروع',
		'menu_name'             => 'المشاريع',
		'name_admin_bar'        => 'مشروع',
		'add_new'               => 'إضافة جديد',
		'add_new_item'          => 'إضافة مشروع جديد',
		'new_item'              => 'مشروع جديد',
		'edit_item'             => 'تعديل المشروع',
		'view_item'             => 'عرض المشروع',
		'all_items'             => 'كل المشاريع',
		'search_items'          => 'بحث في المشاريع',
		'parent_item_colon'     => 'المشروع الأب:',
		'not_found'             => 'لا يوجد مشاريع.',
		'not_found_in_trash'    => 'لا يوجد مشاريع في سلة المهملات.',
		'featured_image'        => 'صورة المشروع',
		'set_featured_image'    => 'تعيين صورة المشروع',
		'remove_featured_image' => 'إزالة صورة المشروع',
		'use_featured_image'    => 'استخدام كصورة للمشروع',
		'archives'              => 'أرشيف المشاريع',
		'insert_into_item'      => 'إدراج في المشروع',
		'uploaded_to_this_item' => 'مرفوع لهذا المشروع',
		'filter_items_list'     => 'تصفية المشاريع',
		'items_list_navigation' => 'تصفح قائمة المشاريع',
		'items_list'            => 'قائمة المشاريع',
	);

	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'has_archive'        => true,
		'menu_icon'          => 'dashicons-portfolio',
		'show_in_rest'       => true,
		'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
		'rewrite'            => array( 'slug' => 'projects' ),
		'menu_position'      => 20,
	);

	register_post_type( 'arch_projects', $args );
}
add_action( 'init', 'archworld_register_projects_cpt' );

/**
 * Auto-generate a slug from the project title (works with Arabic).
 *
 * Without this, WordPress may fall back to using the post ID as the slug
 * (resulting in URLs like /projects/1784/) when:
 *  - The post was first saved as auto-draft with no title.
 *  - A plugin/filter strips non-ASCII characters and the Arabic title yields
 *    an empty slug after sanitization.
 *
 * Runs whenever the slug is empty or equals the post ID.
 *
 * @param array $data    Sanitized post data about to be saved.
 * @param array $postarr Raw post data submitted.
 * @return array
 */
function archworld_auto_slug_arch_projects( $data, $postarr ) {
	if ( ! isset( $data['post_type'] ) || 'arch_projects' !== $data['post_type'] ) {
		return $data;
	}

	$valid_statuses = array( 'publish', 'future', 'pending', 'draft', 'private' );
	if ( ! isset( $data['post_status'] ) || ! in_array( $data['post_status'], $valid_statuses, true ) ) {
		return $data;
	}

	$post_id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
	$title   = isset( $data['post_title'] ) ? (string) $data['post_title'] : '';

	if ( '' === trim( $title ) ) {
		return $data;
	}

	$current_slug = isset( $data['post_name'] ) ? (string) $data['post_name'] : '';

	$needs_replace = '' === $current_slug
		|| ( $post_id > 0 && ctype_digit( $current_slug ) && (int) $current_slug === $post_id );

	if ( ! $needs_replace ) {
		return $data;
	}

	$generated_slug = sanitize_title( $title );

	if ( '' === $generated_slug ) {
		return $data;
	}

	$data['post_name'] = wp_unique_post_slug(
		$generated_slug,
		$post_id,
		$data['post_status'],
		$data['post_type'],
		isset( $data['post_parent'] ) ? (int) $data['post_parent'] : 0
	);

	return $data;
}
add_filter( 'wp_insert_post_data', 'archworld_auto_slug_arch_projects', 10, 2 );

/**
 * Force classic editor for Projects to allow custom field placement under title.
 *
 * @param bool   $use_block_editor Current block editor status.
 * @param string $post_type        Current post type.
 * @return bool
 */
function archworld_disable_block_editor_for_projects( $use_block_editor, $post_type ) {
	if ( 'arch_projects' === $post_type ) {
		return false;
	}

	return $use_block_editor;
}
add_filter( 'use_block_editor_for_post_type', 'archworld_disable_block_editor_for_projects', 10, 2 );

/**
 * Add a custom "Description" field under title for Projects.
 *
 * Stored in post meta: archworld_project_description
 *
 * @param \WP_Post $post Current post.
 */
function archworld_projects_description_field_under_title( $post ) {
	if ( ! ( $post instanceof \WP_Post ) ) {
		return;
	}

	if ( 'arch_projects' !== $post->post_type ) {
		return;
	}

	archworld_render_projects_description_field( $post->ID );
}
add_action( 'edit_form_after_title', 'archworld_projects_description_field_under_title' );

/**
 * Render the Projects description field (shared UI).
 *
 * @param int $post_id Post ID.
 */
function archworld_render_projects_description_field( $post_id ) {
	$value = get_post_meta( $post_id, 'archworld_project_description', true );
	$value = is_string( $value ) ? $value : '';

	wp_nonce_field( 'archworld_project_description_save', 'archworld_project_description_nonce' );
	?>
	<div style="margin: 12px 0 16px;">
		<label for="archworld_project_description" style="display:block;font-weight:600;margin:0 0 6px;">
			<?php echo esc_html__( 'وصف', 'archworld-plugin' ); ?>
		</label>
		<textarea
			id="archworld_project_description"
			name="archworld_project_description"
			rows="1"
			style="width:100%;max-width:100%;"
		><?php echo esc_textarea( $value ); ?></textarea>
	</div>
	<?php
}

/**
 * Save Projects description field.
 *
 * @param int $post_id Post ID.
 */
function archworld_save_projects_description_field( $post_id ) {
	if ( get_post_type( $post_id ) !== 'arch_projects' ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! isset( $_POST['archworld_project_description_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['archworld_project_description_nonce'] ) ), 'archworld_project_description_save' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$value = isset( $_POST['archworld_project_description'] )
		? sanitize_textarea_field( wp_unslash( $_POST['archworld_project_description'] ) )
		: '';

	update_post_meta( $post_id, 'archworld_project_description', $value );
}
add_action( 'save_post', 'archworld_save_projects_description_field' );

/**
 * Register Image Gallery and Video Gallery meta boxes for Projects.
 *
 * Both placed in the "side" context with low priority so they render below
 * the Featured Image meta box.
 */
function archworld_register_projects_gallery_meta_boxes() {
	add_meta_box(
		'archworld_project_image_gallery',
		__( 'معرض الصور', 'archworld-plugin' ),
		'archworld_render_image_gallery_meta_box',
		'arch_projects',
		'side',
		'low'
	);

	add_meta_box(
		'archworld_project_video_gallery',
		__( 'معرض الفيديوهات', 'archworld-plugin' ),
		'archworld_render_video_gallery_meta_box',
		'arch_projects',
		'side',
		'low'
	);
}
add_action( 'add_meta_boxes_arch_projects', 'archworld_register_projects_gallery_meta_boxes' );

/**
 * Get stored image gallery attachment IDs for a project.
 *
 * @param int $post_id Post ID.
 * @return int[]
 */
function archworld_get_project_gallery_image_ids( $post_id ) {
	$raw = get_post_meta( $post_id, 'archworld_project_gallery_images', true );
	if ( ! is_string( $raw ) || '' === $raw ) {
		return array();
	}

	$ids = array_map( 'intval', explode( ',', $raw ) );
	$ids = array_filter(
		$ids,
		static function ( $id ) {
			return $id > 0;
		}
	);

	return array_values( $ids );
}

/**
 * Get stored video gallery items for a project.
 *
 * Each item is an associative array:
 *  - array( 'type' => 'attachment', 'id' => 123 )
 *  - array( 'type' => 'url',        'url' => 'https://...' )
 *
 * @param int $post_id Post ID.
 * @return array<int, array<string, mixed>>
 */
function archworld_get_project_gallery_videos( $post_id ) {
	$raw = get_post_meta( $post_id, 'archworld_project_gallery_videos', true );
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$videos = array();
	foreach ( $raw as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$type = isset( $item['type'] ) ? (string) $item['type'] : '';

		if ( 'attachment' === $type ) {
			$attachment_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( $attachment_id > 0 ) {
				$videos[] = array(
					'type' => 'attachment',
					'id'   => $attachment_id,
				);
			}
		} elseif ( 'url' === $type ) {
			$url = isset( $item['url'] ) ? esc_url_raw( $item['url'] ) : '';
			if ( '' !== $url ) {
				$videos[] = array(
					'type' => 'url',
					'url'  => $url,
				);
			}
		}
	}

	return $videos;
}

/**
 * Render the image gallery meta box.
 *
 * @param \WP_Post $post Current post.
 */
function archworld_render_image_gallery_meta_box( $post ) {
	if ( ! ( $post instanceof \WP_Post ) ) {
		return;
	}

	wp_nonce_field( 'archworld_project_gallery_save', 'archworld_project_gallery_nonce' );

	$image_ids = archworld_get_project_gallery_image_ids( $post->ID );
	?>
	<div class="archworld-gallery-meta archworld-image-gallery-meta">
		<input
			type="hidden"
			id="archworld_project_gallery_images"
			name="archworld_project_gallery_images"
			value="<?php echo esc_attr( implode( ',', $image_ids ) ); ?>"
		/>

		<div class="archworld-gallery-grid" id="archworld-image-gallery-grid" data-empty="<?php echo esc_attr__( 'لم تتم إضافة صور بعد.', 'archworld-plugin' ); ?>">
			<?php if ( empty( $image_ids ) ) : ?>
				<p class="archworld-gallery-empty"><?php esc_html_e( 'لم تتم إضافة صور بعد.', 'archworld-plugin' ); ?></p>
			<?php else : ?>
				<?php foreach ( $image_ids as $image_id ) :
					$thumb = wp_get_attachment_image_src( $image_id, 'thumbnail' );
					if ( ! $thumb ) {
						continue;
					}
					?>
					<div class="archworld-gallery-item" data-id="<?php echo esc_attr( $image_id ); ?>">
						<img src="<?php echo esc_url( $thumb[0] ); ?>" alt="" />
						<button type="button" class="archworld-gallery-remove" aria-label="<?php esc_attr_e( 'إزالة', 'archworld-plugin' ); ?>">&times;</button>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<p class="archworld-gallery-actions">
			<button type="button" class="button button-primary archworld-add-images-btn">
				<?php esc_html_e( 'إضافة / تعديل الصور', 'archworld-plugin' ); ?>
			</button>
		</p>
		<p class="description">
			<?php esc_html_e( 'اسحب الصور لإعادة ترتيبها.', 'archworld-plugin' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Render the video gallery meta box.
 *
 * @param \WP_Post $post Current post.
 */
function archworld_render_video_gallery_meta_box( $post ) {
	if ( ! ( $post instanceof \WP_Post ) ) {
		return;
	}

	$videos       = archworld_get_project_gallery_videos( $post->ID );
	$initial_data = array();

	foreach ( $videos as $video ) {
		if ( 'attachment' === $video['type'] ) {
			$attachment_id = (int) $video['id'];
			$src           = wp_get_attachment_url( $attachment_id );
			$title         = get_the_title( $attachment_id );
			if ( ! $src ) {
				continue;
			}
			$initial_data[] = array(
				'type'  => 'attachment',
				'id'    => $attachment_id,
				'src'   => $src,
				'title' => $title ? $title : basename( $src ),
			);
		} else {
			$initial_data[] = array(
				'type' => 'url',
				'url'  => $video['url'],
			);
		}
	}
	?>
	<div class="archworld-gallery-meta archworld-video-gallery-meta">
		<input
			type="hidden"
			id="archworld_project_gallery_videos"
			name="archworld_project_gallery_videos"
			value="<?php echo esc_attr( wp_json_encode( $initial_data ) ); ?>"
		/>

		<div class="archworld-video-list" id="archworld-video-gallery-list" data-empty="<?php echo esc_attr__( 'لم تتم إضافة فيديوهات بعد.', 'archworld-plugin' ); ?>">
			<?php if ( empty( $initial_data ) ) : ?>
				<p class="archworld-gallery-empty"><?php esc_html_e( 'لم تتم إضافة فيديوهات بعد.', 'archworld-plugin' ); ?></p>
			<?php else : ?>
				<?php foreach ( $initial_data as $index => $video ) : ?>
					<div class="archworld-video-item" data-index="<?php echo esc_attr( $index ); ?>" data-type="<?php echo esc_attr( $video['type'] ); ?>">
						<span class="dashicons dashicons-format-video"></span>
						<span class="archworld-video-label">
							<?php
							if ( 'attachment' === $video['type'] ) {
								echo esc_html( $video['title'] );
							} else {
								echo esc_html( $video['url'] );
							}
							?>
						</span>
						<button type="button" class="archworld-video-remove" aria-label="<?php esc_attr_e( 'إزالة', 'archworld-plugin' ); ?>">&times;</button>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<p class="archworld-gallery-actions">
			<button type="button" class="button archworld-add-video-file-btn">
				<?php esc_html_e( 'إضافة فيديو من المكتبة', 'archworld-plugin' ); ?>
			</button>
			<button type="button" class="button archworld-add-video-url-btn">
				<?php esc_html_e( 'إضافة رابط فيديو', 'archworld-plugin' ); ?>
			</button>
		</p>

		<div class="archworld-video-url-form" hidden>
			<input
				type="url"
				class="archworld-video-url-input"
				placeholder="https://www.youtube.com/watch?v=..."
				style="width:100%;"
			/>
			<p class="archworld-gallery-actions">
				<button type="button" class="button button-primary archworld-video-url-confirm">
					<?php esc_html_e( 'إضافة', 'archworld-plugin' ); ?>
				</button>
				<button type="button" class="button archworld-video-url-cancel">
					<?php esc_html_e( 'إلغاء', 'archworld-plugin' ); ?>
				</button>
			</p>
		</div>

		<p class="description">
			<?php esc_html_e( 'اسحب العناصر لإعادة ترتيبها. يدعم روابط YouTube و Vimeo.', 'archworld-plugin' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Save image and video gallery meta when saving Projects.
 *
 * @param int $post_id Post ID.
 */
function archworld_save_projects_galleries( $post_id ) {
	if ( get_post_type( $post_id ) !== 'arch_projects' ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! isset( $_POST['archworld_project_gallery_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['archworld_project_gallery_nonce'] ) ), 'archworld_project_gallery_save' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$raw_images = isset( $_POST['archworld_project_gallery_images'] )
		? sanitize_text_field( wp_unslash( $_POST['archworld_project_gallery_images'] ) )
		: '';

	$image_ids = array();
	if ( '' !== $raw_images ) {
		$image_ids = array_map( 'intval', explode( ',', $raw_images ) );
		$image_ids = array_filter(
			$image_ids,
			static function ( $id ) {
				return $id > 0;
			}
		);
		$image_ids = array_values( array_unique( $image_ids ) );
	}

	if ( empty( $image_ids ) ) {
		delete_post_meta( $post_id, 'archworld_project_gallery_images' );
	} else {
		update_post_meta( $post_id, 'archworld_project_gallery_images', implode( ',', $image_ids ) );
	}

	$raw_videos = isset( $_POST['archworld_project_gallery_videos'] )
		? wp_unslash( $_POST['archworld_project_gallery_videos'] )
		: '';

	$videos = array();
	if ( is_string( $raw_videos ) && '' !== $raw_videos ) {
		$decoded = json_decode( $raw_videos, true );
		if ( is_array( $decoded ) ) {
			foreach ( $decoded as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}

				$type = isset( $item['type'] ) ? (string) $item['type'] : '';

				if ( 'attachment' === $type ) {
					$attachment_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
					if ( $attachment_id > 0 ) {
						$videos[] = array(
							'type' => 'attachment',
							'id'   => $attachment_id,
						);
					}
				} elseif ( 'url' === $type ) {
					$url = isset( $item['url'] ) ? esc_url_raw( $item['url'] ) : '';
					if ( '' !== $url ) {
						$videos[] = array(
							'type' => 'url',
							'url'  => $url,
						);
					}
				}
			}
		}
	}

	if ( empty( $videos ) ) {
		delete_post_meta( $post_id, 'archworld_project_gallery_videos' );
	} else {
		update_post_meta( $post_id, 'archworld_project_gallery_videos', $videos );
	}
}
add_action( 'save_post', 'archworld_save_projects_galleries' );

/**
 * Enqueue admin assets for the Projects gallery meta boxes.
 *
 * @param string $hook Current admin page.
 */
function archworld_admin_enqueue_gallery_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'arch_projects' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_media();

	wp_enqueue_script( 'jquery-ui-sortable' );

	wp_enqueue_style(
		'archworld-admin-gallery',
		ARCHWORLD_PLUGIN_URL . 'assets/css/admin-gallery.css',
		array(),
		archworld_get_asset_version( 'assets/css/admin-gallery.css' )
	);

	wp_enqueue_script(
		'archworld-admin-gallery',
		ARCHWORLD_PLUGIN_URL . 'assets/js/admin-gallery.js',
		array( 'jquery', 'jquery-ui-sortable' ),
		archworld_get_asset_version( 'assets/js/admin-gallery.js' ),
		true
	);

	wp_localize_script(
		'archworld-admin-gallery',
		'archworldAdminGallery',
		array(
			'i18n' => array(
				'selectImages'    => __( 'اختر صور المعرض', 'archworld-plugin' ),
				'useImages'       => __( 'استخدام في المعرض', 'archworld-plugin' ),
				'selectVideos'    => __( 'اختر فيديوهات المعرض', 'archworld-plugin' ),
				'useVideos'       => __( 'استخدام في المعرض', 'archworld-plugin' ),
				'emptyImages'     => __( 'لم تتم إضافة صور بعد.', 'archworld-plugin' ),
				'emptyVideos'     => __( 'لم تتم إضافة فيديوهات بعد.', 'archworld-plugin' ),
				'remove'          => __( 'إزالة', 'archworld-plugin' ),
				'invalidUrl'      => __( 'رجاءً أدخل رابط صحيح.', 'archworld-plugin' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'archworld_admin_enqueue_gallery_assets' );

/**
 * Build the frontend markup for the project image and video galleries.
 *
 * @param int $post_id Post ID.
 * @return string HTML markup (empty string when nothing to render).
 */
function archworld_build_project_galleries_markup( $post_id ) {
	$image_ids = archworld_get_project_gallery_image_ids( $post_id );
	$videos    = archworld_get_project_gallery_videos( $post_id );

	if ( empty( $image_ids ) && empty( $videos ) ) {
		return '';
	}

	ob_start();
	?>
	<div class="archworld-project-galleries">
		<?php if ( ! empty( $image_ids ) ) : ?>
			<section class="archworld-project-gallery archworld-project-image-gallery">
				<header class="archworld-project-gallery-head">
					<h2 class="archworld-project-gallery-title"><?php esc_html_e( 'معرض الصور', 'archworld-plugin' ); ?></h2>
					<span class="archworld-project-gallery-divider" aria-hidden="true"></span>
				</header>

				<?php
				$prepared_images = array();
				foreach ( $image_ids as $index => $image_id ) {
					$thumb  = wp_get_attachment_image_src( $image_id, 'medium_large' );
					$medium = wp_get_attachment_image_src( $image_id, 'medium' );
					$large  = wp_get_attachment_image_src( $image_id, 'large' );
					$full   = wp_get_attachment_image_src( $image_id, 'full' );

					if ( ! $large || ! $full ) {
						continue;
					}

					$prepared_images[] = array(
						'thumb' => $thumb ? $thumb[0] : ( $medium ? $medium[0] : $large[0] ),
						'large' => $large[0],
						'full'  => $full[0],
						'alt'   => (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ),
					);
				}

				$total_images   = count( $prepared_images );
				$has_navigation = $total_images > 1;
				?>

				<?php if ( ! empty( $prepared_images ) ) : ?>
					<div class="archworld-project-gallery-slider"<?php echo $has_navigation ? '' : ' data-archworld-gallery-single="1"'; ?> data-archworld-gallery>
						<?php if ( $has_navigation ) : ?>
							<div class="archworld-project-gallery-thumbs" role="tablist" aria-label="<?php esc_attr_e( 'صور المشروع', 'archworld-plugin' ); ?>">
								<?php foreach ( $prepared_images as $index => $image ) : ?>
									<button
										type="button"
										class="archworld-project-gallery-thumb<?php echo 0 === $index ? ' is-active' : ''; ?>"
										data-index="<?php echo esc_attr( $index ); ?>"
										role="tab"
										aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>"
										aria-label="<?php
											/* translators: %d: image number. */
											echo esc_attr( sprintf( __( 'صورة %d', 'archworld-plugin' ), $index + 1 ) );
										?>"
									>
										<img src="<?php echo esc_url( $image['thumb'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>" loading="lazy" />
									</button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<div class="archworld-project-gallery-main">
							<?php if ( $has_navigation ) : ?>
								<button type="button" class="archworld-project-gallery-nav archworld-project-gallery-prev" aria-label="<?php esc_attr_e( 'السابق', 'archworld-plugin' ); ?>">
									<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<polyline points="15 18 9 12 15 6"></polyline>
									</svg>
								</button>
							<?php endif; ?>

							<div class="archworld-project-gallery-stage">
								<?php foreach ( $prepared_images as $index => $image ) : ?>
									<a
										class="archworld-project-gallery-slide<?php echo 0 === $index ? ' is-active' : ''; ?>"
										href="<?php echo esc_url( $image['full'] ); ?>"
										data-archworld-lightbox="image"
										data-index="<?php echo esc_attr( $index ); ?>"
										aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>"
									>
										<img src="<?php echo esc_url( $image['large'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>" <?php echo 0 === $index ? '' : 'loading="lazy"'; ?> />
									</a>
								<?php endforeach; ?>
							</div>

							<?php if ( $has_navigation ) : ?>
								<button type="button" class="archworld-project-gallery-nav archworld-project-gallery-next" aria-label="<?php esc_attr_e( 'التالي', 'archworld-plugin' ); ?>">
									<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<polyline points="9 18 15 12 9 6"></polyline>
									</svg>
								</button>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $videos ) ) : ?>
			<section class="archworld-project-gallery archworld-project-video-gallery">
				<header class="archworld-project-gallery-head">
					<h2 class="archworld-project-gallery-title"><?php esc_html_e( 'معرض الفيديوهات', 'archworld-plugin' ); ?></h2>
					<span class="archworld-project-gallery-divider" aria-hidden="true"></span>
				</header>

				<div class="archworld-project-video-grid">
					<?php foreach ( $videos as $video ) : ?>
						<div class="archworld-project-video-item">
							<?php
							if ( 'attachment' === $video['type'] ) {
								$src = wp_get_attachment_url( (int) $video['id'] );
								if ( $src ) :
									?>
									<video controls preload="metadata" playsinline>
										<source src="<?php echo esc_url( $src ); ?>" />
									</video>
								<?php endif;
							} else {
								$embed = wp_oembed_get( $video['url'] );
								if ( $embed ) {
									echo '<div class="archworld-project-video-embed">' . $embed . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								} else {
									echo '<div class="archworld-project-video-fallback"><a href="' . esc_url( $video['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $video['url'] ) . '</a></div>';
								}
							}
							?>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Enqueue frontend gallery + lightbox assets on single project pages.
 */
function archworld_enqueue_project_single_assets() {
	if ( is_admin() || ! is_singular( 'arch_projects' ) ) {
		return;
	}

	wp_enqueue_script(
		'archworld-project-gallery',
		ARCHWORLD_PLUGIN_URL . 'assets/js/project-gallery.js',
		array(),
		archworld_get_asset_version( 'assets/js/project-gallery.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'archworld_enqueue_project_single_assets' );

/**
 * Register Elementor widget category.
 *
 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager instance.
 */
function archworld_register_elementor_category( $elements_manager ) {
	$elements_manager->add_category(
		'archworld-widgets',
		array(
			'title' => 'ArchWorld Widgets',
			'icon'  => 'fa fa-plug',
		)
	);
}
add_action( 'elementor/elements/categories_registered', 'archworld_register_elementor_category' );

/**
 * Register custom Elementor widgets.
 *
 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager instance.
 */
function archworld_register_elementor_widgets( $widgets_manager ) {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return;
	}

	$widget_files = glob( ARCHWORLD_PLUGIN_PATH . 'elementor/widgets/*.php' );
	if ( empty( $widget_files ) ) {
		return;
	}

	$before_classes = get_declared_classes();
	foreach ( $widget_files as $widget_file ) {
		require_once $widget_file;
	}
	$loaded_classes = array_diff( get_declared_classes(), $before_classes );

	foreach ( $loaded_classes as $class_name ) {
		if ( is_subclass_of( $class_name, '\Elementor\Widget_Base' ) ) {
			$widgets_manager->register( new $class_name() );
		}
	}
}
add_action( 'elementor/widgets/register', 'archworld_register_elementor_widgets' );

/**
 * Query projects for grid/pagination.
 *
 * @param int $page           Current page.
 * @param int $posts_per_page Posts per page.
 * @return \WP_Query
 */
function archworld_get_projects_query( $page = 1, $posts_per_page = 20 ) {
	$page           = max( 1, absint( $page ) );
	$posts_per_page = max( 1, absint( $posts_per_page ) );

	return new \WP_Query(
		array(
			'post_type'           => 'arch_projects',
			'post_status'         => 'publish',
			'posts_per_page'      => $posts_per_page,
			'paged'               => $page,
			'ignore_sticky_posts' => true,
		)
	);
}

/**
 * Render projects cards.
 *
 * @param \WP_Query $query Projects query.
 */
function archworld_render_projects_grid_items( $query ) {
	if ( ! ( $query instanceof \WP_Query ) || ! $query->have_posts() ) {
		echo '<p class="archworld-grid-empty">' . esc_html__( 'لا توجد مشاريع حالياً.', 'archworld-plugin' ) . '</p>';
		return;
	}

	while ( $query->have_posts() ) :
		$query->the_post();
		$post_id     = get_the_ID();
		$title       = get_the_title();
		$permalink   = get_permalink();
		$description = get_post_meta( $post_id, 'archworld_project_description', true );
		$description = is_string( $description ) && '' !== trim( $description ) ? $description : get_the_excerpt();
		$image_url   = get_the_post_thumbnail_url( $post_id, 'large' );
		?>
		<article class="archworld-grid-card">
			<a href="<?php echo esc_url( $permalink ); ?>" class="archworld-grid-card-link">
				<div
					class="archworld-grid-card-bg"
					<?php if ( $image_url ) : ?>
						style="background-image: url('<?php echo esc_url( $image_url ); ?>');"
					<?php endif; ?>
				></div>
				<div class="archworld-grid-card-overlay"></div>
				<div class="archworld-grid-card-content">
					<h4 class="archworld-grid-card-title"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already filtered by get_the_title(); contains TranslatePress wrapper tags. ?></h4>
					<?php if ( $description ) : ?>
						<p class="archworld-grid-card-description"><?php echo esc_html( wp_trim_words( $description, 12 ) ); ?></p>
					<?php endif; ?>
				</div>
			</a>
		</article>
		<?php
	endwhile;
}

/**
 * Render pagination buttons.
 *
 * @param int $current_page Current page.
 * @param int $total_pages  Total pages.
 */
function archworld_render_projects_grid_pagination( $current_page, $total_pages ) {
	$current_page = max( 1, absint( $current_page ) );
	$total_pages  = max( 1, absint( $total_pages ) );

	if ( $total_pages <= 1 ) {
		return;
	}

	for ( $page = 1; $page <= $total_pages; $page++ ) :
		?>
		<button
			type="button"
			class="archworld-grid-page-btn<?php echo $page === $current_page ? ' is-active' : ''; ?>"
			data-page="<?php echo esc_attr( $page ); ?>"
		>
			<?php echo esc_html( $page ); ?>
		</button>
		<?php
	endfor;
}

/**
 * AJAX callback for projects grid pagination.
 */
function archworld_projects_grid_page_ajax() {
	check_ajax_referer( 'archworld_projects_grid_nonce', 'nonce' );

	$page           = isset( $_POST['page'] ) ? absint( wp_unslash( $_POST['page'] ) ) : 1;
	$posts_per_page = isset( $_POST['posts_per_page'] ) ? absint( wp_unslash( $_POST['posts_per_page'] ) ) : 20;

	$query = archworld_get_projects_query( $page, $posts_per_page );

	ob_start();
	archworld_render_projects_grid_items( $query );
	$items_html = ob_get_clean();

	ob_start();
	archworld_render_projects_grid_pagination( $page, $query->max_num_pages );
	$pagination_html = ob_get_clean();

	wp_reset_postdata();

	wp_send_json_success(
		array(
			'itemsHtml'      => $items_html,
			'paginationHtml' => $pagination_html,
		)
	);
}
add_action( 'wp_ajax_archworld_projects_grid_page', 'archworld_projects_grid_page_ajax' );
add_action( 'wp_ajax_nopriv_archworld_projects_grid_page', 'archworld_projects_grid_page_ajax' );

/**
 * Load custom single template for Projects post type.
 *
 * @param string $template Current template path.
 * @return string
 */
function archworld_project_single_template( $template ) {
	if ( is_singular( 'arch_projects' ) ) {
		$custom_template = ARCHWORLD_PLUGIN_PATH . 'templates/single-arch_projects.php';
		if ( file_exists( $custom_template ) ) {
			return $custom_template;
		}
	}

	return $template;
}
add_filter( 'template_include', 'archworld_project_single_template', 9999 );
add_filter( 'single_template', 'archworld_project_single_template', 9999 );

/**
 * Force custom single template rendering for Projects to avoid theme/template builder overrides.
 */
function archworld_force_project_template_render() {
	if ( is_admin() || ! is_singular( 'arch_projects' ) ) {
		return;
	}

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}

	if ( wp_doing_ajax() ) {
		return;
	}

	$custom_template = ARCHWORLD_PLUGIN_PATH . 'templates/single-arch_projects.php';
	if ( file_exists( $custom_template ) ) {
		include $custom_template;
		exit;
	}
}
add_action( 'template_redirect', 'archworld_force_project_template_render', 1 );

/**
 * Build hero + content markup for single project page.
 *
 * @param int    $post_id Post ID.
 * @param string $content Post content.
 * @return string
 */
function archworld_build_project_single_markup( $post_id, $content ) {
	$title           = get_the_title( $post_id );
	$hero_image_url  = get_the_post_thumbnail_url( $post_id, 'full' );
	$galleries_html  = archworld_build_project_galleries_markup( $post_id );
	$has_content     = is_string( $content ) && '' !== trim( wp_strip_all_tags( $content ) );

	ob_start();
	?>
	<main id="primary" class="archworld-project-single">
		<section
			class="archworld-project-hero"
			<?php if ( $hero_image_url ) : ?>
				style="background-image: url('<?php echo esc_url( $hero_image_url ); ?>');"
			<?php endif; ?>
		>
			<div class="archworld-project-hero-overlay"></div>
			<div class="archworld-project-hero-inner">
				<h1 class="archworld-project-hero-title"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already filtered by get_the_title(); contains TranslatePress wrapper tags. ?></h1>
			</div>
		</section>

		<section class="archworld-project-body">
			<?php if ( $has_content ) : ?>
				<div class="archworld-project-content">
					<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endif; ?>

			<?php
			if ( '' !== $galleries_html ) {
				echo $galleries_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</section>
	</main>
	<?php

	return (string) ob_get_clean();
}

/**
 * Fallback: render custom single project layout through content filter when theme overrides template.
 *
 * @param string $content Original content.
 * @return string
 */
function archworld_project_single_content_fallback( $content ) {
	if ( is_admin() || ! is_singular( 'arch_projects' ) ) {
		return $content;
	}

	if ( ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	if ( defined( 'ARCHWORLD_PROJECT_TEMPLATE_LOADED' ) && ARCHWORLD_PROJECT_TEMPLATE_LOADED ) {
		return $content;
	}

	$markup = archworld_build_project_single_markup( get_the_ID(), $content );

	$markup = preg_replace( '#<p[^>]*>\s*(<(?:section|div|main|h1|h2|h3|h4|article|nav|header|footer|aside)[^>]*>)#i', '$1', $markup );
	$markup = preg_replace( '#(</(?:section|div|main|h1|h2|h3|h4|article|nav|header|footer|aside)>)\s*</p>#i', '$1', $markup );
	$markup = preg_replace( '#<p[^>]*>\s*</p>#i', '', $markup );

	return $markup;
}
add_filter( 'the_content', 'archworld_project_single_content_fallback', 999 );

/**
 * Flush rewrite rules on activation/deactivation.
 */
function archworld_activate_plugin() {
	archworld_register_projects_cpt();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'archworld_activate_plugin' );

function archworld_deactivate_plugin() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'archworld_deactivate_plugin' );
