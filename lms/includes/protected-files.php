<?php
/**
 * Private lesson files.
 *
 * A PDF uploaded with "Upload private PDF" is stored in wp-content/uploads/approach-private/, a folder the web
 * server refuses to serve directly (.htaccess). Students never receive the file's address: the dashboard asks
 * /wp-json/approach/v1/file, which checks that the person is signed in AND enrolled, and then streams the bytes
 * to the dashboard, which draws the pages on a canvas (no download button, no address to copy).
 *
 * PowerPoint (.pptx / .ppsx) uploaded the same way is stored in the same locked folder and shown slide by slide by the
 * browser itself (assets/slides-viewer, bundled pptx-preview). No LibreOffice, Google or Microsoft viewer is involved.
 * Legacy .ppt / .pps files, and sites that opt in with the 'approach_lms_convert_slides_to_pdf' filter, are converted
 * to a private PDF on the server (LibreOffice) instead.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ------------------------------------------------------------ locations */
function approach_lms_private_dir() {
	$up = wp_get_upload_dir();
	return array(
		'path' => trailingslashit( $up['basedir'] ) . 'approach-private',
		'url'  => trailingslashit( $up['baseurl'] ) . 'approach-private',
	);
}

/** Create the private folder and lock it. Returns true when the folder is ready. */
function approach_lms_private_ensure() {
	$dir = approach_lms_private_dir();
	if ( ! wp_mkdir_p( $dir['path'] ) ) {
		return false;
	}
	$ht = $dir['path'] . '/.htaccess';
	if ( ! file_exists( $ht ) ) {
		$rules = "Options -Indexes\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n";
		file_put_contents( $ht, $rules ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	$ix = $dir['path'] . '/index.php';
	if ( ! file_exists( $ix ) ) {
		file_put_contents( $ix, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return true;
}

/**
 * Turn an address inside the uploads folder into a real file path, or return '' when it is not a local upload
 * (or tries to escape the uploads folder).
 */
function approach_lms_upload_path_from_url( $url ) {
	$up   = wp_get_upload_dir();
	$base = trailingslashit( $up['baseurl'] );
	$url  = (string) strtok( (string) $url, '?#' );
	if ( 0 !== strpos( $url, $base ) ) {
		// Allow http/https mismatch.
		$alt = preg_replace( '~^https?:~', preg_match( '~^https:~', $base ) ? 'http:' : 'https:', $base );
		if ( 0 !== strpos( $url, $alt ) ) {
			return '';
		}
		$url = $base . substr( $url, strlen( $alt ) );
	}
	$rel  = rawurldecode( substr( $url, strlen( $base ) ) );
	$path = wp_normalize_path( trailingslashit( $up['basedir'] ) . $rel );
	$real = realpath( $path );
	$root = realpath( $up['basedir'] );
	if ( ! $real || ! $root ) {
		return '';
	}
	$real = wp_normalize_path( $real );
	$root = trailingslashit( wp_normalize_path( $root ) );
	return ( 0 === strpos( $real, $root ) && is_file( $real ) ) ? $real : '';
}

function approach_lms_url_ext( $url ) {
	return strtolower( pathinfo( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
}

/**
 * How the dashboard should treat a lesson file that students may NOT download.
 *
 * @return string 'pdf' (render privately), 'slides' (private browser slide viewer), 'blocked' (a local file that cannot be shown privately, so it is hidden), or ''
 *                (not a local upload: keep the old behaviour, e.g. a Google Drive link).
 */
function approach_lms_private_mode( $file_url ) {
	if ( ! $file_url ) {
		return '';
	}
	// .pptx / .ppsx (local upload OR any http(s) address) is drawn by the browser in the private slide viewer.
	if ( approach_lms_is_ooxml_slides_url( $file_url ) && approach_lms_slides_native() ) {
		return 'slides';
	}
	// Other PowerPoint links are converted to a private PDF the first time they are opened.
	if ( approach_lms_is_slides_url( $file_url ) && approach_lms_can_convert_slides() ) {
		return 'pdf';
	}
	if ( ! approach_lms_upload_path_from_url( $file_url ) ) {
		// A PDF at any http(s) address (Dropbox, a website...) is fetched by the server and streamed like an upload.
		return ( 'pdf' === approach_lms_url_ext( $file_url ) && preg_match( '~^https?://~i', $file_url ) ) ? 'pdf' : '';
	}
	return 'pdf' === approach_lms_url_ext( $file_url ) ? 'pdf' : 'blocked';
}

function approach_lms_is_slides_url( $url ) {
	return in_array( approach_lms_url_ext( $url ), array( 'ppt', 'pptx', 'pps', 'ppsx' ), true );
}

/** Modern PowerPoint files (zip based). Only these can be drawn by the browser viewer. */
function approach_lms_is_ooxml_slides_url( $url ) {
	return in_array( approach_lms_url_ext( $url ), array( 'pptx', 'ppsx' ), true );
}

/**
 * True when .pptx / .ppsx files are shown by the browser viewer (the default). Sites that prefer LibreOffice's
 * rendering can switch back, if the server has it: add_filter( 'approach_lms_convert_slides_to_pdf', '__return_true' );
 */
function approach_lms_slides_native() {
	return ! ( apply_filters( 'approach_lms_convert_slides_to_pdf', false ) && approach_lms_can_convert_slides() );
}

/** Address of the private slide viewer page for one lesson (it carries no secret: the file itself needs sign-in + enrolment). */
function approach_lms_slides_viewer_url( $course_slug, $lesson_id ) {
	return add_query_arg(
		array(
			'course' => $course_slug,
			'lesson' => $lesson_id,
			'v'      => APPROACH_LMS_VERSION,
		),
		APPROACH_LMS_URL . 'assets/slides-viewer/viewer.html'
	);
}

/**
 * Path of the PowerPoint file behind a lesson address: the local upload itself, or (for an http(s) link such as a
 * Dropbox share) a copy fetched by the server and cached for a day inside the locked folder.
 *
 * @return string|WP_Error
 */
function approach_lms_slides_source_for_url( $url ) {
	$local = approach_lms_upload_path_from_url( $url );
	if ( $local ) {
		return $local;
	}
	if ( ! approach_lms_private_ensure() ) {
		return new WP_Error( 'no_dir', 'Private folder is not writable.' );
	}
	$dir   = approach_lms_private_dir();
	$ext   = approach_lms_url_ext( $url );
	$cache = $dir['path'] . '/slides-' . md5( $url ) . '.' . $ext;
	if ( is_file( $cache ) && ( time() - filemtime( $cache ) ) < DAY_IN_SECONDS ) {
		return $cache;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$tmp = wp_tempnam( 'slides.' . $ext );
	$res = wp_safe_remote_get( approach_lms_direct_download_url( $url ), array( 'timeout' => 120, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => 150 * MB_IN_BYTES ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		if ( is_file( $cache ) ) { // keep serving an older copy if the source is temporarily unreachable
			return $cache;
		}
		$why = is_wp_error( $res ) ? $res->get_error_message() : 'the address answered with HTTP ' . (int) wp_remote_retrieve_response_code( $res );
		return new WP_Error( 'fetch_failed', 'The server could not download the PowerPoint link (' . $why . '). Use a direct file link, or upload the file with the private upload button.' );
	}
	if ( 0 !== strpos( (string) file_get_contents( $tmp, false, null, 0, 2 ), 'PK' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		return new WP_Error( 'not_pptx', 'That link opened a web page instead of the PowerPoint file (it may need a sign-in, or it is a share page rather than a direct download link). Use a direct file link, or upload the file with the private upload button.' );
	}
	$moved = @copy( $tmp, $cache ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	return $moved ? $cache : new WP_Error( 'move_failed', 'The PowerPoint copy could not be saved. Check that wp-content/uploads is writable.' );
}

/**
 * Path of a PDF behind an http(s) lesson link: fetched by the server, checked to be a real PDF and cached for a day
 * in the locked folder, so students get it through the private viewer (no address, no download button).
 *
 * @return string|WP_Error
 */
function approach_lms_remote_pdf_for_url( $url ) {
	if ( ! approach_lms_private_ensure() ) {
		return new WP_Error( 'no_dir', 'Private folder is not writable.' );
	}
	$dir   = approach_lms_private_dir();
	$cache = $dir['path'] . '/remote-' . md5( $url ) . '.pdf';
	if ( is_file( $cache ) && ( time() - filemtime( $cache ) ) < DAY_IN_SECONDS ) {
		return $cache;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$tmp = wp_tempnam( 'remote.pdf' );
	$res = wp_safe_remote_get( approach_lms_direct_download_url( $url ), array( 'timeout' => 120, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => 100 * MB_IN_BYTES ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		if ( is_file( $cache ) ) {
			return $cache;
		}
		return new WP_Error( 'fetch_failed', 'The server could not download the PDF link. Use a direct link to the PDF, or upload it with the private upload button.' );
	}
	if ( 0 !== strpos( (string) file_get_contents( $tmp, false, null, 0, 5 ), '%PDF' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		return new WP_Error( 'not_pdf', 'That link opened a web page instead of a PDF (it may need a sign-in, or it is a share page rather than a direct link).' );
	}
	$moved = @copy( $tmp, $cache ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	return $moved ? $cache : new WP_Error( 'move_failed', 'The PDF copy could not be saved. Check that wp-content/uploads is writable.' );
}

/**
 * Turn common "share page" links into direct-download links so the server receives the file, not a web page.
 * Dropbox: ?dl=0 / no dl -> ?dl=1. OneDrive / SharePoint: adds download=1. Anything else is returned unchanged.
 */
function approach_lms_direct_download_url( $url ) {
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	if ( preg_match( '~(^|\.)dropbox\.com$~', $host ) ) {
		$url = remove_query_arg( array( 'dl', 'raw' ), $url );
		return add_query_arg( 'dl', '1', $url );
	}
	if ( preg_match( '~(^|\.)(sharepoint\.com|onedrive\.live\.com)$~', $host ) ) {
		return add_query_arg( 'download', '1', $url );
	}
	return $url;
}

/**
 * Private PDF for a PowerPoint address, converted on first use and cached in the locked folder.
 * Works for files in the media library and for any http(s) link.
 *
 * @return string|WP_Error Absolute path of the PDF.
 */
function approach_lms_slides_pdf_for_url( $url ) {
	if ( ! approach_lms_can_convert_slides() ) {
		return new WP_Error( 'no_converter', 'This server cannot convert PowerPoint files.' );
	}
	if ( ! approach_lms_private_ensure() ) {
		return new WP_Error( 'no_dir', 'Private folder is not writable.' );
	}
	$dir   = approach_lms_private_dir();
	$local = approach_lms_upload_path_from_url( $url );
	$ext   = approach_lms_url_ext( $url );
	$key   = $local ? md5( $local . '|' . filemtime( $local ) . '|' . filesize( $local ) ) : md5( $url );
	$cache = $dir['path'] . '/conv-' . $key . '.pdf';
	$ttl   = $local ? 0 : DAY_IN_SECONDS; // remote files are re-fetched once a day

	if ( is_file( $cache ) && ( ! $ttl || ( time() - filemtime( $cache ) ) < $ttl ) ) {
		return $cache;
	}

	// Only one conversion of the same file at a time (several students opening it together).
	$lock = $dir['path'] . '/conv-' . $key . '.lock';
	if ( is_file( $lock ) && ( time() - filemtime( $lock ) ) < 300 ) {
		for ( $i = 0; $i < 60 && is_file( $lock ); $i++ ) {
			sleep( 2 );
		}
		if ( is_file( $cache ) ) {
			return $cache;
		}
	}
	@file_put_contents( $lock, (string) time() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	$tmp    = '';
	$source = $local;
	if ( ! $local ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$tmp = wp_tempnam( 'slides.' . $ext );
		$res = wp_safe_remote_get( approach_lms_direct_download_url( $url ), array( 'timeout' => 120, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => 150 * MB_IN_BYTES ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			@unlink( $lock ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			// Keep serving an older copy if the source is temporarily unreachable.
			if ( is_file( $cache ) ) {
				return $cache;
			}
			$why = is_wp_error( $res )
				? $res->get_error_message()
				: 'the address answered with HTTP ' . (int) wp_remote_retrieve_response_code( $res );
			return new WP_Error( 'fetch_failed', 'The server could not download the PowerPoint link (' . $why . '). Use a direct file link, a file from the Media Library, or upload the file with the private upload button.' );
		}
		$head = (string) file_get_contents( $tmp, false, null, 0, 8 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( 0 !== strpos( $head, 'PK' ) && 0 !== strpos( $head, "\xD0\xCF\x11\xE0" ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			@unlink( $lock ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			return new WP_Error( 'not_pptx', 'That link opened a web page instead of the PowerPoint file (it may need a sign-in, or it is a share page rather than a direct download link). Use a direct file link, or upload the file with the private upload button.' );
		}
		$source = $tmp;
	}

	$out = approach_lms_convert_slides_to_private_pdf( $source, $ext );
	if ( $tmp ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	}
	@unlink( $lock ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	if ( is_wp_error( $out ) ) {
		return $out;
	}
	$made = approach_lms_upload_path_from_url( $out['url'] );
	if ( ! $made || ! @rename( $made, $cache ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		return new WP_Error( 'move_failed', 'The converted PDF could not be saved.' );
	}
	return $cache;
}

/* ------------------------------------------------------ PowerPoint -> PDF */
/** Path of the LibreOffice command line program, or '' when this server has none (or cannot run programs). */
function approach_lms_soffice_path() {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}
	$cached = '';
	$disabled = array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) );
	if ( ! function_exists( 'proc_open' ) || in_array( 'proc_open', $disabled, true ) ) {
		return $cached;
	}
	$candidates = array(
		'/usr/bin/soffice', '/usr/local/bin/soffice', '/usr/bin/libreoffice', '/usr/lib/libreoffice/program/soffice',
		'/opt/libreoffice/program/soffice', '/snap/bin/libreoffice', '/Applications/LibreOffice.app/Contents/MacOS/soffice',
	);
	foreach ( glob( '/opt/libreoffice*/program/soffice' ) ?: array() as $g ) {
		$candidates[] = $g;
	}
	/** Filter: point to soffice if it lives somewhere else on your server. */
	$custom = apply_filters( 'approach_lms_soffice_path', '' );
	if ( $custom ) {
		array_unshift( $candidates, $custom );
	}
	foreach ( $candidates as $c ) {
		if ( @is_file( $c ) && @is_executable( $c ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$cached = $c;
			break;
		}
	}
	return $cached;
}

function approach_lms_can_convert_slides() {
	return '' !== approach_lms_soffice_path();
}

/** Delete a folder and everything in it (used for the short-lived conversion folder). */
function approach_lms_rrmdir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	foreach ( (array) scandir( $dir ) as $f ) {
		if ( '.' === $f || '..' === $f ) {
			continue;
		}
		$p = $dir . '/' . $f;
		is_dir( $p ) && ! is_link( $p ) ? approach_lms_rrmdir( $p ) : @unlink( $p ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	}
	@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
}

/**
 * Convert an uploaded PowerPoint file to a PDF inside the locked folder.
 * The PowerPoint itself is never kept: it only exists in a temporary folder that is deleted straight away.
 *
 * @return array|WP_Error array( 'url' => ... ) on success.
 */
function approach_lms_convert_slides_to_private_pdf( $tmp_file, $ext ) {
	$soffice = approach_lms_soffice_path();
	if ( ! $soffice ) {
		return new WP_Error( 'no_converter', __( 'Older .ppt / .pps files need LibreOffice on the server. In PowerPoint use File > Save As > .pptx (or File > Export > PDF) and upload that instead.', 'approach-courses' ) );
	}
	$dir  = approach_lms_private_dir();
	$work = $dir['path'] . '/tmp-' . strtolower( wp_generate_password( 16, false ) );
	if ( ! wp_mkdir_p( $work . '/profile' ) ) {
		return new WP_Error( 'work_dir', __( 'Could not create a temporary folder for the conversion.', 'approach-courses' ) );
	}
	$src = $work . '/slides.' . $ext;
	if ( ! @copy( $tmp_file, $src ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		approach_lms_rrmdir( $work );
		return new WP_Error( 'copy_failed', __( 'Could not read the uploaded file.', 'approach-courses' ) );
	}

	$cmd = array(
		$soffice,
		'-env:UserInstallation=file://' . $work . '/profile',
		'--headless', '--invisible', '--norestore', '--nolockcheck', '--nodefault', '--nofirststartwizard',
		'--convert-to', 'pdf:impress_pdf_Export',
		'--outdir', $work,
		$src,
	);
	$env  = array( 'HOME' => $work, 'PATH' => '/usr/local/bin:/usr/bin:/bin', 'LANG' => 'en_US.UTF-8' );
	$proc = @proc_open( $cmd, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, $work, $env ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! is_resource( $proc ) ) {
		approach_lms_rrmdir( $work );
		return new WP_Error( 'spawn_failed', __( 'The slide converter could not be started. Please export the slides to PDF in PowerPoint and upload that instead.', 'approach-courses' ) );
	}
	foreach ( $pipes as $pipe ) {
		stream_set_blocking( $pipe, false );
	}
	$limit   = (int) apply_filters( 'approach_lms_convert_timeout', 150 );
	$started = time();
	$timeout = false;
	while ( true ) {
		$st = proc_get_status( $proc );
		if ( empty( $st['running'] ) ) {
			break;
		}
		if ( time() - $started > $limit ) {
			proc_terminate( $proc, 9 );
			$timeout = true;
			break;
		}
		foreach ( $pipes as $pipe ) { // drain so the child never blocks on a full pipe
			fread( $pipe, 8192 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		usleep( 200000 );
	}
	foreach ( $pipes as $pipe ) {
		fclose( $pipe ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	proc_close( $proc );

	$pdf = $work . '/slides.pdf';
	if ( $timeout || ! is_file( $pdf ) || filesize( $pdf ) < 100 || 0 !== strpos( (string) file_get_contents( $pdf, false, null, 0, 5 ), '%PDF' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		approach_lms_rrmdir( $work );
		return new WP_Error( 'convert_failed', $timeout
			? __( 'The conversion took too long. Please export the slides to PDF in PowerPoint and upload that instead.', 'approach-courses' )
			: __( 'The slides could not be converted. Please export them to PDF in PowerPoint (File > Export > PDF) and upload that instead.', 'approach-courses' ) );
	}

	$name  = strtolower( wp_generate_password( 24, false ) ) . '.pdf';
	$final = $dir['path'] . '/' . $name;
	$moved = @rename( $pdf, $final ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	approach_lms_rrmdir( $work ); // removes the PowerPoint copy too
	if ( ! $moved ) {
		return new WP_Error( 'move_failed', __( 'The converted PDF could not be saved. Check that wp-content/uploads is writable.', 'approach-courses' ) );
	}
	return array( 'url' => $dir['url'] . '/' . $name );
}

/* --------------------------------------------------------------- routes */
add_action( 'rest_api_init', function () {
	register_rest_route( 'approach/v1', '/file', array(
		'methods'             => 'GET',
		'callback'            => 'approach_lms_rest_file',
		'permission_callback' => function () { return is_user_logged_in(); },
	) );
	register_rest_route( 'approach/v1', '/private-upload', array(
		'methods'             => 'POST',
		'callback'            => 'approach_lms_rest_private_upload',
		'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
	) );
} );

/** Stream a lesson PDF (or, with format=pptx, the PowerPoint for the slide viewer) to an enrolled student (or an admin previewing). */
function approach_lms_rest_file( WP_REST_Request $req ) {
	$user   = wp_get_current_user();
	$course = approach_lms_get_course( (string) $req->get_param( 'course' ) );
	if ( ! $course ) {
		return new WP_REST_Response( array( 'message' => 'Not found.' ), 404 );
	}
	if ( ! current_user_can( 'manage_options' ) && ! approach_lms_user_has_access( $user->ID, $course->ID ) ) {
		return new WP_REST_Response( array( 'message' => 'Forbidden.' ), 403 );
	}
	$lesson_id = sanitize_key( (string) $req->get_param( 'lesson' ) );
	$url       = '';
	foreach ( approach_lms_curriculum( $course->ID ) as $module ) {
		foreach ( (array) ( isset( $module['lessons'] ) ? $module['lessons'] : array() ) as $l ) {
			if ( isset( $l['id'] ) && $l['id'] === $lesson_id ) {
				// A file the teacher allowed students to download is not served through this route.
				$url = empty( $l['allowDownload'] ) && isset( $l['fileUrl'] ) ? $l['fileUrl'] : '';
				break 2;
			}
		}
	}
	// PowerPoint for the browser slide viewer (assets/slides-viewer): same sign-in + enrolment checks as above.
	if ( $url && 'pptx' === sanitize_key( (string) $req->get_param( 'format' ) ) && approach_lms_is_ooxml_slides_url( $url ) ) {
		$src = approach_lms_slides_source_for_url( $url );
		if ( is_wp_error( $src ) ) {
			return new WP_REST_Response( array( 'message' => $src->get_error_message() ), 502 );
		}
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.presentationml.presentation' );
		header( 'Content-Disposition: inline; filename="lesson.pptx"' );
		header( 'Content-Length: ' . filesize( $src ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: no-store, private, max-age=0' );
		header( 'X-Robots-Tag: noindex, noarchive' );
		readfile( $src ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
	if ( $url && approach_lms_is_slides_url( $url ) ) {
		$conv = approach_lms_slides_pdf_for_url( $url );
		if ( is_wp_error( $conv ) ) {
			return new WP_REST_Response( array( 'message' => $conv->get_error_message() ), 'no_converter' === $conv->get_error_code() ? 501 : 502 );
		}
		$path = $conv;
		$url  = $conv . '.pdf'; // already a PDF: skip the type check below
	} else {
		$path = $url ? approach_lms_upload_path_from_url( $url ) : '';
		if ( $url && ! $path && 'pdf' === approach_lms_url_ext( $url ) && preg_match( '~^https?://~i', $url ) ) {
			$remote = approach_lms_remote_pdf_for_url( $url );
			if ( is_wp_error( $remote ) ) {
				return new WP_REST_Response( array( 'message' => $remote->get_error_message() ), 502 );
			}
			$path = $remote;
		}
	}
	if ( ! $path ) {
		return new WP_REST_Response( array( 'message' => 'Not found.' ), 404 );
	}
	if ( 'pdf' !== approach_lms_url_ext( $url ) ) {
		return new WP_REST_Response( array( 'message' => 'This file type cannot be shown privately. Please upload a PDF.' ), 415 );
	}

	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: inline; filename="lesson.pdf"' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Cache-Control: no-store, private, max-age=0' );
	header( 'X-Robots-Tag: noindex, noarchive' );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}

/** Teacher uploads a PDF into the private folder. */
function approach_lms_rest_private_upload( WP_REST_Request $req ) {
	if ( empty( $_FILES['file'] ) || ! is_array( $_FILES['file'] ) ) {
		return new WP_REST_Response( array( 'message' => __( 'No file received.', 'approach-courses' ) ), 400 );
	}
	if ( ! approach_lms_private_ensure() ) {
		return new WP_REST_Response( array( 'message' => __( 'Could not create the private folder. Check that wp-content/uploads is writable.', 'approach-courses' ) ), 500 );
	}
	$file = $_FILES['file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! empty( $file['error'] ) ) {
		return new WP_REST_Response( array( 'message' => __( 'The upload failed. The file may be larger than the server allows.', 'approach-courses' ) ), 400 );
	}
	$head = isset( $file['tmp_name'] ) && is_readable( $file['tmp_name'] ) ? (string) file_get_contents( $file['tmp_name'], false, null, 0, 8 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions

	// PowerPoint: convert to a private PDF and keep only the PDF.
	$orig_ext = strtolower( pathinfo( (string) ( isset( $file['name'] ) ? $file['name'] : '' ), PATHINFO_EXTENSION ) );
	if ( in_array( $orig_ext, array( 'ppt', 'pptx', 'pps', 'ppsx' ), true ) ) {
		$is_ooxml  = 0 === strpos( $head, 'PK' );                 // .pptx / .ppsx are zip files
		$is_legacy = 0 === strpos( $head, "\xD0\xCF\x11\xE0" );   // .ppt / .pps
		if ( ! $is_ooxml && ! $is_legacy ) {
			return new WP_REST_Response( array( 'message' => __( 'That does not look like a PowerPoint file.', 'approach-courses' ) ), 400 );
		}
		// .pptx / .ppsx: keep the file itself in the locked folder; the browser draws it (no conversion, no LibreOffice).
		if ( $is_ooxml && in_array( $orig_ext, array( 'pptx', 'ppsx' ), true ) && approach_lms_slides_native() ) {
			return approach_lms_store_private_pptx( $file, $orig_ext );
		}
		$res = approach_lms_convert_slides_to_private_pdf( $file['tmp_name'], $orig_ext );
		if ( is_wp_error( $res ) ) {
			return new WP_REST_Response( array( 'message' => $res->get_error_message() ), 'no_converter' === $res->get_error_code() ? 501 : 500 );
		}
		return new WP_REST_Response( array( 'url' => $res['url'], 'name' => sanitize_file_name( (string) $file['name'] ), 'converted' => true ), 200 );
	}

	// Real PDFs start with "%PDF".
	if ( 0 !== strpos( $head, '%PDF' ) ) {
		return new WP_REST_Response( array( 'message' => __( 'Only PDF or PowerPoint files can be uploaded privately.', 'approach-courses' ) ), 400 );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	$dir      = approach_lms_private_dir();
	$redirect = function ( $d ) use ( $dir ) {
		$d['path']    = $dir['path'];
		$d['url']     = $dir['url'];
		$d['subdir']  = '/approach-private';
		$d['basedir'] = $dir['path'];
		$d['baseurl'] = $dir['url'];
		return $d;
	};
	add_filter( 'upload_dir', $redirect );
	$res = wp_handle_upload( $file, array(
		'test_form'                => false,
		'mimes'                    => array( 'pdf' => 'application/pdf' ),
		'unique_filename_callback' => function () { return strtolower( wp_generate_password( 24, false ) ) . '.pdf'; },
	) );
	remove_filter( 'upload_dir', $redirect );

	if ( isset( $res['error'] ) ) {
		return new WP_REST_Response( array( 'message' => $res['error'] ), 400 );
	}
	return new WP_REST_Response( array( 'url' => $res['url'], 'name' => sanitize_file_name( (string) $file['name'] ) ), 200 );
}

/** Save an uploaded .pptx / .ppsx into the locked folder under a random name. */
function approach_lms_store_private_pptx( $file, $ext ) {
	// A real PowerPoint file is a zip that contains ppt/presentation.xml.
	if ( class_exists( 'ZipArchive' ) ) {
		$zip    = new ZipArchive();
		$opened = $zip->open( $file['tmp_name'] );
		$valid  = true === $opened && false !== $zip->locateName( 'ppt/presentation.xml' );
		if ( true === $opened ) {
			$zip->close();
		}
		if ( ! $valid ) {
			return new WP_REST_Response( array( 'message' => __( 'That does not look like a PowerPoint file.', 'approach-courses' ) ), 400 );
		}
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$dir      = approach_lms_private_dir();
	$redirect = function ( $d ) use ( $dir ) {
		$d['path']    = $dir['path'];
		$d['url']     = $dir['url'];
		$d['subdir']  = '/approach-private';
		$d['basedir'] = $dir['path'];
		$d['baseurl'] = $dir['url'];
		return $d;
	};
	add_filter( 'upload_dir', $redirect );
	$res = wp_handle_upload( $file, array(
		'test_form'                => false,
		'test_type'                => false, // some servers report .pptx as application/zip; the zip check above is stricter
		'unique_filename_callback' => function () use ( $ext ) { return strtolower( wp_generate_password( 24, false ) ) . '.' . $ext; },
	) );
	remove_filter( 'upload_dir', $redirect );
	if ( isset( $res['error'] ) ) {
		return new WP_REST_Response( array( 'message' => $res['error'] ), 400 );
	}
	return new WP_REST_Response( array( 'url' => $res['url'], 'name' => sanitize_file_name( (string) $file['name'] ), 'slides' => true ), 200 );
}

/* Make sure the folder exists (and is locked) as soon as the plugin is active. */
add_action( 'admin_init', 'approach_lms_private_ensure' );
