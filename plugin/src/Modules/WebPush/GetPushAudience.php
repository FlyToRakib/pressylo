<?php
/**
 * Action: count devices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Before somebody publishes or sends.
 */
final class GetPushAudience extends Action {

	/**
	 * What is needed.
	 *
	 * @param ReaderPush         $push     Knows the readers.
	 * @param ReaderPushSettings $settings Limits.
	 * @param Articles           $articles Who sees an article.
	 */
	public function __construct(
		private readonly ReaderPush $push,
		private readonly ReaderPushSettings $settings,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'web_push.get_push_audience',
			__( 'Show how many devices get push messages', 'pressylo' ),
			__( 'Tells how many devices of readers would get a push message now, about an article or in general.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'article_id' => array( 'default' => 0 ) + InputFields::id( 0 ) ), array() ),
			InputFields::describe(
				array(
					'everyone'       => array( 'type' => 'integer' ),
					'breaking'       => array( 'type' => 'integer' ),
					'followers'      => array( 'type' => 'integer' ),
					'breaking_today' => array( 'type' => 'integer' ),
					'is_quiet'       => InputFields::flag(),
					'sends_articles' => InputFields::flag(),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the article does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$id = $input['article_id'];
		if ( $id ) {
			$this->articles->find( $id, $context->actor );
		}
		return array(
			'everyone'       => $this->push->count_devices( PushAudience::EVERYONE ),
			'breaking'       => $this->push->count_devices( PushAudience::BREAKING ),
			'followers'      => $id ? $this->push->count_devices( PushAudience::FOLLOWERS, $id ) : 0,
			'breaking_today' => $this->push->count_breaking_today(),
			'is_quiet'       => $this->settings->is_quiet(),
			'sends_articles' => $this->settings->sends_articles(),
		);
	}
}
