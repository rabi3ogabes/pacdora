<?php

namespace App\Jobs;

use App\Models\ImportRun;
use App\Services\Import\ImportParser;
use App\Services\Import\MockupImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class RunImport implements ShouldQueue
{
    use Queueable;

    public int $timeout = 7200;

    public int $tries = 1;

    public function __construct(public ImportRun $run, public string $file, public string $format) {}

    public function handle(ImportParser $parser, MockupImporter $importer): void
    {
        try {
            $rows = $parser->parse((string) Storage::disk('local')->get($this->file), $this->format);
            $importer->run($this->run, $rows);
        } catch (\Throwable $e) {
            report($e);
            $this->run->update(['status' => 'failed', 'finished_at' => now(), 'log' => [['row' => 0, 'title' => '', 'message' => mb_substr($e->getMessage(), 0, 240)]]]);
        } finally {
            Storage::disk('local')->delete($this->file);
        }
    }
}
