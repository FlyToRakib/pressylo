<?php
/**
 * All modules of this plugin.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

use Pressylo\Extension\ModuleRegistry;
use Pressylo\Modules\Advertising\AdvertisingModule;
use Pressylo\Modules\Ai\AiModule;
use Pressylo\Modules\Analytics\AnalyticsModule;
use Pressylo\Modules\Api\ApiModule;
use Pressylo\Modules\Articles\ArticlesModule;
use Pressylo\Modules\Assignments\AssignmentsModule;
use Pressylo\Modules\Authors\AuthorsModule;
use Pressylo\Modules\Automations\AutomationsModule;
use Pressylo\Modules\Classifieds\ClassifiedsModule;
use Pressylo\Modules\Comments\CommentsModule;
use Pressylo\Modules\ContentImport\ContentImportModule;
use Pressylo\Modules\Coverage\CoverageModule;
use Pressylo\Modules\EPaper\EPaperModule;
use Pressylo\Modules\FrontPage\FrontPageModule;
use Pressylo\Modules\ImageOptimization\ImageOptimizationModule;
use Pressylo\Modules\LiveBlogs\LiveBlogsModule;
use Pressylo\Modules\Mcp\McpModule;
use Pressylo\Modules\MediaLibrary\MediaLibraryModule;
use Pressylo\Modules\Newsletters\NewslettersModule;
use Pressylo\Modules\NewsTips\NewsTipsModule;
use Pressylo\Modules\Photocards\PhotocardsModule;
use Pressylo\Modules\Polls\PollsModule;
use Pressylo\Modules\Readers\ReadersModule;
use Pressylo\Modules\Seo\SeoModule;
use Pressylo\Modules\SocialPublishing\SocialPublishingModule;
use Pressylo\Modules\Taxonomy\TaxonomyModule;
use Pressylo\Modules\WebPush\WebPushModule;
use Pressylo\Modules\Workflow\WorkflowModule;
use Pressylo\Platform\AccountsModule;
use Pressylo\Platform\MailModule;
use Pressylo\Platform\NewsroomModule;
use Pressylo\Platform\NotificationsModule;
use Pressylo\Platform\PageCacheModule;
use Pressylo\Platform\PlatformModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The base comes first, and each module after those it stands on.
 */
final class OwnModules {

	/**
	 * Adds them.
	 *
	 * @param ModuleRegistry $modules List for all modules.
	 */
	public static function add( ModuleRegistry $modules ): void {
		$modules->add( new PlatformModule() );
		$modules->add( new AccountsModule() );
		$modules->add( new NewsroomModule() );
		$modules->add( new MailModule() );
		$modules->add( new NotificationsModule() );
		$modules->add( new PageCacheModule() );
		$modules->add( new TaxonomyModule() );
		$modules->add( new AuthorsModule() );
		$modules->add( new MediaLibraryModule() );
		$modules->add( new ImageOptimizationModule() );
		$modules->add( new ArticlesModule() );
		$modules->add( new WorkflowModule() );
		$modules->add( new AssignmentsModule() );
		$modules->add( new FrontPageModule() );
		$modules->add( new LiveBlogsModule() );
		$modules->add( new CoverageModule() );
		$modules->add( new SeoModule() );
		$modules->add( new AnalyticsModule() );
		$modules->add( new AdvertisingModule() );
		$modules->add( new AutomationsModule() );
		$modules->add( new PhotocardsModule() );
		$modules->add( new SocialPublishingModule() );
		$modules->add( new CommentsModule() );
		$modules->add( new ReadersModule() );
		$modules->add( new NewslettersModule() );
		$modules->add( new WebPushModule() );
		$modules->add( new NewsTipsModule() );
		$modules->add( new PollsModule() );
		$modules->add( new EPaperModule() );
		$modules->add( new ClassifiedsModule() );
		$modules->add( new ApiModule() );
		$modules->add( new ContentImportModule() );
		$modules->add( new AiModule() );
		$modules->add( new McpModule() );
	}
}
