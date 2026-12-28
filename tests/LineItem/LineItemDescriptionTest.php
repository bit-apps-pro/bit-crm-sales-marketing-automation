<?php

use BitApps\Crm\Model\LineItem;
use BitApps\Crm\Services\LineItemService;

/**
 * Line item descriptions longer than 255 characters are kept whole.
 *
 * @internal
 *
 * @coversNothing
 */
class LineItemDescriptionTest extends BaseTestCase
{
    /**
     * @test
     *
     * @group api
     */
    public function longDescriptionsAreStored()
    {
        $description = str_repeat('Design and development work. ', 20);
        $service = new LineItemService(987654, 'invoice');

        $service->syncLineItems(
            [['product_name' => 'Consulting', 'unit_price' => 80, 'quantity' => 2, 'description' => $description]],
            null,
            LineItem::TAX_NO_TAX
        );

        $lineItem = $service->getLineItems()[0];

        $this->assertGreaterThan(255, \strlen($description));
        $this->assertSame($description, $lineItem['description']);

        $service->deleteLineItems();
    }
}
