<?php
/**
 * @author wpWax
 * @since 7.8.3
 * @version 8.0.6
 */
use \Directorist\Helper;
// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, 
// WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
$user_email = isset( $_GET['user'] ) ? sanitize_email( wp_unslash( base64_decode( $_GET['user'] ) ) ) : '';
$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
$registration_success = false;
if ( ! empty( $_GET['registration_status'] ) ) {
 $active_form = 'signin';
 $registration_success = true;
}
?>
<div class="directorist-w-100">
 <div class="<?php Helper::directorist_container_fluid(); ?>">
 <div class="<?php Helper::directorist_row(); ?>">
 <div class="directorist-col-md-6 directorist-offset-md-3 directorist-login-wrapper directorist-authentication active">
 <div class="atbdp_login_form_shortcode directorist-authentication__form">
 <!-- === ЛОГОТИП И НАДПИСЬ === -->
 <div class="directorist-authentication__logo" style="text-align: center; margin-bottom: 40px; margin-top: -80px;">
 <a href="<?php echo esc_url( home_url('/') ); ?>" class="logo-auth">
 <span class="logo-informa">informa.</span><span class="logo-by">by</span>
 </a>
 </div>
 <div class="directorist-authentication__form__toggle-area" style="text-align: center; margin-bottom: 40px; font-weight: 700; font-size: 1.1rem; color: #00bfff;">
 Войдите или<a href="<?php echo esc_url( ATBDP_Permalink::get_registration_page_link() ); ?>">зарегистрируйтесь</a>
