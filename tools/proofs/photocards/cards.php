<?php
/**
 * Draws one photocard: php cards.php <template> <width> <height> <language> <file>.
 * Prints time and memory.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Text\Drawing\TextPainter;
use Pressylo\Text\Font\FontSet;
use Pressylo\Text\Layout\Fitter;
use Pressylo\Text\Layout\Style;
use Pressylo\Text\Layout\Typesetter;

require __DIR__ . '/autoload.php';

$started = microtime( true );

list( , $template, $width, $height, $language, $file ) = $argv;

$words = array(
	'en' => array(
		'paper'    => 'Nodi Times',
		'address'  => 'nodi-times.example',
		'date'     => '30 December 2026',
		'standard' => array( 'National', 'River villages get their first all-weather bridge after thirty years of waiting' ),
		'breaking' => array( 'Breaking', 'Rail line in the north open again after eight hours' ),
		'quote'    => array( '', 'My mother never saw the other side in July. My daughter goes there every day.', 'A ferryman', 'now drives the school bus' ),
		'opinion'  => array( 'Opinion', 'Give teachers time, not another form', 'Mira Sen', 'Columnist' ),
		'number'   => array( 'Number of the day', '412 metres', 'long is the new bridge. The trip to the market now takes 20 minutes instead of three hours.' ),
	),
	'bn' => array(
		'paper'    => 'নদী টাইমস',
		'address'  => 'nodi-times.example',
		'date'     => '৩০ ডিসেম্বর ২০২৬',
		'standard' => array( 'জাতীয়', 'ত্রিশ বছরের অপেক্ষার পর নদীপারের গ্রামে প্রথম স্থায়ী সেতু' ),
		'breaking' => array( 'এইমাত্র', 'আট ঘণ্টা পর উত্তরের রেললাইন আবার চালু, ট্রেন চলছে দেরিতে' ),
		'quote'    => array( '', 'আষাঢ় মাসে আমার মা কোনো দিন ওপার দেখেননি। আমার মেয়ে এখন রোজ যায়।', 'একজন খেয়ামাঝি', 'এখন স্কুলবাসের চালক' ),
		'opinion'  => array( 'মতামত', 'শিক্ষকদের সময় দিন, নতুন ফরম নয়', 'মীরা সেন', 'কলাম লেখক' ),
		'number'   => array( 'আজকের সংখ্যা', '৪১২ মিটার', 'লম্বা নতুন সেতু। বাজারে যেতে তিন ঘণ্টার বদলে এখন লাগে ২০ মিনিট।' ),
	),
);

$card = new class( (int) $width, (int) $height ) {

	/** Picture. */
	public GdImage $image;

	/** Text parts. */
	private Typesetter $typesetter;
	private TextPainter $painter;

	/** One unit is a pixel on a card of 1080. */
	public float $unit;

	public function __construct( public int $width, public int $height ) {
		$this->image      = imagecreatetruecolor( $width, $height );
		$this->typesetter = new Typesetter( FontSet::standard() );
		$this->painter    = new TextPainter();
		$this->unit       = min( $width / 1080, $height / 1080 );
	}

	public function fill( float $x, float $y, float $width, float $height, int $color ): void {
		imagefilledrectangle( $this->image, (int) round( $x ), (int) round( $y ), (int) round( $x + $width ) - 1, (int) round( $y + $height ) - 1, $color );
	}

	public function photo( string $name, float $x, float $y, float $width, float $height, float $focus = 0.5 ): void {
		$photo = imagecreatefromjpeg( __DIR__ . '/pictures/' . $name . '.jpg' );
		$scale = min( imagesx( $photo ) / $width, imagesy( $photo ) / $height );
		imagecopyresampled( $this->image, $photo, (int) $x, (int) $y, (int) ( ( imagesx( $photo ) - $width * $scale ) * $focus ), (int) ( ( imagesy( $photo ) - $height * $scale ) / 2 ), (int) ceil( $width ), (int) ceil( $height ), (int) ( $width * $scale ), (int) ( $height * $scale ) );
	}

	public function round_photo( string $name, float $x, float $y, float $size ): void {
		$photo = imagecreatefromjpeg( __DIR__ . '/pictures/' . $name . '.jpg' );
		$size  = (int) $size;
		$small = imagecreatetruecolor( $size, $size );
		imagecopyresampled( $small, $photo, 0, 0, 0, 0, $size, $size, imagesx( $photo ), imagesy( $photo ) );
		$middle = ( $size - 1 ) / 2;
		for ( $row = 0; $row < $size; $row++ ) {
			for ( $column = 0; $column < $size; $column++ ) {
				$inside = min( 1.0, max( 0.0, $size / 2 - hypot( $column - $middle, $row - $middle ) ) );
				if ( $inside > 0 ) {
					imagesetpixel( $this->image, (int) $x + $column, (int) $y + $row, ( ( 127 - (int) round( 127 * $inside ) ) << 24 ) | imagecolorat( $small, $column, $row ) );
				}
			}
		}
	}

	/** Darker from one row on, with full strength at a second row. */
	public function shade( float $from, float $to, int $color, float $strength ): void {
		for ( $row = max( 0, (int) $from ); $row < $this->height; $row++ ) {
			$alpha = 127 - (int) ( 127 * $strength * min( 1, ( $row - $from ) / ( $to - $from ) ) );
			imagefilledrectangle( $this->image, 0, $row, $this->width, $row, ( $alpha << 24 ) | $color );
		}
	}

	/** Lines in the largest fitting size. Stops when a text does not fit. */
	public function fit( string $text, float $width, float $height, int $lines, int $smallest, int $largest, int $color, bool $bold = true, string $align = 'start' ): array {
		$style  = Style::make( array( 'bold' => $bold, 'color' => $color, 'line_height' => 1.28 ) );
		$result = Fitter::fit( $this->typesetter, $text, $style, $width, $height, $lines, (int) ( $smallest * $this->unit ), (int) ( $largest * $this->unit ), $align );
		if ( null === $result ) {
			fwrite( STDERR, "Does not fit: $text\n" );
			exit( 1 );
		}
		return $result;
	}

	public function text( array $lines, float $x, float $y ): float {
		return $this->painter->paint_lines( $this->image, $lines, $x, $y );
	}

	public function label( string $text, float $x, float $y, int $ground, int $color, int $size = 34 ): float {
		$unit  = $this->unit;
		$lines = $this->fit( $text, $this->width, $size * 2 * $unit, 1, $size, $size, $color );
		$this->fill( $x, $y, $lines[0]->width + 44 * $unit, $lines[0]->height + 14 * $unit, $ground );
		$this->text( $lines, $x + 22 * $unit, $y + 7 * $unit );
		return $y + $lines[0]->height + 14 * $unit;
	}

	/** Name of the paper left, date or address right. */
	public function footer( string $name, string $right, int $color, int $muted, int $mark = 0xB80000 ): float {
		$unit   = $this->unit;
		$margin = 60 * $unit;
		$size   = 58 * $unit;
		$top    = $this->height - 60 * $unit - $size;
		$this->fill( $margin, $top, $size, $size, $mark );
		$wave = $this->fit( mb_substr( $name, 0, 1 ), $size, $size, 1, 34, 34, 0xFFFFFF, true, 'center' );
		$this->text( $wave, $margin, $top + ( $size - $wave[0]->height ) / 2 );
		$lines = $this->fit( $name, $this->width / 2, $size * 1.3, 1, 38, 38, $color );
		$this->text( $lines, $margin + $size + 18 * $unit, $top + ( $size - $lines[0]->height ) / 2 );
		$lines = $this->fit( $right, $this->width / 2 - $margin, $size * 1.2, 1, 28, 28, $muted, false );
		$this->text( $lines, $this->width - $margin - $lines[0]->width, $top + ( $size - $lines[0]->height ) / 2 );
		return $top;
	}
};

