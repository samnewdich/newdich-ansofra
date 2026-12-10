<?php

namespace NewdichOpenApi;

/**
 * @OA\Info(
 *     title="ANSOFRA API by Newdich Technology",
 *     version="3.3.9",
 *     description="ANSOFRA API Documentation"
 * )
 * 
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Enter your access token"
 * )
 * 
 * @OA\Server(
 *     url="https://api.example.com",
 *     description="This API endpoint is built with ANSOFRA by Newdich Technology"
 * )
 */
class OpenApiConfig
{
}

?>