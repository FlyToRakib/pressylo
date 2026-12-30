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
