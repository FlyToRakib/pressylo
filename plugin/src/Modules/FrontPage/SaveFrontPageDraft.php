<?php
/**
 * Saves how a page is being arranged.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\ArticleFields;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Readers see nothing of it until it is published.
 */
final class SaveFrontPageDraft extends Action {

	/**
	 * What is needed.
	 *
	 * @param PagePlans           $plans       Saves it.
	 * @param PagePlanDescription $description What the planner shows.
	 * @param Articles            $articles    Who may know an article.
	 */
	public function __construct(
		private readonly PagePlans $plans,
		private readonly PagePlanDescription $description,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$settings = array(
			'key'            => array(
				'type'      => 'string',
				'pattern'   => '^[a-z0-9_]+$',
				'maxLength' => 60,
			),
			'name'           => InputFields::text( 80 ),
			'is_hidden'      => InputFields::flag(),
			'fill_mode'      => InputFields::choice( ZonePlan::FILL_MODES ),
			'look'           => InputFields::text( 40 ),
			'count'          => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 30,
			),
			'section_id'     => InputFields::id( 0 ),
			'coverage_id'    => InputFields::id( 0 ),
			'allows_repeats' => InputFields::flag(),
			'placed'         => array(
				'type'     => 'array',
				'maxItems' => 30,
				'default'  => array(),
				'items'    => InputFields::describe(
					array(
						'article_id'   => InputFields::id(),
						'headline'     => InputFields::text( 200 ),
						'pinned_until' => ArticleFields::moment(),
					),
					array( 'article_id' )
				),
			),
		);
		return new ActionDefinition(
			'front_page.save_front_page_draft',
			__( 'Prepare the front page', 'pressylo' ),
			__( 'Saves layout, zones and articles of the front page or of a section page as a draft. Zones that are not sent stay as they are.', 'pressylo' ),
			ActionEffect::Write,
			'manage_front_page',
			InputFields::describe(
				array(
					'page_key' => PagePlanDescription::get_key_field(),
					'version'  => InputFields::id( 0 ),
					'layout'   => InputFields::text( 60 ),
					'zones'    => array(
						'type'     => 'array',
						'maxItems' => 60,
						'items'    => InputFields::describe( $settings, array( 'key' ) ),
					),
				),
				array( 'version', 'zones' )
			),
			PagePlanDescription::get_schema(),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When an article or section does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$page = PlannedPage::from_key( $input['page_key'] );
		$page->check_access( $context->scope );
		$before = $this->plans->get_prepared( $page );
		$sent   = array_column( $input['zones'], null, 'key' );
		// Zones that were not sent keep their settings and follow those that were.
		$settings = array_merge( array_values( $sent ), array_values( array_map( static fn( ZonePlan $zone ): array => $zone->to_saved(), array_diff_key( $before->zones, $sent ) ) ) );
		$placed   = array_diff_key( $before->placements, $sent );
		$known    = array_column( array_merge( array(), ...array_values( $before->placements ) ), 'article_id' );
		foreach ( $sent as $key => $zone ) {
			$placed[ $key ] = $this->read_articles( (string) $key, $zone['placed'] ?? array(), $known, $context->actor );
			self::check_section( (string) $key, $zone['section_id'] ?? 0 );
		}
		$plan = PagePlan::create( $page, '' === $input['layout'] ? $before->layout : $input['layout'], $settings, array_filter( $placed ) );
		$row  = $this->plans->save( $page, $input['version'], $plan, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'front_page', (int) $row['id'], $page->get_label(), self::list_for_log( $before ), self::list_for_log( $plan ) ) );
		return $this->description->describe( $page, $context->actor );
	}

	/**
	 * Articles of a zone. Nobody can put one there that does not exist.
	 *
	 * @param string                     $key    The zone.
	 * @param list<array<string, mixed>> $placed What was sent.
	 * @param int[]                      $known  Articles that are on the page already.
	 * @param Actor                      $actor  Who wants it.
	 * @return list<array{article_id: int, headline: string, pinned_until: string|null}>
	 * @throws ActionException When one does not exist.
	 */
	private function read_articles( string $key, array $placed, array $known, Actor $actor ): array {
		$articles = array();
		foreach ( $placed as $article ) {
			$post = get_post( $article['article_id'] );
			if ( ! $post || 'post' !== $post->post_type || 'trash' === $post->post_status || ( ! in_array( $post->ID, $known, true ) && ! $this->articles->may_know( $post->ID, $actor ) ) ) {
				throw ActionException::invalid_input( array( "zones.{$key}" => esc_html__( 'One of these articles does not exist any more.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Only small letters and numbers.
			}
			$until = $article['pinned_until'] ?? null;
			// The same article only once in a zone.
			$articles[ $post->ID ] = array(
				'article_id'   => $post->ID,
				'headline'     => sanitize_text_field( $article['headline'] ?? '' ),
				'pinned_until' => $until ? gmdate( 'Y-m-d H:i:s', (int) strtotime( $until ) ) : null,
			);
		}
		return array_values( $articles );
	}

	/**
	 * Refuses a section that does not exist.
	 *
	 * @param string $key        The zone.
	 * @param int    $section_id The section. 0 for none.
	 * @throws ActionException When there is no such section.
	 */
	private static function check_section( string $key, int $section_id ): void {
		if ( $section_id && ! get_term( $section_id, Terms::SECTION ) instanceof WP_Term ) {
			throw ActionException::invalid_input( array( "zones.{$key}" => esc_html__( 'This section does not exist.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Only small letters and numbers.
		}
	}

	/**
	 * What the audit log compares.
	 *
	 * @param PagePlan $plan A plan.
	 * @return array<string, mixed>
	 */
	private static function list_for_log( PagePlan $plan ): array {
		return array(
			'layout'   => $plan->layout,
			'zones'    => array_keys( array_filter( $plan->zones, static fn( ZonePlan $zone ): bool => ! $zone->is_hidden ) ),
			'articles' => array_map( static fn( array $placed ): array => array_column( $placed, 'article_id' ), $plan->placements ),
		);
	}
}
