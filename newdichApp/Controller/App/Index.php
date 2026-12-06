<?php
namespace NewdichControllerApp;
use NewdichOpenApi\Scanner;
use NewdichDto\AnsofraDto;
use NewdichMiddleware\Index;
use NewdichAuth\Authentication;
use NewdichApp\Query\Login;
use NewdichAuth\Authorization;

//require_once $serverDir.$rootDir."/public/index.html";
class Index{
    //annotations here
    public function generateDocsController($incomingData){
        //$incomingData is in array format
        $scanner = new Scanner();
        $result = $scanner->generate();
        return json_encode($result, JSON_PRETTY_PRINT);
    }



    /**
     * @OA\Post(
     *     path="/api/login",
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
    public function authenticationController($incoming){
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
                return return json_encode(
                    [
                        "status"=>"failed", 
                        "response"=>"incorrect password"
                    ], JSON_PRETTY_PRINT);
            }

            //Now authenticate the user via JWT
            $newAuth = new Authentication();

            $auth = $newAuth->auth(
                $newMiddleware->cleanData($incoming["user_email"]), 'user'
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



    public function authorizeController(){
        $newAuth = new Authorization();
        $auth = $newAuth->authorize();
        return $auth; //returns an encoded array of ["status"=>"failed or success", "response"=>"user id or error response"]
    }
}
?>