<?php
namespace NewdichAuth;
use NewdichSchema\Settings;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

class Authorization
{
    private $user_id = null;
    private $role = null;
    private $expirationDate = null;
    private $authStatus = "failed";
    private $authResponse = null;

    private $jwtSecret = Settings::AUTH_KEY;
    private $jwthash = Settings::JWT_HASH_ALGORITHM;

    public function __construct()
    {
        // Get the Bearer token
        $authenticatedKey = $this->getBearerToken();

        if (!$authenticatedKey) {
            $this->authStatus = "failed";
            $this->authResponse = "Bearer access token is required";
            return;
        }

        try {

            // Decode and verify JWT
            $decodeToken = JWT::decode(
                $authenticatedKey,
                new Key($this->jwtSecret, $this->jwthash)
            );

            // Validate required claims
            if (
                !isset($decodeToken->user_id) ||
                !isset($decodeToken->role) ||
                !isset($decodeToken->exp)
            ) {
                throw new \UnexpectedValueException("Required JWT claims are missing");
            }

            $this->user_id = $decodeToken->user_id;
            $this->role = $decodeToken->role;
            $this->expirationDate = $decodeToken->exp;

            $this->authStatus = "success";

            $this->authResponse = [
                "user_id" => $this->user_id,
                "role" => $this->role
            ];

        } catch (ExpiredException $e) {

            $this->authStatus = "failed";
            $this->authResponse = "Authorization token has expired, please relogin";

        } catch (\Throwable $e) {

            $this->authStatus = "failed";
            $this->authResponse = "Invalid authorization token";
        }
    }


    /**
     * Retrieve Bearer token from Authorization header.
     */
    private function getBearerToken(): ?string
    {
        $authorization = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        // Fallback for servers exposing headers through getallheaders()
        if (!$authorization && function_exists('getallheaders')) {

            $headers = array_change_key_case(getallheaders() ?: [], CASE_LOWER);

            $authorization = $headers['authorization'] ?? '';
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $matches)) {
            return $matches[1];
        }

        return null;
    }


    public function authorize()
    {
        return json_encode([
            "status" => $this->authStatus,
            "response" => $this->authResponse
        ], JSON_PRETTY_PRINT);
    }


    /**
     * Return authenticated user information.
     */
    public function getUser()
    {
        if ($this->authStatus !== "success") {
            return null;
        }

        return [
            "user_id" => $this->user_id,
            "role" => $this->role
        ];
    }
}

?>
