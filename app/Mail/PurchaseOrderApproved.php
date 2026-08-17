<?php

namespace App\Mail;

use App\Models\PurchaseOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class PurchaseOrderApproved extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public PurchaseOrder $order;

    public function __construct(PurchaseOrder $order)
    {
        $this->order = $order;
    }

    public function build()
    {
        $pdf = Pdf::loadView('emails.purchase_order', ['order' => $this->order]);

        return $this->subject('Purchase Order Approved #' . $this->order->id)
            ->view('emails.purchase_order')
            ->attachData($pdf->output(), 'purchase-order-' . $this->order->id . '.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}
