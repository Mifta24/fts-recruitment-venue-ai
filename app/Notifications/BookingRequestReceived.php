<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an organiser their venue booking request arrived. It is not a confirmation yet.
 */
class BookingRequestReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing(['venue', 'spaceType']);
        $locale = $booking->locale ?? $booking->venue->default_locale;
        $copy = $this->copy($locale);
        $summary = GuestBookingSummary::lines($booking, $locale);

        return (new MailMessage)
            ->subject(sprintf($copy['subject'], $booking->reference))
            ->greeting(sprintf($copy['greeting'], $booking->guest_name))
            ->line(sprintf($copy['intro'], $booking->venue->name))
            ->lines($summary)
            ->line($copy['next'])
            ->salutation($booking->venue->name);
    }

    /**
     * @return array{subject: string, greeting: string, intro: string, next: string}
     */
    private function copy(string $locale): array
    {
        return [
            'en' => [
                'subject' => 'We received your venue booking request %s',
                'greeting' => 'Hello %s,',
                'intro' => 'Thank you for your booking request at %s. Our venue team will check availability and reply shortly. This is not a confirmation yet.',
                'next' => 'Keep your reference handy if you contact us.',
            ],
            'ja' => [
                'subject' => '会場予約リクエストを受け付けました %s',
                'greeting' => '%s 様',
                'intro' => '%s へのご予約リクエストありがとうございます。スタッフが空き状況を確認のうえ、まもなくご連絡します。まだ確定ではありません。',
                'next' => 'お問い合わせの際は予約番号をお知らせください。',
            ],
            'th' => [
                'subject' => 'เราได้รับคำขอจองสถานที่ของคุณแล้ว %s',
                'greeting' => 'สวัสดีค่ะ คุณ%s',
                'intro' => 'ขอบคุณสำหรับคำขอจองที่ %s ทีมงานสถานที่ของเราจะตรวจสอบความพร้อมและตอบกลับโดยเร็วที่สุด ขณะนี้ยังไม่ใช่การยืนยัน',
                'next' => 'โปรดเก็บหมายเลขอ้างอิงนี้ไว้ เพื่อใช้เมื่อติดต่อเรา',
            ],
            'zh' => [
                'subject' => '我們已收到您的場地預約申請 %s',
                'greeting' => '%s 您好，',
                'intro' => '感謝您向 %s 提出預約申請。我們的場地團隊會確認檔期，並盡快回覆您。目前尚未確認。',
                'next' => '與我們聯繫時，請備妥您的預約編號。',
            ],
            'id' => [
                'subject' => 'Permintaan booking venue %s kami terima',
                'greeting' => 'Halo %s,',
                'intro' => 'Terima kasih atas permintaan booking Anda di %s. Tim venue kami akan memeriksa ketersediaan dan segera membalas. Ini belum merupakan konfirmasi.',
                'next' => 'Simpan nomor referensi ini bila Anda menghubungi kami.',
            ],
        ][$locale] ?? $this->copy('en');
    }
}
