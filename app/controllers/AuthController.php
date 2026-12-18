<?php
declare(strict_types=1);

/**
 * Authentication & Onboarding Controller
 */
final class AuthController extends Controller
{
    public function showLogin(array $params = []): void
    {
        $errors = Flash::consumeErrors();
        $this->render('auth/login', [
            'title'  => 'Sign In — ' . config('app.name', 'MenuQR SaaS'),
            'errors' => $errors,
        ]);
        Flash::clearOldInput();
    }

    public function login(array $params = []): void
    {
        if (!RateLimiter::hit('login')) {
            Flash::error('Too many login attempts. Please wait a few minutes and try again.');
            $this->redirect('/login');
        }

        $input = [
            'email'    => trim((string) ($_POST['email'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
        ];

        $validator = $this->validate($input, [
            'email'    => 'required|email|max:190',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            Flash::setOldInput(['email' => $input['email']]);
            Flash::setErrors($validator->errors());
            $this->redirect('/login');
        }

        $user = User::findByEmail($input['email']);
        if (!$user || !password_verify($input['password'], (string) $user['password_hash'])) {
            AuditLog::record('auth.login_failed', $user ? (int) $user['id'] : null, null, ['email' => $input['email']]);
            Flash::setOldInput(['email' => $input['email']]);
            Flash::error('Invalid email or password.');
            $this->redirect('/login');
        }

        if ($user['status'] !== 'active') {
            Flash::error('Your account is currently ' . $user['status'] . '. Please contact support.');
            $this->redirect('/login');
        }

        RateLimiter::clear('login');
        User::touchLastLogin((int) $user['id']);
        Auth::login($user);
        Flash::clearOldInput();

        AuditLog::record(
            'auth.login',
            (int) $user['id'],
            $user['restaurant_id'] !== null ? (int) $user['restaurant_id'] : null
        );

        $intended = Session::get('_intended_url');
        Session::remove('_intended_url');

        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            $this->redirect($intended);
        }

        if ($user['role'] === 'super_admin') {
            $this->redirect('/admin');
        }

        $this->redirect('/app');
    }

    public function showSignup(array $params = []): void
    {
        $errors = Flash::consumeErrors();
        $this->render('auth/signup', [
            'title'  => 'Start 14-Day Free Trial — ' . config('app.name', 'MenuQR SaaS'),
            'errors' => $errors,
        ]);
        Flash::clearOldInput();
    }

    public function signup(array $params = []): void
    {
        if (!RateLimiter::hit('signup')) {
            Flash::error('Too many signup attempts from your IP. Please try again later.');
            $this->redirect('/signup');
        }

        $input = [
            'name'                  => trim((string) ($_POST['name'] ?? '')),
            'restaurant_name'       => trim((string) ($_POST['restaurant_name'] ?? '')),
            'email'                 => mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8'),
            'phone'                 => trim((string) ($_POST['phone'] ?? '')),
            'password'              => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];

        $validator = $this->validate($input, [
            'name'            => 'required|min:2|max:120',
            'restaurant_name' => 'required|min:2|max:150',
            'email'           => 'required|email|max:190',
            'phone'           => 'required|phone',
            'password'        => 'required|min:8|max:72|confirmed',
        ], [
            'restaurant_name' => 'Restaurant name',
        ]);

        if ($validator->fails()) {
            Flash::setOldInput($input);
            Flash::setErrors($validator->errors());
            $this->redirect('/signup');
        }

        if (User::emailExists($input['email'])) {
            Flash::setOldInput($input);
            Flash::setErrors(['email' => 'An account with this email already exists. Please sign in.']);
            $this->redirect('/signup');
        }

        $trialDays = $this->getTrialDays();

        try {
            Database::beginTransaction();

            $userId = User::create([
                'name'              => $input['name'],
                'email'             => $input['email'],
                'phone'             => $input['phone'],
                'password'          => $input['password'],
                'role'              => 'owner',
                'email_verified_at' => $this->isEmailVerificationRequired() ? null : date('Y-m-d H:i:s'),
                'status'            => 'active',
            ]);

            $restaurantId = Restaurant::createWithTrial($userId, $input['restaurant_name'], $input['phone'], $trialDays);
            User::attachRestaurant($userId, $restaurantId);

            Database::commit();
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            app_log('error', 'Signup failed', ['email' => $input['email'], 'error' => $e->getMessage()]);
            Flash::setOldInput($input);
            Flash::error('Could not create your account right now. Please try again.');
            $this->redirect('/signup');
        }

        $user = User::findById($userId);
        if ($user) {
            Auth::login($user);
            User::touchLastLogin($userId);
        }

        Flash::clearOldInput();
        AuditLog::record('auth.signup', $userId, $restaurantId, [
            'restaurant_name' => $input['restaurant_name'],
            'trial_days'      => $trialDays,
        ]);

        Flash::success("Welcome to " . config('app.name', 'MenuQR SaaS') . "! Your {$trialDays}-day free trial is active.");
        $this->redirect('/app');
    }

    public function logout(array $params = []): void
    {
        $userId       = Auth::id();
        $restaurantId = Auth::restaurantId();

        if ($userId !== null) {
            AuditLog::record('auth.logout', $userId, $restaurantId);
        }

        Auth::logout();
        Session::start();
        Flash::success('You have been signed out.');
        $this->redirect('/login');
    }

    public function showForgotPassword(array $params = []): void
    {
        $errors = Flash::consumeErrors();
        $this->render('auth/forgot-password', [
            'title'  => 'Forgot Password — ' . config('app.name', 'MenuQR SaaS'),
            'errors' => $errors,
        ]);
        Flash::clearOldInput();
    }

    public function sendResetLink(array $params = []): void
    {
        if (!RateLimiter::hit('login')) {
            Flash::error('Too many requests. Please wait a few minutes and try again.');
            $this->redirect('/forgot-password');
        }

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $validator = $this->validate(['email' => $email], ['email' => 'required|email|max:190']);

        if ($validator->fails()) {
            Flash::setOldInput(['email' => $email]);
            Flash::setErrors($validator->errors());
            $this->redirect('/forgot-password');
        }

        $user = User::findByEmail($email);
        if ($user && $user['status'] === 'active') {
            $rawToken = PasswordReset::createToken((int) $user['id']);
            $resetUrl = base_url() . '/reset-password?token=' . urlencode($rawToken);

            $html = '<p>Hi ' . e($user['name']) . ',</p>'
                . '<p>We received a request to reset your password. Click the link below (valid for 1 hour):</p>'
                . '<p><a href="' . e($resetUrl) . '">' . e($resetUrl) . '</a></p>'
                . '<p>If you did not request this, you can safely ignore this email.</p>';

            Mailer::send($user['email'], 'Reset Your Password — ' . config('app.name', 'MenuQR SaaS'), $html);
            AuditLog::record('auth.password_reset_requested', (int) $user['id'], $user['restaurant_id'] ? (int) $user['restaurant_id'] : null);
        }

        Flash::clearOldInput();
        $msg = 'If an account with that email exists, a password reset link has been sent (valid for 1 hour).';
        if (config('app.debug', false)) {
            $msg .= ' (Local dev: check storage/logs/mail.log for the reset link.)';
        }
        Flash::info($msg);
        $this->redirect('/forgot-password');
    }

    public function showResetPassword(array $params = []): void
    {
        $token  = trim((string) ($_GET['token'] ?? ''));
        $record = $token !== '' ? PasswordReset::findValidByToken($token) : null;
        $errors = Flash::consumeErrors();

        $this->render('auth/reset-password', [
            'title'   => 'Reset Password — ' . config('app.name', 'MenuQR SaaS'),
            'token'   => $token,
            'isValid' => $record !== null && $record['user_status'] === 'active',
            'errors'  => $errors,
        ]);
    }

    public function resetPassword(array $params = []): void
    {
        $input = [
            'token'                 => trim((string) ($_POST['token'] ?? '')),
            'password'              => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];

        $record = PasswordReset::findValidByToken($input['token']);
        if (!$record || $record['user_status'] !== 'active') {
            Flash::error('This password reset link is invalid or has expired.');
            $this->redirect('/forgot-password');
        }

        $validator = $this->validate($input, [
            'password' => 'required|min:8|max:72|confirmed',
        ]);

        if ($validator->fails()) {
            Flash::setErrors($validator->errors());
            $this->redirect('/reset-password?token=' . urlencode($input['token']));
        }

        $userId = (int) $record['user_id'];
        User::updatePassword($userId, $input['password']);
        PasswordReset::deleteForUser($userId);

        AuditLog::record('auth.password_reset_completed', $userId);
        Flash::success('Your password has been updated. Please sign in with your new password.');
        $this->redirect('/login');
    }

    private function getTrialDays(): int
    {
        try {
            $val = Database::fetchColumn(
                'SELECT value FROM settings WHERE `key` = :k LIMIT 1',
                [':k' => 'trial_days']
            );
            $days = is_numeric($val) ? (int) $val : 14;
            return $days > 0 ? $days : 14;
        } catch (Throwable $e) {
            return 14;
        }
    }

    private function isEmailVerificationRequired(): bool
    {
        try {
            $val = Database::fetchColumn(
                'SELECT value FROM settings WHERE `key` = :k LIMIT 1',
                [':k' => 'require_email_verification']
            );
            return $val === '1';
        } catch (Throwable $e) {
            return false;
        }
    }
}
