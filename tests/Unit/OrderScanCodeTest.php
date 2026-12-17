<?php

namespace Tests\Unit;

use App\Support\OrderScanCode;
use PHPUnit\Framework\TestCase;

class OrderScanCodeTest extends TestCase
{
    public function test_qr_payload_matches_barcode_pipe_format(): void
    {
        $order = (object) [
            'serial' => 'mx-202612345',
            'region_area_num' => 'RUH-N',
        ];

        $this->assertSame('mx-202612345|RUH-N', OrderScanCode::qrPayload($order));
        $this->assertSame(OrderScanCode::barcodePayload($order), OrderScanCode::qrPayload($order));
    }

    public function test_barcode_payload_appends_region_after_pipe(): void
    {
        $order = (object) [
            'serial' => 'mx-202612345',
            'region_area_num' => 'RUH-N',
        ];

        $this->assertSame('mx-202612345|RUH-N', OrderScanCode::barcodePayload($order));
    }

    public function test_payload_stays_serial_when_region_is_empty(): void
    {
        $order = (object) [
            'serial' => 'mx-202612345',
            'region_area_num' => null,
        ];

        $this->assertSame('mx-202612345', OrderScanCode::qrPayload($order));
        $this->assertSame('mx-202612345', OrderScanCode::barcodePayload($order));
    }

    /**
     * @dataProvider scanPayloads
     */
    public function test_identifier_splits_region_from_scan_payload(string $payload, string $expected): void
    {
        $this->assertSame($expected, OrderScanCode::identifier($payload));
    }

    public static function scanPayloads(): array
    {
        return [
            'plain serial' => ['mx-202612345', 'mx-202612345'],
            'qr newline' => ["mx-202612345\nRUH-N", 'mx-202612345'],
            'windows newline' => ["mx-202612345\r\nRUH-N", 'mx-202612345'],
            'barcode pipe' => ['mx-202612345|RUH-N', 'mx-202612345'],
            'scanner flattened space' => ['mx-202612345 RUH-N', 'mx-202612345'],
            'numeric id with region' => ["12345\nRUH-N", '12345'],
            'legacy typed serial no' => ['202612345', '202612345'],
            'reference with spaces stays intact' => ['ORD 123', 'ORD 123'],
        ];
    }
}
