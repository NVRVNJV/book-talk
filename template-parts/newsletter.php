<?php if ( ! defined( 'ABSPATH' ) ) { exit; } $notice = book_talk_notice( 'btf_newsletter' ); ?>
<aside class="newsletter" id="newsletter" aria-labelledby="newsletter-title">
    <h2 id="newsletter-title"><span class="heading-highlight">No te pierdas la próxima lectura</span></h2>
    <p class="newsletter-copy">Sumate al newsletter y recibí el libro del próximo mes y la fecha del encuentro.</p>
    <form class="newsletter-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <div class="newsletter-field"><label class="visually-hidden" for="newsletter-email">Tu email</label><input id="newsletter-email" name="email" type="email" autocomplete="email" placeholder="Tu email" maxlength="100" aria-describedby="newsletter-note" required></div>
        <input type="hidden" name="action" value="btf_subscribe">
        <input type="hidden" name="post_id" value="<?php echo absint( get_the_ID() ); ?>">
        <?php wp_nonce_field( 'btf_newsletter', 'btf_nonce', false ); ?>
        <button class="newsletter-submit" type="submit">Quiero sumarme</button>
    </form>
    <p class="newsletter-note" id="newsletter-note">Confirmá tu suscripción por email. Podés darte de baja cuando quieras.<?php if ( get_privacy_policy_url() ) : ?> <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Privacidad</a>.<?php endif; ?></p>
    <?php if ( $notice ) : ?><p class="newsletter-status" role="status"><?php echo esc_html( $notice ); ?></p><?php endif; ?>
</aside>

