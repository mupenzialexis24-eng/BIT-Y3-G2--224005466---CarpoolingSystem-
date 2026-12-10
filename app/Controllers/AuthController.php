<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private User $users) {}

    public function register(): void
    {
        if (is_post()) {
            verify_csrf();
            $username = trim($_POST['username'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'passenger';
            $errors = [];
            if (mb_strlen($username) < 2 || mb_strlen($username) > 60) $errors[] = 'Username must be 2–60 characters.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
            if (strlen($password) < 8) $errors[] = 'Password must contain at least 8 characters.';
            if (!in_array($role, ['driver', 'passenger'], true)) $errors[] = 'Choose a valid account role.';
            if ($this->users->findByEmail($email)) $errors[] = 'That email is already registered.';
            if ($errors) {
                render('auth/register', ['errors' => $errors, 'old' => compact('username', 'email', 'role')]);
                return;
            }
            $id = $this->users->create($username, $email, $password, $role);
            session_regenerate_id(true);
            $_SESSION['user'] = ['user_id' => $id, 'username' => $username, 'email' => $email, 'role' => $role];
            flash('success', 'Your account has been created.');
            redirect('home');
        }
        render('auth/register', ['errors' => [], 'old' => []]);
    }

    public function login(): void
    {
        if (is_post()) {
            verify_csrf();
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            $user = $this->users->findByEmail($email);
            if (!$user || !password_verify($password, $user['password_hash'])) {
                render('auth/login', ['error' => 'Email or password is incorrect.']);
                return;
            }
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => (int)$user['user_id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            flash('success', 'Welcome back, ' . $user['username'] . '!');
            redirect('home');
        }
        render('auth/login', ['error' => null]);
    }

    public function logout(): void
    {
        if (!is_post()) {
            http_response_code(405);
            exit('Method not allowed.');
        }
        verify_csrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('home');
    }
}
