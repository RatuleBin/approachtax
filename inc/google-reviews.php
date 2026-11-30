<?php
/**
 * Google reviews widget (Google Places API, New).
 *
 * Setup: Appearance > Customize > "Approach: contact & social" > Google API key.
 * The Place ID is found automatically from the business name + map position below
 * (or paste it into the "Google Place ID" field to skip the lookup).
 * Google returns up to 5 reviews per place; they are cached for 12 hours.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The Google listing shown in the widget: APPROACH TAX LLC
 * https://maps.app.goo.gl/VH5nugVx1Wpn7eoe8
 *
 * 'address' is what keeps the Place ID lookup on this exact listing (a name-only search can settle on
 * a similarly named business nearby). 'cid' and 'ftid' come straight from the Maps link and are used
 * for the "See all reviews" / "Write a review" links.
 */
function approach_google_place() {
	return array(
		'name'    => 'APPROACH TAX LLC',
		'address' => '773 S Kirkman Rd, Suite 101E, Orlando, FL 32811',
		'lat'     => 28.5326607,
		'lng'     => -81.4593323,
		'cid'     => '10596074365121315011', // decimal form of the maps link's 0x930cd17ea2adc0c3
		'ftid'    => '0x228321caa95de653:0x930cd17ea2adc0c3',
	);
}

function approach_google_api_key() {
	$key = defined( 'APPROACH_GOOGLE_API_KEY' ) ? APPROACH_GOOGLE_API_KEY : get_theme_mod( 'approach_google_api_key', '' );
	return trim( (string) $key );
}

/** Find (and remember) the Place ID. */
function approach_google_place_id( $key ) {
	$manual = trim( (string) get_theme_mod( 'approach_google_place_id', '' ) );
	if ( $manual ) {
		return $manual;
	}
	$saved = get_option( 'approach_google_place_id_found', '' );
	if ( $saved ) {
		return $saved;
	}
	$place = approach_google_place();

	// Search by name + street address, biased tightly to the map position. The address is what keeps
	// this on the right listing: a name-only search can settle on a similarly named business nearby.
	$text = $place['name'] . ( ! empty( $place['address'] ) ? ', ' . $place['address'] : '' );
	$res  = wp_remote_post( 'https://places.googleapis.com/v1/places:searchText', array(
		'timeout' => 10,
		'headers' => array(
			'Content-Type'     => 'application/json',
			'X-Goog-Api-Key'   => $key,
			'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress',
		),
		'body'    => wp_json_encode( array(
			'textQuery'    => $text,
			'locationBias' => array( 'circle' => array(
				'center' => array( 'latitude' => $place['lat'], 'longitude' => $place['lng'] ),
				'radius' => 1000.0,
			) ),
			'maxResultCount' => 1,
		) ),
	) );
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'approach_google', $res->get_error_message() );
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! empty( $body['error']['message'] ) ) {
		return new WP_Error( 'approach_google', $body['error']['message'] );
	}
	if ( empty( $body['places'][0]['id'] ) ) {
		return new WP_Error( 'approach_google', 'Business not found. Paste its Place ID in the Customizer.' );
	}
	update_option( 'approach_google_place_id_found', sanitize_text_field( $body['places'][0]['id'] ), false );
	return $body['places'][0]['id'];
}

/**
 * The reviews shown when no Google API key is set (one per line: Name | When | Stars | Review text).
 *
 * These are the three most recent reviews from the APPROACH TAX LLC listing at the time this was
 * written. With an API key the widget fetches all reviews live instead; these are only the fallback.
 * Keep them real: never invent a testimonial.
 */
function approach_google_manual_default() {
	return implode( "\n", array(
		'Jhonny Amazan | 6 days ago | 5 | Best place to take a class tax. Good team and professional. Thank you for teaching me well',
		'Rhadezaina Buteau | a week ago | 5 | I took this tax class and I\'m 100% satisfied. Everything promised in the marketing was delivered, clear instruction, practical examples, and real value from start to finish.',
		'Cornet Nahum | a week ago | 5 | This is one of the best decision I made ever to take this class. I don\'t regret any second, the teacher is very humble, comprehensive and understanding. He helps you anytime. Thank you APPROACH TAX',
	) );
}

