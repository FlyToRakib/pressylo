/**
 * Makes the files of the sample newspaper in plugin/samples from the design:
 * one file with all words and one picture for each drawing.
 *
 * node tools/samples/make-sample-newspaper.mjs
 */
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { chromium } from 'playwright';

const FOLDER = 'plugin/samples';
const FORMATS = {
	live: 'live_blog',
	factcheck: 'fact_check',
	indepth: 'analysis',
};
const window = {};
for ( const file of [ 'sample-articles', 'sample-pictures' ] ) {
	new Function( 'window', readFileSync( `design/${ file }.js`, 'utf8' ) )(
		window
	);
}

const topics = {
	bridge: [ 'Bridges', 'সেতু' ],
	budget: [ 'Budget', 'বাজেট' ],
	weather: [ 'Weather', 'আবহাওয়া' ],
	prices: [ 'Prices', 'দাম' ],
	school: [ 'School', 'স্কুল' ],
	trains: [ 'Trains', 'ট্রেন' ],
	river: [ 'Rivers', 'নদী' ],
	health: [ 'Health', 'স্বাস্থ্য' ],
	harvest: [ 'Harvest', 'ফসল' ],
	city: [ 'City life', 'নগরজীবন' ],
	championship: [ 'Championship', 'চ্যাম্পিয়নশিপ' ],
	stage: [ 'Stage', 'মঞ্চ' ],
	sea: [ 'The sea', 'সমুদ্র' ],
	satellite: [ 'Satellites', 'স্যাটেলাইট' ],
};
const topicsOfPicture = {
	river: [ 'river', 'bridge' ],
	parliament: [ 'budget' ],
	rain: [ 'weather' ],
	market: [ 'prices', 'harvest' ],
	cricket: [ 'championship' ],
	sea: [ 'sea' ],
	science: [ 'satellite' ],
	train: [ 'trains' ],
	city: [ 'city' ],
	school: [ 'school' ],
	economy: [ 'prices' ],
	farm: [ 'harvest' ],
	hospital: [ 'health' ],
	stage: [ 'stage' ],
};
const pictures = {
	river: [
		'A ferryman in his boat on a wide river',
		'চওড়া নদীতে নৌকায় এক মাঝি',
	],
	cricket: [
		'A cricket player in a full stadium',
		'দর্শকভরা মাঠে একজন ক্রিকেটার',
	],
	market: [
		'Two people at the stalls of a market',
		'বাজারের দোকানের সামনে দুজন মানুষ',
	],
	parliament: [
		'A large building with columns and a flag',
		'পতাকা ওড়ানো থামওয়ালা একটি বড় ভবন',
	],
	rain: [
		'A person with a red umbrella in the rain',
		'বৃষ্টিতে লাল ছাতা মাথায় একজন',
	],
	farm: [ 'A farmer in a ripe field', 'পাকা ফসলের মাঠে একজন কৃষক' ],
	economy: [ 'A chart that rises', 'ঊর্ধ্বমুখী একটি চার্ট' ],
	school: [ 'Children in their classroom', 'শ্রেণিকক্ষে শিশুরা' ],
	hospital: [ 'A doctor beside a patient', 'রোগীর পাশে একজন চিকিৎসক' ],
	train: [ 'A green train', 'সবুজ রঙের একটি ট্রেন' ],
	sea: [ 'A sailing boat at sunset', 'সূর্যাস্তে পালতোলা নৌকা' ],
	stage: [ 'Three musicians on a stage', 'মঞ্চে তিনজন শিল্পী' ],
	science: [ 'A rocket before a large planet', 'বড় গ্রহের সামনে একটি রকেট' ],
	city: [ 'Houses of a city in the evening', 'সন্ধ্যার শহরের বাড়িঘর' ],
};
const sectionOfFormat = { editorial: 'opinion/editorial', opinion: 'opinion' };
const jobs = [
	[ 'Reporter for the districts', 'জেলা প্রতিনিধি' ],
	[ 'Correspondent', 'প্রতিবেদক' ],
	[ 'Sports and science reporter', 'খেলা ও বিজ্ঞান প্রতিবেদক' ],
	[ 'Business editor', 'বাণিজ্য সম্পাদক' ],
];

const inBoth = ( [ en, bn ] ) => ( { en, bn } );
const mapAll = ( list, change ) =>
	Object.fromEntries(
		Object.entries( list ).map( ( [ key, value ] ) => [
			key,
			change( value, key ),
		] )
	);
const makeSlug = ( words ) => words.toLowerCase().replaceAll( /[^a-z]+/g, '-' );

