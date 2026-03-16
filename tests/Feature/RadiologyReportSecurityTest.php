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

        $order = new Order(['order_number' => 'ORD-1234', 'status' => 'Pending']);
        $order->patient_id = $patient->id;
        $order->save();

        $service = \App\Models\Service::create(['name' => 'Test Service', 'department' => 'Radiology', 'price' => 100, 'code' => 'RAD123', 'status' => 'Active']);

        $orderItem = new OrderItem(['status' => 'Pending']);
        $orderItem->service_id = $service->id;
        $service = \App\Models\Service::create(['name' => 'Test Service', 'department' => 'Radiology', 'price' => 100, 'code' => 'RAD124', 'status' => 'Active']);

        $orderItem = new OrderItem(['status' => 'Pending']);
        $orderItem->service_id = $service->id;
        $orderItem->order_id = $order->id;
        $orderItem->save();

        $report = new RadiologyReport(['report_text' => 'Test', 'reported_by_user_id' => $user->id]);
        $report->order_item_id = $orderItem->id;
        $report->save();

        $response = $this->actingAs($user)->get("/radiology/orders/{$orderItem->id}/print");

        $response->assertStatus(200);
    }

    public function test_patient_cannot_view_another_patients_report()
    {
        $patientA = Patient::factory()->create();
        $order = new Order(['order_number' => 'ORD-1235', 'status' => 'Pending']);
        $order->patient_id = $patientA->id;
        $order->save();

        $service2 = \App\Models\Service::create(['name' => 'Test Service 2', 'department' => 'Radiology', 'price' => 100, 'code' => 'RAD125', 'status' => 'Active']);
        $orderItem = new OrderItem(['status' => 'Pending']);
        $orderItem->service_id = $service2->id;
        $orderItem->order_id = $order->id;
        $orderItem->save();

        $report = new RadiologyReport(['report_text' => 'Test', 'reported_by_user_id' => User::factory()->create()->id]);
        $report->order_item_id = $orderItem->id;
        $report->save();

        /** @var \App\Models\User $maliciousUser */
        $maliciousUser = User::factory()->create(['role' => 'patient']);
        Patient::factory()->create(['email' => $maliciousUser->email]);

        $response = $this->actingAs($maliciousUser)->get("/radiology/orders/{$orderItem->id}/print");

        $response->assertStatus(403);
    }
}
