<?php
// File purpose: Verifies IDOR security patches for patient radiology reports | Agent role: test_generator_e2e | Date: 2026-02-20 | Changelog: // changes: initialized security tests with strict type hinting for IDEs

namespace Tests\Feature;

use App\Models\User;
use App\Models\Patient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RadiologyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RadiologyReportSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_view_their_own_report()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create(['role' => 'patient']);
        $patient = Patient::factory()->create(['email' => $user->email, 'created_by_user_id' => $user->id]);

        $order = Order::factory()->create(['patient_id' => $patient->id]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);
        $report = RadiologyReport::factory()->create(['order_item_id' => $orderItem->id]);

        $response = $this->actingAs($user)->get("/radiology/reports/{$report->id}");

        $response->assertStatus(200);
    }

    public function test_patient_cannot_view_another_patients_report()
    {
        $patientA = Patient::factory()->create();
        $order = Order::factory()->create(['patient_id' => $patientA->id]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);
        $report = RadiologyReport::factory()->create(['order_item_id' => $orderItem->id]);

        /** @var \App\Models\User $maliciousUser */
        $maliciousUser = User::factory()->create(['role' => 'patient']);
        Patient::factory()->create(['email' => $maliciousUser->email]);

        $response = $this->actingAs($maliciousUser)->get("/radiology/reports/{$report->id}");

        $response->assertStatus(403);
    }
}
