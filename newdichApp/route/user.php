<?php
if($url === $usersArea || $url === $usersArea . "/"){
    require_once __DIR__ . $appController."/AppLanding.php";
    exit();
}
//for generating SWAGGER DOCUMENTATION
elseif($url === $usersArea."/generate/docs" || $url === $usersArea."/generate/docs"."/"){
    echo $route->appController("generateDocsController", $incomingData);
    //require_once __DIR__ . $appController."/GenerateDocsController.php";
    exit;
}

//If you are uploading file/docs
elseif($url === $usersArea."/upload" || $url === $usersArea."/upload"."/"){
    $uploadIncomingfile = $routes->uploadFile();
    $checkUpload = json_decode($uploadIncomingfile, true);
    if($checkUpload["status"] ==="success"){
        $fileNames = $checkUpload["response"]; //the response returns an array of the names of the files that was uploaded
        //upload was successful, you can proceed with other processing
        echo $route->appController("the_method_of_the_controller", $incomingData);
        exit;
    }
    else{
        echo $uploadIncomingfile;
        exit;
    }
}

//you can add as many routes as possible.
//if a route requires authentication, call the authenticationController() method on it.
//if a route requires authorization, call the authorizationController() method on it
//example for authentication
elseif($url === $usersArea."/login" || $url === $usersArea."/login"."/"){
    echo $route->appController("authenticationController", $incomingData);
    exit;
}

//example for authorization
elseif($url === $usersArea."/dashboard" || $url === $usersArea."/dashboard"."/"){
    $authRes = $route->appController("authorizationController", $incomingData);
    $authResDecode = json_decode($authRes, true);
    if($authResDecode["status"] ==="success"){
        //you can now call the other controller methods you want to.
        exit;
    }
    else{
        echo $authRes;
        exit;
    }
}


else{
    require_once __DIR__ . "/../ansofra/public/error/404.html";
    exit();
}
?>