
<?php
namespace NewdichOpenApi;
use OpenApi\Generator;

class Scanner
{
    private string $controllerPath;
    private string $outputPath;

    public function __construct()
    {
        $this->controllerPath = dirname(__DIR__) . '/Controller/App';
        $this->outputPath = dirname(__DIR__) . '/ansofra/public/swagger/docs/newdichapp.json';
    }

    public function generate(): array
    {
        try {

            $openapi = Generator::scan([
                dirname(__DIR__) . '/OpenApi',
                $this->controllerPath
            ]);

            $json = $openapi->toJson();

            file_put_contents($this->outputPath, $json);

            return [
                "status" => "success",
                "message" => "OpenAPI documentation generated successfully."
            ];

        } catch (\Throwable $e) {

            return [
                "status" => "error",
                "message" => $e->getMessage()
            ];
        }
    }
}


?>