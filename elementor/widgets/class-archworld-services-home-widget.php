<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ARCHWORLD_PLUGIN_PATH . 'elementor/widgets/archworld-services-helpers.php';

class ArchWorld_Services_Home_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'archworld_services_home';
	}

	public function get_title() {
		return 'ArchWorld Services (Home)';
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return array( 'archworld-widgets' );
	}

	public function get_keywords() {
		return array( 'archworld', 'services', 'home', 'خدمات' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => 'المحتوى',
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		archworld_services_register_header_controls( $this );

		$this->add_control(
			'services_page_link',
			array(
				'label'       => 'رابط صفحة الخدمات',
				'type'        => \Elementor\Controls_Manager::URL,
				'placeholder' => home_url( '/services/' ),
				'default'     => array(
					'url' => home_url( '/services/' ),
				),
			)
		);

		$this->add_control(
			'show_cta',
			array(
				'label'        => 'إظهار زر عرض جميع الخدمات',
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'cta_text',
			array(
				'label'     => 'نص الزر',
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => 'عرض جميع الخدمات',
				'condition' => array(
					'show_cta' => 'yes',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'categories_section',
			array(
				'label' => 'التصنيفات',
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		archworld_services_register_categories_controls( $this, false );

		$this->end_controls_section();
	}

	protected function render() {
		$settings   = $this->get_settings_for_display();
		$categories = archworld_services_normalize_categories( $settings );

		$base_url = archworld_services_build_page_link();
		if ( ! empty( $settings['services_page_link']['url'] ) ) {
			$base_url = $settings['services_page_link']['url'];
		}
		$base_url = rtrim( (string) $base_url, '/' );

		$show_cta = ! isset( $settings['show_cta'] ) || 'yes' === $settings['show_cta'];
		$cta_text = ! empty( $settings['cta_text'] ) ? $settings['cta_text'] : __( 'عرض جميع الخدمات', 'archworld-plugin' );

		$widget_id = 'archworld-services-home-' . esc_attr( $this->get_id() );
		?>
		<section id="<?php echo esc_attr( $widget_id ); ?>" class="archworld-services archworld-services--home">
			<?php archworld_services_render_section_header( $settings ); ?>

			<div class="archworld-services-home-grid">
				<?php foreach ( $categories as $index => $category ) :
					$slug = $category['category_slug'];
					$link = $base_url . '#' . rawurlencode( $slug );
					$count = count( $category['sub_services'] );
					?>
					<article class="archworld-services-home-card" style="--aw-card-delay: <?php echo esc_attr( $index * 80 ); ?>ms;">
						<a class="archworld-services-home-card-link" href="<?php echo esc_url( $link ); ?>">
							<span class="archworld-services-home-card-accent" aria-hidden="true"></span>
							<span class="archworld-services-home-card-icon archworld-services-category-visual--<?php echo esc_attr( archworld_services_resolve_category_visual( $category ) ); ?>">
								<?php archworld_services_render_category_visual( $category, 'home' ); ?>
							</span>
							<h3 class="archworld-services-home-card-title"><?php echo esc_html( $category['category_title'] ); ?></h3>
							<?php if ( ! empty( $category['category_intro'] ) ) : ?>
								<p class="archworld-services-home-card-text"><?php echo esc_html( $category['category_intro'] ); ?></p>
							<?php endif; ?>
							<?php if ( $count > 0 ) : ?>
								<span class="archworld-services-home-card-meta">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: number of sub-services */
											_n( '%d خدمة فرعية', '%d خدمات فرعية', $count, 'archworld-plugin' ),
											$count
										)
									);
									?>
								</span>
							<?php endif; ?>
							<span class="archworld-services-home-card-more">
								<?php esc_html_e( 'اعرف المزيد', 'archworld-plugin' ); ?>
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
							</span>
						</a>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $show_cta && $base_url ) : ?>
				<div class="archworld-services-home-cta-wrap">
					<a class="archworld-services-home-cta" href="<?php echo esc_url( $base_url ); ?>">
						<?php echo esc_html( $cta_text ); ?>
					</a>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}
}
