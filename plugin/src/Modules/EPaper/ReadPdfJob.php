<?php
/**
 * Makes the pages of an edition from its PDF.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page by page, so a thick newspaper does not stop the server.
 */
final class ReadPdfJob extends BackgroundJob {

	public const KEY = 'epaper.read_pdf';

	/**
	 * What is needed.
	 *
	 * @param EpaperEditionRepository $editions The editions.
	 * @param EpaperPageRepository    $pages    Their pages.
	 * @param PdfPages                $pdf      Draws them.
	 */
	public function __construct(
		private readonly EpaperEditionRepository $editions,
		private readonly EpaperPageRepository $pages,
		private readonly PdfPages $pdf,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Make pages of the e-paper', 'pressylo' );
	}

	/**
	 * Draws page after page.
	 *
	 * @param array<string, mixed> $arguments "edition_id" and "file_id".
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$edition = $this->editions->find( $arguments['edition_id'], AccessScope::everything() );
		$path    = (string) get_attached_file( $arguments['file_id'] );
		// Somebody has chosen another file meanwhile.
		if ( ! $edition || $arguments['file_id'] !== $edition['file_id'] ) {
			$progress->finish();
			return;
		}
		$count = (int) ( $progress->get_position()['count'] ?? 0 );
		if ( ! $count ) {
			$count = PdfPages::can_read() && is_file( $path ) ? $this->pdf->count( $path ) : 0;
			if ( ! $count ) {
				$this->end( $edition['id'], false );
				$progress->finish();
				return;
			}
			$old = $this->pages->find_for( $edition['id'] );
			$progress->save_portion(
				function () use ( $edition, $count ): array {
					$this->pages->replace( $edition['id'], array() );
					return array( array( 'count' => $count ), 0 );
				}
			);
			array_map( $this->pdf->remove( ... ), $old );
			$progress->set_total( $count );
		}
		while ( ! $progress->must_pause() ) {
			$number = (int) ( $progress->get_position()['number'] ?? 0 ) + 1;
			if ( $number > $count ) {
				$this->end( $edition['id'], true );
				$progress->finish();
				return;
			}
			$page = $this->pdf->draw( $path, $number );
			if ( ! $page ) {
				$this->end( $edition['id'], false );
				$progress->finish();
				return;
			}
			$progress->save_portion(
				function () use ( $edition, $number, $count, $page ): array {
					$this->pages->add( $edition['id'], $number, $page );
					return array(
						array(
							'count'  => $count,
							'number' => $number,
						),
						1,
					);
				}
			);
		}
	}

	/**
	 * It was tried several times.
	 *
	 * @param array<string, mixed> $arguments As above.
	 */
	public function give_up( array $arguments ): void {
		$this->end( $arguments['edition_id'], false );
	}

	/**
	 * Notes how it went.
	 *
	 * @param int  $id     The edition.
	 * @param bool $is_all Whether all pages are there.
	 */
	private function end( int $id, bool $is_all ): void {
		$edition = $this->editions->find( $id, AccessScope::everything() );
		if ( $edition ) {
			$this->editions->update(
				$id,
				array(
					'pdf_state' => $is_all ? 'finished' : 'failed',
					'problem'   => $is_all ? '' : __( 'This server cannot make pictures from the PDF. Readers can open the PDF, or you add the pages as pictures.', 'pressylo' ),
				),
				$edition['lock_version']
			);
		}
	}
}