</div>
 <!-- === КОНЕЦ ЛОГОТИПА === -->
 <?php if ( $registration_success ) : ?>
 <p style="padding: 20px" class="alert-success directorist-alert directorist-alert-success">
 <span>Регистрация завершена. Пожалуйста, проверьте свою электронную почту для подтверждения или войдите здесь.</span>
 </p>
 <?php endif; ?>
 <?php if ( directorist_is_email_verification_enabled() && ! empty( $_GET['verification'] ) && is_email( $user_email ) ) : ?>
 <p class="directorist-alert directorist-alert-success"><span>
 <?php
 $send_confirm_mail_url = add_query_arg(
 [
 'action' => 'directorist_send_confirmation_email',
 'user' => $user_email,
 'directorist_nonce' => wp_create_nonce( 'directorist_nonce' ),
 ], admin_url( 'admin-ajax.php' ) 
 );
 echo wp_kses( sprintf( "Спасибо за регистрацию! Чтобы завершить регистрацию, подтвердите свой адрес электронной почты, перейдя по ссылке, которую мы отправили вам на email.<br><br>Если вы не нашли письмо с подтверждением, проверьте папку «Спам». Если письмо всё ещё не пришло, нажмите <a href='%s'>Отправить письмо повторно</a>.", esc_url( $send_confirm_mail_url ) ), [ 'a' => [ 'href' => [] ], 'br' => [] ] );
 ?>
 </span></p>
 <?php endif; ?>
 <?php if ( directorist_is_email_verification_enabled() && ! empty( $_GET['send_verification_email'] ) ) : ?>
 <p class="directorist-alert directorist-alert-success"><span>
 <?php echo wp_kses( "Спасибо за запрос нового письма с подтверждением. Пожалуйста, проверьте свой почтовый ящик и подтвердите регистрацию.<br><br>Если письмо не пришло, проверьте папку «Спам». Если проблема остаётся, свяжитесь с администрацией сайта.", [ 'br' => [] ] ); ?>
 </span></p>
 <?php endif; ?>
 <?php
 // Обработка восстановления пароля
 if ( is_email( $user_email ) && ! empty( $key ) ) {
 $user = get_user_by( 'email', $user_email );
 if ( ! $user ) { ?>
 <p class="directorist-alert directorist-alert-danger">
 Пользователь не найден.
 </p>
 <?php } else {
 $is_valid_password_reset_key = check_password_reset_key( $key, $user->user_login );
 if ( is_wp_error( $is_valid_password_reset_key ) ) {
 ?><p class="directorist-alert directorist-alert-danger">
 <?php echo $is_valid_password_reset_key->get_error_message(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
 </p><?php
 } else {
 if ( ! empty( $_POST['directorist_reset_password'] ) && directorist_verify_nonce( 'directorist-reset-password-nonce', 'reset_password' ) ) {
 $password_1 = isset( $_POST['password_1'] ) ? $_POST['password_1'] : ''; // phpcs:ignore
 $password_2 = isset( $_POST['password_2'] ) ? $_POST['password_2'] : ''; // phpcs:ignore
 if ( empty( $password_1 ) || empty( $password_2 ) ) : ?>
 <p class="atbd_reset_warning directorist-alert directorist-alert-danger">Пароли не могут быть пустыми.</p>
 <?php elseif ( $password_1 !== $password_2 ) : ?>
 <p class="atbd_reset_error directorist-alert directorist-alert-danger">Пароли не совпадают!</p>
 <?php else :
 wp_set_password( $password_2, $user->ID );
 delete_user_meta( $user->ID, 'directorist_user_email_unverified' );
 ?>
 <p class="atbd_reset_success directorist-alert directorist-alert-success">
 <?php 
 echo wp_kses(
 sprintf(
 'Пароль успешно изменён. Пожалуйста, <a href="%s">войдите в аккаунт</a>.',
 esc_url( ATBDP_Permalink::get_signin_signup_page_link() )
 ), [ 'a' => [ 'href' => [] ] ]
 );
 ?>
 </p>
 <?php endif;
 }
 if ( ! empty( $_GET['password_reset'] ) ) {
 include ATBDP_DIR . 'templates/account/password-reset-form.php';
 }
 if ( ! empty( $_GET['confirm_mail'] ) ) {
 delete_user_meta( $user->ID, 'directorist_user_email_unverified' );
 ATBDP()->email->custom_wp_new_user_notification_email( $user->ID );
 ?>
 <div class="directorist-alert directorist-alert-success">
 <?php echo wp_kses(
 sprintf(
 'Подтверждение email прошло успешно. Пожалуйста, <a href="%s">войдите в аккаунт</a>.',
 esc_url( ATBDP_Permalink::get_signin_signup_page_link() )
 ), [ 'a' => [ 'href' => [] ] ] 
 ); ?>
 </div>
 <?php
 }
 }
 }
 } else { ?>
 <!-- Форма входа с плавающими label -->
 <form action="#" id="directorist__authentication__login" method="POST" class="directorist__authentication__signin">
 <!-- Поле: Логин или Email -->
 <div class="directorist-form-group directorist-mb-15" style="position: relative; margin-bottom: 20px;">
 <input type="text"
 class="directorist-form-element"
 id="username"
 name="username"
 placeholder=" "
 style="width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 6px; background: #fff; color: #000; box-sizing: border-box;"
 />
 <label for="username">
 <?php echo esc_html( $log_username ?? 'Имя пользователя или email' ); ?>
 </label>
 </div>
 <!-- Поле: Пароль -->
<div class="directorist-form-group directorist-mb-15" style="position: relative; margin-bottom: 20px;">
 <input type="password"
 id="password"
 name="password"
 class="directorist-form-element"
 placeholder=" "
 autocomplete="off"
 style="width: 100%; padding: 12px 40px 12px 15px; border: 1px solid #ddd; border-radius: 6px; background: #fff; color: #000; box-sizing: border-box;"
 />
 <label for="password">
 <?php echo esc_html( $log_password ?? 'Пароль' ); ?>
 </label>
 <span class="directorist-password-group-toggle"
 style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; display: flex; align-items: center;"
 onclick="togglePasswordVisibility('password')">
 <svg class="directorist-eye-open" xmlns="http://www.w3.org" width="22" height="22" fill="none" viewBox="0 0 24 24" style="display: block;">
 <path stroke="#888" stroke-width="2" stroke-linecap="round" d="M3 3l18 18""")/>>
 <path stroke="#888" stroke-width="2" d="M1.5 12S5.5 5.5 12 5.5 22.5 12 22.5 12 18.5 18.5 12 18.5 1.5 12 1.5 12Z""")/>>
 <circle cx="12" cy="12" r="3.5" stroke="#888" stroke-width="2""")/>>
 </svg>
 <svg class="directorist-eye-closed" xmlns="http://www.w3.org" width="22" height="22" fill="none" viewBox="0 0 24 24" style="display: none;">
 <path stroke="#888" stroke-width="2" d="M1.5 12S5.5 5.5 12 5.5 22.5 12 22.5 12 18.5 18.5 12 18.5 1.5 12 1.5 12Z""")/>>
 <circle cx="12" cy="12" r="3.5" stroke="#888" stroke-width="2""")/>>
 </svg>
 </span>
