/**
 * The clickable website: front page, section page, article and large menu.
 * Pages are addresses after "#", so Back and Forward work.
 */
( () => {
	const { ARTICLES, SECTIONS, AUTHORS, BODY, getPicture, getPortrait } =
		window;
	const site = document.getElementById( 'site' );
	const root = document.documentElement;
	const read = ( key, first ) => {
		try {
			return window.localStorage.getItem( `design-${ key }` ) ?? first;
		} catch {
			return first;
		}
	};
	const keep = ( key, value ) => {
		try {
			window.localStorage.setItem( `design-${ key }`, value );
		} catch {
			// The choice is then only valid for this page.
		}
	};
	let language = read( 'language', 'en' );
	let hasAds = 'off' !== read( 'ads', 'on' );
	let isBreakingClosed = false;
	root.dataset.colorMode = read(
		'mode',
		window.matchMedia( '(prefers-color-scheme: dark)' ).matches
			? 'dark'
			: 'light'
	);

	const WORDS = {
		name: [ 'Nodi Times', 'নদী টাইমস' ],
		date: [ 'Wednesday, 30 December 2026', 'বুধবার, ৩০ ডিসেম্বর ২০২৬' ],
		search: [ 'Search', 'খুঁজুন' ],
		menu: [ 'All sections', 'সব বিভাগ' ],
		close: [ 'Close', 'বন্ধ করুন' ],
		dark: [ 'Light or dark', 'আলো বা অন্ধকার' ],
		account: [ 'Sign in', 'সাইন ইন' ],
		topics: [ 'Topics today', 'আজকের বিষয়' ],
		breaking: [ 'Breaking', 'এইমাত্র' ],
		breakingText: [
			'Rail line in the north open again after eight hours',
			'আট ঘণ্টা পর উত্তরের রেললাইন আবার চালু',
		],
		latest: [ 'Latest', 'সর্বশেষ' ],
		live: [ 'Live', 'সরাসরি' ],
		more: [ 'All', 'সব' ],
		video: [ 'Video', 'ভিডিও' ],
		gallery: [ 'Pictures', 'ছবি' ],
		mostRead: [ 'Most read', 'সর্বাধিক পঠিত' ],
		inDepth: [ 'In depth', 'গভীরে' ],
		ad: [ 'Advertisement', 'বিজ্ঞাপন' ],
		letter: [ 'The morning in five minutes', 'পাঁচ মিনিটে সকালের খবর' ],
		letterText: [
			'Our newsletter, every day at seven.',
			'আমাদের নিউজলেটার, প্রতিদিন সকাল সাতটায়।',
		],
		email: [ 'Your email address', 'আপনার ইমেইল ঠিকানা' ],
		subscribe: [ 'Subscribe', 'সাবস্ক্রাইব' ],
		epaper: [ 'Today’s e-paper', 'আজকের ই-পেপার' ],
		epaperText: [
			'Read the printed edition, 16 pages',
			'ছাপা সংস্করণ পড়ুন, ১৬ পৃষ্ঠা',
		],
		loadMore: [ 'Load more', 'আরও দেখুন' ],
		home: [ 'Front page', 'প্রচ্ছদ' ],
		share: [ 'Share', 'শেয়ার' ],
		save: [ 'Save', 'সংরক্ষণ' ],
		saved: [ 'Saved', 'সংরক্ষিত' ],
		size: [ 'Text size', 'অক্ষরের আকার' ],
		points: [ 'Key points', 'মূল কথা' ],
		contents: [ 'In this article', 'এই লেখায়' ],
		related: [ 'Related stories', 'সম্পর্কিত খবর' ],
		next: [ 'Next story', 'পরের খবর' ],
		published: [
			'Published 08:12, updated 09:40',
			'প্রকাশ ০৮:১২, হালনাগাদ ০৯:৪০',
		],
		reading: [ '4 min read', '৪ মিনিটের পাঠ' ],
		caption: [
			'The river at the new crossing. Illustration: Nodi Times',
			'নতুন পারাপারে নদী। অলংকরণ: নদী টাইমস',
		],
		about: [ 'About us', 'আমাদের কথা' ],
		services: [ 'Services', 'সেবা' ],
		imprint: [
			'Publisher: Nodi Media Ltd. Editor: Mira Sen. 12 Harbour Road. All names and news in this preview are invented.',
			'প্রকাশক: নদী মিডিয়া লিমিটেড। সম্পাদক: মীরা সেন। ১২ হারবার রোড। এই নমুনার সব নাম ও খবর কাল্পনিক।',
		],
	};
	const t = ( key ) => WORDS[ key ][ 'bn' === language ? 1 : 0 ];
	const digits = ( value ) =>
		'bn' === language
			? String( value ).replace( /\d/g, ( d ) => '০১২৩৪৫৬৭৮৯'[ d ] )
			: String( value );
	const name = ( pair ) => pair[ 'bn' === language ? 1 : 0 ];
	const ago = ( minutes ) => {
		const [ count, unit ] =
			minutes < 60
				? [ minutes, [ 'min ago', 'মিনিট আগে' ] ]
				: [ Math.floor( minutes / 60 ), [ 'h ago', 'ঘণ্টা আগে' ] ];
		return `${ digits( count ) } ${ name( unit ) }`;
	};
	const clock = ( minutes ) => {
		const total = 10 * 60 + 54 - minutes + 24 * 60;
		return digits(
			`${ String( Math.floor( total / 60 ) % 24 ).padStart( 2, '0' ) }:${ String( total % 60 ).padStart( 2, '0' ) }`
		);
	};
	const FORMATS = {
		video: [ '▶ Video', '▶ ভিডিও' ],
		gallery: [ '12 pictures', '১২টি ছবি' ],
		analysis: [ 'Analysis', 'বিশ্লেষণ' ],
		explainer: [ 'Explained', 'সহজ করে' ],
		interview: [ 'Interview', 'সাক্ষাৎকার' ],
		review: [ 'Review', 'রিভিউ' ],
		factcheck: [ 'Fact check', 'তথ্য যাচাই' ],
		live: [ 'Live', 'সরাসরি' ],
	};
	const ICONS = {
		search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
		close: '<path d="M6 6l12 12M18 6L6 18"/>',
		mode: '<path d="M20 14.5A8 8 0 0 1 9.500 4 8 8 0 1 0 20 14.500z"/>',
		person: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-5 4-7 8-7s8 2 8 7"/>',
	};
	const icon = ( key ) =>
		`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ ICONS[ key ] }</svg>`;
	const MARK =
		'<svg viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="8" fill="#B80000"/><path d="M8 17q6-6 12 0t12 0M8 26q6-6 12 0t12 0" fill="none" stroke="#fff" stroke-width="3.600" stroke-linecap="round"/></svg>';

	const picture = ( article, isFirst ) =>
		`<div class="picture"><img src="${ getPicture( article.picture ) }" alt="" width="1280" height="720" ${ isFirst ? 'fetchpriority="high"' : 'loading="lazy"' }>${ [ 'video', 'gallery' ].includes( article.format ) ? `<span class="badge">${ name( FORMATS[ article.format ] ) }</span>` : '' }</div>`;
	const card = ( article, kind = '', options = {} ) =>
		`<article class="card ${ kind }">${ options.noPicture ? '' : picture( article, 'lead' === kind ) }
		${ FORMATS[ article.format ] && ! [ 'video', 'gallery' ].includes( article.format ) ? `<span class="meta label ${ 'live' === article.format ? 'live-dot' : '' }">${ name( FORMATS[ article.format ] ) }</span>` : '' }
		<h3><a href="#/article/${ article.id }">${ article.headline[ language ] }</a></h3>
		${ options.intro && article.intro[ language ] ? `<p class="intro">${ article.intro[ language ] }</p>` : '' }
		<span class="meta">${ options.section ? `<span class="label">${ name( SECTIONS[ article.section ] ) }</span>` : '' }<span>${ ago( article.minutes ) }</span></span></article>`;
	const blockTitle = ( label, address, extra = '' ) =>
		`<div class="block-title"><h2><a href="${ address }">${ label }</a></h2>${ extra || `<a class="more" href="${ address }">${ t( 'more' ) } <span aria-hidden="true">→</span><span class="only-for-screen-readers">${ label }</span></a>` }</div>`;
	const ad = ( width, height, more = '' ) =>
		`<aside class="ad ${ more }" aria-label="${ t( 'ad' ) }">${ t( 'ad' ) }<div style="--w:${ width }px;--h:${ height }px">${ digits( `${ width } × ${ height }` ) }</div></aside>`;
	const wideAd = () =>
		ad( 970, 250, 'phone-hides' ) + ad( 300, 250, 'phone-only' );
	const pick = ( section, count, skip = [] ) =>
		ARTICLES.filter(
			( a ) => section === a.section && ! skip.includes( a.id )
		).slice( 0, count );
	const byId = ( ...ids ) => ids.map( ( id ) => ARTICLES[ id ] );

	const header = ( current ) => `<header class="masthead">
		<div class="wide masthead-line">
			<a class="brand" href="#/">${ MARK }${ t( 'name' ) }</a>
			<span class="today">${ t( 'date' ) }</span>
			<button class="icon-button" data-do="menu" aria-label="${ t( 'search' ) }">${ icon( 'search' ) }</button>
			<button class="icon-button" data-do="mode" aria-label="${ t( 'dark' ) }">${ icon( 'mode' ) }</button>
			<button class="icon-button word">${ icon( 'person' ) }${ t( 'account' ) }</button>
			<button class="icon-button" data-do="menu" aria-expanded="false" aria-label="${ t( 'menu' ) }">${ icon( 'menu' ) }<span class="word">${ t( 'menu' ) }</span></button>
		</div>
		<nav class="wide sections" aria-label="${ t( 'menu' ) }">${ Object.entries(
			SECTIONS
		)
			.map(
				( [ key, section ] ) =>
					`<a href="#/section/${ key }" ${ key === current ? 'aria-current="page"' : '' }>${ name( section ) }</a>`
			)
			.join( '' ) }</nav>
		<div class="progress" hidden></div>
	</header>`;

	const menu =
		() => `<div class="large-menu" id="large-menu" role="dialog" aria-modal="true" aria-label="${ t( 'menu' ) }" hidden><div class="wide">
		<div class="masthead-line"><a class="brand" href="#/">${ MARK }${ t( 'name' ) }</a><button class="icon-button" data-do="menu">${ icon( 'close' ) }${ t( 'close' ) }</button></div>
		<form class="search-field"><label class="only-for-screen-readers" for="search">${ t( 'search' ) }</label><input id="search" type="search" placeholder="${ t( 'search' ) }"><button class="main-button" type="button">${ t( 'search' ) }</button></form>
		<div class="columns">${ Object.entries( SECTIONS )
			.map(
				( [ key, section ] ) =>
					`<div><h2><a href="#/section/${ key }">${ name( section ) }</a></h2><ul>${ section[ 2 ].map( ( sub ) => `<li><a href="#/section/${ key }">${ name( sub ) }</a></li>` ).join( '' ) }</ul></div>`
			)
			.join( '' ) }</div></div></div>`;

	const FOOTER = [
		[
			'about',
			[
				[ 'Team', 'আমাদের দল' ],
				[ 'Editorial rules', 'সম্পাদকীয় নীতি' ],
				[ 'Corrections', 'সংশোধনী' ],
				[ 'Contact', 'যোগাযোগ' ],
			],
		],
		[
			'services',
			[
				[ 'E-paper', 'ই-পেপার' ],
				[ 'Newsletters', 'নিউজলেটার' ],
				[ 'Advertise', 'বিজ্ঞাপন দিন' ],
				[ 'Send a news tip', 'খবর জানান' ],
			],
		],
	];
	const footer = () => `<footer class="site-footer"><div class="wide">
		<div class="footer-columns"><div><a class="brand" href="#/">${ MARK }${ t( 'name' ) }</a></div>
		<div><h2>${ t( 'menu' ) }</h2><ul class="plain-list">${ Object.entries(
			SECTIONS
		)
			.slice( 0, 5 )
			.map(
				( [ key, section ] ) =>
					`<li><a href="#/section/${ key }">${ name( section ) }</a></li>`
			)
			.join( '' ) }</ul></div>
		${ FOOTER.map( ( [ title, links ] ) => `<div><h2>${ t( title ) }</h2><ul class="plain-list">${ links.map( ( link ) => `<li><a href="#/">${ name( link ) }</a></li>` ).join( '' ) }</ul></div>` ).join( '' ) }</div>
		<p class="imprint">${ t( 'imprint' ) }</p></div></footer>`;

	const mostRead = ( count = 5 ) =>
		`<ol class="plain-list numbered">${ byId( 0, 4, 23, 8, 37, 14 )
			.slice( 0, count )
			.map(
				( a ) =>
					`<li><a href="#/article/${ a.id }">${ a.headline[ language ] }</a></li>`
			)
			.join( '' ) }</ol>`;
	const letter = () =>
		`<div class="service"><h3>${ t( 'letter' ) }</h3><p>${ t( 'letterText' ) }</p><div class="newsletter"><label class="only-for-screen-readers" for="letter-email">${ t( 'email' ) }</label><input id="letter-email" type="email" placeholder="${ t( 'email' ) }"><button class="main-button">${ t( 'subscribe' ) }</button></div></div>`;
	const leadGrid = ( key, ids ) => {
		const [ first, ...rest ] = byId( ...ids );
		return `<section class="block wide">${ blockTitle( name( SECTIONS[ key ] ), `#/section/${ key }` ) }<div class="lead-grid">${ card( first, 'lead-in-block', { intro: true } ) }${ rest.map( ( a ) => card( a ) ).join( '' ) }</div></section>`;
	};
	const column = ( key, ids ) => {
		const [ first, ...rest ] = byId( ...ids );
		return `<section>${ blockTitle( name( SECTIONS[ key ] ), `#/section/${ key }` ) }<div class="ruled">${ card( first ) }${ rest.map( ( a ) => card( a, 'text', { noPicture: true } ) ).join( '' ) }</div></section>`;
	};

	const LIVE = [
		[
			'10:50',
			'Rail line in the north is open again',
			'উত্তরের রেললাইন আবার চালু',
		],
		[
			'10:21',
			'Schools in four districts stay closed on Thursday',
			'বৃহস্পতিবারও চার জেলায় স্কুল বন্ধ',
		],
		[
			'09:58',
			'Weather service: the rain moves east by evening',
			'আবহাওয়া অফিস: সন্ধ্যায় বৃষ্টি সরবে পূর্বে',
		],
	];
	const frontPage = () => {
		const opinion = pick( 'opinion', 4 );
		const videos = byId( 14, 26, 31, 24 );
		const feature = ARTICLES[ 39 ];
		return `${ header() }
		${ isBreakingClosed ? '' : `<div class="breaking"><div class="wide"><strong>${ t( 'breaking' ) }</strong><a href="#/article/2">${ t( 'breakingText' ) }</a><button data-do="breaking" aria-label="${ t( 'close' ) }">×</button></div></div>` }
		<main id="content"><h1 class="only-for-screen-readers">${ t( 'name' ) }</h1>
		<div class="wide topics"><span>${ t( 'topics' ) }</span>${ [
			[ 'Budget 2027', 'বাজেট ২০২৭' ],
			[ 'Heavy rain', 'ভারী বৃষ্টি' ],
			[ 'New bridge', 'নতুন সেতু' ],
			[ 'Winter marathon', 'শীতের ম্যারাথন' ],
			[ 'Cricket series', 'ক্রিকেট সিরিজ' ],
		]
			.map(
				( topic ) =>
					`<a href="#/section/national">${ name( topic ) }</a>`
			)
			.join( '' ) }</div>
		<div class="wide top-grid">
			${ card( ARTICLES[ 0 ], 'lead', { intro: true, section: true } ) }
			<div class="ruled">${ byId( 1, 3, 4, 5, 6 )
				.map( ( a, i ) =>
					card( a, 'small', { section: true, intro: 0 === i } )
				)
				.join( '' ) }</div>
			<section class="latest"><h2>${ t( 'latest' ) }</h2><ul class="plain-list">${ [
				...ARTICLES,
			]
				.sort( ( a, b ) => a.minutes - b.minutes )
				.slice( 5, 13 )
				.map(
					( a ) =>
						`<li><time>${ clock( a.minutes ) }</time><a href="#/article/${ a.id }">${ a.headline[ language ] }</a></li>`
				)
				.join( '' ) }</ul></section>
		</div>
		<section class="live-strip"><div class="wide"><div><span class="label live-dot">${ t( 'live' ) }</span><h2><a href="#/article/2">${ ARTICLES[ 2 ].headline[ language ] }</a></h2></div><ul class="plain-list">${ LIVE.map( ( [ time, ...text ] ) => `<li><time class="label">${ digits( time ) }</time><br>${ name( text ) }</li>` ).join( '' ) }</ul></div></section>
		${ wideAd() }
		${ leadGrid( 'national', [ 7, 8, 9, 36, 37 ] ) }
		<div class="block wide three-columns">${ column( 'business', [ 10, 11, 12, 13 ] ) }${ column( 'sports', [ 15, 16, 17 ] ) }${ column( 'world', [ 18, 19, 20 ] ) }</div>
		<section class="dark-area block"><div class="wide">${ blockTitle( t( 'video' ), '#/section/culture', '<span class="arrows"><button data-swipe="-1" aria-label="Back">←</button><button data-swipe="1" aria-label="Next">→</button></span>' ) }<div class="swipe" tabindex="0" aria-label="${ t( 'video' ) }">${ [ ...videos, ARTICLES[ 28 ] ].map( ( a ) => card( a, '', { section: true } ) ).join( '' ) }</div></div></section>
		${ wideAd() }
		<section class="block wide">${ blockTitle( name( SECTIONS.opinion ), '#/section/opinion' ) }<div class="grid-4 portraits">${ opinion.map( ( a ) => `<article class="card"><img src="${ getPortrait( a.author ) }" alt="" width="160" height="160" loading="lazy"><div><h3><a href="#/article/${ a.id }">${ a.headline[ language ] }</a></h3><span class="meta">${ name( AUTHORS[ a.author ] ) }</span></div></article>` ).join( '' ) }</div></section>
		<section class="feature"><img src="${ getPicture( feature.picture ) }" alt="" loading="lazy"><div class="wide"><strong>${ t( 'inDepth' ) }</strong><h2><a href="#/article/39">${ feature.headline[ language ] }</a></h2><p>${ feature.intro[ language ] }</p></div></section>
		<div class="block wide three-columns">${ column( 'life', [ 21, 22, 23 ] ) }${ column( 'culture', [ 25, 27, 28 ] ) }${ column( 'science', [ 29, 30, 6 ] ) }</div>
		<div class="block wide most-read-grid"><section><div class="block-title"><h2>${ t( 'mostRead' ) }</h2></div>${ mostRead() }</section>${ letter() }<div class="service"><div class="epaper"><svg viewBox="0 0 84 112" aria-hidden="true"><path d="M8 12h68" stroke="#0f172a" stroke-width="7"/><path d="M8 26h40v30H8z" fill="#4a92ab"/><path d="M54 28h22M54 36h22M54 44h22M54 52h14M8 66h30M8 74h30M8 82h30M8 90h22M46 66h30M46 74h30M46 82h30M46 90h18" stroke="#94a3b8" stroke-width="3"/></svg><div><h3><a href="#/">${ t( 'epaper' ) }</a></h3><p>${ t( 'epaperText' ) }</p></div></div></div></div>
		</main>${ footer() }`;
	};

	const sectionPage = ( key ) => {
		const section = SECTIONS[ key ];
		const stories = pick( key, 12 );
		const [ first, ...rest ] = stories;
		return `${ header( key ) }<main id="content">
		<div class="wide section-head"><h1>${ name( section ) }</h1><nav aria-label="${ name( section ) }">${ section[ 2 ].map( ( sub ) => `<a href="#/section/${ key }">${ name( sub ) }</a>` ).join( '' ) }</nav></div>
		<div class="wide block"><div class="lead-grid">${ card( first, 'lead-in-block', { intro: true } ) }${ rest
			.slice( 0, 4 )
			.map( ( a ) => card( a ) )
			.join( '' ) }</div></div>
		${ wideAd() }
		<div class="wide with-side"><div><h2 class="only-for-screen-readers">${ t( 'latest' ) }</h2><div class="ruled">${ [
			...rest.slice( 4 ),
			...ARTICLES.filter( ( a ) => key !== a.section ).slice( 5, 9 ),
		]
			.slice( 0, 7 )
			.map(
				( a ) =>
					`<article class="card list-story">${ picture( a ) }<div><h3><a href="#/article/${ a.id }">${ a.headline[ language ] }</a></h3><p class="intro">${ a.intro[ language ] }</p><span class="meta">${ ago( a.minutes ) }</span></div></article>`
			)
			.join(
				''
			) }</div><button class="load-more">${ t( 'loadMore' ) }</button></div>
		<aside><div class="block-title"><h2>${ t( 'mostRead' ) }</h2></div>${ mostRead() }${ ad( 300, 600, 'phone-hides' ) }</aside></div>
		</main>${ footer() }`;
	};

	const POINTS = [
		[
			'The bridge connects eleven villages all year round',
			'সারা বছর এগারোটি গ্রামকে যুক্ত রাখবে সেতুটি',
		],
		[
			'The way to the market takes 20 minutes instead of three hours',
			'তিন ঘণ্টার বাজারের পথ এখন ২০ মিনিটের',
		],
		[
			'28 of 31 ferrymen found new work',
			'৩১ মাঝির ২৮ জন পেয়েছেন নতুন কাজ',
		],
	];
	const articlePage = ( id ) => {
		const article = ARTICLES[ id ] ?? ARTICLES[ 0 ];
		const section = SECTIONS[ article.section ];
		const body = BODY[ language ];
		const heads = body.filter( ( [ kind ] ) => 'h2' === kind );
		let paragraphs = 0;
		const text = body
			.map( ( [ kind, words, source ] ) => {
				if ( 'h2' === kind ) {
					return `<h2 id="part-${ heads.findIndex( ( h ) => h[ 1 ] === words ) }">${ words }</h2>`;
				}
				if ( 'quote' === kind ) {
					return `<blockquote>${ words }<footer>${ source }</footer></blockquote>`;
				}
				paragraphs++;
				return `<p>${ words }</p>${ 3 === paragraphs ? ad( 300, 250 ) : '' }`;
			} )
			.join( '' );
		const related = pick( article.section, 4, [ article.id ] );
		return `${ header( article.section ) }<main id="content"><article>
		<div class="wide article-grid"><header class="article-head"><nav class="crumbs" aria-label="Breadcrumbs"><a href="#/">${ t( 'home' ) }</a> › <a href="#/section/${ article.section }">${ name( section ) }</a></nav>
		${ FORMATS[ article.format ] ? `<span class="label">${ name( FORMATS[ article.format ] ) }</span>` : '' }
		<h1>${ article.headline[ language ] }</h1><p class="intro">${ article.intro[ language ] || ARTICLES[ 0 ].intro[ language ] }</p>
		<div class="byline"><img src="${ getPortrait( article.author ) }" alt="" width="48" height="48"><div><strong>${ name( AUTHORS[ article.author ] ) }</strong>${ t( 'published' ) } · ${ t( 'reading' ) }</div><div class="tools"><button>${ t( 'share' ) }</button><button data-do="save" aria-pressed="false">${ t( 'save' ) }</button><button data-do="size" aria-label="${ t( 'size' ) }">Aa</button></div></div></header>
		<figure class="article-picture">${ picture( article, true ) }<figcaption>${ t( 'caption' ) }</figcaption></figure>
		<nav class="contents sticky phone-hides" aria-label="${ t( 'contents' ) }"><h2>${ t( 'contents' ) }</h2>${ heads.map( ( h, i ) => `<a href="#part-${ i }" data-part="${ i }">${ h[ 1 ] }</a>` ).join( '' ) }</nav>
		<div class="text"><div class="key-points"><h2>${ t( 'points' ) }</h2><ul>${ POINTS.map( ( p ) => `<li>${ name( p ) }</li>` ).join( '' ) }</ul></div>${ text }<div class="topics-end">${ [
			[ 'New bridge', 'নতুন সেতু' ],
			[ 'Villages', 'গ্রাম' ],
			[ 'Transport', 'যোগাযোগ' ],
		]
			.map(
				( topic ) =>
					`<a href="#/section/national">${ name( topic ) }</a>`
			)
			.join( '' ) }</div></div>
		<aside>${ ad( 300, 600, 'phone-hides' ) }<section class="sticky"><div class="block-title"><h2>${ t( 'mostRead' ) }</h2></div>${ mostRead() }</section></aside></div></article>
		<section class="block wide"><div class="block-title"><h2>${ t( 'related' ) }</h2></div><div class="grid-4">${ related.map( ( a ) => card( a ) ).join( '' ) }</div></section>
		${ wideAd() }
		<div class="block wide most-read-grid"><section><div class="block-title"><h2>${ t( 'mostRead' ) }</h2></div>${ mostRead() }</section>${ letter() }<section>${ `<div class="block-title"><h2>${ t( 'next' ) }</h2></div>` }${ card( related[ 0 ] ?? ARTICLES[ 1 ] ) }</section></div>
		</main>${ footer() }`;
	};

	const draw = () => {
		const [ , page, value ] = window.location.hash.split( '/' );
		root.lang = language;
		document.body.classList.toggle( 'no-ads', ! hasAds );
		document.getElementById( 'switch-language' ).textContent =
			'bn' === language ? 'English' : 'বাংলা';
		document.getElementById( 'switch-ads' ).textContent = hasAds
			? 'Hide ads'
			: 'Show ads';
		if ( 'section' === page && SECTIONS[ value ] ) {
			site.innerHTML = sectionPage( value ) + menu();
		} else if ( 'article' === page ) {
			site.innerHTML = articlePage( Number( value ) ) + menu();
		} else {
			site.innerHTML = frontPage() + menu();
		}
		site.querySelector( '.progress' ).hidden = 'article' !== page;
	};
	const toggleMenu = ( isOpen ) => {
		const dialog = document.getElementById( 'large-menu' );
		dialog.hidden = ! isOpen;
		document.body.style.overflow = isOpen ? 'hidden' : '';
		( isOpen
			? dialog.querySelector( 'button' )
			: site.querySelector( '[aria-expanded]' )
		).focus();
	};

	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( 'button, [data-part]' );
		if ( ! button ) {
			return;
		}
		const action = button.dataset.do;
		if ( button.dataset.part ) {
			event.preventDefault();
			document
				.getElementById( `part-${ button.dataset.part }` )
				.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		} else if ( 'language' === button.dataset.switch ) {
			language = 'bn' === language ? 'en' : 'bn';
			keep( 'language', language );
			draw();
		} else if ( 'ads' === button.dataset.switch ) {
			hasAds = ! hasAds;
			keep( 'ads', hasAds ? 'on' : 'off' );
			draw();
		} else if ( button.dataset.swipe ) {
			const row = button.closest( 'section' ).querySelector( '.swipe' );
			row.scrollBy( {
				left: button.dataset.swipe * 330,
				behavior: 'smooth',
			} );
		} else if ( 'menu' === action ) {
			toggleMenu( document.getElementById( 'large-menu' ).hidden );
		} else if ( 'mode' === action ) {
			root.dataset.colorMode =
				'dark' === root.dataset.colorMode ? 'light' : 'dark';
			keep( 'mode', root.dataset.colorMode );
		} else if ( 'breaking' === action ) {
			isBreakingClosed = true;
			button.closest( '.breaking' ).remove();
		} else if ( 'save' === action ) {
			const isSaved = 'true' !== button.ariaPressed;
			button.ariaPressed = String( isSaved );
			button.textContent = t( isSaved ? 'saved' : 'save' );
		} else if ( 'size' === action ) {
			const sizes = [ '1', '1.12', '1.25' ];
			const now = root.style.getPropertyValue( '--text-size' ) || '1';
			root.style.setProperty(
				'--text-size',
				sizes[ ( sizes.indexOf( now ) + 1 ) % 3 ]
			);
		}
	} );
	document.addEventListener( 'keydown', ( event ) => {
		if (
			'Escape' === event.key &&
			! document.getElementById( 'large-menu' ).hidden
		) {
			toggleMenu( false );
		}
	} );
	window.addEventListener(
		'scroll',
		() => {
			const line = site.querySelector( '.progress' );
			const text = site.querySelector( '.text' );
			if ( line && text ) {
				const place = text.getBoundingClientRect();
				line.style.width = `${ Math.min( 100, Math.max( 0, ( ( window.innerHeight - place.top ) / place.height ) * 100 ) ) }%`;
			}
		},
		{ passive: true }
	);
	window.addEventListener( 'hashchange', () => {
		document.body.style.overflow = '';
		draw();
		window.scrollTo( 0, 0 );
	} );
	draw();
} )();
