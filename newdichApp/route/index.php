<?php
namespace NewdichRoute;
use NewdichSchema\Settings;
use NewdichDto\AnsofraDto;
use OpenApi\Annotations as OA;
use NewdichControllerApp\IndexApp;
use NewdichControllerSrc\IndexSrc;
use NewdichFiles\Upload;

$serverDir = $_SERVER["DOCUMENT_ROOT"]; //server directory
$docRoot = Settings::DOC_ROOT;
//let apis request go to apis controller
//let app request go to app controller
//let src request go to src controler
$rootDir = Settings::ROOT_DIRECTORY; //the root directory of the project
//set it in the .env file
//$rootDir can be / and it can be something like /vtu
//for example, let's say you have one server/host and you have many project in it.
//Example, in your localhost(/var/www/html), let's say you have 3 different projects:
//ecommerce, vtu, fintech.
//inside your localhost(/var/www/html), you will have
// var/www/html/ecommerce
// var/www/html/vtu
// var/www/html/fintech
//so, for ecommerce, the root directory is /ecommerce
//for vtu, the root directory is /vtu and for fintech the root directory is /fintech
//and if it is only one project you have, and the one project is inside (/var/www/html)
// then the root directory will be /
$usersArea = $docRoot . $rootDir ."/api"; //the area that users can access
// let's say your root directory is / . Then the usersArea will be /api
// if your root directory is /ecommerce, your usersArea will be /ecommerce/api
// if your root directory is /vtu, your usersArea will be /vtu/api
$adminArea = $docRoot . $rootDir ."/apiadmin"; //the area that only admin can access
// let's say your root directory is /, your adminArea will be /apiadmin
// if your root directory is /ecommerce, your adminArea will be /ecommerce/apiadmin


class Route{
    public function appController($route_calling, $others=""){
        $eachController = new IndexApp();
        return $eachController->$route_calling($others);
    }

    public function srcController($route_calling, $others=""){
        $eachController = new IndexSrc();
        return $eachController->$route_calling($others);
    }


    
    public function getIncoming()
    {
        $origins = getenv(Settings::ALLOWED_ORIGINS);

        $allowedOrigins = json_decode($origins ?: '[]', true);

        if (!is_array($allowedOrigins)) {
            $allowedOrigins = [];
        }

        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if (in_array($origin, $allowedOrigins, true)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header("Access-Control-Allow-Credentials: true");
            header("Vary: Origin");
        }

        header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

        $method = $_SERVER['REQUEST_METHOD'];
        if ($method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        if ($method === 'GET') {
            $incoming = $_GET;
        } elseif (
            $method === 'POST' ||
            $method === 'PUT' ||
            $method === 'PATCH' ||
            $method === 'DELETE'
        ) {
            $incoming = json_decode(
                file_get_contents("php://input"),
                true
            );
            $incoming = is_array($incoming) ? $incoming : $_POST;
        } elseif ($method === 'HEAD') {
            $incoming = [];
        } else {
            http_response_code(405);
            echo json_encode([
                "status" => "failed",
                "response" => "Method not allowed"
            ], JSON_PRETTY_PRINT);
            exit;
        }

        return $incoming;
    }



    public function uploadFile(){
        header('Content-Type: application/json');
        //$incoming = $_POST ?? ''; //This is for other data that comes alongside the file(s)
        $files = $_FILES["name_you_used_in_frontend"] ?? null;
        $newUpload = new Upload($files);
        $process = $newUpload->process();
        return $process; //anywhere you are using this, decode it to get the response and status
    }
}

$routes = new Route();
$incomingData = $routes->getIncoming();

require_once __DIR__ ."/admin.php"; //admin backend routes
require_once __DIR__ ."/user.php"; //users frontend route
?>