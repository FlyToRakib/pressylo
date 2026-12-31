<?php
/**
 * What the plugin shows on the page of a reader.
 *
 * @var array{part: string, new_count: int, has_articles: bool, user: WP_User, is_reader: bool, is_open: bool, messages: list<array{title: string, text: string, url: string, created_at: string, is_new: bool}>, has_email: bool, comments: list<WP_Comment>, follows: list<array{type: string, id: int, name: string, url: string}>, sign_in_url: string, security_url: string, sign_out_url: string} $account
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Platform\Forms\PublicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_email    = array(
	'label'        => __( 'Email address', 'pressylo' ),
	'kind'         => 'email',
	'is_required'  => true,
	'most'         => 100,
	'autocomplete' => 'email',
);
$pressylo_password = array(
	'label'        => __( 'Your password', 'pressylo' ),
	'kind'         => 'password',
	'is_required'  => true,
	'most'         => 4096,
	'autocomplete' => 'current-password',
);
?>
<div class="pressylo-panel">
	<?php if ( 'welcome' === $account['part'] ) : ?>
		<section>
			<h2><?php esc_html_e( 'I have an account', 'pressylo' ); ?></h2>
			<p><a class="pressylo-panel-button" href="<?php echo esc_url( $account['sign_in_url'] ); ?>"><?php esc_html_e( 'Sign in', 'pressylo' ); ?></a></p>
		</section>
		<?php if ( $account['is_open'] ) : ?>
			<section>
				<h2><?php esc_html_e( 'Make a free account', 'pressylo' ); ?></h2>
				<p><?php esc_html_e( 'Save articles for later and follow what matters to you.', 'pressylo' ); ?></p>
				<?php
				PublicForms::print(
					'readers.register_reader',
					array(
						'name'  => array(
							'label'        => __( 'Name', 'pressylo' ),
							'help'         => __( 'It stands beside your comments.', 'pressylo' ),
							'is_required'  => true,
							'most'         => 80,
							'autocomplete' => 'nickname',
						),
						'email' => $pressylo_email,
					),
					__( 'Make an account', 'pressylo' ),
					__( 'Please look into your email. A link there lets you choose a password.', 'pressylo' ),
					'register'
				);
				$pressylo_privacy = get_privacy_policy_url();
				if ( '' !== $pressylo_privacy ) :
					?>
					<p><a href="<?php echo esc_url( $pressylo_privacy ); ?>"><?php esc_html_e( 'What happens to my data?', 'pressylo' ); ?></a></p>
				<?php endif; ?>
			</section>
		<?php endif; ?>
	<?php elseif ( 'for-you' === $account['part'] ) : ?>
		<?php if ( $account['new_count'] > 0 ) : ?>
			<p>
				<?php
				/* translators: %s: a number. */
				echo esc_html( sprintf( _n( '%s new article since your last visit.', '%s new articles since your last visit.', $account['new_count'], 'pressylo' ), number_format_i18n( $account['new_count'] ) ) );
				?>
			</p>
		<?php elseif ( ! $account['has_articles'] ) : ?>
			<p><?php esc_html_e( 'Press "Follow" on a section, a topic or an author. Their newest articles then appear here.', 'pressylo' ); ?></p>
		<?php endif; ?>
	<?php elseif ( 'saved' === $account['part'] && ! $account['has_articles'] ) : ?>
		<p><?php esc_html_e( 'Press "Save" on an article to read it later. It then waits here.', 'pressylo' ); ?></p>
	<?php elseif ( 'following' === $account['part'] ) : ?>
		<?php if ( $account['follows'] ) : ?>
			<ul class="pressylo-panel-list">
				<?php foreach ( $account['follows'] as $pressylo_item ) : ?>
					<li>
						<a href="<?php echo esc_url( $pressylo_item['url'] ); ?>"><?php echo esc_html( $pressylo_item['name'] ); ?></a>
						<?php
						/** This action is documented in docs/developer-guide.md */
						do_action( 'pressylo_follow_button', $pressylo_item['type'], $pressylo_item['id'] );
						?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'You follow nothing yet. Press "Follow" on a section, a topic or an author.', 'pressylo' ); ?></p>
		<?php endif; ?>
	<?php elseif ( 'history' === $account['part'] ) : ?>
		<p><label><input type="checkbox" data-pressylo-history> <?php esc_html_e( 'Remember what I read, only on this device', 'pressylo' ); ?></label></p>
		<p class="pressylo-form-hint"><?php esc_html_e( 'We do not get this list. It is deleted when you switch this off or sign out.', 'pressylo' ); ?></p>
		<ul class="pressylo-panel-list" data-pressylo-history-list></ul>
	<?php elseif ( 'messages' === $account['part'] ) : ?>
		<?php if ( $account['messages'] ) : ?>
			<ul class="pressylo-panel-list">
				<?php foreach ( $account['messages'] as $pressylo_message ) : ?>
					<li>
						<span>
							<a href="<?php echo esc_url( $pressylo_message['url'] ); ?>"><?php echo esc_html( $pressylo_message['title'] ); ?></a><br>
							<span class="pressylo-form-hint"><?php echo esc_html( $pressylo_message['text'] ); ?></span>
						</span>
						<span class="pressylo-form-hint">
							<?php
							echo $pressylo_message['is_new'] ? '<strong>' . esc_html__( 'New', 'pressylo' ) . '</strong> ' : '';
							echo esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( "{$pressylo_message['created_at']} UTC" ) ) );
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'When somebody answers your comment, you see it here.', 'pressylo' ); ?></p>
		<?php endif; ?>
		<?php
		PublicForms::print(
			'readers.update_own_message_choice',
			array(
				'has_email' => array(
					'label' => __( 'Send me an email, too', 'pressylo' ),
					'kind'  => 'checkbox',
					'value' => $account['has_email'],
				),
			),
			__( 'Save', 'pressylo' ),
			__( 'Saved.', 'pressylo' )
		);
		/**
		 * More choices about messages for a reader.
		 *
		 * @since 1.0.0
		 *
		 * @param WP_User $user The reader.
		 */
		do_action( 'pressylo_reader_messages_panel', $account['user'] );
		?>
	<?php elseif ( 'comments' === $account['part'] ) : ?>
		<?php if ( $account['comments'] ) : ?>
			<ul class="pressylo-panel-list">
				<?php foreach ( $account['comments'] as $pressylo_comment ) : ?>
					<li>
						<span>
							<a href="<?php echo esc_url( get_comment_link( $pressylo_comment ) ); ?>"><?php echo esc_html( get_the_title( (int) $pressylo_comment->comment_post_ID ) ); ?></a><br>
							<?php echo esc_html( wp_html_excerpt( $pressylo_comment->comment_content, 160, '…' ) ); ?>
						</span>
						<?php if ( '1' !== $pressylo_comment->comment_approved ) : ?>
							<span class="pressylo-form-hint"><?php esc_html_e( 'Waits for approval', 'pressylo' ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'You have not written a comment yet.', 'pressylo' ); ?></p>
		<?php endif; ?>
	<?php elseif ( 'email' === $account['part'] ) : ?>
		<?php
		PublicForms::print(
			'readers.confirm_email',
			array(
				'token' => array(
					'label' => '',
					'kind'  => 'hidden',
				),
			),
			__( 'Confirm the address', 'pressylo' ),
			__( 'Thank you. Your new email address is saved.', 'pressylo' )
		);
		?>
	<?php elseif ( 'profile' === $account['part'] ) : ?>
		<section>
			<h2><?php esc_html_e( 'Name', 'pressylo' ); ?></h2>
			<?php
			PublicForms::print(
				'readers.update_own_reader_account',
				array(
					'name' => array(
						'label'        => __( 'Name', 'pressylo' ),
						'help'         => __( 'It stands beside your comments.', 'pressylo' ),
						'is_required'  => true,
						'most'         => 80,
						'autocomplete' => 'nickname',
						'value'        => $account['user']->display_name,
					),
				),
				__( 'Save', 'pressylo' ),
				__( 'Saved.', 'pressylo' )
			);
			?>
		</section>
		<section>
			<h2><?php esc_html_e( 'Email address', 'pressylo' ); ?></h2>
			<p><?php echo esc_html( $account['user']->user_email ); ?></p>
			<details>
				<summary><?php esc_html_e( 'Change the address', 'pressylo' ); ?></summary>
				<?php
				PublicForms::print(
					'readers.change_own_email',
					array(
						'email'    => array( 'label' => __( 'New email address', 'pressylo' ) ) + $pressylo_email,
						'password' => $pressylo_password,
					),
					__( 'Send a link', 'pressylo' ),
					__( 'Please open the link that we sent to the new address.', 'pressylo' )
				);
				?>
			</details>
		</section>
		<section>
			<h2><?php esc_html_e( 'Sign-in', 'pressylo' ); ?></h2>
			<ul>
				<li><a href="<?php echo esc_url( $account['security_url'] ); ?>"><?php esc_html_e( 'Password, passkeys and devices', 'pressylo' ); ?></a></li>
				<li><a href="<?php echo esc_url( $account['sign_out_url'] ); ?>" data-pressylo-sign-out><?php esc_html_e( 'Sign out', 'pressylo' ); ?></a></li>
			</ul>
		</section>
		<section>
			<h2><?php esc_html_e( 'My data', 'pressylo' ); ?></h2>
			<p><?php esc_html_e( 'Save everything that we know about you as a file.', 'pressylo' ); ?></p>
			<p><button type="button" class="pressylo-panel-button" data-pressylo-download="readers.get_own_reader_account" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>"><?php esc_html_e( 'Download my data', 'pressylo' ); ?></button></p>
			<?php if ( $account['is_reader'] ) : ?>
				<details>
					<summary><?php esc_html_e( 'Delete my account', 'pressylo' ); ?></summary>
					<p><?php esc_html_e( 'Your account and everything that you saved go at once and cannot be brought back.', 'pressylo' ); ?></p>
					<?php
					PublicForms::print(
						'readers.delete_own_reader_account',
						array( 'password' => $pressylo_password ),
						__( 'Delete for ever', 'pressylo' ),
						__( 'Your account is deleted. Goodbye!', 'pressylo' )
					);
					?>
				</details>
			<?php endif; ?>
		</section>
	<?php endif; ?>
</div>
