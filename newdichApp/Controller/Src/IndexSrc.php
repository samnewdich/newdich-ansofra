<?php
namespace NewdichControllerSrc;
use NewdichOpenApi\ScannerSrc;
//require_once $serverDir.$rootDir."/public/index.html";
class IndexSrc{
    //annotations here
    public function generateDocsController(){
        $scanner = new ScannerSrc();
        $result = $scanner->generate();
        return json_encode($result, JSON_PRETTY_PRINT);
    }



    //annotation here, if any
    public function runMigration(){
        require_once __DIR__ . "/../../Schema/RunMigration.php";
    }
}
?>