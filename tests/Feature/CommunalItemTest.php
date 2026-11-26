<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cluster;
use App\Models\CommunalItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunalItemTest extends TestCase
{
    use RefreshDatabase;

    protected Cluster $cluster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cluster = Cluster::create([
            'name' => 'Test Cluster',
            'description' => 'Test cluster for communal items',
        ]);
    }

    /**
     * Test replenishment: toggling is_depleted from true to false sets status to available.
     */
    public function test_replenishing_depleted_item_sets_status_to_available(): void
    {
        $item = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Gas LPG',
            'is_depleted' => true,
            'status' => 'depleted',
        ]);

        $this->assertTrue($item->is_depleted);
        $this->assertSame('depleted', $item->status);

        // Replenish the item
        $item->is_depleted = false;
        $item->save();

        $refreshed = $item->fresh();
        $this->assertFalse($refreshed->is_depleted);
        $this->assertSame('available', $refreshed->status);
    }

    /**
     * Test depleting item: toggling is_depleted from false to true sets status to depleted.
     */
    public function test_depleting_item_sets_status_to_depleted(): void
    {
        $item = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Galon Mineral',
            'is_depleted' => false,
            'status' => 'available',
        ]);

        $item->is_depleted = true;
        $item->save();

        $refreshed = $item->fresh();
        $this->assertTrue($refreshed->is_depleted);
        $this->assertSame('depleted', $refreshed->status);
    }

    /**
     * Test updating status directly to available syncs is_depleted to false.
     */
    public function test_setting_status_to_available_syncs_is_depleted_to_false(): void
    {
        $item = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Minyak Goreng',
            'is_depleted' => true,
            'status' => 'depleted',
        ]);

        $item->status = 'available';
        $item->save();

        $refreshed = $item->fresh();
        $this->assertFalse($refreshed->is_depleted);
        $this->assertSame('available', $refreshed->status);
    }

    /**
     * Test updating status directly to depleted syncs is_depleted to true.
     */
    public function test_setting_status_to_depleted_syncs_is_depleted_to_true(): void
    {
        $item = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Beras',
            'is_depleted' => false,
            'status' => 'available',
        ]);

        $item->status = 'depleted';
        $item->save();

        $refreshed = $item->fresh();
        $this->assertTrue($refreshed->is_depleted);
        $this->assertSame('depleted', $refreshed->status);
    }

    /**
     * Test creating item with is_depleted true initializes status to depleted.
     */
    public function test_creating_item_with_is_depleted_true_initializes_depleted_status(): void
    {
        $item = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Detergen',
            'is_depleted' => true,
        ]);

        $refreshed = $item->fresh();
        $this->assertTrue($refreshed->is_depleted);
        $this->assertSame('depleted', $refreshed->status);
    }

    /**
     * Test default_cost and default_price synchronization in saving hook.
     */
    public function test_default_cost_and_price_synchronization(): void
    {
        $item = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Spons Cuci',
            'default_cost' => 15000.00,
            'default_price' => 0.00,
        ]);

        $refreshed = $item->fresh();
        $this->assertEquals('15000.00', $refreshed->default_price);

        $item2 = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Sabun Cuci',
            'default_cost' => 0.00,
            'default_price' => 25000.00,
        ]);

        $refreshed2 = $item2->fresh();
        $this->assertEquals('25000.00', $refreshed2->default_cost);
    }
}
