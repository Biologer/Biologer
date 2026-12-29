<?php

namespace App\Jobs;

use App\Services\FirebaseV1;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendNotificationsReadEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times the job may be attempted and the delay between attempts (seconds).
     *
     * @var int
     */
    public $tries = 3;

    /**
     * @var int
     */
    public $backoff = [10, 60];

    /**
     * Maximum notification IDs per FCM message. FCM data payloads are limited to 4 KB;
     * with ~37 bytes per UUID, 50 IDs stay safely below that limit even after escaping.
     */
    private const IDS_PER_MESSAGE = 50;

    /**
     * The user whose devices should be informed.
     *
     * @var int|string
     */
    public $userId;

    /**
     * Notification IDs that were marked as read, or null when everything was marked.
     *
     * @var array|null
     */
    public $notificationIds;

    /**
     * Create a new job instance.
     *
     * @param  int|string  $userId
     * @param  array|null  $notificationIds  null = all notifications were marked as read
     * @return void
     */
    public function __construct($userId, ?array $notificationIds)
    {
        $this->userId = $userId;
        $this->notificationIds = $notificationIds;
    }

    /**
     * Instead of one FCM request per notification, a single event is sent per chunk of IDs.
     *
     * @return void
     */
    public function handle()
    {
        if ($this->notificationIds === null) {
            FirebaseV1::sendToUser($this->userId, 'notification_read', [
                'notification_id' => 'all',
            ]);

            return;
        }

        $ids = array_values(array_unique(array_map('strval', $this->notificationIds)));

        foreach (array_chunk($ids, self::IDS_PER_MESSAGE) as $chunk) {
            FirebaseV1::sendToUser($this->userId, 'notification_read', [
                'notification_id' => implode(',', $chunk),
            ]);
        }
    }
}
