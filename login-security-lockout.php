<?php
/**
 * Plugin Name: Directorist Unified Security & Restore
 * Description: Единая блокировка (3 попытки) + Динамическая кнопка Восстановить.
 */

if (!defined('ABSPATH')) exit;

define('DIR_MAX_ATTEMPTS', 3);
define('DIR_LOCKOUT_HOURS', 24);

function dir_get_client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function dir_get_lockout_key() {
    return 'dir_lock_' . md5(dir_get_client_ip());
}

// === ЛОГИКА СЧЕТЧИКА И БЛОКИРОВКИ ===
add_filter('authenticate', 'dir_unified_security_logic', 45, 3);

function dir_unified_security_logic($user, $username, $password) {
    if (empty($username) && empty($password)) return $user;
    $lockout_key = dir_get_lockout_key();
    $data = get_option($lockout_key, ['attempts' => 0, 'locked_until' => 0]);
    $now = time();

    if ($data['locked_until'] > $now) {
        return new WP_Error('locked', 'Вход заблокирован. Возобновите, пожалуйста, попытку позднее.');
    }

    if (is_wp_error($user)) {
        $data['attempts']++;
        update_option($lockout_key, $data, false);

        if ($data['attempts'] >= DIR_MAX_ATTEMPTS) {
            $data['locked_until'] = $now + (DIR_LOCKOUT_HOURS * HOUR_IN_SECONDS);
            update_option($lockout_key, $data, false);
            return new WP_Error('locked', 'Вход заблокирован. Возобновите, пожалуйста, попытку позднее.');
        }

        if ($data['attempts'] == 2) {
            $current_err = 'Некорректный запрос.';
            $msg = $current_err . '<br><span style="color:#d63638;">После третьей неверной попытки будете заблокированы на сутки.</span>';
            return new WP_Error('warning', $msg);
        }
        
        return new WP_Error('invalid', 'Некорректный запрос.');
    }

    delete_option($lockout_key);
    return $user;
}

// === AJAX обработчик для проверки существования email ===
add_action('wp_ajax_nopriv_check_email_exists', 'check_email_exists');
add_action('wp_ajax_check_email_exists', 'check_email_exists');

function check_email_exists() {
    $email = isset($_POST['user_login']) ? sanitize_email($_POST['user_login']) : '';
    $user_exists = email_exists($email) || username_exists($email);
    wp_send_json_success(['exists' => $user_exists]);
}


