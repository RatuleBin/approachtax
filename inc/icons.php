<?php
/**
 * Inline SVG icons (same set as the original design).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function approach_icon_paths() {
	return array(
		'arrow'     => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
		'book'      => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>',
		'calendar'  => '<path d="M8 2v4M16 2v4M3 10h18"/><rect x="3" y="4" width="18" height="18" rx="2"/>',
		'cart'      => '<circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.5 11h10l2-7H7"/>',
		'check'     => '<path d="m5 12 4 4L19 6"/>',
		'chevron'   => '<path d="m6 9 6 6 6-6"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'community' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
		'feedback'  => '<path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/><path d="M8 9h8M8 13h5"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
		'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'play'      => '<path d="m9 7 8 5-8 5Z"/>',
		'quote'     => '<path d="M10 11H5a4 4 0 0 0 4 4v2a4 4 0 0 1-4 4"/><path d="M21 11h-5a4 4 0 0 0 4 4v2a4 4 0 0 1-4 4"/>',
		'send'      => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
		'spark'     => '<path d="m12 3-1.7 4.3L6 9l4.3 1.7L12 15l1.7-4.3L18 9l-4.3-1.7Z"/><path d="m19 16-.8 2.2L16 19l2.2.8L19 22l.8-2.2L22 19l-2.2-.8Z"/>',
		'target'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'x'         => '<path d="M6 6l12 12M18 6 6 18"/>',
	);
}

/**
 * Echo an inline SVG icon.
 */
function approach_icon( $name, $class = 'size-5' ) {
	$paths = approach_icon_paths();
	if ( ! isset( $paths[ $name ] ) ) {
		return;
	}
	printf(
		'<svg aria-hidden="true" class="%s" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">%s</svg>',
		esc_attr( $class ),
		$paths[ $name ] // phpcs:ignore WordPress.Security.EscapeOutput -- static markup defined above.
	);
}
