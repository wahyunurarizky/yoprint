<?php

namespace App\Events;

use App\Http\Resources\FileUploadResource;
use App\Models\FileUpload;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FileUploadStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public FileUpload $fileUpload) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('file-uploads-status')];
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->fileUpload->id,
            'status' => $this->fileUpload->status,
            'error_message' => $this->fileUpload->error_message,
        ];
    }
}
