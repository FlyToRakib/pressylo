/**
 * Draws the sample pictures, so the design needs no foreign photo.
 */
( () => {
	const sky = ( top, bottom ) =>
		`<defs><linearGradient id="s" x1="0" y1="0" x2="0" y2="1"><stop stop-color="${ top }"/><stop offset="1" stop-color="${ bottom }"/></linearGradient></defs><rect width="1280" height="720" fill="url(#s)"/>`;
	const box = ( x, y, w, h, color, more = '' ) =>
		`<rect x="${ x }" y="${ y }" width="${ w }" height="${ h }" fill="${ color }" ${ more }/>`;
	const shape = ( path, color, more = '' ) =>
		`<path d="${ path }" fill="${ color }" ${ more }/>`;
	const round = ( x, y, r, color, more = '' ) =>
		`<circle cx="${ x }" cy="${ y }" r="${ r }" fill="${ color }" ${ more }/>`;
	const repeat = ( count, draw ) =>
		Array.from( { length: count }, ( _, i ) => draw( i ) ).join( '' );
	const person = ( x, y, size, coat, skin = '#a8714a', hair = '#23191a' ) =>
		`<g transform="translate(${ x } ${ y }) scale(${ size })">${ shape( 'M-46 190V70q0-42 46-42t46 42v120z', coat ) }${ shape( 'M8 28q38 4 38 42v120H14z', '#000', 'opacity=".16"' ) }${ round( 0, -4, 28, skin ) }${ shape( 'M-29-4q-3-34 29-34t29 34q-10-18-29-18T-29-4z', hair ) }</g>`;
	const building = ( x, y, w, color, light ) =>
		box( x, y, w, 720 - y, color ) +
		box( x + w * 0.68, y, w * 0.32, 720 - y, '#000', 'opacity=".18"' ) +
		repeat( Math.floor( ( 560 - y ) / 44 ), ( row ) =>
			repeat( Math.floor( w / 34 ), ( column ) =>
				( row * 7 + column * 5 + x ) % 3
					? box(
							x + 12 + column * 34,
							y + 22 + row * 44,
							16,
							22,
							light,
							'opacity=".8"'
						)
					: ''
			)
		);

	const PICTURES = {
		city: () =>
			sky( '#f3a66b', '#fbe3c0' ) +
			round( 930, 330, 92, '#fff3d6' ) +
			shape(
				'M0 470L160 400 330 450 520 380 760 440 980 390 1280 450V720H0z',
				'#d98e6d'
			) +
			building( 60, 250, 170, '#5d4a6b', '#ffd98a' ) +
			building( 250, 160, 140, '#43385a', '#ffe2a0' ) +
			building( 420, 310, 190, '#6b5573', '#ffd98a' ) +
			building( 640, 210, 150, '#4a3d60', '#ffe2a0' ) +
			building( 1010, 270, 190, '#574767', '#ffd98a' ) +
			box( 0, 610, 1280, 110, '#2c2540' ) +
			repeat( 9, ( i ) => box( 40 + i * 145, 660, 80, 6, '#f7d79b' ) ),
		river: () =>
			sky( '#86c5da', '#e8f3ea' ) +
			shape( 'M0 330q200-60 420-20t430-10 430 20v80H0z', '#4f8a63' ) +
			shape( 'M0 350q300-30 640 0t640-6v40H0z', '#35694a' ) +
			box( 0, 380, 1280, 340, '#4a92ab' ) +
			repeat( 9, ( i ) =>
				shape(
					`M${ i * 150 - 40 } ${ 450 + ( i % 3 ) * 80 }q60-16 130 0-60 12-130 0z`,
					'#fff',
					'opacity=".28"'
				)
			) +
			shape( 'M390 520q250 70 520-10l-50 70q-210 40-420 0z', '#5a3524' ) +
			shape( 'M650 545q150-4 260-35l-50 70q-100 20-210 20z', '#3a2016' ) +
			shape( 'M560 522q10-120 110-120t130 104z', '#c98f4e' ) +
			shape( 'M690 403q100 14 110 103l-60 8z', '#9a6733' ) +
			person( 480, 420, 0.62, '#c4342b' ),
		cricket: () =>
			sky( '#5fb0e0', '#d6eef6' ) +
			shape( 'M0 250q640-130 1280 0v130H0z', '#6d7c94' ) +
			repeat( 90, ( i ) =>
				round(
					14 + ( i % 45 ) * 29,
					268 +
						Math.floor( i / 45 ) * 38 -
						Math.sin( ( ( i % 45 ) / 45 ) * 3.14 ) * 34,
					10,
					[ '#e9c9a6', '#c4342b', '#f4f0e6', '#2f6f8f' ][
						( i * 7 ) % 4
					]
				)
			) +
			box( 0, 360, 1280, 360, '#5fa551' ) +
			repeat( 7, ( i ) => box( i * 190, 360, 95, 360, '#57994a' ) ) +
			shape( 'M520 400h240l120 320H400z', '#d9c08a' ) +
			box( 626, 400, 6, 74, '#f8f3e2' ) +
			box( 640, 400, 6, 74, '#f8f3e2' ) +
			box( 654, 400, 6, 74, '#f8f3e2' ) +
			person( 560, 370, 1.35, '#1f7a4d' ) +
			shape( 'M612 430l96-150 26 16-92 156z', '#e6c483' ) +
			round( 830, 300, 13, '#b3261e' ),
		parliament: () =>
			sky( '#b9d3e6', '#f5f1e6' ) +
			shape( 'M430 250q210-190 420 0z', '#c9b48d' ) +
			shape( 'M650 157q130 8 200 93H700z', '#a48f69' ) +
			box( 632, 100, 16, 70, '#8a7753' ) +
			shape( 'M648 104h70l-16 18 16 18h-70z', '#1f7a4d' ) +
			box( 200, 250, 880, 300, '#e6d6b4' ) +
			box( 860, 250, 220, 300, '#cbb88f' ) +
			box( 170, 236, 940, 26, '#b39f76' ) +
			repeat(
				12,
				( i ) =>
					box( 238 + i * 72, 280, 26, 270, '#fbf3dd' ) +
					box( 256 + i * 72, 280, 8, 270, '#b9a77f' )
			) +
			box( 140, 550, 1000, 26, '#a8956d' ) +
			box( 90, 576, 1100, 26, '#c2ae85' ) +
			box( 0, 602, 1280, 118, '#7fae72' ) +
			shape( 'M540 602h200l90 118H450z', '#ded0ae' ),
		market: () =>
			sky( '#fbd9a5', '#fdf1da' ) +
			box( 0, 520, 1280, 200, '#b98a5e' ) +
			repeat( 4, ( i ) => {
				const x = i * 325 - 10;
				return (
					box( x + 12, 260, 10, 300, '#6b4a33' ) +
					box( x + 292, 260, 10, 300, '#6b4a33' ) +
					repeat( 6, ( n ) =>
						shape(
							`M${ x + n * 52 } 200h52l8 90q-34 26-60 0z`,
							n % 2
								? '#fff6e6'
								: [
										'#c4342b',
										'#2f7d5b',
										'#d98a1f',
										'#2f6f8f',
									][ i ]
						)
					) +
					box( x + 10, 470, 296, 110, '#8a5f3f' ) +
					repeat( 9, ( n ) =>
						round(
							x + 36 + n * 30,
							462 - ( n % 2 ) * 12,
							20,
							[ '#d8432f', '#e9a227', '#6fa13e' ][ ( n + i ) % 3 ]
						)
					)
				);
			} ) +
			person( 420, 440, 1.15, '#7a3b69' ) +
			person( 850, 450, 1.1, '#24506b', '#8a5a3a' ),
		rain: () =>
			sky( '#4d6276', '#8fa3ae' ) +
			building( 40, 190, 200, '#36475a', '#f8d57e' ) +
			building( 960, 150, 230, '#2f3f51', '#f8d57e' ) +
			building( 270, 280, 160, '#40536a', '#f8d57e' ) +
			box( 0, 520, 1280, 200, '#5f7886' ) +
			repeat( 10, ( i ) =>
				shape(
					`M${ i * 140 - 30 } ${ 580 + ( i % 3 ) * 40 }q50-12 110 0-50 10-110 0z`,
					'#dbe8ec',
					'opacity=".35"'
				)
			) +
			person( 600, 410, 1.5, '#d9a12b' ) +
			shape(
				'M440 400q160-190 320 0-40-22-80 0-40-22-80 0-40-22-80 0-40-22-80 0z',
				'#b3261e'
			) +
			box( 596, 300, 8, 200, '#2c2c34' ) +
			repeat(
				60,
				( i ) =>
					`<path d="M${ ( i * 97 ) % 1280 } ${ ( i * 53 ) % 640 }l-12 44" stroke="#dfeaf0" stroke-width="3" opacity=".5"/>`
			),
		farm: () =>
			sky( '#a8d8e8', '#fdf3cf' ) +
			round( 1010, 190, 64, '#ffe9a3' ) +
			shape( 'M0 360q320-90 640-20t640-30v80H0z', '#6ea36a' ) +
			shape( 'M0 390h1280v330H0z', '#d8b13e' ) +
			repeat( 9, ( i ) =>
				shape(
					`M640 385L${ i * 190 - 160 } 720h70z`,
					'#b98f27',
					'opacity=".55"'
				)
			) +
			person( 430, 440, 1.3, '#2f7d5b', '#8a5a3a' ) +
			shape( 'M362 428q68-56 136 0-68 22-136 0z', '#efd08a' ) +
			shape( 'M860 640q-10-130 60-130t60 130z', '#c4912e' ) +
			shape( 'M920 510q60 0 60 130h-40z', '#936a1b' ),
		economy: () =>
			box( 0, 0, 1280, 720, '#10323f' ) +
			repeat( 7, ( i ) => box( 90, 110 + i * 80, 1100, 2, '#2b5563' ) ) +
			repeat( 11, ( i ) => {
				const h = 90 + ( ( i * 53 ) % 120 ) + i * 26;
				return (
					box( 120 + i * 96, 590 - h, 52, h, '#2f8f83' ) +
					box( 156 + i * 96, 590 - h, 16, h, '#1f6b63' )
				);
			} ) +
			`<path d="M146 470L242 430 338 452 434 380 530 398 626 320 722 336 818 250 914 268 1010 180 1106 140" fill="none" stroke="#ffd166" stroke-width="12" stroke-linejoin="round" stroke-linecap="round"/>` +
			round( 1106, 140, 18, '#ffd166' ),
		school: () =>
			box( 0, 0, 1280, 720, '#f4e2c3' ) +
			box( 160, 80, 760, 330, '#8a5f3f' ) +
			box( 178, 98, 724, 294, '#24563f' ) +
			`<path d="M240 180h260M240 230h360M240 280h200" stroke="#eaf3e6" stroke-width="10" stroke-linecap="round" opacity=".85"/><circle cx="740" cy="240" r="70" fill="none" stroke="#eaf3e6" stroke-width="9" opacity=".85"/>` +
			box( 990, 90, 190, 250, '#a9d6e5' ) +
			box( 1080, 90, 10, 250, '#fff' ) +
			repeat( 4, ( i ) =>
				person(
					190 + i * 300,
					480 + ( i % 2 ) * 20,
					1.25,
					[ '#c4342b', '#24506b', '#2f7d5b', '#7a3b69' ][ i ],
					i % 2 ? '#8a5a3a' : '#b67d53'
				)
			) +
			box( 0, 650, 1280, 70, '#a87848' ),
		hospital: () =>
			box( 0, 0, 1280, 720, '#d7ebea' ) +
			box( 0, 560, 1280, 160, '#b9d4d3' ) +
			box( 120, 110, 260, 210, '#fff' ) +
			box( 226, 150, 48, 130, '#c4342b' ) +
			box( 185, 191, 130, 48, '#c4342b' ) +
			box( 640, 430, 480, 60, '#fff' ) +
			box( 640, 490, 480, 24, '#8fb0b0' ) +
			box( 660, 514, 16, 80, '#6e8f8f' ) +
			box( 1084, 514, 16, 80, '#6e8f8f' ) +
			round( 720, 400, 40, '#a8714a' ) +
			shape( 'M760 430q40-60 330-20v40H760z', '#7fb9c4' ) +
			person( 500, 330, 1.75, '#fff', '#8a5a3a' ) +
			`<path d="M470 400q30 70 60 0" fill="none" stroke="#24506b" stroke-width="7"/>`,
		train: () =>
			sky( '#f7c59f', '#fdebd3' ) +
			shape( 'M0 420q340-120 700-40t580-60v140H0z', '#8fae7c' ) +
			box( 0, 330, 1040, 230, '#1f7a4d' ) +
			shape( 'M1040 330q150 20 190 230H1040z', '#17603c' ) +
			box( 0, 450, 1190, 26, '#f3d34a' ) +
			repeat(
				7,
				( i ) =>
					box( 40 + i * 140, 364, 96, 66, '#cfe9f2' ) +
					box( 104 + i * 140, 364, 32, 66, '#9cc6d4' )
			) +
			shape( 'M1060 364q74 8 110 66h-110z', '#cfe9f2' ) +
			box( 0, 560, 1280, 26, '#3b3b44' ) +
			repeat( 10, ( i ) => round( 60 + i * 124, 588, 26, '#23232b' ) ) +
			box( 0, 612, 1280, 108, '#9b8468' ) +
			box( 0, 612, 1280, 10, '#5d5d68' ),
		sea: () =>
			sky( '#263a63', '#f0997a' ) +
			round( 640, 400, 80, '#ffe1a8' ) +
			box( 0, 400, 1280, 320, '#274b6d' ) +
			repeat( 12, ( i ) =>
				shape(
					`M${ 480 + ( i % 2 ) * 40 } ${ 420 + i * 24 }h${ 280 - i * 6 }v8H480z`,
					'#ffcf96',
					'opacity=".5"'
				)
			) +
			shape( 'M180 470h260l-44 54H224z', '#14253c' ) +
			shape( 'M300 460V270l110 170z', '#f7ecd9' ) +
			shape( 'M290 460V300l-80 140z', '#d8c7ac' ) +
			shape( 'M0 640q360-60 700 10t580-20v90H0z', '#e2b27c' ),
		stage: () =>
			box( 0, 0, 1280, 720, '#231433' ) +
			shape( 'M300 0h120l220 720H80z', '#ffd166', 'opacity=".22"' ) +
			shape( 'M860 0h120l220 720H640z', '#ef6f6c', 'opacity=".22"' ) +
			box( 0, 560, 1280, 160, '#4b2a4f' ) +
			person( 640, 330, 1.9, '#c4342b' ) +
			`<path d="M690 372l70-60" stroke="#ddd" stroke-width="12" stroke-linecap="round"/>` +
			person( 330, 400, 1.35, '#24506b', '#8a5a3a' ) +
			person( 960, 400, 1.35, '#2f7d5b' ) +
			repeat( 24, ( i ) => round( 20 + i * 56, 712, 34, '#120a1c' ) ),
		science: () =>
			box( 0, 0, 1280, 720, '#0f2a3d' ) +
			repeat( 50, ( i ) =>
				round(
					( i * 173 ) % 1280,
					( i * 89 ) % 520,
					1 + ( i % 3 ),
					'#dcecf5'
				)
			) +
			round( 930, 300, 170, '#d9835b' ) +
			shape( 'M930 130a170 170 0 0 1 0 340q90-170 0-340z', '#a95a3c' ) +
			shape( 'M330 560l40-240h60l40 240z', '#dfe7ec' ) +
			shape( 'M400 320h30l40 240h-60z', '#a9b7c0' ) +
			shape( 'M340 320q60-190 120 0z', '#c4342b' ) +
			shape( 'M0 620q400-90 760-30t520-20v150H0z', '#1b4a5e' ) +
			shape( 'M360 560h80l-40 110z', '#ffd166' ),
	};

	const cache = {};
	window.getPicture = ( name ) => {
		cache[ name ] ??=
			`data:image/svg+xml,${ encodeURIComponent( `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720">${ PICTURES[ name ]() }</svg>` ) }`;
		return cache[ name ];
	};
	window.getPortrait = ( index ) => {
		const [ ground, coat, skin ] = [
			[ '#f0c9a4', '#24506b', '#a8714a' ],
			[ '#bcd9cf', '#7a3b69', '#8a5a3a' ],
			[ '#cfd6ea', '#b3261e', '#b67d53' ],
			[ '#f1dca0', '#2f7d5b', '#8f6040' ],
		][ index % 4 ];
		return `data:image/svg+xml,${ encodeURIComponent( `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 160">${ box( 0, 0, 160, 160, ground ) }${ person( 80, 66, 1.05, coat, skin ) }</svg>` ) }`;
	};
} )();
