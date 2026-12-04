<?php

declare(strict_types=1);

namespace Tests\Unit\Queue\Events\Order;

use Emoti\CommonResources\Enums\Site;
use Emoti\CommonResources\Queue\Events\Order\OrderInvoiceChanged;
use PHPUnit\Framework\TestCase;

final class OrderInvoiceChangedTest extends TestCase
{
    public function test_round_trip_preserves_all_fields(): void
    {
        $event = new OrderInvoiceChanged(
            id: 99,
            invoiceNeeded: true,
            isB2b: true,
            eligibleAmountCents: 8000,
            orderUuid: '11111111-2222-3333-4444-555555555555',
            sequence: 5,
        );
        $event->setSite(Site::PL);
        $event->setEventId();
        $event->setSendAt();

        $restored = OrderInvoiceChanged::fromArray($event->toArray());

        $this->assertSame(99, $restored->id);
        $this->assertSame(Site::PL, $restored->site());
        $this->assertTrue($restored->invoiceNeeded);
        $this->assertTrue($restored->isB2b);
        $this->assertSame(8000, $restored->eligibleAmountCents);
        $this->assertSame('11111111-2222-3333-4444-555555555555', $restored->orderUuid);
        $this->assertSame(5, $restored->sequence);
    }

    public function test_optional_fields_have_defaults(): void
    {
        $event = new OrderInvoiceChanged(id: 1, invoiceNeeded: false);

        $this->assertFalse($event->isB2b);
        $this->assertSame(0, $event->eligibleAmountCents);
        $this->assertNull($event->orderUuid);
        $this->assertSame(0, $event->sequence);
    }

    public function test_routing_name_version_and_resource_id(): void
    {
        $event = new OrderInvoiceChanged(id: 42, invoiceNeeded: true);

        $this->assertSame('order.invoice_changed', OrderInvoiceChanged::routingName());
        $this->assertSame(1, OrderInvoiceChanged::version());
        $this->assertSame(42, $event->resourceId());
        $this->assertNull($event->resourceUuid());
    }
}
