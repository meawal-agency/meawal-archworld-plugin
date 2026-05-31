<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ArchWorld_Projects_Grid_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'archworld_projects_grid';
	}

	public function get_title() {
		return 'ArchWorld Projects Grid';
	}

	public function get_icon() {
		return 'eicon-posts-grid';
	}

	public function get_categories() {
		return array( 'archworld-widgets' );
	}

	public function get_script_depends() {
		return array( 'archworld-script-projects-grid' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => 'Content',
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'posts_per_page',
			array(
				'label'   => 'Posts Per Page',
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 20,
				'min'     => 1,
				'max'     => 50,
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings       = $this->get_settings_for_display();
		$posts_per_page = isset( $settings['posts_per_page'] ) ? absint( $settings['posts_per_page'] ) : 20;
		$posts_per_page = $posts_per_page > 0 ? $posts_per_page : 20;

		$widget_id = 'archworld-projects-grid-' . esc_attr( $this->get_id() );
		$query     = archworld_get_projects_query( 1, $posts_per_page );
		?>
		<div
			id="<?php echo esc_attr( $widget_id ); ?>"
			class="archworld-projects-grid"
			data-posts-per-page="<?php echo esc_attr( $posts_per_page ); ?>"
		>
			<div class="archworld-projects-grid-items">
				<?php archworld_render_projects_grid_items( $query ); ?>
			</div>

			<?php if ( $query->max_num_pages > 1 ) : ?>
				<nav class="archworld-projects-grid-pagination" aria-label="<?php echo esc_attr__( 'Projects Pagination', 'archworld-plugin' ); ?>">
					<?php for ( $page = 1; $page <= $query->max_num_pages; $page++ ) : ?>
						<button
							type="button"
							class="archworld-grid-page-btn<?php echo 1 === $page ? ' is-active' : ''; ?>"
							data-page="<?php echo esc_attr( $page ); ?>"
						>
							<?php echo esc_html( $page ); ?>
						</button>
					<?php endfor; ?>
				</nav>
			<?php endif; ?>
		</div>
		<?php

		wp_reset_postdata();
	}
}
