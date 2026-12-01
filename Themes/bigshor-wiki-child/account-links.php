      <?php if (is_user_logged_in()) : ?>
        <a href="<?php echo esc_url(home_url('/my-account/')); ?>">My account</a>
        <a href="<?php echo esc_url(home_url('/my-watchlist/')); ?>">Watchlist</a>
        <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Log out</a>
      <?php else : ?>
        <a href="<?php echo esc_url(home_url('/register/')); ?>">Create account</a>
        <a href="<?php echo esc_url(home_url('/login/')); ?>">Log in</a>
      <?php endif; ?>
