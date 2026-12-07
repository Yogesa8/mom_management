<?php
/* Login with mobile number and PIN. Checked in api/auth.php */
defined('APP') or exit;
?>
<main class="login">
    <span class="logo big"><?= mb_substr(APP_NAME, 0, 1) ?></span>
    <h1><?= APP_NAME ?></h1>
    <p class="muted">Apne hisaab mein login karo</p>

    <form data-api="auth.php" data-next="<?= url('overview') ?>">
        <input type="hidden" name="action" value="login">
        <label class="field">
            <span>Mobile number</span>
            <span class="amount-input"><span>+91</span>
                <input type="tel" inputmode="numeric" name="mobile" pattern="[0-9]{10}" maxlength="10" title="10 number ka mobile"
                       autocomplete="username" placeholder="10 digit number" required></span>
        </label>
        <div class="field">
            <label for="loginPin">PIN</label>
            <?= pin_input('loginPin') ?>
        </div>

        <p class="form-error" role="alert" data-error hidden></p>
        <button class="button">Login</button>
    </form>
    <?php install_button(); ?>
</main>
