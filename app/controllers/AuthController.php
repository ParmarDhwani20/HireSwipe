<?php
class AuthController
{
    const OTP_MINUTES = 5;
    const OTP_TRIES   = 5;

    /** Public front page with the 3D scroll story. */
    public function welcome(): void
    {
        View::page('public/welcome', [], '', 'landing');
    }

    public function signUp(): void
    {
        $old = ['email' => post('email'), 'phone' => post('phone')];
        $errors = [];
        if (isPost()) {
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if (!ProfileFields::isEmail($old['email'])) {
                $errors['email'] = t('invalid_email');
            } elseif (User::byEmail($old['email'])) {
                $errors['email'] = t('email_taken');
            }
            if (!ProfileFields::isPhone($old['phone'])) {
                $errors['phone'] = t('invalid_phone');
            }
            // bcrypt only reads the first 72 bytes, so longer passwords are refused
            if (trim($password) === '' || strlen($password) > 72) {
                $errors['password'] = t('invalid_password');
            } elseif ($password !== ($_POST['confirm'] ?? '')) {
                $errors['confirm'] = t('invalid_confirm');
            }
            if (!$errors) {
                try {
                    $id = User::create([
                        'email'         => $old['email'],
                        'phone'         => $old['phone'],
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ]);
                } catch (PDOException $e) {
                    if ((int) ($e->errorInfo[1] ?? 0) !== 1062) { // 1062 = duplicate email
                        throw $e;
                    }
                    $errors['email'] = t('email_taken');
                }
            }
            if (!$errors) {
                $_SESSION['verify_user'] = $id;
                $_SESSION['last_email']  = $old['email'];
                redirect('phone');
            }
        }
        View::page('auth/signup', compact('old', 'errors'), 'Create account', 'auth');
    }

    public function signIn(): void
    {
        $email = post('email') ?: ($_SESSION['last_email'] ?? '');
        $error = null;
        if (isPost()) {
            $user = User::byEmail(post('email'));
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            // Always run password_verify, so the reply time does not reveal which emails exist
            $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
            if (password_verify($password, $hash) && $user && $user['password_hash'] && !$user['is_deleted']) {
                Auth::login($user['id']);
                redirect('home'); // index.php applies rule A4 from here
            }
            $error = t('login_failed');
        }
        View::page('auth/signin', compact('email', 'error'), 'Sign in', 'auth');
    }

    public function signOut(): void
    {
        Auth::logout();
        flash(t('signed_out'));
        redirect('signin');
    }

    // ------------------------------------------------ phone check with a test OTP (A6)

    private function verifyUser(): array
    {
        $user = Auth::user() ?? (isset($_SESSION['verify_user']) ? User::find($_SESSION['verify_user']) : null);
        if (!$user) {
            redirect('signin');
        }
        return $user;
    }

    public function phone(): void
    {
        $user  = $this->verifyUser();
        $phone = isPost() ? post('phone') : (string) $user['phone'];
        $error = null;
        if (isPost()) {
            if (ProfileFields::isPhone($phone)) {
                $code = (string) random_int(100000, 999999);
                $_SESSION['otp'] = [
                    'hash' => password_hash($code, PASSWORD_DEFAULT), 'phone' => $phone,
                    'until' => time() + self::OTP_MINUTES * 60, 'tries' => 0,
                    // Test mode only: a real SMS service will send the code instead
                    'show' => config('otp_test_mode') ? $code : null,
                ];
                redirect('otp');
            }
            $error = t('invalid_phone');
        }
        View::page('auth/phone', compact('phone', 'error') + ['art' => 'phone'], 'Verify phone', 'auth');
    }

    public function otp(): void
    {
        $user = $this->verifyUser();
        $otp  = $_SESSION['otp'] ?? null;
        if (!$otp) {
            redirect('phone');
        }
        $error = null;
        if (isPost()) {
            $_SESSION['otp']['tries']++;
            $valid = $otp['tries'] < self::OTP_TRIES && time() <= $otp['until'];
            if ($valid && password_verify(post('otp'), $otp['hash'])) {
                Database::run('UPDATE users SET phone = ?, phone_verified_at = CURRENT_TIMESTAMP WHERE id = ?', [$otp['phone'], $user['id']]);
                unset($_SESSION['otp'], $_SESSION['verify_user']);
                flash(t('phone_verified') . (Auth::user() ? '' : ' ' . t('account_created')));
                redirect(Auth::user() ? 'profile' : 'signin');
            }
            $error = t('invalid_otp');
        }
        View::page('auth/otp', compact('otp', 'error') + ['art' => 'shield'], 'Enter code', 'auth');
    }

    // ------------------------------------------------ Google (A7)

    public function google(): void
    {
        $g = config('google');
        if (!$g['client_id'] || !$g['client_secret']) {
            flash(t('google_off'), 'error');
            redirect('signin');
        }
        $_SESSION['google_state'] = bin2hex(random_bytes(16));
        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id'     => $g['client_id'],
            'redirect_uri'  => $g['redirect_uri'],
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $_SESSION['google_state'],
            'prompt'        => 'select_account',
        ]));
        exit;
    }

    public function googleCallback(): void
    {
        $g     = config('google');
        $state = $_SESSION['google_state'] ?? '';
        unset($_SESSION['google_state']);
        $info = null;
        if ($state !== '' && hash_equals($state, query('state')) && query('code') !== '') {
            $token = $this->http('https://oauth2.googleapis.com/token', [
                'code' => query('code'), 'client_id' => $g['client_id'], 'client_secret' => $g['client_secret'],
                'redirect_uri' => $g['redirect_uri'], 'grant_type' => 'authorization_code',
            ]);
            if (!empty($token['access_token'])) {
                $info = $this->http('https://openidconnect.googleapis.com/v1/userinfo', null, $token['access_token']);
            }
        }
        if (empty($info['sub']) || empty($info['email']) || empty($info['email_verified'])) {
            flash(t('google_failed'), 'error');
            redirect('signin');
        }
        $user = Database::row('SELECT * FROM users WHERE google_id = ?', [$info['sub']]) ?? User::byEmail($info['email']);
        if ($user && $user['is_deleted']) {
            flash(t('google_failed'), 'error');
            redirect('signin');
        }
        if ($user) {
            Database::update('users', ['google_id' => $info['sub']], $user['id']);
            $id = (int) $user['id'];
        } else {
            $id = User::create([
                'email'       => $info['email'],
                'first_name'  => mb_substr($info['given_name'] ?? '', 0, 100),
                'last_name'   => mb_substr($info['family_name'] ?? '', 0, 100),
                'auth_method' => 'google',
                'google_id'   => $info['sub'],
            ]);
        }
        Auth::login($id);
        redirect('home');
    }

    private function http(string $url, ?array $form, string $token = ''): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        if ($form) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
        }
        if ($token) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $token"]);
        }
        $body = curl_exec($ch);
        if ($body === false) {
            error_log('Google sign-in: ' . curl_error($ch));
            return null;
        }
        return json_decode($body, true);
    }
}