$t      = $words[ $language ];
$w      = $card->width;
$h      = $card->height;
$u      = $card->unit;
$margin = 60 * $u;
$inner  = $w - 2 * $margin;
$text   = $t[ $template ];
$is_low = $h < $w;
$tall   = $h / $w;

switch ( $template ) {
	case 'standard':
		$card->fill( 0, 0, $w, $h, 0xFFFFFF );
		if ( $is_low ) {
			$card->photo( 'river', $w * 0.5, 0, $w * 0.5, $h );
			$bottom = $card->footer( $t['paper'], '', 0x0F172A, 0x475569 );
			$top    = $card->label( $text[0], $margin, $margin, 0xB80000, 0xFFFFFF );
			$card->text( $card->fit( $text[1], $w * 0.5 - 2 * $margin, $bottom - $top - 60 * $u, 6, 40, 96, 0x0F172A ), $margin, $top + 30 * $u );
			break;
		}
		$photo = $h * ( $tall > 1.5 ? 0.56 : 0.55 );
		$card->photo( 'river', 0, 0, $w, $photo );
		$bottom = $card->footer( $t['paper'], $t['date'], 0x0F172A, 0x475569 );
		$top    = $card->label( $text[0], $margin, $photo - 32 * $u, 0xB80000, 0xFFFFFF );
		$lines  = $card->fit( $text[1], $inner, $bottom - $top - 50 * $u, 4, 44, 92, 0x0F172A );
		$used   = array_sum( array_column( $lines, 'height' ) );
		$card->text( $lines, $margin, $top + ( $bottom - $top - $used ) / 2 );
		break;

	case 'breaking':
		$card->photo( 'parliament', 0, 0, $w, $h );
		$bottom = $h - 118 * $u;
		$lines  = $card->fit( $text[1], $inner, $h * 0.42, 4, 48, 108, 0xFFFFFF );
		$top    = $bottom - 45 * $u - array_sum( array_column( $lines, 'height' ) );
		$card->shade( $top - 330 * $u, $top - 40 * $u, 0x7A0000, 0.92 );
		$card->footer( $t['paper'], $is_low ? '' : $t['date'], 0xFFFFFF, 0xFFE4E1, 0xB80000 );
		$card->label( $text[0], $margin, $top - 95 * $u, 0xFFFFFF, 0xB80000, 44 );
		$card->text( $lines, $margin, $top );
		break;

	case 'quote':
		$card->fill( 0, 0, $w, $h, 0xFBF4EA );
		$card->fill( 0, 0, $w, 14 * $u, 0xB80000 );
		$bottom = $card->footer( $t['paper'], $t['date'], 0x0F172A, 0x475569 );
		$size   = 190 * $u;
		$person = $bottom - 45 * $u - $size;
		$card->round_photo( 'portrait', $margin, $person, $size );
		$lines = $card->fit( $text[2], $inner - $size, 80 * $u, 1, 30, 44, 0x0F172A );
		$next  = $card->text( $lines, $margin + $size + 34 * $u, $person + 42 * $u );
		$card->text( $card->fit( $text[3], $inner - $size, 60 * $u, 1, 24, 32, 0x475569, false ), $margin + $size + 34 * $u, $next + 4 * $u );
		$card->text( $card->fit( '“', $inner, 400 * $u, 1, 240, 240, 0xB80000 ), $margin - 8 * $u, 10 * $u );
		$top   = 210 * $u;
		$lines = $card->fit( $text[1], $inner, $person - $top - 40 * $u, 6, 44, 88, 0x0F172A );
		$card->text( $lines, $margin, $top + ( $person - $top - 40 * $u - array_sum( array_column( $lines, 'height' ) ) ) / 2 );
		break;

	case 'opinion':
		$card->fill( 0, 0, $w, $h, 0x10263B );
		$size = min( $w, $h ) * 0.46;
		$card->round_photo( 'portrait', $w - $size - $margin, $margin, $size );
		$bottom = $card->footer( $t['paper'], $is_low ? '' : $t['date'], 0xFFFFFF, 0xC5D3E0 );
		$top    = $card->label( $text[0], $margin, $margin, 0xFFFFFF, 0x10263B );
		$lines  = $card->fit( $text[2], $w - $size - 3 * $margin, 80 * $u, 1, 30, 48, 0xFFFFFF );
		$next   = $card->text( $lines, $margin, $top + 60 * $u );
		$next   = $card->text( $card->fit( $text[3], $w - $size - 3 * $margin, 60 * $u, 1, 24, 32, 0xC5D3E0, false ), $margin, $next );
		$from   = $is_low ? $next + 20 * $u : $margin + $size + 40 * $u;
		$lines  = $card->fit( $text[1], $is_low ? $w - $size - 3 * $margin : $inner, $bottom - $from - 40 * $u, 4, 44, 104, 0xFFFFFF );
		$card->text( $lines, $margin, $from + ( $bottom - $from - 40 * $u - array_sum( array_column( $lines, 'height' ) ) ) / 2 );
		break;

	case 'number':
		$card->fill( 0, 0, $w, $h, 0xB80000 );
		$bottom = $card->footer( $t['paper'], $t['date'], 0xFFFFFF, 0xFFE4E1, 0x7A0000 );
		$top    = $card->label( $text[0], $margin, $margin, 0xFFFFFF, 0xB80000 );
		$number = $card->fit( $text[1], $inner, $h * 0.32, 1, 90, 230, 0xFFFFFF );
		$rest   = $card->fit( $text[2], $inner, $h * 0.3, 4, 36, 60, 0xFFFFFF, false );
		$used   = $number[0]->height + 10 * $u + array_sum( array_column( $rest, 'height' ) );
		$y      = $top + ( $bottom - $top - $used ) / 2;
		$y      = $card->text( $number, $margin, $y ) + 10 * $u;
		$card->text( $rest, $margin, $y );
		break;
}

if ( str_ends_with( $file, '.png' ) ) {
	imagepng( $card->image, $file, 7 );
} else {
	imagejpeg( $card->image, $file, 88 );
}

printf(
	"%-9s %s %4dx%-4d  %5.2f s  %3d MB  %4d KB\n",
	$template,
	$language,
	$w,
	$h,
	microtime( true ) - $started,
	(int) ceil( memory_get_peak_usage( true ) / 1048576 ),
	(int) ceil( filesize( $file ) / 1024 )
);
if ( microtime( true ) - $started > 2 ) {
	fwrite( STDERR, "Slower than 2 seconds.\n" );
	exit( 1 );
}
