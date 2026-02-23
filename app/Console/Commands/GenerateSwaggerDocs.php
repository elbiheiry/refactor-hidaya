<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class GenerateSwaggerDocs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'swagger:generate';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Generate Swagger documentation and copy to public folder';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Generate the documentation
        $this->call('l5-swagger:generate');

        // Copy the generated docs to public folder
        $filesystem = new Filesystem();
        $sourcePath = storage_path('api-docs/api-docs.json');
        $destPath = public_path('api-docs.json');

        if ($filesystem->exists($sourcePath)) {
            $filesystem->copy($sourcePath, $destPath);
            $this->info('✓ API documentation copied to public folder');
        } else {
            $this->error('✗ Failed to find generated documentation');
            return 1;
        }

        return 0;
    }
}
