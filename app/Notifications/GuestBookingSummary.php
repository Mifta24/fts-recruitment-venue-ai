<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Services\CurrencyConverter;

/**
 * The few lines every guest email repeats about the booking, in the organiser's language.
 */
class GuestBookingSummary
{
    /**
     * @return list<string>
     */
    public static function lines(Booking $booking, string $locale): array
    {
        $booking->loadMissing(['venue', 'spaceType']);

        $labels = match ($locale) {
            'ja' => ['予約番号', 'スペース', '開始日', '終了日', '参加人数', '合計'],
            'th' => ['หมายเลขอ้างอิง', 'พื้นที่', 'วันที่เริ่ม', 'วันที่สิ้นสุด', 'จำนวนผู้เข้าร่วม', 'ยอดรวม'],
            'zh' => ['預約編號', '空間', '開始日期', '結束日期', '參加人數', '總額'],
            'id' => ['Referensi', 'Ruang', 'Mulai', 'Selesai', 'Peserta', 'Total'],
            default => ['Reference', 'Space', 'Start date', 'End date', 'Attendees', 'Total'],
        };

        $dateFormat = in_array($locale, ['ja', 'zh'], true) ? 'Y年n月j日' : 'j F Y';
        $carbonLocale = $locale === 'zh' ? 'zh_TW' : $locale;
        $format = fn ($date) => $date->locale($carbonLocale)->translatedFormat($dateFormat);
        $money = fn ($value) => app(CurrencyConverter::class)->format((float) $value, $booking->billedCurrency());

        return [
            "{$labels[0]}: {$booking->reference}",
            "{$labels[1]}: {$booking->space_count} × {$booking->spaceType->translatedName($locale)}",
            "{$labels[2]}: {$format($booking->start_date)}",
            "{$labels[3]}: {$format($booking->end_date)}",
            "{$labels[4]}: ".($booking->candidates + $booking->recruiters),
            "{$labels[5]}: ".$money($booking->total_price),
        ];
    }
}
