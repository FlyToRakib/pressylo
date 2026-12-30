/**
 * Texts of the comparison: all Bangla headlines of the design, words with
 * difficult joined letters, and a few Arabic and Latin lines.
 */
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const window = {};
runInNewContext( readFileSync( 'design/sample-articles.js', 'utf8' ), {
	window,
} );
const words = [
	'ক্ষুদ্র রাষ্ট্র স্বাস্থ্য উজ্জ্বল সান্ত্বনা',
	'জ্ঞান বিজ্ঞান অঙ্ক সঙ্গে গঞ্জ বাচ্চা',
	'কর্তৃপক্ষ নির্বাচন ধর্ম অর্থনৈতিক সর্বোচ্চ',
	'মৃত্যু কৃষি হৃদয় শ্রদ্ধা গ্রাম প্রধান',
	'রুপা রূপ শুভ গুরু হুমকি দ্রুত ভ্রু',
	'কৌশল নৌকা চৌধুরী পৌঁছানো ছোঁয়া',
	'লক্ষ্মী তীক্ষ্ণ দৃষ্টি বিশ্ববিদ্যালয় ঐক্য ঔষধ',
	'ষ্ণ হ্ন হ্ম হ্ব ত্ত ত্থ দ্ধ দ্ভ ন্ধ ন্থ ম্ভ ব্ধ',
	'স্ক্রিন স্প্রিং ট্র্যাক র‍্যাব ক্র্যাশ ব্যাংক',
	'উৎসব সৎ দুঃখ চাঁদ বাংলাদেশ ড় ঢ় য়',
	'০১২৩৪৫৬৭৮৯ ৳৫০০ লাখ ৪৫%',
];
const has = ( text ) => ! /[A-Za-z]/.test( text );
const items = [
	...window.ARTICLES.map( ( { headline } ) => headline.bn ).filter( has ),
	...words,
].flatMap( ( text, n ) => [
	{ font: `NotoSansBengali-${ n % 2 ? 'Bold' : 'Regular' }.ttf`, text },
] );
items.push(
	{
		font: 'NotoNaskhArabic-Bold.ttf',
		text: 'افتتاح الجسر الجديد بعد ثلاثين عاما',
	},
	{ font: 'NotoNaskhArabic-Regular.ttf', text: 'السلام عليكم ورحمة الله' },
	{
		font: 'NotoSans-Bold.ttf',
		text: 'Ångström, Čeština, Größe, Việt Nam: AV To',
	}
);
process.stdout.write( JSON.stringify( items ) );
