<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* -------------------------------------------------------------- helpers */
/**
 * Pull the file id (and optional resourcekey) out of a Google Drive / Docs link.
 * Understands /file/d/ID/view, open?id=ID, uc?id=ID and Docs/Slides/Sheets /d/ID/ links.
 *
 * @return array|null array( 'id' => '', 'key' => '', 'product' => 'drive'|'document'|'presentation'|'spreadsheets' )
 */
function approach_lms_google_file_ref( $url ) {
	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) ) {
		return null;
	}
	$host = strtolower( $parts['host'] );
	if ( 'drive.google.com' !== $host && 'docs.google.com' !== $host ) {
		return null;
	}
	$path  = isset( $parts['path'] ) ? $parts['path'] : '';
	$query = array();
	if ( ! empty( $parts['query'] ) ) {
		parse_str( $parts['query'], $query );
	}
	$id      = '';
	$product = 'drive';
	if ( preg_match( '~^/(?:u/\d+/)?(document|presentation|spreadsheets)/d/([A-Za-z0-9_-]{10,})~', $path, $m ) ) {
		$product = $m[1];
		$id      = $m[2];
	} elseif ( preg_match( '~^/(?:u/\d+/)?file/d/([A-Za-z0-9_-]{10,})~', $path, $m ) ) {
		$id = $m[1];
	} elseif ( isset( $query['id'] ) && preg_match( '~^[A-Za-z0-9_-]{10,}$~', (string) $query['id'] ) && preg_match( '~^/(?:u/\d+/)?(?:open|uc)$~', $path ) ) {
		$id = (string) $query['id'];
	}
	if ( '' === $id ) {
		return null;
	}
	$key = isset( $query['resourcekey'] ) && preg_match( '~^[A-Za-z0-9_-]+$~', (string) $query['resourcekey'] ) ? (string) $query['resourcekey'] : '';
	return array( 'id' => $id, 'key' => $key, 'product' => $product );
}

/** The embeddable address for a Google Drive / Docs / Slides / Sheets link, or '' if it is not one. */
function approach_lms_google_preview_src( $url ) {
	// "Publish to the web" links: docs.google.com/{document|presentation|spreadsheets}/d/e/KEY/pub...
	$parts = wp_parse_url( $url );
	if ( ! empty( $parts['host'] ) && 'docs.google.com' === strtolower( $parts['host'] ) && ! empty( $parts['path'] )
		&& preg_match( '~^/(?:u/\d+/)?(document|presentation|spreadsheets)/d/e/([A-Za-z0-9_-]{10,})~', $parts['path'], $m ) ) {
		$base = 'https://docs.google.com/' . $m[1] . '/d/e/' . $m[2];
		if ( 'presentation' === $m[1] ) {
			return $base . '/embed?start=false&loop=false&delayms=3000';
		}
		if ( 'spreadsheets' === $m[1] ) {
			return $base . '/pubhtml?widget=true&headers=false';
		}
		return $base . '/pub?embedded=true';
	}
	$ref = approach_lms_google_file_ref( $url );
	if ( ! $ref ) {
		return '';
	}
	$base = 'drive' === $ref['product']
		? 'https://drive.google.com/file/d/' . $ref['id'] . '/preview'
		: 'https://docs.google.com/' . $ref['product'] . '/d/' . $ref['id'] . '/preview';
	return $ref['key'] ? $base . '?resourcekey=' . $ref['key'] : $base;
}

/**
 * Canva: turns any Canva design link (/view, /edit, /watch, share links with ?utm...) into its embed address
 * https://www.canva.com/design/ID/TOKEN/view?embed. Short canva.link addresses are followed once (and remembered).
 */
