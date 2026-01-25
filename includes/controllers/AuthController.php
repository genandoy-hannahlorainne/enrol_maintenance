<?php
/**
 * Authentication Controller
 * Handles login, logout, and authentication-related operations
 */

class AuthController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db()->pdo();
    }

    /**
     * Handle login form submission
     */
    public function handleLogin(string $username, string $password): array {
        // Validate input
        $validation = $this->validateLoginInput($username, $password);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'message' => $validation['message'],
                'redirect' => null
            ];
        }

        // Attempt login
        $result = loginUser($username, $password);

        if ($result['success']) {
            $redirectTo = $_SESSION['redirect_after_login'] ?? baseUrl();
            unset($_SESSION['redirect_after_login']);

            return [
                'success' => true,
                'message' => 'Login successful',
                'redirect' => $redirectTo
            ];
        }

        return [
            'success' => false,
            'message' => $result['message'],
            'redirect' => null
        ];
    }

    /**
     * Validate login input
     */
    private function validateLoginInput(string $username, string $password): array {
        $username = trim($username);

        if (empty($username)) {
            return [
                'valid' => false,
                'message' => 'Please enter your username or email.'
            ];
        }

        if (empty($password)) {
            return [
                'valid' => false,
                'message' => 'Please enter your password.'
            ];
        }

        if (strlen($username) < 3) {
            return [
                'valid' => false,
                'message' => 'Username or email is too short.'
            ];
        }

        if (strlen($password) < 1) {
            return [
                'valid' => false,
                'message' => 'Password cannot be empty.'
            ];
        }

        return [
            'valid' => true,
            'message' => ''
        ];
    }

    /**
     * Get signup success message from session
     */
    public function getSignupSuccessMessage(): ?string {
        if (isset($_SESSION['signup_success'])) {
            $message = $_SESSION['signup_success'];
            unset($_SESSION['signup_success']);
            return $message;
        }
        return null;
    }

    /**
     * Check if user is already logged in
     */
    public function isUserLoggedIn(): bool {
        return isLoggedIn();
    }

    /**
     * Get last username from POST (for form repopulation)
     */
    public function getLastUsername(): string {
        return h($_POST['username'] ?? '');
    }

    /**
     * Get page title
     */
    public function getPageTitle(): string {
        return 'Login - ' . config()['app']['title'];
    }

    /**
     * Get app config
     */
    public function getAppConfig(): array {
        return config();
    }
}
