<?php
if($url === $adminArea."/run_migration"){
    echo $routes->srcController("runMigration", $incomingData);
    //require_once __DIR__ . $appController."/GenerateDocsController.php";
    exit;
    //require_once __DIR__ . $srcController."/RunMigration.php";
    //exit();
}

//for generating SWAGGER DOCUMENTATION
elseif($url === $adminArea."/generate/docs" || $url === $adminArea."/generate/docs"."/"){
    echo $routes->srcController("generateDocsController", $incomingData);
    //require_once __DIR__ . $appController."/GenerateDocsController.php";
    exit;
}

//If you are uploading file/docs
elseif($url === $adminArea."/upload" || $url === $adminArea."/upload"."/"){
    $uploadIncomingfile = $routes->uploadFile();
    $checkUpload = json_decode($uploadIncomingfile, true);
    if($checkUpload["status"] ==="success"){
        $fileNames = $checkUpload["response"]; //the response returns an array of the names of the files that was uploaded
        //upload was successful, you can proceed with other processing
        echo $routes->srcController("the_method_of_the_controller", $incomingData);
        exit;
    }
    else{
        echo $uploadIncomingfile;
        exit;
    }
}
?>