/**
 * Reviews typed into the Customizer (no API key needed).
 *
 * One review per line, in the form "Name | When | Stars | Text". Two things are deliberately
 * forgiving, because this is hand-typed text and a dropped line means a review silently disappears:
 *
 * - Only the first three pipes are treated as separators, so a pipe inside the review text itself
 *   ("... we called back | twice") stays part of the text.
 * - The date is optional. "Name | 5 | Great class" is understood as a 5-star review with no date,
 *   which is what someone types when they do not know Google's "6 days ago" wording.
 *
 * A line is only skipped when it has no name, no text, or no star count at all.
 */
function approach_google_manual_reviews() {
	$raw     = (string) get_theme_mod( 'approach_google_manual_reviews', approach_google_manual_default() );
	$reviews = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		// Preferred form: "Name | When | Stars | Text". Splitting on the first three pipes keeps any
		// pipes that appear inside the review text itself.
		$parts = array_map( 'trim', explode( '|', $line, 4 ) );
		if ( count( $parts ) < 4 || ! ctype_digit( (string) $parts[2] ) ) {
			// "Name | Stars | Text" (no date), or a line that has no second field at all. Use the
			// first field that is a plain number as the star count and keep the rest as the text.
			$fields = array_map( 'trim', explode( '|', $line ) );
			$at     = false;
			foreach ( $fields as $i => $f ) {
				if ( $i > 0 && ctype_digit( $f ) ) {
					$at = $i;
					break;
				}
			}
			if ( false === $at || $at >= count( $fields ) - 1 ) {
				continue;
			}
			$parts = array(
				$fields[0],
				'',
				$fields[ $at ],
				implode( ' | ', array_slice( $fields, $at + 1 ) ),
			);
		}
		if ( count( $parts ) < 4 || '' === $parts[0] || '' === $parts[3] ) {
			continue;
		}
		// "when" may legitimately be empty; the star count falls back to 5.
		$reviews[] = array(
			'author' => $parts[0],
			'photo'  => '',
			'url'    => '',
			'rating' => max( 1, min( 5, (int) $parts[2] ) ),
			'when'   => $parts[1],
			'text'   => $parts[3],
		);
	}
	if ( ! $reviews ) {
		return new WP_Error( 'approach_google', 'No reviews entered.' );
	}
	$rating = (float) str_replace( ',', '.', (string) get_theme_mod( 'approach_google_rating', '5.0' ) );
	$count  = (int) get_theme_mod( 'approach_google_count', 89 );
	$id     = trim( (string) get_theme_mod( 'approach_google_place_id', '' ) );
	return array(
		'id'      => $id,
		'rating'  => $rating,
		'count'   => $count,
		'maps'    => '',
		'reviews' => $reviews,
		'manual'  => true,
	);
}

/**
 * Rating + reviews, cached. Returns array( rating, count, reviews[], id ) or WP_Error.
 */
