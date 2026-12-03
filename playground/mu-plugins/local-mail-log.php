<?php
/**
 * Local preview only: WordPress Playground cannot send e-mail, so every wp_mail() is captured
 * here instead and shown under Werkzeuge → E-Mail-Log. Not part of the theme; never upload
 * this file to the live site.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'pre_wp_mail',
	function ( $null, $atts ) {
		$log = (array) get_option( 'linus_mail_log', array() );
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'to'      => is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : $atts['to'],
				'subject' => $atts['subject'],
				'message' => $atts['message'],
				'html'    => false !== stripos( implode( "\n", (array) $atts['headers'] ), 'text/html' ) || false !== strpos( $atts['message'], '<html' ),
			)
		);
		update_option( 'linus_mail_log', array_slice( $log, 0, 50 ), false );
		return true; // Pretend it was sent.
	},
	10,
	2
);

add_action(
	'admin_menu',
	function () {
		add_management_page(
			'E-Mail-Log',
			'E-Mail-Log (lokal)',
			'manage_options',
			'linus-mail-log',
			function () {
				$log  = (array) get_option( 'linus_mail_log', array() );
				$view = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : null; // phpcs:ignore
				echo '<div class="wrap"><h1>E-Mail-Log (lokal)</h1><p>Alle E-Mails, die die Seite verschickt hätte. Neueste zuerst.</p>';
				if ( null !== $view && isset( $log[ $view ] ) ) {
					$m = $log[ $view ];
					printf( '<p><a href="%s">&larr; Zurück</a></p><h2>%s</h2><p>An: %s</p>', esc_url( remove_query_arg( 'view' ) ), esc_html( $m['subject'] ), esc_html( $m['to'] ) );
					if ( $m['html'] ) {
						printf( '<iframe style="width:100%%;height:70vh;background:#fff;border:1px solid #ccc" srcdoc="%s"></iframe>', esc_attr( $m['message'] ) );
					} else {
						echo '<pre style="white-space:pre-wrap;background:#fff;padding:16px;border:1px solid #ccc">' . esc_html( $m['message'] ) . '</pre>';
					}
				} else {
					echo '<table class="widefat striped"><thead><tr><th>Zeit</th><th>An</th><th>Betreff</th></tr></thead><tbody>';
					foreach ( $log as $i => $m ) {
						printf( '<tr><td>%s</td><td>%s</td><td><a href="%s">%s</a></td></tr>', esc_html( wp_date( 'd.m.Y H:i:s', $m['time'] ) ), esc_html( $m['to'] ), esc_url( add_query_arg( 'view', $i ) ), esc_html( $m['subject'] ) );
					}
					if ( ! $log ) {
						echo '<tr><td colspan="3">Noch keine E-Mails.</td></tr>';
					}
					echo '</tbody></table>';
				}
				echo '</div>';
			}
		);
	}
);
