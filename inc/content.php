<?php
/**
 * Homepage content. Edit the text here (or replace the whole homepage with Elementor).
 * Prices, lesson counts and learner counts for the three programs are defined here.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function approach_img( $file ) {
	return get_template_directory_uri() . '/assets/img/' . $file;
}

function approach_courses() {
	// With the Approach Courses plugin active, courses (and prices) come from WordPress.
	if ( function_exists( 'approach_lms_cards' ) ) {
		$cards = approach_lms_cards();
		if ( $cards ) {
			return $cards;
		}
	}

	// Fallback (plugin not active): the original static cards, display only.
	$static = array(
		array( 'Most popular', 'Mastering the Individual Tax Return', 'Build real-world confidence preparing accurate individual returns from start to finish.', '25 lessons', '570 learners', '$500', 'individual-tax-return', 'course-tax.jpeg' ),
		array( 'Business essentials', 'Mastering the Credit System', 'Understand credit fundamentals and guide clients toward stronger financial outcomes.', '6 lessons', '14 learners', '$500', 'credit-system', 'course-credit.jpeg' ),
		array( 'Full access', 'Haitian Pro Traders Hub', 'A practical learning community built to turn knowledge into repeatable skills.', '15 lessons', '268 learners', '$1,000', 'haitian-pro-traders', 'course-trading.jpeg' ),
	);
	$out = array();
	foreach ( $static as $i => $c ) {
		$out[] = array(
			'id'          => 0,
			'slug'        => $c[6],
			'title'       => $c[1],
			'description' => $c[2],
			'eyebrow'     => $c[0],
			'image_url'   => approach_img( $c[7] ),
			'lessons'     => $c[3],
			'students'    => $c[4],
			'price'       => $c[5],
			'owned'       => true, // No plugin: the arrow simply opens the dashboard.
			'open'        => false,
			'dashboard'   => function_exists( 'approach_course_url' ) ? approach_course_url( $c[6] ) : '#',
		);
	}
	return $out;
}

function approach_faqs() {
	return array(
		array( 'Who is this tax class for?', 'It is designed for complete beginners, aspiring tax professionals, and experienced preparers ready to sharpen their skills or grow a tax business.' ),
		array( 'Do I need prior tax experience?', 'No. We start with the fundamentals and build toward advanced concepts using clear instruction, real-world examples, and guided practice.' ),
		array( 'Will I receive a certificate?', 'Yes. Students who successfully complete eligible programs receive a certificate of completion to recognize their progress.' ),
		array( 'Can I learn on my own schedule?', 'Yes. On-demand lessons let you learn at your pace, while live sessions and community support keep you connected and accountable.' ),
	);
}

function approach_stats() {
	return array(
		array( '570+', 'active learners' ),
		array( '5+', 'years of expertise' ),
		array( '25', 'guided lessons' ),
		array( '4.9/5', 'learner rating' ),
	);
}

function approach_features() {
	return array(
		array( 'book', 'Learn by doing', 'Interactive modules, practical case studies, and guided exercises turn complex tax concepts into lasting skills.' ),
		array( 'target', 'Your personal pathway', 'Flexible study plans adapt to your pace, goals, and experience—without losing momentum.' ),
		array( 'community', 'People in your corner', 'Connect with instructors and fellow learners through live sessions and a supportive community.' ),
		array( 'feedback', 'Feedback that matters', 'Get clear, actionable guidance on your work so you always know what to improve next.' ),
	);
}

function approach_roadmap() {
	return array(
		array( '01', 'Build the foundation', 'Learn the tax concepts that matter.' ),
		array( '02', 'Practice on real scenarios', 'Apply knowledge with guided casework.' ),
		array( '03', 'Grow with expert support', 'Get unstuck and refine your skills.' ),
		array( '04', 'Step into your future', 'Complete your path with confidence.' ),
	);
}

function approach_benefits() {
	return array( 'Expert-led instruction', 'Flexible, on-demand access', 'Practical learning resources', 'A community that supports you' );
}

/** Default header menu (used until a menu is assigned to "Primary menu"). */
function approach_default_menu() {
	return array(
		array( 'Programs', home_url( '/#programs' ) ),
		array( 'Why us', home_url( '/#why-us' ) ),
		array( 'About', home_url( '/#about' ) ),
		array( 'Resources', home_url( '/#resources' ) ),
		array( 'Contact', function_exists( 'approach_contact_url' ) ? approach_contact_url() : home_url( '/contact/' ) ),
	);
}

/**
 * Optional hand-designed cards for the homepage Programs section.
 * Empty by default: the section is built entirely from the courses in the Approach Courses plugin.
 * To add a designed card, add an array with: style (light|navy|green), badge, duration, title, text,
 * modules (list of [title, subtitle]) or points (list of strings), course (plugin course slug/ID), price, url.
 */
function approach_programs() {
	return array();
}

