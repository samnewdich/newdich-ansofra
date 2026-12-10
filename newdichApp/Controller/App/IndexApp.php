<?php
namespace NewdichControllerApp;
use NewdichOpenApi\Scanner;
use NewdichDto\AnsofraDto;
use NewdichMiddleware\Index;
use NewdichAuth\Authentication;
use NewdichApp\Query\Login;
use NewdichAuth\Authorization;
use OpenApi\Annotations as OA;
use NewdichSocial\Google;

class IndexApp{
    //annotations here
    public function generateDocsController($incomingData){
        //$incomingData is in array format
        $scanner = new Scanner();
        $result = $scanner->generate();
        return json_encode($result, JSON_PRETTY_PRINT);
    }






    //sample usage of a controller that uses the secured enspoint
    /**
     * @OA\Put(
     *     path="/api/creator/update",
     *     summary="Update creator profile",
     *     tags={"Creator"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="fullname",
     *                 type="string",
     *                 example="Johnny Tech"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Updated successfully"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - Invalid or missing access token"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden"
     *     )
     * )
     */


    //The frontend should send something like:
    // const response = await fetch("/api/creator/update", {
    //     method: "PUT",
    //     headers: {
    //         "Content-Type": "application/json",
    //         "Authorization": `Bearer ${accessToken}`
    //     },
    //     body: JSON.stringify({
    //         email: "useremail@gmail.com",
    //         firstname: "Samuel",
    //         lastname: "Idebi"
    //     })
    // });
    public function updateController($incomingData){
        $newIndex = new Index();
        $newData = [];
        foreach($incomingData as $k => $v){
            if ($k === "password") {
                $newData[$k] = $v;
            } else {
                $newData[$k] = $newIndex->cleanData($v);
            }
        }

        //authorize the user first
        $checkauth = $this->authorizeController();
        $checkauthDec = json_decode($checkauth, true);
        if($checkauthDec["status"] ==="success"){
            $userIdStored = $checkauthDec["response"]["user_id"];
            $roleStored = $checkauthDec["response"]["role"];
            //your code contines
        }
        else{
            return $checkauth;
        }
    }



    /**
     * @OA\Post(
     *     path="/api/login",
     *     summary="Call this endpoint for users login",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","role"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="role",
     *                 type="string",
     *                 example="role_to_assign_e.g user"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Authenticated successfully"
     *     )
     * )
     */
    public function authenticationController($email, $role){
        //Now authenticate the user via JWT
        $newAuth = new Authentication();
        $auth = $newAuth->auth($email, $role);
        return $auth;
    }



    public function authorizeController(){
        $newAuth = new Authorization();
        $auth = $newAuth->authorize();
        return $auth; //returns an encoded array of ["status"=>"failed or success", "response"=>"user id or error response"]
    }