const sections = {};
for ( const [ key, [ en, bn, below ] ] of Object.entries( window.SECTIONS ) ) {
	sections[ key ] = { en, bn };
	for ( const [ first, second ] of below ) {
		sections[ `${ key }/${ makeSlug( first ) }` ] = {
			en: first,
			bn: second,
		};
	}
}

const chooseSection = ( { section, picture, format } ) => {
	if ( sectionOfFormat[ format ] ) {
		return sectionOfFormat[ format ];
	}
	return (
		{
			'national/parliament': 'national/politics',
			'national/river': 'national/districts',
			'sports/cricket': 'sports/cricket',
			'business/market': 'business/market-prices',
			'business/economy': 'business/economy',
			'life/market': 'life/food',
			'life/hospital': 'life/health',
			'life/sea': 'life/travel',
			'culture/school': 'culture/books',
			'science/science': 'science/space',
			'science/river': 'science/environment',
		}[ `${ section }/${ picture }` ] ?? section
	);
};

const articles = window.ARTICLES.map( ( article ) => {
	const { id, picture, format, minutes, author, headline, intro } = article;
	return {
		headline,
		intro,
		section: chooseSection( article ),
		picture,
		format: FORMATS[ format ] ?? format,
		minutes,
		author,
		topics: topicsOfPicture[ picture ],
		...( id === 0 && { text_key: 'bridge', priority: 5 } ),
		...( id === 1 && { priority: 3 } ),
		...( id === 24 && { gallery: [ 'river', 'sea', 'city', 'rain' ] } ),
		...( id === 27 && {
			fields: {
				en: { rating: 4, reviewed_item: 'The Quiet Field' },
				bn: { rating: 4, reviewed_item: 'নীরব মাঠ' },
			},
		} ),
		...( id === 37 && {
			fields: {
				en: {
					claim: 'The old coins are no longer valid.',
					verdict: 'false',
				},
				bn: { claim: 'পুরোনো মুদ্রা আর চলে না।', verdict: 'false' },
			},
		} ),
	};
} );

const texts = {
	bridge: window.BODY,
	common: {
		en: [
			[
				'p',
				'This text shows how an article looks on your website. The first paragraph says the most important thing: what happened, where, and why it matters.',
			],
			[
				'p',
				'Short paragraphs are easy to read on a phone. Each one has one thought. Names, numbers and dates stand early, so nobody has to look for them.',
			],
			[ 'h2', 'Headings help to find something' ],
			[
				'p',
				'Many readers look over a text before they read it. A heading every few paragraphs tells them what comes next. Longer articles get a list of these headings by themselves.',
			],
			[
				'quote',
				'A good sentence needs nothing but its own words.',
				'From the house rules of a newspaper',
			],
			[
				'p',
				'Pictures have a description for people who cannot see them, and the name of the person who took them. Both are asked for before something is published.',
			],
			[ 'h2', 'What stands below' ],
			[
				'p',
				'Below each article are its topics, the people who wrote it and more about the same. All of this comes from what was entered in the Newsroom.',
			],
		],
		bn: [
			[
				'p',
				'আপনার ওয়েবসাইটে একটি প্রতিবেদন কেমন দেখাবে, এই লেখাটি তারই নমুনা। প্রথম অনুচ্ছেদেই থাকে সবচেয়ে দরকারি কথা: কী ঘটেছে, কোথায়, আর কেন তা জরুরি।',
			],
			[
				'p',
				'ছোট অনুচ্ছেদ ফোনে পড়তে সুবিধা। একটি অনুচ্ছেদে একটিই কথা। নাম, সংখ্যা আর তারিখ থাকে শুরুর দিকে, যাতে কাউকে খুঁজতে না হয়।',
			],
			[ 'h2', 'শিরোনাম খুঁজে পেতে সাহায্য করে' ],
			[
				'p',
				'অনেক পাঠক পড়ার আগে লেখাটিতে চোখ বুলিয়ে নেন। কয়েক অনুচ্ছেদ পরপর একটি উপশিরোনাম জানিয়ে দেয়, এরপর কী আছে। লম্বা লেখায় এগুলোর তালিকা নিজে থেকেই তৈরি হয়।',
			],
			[
				'quote',
				'ভালো বাক্যের নিজের শব্দ ছাড়া আর কিছু লাগে না।',
				'একটি পত্রিকার লেখার নিয়ম থেকে',
			],
			[
				'p',
				'যাঁরা ছবি দেখতে পান না, তাঁদের জন্য ছবির বর্ণনা থাকে। থাকে আলোকচিত্রীর নামও। প্রকাশের আগে দুটিই চাওয়া হয়।',
			],
			[ 'h2', 'নিচে কী থাকে' ],
			[
				'p',
				'প্রতিটি প্রতিবেদনের নিচে থাকে বিষয়, লেখকের নাম আর একই বিষয়ের আরও লেখা। সবই আসে নিউজরুমে যা লেখা হয়েছে, তা থেকে।',
			],
		],
	},
};

