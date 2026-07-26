<?php
/**
 * REST API endpoints and WP-CLI commands.
 *
 * REST (authentication required, manage_woocommerce):
 * - GET /wp-json/advanced-reports/v1/segments
 * - GET /wp-json/advanced-reports/v1/segments/{key}/users
 * - GET /wp-json/advanced-reports/v1/campaigns
 *
 * WP-CLI:
 * - wp advanced-reports segments
 * - wp advanced-reports run-queue
 * - wp advanced-reports run-automations
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST controller.
 */
class Advanced_Reports_API {

	/**
	 * Segments service.
	 *
	 * @var Advanced_Reports_Segments
	 */
	private $segments;

	/**
	 * Campaigns service.
	 *
	 * @var Advanced_Reports_Campaigns
	 */
	private $campaigns;

	/**
	 * Constructor.
	 *
	 * @param Advanced_Reports_Segments  $segments  Segments service.
	 * @param Advanced_Reports_Campaigns $campaigns Campaigns service.
	 */
	public function __construct( Advanced_Reports_Segments $segments, Advanced_Reports_Campaigns $campaigns ) {
		$this->segments  = $segments;
		$this->campaigns = $campaigns;
	}

	/**
	 * Register REST routes (hooked to rest_api_init).
	 */
	public function register_routes() {
		$permission = function () {
			return current_user_can( 'manage_woocommerce' );
		};

		register_rest_route(
			'advanced-reports/v1',
			'/segments',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => $permission,
				'callback'            => array( $this, 'rest_segments' ),
			)
		);

		register_rest_route(
			'advanced-reports/v1',
			'/segments/(?P<key>[a-z_]+)/users',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => $permission,
				'callback'            => array( $this, 'rest_segment_users' ),
				'args'                => array(
					'key'      => array( 'sanitize_callback' => 'sanitize_key' ),
					'page'     => array(
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page' => array(
						'default'           => 50,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'advanced-reports/v1',
			'/campaigns',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => $permission,
				'callback'            => array( $this, 'rest_campaigns' ),
			)
		);
	}

	/**
	 * GET /segments — labels and counts.
	 *
	 * @return WP_REST_Response
	 */
	public function rest_segments() {
		$out = array();

		foreach ( $this->segments->get_segments() as $key => $label ) {
			if ( 'product' === $key ) {
				continue; // Needs product parameters; not meaningful as a bare count.
			}
			$out[ $key ] = array(
				'label' => $label,
				'count' => $this->segments->count_segment( $key ),
			);
		}

		return rest_ensure_response( $out );
	}

	/**
	 * GET /segments/{key}/users — paginated user list.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_segment_users( $request ) {
		$key = $request['key'];

		if ( ! $this->segments->is_valid_segment( $key ) || 'product' === $key ) {
			return new WP_Error( 'invalid_segment', 'Invalid segment key.', array( 'status' => 404 ) );
		}

		$args                = $this->segments->get_user_query_args( $key );
		$args['number']      = min( 100, max( 1, (int) $request['per_page'] ) );
		$args['paged']       = max( 1, (int) $request['page'] );
		$args['orderby']     = 'registered';
		$args['order']       = 'DESC';
		$args['count_total'] = true;

		$query = new WP_User_Query( $args );
		$users = array();

		foreach ( $query->get_results() as $user ) {
			$users[] = array(
				'id'         => $user->ID,
				'email'      => $user->user_email,
				'name'       => $user->display_name,
				'registered' => $user->user_registered,
				'phone'      => $this->segments->get_user_phone( $user->ID ),
			);
		}

		return rest_ensure_response(
			array(
				'total' => (int) $query->get_total(),
				'users' => $users,
			)
		);
	}

	/**
	 * GET /campaigns — recent campaigns with stats.
	 *
	 * @return WP_REST_Response
	 */
	public function rest_campaigns() {
		$result = $this->campaigns->get_campaigns( array( 'per_page' => 100 ) );
		return rest_ensure_response( $result['rows'] );
	}
}

// WP-CLI commands.
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Smart Remarketing for WooCommerce CLI commands.
	 */
	class Advanced_Reports_CLI {

		/**
		 * Show segment counts.
		 *
		 * ## EXAMPLES
		 *
		 *     wp advanced-reports segments
		 *
		 * @subcommand segments
		 */
		public function segments() {
			$segments = advanced_reports()->segments;
			$rows     = array();

			foreach ( $segments->get_segments() as $key => $label ) {
				if ( 'product' === $key ) {
					continue;
				}
				$rows[] = array(
					'segment' => $key,
					'label'   => $label,
					'count'   => $segments->count_segment( $key ),
				);
			}

			WP_CLI\Utils\format_items( 'table', $rows, array( 'segment', 'label', 'count' ) );
		}

		/**
		 * Process pending campaign messages now.
		 *
		 * ## EXAMPLES
		 *
		 *     wp advanced-reports run-queue
		 *
		 * @subcommand run-queue
		 */
		public function run_queue() {
			advanced_reports()->messaging->process_queue( 100 );
			WP_CLI::success( 'Queue batch processed.' );
		}

		/**
		 * Run all enabled automation rules now.
		 *
		 * ## EXAMPLES
		 *
		 *     wp advanced-reports run-automations
		 *
		 * @subcommand run-automations
		 */
		public function run_automations() {
			advanced_reports()->automation->run();
			WP_CLI::success( 'Automation rules executed.' );
		}
	}

	WP_CLI::add_command( 'advanced-reports', 'Advanced_Reports_CLI' );
}
