<?php
/**
 * REST endpoint used by the front-end script.
 *
 * @package HideAndCatchEmail
 */

declare( strict_types = 1 );

namespace HideAndCatchEmail;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * POST /wp-json/hace/v1/submit
 */
final class RestController {

	public const string ROUTE_NAMESPACE = 'hace/v1';

	/**
	 * @param Plugin $plugin Plugin instance.
	 */
	public function __construct( private readonly Plugin $plugin ) {}

	/**
	 * Hook in.
	 */
	public function register(): void {
		add_action( 'rest_api_init', $this->routes( ... ) );
	}

	/**
	 * Register routes.
	 */
	public function routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/submit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => $this->submit( ... ),
				// Public form: anyone may submit. Abuse is limited by the honeypot and rate limiter.
				'permission_callback' => '__return_true',
				'args'                => array(
					'post_id' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
					'step'    => array(
						'type'    => 'string',
						'default' => 'details',
						'pattern' => '^[a-z_]+$',
					),
					'gate'    => array(
						'type'    => 'string',
						'default' => '',
						'pattern' => '^[0-9]+-[0-9]+$|^$',
					),
					'fields'  => array(
						'type'    => 'object',
						'default' => array(),
					),
				),
			)
		);
	}

	/**
	 * Handle a submission.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function submit( WP_REST_Request $request ): WP_REST_Response {
		$post_id = (int) $request->get_param( 'post_id' );
		$gate    = (string) $request->get_param( 'gate' );
		$result  = $this->plugin->handler->handle( $post_id, (string) $request->get_param( 'step' ), (array) $request->get_param( 'fields' ) );
		$data    = $result->to_array();

		if ( ResultStatus::Step === $result->status ) {
			$data['html'] = $this->plugin->form->render( $post_id, $gate, result: $result );
		}

		$response = new WP_REST_Response( $data, ResultStatus::Error === $result->status ? 422 : 200 );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}
