<?php
/**
 * Subscribers in the privacy tools of WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When a person asks for the own data, or wants to be forgotten.
 */
final class SubscriberPrivacy {

	/**
	 * What is needed.
	 *
	 * @param SubscriberRepository $people      All of them.
	 * @param NewsletterRepository $newsletters Names.
	 */
	public function __construct(
		private readonly SubscriberRepository $people,
		private readonly NewsletterRepository $newsletters,
	) {
	}

	/**
	 * Connects it.
	 */
	public function start(): void {
		add_filter(
			'wp_privacy_personal_data_exporters',
			fn( array $known ): array => $known + array(
				'pressylo-newsletters' => array(
					'exporter_friendly_name' => __( 'Newsletters', 'pressylo' ),
					'callback'               => $this->export( ... ),
				),
			)
		);
		add_filter(
			'wp_privacy_personal_data_erasers',
			fn( array $known ): array => $known + array(
				'pressylo-newsletters' => array(
					'eraser_friendly_name' => __( 'Newsletters', 'pressylo' ),
					'callback'             => $this->erase( ... ),
				),
			)
		);
	}

	/**
	 * All about one person.
	 *
	 * @param string $email Whose.
	 * @return array{data: list<array<string, mixed>>, done: true}
	 */
	private function export( string $email ): array {
		$person = $this->people->find_by_email( $email );
		$data   = array();
		if ( $person ) {
			$names = array_column( $this->newsletters->find_all(), 'name', 'id' );
			$rows  = array(
				array(
					'name'  => __( 'Email address', 'pressylo' ),
					'value' => $person['email'],
				),
			);
			foreach ( $this->people->find_newsletters( $person['id'], false ) as $id ) {
				$rows[] = array(
					'name'  => __( 'Newsletter', 'pressylo' ),
					'value' => $names[ $id ] ?? '',
				);
			}
			$data[] = array(
				'group_id'    => 'pressylo-newsletters',
				'group_label' => __( 'Newsletters', 'pressylo' ),
				'item_id'     => "pressylo-subscriber-{$person['id']}",
				'data'        => $rows,
			);
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Removes a person.
	 *
	 * @param string $email Whose.
	 * @return array{items_removed: bool, items_retained: false, messages: array{}, done: true}
	 */
	private function erase( string $email ): array {
		$person = $this->people->find_by_email( $email );
		if ( $person ) {
			$this->people->forget( $person['id'] );
		}
		return array(
			'items_removed'  => null !== $person,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
