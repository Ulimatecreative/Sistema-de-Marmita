<?php
declare(strict_types=1);

final class AuthController
{
    private Admin $admins;
    private AccessLog $logs;
    private PasswordReset $resets;
    private SecurityRateLimit $rateLimit;

    public function __construct(PDO $db)
    {
        $this->admins = new Admin($db); $this->logs = new AccessLog($db); $this->resets = new PasswordReset($db); $this->rateLimit = new SecurityRateLimit($db);
    }

    public function login(): void
    {
        if (admin_user()) redirect('admin');
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf($_POST['_csrf'] ?? null)) { $error = 'Sessão expirada. Tente novamente.'; }
            else {
                $email = trim((string) ($_POST['email'] ?? '')); $admin = $this->admins->findByEmail($email);
                if ($admin && password_verify((string) ($_POST['password'] ?? ''), $admin['password_hash'])) {
                    session_regenerate_id(true); $_SESSION['admin_user'] = ['id' => (int) $admin['id'], 'name' => $admin['name'], 'email' => $admin['email']]; $_SESSION['admin_last_activity'] = time();
                    $this->logs->record((int) $admin['id'], 'login', $admin['email']); redirect('admin');
                }
                $this->logs->record(null, 'login_failed', $email); $error = 'E-mail ou senha inválidos.';
            }
        }
        render('auth/login', compact('error'));
    }

    public function forgot(): void
    {
        $message = null; $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf($_POST['_csrf'] ?? null)) $error = 'Sessão expirada. Tente novamente.';
            else {
                $email = trim((string) ($_POST['email'] ?? '')); $admin = $this->admins->findByEmail($email);
                if (!$this->rateLimit->allow('password-reset:ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')) || !$this->rateLimit->allow('password-reset:email:' . strtolower($email))) {
                    $message = 'Se o e-mail estiver cadastrado, as instruções de recuperação serão enviadas.';
                    render('auth/forgot', compact('message', 'error')); return;
                }
                if ($admin) { $token = bin2hex(random_bytes(32)); $this->resets->create((int) $admin['id'], $token); (new Mailer())->sendPasswordReset($admin['email'], $admin['name'], url('reset-password?token=' . $token)); }
                $message = 'Se o e-mail estiver cadastrado, as instruções de recuperação serão enviadas.';
            }
        }
        render('auth/forgot', compact('message', 'error'));
    }

    public function reset(): void
    {
        $token = (string) ($_GET['token'] ?? $_POST['token'] ?? ''); $reset = $this->resets->findValid($token); $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf($_POST['_csrf'] ?? null)) $error = 'Sessão expirada. Tente novamente.';
            elseif (!$reset || strlen((string) ($_POST['password'] ?? '')) < 8 || $_POST['password'] !== ($_POST['password_confirmation'] ?? '')) $error = 'Confira o token e informe senhas iguais com pelo menos 8 caracteres.';
            else { $this->admins->updatePassword((int) $reset['admin_user_id'], (string) $_POST['password']); $this->resets->consume((int) $reset['id']); flash('success', 'Senha alterada. Faça login.'); redirect('login'); }
        }
        render('auth/reset', compact('token', 'error'));
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { if (admin_user()) render('auth/logout'); else redirect('login'); return; }
        if (!verify_csrf($_POST['_csrf'] ?? null)) { redirect(admin_user() ? 'admin' : 'login'); }
        $user = admin_user();
        if ($user) $this->logs->record((int) $user['id'], 'logout', $user['email']);
        $_SESSION = []; session_destroy(); redirect('login');
    }
}
