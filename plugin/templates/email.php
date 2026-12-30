<?php
/**
 * The design of an email. Styles stand at each element, because many mail
 * programs throw everything else away.
 *
 * @var array{message: Pressylo\Platform\Mail\EmailMessage, name: string, logo_url: string, color: string, direction: string, language: string} $email
 *
 * @package Pressylo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $email['language'] ); ?>" dir="<?php echo esc_attr( $email['direction'] ); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light">
	<title><?php echo esc_html( $email['message']->subject ); ?></title>
</head>
<body style="margin:0;padding:0;background:#f7f8fa;color:#0f172a;font-family:-apple-system,'Segoe UI',Roboto,'Noto Sans','Noto Sans Bengali',Arial,sans-serif;font-size:16px;line-height:1.6;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f8fa;">
<tr><td align="center" style="padding:24px 12px;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
	<tr><td style="padding:0 4px 16px;font-size:20px;font-weight:700;color:<?php echo esc_attr( $email['color'] ); ?>;">
		<?php if ( '' !== $email['logo_url'] ) : ?>
			<img src="<?php echo esc_url( $email['logo_url'] ); ?>" alt="<?php echo esc_attr( $email['name'] ); ?>" height="40" style="display:block;border:0;height:40px;width:auto;max-width:100%;">
		<?php else : ?>
			<?php echo esc_html( $email['name'] ); ?>
		<?php endif; ?>
	</td></tr>
	<tr><td style="background:#ffffff;border:1px solid #e2e8f0;border-top:3px solid <?php echo esc_attr( $email['color'] ); ?>;padding:28px 24px;">
		<h1 style="margin:0 0 16px;font-size:20px;line-height:1.35;"><?php echo esc_html( $email['message']->subject ); ?></h1>
		<?php foreach ( $email['message']->lines as $pressylo_line ) : ?>
			<p style="margin:0 0 14px;"><?php echo nl2br( esc_html( $pressylo_line ), false ); ?></p>
		<?php endforeach; ?>
		<?php if ( $email['message']->facts ) : ?>
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:4px 0 14px;">
			<?php foreach ( $email['message']->facts as $pressylo_label => $pressylo_value ) : ?>
				<tr>
					<td style="padding:6px 0;border-top:1px solid #e2e8f0;color:#475569;"><?php echo esc_html( $pressylo_label ); ?></td>
					<td align="<?php echo 'rtl' === $email['direction'] ? 'left' : 'right'; ?>" style="padding:6px 0;border-top:1px solid #e2e8f0;font-weight:600;"><?php echo esc_html( $pressylo_value ); ?></td>
				</tr>
			<?php endforeach; ?>
			</table>
		<?php endif; ?>
		<?php if ( '' !== $email['message']->button_url ) : ?>
			<p style="margin:22px 0 10px;"><a href="<?php echo esc_url( $email['message']->button_url ); ?>" style="display:inline-block;background:<?php echo esc_attr( $email['color'] ); ?>;color:#ffffff;text-decoration:none;font-weight:600;padding:12px 22px;border-radius:6px;"><?php echo esc_html( $email['message']->button_label ); ?></a></p>
			<p style="margin:0;font-size:13px;color:#475569;"><?php esc_html_e( 'If the button does not work, copy this address:', 'pressylo' ); ?><br><span style="word-break:break-all;"><?php echo esc_html( $email['message']->button_url ); ?></span></p>
		<?php endif; ?>
	</td></tr>
	<tr><td style="padding:16px 4px;font-size:13px;color:#475569;">
		<?php echo esc_html( $email['name'] ); ?> · <a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:#475569;"><?php echo esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></a>
	</td></tr>
	</table>
</td></tr>
</table>
</body>
</html>
