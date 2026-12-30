<?php
/**
 * The email of a newsletter. Styles stand at each element, because many mail
 * programs throw everything else away. A theme can have its own in
 * "pressylo/newsletter.php".
 *
 * @var array{name: string, subject: string, introduction: string, design: string, stories: list<array{id: int, headline: string, kicker: string, text: string, url: string, image_url: string, image_alt: string}>, ad: array<string, mixed>, date: string, publication: string, logo_url: string, color: string, direction: string, language: string, address: string, browser_url: string, leave_url: string, count_url: string} $args
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_has_pictures = 'pictures' === $args['design'];
$pressylo_muted        = 'color:#475569;';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $args['language'] ); ?>" dir="<?php echo esc_attr( $args['direction'] ); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light">
	<title><?php echo esc_html( $args['subject'] ); ?></title>
</head>
<body style="margin:0;padding:0;background:#f7f8fa;color:#0f172a;font-family:-apple-system,'Segoe UI',Roboto,'Noto Sans','Noto Sans Bengali',Arial,sans-serif;font-size:16px;line-height:1.55;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f8fa;">
<tr><td align="center" style="padding:24px 12px;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
	<tr><td style="padding:0 4px 14px;">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="font-size:22px;font-weight:700;text-decoration:none;color:<?php echo esc_attr( $args['color'] ); ?>;">
			<?php if ( '' !== $args['logo_url'] ) : ?>
				<img src="<?php echo esc_url( $args['logo_url'] ); ?>" alt="<?php echo esc_attr( $args['publication'] ); ?>" height="40" style="display:block;border:0;height:40px;width:auto;max-width:100%;">
			<?php else : ?>
				<?php echo esc_html( $args['publication'] ); ?>
			<?php endif; ?>
		</a>
		<p style="margin:6px 0 0;font-size:14px;<?php echo esc_attr( $pressylo_muted ); ?>"><?php echo esc_html( "{$args['name']} · {$args['date']}" ); ?></p>
	</td></tr>
	<tr><td style="background:#ffffff;border:1px solid #e2e8f0;border-top:3px solid <?php echo esc_attr( $args['color'] ); ?>;padding:24px;">
		<h1 style="margin:0 0 16px;font-size:16px;line-height:1.4;font-weight:600;<?php echo esc_attr( $pressylo_muted ); ?>"><?php echo esc_html( $args['subject'] ); ?></h1>
		<?php foreach ( array_filter( array_map( trim( ... ), explode( "\n", $args['introduction'] ) ) ) as $pressylo_line ) : ?>
			<p style="margin:0 0 14px;"><?php echo esc_html( $pressylo_line ); ?></p>
		<?php endforeach; ?>
		<?php foreach ( $args['stories'] as $pressylo_place => $pressylo_story ) : ?>
			<?php $pressylo_is_lead = 0 === $pressylo_place && $pressylo_has_pictures; ?>
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="<?php echo 0 === $pressylo_place && '' === $args['introduction'] ? '' : 'border-top:1px solid #e2e8f0;'; ?>">
			<tr>
				<td valign="top" style="padding:18px 0;">
					<?php if ( $pressylo_is_lead && '' !== $pressylo_story['image_url'] ) : ?>
						<a href="<?php echo esc_url( $pressylo_story['url'] ); ?>"><img src="<?php echo esc_url( $pressylo_story['image_url'] ); ?>" alt="<?php echo esc_attr( $pressylo_story['image_alt'] ); ?>" width="550" style="display:block;border:0;width:100%;height:auto;margin:0 0 14px;border-radius:6px;"></a>
					<?php endif; ?>
					<?php if ( '' !== $pressylo_story['kicker'] ) : ?>
						<p style="margin:0 0 4px;font-size:13px;font-weight:700;color:<?php echo esc_attr( $args['color'] ); ?>;"><?php echo esc_html( $pressylo_story['kicker'] ); ?></p>
					<?php endif; ?>
					<h2 style="margin:0;font-family:Georgia,'Noto Serif Bengali',serif;font-size:<?php echo $pressylo_is_lead ? '26' : '19'; ?>px;line-height:1.25;"><a href="<?php echo esc_url( $pressylo_story['url'] ); ?>" style="color:#0f172a;text-decoration:none;"><?php echo esc_html( $pressylo_story['headline'] ); ?></a></h2>
					<?php if ( '' !== $pressylo_story['text'] ) : ?>
						<p style="margin:6px 0 0;font-size:15px;<?php echo esc_attr( $pressylo_muted ); ?>"><?php echo esc_html( $pressylo_story['text'] ); ?></p>
					<?php endif; ?>
				</td>
				<?php if ( ! $pressylo_is_lead && $pressylo_has_pictures && '' !== $pressylo_story['image_url'] ) : ?>
					<td valign="top" width="132" align="<?php echo 'rtl' === $args['direction'] ? 'left' : 'right'; ?>" style="padding:18px 0;">
						<a href="<?php echo esc_url( $pressylo_story['url'] ); ?>"><img src="<?php echo esc_url( $pressylo_story['image_url'] ); ?>" alt="<?php echo esc_attr( $pressylo_story['image_alt'] ); ?>" width="116" style="display:block;border:0;width:116px;height:auto;border-radius:6px;"></a>
					</td>
				<?php endif; ?>
			</tr>
			</table>
			<?php if ( $args['ad'] && min( 2, count( $args['stories'] ) - 1 ) === $pressylo_place ) : ?>
				<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e2e8f0;">
				<tr><td align="center" style="padding:14px 0 18px;">
					<p style="margin:0 0 6px;font-size:12px;<?php echo esc_attr( $pressylo_muted ); ?>"><?php echo esc_html( $args['ad']['label'] ); ?></p>
					<?php if ( '' !== $args['ad']['image_url'] ) : ?>
						<a href="<?php echo esc_url( $args['ad']['url'] ); ?>" rel="sponsored noopener"><img src="<?php echo esc_url( $args['ad']['image_url'] ); ?>" alt="<?php echo esc_attr( $args['ad']['alt'] ); ?>"<?php echo $args['ad']['width'] ? ' width="' . absint( min( 550, $args['ad']['width'] ) ) . '"' : ''; ?> style="display:block;border:0;max-width:100%;height:auto;"></a>
					<?php endif; ?>
					<?php if ( '' !== $args['ad']['headline'] ) : ?>
						<p style="margin:8px 0 0;font-weight:700;"><a href="<?php echo esc_url( $args['ad']['url'] ); ?>" rel="sponsored noopener" style="color:#0f172a;"><?php echo esc_html( $args['ad']['headline'] ); ?></a></p>
					<?php endif; ?>
					<?php if ( '' !== $args['ad']['text'] ) : ?>
						<p style="margin:4px 0 0;font-size:14px;<?php echo esc_attr( $pressylo_muted ); ?>"><?php echo esc_html( $args['ad']['text'] ); ?></p>
					<?php endif; ?>
				</td></tr>
				</table>
			<?php endif; ?>
		<?php endforeach; ?>
	</td></tr>
	<tr><td style="padding:16px 4px;font-size:13px;<?php echo esc_attr( $pressylo_muted ); ?>">
		<?php
		/* translators: 1: name of the newsletter, 2: name of the newspaper. */
		echo esc_html( sprintf( __( 'You get this because you signed up for "%1$s" of %2$s.', 'pressylo' ), $args['name'], $args['publication'] ) );
		?>
		<br><a href="<?php echo esc_attr( $args['leave_url'] ); ?>" style="<?php echo esc_attr( $pressylo_muted ); ?>"><?php esc_html_e( 'Leave this newsletter', 'pressylo' ); ?></a>
		· <a href="<?php echo esc_url( $args['browser_url'] ); ?>" style="<?php echo esc_attr( $pressylo_muted ); ?>"><?php esc_html_e( 'Read it in the browser', 'pressylo' ); ?></a>
		<?php if ( '' !== $args['address'] ) : ?>
			<br><?php echo esc_html( $args['address'] ); ?>
		<?php endif; ?>
	</td></tr>
	</table>
</td></tr>
</table>
<?php if ( '' !== $args['count_url'] ) : ?>
	<img src="<?php echo esc_url( $args['count_url'] ); ?>" alt="" width="1" height="1" style="display:block;border:0;width:1px;height:1px;">
<?php endif; ?>
</body>
</html>
