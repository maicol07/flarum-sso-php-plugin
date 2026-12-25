<?php

namespace Maicol07\SSO\User\Traits;

use GuzzleHttp\Exception\ClientException;
use RuntimeException;

/**
 * Trait Auth
 */
trait Auth
{
    /**
     * Logs the user in Flarum. Generally, you should use this method when an user successfully log into
     * your SSO system (or main website).
     */
    public function login(): bool
    {
        $this->flarum->setCurrentUser($this);

        $r = $this->flarum->filter_hook('replace_login', null);
        if ($r !== -1) {
            return $r;
        }

        $this->flarum->action_hook('before_login');

        if (empty($this->attributes->password)) {
            throw new RuntimeException("User's password not set");
        }

        $token = $this->getToken();

        $this->flarum->action_hook('after_token_obtained', $token);

        // If no token has been returned...
        if (empty($token)) {
            // ...try to search the user...
            try {
                $user = $this->flarum->api->users($this->attributes->username)->request();

                // Backward compatibility (create password based on username)
                $password = $this->attributes->password;
                $this->attributes->password = $this->createPassword();
                $token = $this->getToken();

                if (! empty($token) && $this->flarum->migrate_legacy_passwords && $this->replacePassword($user->id, $password)) {
                    $token = $this->getToken();
                }
            } catch (ClientException $e) {
                // ...otherwise signup it
                if (! $this->isNotFound($e)) {
                    throw $e;
                }

                if (! $this->signup()) {
                    return false;
                }

                $token = $this->getToken();
            }

            if (empty($token)) {
                return false;
            }
        }

        $this->flarum->action_hook('after_login', $token);

        $deleted = $this->flarum->deleteLogoutCookie();
        $created = $this->flarum->isSessionRemembered() ? $this->flarum->setRememberTokenCookie($token) : $this->flarum->setSessionTokenCookie($token);

        return $deleted && $created;
    }

    /**
     * Sign up user in Flarum. Generally, you should use this method when an user successfully log into
     * your SSO system (or main website) and you found out that user don't have a token (because he hasn't an account on Flarum)
     */
    public function signup(): bool
    {
        $this->flarum->setCurrentUser($this);

        $r = $this->flarum->filter_hook('replace_signup', null);
        if ($r !== -1) {
            return $r;
        }

        $this->flarum->action_hook('before_signup');

        $data = [
            'type' => 'users',
            'attributes' => $this->getAttributes(),
        ];

        try {
            $user = $this->flarum->api->users()->post($data)->request();
            $this->id = $user->id ?? null;
            $this->flarum->action_hook('after_signup');

            return $this->id !== null;
        } catch (ClientException $e) {
            if ($e->getResponse()->getReasonPhrase() === 'Unprocessable Entity') {
                return false;
            }

            throw $e;
        }
    }

    /**
     * Generates a password based on username and password token
     */
    private function createPassword(): string
    {
        return hash('sha256', $this->attributes->username.$this->flarum->password_token);
    }

    /**
     * Replace the password of the user on Flarum
     *
     * @return bool False if Flarum rejects the new password (e.g. too short), so the old one is still valid
     */
    private function replacePassword(int $id, string $password): bool
    {
        try {
            $this->flarum->api->users($id)->patch(['attributes' => ['password' => $password]])->request();
        } catch (ClientException $e) {
            if ($e->getCode() === 422) {
                return false;
            }

            throw $e;
        }

        $this->attributes->password = $password;

        return true;
    }

    /**
     * Get user token from Flarum (if user exists)
     */
    private function getToken(): ?string
    {
        $data = [
            'identification' => $this->attributes->username,
            'password' => $this->attributes->password,
            'remember' => $this->flarum->isSessionRemembered(),
        ];

        try {
            $response = $this->flarum->api->token()->post($data)->request();

            return $response->token ?? '';
        } catch (ClientException $e) {
            if ($e->getResponse()->getReasonPhrase() === 'Unauthorized') {
                return null;
            }

            throw $e;
        }
    }
}
