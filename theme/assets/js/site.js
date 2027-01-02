/**
 * What every page needs: large menu, light or dark, times, date and rows.
 * Without this file the page can be read and used too.
 */
{
	const root = document.documentElement;
	const now = Date.now();

	// Large menu.
	const menu = document.getElementById( 'pressylo-daily-menu' );
	document.addEventListener( 'click', ( event ) => {
		const opener = event.target.closest( '[data-open-menu]' );
		if ( opener && menu?.showModal ) {
			event.preventDefault();
			menu.showModal();
			if ( opener.dataset.openMenu === 'search' ) {
				menu.querySelector( 'input[type="search"]' )?.focus();
			}
		} else if ( event.target.closest( '[data-close-menu]' ) ) {
			menu.close();
		}
	} );

	// Light or dark, remembered on this device.
	const modeSwitch = document.querySelector( '[data-color-mode-switch]' );
	const systemIsDark = window.matchMedia( '(prefers-color-scheme: dark)' );
	const isDark = () =>
		root.dataset.colorMode
			? root.dataset.colorMode === 'dark'
			: systemIsDark.matches;
	modeSwitch?.setAttribute( 'aria-pressed', String( isDark() ) );
	modeSwitch?.addEventListener( 'click', () => {
		root.dataset.colorMode = isDark() ? 'light' : 'dark';
		modeSwitch.setAttribute( 'aria-pressed', String( isDark() ) );
		try {
			window.localStorage.setItem(
				'pressylo-daily-color-mode',
				root.dataset.colorMode
			);
		} catch {
			// The browser keeps nothing. The choice is then for this page.
		}
	} );

	// "12 minutes ago" for what is new.
	const writer = new Intl.RelativeTimeFormat( root.lang || 'en', {
		numeric: 'auto',
	} );
	const writeTimes = ( area ) => {
		for ( const time of area.querySelectorAll( 'time[data-relative]' ) ) {
			const minutes = Math.round(
				( now - Date.parse( time.dateTime ) ) / 60_000
			);
			if ( minutes >= 0 && minutes < 24 * 60 ) {
				time.title = time.textContent;
				time.textContent =
					minutes < 60
						? writer.format( -minutes, 'minute' )
						: writer.format( -Math.round( minutes / 60 ), 'hour' );
			}
		}
	};
	writeTimes( document );
	document.addEventListener( 'pressylo-daily-list-added', ( event ) =>
		writeTimes( event.target )
	);

	// A page that was kept over midnight shows the right day.
	const today = new Intl.DateTimeFormat( 'en-CA', {
		timeZone: /^[+-]/.test( window.pressyloDaily.timeZone )
			? undefined
			: window.pressyloDaily.timeZone,
	} ).format( now );
	const days = [ ...document.querySelectorAll( '[data-date]' ) ];
	if ( days.some( ( day ) => day.dataset.date === today ) ) {
		for ( const day of days ) {
			day.hidden = day.dataset.date !== today;
		}
	}

	// Several headlines slide or scroll: the first one has its time, or passes
	// by, and goes to the end of the list. They wait while somebody points at
	// them or walks through them with the keyboard.
	const PIXELS_A_SECOND = { slow: 40, normal: 70, fast: 110 };
	const moveHeadlines = ( bar, tools ) => {
		const list = bar.querySelector( 'ul' );
		const pause = tools.querySelector( '[data-pause-headlines]' );
		const isCalm = window.matchMedia(
			'(prefers-reduced-motion: reduce)'
		).matches;
		if ( isCalm ) {
			bar.dataset.motion = 'slide';
			pause.hidden = true;
		}
		const isScrolling = bar.dataset.motion === 'scroll';
		// Few headlines repeat, so that the line is full while one goes to the end.
		const fillLine = () => {
			while (
				list.scrollWidth - list.firstElementChild.offsetWidth <
				list.clientWidth
			) {
				for ( const item of [ ...list.children ] ) {
					const copy = item.cloneNode( true );
					copy.setAttribute( 'aria-hidden', 'true' );
					copy.querySelector( 'a' )?.setAttribute( 'tabindex', '-1' );
					list.append( copy );
				}
			}
		};
		let turn;
		let isPointedAt = false;
		const update = () =>
			isCalm ||
			isPointedAt ||
			pause.getAttribute( 'aria-pressed' ) === 'true' ||
			bar.querySelector( ':focus-visible' )
				? turn.pause()
				: turn.play();
		const start = () => {
			turn?.cancel();
			// Closed, so nothing has to move.
			if ( bar.hidden ) {
				return;
			}
			if ( isScrolling ) {
				fillLine();
			}
			const width = list.firstElementChild.offsetWidth;
			const isRtl = window.getComputedStyle( list ).direction === 'rtl';
			turn = list.animate(
				isScrolling
					? { transform: `translateX(${ isRtl ? width : -width }px)` }
					: {},
				{
					duration:
						1000 *
						( isScrolling
							? width / PIXELS_A_SECOND[ bar.dataset.speed ]
							: bar.dataset.seconds ),
					fill: 'forwards',
				}
			);
			turn.onfinish = () => go( 1 );
			update();
		};
		const go = ( step ) => {
			if ( step > 0 ) {
				list.append( list.firstElementChild );
			} else {
				list.prepend( list.lastElementChild );
			}
			start();
		};
		start();
		tools.addEventListener( 'click', ( { target } ) => {
			const button = target.closest( 'button' );
			if ( button === pause ) {
				pause.setAttribute(
					'aria-pressed',
					String( pause.getAttribute( 'aria-pressed' ) !== 'true' )
				);
				update();
			} else if ( button ) {
				go( Number( button.dataset.headline ) );
			}
		} );
		// A finger stays nowhere, so only a mouse counts.
		const point = ( { type, pointerType } ) => {
			isPointedAt = type === 'pointerenter' && pointerType === 'mouse';
			update();
		};
		bar.addEventListener( 'pointerenter', point );
		bar.addEventListener( 'pointerleave', point );
		bar.addEventListener( 'focusin', ( { target } ) => {
			update();
			// A link outside of the line comes into it.
			if ( isScrolling && target.matches( 'li :focus-visible' ) ) {
				turn.currentTime = 0;
				list.style.left = `${ -target.closest( 'li' ).offsetLeft }px`;
			}
		} );
		bar.addEventListener( 'focusout', () => {
			list.style.left = '';
			update();
		} );
	};

	// Breaking news: what has ended goes, and who has closed it sees it again
	// only when there is something new.
	const breaking = document.querySelector( '[data-breaking]' );
	if ( breaking ) {
		const readClosed = () => {
			try {
				return window.sessionStorage.getItem(
					'pressylo-daily-breaking'
				);
			} catch {
				return null;
			}
		};
		for ( const item of breaking.querySelectorAll( '[data-ends]' ) ) {
			if ( item.dataset.ends && Date.parse( item.dataset.ends ) < now ) {
				item.remove();
			}
		}
		breaking.hidden =
			! breaking.querySelector( 'li' ) ||
			readClosed() === breaking.dataset.breaking;
		const tools = breaking.querySelector(
			'.pressylo-daily-breaking__tools'
		);
		if ( tools && breaking.querySelectorAll( 'li' ).length > 1 ) {
			moveHeadlines( breaking, tools );
		} else {
			tools?.remove();
			breaking.dataset.motion = 'still';
		}
		breaking
			.querySelector( '[data-close-breaking]' )
			.addEventListener( 'click', () => {
				breaking.hidden = true;
				document.getElementById( 'content' ).focus();
				try {
					window.sessionStorage.setItem(
						'pressylo-daily-breaking',
						breaking.dataset.breaking
					);
				} catch {
					// Then it comes back on the next page.
				}
			} );
	}

	// Rows to swipe, also with buttons.
	for ( const button of document.querySelectorAll( '[data-swipe]' ) ) {
		const row = document.getElementById(
			button.getAttribute( 'aria-controls' )
		);
		// Nothing to swipe: nothing to press.
		new window.ResizeObserver( () => {
			button.hidden = row.scrollWidth <= row.clientWidth;
		} ).observe( row );
		button.addEventListener( 'click', () => {
			const direction =
				window.getComputedStyle( row ).direction === 'rtl' ? -1 : 1;
			row.scrollBy( {
				left:
					Number( button.dataset.swipe ) *
					direction *
					row.clientWidth *
					0.8,
				behavior: 'smooth',
			} );
		} );
	}
}
