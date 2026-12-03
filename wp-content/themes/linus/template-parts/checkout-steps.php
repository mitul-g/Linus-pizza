<?php
/**
 * Three-step progress indicator: Auswahl → Kasse → Fertig.
 *
 * @var array $args { step: int }
 */

defined( 'ABSPATH' ) || exit;

$current = (int) ( $args['step'] ?? 2 );
$steps   = array_map( 'linus_t', array( 1 => 'Auswahl', 2 => 'Kasse', 3 => 'Bestätigt' ) );
?>
<ol class="steps" aria-label="<?php echo esc_attr( linus_t( 'Bestellschritte' ) ); ?>">
	<?php foreach ( $steps as $num => $label ) : ?>
		<li class="steps__item<?php echo $num < $current ? ' is-done' : ''; ?><?php echo $num === $current ? ' is-current' : ''; ?>"<?php echo $num === $current ? ' aria-current="step"' : ''; ?>>
			<?php if ( 1 === $num && $current < 3 ) : ?>
				<a href="<?php echo esc_url( home_url( '/#menu' ) ); ?>"><span class="steps__num"><?php echo linus_icon( 'check', 14 ); // phpcs:ignore ?></span><?php echo esc_html( $label ); ?></a>
			<?php else : ?>
				<span class="steps__num"><?php echo $num < $current ? linus_icon( 'check', 14 ) : (int) $num; // phpcs:ignore ?></span><?php echo esc_html( $label ); ?>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ol>
