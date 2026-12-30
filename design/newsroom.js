/**
 * The clickable Newsroom. Every screen has its own address after "#".
 * Nothing is saved: a reload brings back the beginning.
 */
( () => {
	const { ARTICLES, SECTIONS, AUTHORS, BODY, getPicture, getPortrait } =
		window;
	const root = document.documentElement;
	const main = document.getElementById( 'content' );
	const dialog = document.getElementById( 'dialog' );
	const message = document.getElementById( 'message' );
	const escape = ( text ) =>
		text.replace( /[&<>"]/g, ( sign ) => `&#${ sign.charCodeAt( 0 ) };` );
	try {
		root.dataset.colorMode =
			window.localStorage.getItem( 'design-mode' ) ?? 'light';
	} catch {
		// Without storage the page starts light.
	}

	const PATHS = {
		home: 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
		inbox: 'M4 5h16v14H4zM4 14h5l1 2h4l1-2h5',
		calendar: 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
		chart: 'M5 20V11M12 20V4M19 20v-6',
		text: 'M5 4h14v16H5zM9 9h6M9 13h6M9 17h3',
		live: 'M12 10a2 2 0 100 4 2 2 0 000-4M7 7a7 7 0 000 10M17 7a7 7 0 010 10',
		page: 'M4 4h16v16H4zM4 9h16M10 9v11',
		bolt: 'M13 3L5 14h6l-1 7 8-11h-6z',
		image: 'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4',
		people: 'M9 11a3 3 0 100-6 3 3 0 000 6M3 20c0-4 3-6 6-6s6 2 6 6M16 5a3 3 0 010 6M18 14c2 1 3 3 3 6',
		ad: 'M4 10v4l11 5V5zM15 9a3 3 0 010 6M7 15v4h3',
		flow: 'M4 5h6v5H4zM14 14h6v5h-6zM7 10v6h7',
		brand: 'M12 3a9 9 0 100 18c2 0 2-2 1-3s0-3 2-3h2a4 4 0 004-4c0-5-4-8-9-8M8 10h.01M12 7h.01M16 10h.01',
		gear: 'M12 9a3 3 0 100 6 3 3 0 000-6M12 3v3M12 18v3M3 12h3M18 12h3M6 6l2 2M16 16l2 2M18 6l-2 2M8 16l-2 2',
		search: 'M11 4a7 7 0 100 14 7 7 0 000-14M20 20l-4-4',
		plus: 'M12 5v14M5 12h14',
		menu: 'M4 7h16M4 12h16M4 17h16',
		mode: 'M20 14.500A8 8 0 019.500 4 8 8 0 1020 14.500z',
		check: 'M5 12l5 5 9-10',
		open: 'M12 7v6M12 17h.01M12 3a9 9 0 100 18 9 9 0 000-18',
		up: 'M12 19V5M6 11l6-6 6 6',
		down: 'M12 5v14M6 13l6 6 6-6',
		swap: 'M4 8h14l-4-4M20 16H6l4 4',
		help: 'M9 9a3 3 0 116 0c0 2-3 2-3 4M12 17h.01M12 3a9 9 0 100 18 9 9 0 000-18',
	};
	const icon = ( key ) =>
		`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${ PATHS[ key ] }"/></svg>`;
	const mark = ( color = '#B80000' ) =>
		`<svg viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="8" fill="${ color }"/><path d="M8 17q6-6 12 0t12 0M8 26q6-6 12 0t12 0" fill="none" stroke="#fff" stroke-width="3.600" stroke-linecap="round"/></svg>`;

	const MENU = [
		[
			'Overview',
			[
				[ 'home', 'Home', 'home' ],
				[ 'inbox', 'Inbox', 'inbox' ],
				[ 'calendar', 'Calendar', 'calendar' ],
				[ 'analytics', 'Analytics', 'chart' ],
			],
		],
		[
			'Editorial',
			[
				[ 'articles', 'Articles', 'text' ],
				[ 'live', 'Live blogs', 'live' ],
				[ 'assignments', 'Assignments', 'people' ],
				[ 'corrections', 'Corrections', 'check' ],
			],
		],
		[
			'Site',
			[
				[ 'front-page', 'Front page', 'page' ],
				[ 'breaking-news', 'Breaking news', 'bolt' ],
				[ 'sections', 'Sections', 'menu' ],
				[ 'e-paper', 'E-paper', 'text' ],
			],
		],
		[
			'Library',
			[
				[ 'media', 'Media', 'image' ],
				[ 'authors', 'Authors', 'people' ],
			],
		],
		[
			'Audience',
			[
				[ 'readers', 'Readers', 'people' ],
				[ 'comments', 'Comments', 'inbox' ],
				[ 'newsletters', 'Newsletters', 'text' ],
				[ 'photocards', 'Photocards', 'image' ],
			],
		],
		[
			'Advertising',
			[
				[ 'campaigns', 'Campaigns', 'ad' ],
				[ 'ad-slots', 'Ad slots', 'calendar' ],
				[ 'invoices', 'Invoices', 'text' ],
			],
		],
		[
			'Automation',
			[
				[ 'automations', 'Automations', 'flow' ],
				[ 'ai', 'AI', 'bolt' ],
				[ 'api', 'API and webhooks', 'swap' ],
				[ 'mcp', 'MCP', 'flow' ],
			],
		],
		[
			'Administration',
			[
				[ 'brand', 'Brand', 'brand' ],
				[ 'people', 'People and roles', 'people' ],
				[ 'settings', 'Settings', 'gear' ],
				[ 'health', 'Health', 'check' ],
			],
		],
	];

	const state = {
		waiting: [
			{ id: 36, who: 2, note: 'Ready to publish', due: 'Due 11:30' },
			{ id: 13, who: 1, note: 'Picture added', due: 'Due 12:00' },
			{
				id: 38,
				who: 3,
				note: 'Please check the headline',
				due: 'Due 14:00',
			},
		],
		view: 'All',
		stage: 1,
		zones: [
			[ 'Lead story', [ 0 ] ],
			[ 'Top stories', [ 1, 3, 4, 5 ] ],
			[ 'In depth', [ 39 ] ],
		],
		isPhone: false,
		live: [
			[ '10:50', 'Rail line in the north is open again' ],
			[ '10:21', 'Schools in four districts stay closed on Thursday' ],
			[ '09:58', 'Weather service: the rain moves east by evening' ],
		],
		campaigns: [
			[
				'Winter tea',
				'Harbour Tea',
				'Banner',
				'Running',
				'good',
				'48,210',
				'1 to 31 Dec',
			],
			[
				'New savings account',
				'River Bank',
				'Banner',
				'Running',
				'good',
				'31,874',
				'15 Dec to 15 Jan',
			],
			[
				'Book fair',
				'City Books',
				'Video',
				'Waiting for approval',
				'wait',
				'0',
				'4 to 12 Jan',
			],
			[
				'Autumn shoes',
				'Step',
				'Newsletter',
				'Ended',
				'',
				'9,420',
				'1 to 30 Nov',
			],
		],
		automations: [
			[
				'Share published news',
				'Article is published',
				'Section is not Opinion',
				'Post to social pages',
				true,
			],
			[
				'Remind about late articles',
				'Article is late',
				'Priority is high',
				'Notify the desk',
				true,
			],
			[
				'Send to partner',
				'Article is published',
				'Topic is Climate',
				'Send a webhook',
				false,
			],
		],
		brand: { color: 'Classic red', light: '#B80000', dark: '#FF8A80' },
		breaking: 'Rail line in the north open again after eight hours',
	};
	const title = ( id ) => ARTICLES[ id ].headline.en;
	const link = ( id ) => `<a href="#/article/${ id }">${ title( id ) }</a>`;
	const tag = ( text, kind = '' ) =>
		`<span class="tag ${ kind }">${ text }</span>`;
	const head = ( name, text, actions = '' ) =>
		`<div class="page-head"><div><h1>${ name }</h1>${ text ? `<p class="muted">${ text }</p>` : '' }</div><div class="actions">${ actions }</div></div>`;
	const field = ( id, label, more = '', hint = '' ) =>
		`<div><label for="${ id }">${ label }</label><input class="field" id="${ id }" ${ more }>${ hint ? `<p class="hint">${ hint }</p>` : '' }</div>`;
	const choice = ( id, label, options ) =>
		`<div><label for="${ id }">${ label }</label><select class="field" id="${ id }">${ options.map( ( option ) => `<option>${ option }</option>` ).join( '' ) }</select></div>`;

	const inboxRows = () =>
		state.waiting.length
			? `<ul class="rows">${ state.waiting.map( ( item, index ) => `<li><img class="thumb" src="${ getPicture( ARTICLES[ item.id ].picture ) }" alt=""><div class="grow">${ link( item.id ) }<p class="muted">${ AUTHORS[ item.who ][ 0 ] } · ${ item.note } · ${ item.due }</p></div><div class="actions"><button class="button small" data-do="return" data-value="${ index }">Return</button><button class="button small main" data-do="approve" data-value="${ index }">Approve</button></div></li>` ).join( '' ) }</ul>`
			: '<p class="muted">Nothing is waiting for you.</p>';

	const VIEWS = [
		[ 0, 1840 ],
		[ 2, 1322 ],
		[ 4, 905 ],
		[ 8, 611 ],
		[ 3, 420 ],
	];
	const screens = {
		home: () =>
			head( 'Good morning, Mira', 'Wednesday, 30 December 2026' ) +
			`<div class="figures">${ [
				[ 'inbox', state.waiting.length, 'wait for your approval' ],
				[ 'articles', 18, 'published today' ],
				[ 'calendar', 2, 'late stories' ],
				[ 'analytics', '6,240', 'views, last 30 minutes' ],
			]
				.map(
					( [ to, value, text ] ) =>
						`<a href="#/${ to }"><strong>${ value }</strong><span class="muted">${ text }</span></a>`
				)
				.join( '' ) }</div>
			<div class="wide-and-narrow"><div class="stack"><section class="panel"><div class="panel-head"><h2>Waiting for you</h2><a href="#/inbox">Open Inbox</a></div>${ inboxRows() }</section>
			<section class="panel"><h2>Plan for today</h2><ul class="rows">${ [
				[ '12:00', 9, 'Scheduled', 'info' ],
				[ '13:30', 16, 'In writing', '' ],
				[ '15:00', 27, 'Late', 'wait' ],
				[ '18:00', 25, 'Scheduled', 'info' ],
			]
				.map(
					( [ time, id, text, kind ] ) =>
						`<li><strong>${ time }</strong><div class="grow">${ link( id ) }</div>${ tag( text, kind ) }</li>`
				)
				.join( '' ) }</ul></section></div>
			<div class="stack"><section class="panel"><h2>Most read, last 30 minutes</h2><table class="views"><caption class="only-for-screen-readers">Views per article</caption><tbody>${ VIEWS.map( ( [ id, count ] ) => `<tr title="${ count.toLocaleString( 'en' ) } views"><td>${ title( id ) }<span class="bar" style="width:${ ( count / 1840 ) * 100 }%"></span></td><td class="number">${ count.toLocaleString( 'en' ) }</td></tr>` ).join( '' ) }</tbody></table></section>
			<section class="panel"><h2>Site</h2><ul class="check"><li>${ icon( 'check' ) }Website and search are working</li><li>${ icon( 'check' ) }Last backup today at 03:10</li><li class="open">${ icon( 'open' ) }One campaign waits for approval</li></ul></section></div></div>`,
		inbox: () =>
			head( 'Inbox', 'Everything that waits for you' ) +
			`<section class="panel">${ inboxRows() }</section>`,
		articles: () => {
			const kinds = [
				[ 'Published', 'good' ],
				[ 'Needs edit', 'wait' ],
				[ 'Scheduled', 'info' ],
				[ 'Draft', '' ],
			];
			const list = ARTICLES.slice( 0, 20 )
				.map( ( article ) => ( {
					article,
					kind: kinds[ [ 0, 0, 1, 0, 2, 0, 3 ][ article.id % 7 ] ],
				} ) )
				.filter(
					( { article, kind } ) =>
						'All' === state.view ||
						( 'Mine' === state.view
							? 3 === article.author
							: kind[ 0 ] === state.view )
				);
			return (
				head(
					'Articles',
					'',
					'<a class="button main" href="#/article/new">New article</a>'
				) +
				`<div class="choices" role="group" aria-label="Saved views">${ [ 'All', 'Mine', 'Needs edit', 'Scheduled', 'Draft', 'Published' ].map( ( name ) => `<button class="button small" data-do="view" data-value="${ name }" aria-pressed="${ name === state.view }">${ name }</button>` ).join( '' ) }</div>
				<section class="panel"><table class="as-cards"><thead><tr><th>Headline</th><th>Section</th><th>Author</th><th>Stage</th><th>Changed</th></tr></thead><tbody>${ list.map( ( { article, kind } ) => `<tr><td>${ link( article.id ) }</td><td>${ SECTIONS[ article.section ][ 0 ] }</td><td>${ AUTHORS[ article.author ][ 0 ] }</td><td>${ tag( ...kind ) }</td><td class="muted">${ article.minutes < 60 ? `${ article.minutes } min` : `${ Math.floor( article.minutes / 60 ) } h` } ago</td></tr>` ).join( '' ) }</tbody></table></section>`
			);
		},
		article: ( id ) => {
			const article = ARTICLES[ Number( id ) ];
			const stages = [ 'Writing', 'Desk', 'Approval', 'Online' ];
			const next = [
				'Send to desk',
				'Send for approval',
				'Publish',
				'Update article',
			];
			if ( ! article && null === state.newStage ) {
				state.newStage = 0;
			}
			const stage = article ? state.stage : ( state.newStage ?? 0 );
			return `<div class="page-head editor-head"><div><p class="muted"><a href="#/articles">Articles</a> · <span id="saving">${ article ? 'Saved 10:52' : 'New, not saved yet' }</span></p><h1>${ article ? 'Edit article' : 'New article' }</h1></div><div class="actions"><a class="button" href="website.html#/article/${ article?.id ?? 0 }">Preview</a><button class="button main" data-do="next-stage" data-value="${ article ? 'old' : 'new' }">${ next[ stage ] }</button></div></div>
			<div class="editor"><div class="stack"><div class="writing-tools" role="toolbar" aria-label="Writing tools">${ [
				[ 'bold', '<b>B</b>', 'Bold' ],
				[ 'italic', '<i>I</i>', 'Italic' ],
				[ 'h2', 'Heading', '' ],
				[ 'quote', 'Quote', '' ],
				[ 'list', 'List', '' ],
			]
				.map(
					( [ key, text, label ] ) =>
						`<button class="button plain" data-do="write" data-value="${ key }" ${ label ? `aria-label="${ label }"` : '' }>${ text }</button>`
				)
				.join(
					''
				) }<button class="button plain" data-do="explain" data-value="Picture, video, table, map, ad and all other blocks open here.">${ icon( 'plus' ) }Block</button></div>
			<div class="paper"><textarea class="headline" rows="1" aria-label="Headline" placeholder="Headline">${ article?.headline.en ?? '' }</textarea><textarea class="intro" rows="1" aria-label="Introduction" placeholder="Introduction, one or two sentences">${ article?.intro.en ?? '' }</textarea><div contenteditable="true" role="textbox" aria-multiline="true" aria-label="Text">${ article ? BODY.en.map( ( [ kind, text ] ) => ( 'h2' === kind ? `<h2>${ text }</h2>` : `<p>${ text }</p>` ) ).join( '' ) : '<p><br></p>' }</div></div></div>
			<aside class="stack" aria-label="Details"><section class="panel"><ol class="stages">${ stages.map( ( name, index ) => `<li class="${ index <= stage ? 'is-done' : '' }" ${ index === stage ? 'aria-current="step"' : '' }>${ name }</li>` ).join( '' ) }</ol>${ choice( 'publish-when', 'Publish', [ 'As soon as approved', 'Today, 12:00', 'Choose date and time' ] ) }</section>
			<details class="part" open><summary>Section and picture</summary><div>${ choice(
				'section',
				'Main section',
				[
					...new Set( [
						SECTIONS[ article?.section ?? 'national' ],
						...Object.values( SECTIONS ),
					] ),
				].map( ( s ) => s[ 0 ] )
			) }${ field( 'topics', 'Topics', 'value="New bridge, Villages"' ) }<img src="${ getPicture( article?.picture ?? 'city' ) }" alt="Chosen picture" style="border-radius:8px"><button class="button" data-do="explain" data-value="The media library opens here, with search, upload and crop.">Change picture</button></div></details>
			<details class="part"><summary>Search and sharing</summary><div><div class="search-view"><span class="muted">nodi-times.example › national</span><strong>${ article?.headline.en ?? 'Your headline' }</strong><span class="muted">${ article?.intro.en || 'Your introduction' }</span></div><p class="hint">Title, description, sharing picture and structured data are made automatically. Change them only if you want to.</p></div></details>
			<details class="part"><summary>AI</summary><div><p class="hint">A person always decides. AI never publishes.</p><button class="button" data-do="headlines">Suggest headlines</button><button class="button" data-do="explain" data-value="Mistakes appear beside the text, each with Accept and Dismiss.">Check language</button><button class="button" data-do="explain" data-value="A Bangla draft opens beside the English text.">Translate to Bangla</button><ul id="headlines" class="rows"></ul></div></details>
			<details class="part"><summary>Before publishing</summary><div><ul class="check"><li>${ icon( 'check' ) }Headline has a good length</li><li>${ icon( 'check' ) }Picture has a description and credit</li><li class="${ article ? '' : 'open' }">${ icon( article ? 'check' : 'open' ) }Main section is chosen</li></ul></div></details>
			<details class="part"><summary>History</summary><div><ul class="rows"><li><div class="grow">Text changed<p class="muted">Mira Sen, 10:52</p></div><button class="button small" data-do="explain" data-value="Both versions are shown side by side, with Restore.">Compare</button></li><li><div class="grow">Created<p class="muted">Nadia Karim, 08:12</p></div></li></ul></div></details></aside></div>`;
		},
		'front-page': () => {
			const [ lead, top ] = [
				state.zones[ 0 ][ 1 ],
				state.zones[ 1 ][ 1 ],
			];
			return (
				head(
					'Front page',
					'Drag stories, or use the buttons',
					`<button class="button" data-do="undo" ${ state.before ? '' : 'disabled' }>Undo</button><button class="button main" data-do="publish-front">Publish changes</button>`
				) +
				`<div class="wide-and-narrow"><div>${ state.zones
					.map(
						( [ name, ids ], zone ) =>
							`<section class="panel zone"><h2>${ name }</h2><ul class="rows">${ ids
								.map(
									( id, place ) =>
										`<li draggable="true" data-zone="${ zone }" data-place="${ place }"><img class="thumb" src="${ getPicture( ARTICLES[ id ].picture ) }" alt="" draggable="false"><div class="grow"><strong>${ title( id ) }</strong><p class="muted">${ SECTIONS[ ARTICLES[ id ].section ][ 0 ] }</p></div><div class="move">${ [
											[ 'up', 'Move up' ],
											[ 'down', 'Move down' ],
											[ 'swap', 'Replace' ],
										]
											.map(
												( [ key, text ] ) =>
													`<button class="button plain" data-do="${ key }" data-value="${ zone },${ place }" aria-label="${ text }: ${ title( id ) }" title="${ text }">${ icon( key ) }</button>`
											)
											.join( '' ) }</div></li>`
								)
								.join( '' ) }</ul></section>`
					)
					.join( '' ) }</div>
				<section class="panel"><div class="panel-head"><h2>Preview</h2><div class="actions"><button class="button small" data-do="device" data-value="" aria-pressed="${ ! state.isPhone }">Computer</button><button class="button small" data-do="device" data-value="1" aria-pressed="${ state.isPhone }">Phone</button></div></div><div class="small-page ${ state.isPhone ? 'is-phone' : '' }"><div class="first"><img src="${ getPicture( ARTICLES[ lead[ 0 ] ].picture ) }" alt="">${ title( lead[ 0 ] ) }</div><div>${ top.map( ( id ) => `<div><img src="${ getPicture( ARTICLES[ id ].picture ) }" alt="">${ title( id ) }</div>` ).join( '' ) }</div></div></section></div>`
			);
		},
		live: () =>
			head(
				'Heavy rain in four districts',
				'Live blog, 2,314 people reading',
				'<button class="button" data-do="explain" data-value="The live blog ends and becomes a normal article.">End live blog</button>'
			) +
			`<div class="stack" style="max-width:820px"><form class="panel" data-form="live"><label for="entry">New entry</label><textarea class="field" id="entry" rows="3" required></textarea><p class="hint">Enter publishes, Shift and Enter makes a new line.</p><div class="actions" style="margin-top:12px"><button class="button main">Publish entry</button><button type="button" class="button" data-do="explain" data-value="The media library opens here.">Add picture</button></div></form>
			<section class="panel"><h2>Published</h2><ul class="rows">${ state.live.map( ( [ time, text ], index ) => `<li><strong>${ time }</strong><div class="grow">${ escape( text ) }</div>${ 0 === index && state.isNewLive ? tag( 'New', 'good' ) : '' }<button class="button small" data-do="explain" data-value="The entry stays at the top until you release it.">Pin</button></li>` ).join( '' ) }</ul></section></div>`,
		'breaking-news': () =>
			head(
				'Breaking news',
				'',
				'<button class="button main" data-do="breaking">New breaking news</button>'
			) +
			`<section class="panel"><ul class="rows"><li><div class="grow"><strong>${ escape( state.breaking ) }</strong><p class="muted">On the website, ends automatically after two hours</p></div>${ tag( 'Online', 'good' ) }<button class="button small" data-do="explain" data-value="The red bar disappears from the website.">End now</button></li></ul></section>`,
		campaigns: () =>
			head(
				'Campaigns',
				'',
				'<a class="button" href="#/ad-slots">Free days</a><button class="button main" data-do="campaign">New campaign</button>'
			) +
			`<section class="panel"><table class="as-cards"><thead><tr><th>Campaign</th><th>Advertiser</th><th>Type</th><th>Status</th><th class="number">Shown</th><th>Time</th></tr></thead><tbody>${ state.campaigns.map( ( [ name, who, type, status, kind, count, time ] ) => `<tr><td><strong>${ escape( name ) }</strong></td><td>${ escape( who ) }</td><td>${ type }</td><td>${ tag( status, kind ) }</td><td class="number" data-label="Shown">${ count }</td><td class="muted">${ time }</td></tr>` ).join( '' ) }</tbody></table></section>`,
		'ad-slots': () =>
			head(
				'Ad slots',
				'What is sold and what is free',
				'<button class="button main" data-do="campaign">New campaign</button>'
			) +
			`<section class="panel"><div class="choices">${ tag( 'Free', 'good' ) }${ tag( 'Sold', 'info' ) }${ tag( '2× sold twice', 'wait' ) }</div><div class="grid-scroll" tabindex="0" aria-label="Ad slots per day"><table class="days"><thead><tr><th>January</th>${ Array.from( { length: 14 }, ( _, day ) => `<th>${ day + 1 }</th>` ).join( '' ) }</tr></thead><tbody>${ [
				'Front page, top',
				'Front page, middle',
				'Article, in text',
				'Article, side',
				'Section, top',
			]
				.map(
					( name, row ) =>
						`<tr><th>${ name }</th>${ Array.from(
							{ length: 14 },
							( _, day ) => {
								const n =
									( row * 5 +
										Math.floor(
											day / ( 2 + ( row % 3 ) )
										) *
											3 ) %
									7;
								let kind = n < 3 ? 'sold' : '';
								if ( 2 === row && 6 === day ) {
									kind = 'over';
								}
								const words = { over: '2×', sold: 'Sold' };
								return `<td><span class="day ${ kind }">${ words[ kind ] ?? 'Free' }</span></td>`;
							}
						).join( '' ) }</tr>`
				)
				.join( '' ) }</tbody></table></div></section>`,
		automations: () =>
			head(
				'Automations',
				'When something happens, the system does the work',
				'<button class="button main" data-do="automation">New automation</button>'
			) +
			`<section class="panel"><ul class="rows">${ state.automations.map( ( [ name, when, only, action, isOn ], index ) => `<li><div class="grow"><strong>${ escape( name ) }</strong><p class="muted">When: ${ when } · Only if: ${ only } · Do: ${ action }</p></div>${ isOn ? tag( 'On', 'good' ) : tag( 'Off' ) }<button class="button small" data-do="switch" data-value="${ index }">${ isOn ? 'Turn off' : 'Turn on' }</button></li>` ).join( '' ) }</ul></section>`,
		brand: () =>
			head(
				'Brand',
				'Set once, used on the website, in emails, photocards and the Newsroom',
				'<button class="button main" data-do="saved">Save</button>'
			) +
			`<div class="two"><section class="panel form">${ field( 'brand-name', 'Name of the publication', 'value="Nodi Times"' ) }<div><span class="label">Logo and icon</span><div class="actions">${ [ 'Logo for light', 'Logo for dark', 'Site icon', 'Watermark' ].map( ( name ) => `<button class="button" data-do="explain" data-value="${ name }: the media library opens here, with a preview of every place where it is used.">${ name }</button>` ).join( '' ) }</div></div><div><span class="label">Color</span><div class="swatches">${ [
				[ 'Classic red', '#B80000', '#FF8A80' ],
				[ 'Ocean blue', '#0B4F9E', '#8AB8F5' ],
				[ 'Forest green', '#14603A', '#7CCBA0' ],
				[ 'Ink', '#1F2937', '#CBD5E1' ],
			]
				.map(
					( [ name, light, dark ] ) =>
						`<button data-do="color" data-value="${ name },${ light },${ dark }" aria-pressed="${ name === state.brand.color }"><i style="background:${ light }"></i>${ name }</button>`
				)
				.join(
					''
				) }</div></div>${ choice( 'color-mode', 'Light and dark on the website', [ 'By device, reader can switch', 'Always light', 'Always dark' ] ) }</section>
			<section class="panel"><h2>Preview</h2><div class="stack">${ [
				[ '', state.brand.light ],
				[ 'is-dark', state.brand.dark ],
			]
				.map(
					( [ kind, color ] ) =>
						`<div class="brand-view ${ kind }"><strong>${ mark( state.brand.light ) }Nodi Times</strong><p>${ title( 3 ) }</p><span style="color:${ color }">Business</span></div>`
				)
				.join( '' ) }</div></section></div>`,
	};

	const names = Object.fromEntries(
		MENU.flatMap( ( [ , items ] ) =>
			items.map( ( [ key, name ] ) => [ key, name ] )
		)
	);
	const other = ( key ) =>
		head( names[ key ] ?? 'Page not found', '' ) +
		`<section class="panel"><p>${ names[ key ] ? 'This screen is planned, but not drawn in this preview. It uses the same lists, forms and buttons as the drawn screens.' : 'This address does not exist.' }</p><p style="margin-top:14px"><a class="button" href="#/home">Go to Home</a></p></section>`;
	const DRAWN = Object.keys( screens );

	const draw = () => {
		const [ , page = 'home', value ] = window.location.hash.split( '/' );
		const key = page || 'home';
		const current = 'article' === key ? 'articles' : key;
		main.innerHTML = Object.hasOwn( screens, key )
			? screens[ key ]( value )
			: other( key );
		document.title = `${ main.querySelector( 'h1' ).textContent }: Newsroom design`;
		document.getElementById( 'sidebar' ).innerHTML =
			`<div class="publication">${ mark() }Nodi Times</div><nav aria-label="Menu">${ MENU.map( ( [ group, items ] ) => `<details ${ items.some( ( [ k ] ) => DRAWN.includes( k ) ) ? 'open' : '' }><summary>${ group }</summary><ul>${ items.map( ( [ k, name, sign ] ) => `<li><a href="#/${ k }" ${ k === current ? 'aria-current="page"' : '' }>${ icon( sign ) }${ name }${ 'inbox' === k && state.waiting.length ? `<span class="count">${ state.waiting.length }</span>` : '' }</a></li>` ).join( '' ) }</ul></details>` ).join( '' ) }</nav>`;
		document.getElementById( 'phone-bar' ).innerHTML =
			[
				[ 'home', 'Home', 'home' ],
				[ 'articles', 'Articles', 'text' ],
				[ 'front-page', 'Front page', 'page' ],
				[ 'inbox', 'Inbox', 'inbox' ],
			]
				.map(
					( [ k, name, sign ] ) =>
						`<a href="#/${ k }" ${ k === current ? 'aria-current="page"' : '' }>${ icon( sign ) }${ name }</a>`
				)
				.join( '' ) +
			`<button data-do="menu">${ icon( 'menu' ) }More</button>`;
	};
	document.getElementById( 'top-bar' ).innerHTML =
		`<button class="button plain menu-button not-on-phone" data-do="menu" aria-label="Menu">${ icon( 'menu' ) }</button><button class="search" data-do="explain" data-value="Search finds articles, people, campaigns and settings." aria-label="Search">${ icon( 'search' ) }<span>Search, Ctrl K</span></button><button class="button breaking" data-do="breaking">${ icon( 'bolt' ) }Breaking</button><a class="button main not-on-phone" href="#/article/new">${ icon( 'plus' ) }New</a><a class="button not-on-phone" href="website.html">View site</a><button class="button plain" data-do="mode" aria-label="Light or dark">${ icon( 'mode' ) }</button><button class="button plain not-on-phone" data-do="explain" data-value="Short help for this screen opens here." aria-label="Help">${ icon( 'help' ) }</button><img class="person" src="${ getPortrait( 3 ) }" alt="Mira Sen">`;

	let timer;
	const say = ( text, undo ) => {
		window.clearTimeout( timer );
		message.innerHTML = `<span>${ text }</span>${ undo ? '<button>Undo</button>' : '' }`;
		if ( undo ) {
			message.querySelector( 'button' ).onclick = () => {
				undo();
				message.innerHTML = '';
				draw();
			};
		}
		timer = window.setTimeout( () => ( message.innerHTML = '' ), 7000 );
	};
	const ask = ( name, form, button, kind ) => {
		dialog.innerHTML = `<h2 id="dialog-title">${ name }</h2><form class="form" data-form="${ kind }">${ form }<div class="actions"><button class="button main">${ button }</button><button type="button" class="button" data-do="close">Cancel</button></div></form>`;
		dialog.showModal();
	};
	const remember = () => ( state.before = structuredClone( state.zones ) );
	const swap = ( zone, place, toZone, toPlace ) => {
		const from = state.zones[ zone ][ 1 ];
		const to = state.zones[ toZone ]?.[ 1 ];
		if ( to?.[ toPlace ] === undefined ) {
			return;
		}
		remember();
		[ from[ place ], to[ toPlace ] ] = [ to[ toPlace ], from[ place ] ];
		draw();
	};
	const now = () =>
		new Date().toLocaleTimeString( 'en-GB', {
			hour: '2-digit',
			minute: '2-digit',
		} );

	const actions = {
		menu: () =>
			document.getElementById( 'sidebar' ).classList.toggle( 'is-open' ),
		close: () => dialog.close(),
		mode: () => {
			root.dataset.colorMode =
				'dark' === root.dataset.colorMode ? 'light' : 'dark';
			try {
				window.localStorage.setItem(
					'design-mode',
					root.dataset.colorMode
				);
			} catch {
				// Then the choice is only valid for this page.
			}
		},
		explain: ( text ) => say( text ),
		saved: () => say( 'Brand saved' ),
		view: ( name ) => {
			state.view = name;
			draw();
		},
		approve: ( index ) => {
			const item = state.waiting.splice( index, 1 )[ 0 ];
			draw();
			say( 'Article approved and published', () =>
				state.waiting.splice( index, 0, item )
			);
		},
		return: ( index ) =>
			ask(
				'Return article',
				`<input type="hidden" id="index" value="${ index }"><div><label for="reason">What should be changed?</label><textarea class="field" id="reason" rows="3" required></textarea></div>`,
				'Return article',
				'return'
			),
		'next-stage': ( which ) => {
			const key = 'new' === which ? 'newStage' : 'stage';
			const before = state[ key ] ?? 0;
			const text = [
				'Sent to the desk',
				'Sent for approval',
				'Article is online',
				'Article updated',
			][ before ];
			// Only the stage changes, what was typed stays.
			const typed = [ ...main.querySelectorAll( '.paper textarea' ) ].map(
				( t ) => t.value
			);
			const body = main.querySelector( '[contenteditable]' ).innerHTML;
			const show = ( stage ) => {
				state[ key ] = stage;
				draw();
				main.querySelectorAll( '.paper textarea' ).forEach(
					( t, i ) => ( t.value = typed[ i ] )
				);
				main.querySelector( '[contenteditable]' ).innerHTML = body;
			};
			if ( ! typed[ 0 ].trim() ) {
				main.querySelector( '.headline' ).focus();
				say( 'Write a headline first' );
				return;
			}
			show( Math.min( 3, before + 1 ) );
			say( text );
		},
		write: ( key ) => {
			main.querySelector( '[contenteditable]' ).focus();
			const [ command, value ] = {
				bold: [ 'bold' ],
				italic: [ 'italic' ],
				h2: [ 'formatBlock', 'h2' ],
				quote: [ 'formatBlock', 'blockquote' ],
				list: [ 'insertUnorderedList' ],
			}[ key ];
			document.execCommand( command, false, value );
		},
		headlines: () => {
			document.getElementById( 'headlines' ).innerHTML = [
				'A bridge ends thirty years of waiting',
				'Twenty minutes to market: river villages get their bridge',
				'The day the ferry was no longer needed',
			]
				.map(
					( text ) =>
						`<li><span class="grow">${ text }</span><button class="button small" data-do="use" data-value="${ text }">Use</button></li>`
				)
				.join( '' );
		},
		use: ( text ) => {
			const headline = main.querySelector( '.headline' );
			const before = headline.value;
			headline.value = text;
			say( 'Headline changed' );
			const button = Object.assign( document.createElement( 'button' ), {
				textContent: 'Undo',
			} );
			button.onclick = () => {
				headline.value = before;
				message.innerHTML = '';
			};
			message.append( button );
		},
		up: ( value ) => move( value, -1 ),
		down: ( value ) => move( value, 1 ),
		swap: ( value ) => {
			const used = state.zones.flatMap( ( [ , ids ] ) => ids );
			dialog.innerHTML = `<h2 id="dialog-title">Choose a story</h2><ul class="rows">${ ARTICLES.filter(
				( a ) => ! used.includes( a.id )
			)
				.slice( 0, 8 )
				.map(
					( a ) =>
						`<li><img class="thumb" src="${ getPicture( a.picture ) }" alt=""><span class="grow">${ a.headline.en }</span><button class="button small" data-do="place" data-value="${ value },${ a.id }" aria-label="Choose: ${ a.headline.en }">Choose</button></li>`
				)
				.join(
					''
				) }</ul><button class="button" data-do="close">Cancel</button>`;
			dialog.showModal();
		},
		place: ( value ) => {
			const [ zone, place, id ] = value.split( ',' ).map( Number );
			remember();
			state.zones[ zone ][ 1 ][ place ] = id;
			dialog.close();
			draw();
		},
		undo: () => {
			state.zones = state.before;
			state.before = null;
			draw();
		},
		'publish-front': () => {
			state.before = null;
			draw();
			say( 'Front page is online' );
		},
		device: ( value ) => {
			state.isPhone = !! value;
			draw();
		},
		breaking: () =>
			ask(
				'Breaking news',
				field(
					'breaking-text',
					'Headline',
					'required maxlength="90"',
					'Appears at once in the red bar on every page.'
				) +
					choice( 'breaking-article', 'Link to article', [
						'None yet',
						title( 2 ),
						title( 7 ),
					] ) +
					'<label><input type="checkbox"> Also send as push message</label>',
				'Publish now',
				'breaking'
			),
		campaign: () =>
			ask(
				'New campaign',
				field( 'campaign-name', 'Name', 'required' ) +
					field(
						'campaign-who',
						'Advertiser',
						'required list="advertisers"'
					) +
					'<datalist id="advertisers"><option>Harbour Tea<option>River Bank<option>City Books</datalist>' +
					choice( 'campaign-slot', 'Where', [
						'Front page, top',
						'Article, in text',
						'Section, top',
					] ) +
					choice( 'campaign-time', 'When', [
						'1 to 31 January',
						'1 to 14 January',
					] ) +
					'<div><label for="campaign-file">Banner</label><input class="field" id="campaign-file" type="file" accept="image/*"><p class="hint">You can add it later. The system checks size and weight.</p></div>',
				'Start campaign',
				'campaign'
			),
		automation: () =>
			ask(
				'New automation',
				field( 'automation-name', 'Name', 'required' ) +
					'<div class="sentence">' +
					[
						[
							'when',
							'When',
							[
								'Article is published',
								'Article is late',
								'Breaking news starts',
								'Campaign ends',
							],
						],
						[
							'only',
							'Only if',
							[
								'Always',
								'Section is Sports',
								'Priority is high',
							],
						],
						[
							'action',
							'Do',
							[
								'Post to social pages',
								'Send email',
								'Notify the desk',
								'Send a webhook',
							],
						],
					]
						.map(
							( [ id, label, options ] ) =>
								`<div>${ choice( id, label, options ) }</div>`
						)
						.join( '' ) +
					'</div>',
				'Turn on',
				'automation'
			),
		switch: ( index ) => {
			state.automations[ index ][ 4 ] = ! state.automations[ index ][ 4 ];
			draw();
		},
		color: ( value ) => {
			const [ color, light, dark ] = value.split( ',' );
			state.brand = { color, light, dark };
			draw();
		},
	};
	const move = ( value, step ) => {
		const [ zone, place ] = value.split( ',' ).map( Number );
		const ids = state.zones[ zone ][ 1 ];
		if ( ids[ place + step ] !== undefined ) {
			swap( zone, place, zone, place + step );
		} else {
			const next = zone + step;
			swap(
				zone,
				place,
				next,
				step < 0 ? ( state.zones[ next ]?.[ 1 ].length ?? 0 ) - 1 : 0
			);
		}
	};
	const forms = {
		return: ( get ) => {
			state.waiting.splice( get( 'index' ), 1 );
			say( 'Article returned to the author' );
		},
		live: ( get ) => {
			state.live.unshift( [ now(), get( 'entry' ) ] );
			state.isNewLive = true;
			say( 'Entry is online' );
		},
		breaking: ( get ) => {
			state.breaking = get( 'breaking-text' );
			say( 'Breaking news is online' );
		},
		campaign: ( get ) => {
			state.campaigns.unshift( [
				get( 'campaign-name' ),
				get( 'campaign-who' ),
				'Banner',
				'Scheduled',
				'info',
				'0',
				get( 'campaign-time' ),
			] );
			window.location.hash = '#/campaigns';
			say( 'Campaign is scheduled' );
		},
		automation: ( get ) => {
			state.automations.unshift( [
				get( 'automation-name' ),
				get( 'when' ),
				get( 'only' ),
				get( 'action' ),
				true,
			] );
			say( 'Automation is on' );
		},
	};

	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '[data-do]' );
		const sidebar = document.getElementById( 'sidebar' );
		if ( button ) {
			actions[ button.dataset.do ]( button.dataset.value );
		} else if ( ! sidebar.contains( event.target ) ) {
			sidebar.classList.remove( 'is-open' );
		}
	} );
	document.addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		forms[ event.target.dataset.form ]( ( id ) =>
			document.getElementById( id ).value.trim()
		);
		dialog.close();
		draw();
		main.querySelector( '#entry' )?.focus();
	} );
	document.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' === event.key ) {
			document.getElementById( 'sidebar' ).classList.remove( 'is-open' );
		}
		if (
			'entry' === event.target.id &&
			'Enter' === event.key &&
			! event.shiftKey
		) {
			event.preventDefault();
			event.target.form.requestSubmit();
		}
	} );
	main.addEventListener( 'input', () => {
		const saving = document.getElementById( 'saving' );
		if ( saving ) {
			saving.textContent = 'Saving…';
			window.setTimeout(
				() => ( saving.textContent = `Saved ${ now() }` ),
				700
			);
		}
	} );
	let dragged;
	main.addEventListener( 'dragstart', ( event ) => {
		dragged = event.target.closest( '[data-zone]' );
		dragged?.classList.add( 'is-dragged' );
	} );
	main.addEventListener( 'dragover', ( event ) => {
		const target = event.target.closest( '[data-zone]' );
		main.querySelectorAll( '.is-target' ).forEach( ( item ) =>
			item.classList.remove( 'is-target' )
		);
		if ( dragged && target ) {
			event.preventDefault();
			target.classList.add( 'is-target' );
		}
	} );
	main.addEventListener( 'drop', ( event ) => {
		const target = event.target.closest( '[data-zone]' );
		event.preventDefault();
		if ( dragged && target && dragged !== target ) {
			swap(
				...[ dragged, target ].flatMap( ( { dataset } ) => [
					Number( dataset.zone ),
					Number( dataset.place ),
				] )
			);
		}
	} );
	main.addEventListener( 'dragend', () => {
		dragged = null;
		draw();
	} );
	window.addEventListener( 'hashchange', () => {
		state.newStage = null;
		document.getElementById( 'sidebar' ).classList.remove( 'is-open' );
		draw();
		window.scrollTo( 0, 0 );
		main.focus( { preventScroll: true } );
	} );
	draw();
} )();