     /**
     * @OA\Post(
     *     path="/api/auth/login",
     *     summary="Call this endpoint for users login",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 example="userStrongPassword"
     *             ),
     *             @OA\Property(
     *                 property="deviceId",
     *                 type="string",
     *                 example="android_samsung_s5"
     *             ),
     *             @OA\Property(
     *                 property="otp",
     *                 type="string",
     *                 example="1234"
     *             ),
     *             @OA\Property(
     *                 property="twoFactorCode",
     *                 type="string",
     *                 example="123456"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login Successful"
     *     )
     * )
     */
    public function login($incoming){
        //$incoming = json_decode(file_get_contents("php://input"), true);
        $newdto = new AnsofraDto($incoming);
        $newMiddleware = new Index();
        $newLogin = new Login($newdto, $newMiddleware);

        $newLoginProcess = $newLogin->process();
        $newLoginRes = json_decode($newLoginProcess, true);

        if($newLoginRes["status"] ==="success"){
            //note
            //checking password hash, and every other logic should happen inside business logic, not controller
            //hash the password
            $userData = $newLoginRes["response"];
            $passwordHash = $userData["password"];
            $incomingPassword = $incoming["password"];
            $checkPwd = $newMiddleware->verifyHash($incomingPassword, $passwordHash);
            if(!$checkPwd || $checkPwd === false || $checkPwd ==="" || $checkPwd ===null){
                return json_encode(
                    [
                        "status"=>"failed", 
                        "response"=>"incorrect password"
                    ], JSON_PRETTY_PRINT);
            }

            //Now authenticate the user via JWT
            $newAuth = new Authentication();

            $auth = $newAuth->auth(
                $newMiddleware->cleanData($incoming["email"]), 'user'
            );

            $authRes = json_decode($auth, true);

            if($authRes["status"] ==="success"){
                return json_encode(
                    [
                        "status"=>"success", 
                        "response"=>$newLoginRes["response"]
                    ], JSON_PRETTY_PRINT);
            }
            else{
                return $auth;
            }
        }

        return $newLoginProcess;
    }




    
    /**
     * @OA\Get(
     *     path="/api/auth/googlelogin",
     *     summary="Login with Google",
     *     tags={"Auth"},
     *     @OA\Response(
     *         response=302,
     *         description="Redirects the user to Google's authentication page"
     *     )
     * )
     */
    public function googleLogin($incomingData = [])
    {
        try {
            $google = new Google();
            $loginUrl = $google->getLoginUrl();
            header("Location: " . $loginUrl);
            exit;

        } catch (\Throwable $e) {

            return [
                "status" => "failed",
                "response" => "Unable to initiate Google login."
            ];
        }
    }





    
    /**
     * @OA\Get(
     *     path="/api/auth/googlecallback",
     *     summary="Handle Google authentication callback",
     *     tags={"Auth"},
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         required=true,
     *         description="Authorization code returned by Google",
     *         @OA\Schema(
     *             type="string",
     *             example="GOOGLE_AUTHORIZATION_CODE"
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="state",
     *         in="query",
     *         required=true,
     *         description="OAuth state returned by Google",
     *         @OA\Schema(
     *             type="string",
     *             example="YOUR_SAVED_STATE"
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="error",
     *         in="query",
     *         required=false,
     *         description="Error returned when Google authentication fails",
     *         @OA\Schema(
     *             type="string",
     *             example="access_denied"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Google authentication successful"
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid OAuth callback parameters"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Google authentication failed"
     *     )
     * )
     */

    /*
    * YOUR EXISTING AUTHENTICATION LOGIC GOES HERE.
    *
    * 1. Find the Google account using google_id.
    * 2. Retrieve its associated local user.
    * 3. Create a local account if your registration policy allows it.
    * 4. Generate your application JWT or session.
    */
    public function googleCallback($incomingData = [])
    {
        try {
            $google = new Google();
            $googleUser = $google->verifyCallback($incomingData);

            return [
                "status" => "success",
                "response" => "Google authentication successful.",
                "data" => $googleUser
            ];

        } catch (\Throwable $e) {

            return [
                "status" => "failed",
                "response" => $e->getMessage()
            ];
        }
    }





    /**
     * @OA\Post(
     *     path="/api/auth/applelogin",
     *     summary="Call this endpoint for users login with Apple",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 example="userStrongPassword"
     *             ),
     *             @OA\Property(
     *                 property="deviceId",
     *                 type="string",
     *                 example="android_samsung_s5"
     *             ),
     *             @OA\Property(
     *                 property="otp",
     *                 type="string",
     *                 example="1234"
     *             ),
     *             @OA\Property(
     *                 property="twoFactorCode",
     *                 type="string",
     *                 example="123456"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login Successful"
     *     )
     * )
     */
    public function appleLogin($incoming){

    }




