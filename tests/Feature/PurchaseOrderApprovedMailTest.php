<?php

namespace Tests\Feature;

use App\Mail\PurchaseOrderApproved;
use App\Models\Document;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurchaseOrderApprovedMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_attaches_the_pdf_from_private_storage(): void
    {
        Storage::fake('s3-private');

        $pdfPath = 'purchase-orders/42/purchase-order-42.pdf';
        Storage::disk('s3-private')->put($pdfPath, '%PDF-test');

        $order = new PurchaseOrder(['id' => 42]);
        $mail = new PurchaseOrderApproved($order, $pdfPath);
        $mail->build();

        $this->assertCount(1, $mail->diskAttachments);
        $this->assertSame('s3-private', $mail->diskAttachments[0]['disk']);
        $this->assertSame($pdfPath, $mail->diskAttachments[0]['path']);
        $this->assertSame('purchase-order-42.pdf', $mail->diskAttachments[0]['name']);
    }

    public function test_email_resolves_pdf_path_for_older_queued_messages(): void
    {
        Storage::fake('s3-private');

        $pdfPath = 'purchase-orders/42/purchase-order-42.pdf';
        Storage::disk('s3-private')->put($pdfPath, '%PDF-test');
        Document::create([
            'owner_type' => 'PurchaseOrder',
            'owner_id' => '42',
            'name' => 'purchase-order-42.pdf',
            'filename' => $pdfPath,
            'size' => 9,
            'doc_type' => 'purchase-order',
            'file_ext' => 'pdf',
        ]);

        $order = new PurchaseOrder();
        $order->setAttribute('id', 42);
        $mail = new PurchaseOrderApproved($order);
        $mail->build();

        $this->assertCount(1, $mail->diskAttachments);
        $this->assertSame($pdfPath, $mail->diskAttachments[0]['path']);
    }

    public function test_pdf_view_renders_when_seller_and_related_fields_are_missing(): void
    {
        config(['purchase_order.seller' => null]);

        $order = new PurchaseOrder();
        $order->setAttribute('id', 42);
        $order->setRelation('supplier', null);
        $order->setRelation('warehouse', null);
        $order->setRelation('user', null);
        $order->setRelation('lines', collect());

        $html = view('emails.purchase_order', ['order' => $order])->render();

        $this->assertStringContainsString('Purchase Order', $html);
        $this->assertStringContainsString('Our Order No:', $html);
    }
}