/** Courses from the Approach Courses plugin (empty when the plugin is not active). */
function approach_plugin_courses() {
	if ( ! function_exists( 'approach_lms_cards' ) ) {
		return array();
	}
	$cards = approach_lms_cards();
	if ( ! is_array( $cards ) ) {
		return array();
	}
	$defaults = array(
		'id' => 0, 'slug' => '', 'title' => '', 'description' => '', 'eyebrow' => '', 'lessons' => '',
		'students' => '', 'price' => '', 'owned' => false, 'open' => false, 'dashboard' => '#',
	);
	$out = array();
	foreach ( $cards as $c ) {
		if ( is_array( $c ) ) {
			$out[] = array_merge( $defaults, $c );
		}
	}
	return $out;
}

/** The plugin course linked to a program card: by 'course' (slug or ID), else by identical title. */
function approach_program_course( $program ) {
	$needle = isset( $program['course'] ) ? trim( (string) $program['course'] ) : '';
	foreach ( approach_plugin_courses() as $c ) {
		if ( '' !== $needle && ( (string) $c['slug'] === $needle || (string) $c['id'] === $needle ) ) {
			return $c;
		}
		if ( '' === $needle && 0 === strcasecmp( trim( $c['title'] ), trim( $program['title'] ) ) ) {
			return $c;
		}
	}
	return null;
}

/**
 * Final list of program cards for the homepage, newest first.
 *
 * - Every course in the Approach Courses plugin gets a card, so a course added in the backend appears
 *   automatically (newest = highest course ID = first).
 * - A designed card from approach_programs() above takes over the plugin course it is linked to
 *   (see 'course'), keeping its richer content.
 * - Designed cards that are not linked to a course yet rank just above the courses that existed when
 *   the site first loaded this section, and below any course added afterwards.
 */
function approach_program_cards() {
	$courses = approach_plugin_courses();
	$max     = 0;
	foreach ( $courses as $c ) {
		$max = max( $max, (int) $c['id'] );
	}

	$baseline = get_option( 'approach_programs_baseline', false );
	if ( false === $baseline ) {
		$baseline = 0;
		if ( $courses ) {
			$baseline = $max;
			update_option( 'approach_programs_baseline', $max, false );
		}
	}
	$baseline = (int) $baseline;

	$cards = array();
	$used  = array();
	foreach ( approach_programs() as $i => $p ) {
		$c                = approach_program_course( $p );
		$p['curated']     = true;
		$p['course_data'] = $c;
		if ( $c ) {
			$used[ (string) $c['id'] ] = true;
			$p['rank']                 = (float) $c['id'];
		} else {
			$p['rank'] = $baseline + 0.5 - $i * 0.01;
		}
		$cards[] = $p;
	}

	foreach ( $courses as $c ) {
		if ( isset( $used[ (string) $c['id'] ] ) ) {
			continue;
		}
		$points = ! empty( $c['features'] ) && is_array( $c['features'] ) ? $c['features'] : array();
		if ( ! $points ) {
			foreach ( array( 'lessons', 'students' ) as $k ) {
				if ( ! empty( $c[ $k ] ) ) {
					$points[] = array( 'title' => $c[ $k ], 'desc' => '' );
				}
			}
		}
		$cards[] = array(
			'style'       => '',
			'badge'       => ! empty( $c['eyebrow'] ) ? $c['eyebrow'] : 'Course',
			'duration'    => ! empty( $c['lessons'] ) ? $c['lessons'] : '',
			'title'       => $c['title'],
			'text'        => isset( $c['description'] ) ? $c['description'] : '',
			'points'      => $points,
			'price'       => '',
			'url'         => '',
			'curated'     => false,
			'course_data' => $c,
			'rank'        => (float) $c['id'],
		);
	}

	foreach ( $cards as $k => $card ) {
		$cards[ $k ]['_i'] = $k;
	}
	usort( $cards, function ( $a, $b ) {
		// A course whose badge is "Most popular" always comes first.
		$pa = isset( $a['badge'] ) && 0 === strcasecmp( trim( $a['badge'] ), 'Most popular' ) ? 1 : 0;
		$pb = isset( $b['badge'] ) && 0 === strcasecmp( trim( $b['badge'] ), 'Most popular' ) ? 1 : 0;
		if ( $pa !== $pb ) {
			return $pb - $pa;
		}
		if ( $a['rank'] === $b['rank'] ) {
			return $a['_i'] - $b['_i'];
		}
		return $a['rank'] < $b['rank'] ? 1 : -1;
	} );

	$cycle = array( 'navy', 'light', 'green' );
	foreach ( $cards as $k => $card ) {
		if ( '' === $card['style'] ) {
			$prev  = $k > 0 ? $cards[ $k - 1 ]['style'] : '';
			$next  = isset( $cards[ $k + 1 ] ) ? $cards[ $k + 1 ]['style'] : '';
			$style = $cycle[ $k % 3 ];
			foreach ( array_merge( array_slice( $cycle, $k % 3 ), array_slice( $cycle, 0, $k % 3 ) ) as $try ) {
				if ( $try !== $prev && $try !== $next ) {
					$style = $try;
					break;
				}
			}
			$cards[ $k ]['style'] = $style;
		}
	}
	return $cards;
}
