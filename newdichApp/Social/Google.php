<?php
namespace NewdichSocial;
use Google\Client;
use NewdichSchema\Settings;

class Google
{
    private Client $client;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->client = new Client();

        $this->client->setClientId(Settings::GOOGLE_CLIENT_ID);
        $this->client->setClientSecret(Settings::GOOGLE_CLIENT_SECRET);
        $this->client->setRedirectUri(Settings::GOOGLE_REDIRECT_URI);

        $this->client->setScopes([
            'openid',
            'email',
            'profile'
        ]);

        $this->client->setPrompt('select_account');
    }

    public function getLoginUrl(): string
    {
        $state = bin2hex(random_bytes(32));

        $_SESSION['google_oauth_state'] = $state;

        $this->client->setState($state);

        return $this->client->createAuthUrl();
    }

    public function verifyCallback(array $incomingData): array
    {
        $state = $_SESSION['google_oauth_state'] ?? '';

        if (
            empty($state) ||
            empty($incomingData['state']) ||
            !hash_equals($state, $incomingData['state'])
        ) {
            throw new \RuntimeException('Invalid OAuth state.');
        }

        unset($_SESSION['google_oauth_state']);

        if (!empty($incomingData['error'])) {
            throw new \RuntimeException('Google authentication was denied.');
        }

        if (empty($incomingData['code'])) {
            throw new \RuntimeException('Authorization code is missing.');
        }

        $token = $this->client->fetchAccessTokenWithAuthCode(
            $incomingData['code']
        );

        if (isset($token['error']) || empty($token['id_token'])) {
            throw new \RuntimeException('Google token exchange failed.');
        }

        $payload = $this->client->verifyIdToken($token['id_token']);

        if (!$payload) {
            throw new \RuntimeException('Google identity verification failed.');
        }

        if (
            empty($payload['email']) ||
            empty($payload['email_verified'])
        ) {
            throw new \RuntimeException('Google email is not verified.');
        }

        return [
            'google_id' => $payload['sub'],
            'email' => $payload['email'],
            'name' => $payload['name'] ?? null,
            'picture' => $payload['picture'] ?? null,
            'email_verified' => true
        ];
    }
}
?>