function approach_lms_canva_embed_src( $url ) {
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	if ( preg_match( '~(^|\.)canva\.link$~', $host ) ) {
		$key    = 'approach_canva_' . md5( $url );
		$cached = get_transient( $key );
		if ( false === $cached ) {
			$cached = '';
			$res    = wp_safe_remote_head( $url, array( 'timeout' => 8, 'redirection' => 0 ) );
			if ( ! is_wp_error( $res ) ) {
				$loc = wp_remote_retrieve_header( $res, 'location' );
				if ( is_array( $loc ) ) {
					$loc = reset( $loc );
				}
				$cached = is_string( $loc ) ? $loc : '';
			}
			set_transient( $key, $cached, $cached ? WEEK_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
		}
		if ( ! $cached ) {
			return '';
		}
		$url  = $cached;
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	}
	if ( ! preg_match( '~(^|\.)canva\.com$~', $host ) ) {
		return '';
	}
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	// /design/DESIGNID/TOKEN/view  (the token is optional on some old links)
	if ( ! preg_match( '~/design/([A-Za-z0-9_-]{8,})(?:/([A-Za-z0-9_-]{8,}))?(?:/[a-z]+)?/?$~', $path, $m ) ) {
		return '';
	}
	$src = 'https://www.canva.com/design/' . $m[1] . ( ! empty( $m[2] ) ? '/' . $m[2] : '' ) . '/view?embed';
	return $src;
}

/**
 * Any lesson link that has an official embeddable page (Canva, Google Docs / Slides / Sheets / Drive, Microsoft
 * OneDrive / SharePoint embeds are NOT used because they expose a download button).
 *
 * @return array|null array( 'kind' => 'iframe', 'src' => '...', 'source' => 'canva'|'google' )
 */
function approach_lms_link_embed( $url ) {
	if ( ! $url ) {
		return null;
	}
	$canva = approach_lms_canva_embed_src( $url );
	if ( $canva ) {
		return array( 'kind' => 'iframe', 'src' => $canva, 'source' => 'canva' );
	}
	$google = approach_lms_google_preview_src( $url );
	if ( $google ) {
		return array( 'kind' => 'iframe', 'src' => $google, 'source' => 'google' );
	}
	return null;
}

/**
 * Turn a YouTube / Vimeo / file URL into something the dashboard can play.
 *
 * @param string $url          Video link.
 * @param bool   $allow_drive  Also accept Google Drive links (course lessons only; reviews stay YouTube/Vimeo).
 */
function approach_lms_video_embed( $url, $allow_drive = false ) {
	if ( ! $url ) {
		return null;
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		return array( 'kind' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1' );
	}
	if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
		return array( 'kind' => 'iframe', 'src' => 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1' );
	}
	if ( $allow_drive ) {
		$drive = approach_lms_google_preview_src( $url );
		if ( $drive ) {
			// Same shape as YouTube / Vimeo, so the dashboard shows it in the same video frame.
			return array( 'kind' => 'iframe', 'src' => $drive );
		}
	}
	return array( 'kind' => 'file', 'src' => $url );
}

/** True when the address can be reached from the internet (Microsoft's viewer cannot open localhost or private addresses). */
function approach_lms_url_is_public( $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $host || 'localhost' === $host || preg_match( '~\.(?:local|localhost|test|invalid|example)$~', $host ) ) {
		return false;
	}
	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return (bool) filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}
	return true;
}

/**
 * An embeddable preview for a lesson file the browser cannot show by itself:
 * any Google Drive / Docs / Slides link through Google's own /preview page (and, only if you switch it on,
 * PowerPoint through Microsoft's Office viewer). PDFs and everything else return null (the dashboard keeps handling those).
 *
 * @return array|null array( 'kind' => 'iframe', 'src' => '...', 'source' => 'office'|'google' )
 */
function approach_lms_file_preview( $url ) {
	if ( ! $url ) {
		return null;
	}
	// Canva and Google Docs / Slides / Sheets / Drive links are shown in their own official embed.
	// Turn that off with: add_filter( 'approach_lms_allow_link_embeds', '__return_false' );
	$preview = apply_filters( 'approach_lms_allow_link_embeds', true ) ? approach_lms_link_embed( $url ) : null;
	if ( ! $preview ) {
		$ext = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		// Microsoft's viewer must fetch the file from a public address, so anyone can download it too. Off unless you
		// explicitly allow it: add_filter( 'approach_lms_allow_office_viewer', '__return_true' );
		if ( in_array( $ext, array( 'ppt', 'pptx', 'pps', 'ppsx' ), true ) && apply_filters( 'approach_lms_allow_office_viewer', false ) && approach_lms_url_is_public( $url ) ) {
			$preview = array(
				'kind'   => 'iframe',
				'src'    => 'https://view.officeapps.live.com/op/embed.aspx?src=' . rawurlencode( $url ),
				'source' => 'office',
			);
		}
	}
	/** Filter: change or remove the preview (return null to fall back to the plain file). */
	return apply_filters( 'approach_lms_file_preview', $preview, $url );
}

