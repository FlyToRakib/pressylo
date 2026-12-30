import { type ActionOutput, defineAction } from '@pressylo/data';

export const listPackages = defineAction(
	'coverage.list_coverage_packages',
	'GET'
);
export const getPackage = defineAction(
	'coverage.get_coverage_package',
	'GET'
);
export const createPackage = defineAction(
	'coverage.create_coverage_package',
	'POST'
);
export const updatePackage = defineAction(
	'coverage.update_coverage_package',
	'POST'
);
export const publishPackage = defineAction(
	'coverage.publish_coverage_package',
	'POST'
);
export const archivePackage = defineAction(
	'coverage.archive_coverage_package',
	'POST'
);

export type Package = ActionOutput< 'coverage.get_coverage_package' >;
