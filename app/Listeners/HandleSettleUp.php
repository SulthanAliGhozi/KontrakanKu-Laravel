<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OnSettleUpTriggered;
use App\Models\Settlement;
use App\Services\Financial\DebtSimplifier;
use App\Services\Qris\QrisDynamicGenerator;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class HandleSettleUp implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        protected TelegramBotService $telegram,
        protected DebtSimplifier $debtSimplifier,
        protected QrisDynamicGenerator $qrisGenerator,
    ) {}

    /**
     * Handle the event.
     */
    public function handle(OnSettleUpTriggered $event): void
    {
        $cluster = $event->cluster;

        /** @var Collection<int, Settlement> $settlements */
        $settlements = $event->settlements ?? $this->debtSimplifier->generateSettlements($cluster->id);

        $clusterNameEsc = TelegramBotService::escape($cluster->name);

        // Case 1: All balances are zero / completely balanced
        if ($settlements->isEmpty()) {
            if (! empty($cluster->telegram_chat_id) || ! empty($this->telegram->getDefaultChatId())) {
                $balancedMessage = "⚖️ <b>[SETTLE-UP] Cluster {$clusterNameEsc}</b>\n\n"
                    ."Semua saldo pengeluaran telah seimbang (Net Balance = 0).\n"
                    .'Tidak ada hutang yang perlu ditransfer! 🎉';

                $this->telegram->sendGroupMessage($cluster, $balancedMessage, 'HTML', 'OnSettleUpTriggered');
            }

            return;
        }

        // Case 2: Process individual settlements
        foreach ($settlements as $settlement) {
            $settlement->loadMissing(['debtor', 'creditor']);
            $debtor = $settlement->debtor;
            $creditor = $settlement->creditor;
            $amount = (int) round((float) $settlement->amount);

            // Dynamic QRIS Generation
            $dynamicQris = null;
            if (! empty($creditor?->qris_payload_string) && $amount > 0) {
                try {
                    $dynamicQris = $this->qrisGenerator->generateDynamicPayload($creditor->qris_payload_string, $amount);
                    $settlement->qris_payload_string = $dynamicQris;
                    $settlement->saveQuietly();
                } catch (\Throwable $e) {
                    Log::warning("HandleSettleUp: Failed to generate dynamic QRIS for settlement {$settlement->id}: {$e->getMessage()}");
                }
            }

            // Direct message to debtor
            if ($debtor && ! empty($debtor->telegram_chat_id)) {
                $debtorNameEsc = TelegramBotService::escape($debtor->name);
                $creditorNameEsc = $creditor ? TelegramBotService::escape($creditor->name) : 'Kreditor';
                $amountFormatted = number_format($amount, 0, ',', '.');

                $debtorHtml = "💸 <b>[TAGIHAN SETTLE-UP] Cluster {$clusterNameEsc}</b>\n\n"
                    ."Halo <b>{$debtorNameEsc}</b>, kamu memiliki kewajiban transfer untuk pelunasan hutang:\n"
                    ."Kepada: <b>{$creditorNameEsc}</b>\n"
                    ."Nominal: <b>Rp {$amountFormatted}</b>\n";

                if (! empty($dynamicQris)) {
                    $qrisEsc = TelegramBotService::escape($dynamicQris);
                    $debtorHtml .= "\n<b>Payload QRIS Dinamis:</b>\n<code>{$qrisEsc}</code>\n"
                        ."(Salin string di atas atau scan QRIS pada aplikasi Kontrakanku)\n";
                }

                $debtorHtml .= "\nMohon selesaikan transfer dan unggah bukti transfer di Kontrakanku.";

                $this->telegram->sendPersonalMessage($debtor, $debtorHtml, 'HTML', 'OnSettleUpTriggered');
            }

            // Direct message to creditor
            if ($creditor && ! empty($creditor->telegram_chat_id)) {
                $creditorNameEsc = TelegramBotService::escape($creditor->name);
                $debtorNameEsc = $debtor ? TelegramBotService::escape($debtor->name) : 'Debitur';
                $amountFormatted = number_format($amount, 0, ',', '.');

                $creditorHtml = "💰 <b>[INFO PENERIMAAN DANA] Cluster {$clusterNameEsc}</b>\n\n"
                    ."Halo <b>{$creditorNameEsc}</b>, kamu akan menerima pembayaran settle-up dari <b>{$debtorNameEsc}</b>:\n"
                    ."Nominal: <b>Rp {$amountFormatted}</b>\n\n"
                    .'Silakan periksa mutasi rekening / e-wallet kamu secara berkala dan konfirmasi setelah dana diterima di Kontrakanku.';

                $this->telegram->sendPersonalMessage($creditor, $creditorHtml, 'HTML', 'OnSettleUpTriggered');
            }
        }

        // Case 3: Group summary of linear transfers to cluster chat
        if (! empty($cluster->telegram_chat_id) || ! empty($this->telegram->getDefaultChatId())) {
            $count = $settlements->count();

            $groupHtml = "⚖️ <b>[HASIL SETTLE-UP] Cluster {$clusterNameEsc}</b>\n\n"
                ."Penyederhanaan hutang berhasil dihitung:\n";

            $index = 1;
            foreach ($settlements as $s) {
                $debName = $s->debtor ? TelegramBotService::escape($s->debtor->name) : 'User #'.$s->debtor_id;
                $credName = $s->creditor ? TelegramBotService::escape($s->creditor->name) : 'User #'.$s->creditor_id;
                $amt = number_format((float) $s->amount, 0, ',', '.');
                $groupHtml .= "{$index}. <b>{$debName}</b> ➔ <b>{$credName}</b>: Rp {$amt}\n";
                $index++;
            }

            $groupHtml .= "\nTotal transfer: <b>{$count}</b> transaksi.\n"
                .'Silakan cek dashboard Kontrakanku untuk rincian dan QRIS pembayaran.';

            $this->telegram->sendGroupMessage($cluster, $groupHtml, 'HTML', 'OnSettleUpTriggered');
        }
    }
}
