<?php

namespace Tests\Feature\Admin;

use App\Domain\IAM\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'admin']);
    $this->user->assignRole($role);
});

it('returns clean operational dashboard metrics for marine parts workflow', function () {
    $res = $this->actingAs($this->user)->getJson('/api/admin/dashboard/stats?period=month');

    $res->assertStatus(200)
        ->assertJson(['success' => true])
        ->assertJsonStructure([
            'success',
            'data' => [
                'kpis' => [
                    'total_sales',
                    'collected_amount',
                    'receivable_amount',
                    'total_procurement',
                    'sales_today',
                    'total_orders',
                    'processing_orders',
                    'shipping_orders',
                    'total_quotes',
                    'quote_conversion_rate',
                    'pending_quotes',
                    'deposit_reported_count',
                    'open_po_count',
                    'new_support_count',
                ],
                'revenue_chart' => ['categories', 'series'],
                'recent_activities',
                'top_selling',
            ],
        ]);
});
