<?php
/**
 * Draws every design in every size, so that people can look at them.
 * Run with "wp eval-file" and the ids of three pictures and the target folder.
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Photocards\CardContent;
use Pressylo\Modules\Photocards\CardDesign;
use Pressylo\Modules\Photocards\CardLook;
use Pressylo\Modules\Photocards\CardPainter;
use Pressylo\Modules\Photocards\CardPhoto;
use Pressylo\Modules\Photocards\CardSize;

$pressylo_painter = Plugin::get_container()->get( CardPainter::class );
$pressylo_photos  = array_map( static fn( string $id ): CardPhoto => new CardPhoto( (int) $id, 50, 40, 'ছবি: ফোকাস বাংলা' ), array_slice( $args, 0, 3 ) );
$pressylo_folder  = $args[3];
wp_mkdir_p( $pressylo_folder );
$pressylo_texts = array(
	'bangla'  => array(
		'headline'  => 'পদ্মা সেতুর নতুন টোল হার কার্যকর হচ্ছে আগামী মাস থেকে, জানাল সেতু কর্তৃপক্ষ',
		'marked'    => array( 'টোল' ),
		'label'     => 'জাতীয়',
		'name'      => 'ড. রেহানা আক্তার',
		'role'      => 'অর্থনীতিবিদ',
		'number'    => '৪২ শতাংশ',
		'text'      => 'পরিবার গত বছর খাবারের খরচ কমিয়েছে, বলছে নতুন জরিপ',
		'date'      => '৩০ ডিসেম্বর ২০২৬',
		'headlines' => array( 'সংসদে নতুন বাজেট পাস', 'বৃষ্টিতে ডুবল শহরের নিচু এলাকা, বন্ধ স্কুল', 'শেষ বলে জিতল বাংলাদেশ', 'কৃষকের জন্য নতুন ঋণ' ),
	),
	'english' => array(
		'headline'  => 'New bridge toll starts next month, authority says after a long debate',
		'marked'    => array( 'toll' ),
		'label'     => 'National',
		'name'      => 'Rehana Akter',
		'role'      => 'Economist',
		'number'    => '42%',
		'text'      => 'of all families spent less on food last year, a new survey says',
		'date'      => 'December 30, 2026',
		'headlines' => array( 'Parliament passes the new budget', 'Heavy rain floods low parts of the city, schools stay closed', 'Last ball decides the match', 'New loans for farmers' ),
	),
);
foreach ( $pressylo_texts as $pressylo_language => $pressylo_text ) {
	foreach ( CardDesign::cases() as $pressylo_design ) {
		foreach ( CardSize::cases() as $pressylo_size ) {
			$pressylo_card = $pressylo_painter->draw(
				$pressylo_design,
				$pressylo_size,
				new CardLook( 0xB80000 ),
				new CardContent(
					CardDesign::TopStories === $pressylo_design ? 'Top stories' : $pressylo_text['headline'],
					$pressylo_text['marked'],
					$pressylo_text['label'],
					$pressylo_photos[0],
					$pressylo_photos[1],
					$pressylo_photos[2],
					$pressylo_text['name'],
					$pressylo_text['role'],
					$pressylo_text['number'],
					$pressylo_text['text'],
					$pressylo_text['date'],
					'',
					$pressylo_text['headlines']
				),
				0.5
			);
			file_put_contents( "{$pressylo_folder}/{$pressylo_language}-{$pressylo_design->value}-{$pressylo_size->value}.{$pressylo_card['type']}", $pressylo_card['bytes'] );
		}
	}
}