function approach_google_reviews() {
	$key = approach_google_api_key();
	if ( ! $key ) {
		return approach_google_manual_reviews();
	}
	$cached = get_transient( 'approach_google_reviews' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	if ( get_transient( 'approach_google_reviews_fail' ) ) {
		$last = get_option( 'approach_google_reviews_last', array() );
		return $last ? $last : new WP_Error( 'approach_google', get_transient( 'approach_google_reviews_fail' ) );
	}

	$id = approach_google_place_id( $key );
	if ( is_wp_error( $id ) ) {
		set_transient( 'approach_google_reviews_fail', $id->get_error_message(), 15 * MINUTE_IN_SECONDS );
		return $id;
	}

	$res = wp_remote_get( 'https://places.googleapis.com/v1/places/' . rawurlencode( $id ), array(
		'timeout' => 10,
		'headers' => array(
			'X-Goog-Api-Key'   => $key,
			'X-Goog-FieldMask' => 'rating,userRatingCount,reviews,googleMapsUri',
		),
	) );
	$err = '';
	if ( is_wp_error( $res ) ) {
		$err = $res->get_error_message();
	} else {
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $body ) ) {
			$err = 'Unexpected response from Google.';
		} elseif ( ! empty( $body['error']['message'] ) ) {
			$err = $body['error']['message'];
		}
	}
	if ( $err ) {
		set_transient( 'approach_google_reviews_fail', $err, 15 * MINUTE_IN_SECONDS );
		$last = get_option( 'approach_google_reviews_last', array() );
		return $last ? $last : new WP_Error( 'approach_google', $err );
	}

	$reviews = array();
	foreach ( isset( $body['reviews'] ) ? (array) $body['reviews'] : array() as $r ) {
		$text = isset( $r['text']['text'] ) ? $r['text']['text'] : ( isset( $r['originalText']['text'] ) ? $r['originalText']['text'] : '' );
		$reviews[] = array(
			'author' => isset( $r['authorAttribution']['displayName'] ) ? $r['authorAttribution']['displayName'] : '',
			'photo'  => isset( $r['authorAttribution']['photoUri'] ) ? $r['authorAttribution']['photoUri'] : '',
			'url'    => isset( $r['authorAttribution']['uri'] ) ? $r['authorAttribution']['uri'] : '',
			'rating' => isset( $r['rating'] ) ? (int) $r['rating'] : 5,
			'when'   => isset( $r['relativePublishTimeDescription'] ) ? $r['relativePublishTimeDescription'] : '',
			'text'   => $text,
		);
	}
	$data = array(
		'id'      => $id,
		'rating'  => isset( $body['rating'] ) ? (float) $body['rating'] : 0,
		'count'   => isset( $body['userRatingCount'] ) ? (int) $body['userRatingCount'] : count( $reviews ),
		'maps'    => isset( $body['googleMapsUri'] ) ? $body['googleMapsUri'] : '',
		'reviews' => $reviews,
	);
	set_transient( 'approach_google_reviews', $data, 12 * HOUR_IN_SECONDS );
	update_option( 'approach_google_reviews_last', $data, false );
	return $data;
}

/** Clear the cache when the key / Place ID is changed in the Customizer. */
add_action( 'customize_save_after', function () {
	delete_transient( 'approach_google_reviews' );
	delete_transient( 'approach_google_reviews_fail' );
	delete_option( 'approach_google_place_id_found' );
} );

function approach_google_stars( $rating ) {
	// Clamp before casting: an out-of-range Customizer value (or a malformed API response) used to be
	// able to produce more than five <svg> elements or a negative loop bound. round() itself is kept
	// because it is right for the half-star case: 4.4 rounds to 4 and 4.5 rounds to 5.
	$full = max( 0, min( 5, (int) round( $rating ) ) );
	$out  = '<span class="grw-stars" role="img" aria-label="' . esc_attr( sprintf( '%s out of 5 stars', number_format_i18n( $rating, 1 ) ) ) . '">';
	for ( $i = 1; $i <= 5; $i++ ) {
		$out .= '<svg viewBox="0 0 24 24" class="' . ( $i <= $full ? 'on' : '' ) . '" aria-hidden="true"><path d="m12 2.5 2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6L2.5 9.4l6.6-.8Z"/></svg>';
	}
	return $out . '</span>';
}

function approach_google_logo() {
	return '<svg class="grw-g" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.2 5.5-4.7 7.2l7.5 5.8c4.4-4.1 7-10.1 7-17.5z"/><path fill="#FBBC05" d="M10.5 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.9-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2.1 1.4-4.9 2.3-8.4 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>';
}

