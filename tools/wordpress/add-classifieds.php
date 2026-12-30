<?php
/**
 * Adds notices of the newspaper and one of a reader, for the tests of screens.
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Classifieds\Classifieds;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;

$person = get_user_by( 'login', 'anna' ) ? get_user_by( 'login', 'anna' )->ID : 1;
wp_set_current_user( $person );
$actor   = Actor::for_user( $person, Surface::Newsroom );
$runner  = Plugin::get_container()->get( ActionRunner::class );
$notices = array(
	array( 'jobs', 'Baker wanted for the old town', 'We bake at night, from Tuesday to Saturday. You have learned the work, or you want to learn it.', 'Bakery at the bridge, 12 River Road', '1,200 a month' ),
	array( 'property', 'Flat with three rooms near the station', 'On the second floor, with a balcony to the garden. Free from March.', 'flat@example.com', '640 a month' ),
	array( 'tenders', 'New roof for the school', "The city looks for a company.\nPlans can be seen in the town hall until the end of the month.", 'Town hall, room 14', '' ),
	array( 'notices', 'The ferry does not run on Sunday', 'It is being repaired. Buses go over the new bridge every half hour.', '555 0142', '' ),
	array( 'obituaries', 'Amena Karim, 1931 to 2026', 'We remember our mother and grandmother. The prayer is on Friday after noon.', 'The Karim family', '' ),
);
foreach ( $notices as list( $category, $title, $body, $contact, $price ) ) {
	$runner->run( 'classifieds.create_classified', compact( 'category', 'title', 'body', 'contact' ) + array( 'price_text' => $price ), $actor );
}
Plugin::get_container()->get( Classifieds::class )->add(
	array(
		'category' => 'other',
		'title'    => 'Bicycle for a child',
		'body'     => 'Red, almost new.',
		'contact'  => 'rana@example.com',
	),
	'waiting',
	0
);
echo "OK five notices, and one waits\n";
