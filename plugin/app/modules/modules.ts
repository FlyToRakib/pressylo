/**
 * All parts of the app. Each one adds its own pages, menu items and settings.
 */
import { registerAccess } from './access/register';
import { registerAuditLog } from './audit-log/register';
import { registerHealth } from './health/register';
import { registerHelp } from './help/register';
import { registerHome } from './home/register';
import { registerMyAccount } from './my-account/register';
import { registerNotifications } from './notifications/register';
import { registerPeople } from './people/register';
import { registerSettings } from './settings/register';

export function registerModules() {
	registerHome();
	registerNotifications();
	registerPeople();
	registerAccess();
	registerAuditLog();
	registerSettings();
	registerHealth();
	registerMyAccount();
	registerHelp();
}
