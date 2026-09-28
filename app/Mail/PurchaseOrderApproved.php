<?php

namespace App\Mail;

use App\Models\Document;
use App\Models\PurchaseOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

class PurchaseOrderApproved extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public PurchaseOrder $order;
    public ?string $pdfPath = null;

    public function __construct(PurchaseOrder $order, ?string $pdfPath = null)
    {
        $this->order = $order;
        $this->pdfPath = $pdfPath;
    }

    public function build()
    {
        $this->order->loadMissing(['supplier', 'warehouse', 'user', 'lines.product']);
        $pdfPath = $this->pdfPath ?? Document::query()
            ->where('owner_type', 'PurchaseOrder')
            ->where('owner_id', $this->order->id)
            ->where('doc_type', 'purchase-order')
            ->latest('id')
            ->value('filename');

        if (! $pdfPath) {
            throw new RuntimeException("No generated PDF is recorded for purchase order {$this->order->id}.");
        }

        return $this->subject('Purchase Order Approved #' . $this->order->id)
            ->view('emails.purchase_order', ['order' => $this->order])
            ->attachFromStorageDisk('s3-private', $pdfPath, basename($pdfPath), [
                'mime' => 'application/pdf',
            ]);
    }
}
