<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\UnreadSummaryMailChannel;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ObservationDeleted extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The deleted record (field observation, timed count or transect count).
     *
     * @var \Illuminate\Database\Eloquent\Model
     */
    public $record;

    /**
     * One of: field_observation, timed_count, transect_count.
     *
     * @var string
     */
    public $type;

    /**
     * The user that performed the deletion.
     *
     * @var \App\User
     */
    public $causer;

    /**
     * Create a new notification instance.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $record
     * @param  string  $type
     * @param  \App\User  $causer
     * @return void
     */
    public function __construct($record, string $type, User $causer)
    {
        $this->record = $record;
        $this->type = $type;
        $this->causer = $causer;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        $channels = [];

        if ($notifiable->settings()->get('notifications.observation_deleted.database')) {
            $channels = array_merge($channels, ['broadcast', 'database']);
        }

        if ($notifiable->settings()->get('notifications.observation_deleted.mail')) {
            $channels = array_merge($channels, [UnreadSummaryMailChannel::class]);
        }

        if ($notifiable->routeNotificationFor('fcm')) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'observation_type' => $this->type,
            'observation_id' => $this->record->id,
            'causer_name' => $this->causer->full_name,
            'taxon_name' => $this->taxonName(),
        ];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject(trans('notifications.observations.deleted_subject'))
            ->line($this->message())
            ->action(
                trans('notifications.observations.action'),
                route('contributor.deleted-observations.index')
            );
    }

    /**
     * Format data for summary mail.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toUnreadSummaryMail($notifiable)
    {
        return [
            'message' => $this->message(),
            'actionText' => trans('notifications.observations.action'),
            'actionUrl' => route('contributor.deleted-observations.index'),
        ];
    }

    /**
     * Build the localized FCM payload.
     */
    public function toFcm($notifiable)
    {
        $taxonName = $this->taxonName();

        // Build translations for all supported locales
        $translations = [];
        foreach (app(\Mcamara\LaravelLocalization\LaravelLocalization::class)->getSupportedLanguagesKeys() as $locale) {
            $translations[$locale] = [
                'title' => trans('notifications.observations.deleted_subject', [], $locale),
                'message' => $this->message($locale),
            ];
        }

        return [
            'title' => trans('notifications.observations.deleted_subject'),
            'body' => $this->message(),

            'data' => [
                'type' => 'notification_created',
                'notification_subtype' => 'observation_deleted',
                'notification_id' => (string) $this->id,
                'observation_type' => $this->type,
                'observation_id' => (string) $this->record->id,
                'causer_name' => $this->causer->full_name,
                'taxon_name' => (string) $taxonName,
                'translations' => $translations,
            ],
        ];
    }

    /**
     * Get the localized notification message.
     *
     * @param  string|null  $locale
     * @return string
     */
    protected function message($locale = null)
    {
        $taxonName = $this->taxonName();
        $parameters = ['causerName' => $this->causer->full_name];

        if ($taxonName) {
            $parameters['taxonName'] = $taxonName;

            return trans('notifications.observations.deleted_by_other_message_with_taxon', $parameters, $locale);
        }

        return trans('notifications.observations.deleted_by_other_message', $parameters, $locale);
    }

    /**
     * Get the name of the observed taxon, when applicable.
     *
     * @return string|null
     */
    protected function taxonName()
    {
        if ($this->type === 'field_observation') {
            return optional(optional($this->record->observation)->taxon)->name;
        }

        return;
    }
}
