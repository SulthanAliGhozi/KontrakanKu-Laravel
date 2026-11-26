<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OnItemDepleted;
use App\Services\Logistics\TurnQueueService;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleItemDepletion implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        protected TelegramBotService $telegram,
        protected TurnQueueService $turnQueueService,
    ) {}

    /**
     * Handle the event.
     */
    public function handle(OnItemDepleted $event): void
    {
        $item = $event->communalItem;
        $item->loadMissing(['cluster', 'currentBuyer']);

        $cluster = $item->cluster;
        $nextBuyer = $item->currentBuyer ?? $this->turnQueueService->getNextBuyer($item->id);

        if ($nextBuyer && $item->current_buyer_id !== $nextBuyer->id) {
            $item->current_buyer_id = $nextBuyer->id;
            $item->saveQuietly();
        }

        $itemNameEsc = TelegramBotService::escape($item->name);
        $clusterNameEsc = $cluster ? TelegramBotService::escape($cluster->name) : 'Komunal';
        $buyerNameEsc = $nextBuyer ? TelegramBotService::escape($nextBuyer->name) : 'Belum Ditentukan';
        $costFormatted = number_format((float) ($item->default_cost ?? 0), 0, ',', '.');

        // 1. Group notification to cluster chat
        if ($cluster && (! empty($cluster->telegram_chat_id) || ! empty($this->telegram->getDefaultChatId()))) {
            $groupHtml = "📦 <b>[STOK HABIS] Barang Komunal Menipis / Habis!</b>\n\n"
                ."Barang: <b>{$itemNameEsc}</b>\n"
                ."Cluster: <b>{$clusterNameEsc}</b>\n"
                ."Estimasi Biaya: <b>Rp {$costFormatted}</b>\n\n"
                ."Giliran Membeli: <b>{$buyerNameEsc}</b>\n"
                .'Mohon untuk segera melakukan pembelian dan mencatatnya di sistem Kontrakanku.';

            $this->telegram->sendGroupMessage($cluster, $groupHtml, 'HTML', 'OnItemDepleted');
        }

        // 2. Personal direct message to the next buyer
        if ($nextBuyer && ! empty($nextBuyer->telegram_chat_id)) {
            $personalHtml = "👋 Halo <b>{$buyerNameEsc}</b>, giliran kamu untuk membeli kebutuhan komunal!\n\n"
                ."Barang: <b>{$itemNameEsc}</b>\n"
                ."Cluster: <b>{$clusterNameEsc}</b>\n"
                ."Estimasi Biaya: <b>Rp {$costFormatted}</b>\n\n"
                .'Setelah melakukan pembelian, jangan lupa mencatatnya di sistem Kontrakanku agar poin giliranmu bertambah.';

            $this->telegram->sendPersonalMessage($nextBuyer, $personalHtml, 'HTML', 'OnItemDepleted');
        }
    }
}
