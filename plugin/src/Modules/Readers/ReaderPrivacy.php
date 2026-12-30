<?php
/**
 * Personal data of readers for the tools of WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For "Export personal data" and "Erase personal data" in WordPress.
 */
final class ReaderPrivacy {

	/**
	 * What is needed.
	 *
	 * @param ReaderShelf            $shelf   What readers save and follow.
	 * @param SavedArticleRepository $saved   Saved articles.
	 * @param ReaderFollowRepository $follows What they follow.
	 */
	public function __construct(
		private readonly ReaderShelf $shelf,
		private readonly SavedArticleRepository $saved,
		private readonly ReaderFollowRepository $follows,
	) {
	}

	/**
	 * Connects it.
	 */
	public function start(): void {
		add_filter(
			'wp_privacy_personal_data_exporters',
			fn( array $known ): array => $known + array(
				'pressylo-readers' => array(
					'exporter_friendly_name' => __( 'Saved and followed', 'pressylo' ),
					'callback'               => $this->export( ... ),
				),
			)
		);
		add_filter(
			'wp_privacy_personal_data_erasers',
			fn( array $known ): array => $known + array(
				'pressylo-readers' => array(
					'eraser_friendly_name' => __( 'Saved and followed', 'pressylo' ),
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
		$user = get_user_by( 'email', $email );
		$data = array();
		if ( $user ) {
			$rows = array();
			foreach ( $this->saved->find_for( $user->ID, ReaderShelf::MOST_SAVED ) as $id ) {
				$rows[] = array(
					'name'  => __( 'Saved', 'pressylo' ),
					'value' => (string) get_permalink( $id ),
				);
			}
			foreach ( $this->shelf->list_followed( $user->ID ) as $item ) {
				$rows[] = array(
					'name'  => __( 'Following', 'pressylo' ),
					'value' => $item['name'],
				);
			}
			$data = $rows ? array(
				array(
					'group_id'    => 'pressylo-readers',
					'group_label' => __( 'Saved and followed', 'pressylo' ),
					'item_id'     => "pressylo-reader-{$user->ID}",
					'data'        => $rows,
				),
			) : array();
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Removes what one person has saved and follows.
	 *
	 * @param string $email Whose.
	 * @return array{items_removed: bool, items_retained: false, messages: array{}, done: true}
	 */
	private function erase( string $email ): array {
		$user = get_user_by( 'email', $email );
		if ( $user ) {
			$this->saved->forget( 'user_id', $user->ID );
			$this->follows->forget_user( $user->ID );
		}
		return array(
			'items_removed'  => false !== $user,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
