<?php
/**
 * "Tisch reservieren" section (front page, #reserve).
 */

defined( 'ABSPATH' ) || exit;

$b       = linus_business();
$today   = linus_now()->format( 'Y-m-d' );
$max     = linus_now()->modify( '+' . (int) $b['reservation_days'] . ' days' )->format( 'Y-m-d' );
$slots   = linus_reservation_slots( $today );
$default = $slots ? $today : linus_now()->modify( '+1 day' )->format( 'Y-m-d' );
$slots   = $slots ?: linus_reservation_slots( $default );
$user    = wp_get_current_user();
$result  = isset( $_GET['reservation'] ) ? sanitize_key( $_GET['reservation'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$msg     = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$config  = array(
	'hours'    => $b['hours'],
	'step'     => (int) $b['reservation_slot_min'],
	'today'    => $today,
	'nowMin'   => (int) linus_now()->format( 'H' ) * 60 + (int) linus_now()->format( 'i' ),
	'uhr'      => linus_is_en() ? '' : ' Uhr',
	'closed'   => linus_t( 'An diesem Tag haben wir geschlossen.' ),
);
?>
<section class="section reserve" id="reserve" aria-labelledby="reserve-title">
	<div class="container reserve__grid">
		<div class="reserve__intro" data-reveal>
			<p class="eyebrow"><?php linus_e( 'Tisch reservieren' ); ?></p>
			<h2 id="reserve-title" class="section__title"><?php linus_e( 'Lieber bei uns' ); ?> <span class="accent"><?php linus_e( 'vor Ort essen?' ); ?></span></h2>
			<p class="section__lead"><?php echo esc_html( sprintf( linus_t( 'Reserviere deinen Tisch online. Wir bestätigen dir die Reservierung per E-Mail. Für Gruppen über %1$s Personen ruf uns an: %2$s.' ), $b['reservation_max_party'], $b['phone_display'] ) ); ?></p>
			<ul class="reserve__points">
				<li><?php echo linus_icon( 'clock', 20 ); // phpcs:ignore ?><span><?php linus_e( 'Bestätigung per E-Mail' ); ?></span></li>
				<li><?php echo linus_icon( 'users', 20 ); // phpcs:ignore ?><span><?php echo esc_html( sprintf( linus_t( '1 bis %s Personen online' ), $b['reservation_max_party'] ) ); ?></span></li>
				<li><?php echo linus_icon( 'receipt', 20 ); // phpcs:ignore ?><span><?php linus_e( 'Deine Reservierungen unter „Meine Bestellungen“' ); ?></span></li>
			</ul>
		</div>

		<form class="reserve-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-reserve-form data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" novalidate data-reveal>
			<input type="hidden" name="action" value="linus_reserve">
			<?php wp_nonce_field( 'linus_reserve' ); ?>
			<p class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>

			<div class="reserve-form__status <?php echo 'ok' === $result ? 'is-ok' : 'is-error'; ?>" role="status" aria-live="polite" data-reserve-status <?php echo $result ? '' : 'hidden'; ?>>
				<?php echo esc_html( $msg ); ?>
			</div>

			<div class="field-row">
				<p class="field">
					<label for="res_date"><?php linus_e( 'Datum' ); ?> <span class="req">*</span></label>
					<input id="res_date" name="res_date" type="date" required min="<?php echo esc_attr( $today ); ?>" max="<?php echo esc_attr( $max ); ?>" value="<?php echo esc_attr( $default ); ?>">
				</p>
				<p class="field">
					<label for="res_time"><?php linus_e( 'Uhrzeit' ); ?> <span class="req">*</span></label>
					<select id="res_time" name="res_time" required data-res-time>
						<?php foreach ( $slots as $slot ) : ?>
							<option value="<?php echo esc_attr( $slot ); ?>"<?php selected( $slot, '19:00' ); ?>><?php echo esc_html( linus_time_label( $slot ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="field field--small">
					<label for="res_guests"><?php linus_e( 'Personen' ); ?> <span class="req">*</span></label>
					<select id="res_guests" name="res_guests" required>
						<?php for ( $i = 1; $i <= (int) $b['reservation_max_party']; $i++ ) : ?>
							<option value="<?php echo (int) $i; ?>"<?php selected( $i, 2 ); ?>><?php echo (int) $i; ?></option>
						<?php endfor; ?>
					</select>
				</p>
			</div>

			<div class="field-row">
				<p class="field">
					<label for="res_name"><?php linus_e( 'Name' ); ?> <span class="req">*</span></label>
					<input id="res_name" name="res_name" type="text" required autocomplete="name" value="<?php echo esc_attr( $user->exists() ? trim( $user->first_name . ' ' . $user->last_name ) : '' ); ?>">
				</p>
				<p class="field">
					<label for="res_phone"><?php linus_e( 'Telefon' ); ?> <span class="req">*</span></label>
					<input id="res_phone" name="res_phone" type="tel" required autocomplete="tel">
				</p>
			</div>

			<p class="field">
				<label for="res_email"><?php linus_e( 'E-Mail' ); ?> <span class="req">*</span></label>
				<input id="res_email" name="res_email" type="email" required autocomplete="email" value="<?php echo esc_attr( $user->exists() ? $user->user_email : '' ); ?>">
			</p>

			<p class="field">
				<label for="res_note"><?php linus_e( 'Anmerkung' ); ?> <span class="opt">(<?php linus_e( 'optional' ); ?>)</span></label>
				<textarea id="res_note" name="res_note" rows="3" placeholder="<?php echo esc_attr( linus_t( 'z. B. Kinderstuhl, Geburtstag, Allergien' ) ); ?>"></textarea>
			</p>

			<p class="field field--check">
				<label><input type="checkbox" name="res_privacy" value="1" required> <span><?php echo wp_kses( sprintf( linus_t( 'Ich bin einverstanden, dass meine Angaben zur Bearbeitung der Reservierung gespeichert werden (%s).' ), '<a href="' . esc_url( linus_page_url( 'datenschutz' ) ) . '">' . esc_html( linus_t( 'Datenschutz' ) ) . '</a>' ), array( 'a' => array( 'href' => array() ) ) ); ?></span></label>
			</p>

			<button type="submit" class="btn btn--primary btn--lg btn--block" data-reserve-submit><?php linus_e( 'Tisch anfragen' ); ?> <?php echo linus_icon( 'arrow', 20 ); // phpcs:ignore ?></button>
		</form>
	</div>
</section>