</div>
 <div class="directorist-authentication__form__actions">
 <?php if ( ! empty( $display_rememberme ) && 'yes' == $display_rememberme ) :?>
 <div class="keep_signed directorist-checkbox">
 <input type="checkbox" id="directorist_login_keep_signed_in" value="1" name="keep_signed_in" />
 <label for="directorist_login_keep_signed_in" class="directorist-checkbox__label not_empty">
 <?php echo esc_html( $rememberme_label ?? 'Запомнить меня' ); ?>
 </label>
 </div>
 <?php endif; ?>
 
 <!-- ССЫЛКА "ЗАБЫЛИ ПАРОЛЬ?" ОСТАЕТСЯ ВИДИМОЙ -->
 <?php if ( ! empty( $display_recpass ) && 'yes' == $display_recpass ) :
 $output = sprintf( "<a href='' class='atbdp_recovery_pass'>%s</a>", $recpass_text ?? 'Забыли пароль?' );
 echo wp_kses_post( $output );
 endif; ?>
 </div>

 <!-- Добавляем inline style display: flex для выравнивания кнопок Войти и Восстановить -->
 <div class="directorist-form-group atbd_login_btn_wrapper directorist-mb-15 directorist-authentication__form__btn-wrapper" style="display: flex;">
 <!-- Добавляем ID main-login-btn -->
 <button id="main-login-btn" class="directorist-btn directorist-btn-block directorist-authentication__form__btn" type="submit" value="<?php echo esc_attr( $log_button ?? 'Войти' ); ?>" name="submit" aria-label="Кнопка входа">
 <?php echo esc_html( $log_button ?? 'Войти' ); ?>
 </button>
 <?php wp_nonce_field( 'ajax-login-nonce', 'security' );?>
 </div>
 <!-- ВАЖНО: Поле статуса для вывода ваших ошибок и сообщения об успехе -->
 <p class="status" style="min-height: 1.5em;">
    <?php 
    if ( ! empty( $error ) ) echo '<span class="directorist-alert directorist-alert-danger" style="display:block;">' . $error . '</span>';
    if ( ! empty( $success ) ) echo '<span style="color: green; font-weight: bold;">' . $success . '</span>';
    ?>
 </p>

 <!-- Необходимые скрытые поля -->
 <?php if ( ! empty( $display_recpass ) && 'yes' == $display_recpass ) : ?>
         <input type="hidden" value="<?php echo esc_attr( wp_create_nonce( directorist_get_nonce_key() ) ); ?>" name="directorist_nonce">
 <?php endif; ?>

 </form>
 <div class="atbd_social_login">
 <?php do_action( 'atbdp_before_login_form_end' );?>
 </div>
 <?php
 // Обработка запроса на восстановление пароля (Остается для обработки POST запросов от JS)
 $error = '';
 $success = '';
 if ( isset( $_POST['action'] ) && 'reset' === $_POST['action'] && directorist_verify_nonce() ) :
 $email = isset( $_POST['user_login'] ) ? sanitize_email( wp_unslash( $_POST['user_login'] ) ) : '';
 if ( empty( $email ) ) {
 $error = 'Email не может быть пустым.';
 } elseif ( ! is_email( $email ) ) {
 $error = 'Неверный адрес электронной почты.';
 } elseif ( ! email_exists( $email ) ) {
 $error = 'Пользователь с таким email не зарегистрирован.';
 } else {
 $user = get_user_by( 'email', $email );
 $subject = sprintf( '[%s] Сброс пароля', get_option( 'blogname', 'display' ) );
 $title = 'Запрос на сброс пароля';
 $site_name = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
 $message = sprintf(
 'Запрошен сброс пароля для следующего аккаунта:
 <strong>Сайт:</strong> %1$s
 <strong>Имя пользователя:</strong> %2$s
 Чтобы сбросить пароль, перейдите по ссылке: <a href="%3$s">Сбросить пароль</a>.<br>
 Если вы не запрашивали это действие — просто проигнорируйте это письмо.',
 $site_name,
 $user->user_login,
 esc_url( directorist_password_reset_url( $user, true ) )
 );
 $message = atbdp_email_html( $title, nl2br( $message ) );
 $headers[] = 'Content-Type: text/html; charset=UTF-8';
 $mail = wp_mail( $email, $subject, $message, $headers );
 if ( $mail ) {
 $success = 'На указанный Вами E-mail отправлено письмо с ссылкой для восстановления пароля.';
 } else {
 $error = 'Не удалось отправить письмо.';
 }
 }
 if ( ! empty( $error ) ) {
 echo '<div class="message"><p class="error directorist-alert directorist-alert-danger">' . wp_kses( sprintf( '<strong>ОШИБКА:</strong> %s', esc_html( $error ) ), [ 'strong' => [] ] ) . '</p></div>';
 }
 if ( ! empty( $success ) ) {
 echo '<div class="error_login"><p class="success directorist-alert directorist-alert-success">' . esc_html( $success ) . '</p></div>';
 }
 endif; ?>