/** True for links that cannot be shown privately as they are (Google Drive / Docs / Slides links, PowerPoint addresses). */
function approach_lms_file_needs_private_copy( $url ) {
	if ( approach_lms_google_file_ref( $url ) || approach_lms_link_embed( $url ) ) {
		return true;
	}
	$ext = strtolower( pathinfo( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
	return in_array( $ext, array( 'ppt', 'pptx', 'pps', 'ppsx' ), true );
}

/** Build the course payload the student dashboard consumes. */
function approach_lms_course_payload( $post ) {
	$modules = array();
	foreach ( approach_lms_curriculum( $post->ID ) as $module ) {
		$resources = array();
		foreach ( (array) ( isset( $module['lessons'] ) ? $module['lessons'] : array() ) as $l ) {
			// Files students may not download are never sent as an address: PDFs are streamed privately, anything else is hidden.
			$file_url = $l['fileUrl'];
			$private  = '';
			$notice   = '';
			$preview  = null;
			if ( $file_url && empty( $l['allowDownload'] ) ) {
				$mode = approach_lms_private_mode( $file_url );
				if ( 'pdf' === $mode ) {
					$private  = true;
					$file_url = '';
				} elseif ( 'slides' === $mode ) {
					// PowerPoint: the dashboard shows our own viewer page in its frame; the file's address is never sent.
					$viewer   = approach_lms_slides_viewer_url( $post->post_name, $l['id'] );
					$file_url = $viewer;
					$preview  = array( 'kind' => 'iframe', 'src' => $viewer, 'source' => 'approach-slides' );
				} elseif ( 'blocked' === $mode ) {
					$is_slides = function_exists( 'approach_lms_is_slides_url' ) && approach_lms_is_slides_url( $file_url );
					$file_url  = '';
					$notice    = __( 'This material is not available for private viewing yet. Please contact your instructor.', 'approach-courses' );
					if ( current_user_can( 'manage_options' ) && $is_slides ) {
						$notice = __( 'Admin note: this server cannot convert PowerPoint files (LibreOffice is not installed or PHP is not allowed to run it). In PowerPoint use File > Export > PDF, then upload the PDF with "Upload private PDF" in the lesson. Students see "not available" until then.', 'approach-courses' );
					}
				} elseif ( approach_lms_file_needs_private_copy( $file_url ) && ! approach_lms_file_preview( $file_url ) ) {
					// A Google Drive / Slides link or a PowerPoint address: opening it would let students download it.
					$is_slides = function_exists( 'approach_lms_is_slides_url' ) && approach_lms_is_slides_url( $file_url );
					$file_url  = '';
					$notice    = __( 'This material is not available for private viewing yet. Please contact your instructor.', 'approach-courses' );
					if ( current_user_can( 'manage_options' ) ) {
						$notice = $is_slides
							? __( 'Admin note: this server cannot convert PowerPoint files (LibreOffice is not installed or PHP is not allowed to run it). In PowerPoint use File > Export > PDF, then upload the PDF with "Upload private PDF" in the lesson. Students see "not available" until then.', 'approach-courses' )
							: __( 'Admin note: Google Drive / Slides links cannot be shown privately. Download the deck as PDF or PowerPoint and upload it with "Upload private PDF" in the lesson. Students see "not available" until then.', 'approach-courses' );
					}
				}
			}
			$resources[] = array(
				'id'            => $l['id'],
				'title'         => $l['title'],
				'type'          => $l['type'],
				'kind'          => $l['kind'],
				'meta'          => $l['meta'],
				'minutes'       => (int) $l['minutes'],
				'video'         => approach_lms_video_embed( $l['videoUrl'], true ),
				'fileUrl'       => $file_url,
				'protectedFile' => $private ? true : false,
				'fileNotice'    => $notice,
				'filePreview'   => $preview ? $preview : ( $file_url ? approach_lms_file_preview( $file_url ) : null ),
				'allowDownload' => ! empty( $l['allowDownload'] ),
				'sections'      => $l['sections'],
				'quiz'          => $l['quiz'],
			);
		}
		$modules[] = array(
			'id'          => $module['id'],
			'title'       => $module['title'],
			'description' => $module['description'],
			'resources'   => $resources,
		);
	}
	$short = get_post_meta( $post->ID, '_approach_short_title', true );
	$inst  = get_post_meta( $post->ID, '_approach_instructor', true );
	return array(
		'slug'        => $post->post_name,
		'title'       => $post->post_title,
		'shortTitle'  => $short ? $short : $post->post_title,
		'image'       => approach_lms_course_image_url( $post->ID ),
		'instructor'  => $inst ? $inst : get_bloginfo( 'name' ),
		'description' => wp_strip_all_tags( get_the_excerpt( $post ) ),
		'modules'     => $modules,
	);
}

/* --------------------------------------------------------------- routes */
add_action( 'rest_api_init', function () {
	$ns = 'approach/v1';

	register_rest_route( $ns, '/checkout', array(
		'methods'             => 'POST',
		'callback'            => 'approach_lms_rest_checkout',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( $ns, '/stripe-webhook', array(
		'methods'             => 'POST',
		'callback'            => 'approach_lms_rest_webhook',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( $ns, '/me', array(
		'methods'             => 'GET',
		'callback'            => 'approach_lms_rest_me',
		'permission_callback' => function () { return is_user_logged_in(); },
	) );
	register_rest_route( $ns, '/progress', array(
		'methods'             => 'POST',
		'callback'            => 'approach_lms_rest_progress',
		'permission_callback' => function () { return is_user_logged_in(); },
	) );
} );

function approach_lms_rest_checkout( WP_REST_Request $req ) {
	// Light rate limit: 12 attempts per 10 minutes per IP.
	$key   = 'approach_rl_' . md5( approach_lms_client_ip() );
	$tries = (int) get_transient( $key );
	if ( $tries >= 12 ) {
		return new WP_REST_Response( array( 'message' => __( 'Too many attempts. Please wait a few minutes and try again.', 'approach-courses' ) ), 429 );
	}
	set_transient( $key, $tries + 1, 10 * MINUTE_IN_SECONDS );

	$course = approach_lms_get_course( $req->get_param( 'course' ) );
	if ( ! $course ) {
		return new WP_REST_Response( array( 'message' => __( 'Course not found.', 'approach-courses' ) ), 404 );
	}

	if ( is_user_logged_in() ) {
		$user  = wp_get_current_user();
		$buyer = array(
			'user_id' => $user->ID,
			'email'   => $user->user_email,
			'name'    => trim( $user->first_name . ' ' . $user->last_name ) ? trim( $user->first_name . ' ' . $user->last_name ) : $user->display_name,
			'phone'   => (string) get_user_meta( $user->ID, 'approach_phone', true ),
		);
		if ( approach_lms_user_has_access( $user->ID, $course->ID ) ) {
			return new WP_REST_Response( array( 'message' => __( 'You already have access to this course.', 'approach-courses' ), 'redirect' => approach_lms_dashboard_url( $course->post_name ) ), 409 );
		}
	} else {
		$buyer = array(
			'user_id' => 0,
			'email'   => sanitize_email( (string) $req->get_param( 'email' ) ),
			'name'    => sanitize_text_field( (string) $req->get_param( 'name' ) ),
			'phone'   => sanitize_text_field( (string) $req->get_param( 'phone' ) ),
		);
		if ( '' === trim( $buyer['name'] ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Please enter your full name.', 'approach-courses' ) ), 400 );
		}
	}

	$result = approach_lms_create_checkout( $course, $buyer, (string) $req->get_param( 'return_url' ) );
	if ( is_wp_error( $result ) ) {
		$data   = $result->get_error_data();
		$status = ( is_array( $data ) && isset( $data['status'] ) ) ? (int) $data['status'] : 400;
		$body   = array( 'message' => $result->get_error_message() );
		if ( is_array( $data ) && isset( $data['login'] ) ) {
			$body['login'] = $data['login'];
		}
		// Do not leak Stripe internals to the public.
		if ( 'stripe_error' === $result->get_error_code() && ! current_user_can( 'manage_options' ) ) {
			$body['message'] = __( 'We could not start checkout. Please try again or contact support.', 'approach-courses' );
		}
		return new WP_REST_Response( $body, $status >= 400 && $status < 600 ? $status : 400 );
	}
	return new WP_REST_Response( array( 'url' => $result['url'] ), 200 );
}

function approach_lms_rest_webhook( WP_REST_Request $req ) {
	$secret = approach_lms_option( 'stripe_webhook_secret' );
	$body   = $req->get_body();
	$sig    = $req->get_header( 'stripe-signature' );
	if ( ! approach_lms_verify_stripe_signature( $body, (string) $sig, $secret ) ) {
		return new WP_REST_Response( array( 'error' => 'invalid signature' ), 400 );
	}
	$event = json_decode( $body, true );
	if ( ! is_array( $event ) ) {
		return new WP_REST_Response( array( 'error' => 'invalid payload' ), 400 );
	}
	approach_lms_handle_stripe_event( $event );
	return new WP_REST_Response( array( 'received' => true ), 200 );
}

function approach_lms_rest_me() {
	$user    = wp_get_current_user();
	$first   = $user->first_name ? $user->first_name : $user->display_name;
	$full    = trim( $user->first_name . ' ' . $user->last_name );
	$full    = $full ? $full : $user->display_name;
	$initial = '';
	foreach ( array_slice( preg_split( '/\s+/', $full ), 0, 2 ) as $part ) {
		$initial .= function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $part, 0, 1 ) ) : strtoupper( substr( $part, 0, 1 ) );
	}

	if ( current_user_can( 'manage_options' ) ) {
		$ids = get_posts( array( 'post_type' => 'approach_course', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'menu_order date', 'order' => 'ASC' ) );
	} else {
		$ids = approach_lms_user_course_ids( $user->ID );
	}
	$courses = array();
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( $post && 'approach_course' === $post->post_type && in_array( $post->post_status, array( 'publish', 'private' ), true ) ) {
			$courses[] = approach_lms_course_payload( $post );
		}
	}

	$response = new WP_REST_Response( array(
		'user'     => array( 'id' => $user->ID, 'firstName' => $first, 'initials' => $initial ? $initial : 'ST' ),
		'courses'  => $courses,
		'progress' => (object) approach_lms_get_progress( $user->ID ),
		'homeUrl'  => home_url( '/' ),
		'preview'  => current_user_can( 'manage_options' ),
	), 200 );
	$response->header( 'Cache-Control', 'no-store, private' );
	return $response;
}

function approach_lms_rest_progress( WP_REST_Request $req ) {
	$user   = wp_get_current_user();
	$course = approach_lms_get_course( (string) $req->get_param( 'course' ) );
	if ( ! $course ) {
		return new WP_REST_Response( array( 'message' => 'Course not found.' ), 404 );
	}
	// Admins previewing a course do not create student progress rows.
	if ( ! approach_lms_user_has_access( $user->ID, $course->ID ) ) {
		return new WP_REST_Response( array( 'saved' => false ), 200 );
	}
	$data = $req->get_param( 'data' );
	if ( ! is_array( $data ) || strlen( wp_json_encode( $data ) ) > 400000 ) {
		return new WP_REST_Response( array( 'message' => 'Invalid progress.' ), 400 );
	}
	approach_lms_save_progress( $user->ID, $course->ID, $data, (int) $req->get_param( 'percent' ), (int) $req->get_param( 'seconds' ) );
	return new WP_REST_Response( array( 'saved' => true ), 200 );
}