    //THIS SECTION IS FOR TWO FACTOR AUTHENTICATION LOGIN.
    //IT HAS 2 ENDPOINTS WHICH ARE:
    // 1. /api/auth/2fa - for users to login with 2fa
    // 2. /api/auth/2fa/verify - for users to verify 2fa code after login
    /**
     * @OA\Post(
     *     path="/api/auth/2fa",
     *     summary="Call this endpoint for users login with two factor authentication",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 example="userStrongPassword"
     *             ),
     *             @OA\Property(
     *                 property="deviceId",
     *                 type="string",
     *                 example="android_samsung_s5"
     *             ),
     *             @OA\Property(
     *                 property="otp",
     *                 type="string",
     *                 example="1234"
     *             ),
     *             @OA\Property(
     *                 property="twoFactorCode",
     *                 type="string",
     *                 example="123456"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login Successful"
     *     )
     * )
     */
    public function twoFactorLogin($incoming){

    }



     /**
     * @OA\Post(
     *     path="/api/auth/2fa/verify",
     *     summary="Call this endpoint to verify 2fa code for users login",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 example="userStrongPassword"
     *             ),
     *             @OA\Property(
     *                 property="deviceId",
     *                 type="string",
     *                 example="android_samsung_s5"
     *             ),
     *             @OA\Property(
     *                 property="twoFactorCode",
     *                 type="string",
     *                 example="123456"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login Successful"
     *     )
     * )
     */
    public function twoFactorVerify($incoming){

    }




    //THIS SECTION IS FOR TWO FACTOR AUTHENTICATION INIT.
    //IT HAS 2 ENDPOINTS WHICH ARE:
    // 1. /api/auth/2fainit - for users to initialize 2fa
    // 2. /api/auth/2fainit/verify - to verify 2fa init code after initialization
    /**
     * @OA\Post(
     *     path="/api/auth/2fainit",
     *     summary="Call this endpoint for users to initialize 2fa",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 example="userStrongPassword"
     *             ),
     *             @OA\Property(
     *                 property="deviceId",
     *                 type="string",
     *                 example="android_samsung_s5"
     *             ),
     *             @OA\Property(
     *                 property="twoFactorCode",
     *                 type="string",
     *                 example="123456"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login Successful"
     *     )
     * )
     */
    public function twoFactorInit($incoming){

    }




    /**
     * @OA\Post(
     *     path="/api/auth/2fainit/verify",
     *     summary="Call this endpoint for users to verify 2fa init",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 example="userStrongPassword"
     *             ),
     *             @OA\Property(
     *                 property="deviceId",
     *                 type="string",
     *                 example="android_samsung_s5"
     *             ),
     *             @OA\Property(
     *                 property="twoFactorCode",
     *                 type="string",
     *                 example="123456"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login Successful"
     *     )
     * )
     */
    public function twoFactorInitVerify($incoming){

    }





    /**
     * @OA\Post(
     *     path="/api/auth/register",
     *     summary="Call this endpoint to register a new user",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             ),
     *             @OA\Property(
     *                 property="password",
     *                 type="string",
     *                 example="userStrongPassword"
     *             ),
     *             @OA\Property(
     *                 property="deviceId",
     *                 type="string",
     *                 example="android_samsung_s5"
     *             ),
     *             @OA\Property(
     *                 property="twoFactorCode",
     *                 type="string",
     *                 example="123456"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login Successful"
     *     )
     * )
     */
    public function register($incoming){

    }




    /**
     * @OA\Post(
     *     path="/api/auth/validate/email",
     *     summary="Call this endpoint to validate user email",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(
     *                 property="email",
     *                 type="string",
     *                 example="useremail@gmail.com"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Email Validation Successful"
     *     )
     * )
     */
    public function validateEmail($incoming){

    }



    /**
     * @OA\Post(
     *     path="/api/auth/validate/phone",
     *     summary="Call this endpoint to validate user phone number",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"phone"},
     *             @OA\Property(
     *                 property="phone",
     *                 type="string",
     *                 example="2348033333333"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Phone Validation Successful"
     *     )
     * )
     */
    public function validatePhone($incoming){

    }
}
?>