<!-- Модальное окно восстановления пароля - можно оставить скрытым -->
 <div id="recover-pass-modal" style="display:none;" class="directorist-mt-15 directorist-authentication__form__recover-pass-modal">
    <!-- Форма внутри модального окна остается невидимой -->
 </div>
 <?php }; ?>
 </div><!-- /.atbdp_login_form_shortcode -->
 </div>
 </div>
 </div>
</div>
<!-- Стили для плавающих label -->
<style>
/* Ваши оригинальные стили из PDF 0.1.11 - 0.1.13 */
.directorist-form-element + label { position: absolute; left: 12px; top: 12px; color: #888; pointer-events: none; background: #fff; padding: 0 5px; transition: all 0.2s ease; font-size: 14px; }
.directorist-form-element:focus + label, .directorist-form-element:not(:placeholder-shown) + label { top: -12px !important; left: 10px !important; font-size: 12px !important; color: #3C76C7 !important; font-weight: 600 !important; background: #fff; padding: 0 5px; }
.directorist-form-element:focus { border-color: #3C76C7 !important; outline: none; }
.directorist-authentication__form { background-color: unset; -webkit-box-shadow: none; box-shadow: none; padding: 30px 40px; } 
.directorist-authentication__form__toggle-area a { color: #fff; text-decoration: none; font-weight: 700; }
.directorist-authentication__form__toggle-area a:hover { color: #00bfff; }
.directorist-authentication__form .directorist-form-group>label { position: absolute; left: 12px; top: 12px; color: #888; pointer-events: none; background: #fff; padding: 0 5px; transition: all 0.2s ease; font-size: 14px; }
.logo-auth { text-decoration: none; font-weight: 700; font-size: 2rem; }
.logo-auth:hover .logo-informa, .logo-auth:hover .logo-by { color: #fff; }
.logo-informa { color: #00FA9A; }
.logo-by { color: #8A2BE2; }
/* Расстояние между буквами и точками в полях */
.directorist-form-element { letter-spacing: 1.5px !important; }
@media (max-width: 480px) { .directorist-form-element { letter-spacing: 1.2px !important; } }
@media only screen and (max-width:480px) { .directorist-authentication__form .directorist-form-group>label { font-size: 12px; } .directorist-authentication__form { padding: 5px 5px; } .directorist-authentication__form__actions a { width: 100%; } .directorist-form-element:focus + label, .directorist-form-element:not(:placeholder-shown) + label { font-size: 11px !important; } .directorist-authentication__logo:hover { color:#fff; } }
</style>
<script>
/* 
 * Встроенный JS из вашего кода.
 * Recovery toggle функционал больше не нужен.
 */
(function() {
 'use strict';
 // === 2. Управление плавающими label'ами ===
 function initFloatingLabels() {
 const floatInputs = document.querySelectorAll('.directorist-form-element[placeholder=" "]');
 floatInputs.forEach(function(input) {
 const label = input.nextElementSibling;
 if (label && label.tagName === 'LABEL') {
 const updateLabel = function() {
 if (input.value || document.activeElement === input) {
 label.classList.add('directorist-float-active');
 } else {
 label.classList.remove('directorist-float-active');
 }
 };
 input.addEventListener('input', updateLabel);
 input.addEventListener('focus', updateLabel);
 input.addEventListener('blur', updateLabel);
 updateLabel(); // init state
 }
 });
 }
 // === Запуск при загрузке DOM ===
 document.addEventListener('DOMContentLoaded', function () {
 initFloatingLabels();
 });
})();
</script>
