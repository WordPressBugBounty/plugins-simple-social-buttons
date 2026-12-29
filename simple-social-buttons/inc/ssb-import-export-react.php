<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName
/**
 * SSB Import Export Page Content - React Version.
 *
 * This file replaces the jQuery-based import/export with a React component
 * while maintaining the same functionality.
 *
 * @since 6.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ssb_settings_api = new Ssb_Settings_Structure();
echo '<div class="wrap">';
$GLOBALS['ssb_react_admin']->ssb_render_banner(); // Already printed above the notices, unless in_admin_header was cleared.

// Enqueue necessary scripts and styles for React component.
wp_enqueue_script( 'ssb-import-export-react', plugins_url( '../build/import-export.js', __FILE__ ), array( 'wp-element', 'wp-i18n' ), SSB_VERSION, true );
wp_set_script_translations( 'ssb-import-export-react', 'simple-social-buttons', SSB_PLUGIN_DIR . 'lang' );
wp_enqueue_style( 'ssb-import-export-style', plugins_url( '../build/import-export.css', __FILE__ ), array(), SSB_VERSION );

// Localize script for React component.
wp_localize_script(
	'ssb-import-export-react',
	'ssbImportExportData',
	array(
		'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
		'importNonce' => wp_create_nonce( 'ssb-import-security-check' ),
		'exportNonce' => wp_create_nonce( 'ssb-export-security-check' ),
		'adminUrl'    => admin_url(),
	)
);
?>

<!-- React Root Element: inside the wrap so the sticky header can stay pinned while scrolling. -->
<div id="ssb-import-export-root"></div>
</div>

<script>
	/**
	 * Initialize React component after DOM is ready
	 */
	document.addEventListener('DOMContentLoaded', function() {
		if (window.wp && window.wp.element && window.ssbImportExportComponent) {
			const { render } = window.wp.element;
			const rootElement = document.getElementById('ssb-import-export-root');
			
			if (rootElement) {
				render(
					window.wp.element.createElement(window.ssbImportExportComponent),
					rootElement
				);
			}
		}
	});
</script>
