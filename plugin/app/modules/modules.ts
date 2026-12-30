/**
 * All parts of the app. Each one adds its own pages, menu items and settings.
 */
import { registerAccess } from './access/register';
import { registerAdvertising } from './advertising/register';
import { registerAnalytics } from './analytics/register';
import { registerArticles } from './articles/register';
import { registerAssignments } from './assignments/register';
import { registerAuditLog } from './audit-log/register';
import { registerAutomations } from './automations/register';
import { registerAuthors } from './authors/register';
import { registerComments } from './comments/register';
import { registerCoverage } from './coverage/register';
import { registerFrontPage } from './front-page/register';
import { registerHealth } from './health/register';
import { registerHelp } from './help/register';
import { registerHome } from './home/register';
import { registerLiveBlogs } from './live-blogs/register';
import { registerMediaLibrary } from './media-library/register';
import { registerMyAccount } from './my-account/register';
import { registerNewsTips } from './news-tips/register';
import { registerNotifications } from './notifications/register';
import { registerPeople } from './people/register';
import { registerPhotocards } from './photocards/register';
import { registerNewsletters } from './newsletters/register';
import { registerPolls } from './polls/register';
import { registerReaders } from './readers/register';
import { registerSeo } from './seo/register';
import { registerSettings } from './settings/register';
import { registerSocialPublishing } from './social-publishing/register';
import { registerSpeed } from './speed/register';
import { registerTaxonomy } from './taxonomy/register';
import { registerWebPush } from './web-push/register';
import { registerWorkflow } from './workflow/register';

export function registerModules() {
	registerHome();
	registerNotifications();
	registerWorkflow();
	registerArticles();
	registerLiveBlogs();
	registerCoverage();
	registerAssignments();
	registerMediaLibrary();
	registerTaxonomy();
	registerAuthors();
	registerPeople();
	registerAccess();
	registerReaders();
	registerNewsletters();
	registerWebPush();
	registerNewsTips();
	registerPolls();
	registerComments();
	registerPhotocards();
	registerSocialPublishing();
	registerAutomations();
	registerAuditLog();
	registerSettings();
	registerFrontPage();
	registerSeo();
	registerAdvertising();
	registerAnalytics();
	registerSpeed();
	registerHealth();
	registerMyAccount();
	registerHelp();
}
