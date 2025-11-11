<?php

namespace App\Jobs;

use App\Events\FileUploadStatusUpdated;
use App\Models\FileUpload;
use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;

class ProcessCsvUpload implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue, SerializesModels;

    // timeout for the job (in seconds)
    public $timeout = 300;

    /**
     * Create a new job instance.
     */
    public function __construct(protected FileUpload $fileUpload)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $this->fileUpload->update(['status' => 'processing']);
        FileUploadStatusUpdated::dispatch($this->fileUpload);

        $contents = Storage::get($this->fileUpload->storage_path);
        $cleanedContents = mb_convert_encoding($contents, 'UTF-8', 'UTF-8');

        $csv = Reader::fromString($cleanedContents);
        $csv->setHeaderOffset(0);
        $records = $csv->getRecords();

        $batchSize = 1000;
        $upsertData = [];
        $count = 0;

        foreach ($records as $record) {
            $upsertData[] = [
                'unique_key' => $record['UNIQUE_KEY'],
                'product_title' => $record['PRODUCT_TITLE'],
                'product_description' => $record['PRODUCT_DESCRIPTION'],
                'style_hash' => $record['STYLE#'],
                'sanmar_mainframe_color' => $record['SANMAR_MAINFRAME_COLOR'],
                'size' => $record['SIZE'],
                'color_name' => $record['COLOR_NAME'],
                'piece_price' => (float) $record['PIECE_PRICE'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $count++;

            // Jika sudah mencapai batchSize, langsung upsert
            if ($count % $batchSize === 0) {
                Product::upsert(
                    $upsertData,
                    ['unique_key'],
                    [
                        'product_title',
                        'product_description',
                        'style_hash',
                        'sanmar_mainframe_color',
                        'size',
                        'color_name',
                        'piece_price',
                        'updated_at'
                    ]
                );
                $upsertData = []; // reset batch
            }
        }

        // Proses sisa data terakhir
        if (!empty($upsertData)) {
            Product::upsert(
                $upsertData,
                ['unique_key'],
                [
                    'product_title',
                    'product_description',
                    'style_hash',
                    'sanmar_mainframe_color',
                    'size',
                    'color_name',
                    'piece_price',
                    'updated_at'
                ]
            );
        }

        $this->fileUpload->update(['status' => 'completed']);
        FileUploadStatusUpdated::dispatch($this->fileUpload);
        } catch (\Exception $e) {
            // 6. Mark as failed on error
            $errorMessage = $exception->getMessage();
        if (strlen($errorMessage) > 1000) {
            $errorMessage = substr($errorMessage, 0, 1000) . '...';
        }
            $this->fileUpload->update([
                'status' => 'failed',
                'error_message' => $errorMessage
            ]);
            FileUploadStatusUpdated::dispatch($this->fileUpload);
        }
    }

    public function failed(\Throwable $exception): void
    {
        // This method is called when the job fails permanently
        // trim if length more than 1000 chars
        $errorMessage = $exception->getMessage();
        if (strlen($errorMessage) > 1000) {
            $errorMessage = substr($errorMessage, 0, 1000) . '...';
        }

        $this->fileUpload->update([
            'status' => 'failed',
            'error_message' => $errorMessage
        ]);
        FileUploadStatusUpdated::dispatch($this->fileUpload);
    }
}
