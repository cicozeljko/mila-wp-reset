<?php
/**
 * Small rendering helpers for admin templates.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Inline SVG icon set and output helpers.
 */
class Template {

	/**
	 * Inline SVG definitions (inner markup only, 24x24 viewBox).
	 *
	 * @return array<string, string>
	 */
	private static function icons() {
		return array(
			'reset'       => '<path d="M4 12a8 8 0 1 0 2.4-5.7"/><polyline points="4 4 4 9 9 9"/>',
			'snapshot'    => '<path d="M4 8h3l1.6-2.2h6.8L17 8h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13.2" r="3.4"/>',
			'tools'       => '<path d="M5 19l7.2-7.2"/><path d="M14 5a4.6 4.6 0 0 0 5 5l-7.4 7.4a2.1 2.1 0 0 1-3-3L16 7"/>',
			'collections' => '<path d="M12 3 3 8l9 5 9-5-9-5Z"/><path d="m3 12.5 9 5 9-5"/><path d="m3 17 9 5 9-5"/>',
			'settings'    => '<line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="8" cy="18" r="2"/>',
			'info'        => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
			'help'        => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.3a2.5 2.5 0 1 1 4.1 1.9c-.8.6-1.4 1.1-1.4 2.1"/><path d="M12.3 16.9h.01"/>',
			'warning'     => '<path d="M12 4 3 20h18L12 4Z"/><path d="M12 10v4"/><path d="M12 17h.01"/>',
			'check'       => '<polyline points="5 12.5 10 17.5 19 7"/>',
			'close'       => '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
			'trash'       => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v5"/><path d="M14 11v5"/>',
			'download'    => '<path d="M12 4v11"/><polyline points="7.5 11 12 15.5 16.5 11"/><path d="M4 19h16"/>',
			'play'        => '<path d="M8 5.5v13l11-6.5-11-6.5Z"/>',
			'restore'     => '<path d="M20 12a8 8 0 1 1-2.4-5.7"/><polyline points="20 4 20 9 15 9"/>',
			'compare'     => '<rect x="3" y="5" width="7.5" height="14" rx="1.5"/><rect x="13.5" y="5" width="7.5" height="14" rx="1.5"/><path d="M6.7 9h.1"/><path d="M6.7 12.5h.1"/><path d="M17.2 9h.1"/><path d="M17.2 12.5h.1"/>',
			'clock'       => '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/>',
			'chevron'     => '<polyline points="6 9 12 15 18 9"/>',
			'files'       => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2.5h8a2 2 0 0 1 2 2V18a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>',
			'comments'    => '<path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-7l-4.5 3.5V17H6a2 2 0 0 1-2-2V6Z"/><path d="M8 9h8"/><path d="M8 12.5h5"/>',
			'options'     => '<path d="M4 7h9"/><circle cx="16.5" cy="7" r="2.2"/><path d="M20 17h-9"/><circle cx="7.5" cy="17" r="2.2"/>',
			'posts'       => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4"/><path d="M9 12h6"/><path d="M9 16h6"/>',
			'pages'       => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18"/><path d="M9 9v11"/>',
			'tags'        => '<path d="M3 12V4h8l9.5 9.5a1.8 1.8 0 0 1 0 2.6l-5.4 5.4a1.8 1.8 0 0 1-2.6 0L3 12Z"/><circle cx="7.5" cy="8.5" r="1.4"/>',
			'users'       => '<circle cx="9" cy="8.5" r="3.2"/><path d="M3 19.5c.5-3.2 2.9-5 6-5s5.5 1.8 6 5"/><path d="M16 5.6a3 3 0 0 1 0 5.8"/><path d="M17.5 14.9c2 .5 3.2 2 3.5 4.1"/>',
			'local'       => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/>',
			'tables'      => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M3 15h18"/><path d="M9 4v16"/><path d="M15 4v16"/>',
			'save'        => '<path d="M5 3h11l3 3v15H5V3Z"/><path d="M8 3v6h8V3"/><rect x="8" y="13" width="8" height="5" rx="1"/>',
			'external'    => '<path d="M13 5h6v6"/><path d="M19 5 10 14"/><path d="M19 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h4"/>',
			'shield'      => '<path d="M12 3 4.5 6v5.5c0 4.5 3 7.9 7.5 9.5 4.5-1.6 7.5-5 7.5-9.5V6L12 3Z"/><polyline points="8.5 12 11 14.5 15.5 9.5"/>',
			'history'     => '<path d="M4 12a8 8 0 1 0 2.4-5.7"/><polyline points="4 4 4 9 9 9"/><polyline points="12 8 12 12.5 15.5 14.5"/>',
		);
	}

	/**
	 * Output an inline SVG icon.
	 *
	 * @param string $name Icon name.
	 * @param int    $size Pixel size.
	 * @return void
	 */
	public static function icon( $name, $size = 18 ) {
		$icons = self::icons();
		$inner = isset( $icons[ $name ] ) ? $icons[ $name ] : $icons['info'];
		$size  = (string) (int) $size;

		printf(
			'<svg class="mwr-icon mwr-icon--%1$s" width="%2$s" height="%2$s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
			esc_attr( $name ),
			esc_attr( $size ),
			$inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from the icon map above.
		);
	}

	/**
	 * Output the plugin logo mark.
	 *
	 * @param int $size Pixel size.
	 * @return void
	 */
	public static function logo( $size = 44 ) {
		$size = (int) $size;
		?>
		<svg class="mwr-logo" width="<?php echo esc_attr( $size ); ?>" height="<?php echo esc_attr( $size ); ?>" viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false">
			<defs>
				<linearGradient id="mwr-logo-gradient" x1="4" y1="4" x2="44" y2="44" gradientUnits="userSpaceOnUse">
					<stop offset="0" stop-color="#e0458d"/>
					<stop offset="1" stop-color="#8e1246"/>
				</linearGradient>
			</defs>
			<rect x="2" y="2" width="44" height="44" rx="13" fill="url(#mwr-logo-gradient)"/>
			<path d="M24 13.5a10.5 10.5 0 1 1-9.2 5.6" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>
			<path d="M13 12.5v7h7" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
			<circle cx="24" cy="24" r="3.2" fill="#ffd6e8"/>
		</svg>
		<?php
	}
}