// === JS ДЛЯ УПРАВЛЕНИЯ КНОПКАМИ И ПЕРЕХВАТОМ ССЫЛКИ "ЗАБЫЛИ ПАРОЛЬ?" ===
add_action('wp_footer', function() {
    ?>
    <script>
    (function() {
        // Делаем функцию togglePasswordVisibility глобальной, как в вашем коде
        window.togglePasswordVisibility = function(inputId) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const container = input.closest('.directorist-form-group');
            if (!container) return;
            const eyeOpen = container.querySelector('.directorist-eye-open');
            const eyeClosed = container.querySelector('.directorist-eye-closed');
            if (input.type === 'password') {
                input.type = 'text';
                if (eyeOpen) eyeOpen.style.display = 'none';
                if (eyeClosed) eyeClosed.style.display = 'block';
            } else {
                input.type = 'password';
                if (eyeOpen) eyeOpen.style.display = 'block';
                if (eyeClosed) eyeClosed.style.display = 'none';
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            const userField = document.getElementById('username');
            const loginBtn = document.getElementById('main-login-btn');
            const statusP = document.querySelector('.status');
            const forgotPassLink = document.querySelector('.atbdp_recovery_pass');
            
            if (!userField || !loginBtn || !statusP || !forgotPassLink) return;

            // Создаем кнопку Восстановить (скрытую по умолчанию)
            const restoreBtn = document.createElement('button');
            restoreBtn.type = 'button';
            restoreBtn.innerText = 'Восстановить';
            restoreBtn.className = 'directorist-btn';
            restoreBtn.style.cssText = 'display:none; margin-left:10px; background:#f5f5f5; color:#333; border:1px solid #ccc; flex-grow: 1;';
            
            const btnWrapper = loginBtn.parentNode;
            btnWrapper.style.display = 'flex';
            btnWrapper.style.gap = '10px';
            btnWrapper.appendChild(restoreBtn);

            // Функция отправки запроса для Восстановления (только email известен)
            function sendPasswordResetEmail(email) {
                const nonce = document.querySelector('input[name="directorist_nonce"]')?.value;
                const formDataSend = new FormData();
                formDataSend.append('action', 'reset');
                formDataSend.append('user_login', email);
                formDataSend.append('directorist_nonce', nonce);

                statusP.innerHTML = '<span>Отправка письма...</span>';

                fetch(window.location.href, {
                    method: 'POST',
                    body: formDataSend
                })
                .then(response => response.text())
                .then(html => {
                    if (html.includes('На указанный Вами E-mail отправлено письмо')) {
                        statusP.innerHTML = '<span style="color: green; font-weight: bold;">На указанный Вами E-mail отправлено письмо с ссылкой для восстановления пароля.</span>';
                        restoreBtn.style.display = 'none';
                        // Скрываем стандартную ссылку, чтобы не было дублирования
                        if(forgotPassLink) forgotPassLink.style.display = 'none';
                    } else if (html.includes('Вход заблокирован')) {
                        statusP.innerHTML = '<span style="color:red;">Вход заблокирован. Возобновите, пожалуйста, попытку позднее.</span>';
                    } else {
                         // Если Directorist вернул ошибку, но не заблокировал, покажем ее
                         const tempDiv = document.createElement('div');
                         tempDiv.innerHTML = html;
                         const errorMsg = tempDiv.querySelector('.error');
                         if(errorMsg) {
                             statusP.innerHTML = '<span style="color:red;">' + errorMsg.innerText.replace('ОШИБКА:', '').trim() + '</span>';
                         } else {
                             statusP.innerHTML = '<span style="color:red;">Некорректный запрос.</span>';
                         }
                    }
                });
            }

            // --- ОБРАБОТЧИК КЛИКА НА "НЕ ПОМНЮ ПАРОЛЬ" ---
            forgotPassLink.addEventListener('click', function(e) {
                e.preventDefault(); 
                const emailOrUsername = userField.value.trim();
                
                // Скрываем кнопку "Восстановить", если она была показана ранее
                restoreBtn.style.display = 'none';

                if (!emailOrUsername) {
                    statusP.innerHTML = '<span style="color:red;">Пожалуйста, введите имя пользователя или email.</span>';
                    return;
                }

                statusP.innerHTML = '<span>Проверка данных...</span>';
                
                // AJAX запрос для проверки существования пользователя
                const formDataCheck = new FormData();
                formDataCheck.append('action', 'check_email_exists');
                formDataCheck.append('user_login', emailOrUsername);

                fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                    method: 'POST',
                    body: formDataCheck
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data.exists) {
                        // Email известен. Показываем кнопку "Восстановить"
                        statusP.innerHTML = '<span>Пользователь найден. Нажмите "Восстановить", чтобы получить письмо.</span>';
                        restoreBtn.style.display = 'inline-block';
                    } else {
                        // Email НЕ известен сайту. Выводим ошибку "Некорректный запрос"
                        statusP.innerHTML = '<span style="color:red;">Некорректный запрос.</span>';
                        // Серверная часть (dir_unified_security_logic) посчитает эту попытку ошибкой при следующем запросе.
                    }
                });
            });

            // --- ОБРАБОТЧИК КЛИКА ПО НОВОЙ КНОПКЕ "ВОССТАНОВИТЬ" ---
            restoreBtn.addEventListener('click', function() {
                sendPasswordResetEmail(userField.value.trim());
            });

        });
    })();
    </script>
    <?php
}, 100);
