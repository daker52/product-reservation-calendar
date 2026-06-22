<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Calendar {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'prc_calendars';
	}

	public static function resolve_post_id() {
		global $post;

		if ( $post instanceof WP_Post && $post->ID > 0 ) {
			return (int) $post->ID;
		}

		if ( is_singular() ) {
			$queried = get_queried_object_id();
			if ( $queried > 0 ) {
				return (int) $queried;
			}
		}

		$the_id = get_the_ID();
		if ( $the_id > 0 ) {
			return (int) $the_id;
		}

		return 0;
	}

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ),
			ARRAY_A
		);

		return $row ? self::hydrate( $row ) : null;
	}

	public static function get_by_post_id( $post_id ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE post_id = %d ORDER BY id DESC LIMIT 1', $post_id ),
			ARRAY_A
		);

		return $row ? self::hydrate( $row ) : null;
	}

	public static function get_by_post_url( $url ) {
		global $wpdb;
		$url = trailingslashit( untrailingslashit( $url ) );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE post_url = %s OR post_url = %s ORDER BY id DESC LIMIT 1',
				$url,
				untrailingslashit( $url )
			),
			ARRAY_A
		);

		return $row ? self::hydrate( $row ) : null;
	}

	public static function get_all( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'orderby' => 'id',
			'order'   => 'ASC',
			'limit'   => 500,
			'offset'  => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		$orderby = in_array( $args['orderby'], array( 'id', 'name', 'created_at' ), true ) ? $args['orderby'] : 'id';
		$order   = strtoupper( $args['order'] ) === 'DESC' ? 'DESC' : 'ASC';

		$sql = $wpdb->prepare(
			'SELECT * FROM ' . self::table() . " ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
			(int) $args['limit'],
			(int) $args['offset']
		);

		$rows = $wpdb->get_results( $sql, ARRAY_A );

		return array_map( array( __CLASS__, 'hydrate' ), $rows );
	}

	public static function count() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() );
	}

	public static function create_for_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}

		$settings = PRC_Database::get_settings();

		$data = array(
			'name'             => $post->post_title,
			'post_id'          => $post_id,
			'post_url'         => get_permalink( $post_id ),
			'slot_duration'    => (int) $settings['default_slot_duration'],
			'advance_days'     => (int) $settings['default_advance_days'],
			'reservation_from' => PRC_Database::sanitize_time( $settings['default_reservation_from'] ),
			'reservation_to'   => PRC_Database::sanitize_time( $settings['default_reservation_to'], '17:00' ),
			'settings'         => wp_json_encode(
				array(
					'use_global_settings' => true,
					'allow_whole_day'     => ! empty( $settings['default_allow_whole_day'] ),
					'whole_day_only'      => ! empty( $settings['default_whole_day_only'] ),
				)
			),
		);

		return self::insert( $data );
	}

	public static function get_or_create_for_post( $post_id ) {
		if ( ! $post_id ) {
			return null;
		}

		$existing = self::get_by_post_id( $post_id );
		if ( $existing ) {
			return $existing;
		}

		$permalink = get_permalink( $post_id );
		if ( $permalink ) {
			$by_url = self::get_by_post_url( $permalink );
			if ( $by_url ) {
				self::update(
					$by_url['id'],
					array(
						'post_id'  => $post_id,
						'post_url' => $permalink,
						'name'     => get_the_title( $post_id ),
					)
				);
				return self::get( $by_url['id'] );
			}
		}

		return self::create_for_post( $post_id );
	}

	public static function insert( $data ) {
		global $wpdb;

		if ( ! PRC_Database::tables_exist() ) {
			PRC_Database::create_tables();
		}

		$now = current_time( 'mysql' );
		if ( ! isset( $data['created_at'] ) ) {
			$data['created_at'] = $now;
		}
		if ( ! isset( $data['updated_at'] ) ) {
			$data['updated_at'] = $now;
		}

		$result = $wpdb->insert( self::table(), $data );

		if ( false === $result ) {
			return null;
		}

		$id = ! empty( $data['id'] ) ? (int) $data['id'] : (int) $wpdb->insert_id;

		if ( ! empty( $data['id'] ) ) {
			self::maybe_bump_auto_increment( (int) $data['id'] );
		}

		return $id ? self::get( $id ) : null;
	}

	public static function get_next_id() {
		global $wpdb;

		if ( ! PRC_Database::tables_exist() ) {
			return 1;
		}

		return (int) $wpdb->get_var( 'SELECT IFNULL( MAX( id ), 0 ) + 1 FROM ' . self::table() );
	}

	/**
	 * Vrátí kalendář podle ID, nebo ho vytvoří s daným ID.
	 */
	public static function get_or_create_by_id( $calendar_id, $post_id = 0 ) {
		$calendar_id = max( 1, (int) $calendar_id );
		$existing    = self::get( $calendar_id );

		if ( $existing ) {
			if ( $post_id && ( empty( $existing['post_id'] ) || empty( $existing['post_url'] ) ) ) {
				self::update(
					$calendar_id,
					array(
						'post_id'  => $post_id,
						'post_url' => get_permalink( $post_id ),
					)
				);
				return self::get( $calendar_id );
			}
			return $existing;
		}

		return self::create_with_id( $calendar_id, $post_id );
	}

	/**
	 * Vytvoří nový kalendář s konkrétním ID (pro [prc_calendar id="2"] atd.).
	 */
	public static function create_with_id( $calendar_id, $post_id = 0 ) {
		global $wpdb;

		$calendar_id = max( 1, (int) $calendar_id );

		if ( self::get( $calendar_id ) ) {
			return self::get( $calendar_id );
		}

		$settings = PRC_Database::get_settings();
		$post     = $post_id ? get_post( $post_id ) : null;
		$name     = $post ? $post->post_title : sprintf(
			/* translators: %d: calendar number */
			__( 'Kalendář #%d', 'product-reservation-calendar' ),
			$calendar_id
		);

		if ( $post && $calendar_id > 1 ) {
			$name .= ' #' . $calendar_id;
		}

		$data = array(
			'id'               => $calendar_id,
			'name'             => $name,
			'post_id'          => $post_id ? $post_id : null,
			'post_url'         => $post_id ? get_permalink( $post_id ) : '',
			'slot_duration'    => (int) $settings['default_slot_duration'],
			'advance_days'     => (int) $settings['default_advance_days'],
			'reservation_from' => PRC_Database::sanitize_time( $settings['default_reservation_from'] ),
			'reservation_to'   => PRC_Database::sanitize_time( $settings['default_reservation_to'], '17:00' ),
			'settings'         => wp_json_encode(
				array(
					'use_global_settings' => true,
					'allow_whole_day'     => ! empty( $settings['default_allow_whole_day'] ),
					'whole_day_only'      => ! empty( $settings['default_whole_day_only'] ),
				)
			),
		);

		$result = $wpdb->insert( self::table(), $data );

		if ( false === $result ) {
			return null;
		}

		self::maybe_bump_auto_increment( $calendar_id );

		return self::get( $calendar_id );
	}

	/**
	 * Vždy vytvoří nový kalendář (i se stejnou URL).
	 */
	public static function create_new( $args = array() ) {
		$settings = PRC_Database::get_settings();
		$defaults = array(
			'name'         => '',
			'post_id'      => null,
			'post_url'     => '',
			'requested_id' => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		if ( ! empty( $args['requested_id'] ) ) {
			$post_id = $args['post_id'] ? (int) $args['post_id'] : 0;
			return self::get_or_create_by_id( (int) $args['requested_id'], $post_id );
		}

		$name = $args['name'];
		if ( ! $name && $args['post_id'] ) {
			$name = get_the_title( (int) $args['post_id'] );
		}
		if ( ! $name ) {
			$name = __( 'Nový kalendář', 'product-reservation-calendar' );
		}

		return self::insert(
			array(
				'name'             => $name,
				'post_id'          => $args['post_id'] ? (int) $args['post_id'] : null,
				'post_url'         => $args['post_url'],
				'slot_duration'    => (int) $settings['default_slot_duration'],
				'advance_days'     => (int) $settings['default_advance_days'],
				'reservation_from' => PRC_Database::sanitize_time( $settings['default_reservation_from'] ),
				'reservation_to'   => PRC_Database::sanitize_time( $settings['default_reservation_to'], '17:00' ),
				'settings'         => wp_json_encode(
					array(
						'use_global_settings' => true,
						'allow_whole_day'     => ! empty( $settings['default_allow_whole_day'] ),
						'whole_day_only'      => ! empty( $settings['default_whole_day_only'] ),
					)
				),
			)
		);
	}

	private static function maybe_bump_auto_increment( $id ) {
		global $wpdb;

		if ( ! PRC_Database::tables_exist() ) {
			return;
		}

		$table = self::table();
		$max   = (int) $wpdb->get_var( "SELECT MAX(id) FROM {$table}" );
		$next  = max( $max + 1, (int) $id + 1 );

		$wpdb->query( 'ALTER TABLE ' . $table . ' AUTO_INCREMENT = ' . $next );
	}

	public static function update( $id, $data ) {
		global $wpdb;
		$data['updated_at'] = current_time( 'mysql' );
		return false !== $wpdb->update( self::table(), $data, array( 'id' => $id ) );
	}

	public static function delete( $id ) {
		global $wpdb;

		$calendar         = self::get( $id );
		$shortcode_removed = false;

		if ( $calendar ) {
			$shortcode_removed = PRC_Shortcode::remove_from_linked_post( $calendar );
		}

		PRC_Booking::delete_by_calendar( $id );
		$deleted = false !== $wpdb->delete( self::table(), array( 'id' => $id ) );

		return array(
			'success'           => $deleted,
			'shortcode_removed' => $shortcode_removed,
		);
	}

	public static function get_available_slots( $calendar_id, $date ) {
		$calendar = self::get( $calendar_id );
		if ( ! $calendar ) {
			return array();
		}

		$config = self::get_booking_config( $calendar );

		$tz     = wp_timezone();
		$start  = self::build_datetime( $date, $config['reservation_from'], $tz );
		$end    = self::build_datetime( $date, $config['reservation_to'], $tz );

		if ( ! $start || ! $end || $start >= $end ) {
			return array();
		}

		$booked = PRC_Booking::get_booked_slots( $calendar_id, $date );

		if ( PRC_Google_Calendar::is_enabled() ) {
			$google_busy = PRC_Google_Calendar::get_busy_slots( $calendar, $date );
			$booked      = array_merge( $booked, $google_busy );
		}

		$slots          = array();
		$from_str       = $config['reservation_from'];
		$to_str         = $config['reservation_to'];
		$slot_duration  = max( 1, (int) $config['slot_duration'] );
		$window_minutes = (int) floor( ( $end->getTimestamp() - $start->getTimestamp() ) / 60 );
		$today          = current_time( 'Y-m-d' );
		$now            = current_time( 'H:i' );

		if ( ! empty( $config['allow_whole_day'] ) ) {
			if ( ! self::slot_overlaps( $from_str, $to_str, $booked ) && self::slot_is_bookable_today( $date, $from_str, $today, $now ) ) {
				$slots[] = array(
					'start'     => $from_str,
					'end'       => $to_str,
					'label'     => __( 'Celý den', 'product-reservation-calendar' ) . ' (' . $from_str . ' – ' . $to_str . ')',
					'whole_day' => true,
				);
			}
		}

		if ( ! empty( $config['whole_day_only'] ) ) {
			return $slots;
		}

		$effective_duration = min( $slot_duration, $window_minutes );
		if ( $effective_duration < 1 ) {
			return $slots;
		}

		$current = clone $start;

		while ( true ) {
			$slot_end_ts = $current->getTimestamp() + ( $effective_duration * 60 );
			if ( $slot_end_ts > $end->getTimestamp() ) {
				break;
			}

			$slot_start = $current->format( 'H:i' );
			$slot_end   = wp_date( 'H:i', $slot_end_ts, $tz );

			if ( self::slot_is_bookable_today( $date, $slot_start, $today, $now ) && ! self::slot_overlaps( $slot_start, $slot_end, $booked ) ) {
				$slots[] = array(
					'start'     => $slot_start,
					'end'       => $slot_end,
					'label'     => self::format_slot_label( $slot_start, $slot_end, $effective_duration ),
					'whole_day' => false,
				);
			}

			$current->modify( '+' . $effective_duration . ' minutes' );
		}

		if ( empty( $slots ) && empty( $config['allow_whole_day'] ) && $window_minutes >= 1 ) {
			if ( self::slot_is_bookable_today( $date, $from_str, $today, $now ) && ! self::slot_overlaps( $from_str, $to_str, $booked ) ) {
				$slots[] = array(
					'start'     => $from_str,
					'end'       => $to_str,
					'label'     => self::format_slot_label( $from_str, $to_str, $window_minutes ),
					'whole_day' => false,
				);
			}
		}

		return $slots;
	}

	public static function get_booking_config( $calendar ) {
		$global   = PRC_Database::get_settings();
		$stored   = is_array( $calendar['settings'] ?? null ) ? $calendar['settings'] : array();
		$use_global = ! isset( $stored['use_global_settings'] ) || ! empty( $stored['use_global_settings'] );

		if ( $use_global ) {
			return array(
				'slot_duration'    => max( 1, (int) $global['default_slot_duration'] ),
				'reservation_from' => PRC_Database::sanitize_time( $global['default_reservation_from'] ),
				'reservation_to'   => PRC_Database::sanitize_time( $global['default_reservation_to'], '17:00' ),
				'allow_whole_day'  => ! empty( $global['default_allow_whole_day'] ),
				'whole_day_only'   => ! empty( $global['default_whole_day_only'] ),
				'use_global_settings' => true,
			);
		}

		return array(
			'slot_duration'    => max( 1, (int) $calendar['slot_duration'] ),
			'reservation_from' => $calendar['reservation_from'],
			'reservation_to'   => $calendar['reservation_to'],
			'allow_whole_day'  => ! empty( $stored['allow_whole_day'] ),
			'whole_day_only'   => ! empty( $stored['whole_day_only'] ),
			'use_global_settings' => false,
		);
	}

	private static function format_slot_label( $start, $end, $minutes ) {
		if ( $minutes >= 60 && 0 === $minutes % 60 ) {
			$hours = (int) ( $minutes / 60 );
			return sprintf(
				/* translators: 1: start time, 2: end time, 3: number of hours */
				__( '%1$s – %2$s (%3$d hod.)', 'product-reservation-calendar' ),
				$start,
				$end,
				$hours
			);
		}

		return $start . ' – ' . $end;
	}

	public static function get_full_dates_for_month( $calendar_id, $year, $month ) {
		$calendar = self::get( $calendar_id );
		if ( ! $calendar ) {
			return array();
		}

		$full       = array();
		$days       = (int) wp_date( 't', mktime( 0, 0, 0, $month, 1, $year ) );
		$today      = current_time( 'Y-m-d' );
		$max_date   = wp_date( 'Y-m-d', strtotime( '+' . $calendar['advance_days'] . ' days' ) );
		$month_str  = sprintf( '%04d-%02d', $year, $month );

		for ( $day = 1; $day <= $days; $day++ ) {
			$date = sprintf( '%s-%02d', $month_str, $day );

			if ( $date < $today || $date > $max_date ) {
				continue;
			}

			if ( empty( self::get_available_slots( $calendar_id, $date ) ) ) {
				$full[] = $date;
			}
		}

		return $full;
	}

	private static function build_datetime( $date, $time, $tz ) {
		$datetime = DateTime::createFromFormat( 'Y-m-d H:i', $date . ' ' . $time, $tz );
		return $datetime instanceof DateTime ? $datetime : null;
	}

	private static function slot_is_bookable_today( $date, $slot_start, $today, $now ) {
		if ( $date !== $today ) {
			return true;
		}
		return $slot_start > $now;
	}

	private static function slot_overlaps( $start, $end, $booked_slots ) {
		foreach ( $booked_slots as $booked ) {
			if ( $start < $booked['end'] && $end > $booked['start'] ) {
				return true;
			}
		}
		return false;
	}

	private static function hydrate( $row ) {
		$defaults = PRC_Database::default_reservation_times();
		$from     = $row['reservation_from'] ?? '';
		$to       = $row['reservation_to'] ?? '';

		if ( empty( $from ) || empty( $to ) ) {
			$legacy = json_decode( $row['working_hours'] ?? '{}', true );
			$times  = PRC_Database::times_from_legacy_hours( is_array( $legacy ) ? $legacy : array() );
			$from   = $times['from'];
			$to     = $times['to'];
		}

		$row['reservation_from'] = PRC_Database::sanitize_time( $from, $defaults['from'] );
		$row['reservation_to']   = PRC_Database::sanitize_time( $to, $defaults['to'] );

		$row['settings'] = json_decode( $row['settings'] ?? '{}', true );
		if ( ! is_array( $row['settings'] ) ) {
			$row['settings'] = array();
		}

		if ( ! isset( $row['settings']['use_global_settings'] ) ) {
			$row['settings']['use_global_settings'] = true;
		}

		$row['booking_config'] = self::get_booking_config( $row );

		$row['id']            = (int) $row['id'];
		$row['post_id']       = $row['post_id'] ? (int) $row['post_id'] : null;
		$row['slot_duration'] = max( 1, (int) $row['slot_duration'] );
		$row['advance_days']  = (int) $row['advance_days'];

		return $row;
	}
}