// Formats that the design does not show.
articles.push(
	{
		headline: inBoth( [
			'Listen: a night with the crew of the last train',
			'শুনুন: শেষ ট্রেনের কর্মীদের সঙ্গে এক রাত',
		] ),
		intro: inBoth( [
			'Twenty minutes with the people who bring the city home after midnight.',
			'মাঝরাতের পর যাঁরা শহরকে বাড়ি পৌঁছে দেন, তাঁদের সঙ্গে বিশ মিনিট।',
		] ),
		section: 'culture',
		picture: 'train',
		format: 'audio',
		minutes: 460,
		author: 3,
		topics: topicsOfPicture.train,
	},
	{
		headline: inBoth( [
			'Heavy rain closes two roads in the north',
			'ভারী বৃষ্টিতে উত্তরে দুটি সড়ক বন্ধ',
		] ),
		intro: inBoth( [
			'Buses take another way until the water goes down.',
			'পানি না নামা পর্যন্ত বাস চলবে অন্য পথে।',
		] ),
		section: 'national/districts',
		picture: 'rain',
		format: 'breaking',
		minutes: 18,
		author: 0,
		topics: topicsOfPicture.rain,
	},
	{
		headline: inBoth( [
			'The city library opens until ten in the evening',
			'রাত দশটা পর্যন্ত খোলা থাকবে নগর পাঠাগার',
		] ),
		intro: inBoth( [
			'A statement of the library about its new hours.',
			'নতুন সময়সূচি নিয়ে পাঠাগারের বিজ্ঞপ্তি।',
		] ),
		section: 'national',
		picture: 'city',
		format: 'press_release',
		minutes: 520,
		author: 1,
		topics: topicsOfPicture.city,
	},
	{
		headline: inBoth( [
			'Five ways to keep vegetables fresh for a week',
			'সবজি এক সপ্তাহ টাটকা রাখার পাঁচ উপায়',
		] ),
		intro: inBoth( [
			'Paid for by a company. Readers see it at once.',
			'একটি প্রতিষ্ঠানের অর্থে তৈরি। পাঠক তা শুরুতেই দেখেন।',
		] ),
		section: 'business',
		picture: 'market',
		format: 'sponsored',
		minutes: 560,
		author: 3,
		topics: topicsOfPicture.market,
	}
);

mkdirSync( FOLDER, { recursive: true } );
writeFileSync(
	`${ FOLDER }/newspaper.json`,
	JSON.stringify(
		{
			notice: {
				en: 'This is an invented article of the sample newspaper.',
				bn: 'এটি নমুনা পত্রিকার একটি বানানো প্রতিবেদন।',
			},
			sections,
			topics: mapAll( topics, inBoth ),
			pictures: mapAll( pictures, inBoth ),
			authors: window.AUTHORS.map( ( names, index ) => ( {
				slug: makeSlug( names[ 0 ] ),
				name: inBoth( names ),
				job_title: inBoth( jobs[ index ] ),
				biography: inBoth( [
					'An invented person of the sample newspaper.',
					'নমুনা পত্রিকার একজন কাল্পনিক লেখক।',
				] ),
			} ) ),
			texts,
			articles,
		},
		null,
		'\t'
	) + '\n'
);

const browser = await chromium.launch();
const page = await browser.newPage();
const save = async ( name, address, width, height ) => {
	await page.setViewportSize( { width, height } );
	await page.setContent(
		`<style>body{margin:0}img{display:block;width:${ width }px;height:${ height }px}</style><img src="${ address }">`
	);
	await page.locator( 'img' ).evaluate( ( image ) => image.decode() );
	await page.screenshot( {
		path: `${ FOLDER }/${ name }.jpg`,
		type: 'jpeg',
		quality: 82,
	} );
};
for ( const name of Object.keys( pictures ) ) {
	await save( `picture-${ name }`, window.getPicture( name ), 1280, 720 );
}
for ( const index of window.AUTHORS.keys() ) {
	await save( `portrait-${ index }`, window.getPortrait( index ), 480, 480 );
}
await browser.close();
