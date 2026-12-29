<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repository\UserRepository;

final class AuthController extends Controller
{
    public function handle(Request $request): Response
    {
        return match ($request->path()) {
            '/login'    => $this->login($request),
            '/register' => $this->register($request),
            '/logout'   => $this->logout(),
            default     => new Response('Nicht gefunden', 404),
        };
    }

    private function login(Request $request): Response
    {
        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                return $this->render('auth/login', ['fehler' => 'Ungültiges Formular-Token.']);
            }
            $email = trim((string) $request->input('email', ''));
            $passwort = (string) $request->input('password', '');
            $user = (new UserRepository())->findByEmail($email);
            if ($user === null || !password_verify($passwort, (string) $user['password_hash'])) {
                return $this->render('auth/login', [
                    'fehler' => 'E-Mail oder Passwort ist falsch.',
                    'email'  => $email,
                ]);
            }
            Auth::login(['id' => (int) $user['id'], 'email' => (string) $user['email']]);
            return $this->redirect('/');
        }

        return $this->render('auth/login');
    }

    private function register(Request $request): Response
    {
        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                return $this->render('auth/register', ['fehler' => 'Ungültiges Formular-Token.']);
            }
            $email = trim((string) $request->input('email', ''));
            $passwort = (string) $request->input('password', '');
            $passwort2 = (string) $request->input('password2', '');

            $fehler = [];
            if (!Validator::email($email)) {
                $fehler[] = 'Bitte eine gültige E-Mail-Adresse eingeben.';
            }
            if (!Validator::password($passwort)) {
                $fehler[] = 'Das Passwort muss mindestens 8 Zeichen lang sein.';
            }
            if ($passwort !== $passwort2) {
                $fehler[] = 'Die Passwörter stimmen nicht überein.';
            }
            if ($fehler !== []) {
                return $this->render('auth/register', [
                    'fehler' => implode(' ', $fehler),
                    'email'  => $email,
                ]);
            }

            $repo = new UserRepository();
            if ($repo->findByEmail($email) !== null) {
                return $this->render('auth/register', [
                    'fehler' => 'Diese E-Mail-Adresse ist bereits registriert.',
                    'email'  => $email,
                ]);
            }

            $id = $repo->create($email, password_hash($passwort, PASSWORD_DEFAULT));
            Auth::login(['id' => $id, 'email' => $email]);
            return $this->redirect('/');
        }

        return $this->render('auth/register');
    }

    private function logout(): Response
    {
        Auth::logout();
        return $this->redirect('/login');
    }
}