/** Render the widget. Returns false if Google data is unavailable (caller shows the fallback). */
function approach_google_reviews_render() {
	$data  = approach_google_reviews();
	$place = approach_google_place();

	if ( is_wp_error( $data ) || empty( $data['reviews'] ) ) {
		if ( approach_google_api_key() && current_user_can( 'manage_options' ) ) {
			$msg = is_wp_error( $data ) ? $data->get_error_message() : 'Google returned no reviews yet.';
			echo '<p class="grw-admin-note">Admin only: Google reviews widget is not showing (' . esc_html( $msg ) . ') Add the API key under Appearance &gt; Customize &gt; Approach: contact &amp; social.</p>';
		}
		return false;
	}

	$all_url   = ! empty( $data['id'] ) ? 'https://search.google.com/local/reviews?placeid=' . rawurlencode( $data['id'] ) : 'https://www.google.com/maps?cid=' . $place['cid'];
	// "Write a review" is a different action from "read reviews". Without a resolved Place ID the old
	// code fell back to $all_url, so the button just reopened the listing. The feature id (ftid) from
	// the Maps link works in the writereview endpoint too, so use it before giving up.
	$write_ref = ! empty( $data['id'] ) ? $data['id'] : $place['ftid'];
	$write_url = $write_ref ? 'https://search.google.com/local/writereview?placeid=' . rawurlencode( $write_ref ) : $all_url;
	?>
	<div class="grw" data-grw>
		<div class="grw-head">
			<div class="grw-summary">
				<?php echo approach_google_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div>
					<p class="grw-title"><?php echo esc_html( $place['name'] ); ?></p>
					<?php if ( $data['rating'] > 0 ) : ?>
					<p class="grw-meta">
						<strong><?php echo esc_html( number_format_i18n( $data['rating'], 1 ) ); ?></strong>
						<?php echo approach_google_stars( $data['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php if ( $data['count'] > 0 ) : ?><span><?php echo esc_html( sprintf( _n( '%s Google review', '%s Google reviews', (int) $data['count'], 'approach-tax' ), number_format_i18n( $data['count'] ) ) ); ?></span><?php endif; ?>
					</p>
					<?php else : ?>
					<p class="grw-meta"><span>Reviews on Google</span></p>
					<?php endif; ?>
				</div>
			</div>
			<div class="grw-actions">
				<a href="<?php echo esc_url( $all_url ); ?>" target="_blank" rel="noopener" class="grw-btn grw-btn--light">See all reviews</a>
				<a href="<?php echo esc_url( $write_url ); ?>" target="_blank" rel="noopener" class="grw-btn grw-btn--dark">Write a review</a>
			</div>
		</div>

		<div class="grw-track" data-grw-track tabindex="0" aria-label="<?php esc_attr_e( 'Google reviews', 'approach-tax' ); ?>">
			<?php foreach ( $data['reviews'] as $r ) : ?>
				<article class="grw-card">
					<header>
						<?php if ( $r['photo'] ) : ?>
							<img src="<?php echo esc_url( $r['photo'] ); ?>" alt="" width="44" height="44" loading="lazy" referrerpolicy="no-referrer">
						<?php else : ?>
							<span class="grw-initial"><?php echo esc_html( function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $r['author'], 0, 1 ) ) : strtoupper( substr( $r['author'], 0, 1 ) ) ); ?></span>
						<?php endif; ?>
						<div>
							<?php if ( $r['url'] ) : ?>
								<a href="<?php echo esc_url( $r['url'] ); ?>" target="_blank" rel="noopener" class="grw-author"><?php echo esc_html( $r['author'] ); ?></a>
							<?php else : ?>
								<span class="grw-author"><?php echo esc_html( $r['author'] ); ?></span>
							<?php endif; ?>
							<?php if ( ! empty( $r['when'] ) ) : ?><span class="grw-when"><?php echo esc_html( $r['when'] ); ?></span><?php endif; ?>
						</div>
						<?php echo approach_google_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</header>
					<?php echo approach_google_stars( $r['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php if ( $r['text'] ) : ?><p class="grw-text"><?php echo esc_html( $r['text'] ); ?></p><?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>

		<?php // Hidden until the script confirms the track actually overflows; otherwise these arrows, which do nothing, are shown to every visitor. ?>
		<div class="grw-nav" hidden>
			<button type="button" data-grw-prev aria-label="<?php esc_attr_e( 'Previous reviews', 'approach-tax' ); ?>"><?php approach_icon( 'arrow', 'size-4' ); ?></button>
			<button type="button" data-grw-next aria-label="<?php esc_attr_e( 'Next reviews', 'approach-tax' ); ?>"><?php approach_icon( 'arrow', 'size-4' ); ?></button>
		</div>
	</div>
	<?php
	return true;
}
