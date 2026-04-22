<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AnesthesiaRecordController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentRequestController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BedController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BillableEventController;
use App\Http\Controllers\BloodBankController;
use App\Http\Controllers\CarePlanController;
use App\Http\Controllers\ClinicalNoteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmergencyController;
use App\Http\Controllers\EmergencyTriageController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FormularyController;
use App\Http\Controllers\InsuranceContractController;
use App\Http\Controllers\InsurancePolicyController;
use App\Http\Controllers\InsuranceProviderController;
use App\Http\Controllers\IPDPrescriptionController;
use App\Http\Controllers\IPDMedicationController;
use App\Http\Controllers\LabController;
use App\Http\Controllers\LabInventoryController;
use App\Http\Controllers\LabPartnerController;
use App\Http\Controllers\LabResultController;
use App\Http\Controllers\MedicationAdministrationController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatLinkController;
use App\Http\Controllers\MentionSearchController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NursingNoteController;
use App\Http\Controllers\NursingStationController;
use App\Http\Controllers\OperatingTheaterController;
use App\Http\Controllers\OperativeNoteController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderSetController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientPortalController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\PharmacyBillingController;
use App\Http\Controllers\PharmacyInventoryController;
use App\Http\Controllers\PharmacyDispensationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RadiologyController;
use App\Http\Controllers\RadiologyReportController;
use App\Http\Controllers\RadiologyScheduleController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShiftHandoverController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TestCatalogueController;
use App\Http\Controllers\UnifiedOrderController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VitalController;
use App\Http\Controllers\SystemTemplateController;
use App\Http\Controllers\QueueDisplayController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Localization Switcher
Route::get('language/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'ar'])) {
        session()->put('locale', $locale);
    }
    return redirect()->back();
})->name('language.switch');

// --- PUBLIC QUEUE DISPLAY (No Auth — for wall-mounted TVs) ---
Route::get('/queue/{department}', [QueueDisplayController::class, 'show'])
    ->name('queue.display')
    ->where('department', 'clinic|lab|pharmacy');

Route::middleware(['auth', 'verified'])->group(function () {

    // --- 1. DASHBOARD & CORE ---
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // User Management (Staff Directory)
    Route::resource('users', UserController::class);
    Route::post('/users/{user}/generate-summary', [UserController::class, 'generateAiSummary'])->name('users.generate_summary');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // --- INTERNAL CHAT ---
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::prefix('api/chat')->name('chat.')->group(function () {
        Route::get('/conversations', [ChatController::class, 'conversations'])->name('conversations');
        Route::post('/conversations', [ChatController::class, 'createConversation'])->name('conversations.create');
        Route::get('/conversations/{conversation}/messages', [ChatController::class, 'messages'])->name('messages');
        Route::post('/conversations/{conversation}/messages', [ChatController::class, 'sendMessage'])->name('messages.send');
        Route::post('/conversations/{conversation}/read', [ChatController::class, 'markRead'])->name('read');
        Route::get('/users', [ChatController::class, 'searchUsers'])->name('users');
        Route::get('/stream', [ChatController::class, 'stream'])->name('stream');
        Route::get('/mentions/search', [MentionSearchController::class, 'search'])->name('mentions.search');
    });
    Route::get('/chat/link/{type}/{id}', [ChatLinkController::class, 'resolve'])->name('chat.link');

    // --- 2. PATIENTS ---
    Route::post('/patients/check-duplicate', [PatientController::class, 'checkDuplicate'])->name('patients.check-duplicate');
    Route::get('/patients/search', [PatientController::class, 'search'])->name('patients.search');
    Route::get('/patients/{patient}/abnormal-summary', [PatientController::class, 'abnormalSummary'])->name('patients.abnormal-summary');
    Route::get('/patients/{patient}/invoices', [PatientController::class, 'invoiceHistory'])->name('patients.invoiceHistory');
    Route::post('/patients/{patient}/mark-deceased', [PatientController::class, 'markDeceased'])->name('patients.mark-deceased');

    // Generic Vitals Route (For IPD/Emergency - No Appointment needed)
    Route::get('/patients/{patient}/vitals/create', [VitalController::class, 'create'])->name('patients.vitals.create');
    Route::post('/patients/{patient}/vitals', [VitalController::class, 'storeGeneric'])->name('patients.vitals.store');

    // Generic Consultation (For Doctor Rounds)
    Route::get('/patients/{patient}/consultation/create', [ClinicalNoteController::class, 'create'])->name('patients.consultation.create');
    Route::post('/patients/{patient}/consultation', [ClinicalNoteController::class, 'storeGeneric'])->name('patients.consultation.store');

    Route::resource('patients', PatientController::class);

    // --- 3. CLINICAL (OUTPATIENT) ---
    Route::resource('appointments', AppointmentController::class);
    Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.updateStatus');

    // Unified CPOE
    Route::post('/unified/orders/{patient}', [UnifiedOrderController::class, 'store'])->name('unified.orders.store');

    // CPOE & Vitals (Linked to Appointment)
    Route::post('/appointments/{appointment}/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/appointments/{appointment}/vitals/create', [VitalController::class, 'create'])->name('appointments.vitals.create');
    Route::post('/appointments/{appointment}/vitals', [VitalController::class, 'store'])->name('appointments.vitals.store');

    // Consultation
    Route::get('/appointments/{appointment}/consultation', [ClinicalNoteController::class, 'create'])->name('consultation.create');
    Route::post('/appointments/{appointment}/consultation', [ClinicalNoteController::class, 'store'])->name('consultation.store');

    // --- 4. LABORATORY ---
    Route::prefix('lab')->name('lab.')->middleware('role:Lab Technician,Laboratory,Doctor,admin')->group(function () {
        Route::get('/', [LabController::class, 'index'])->name('index');

        // CPOE: Ordering Labs (Doctor/IPD Request)
        Route::get('/requests/create/{patient}', [LabController::class, 'createRequest'])->name('requests.create');
        Route::post('/requests', [LabController::class, 'storeRequest'])->name('requests.store');

        // Workflow Actions
        Route::put('/bulk-status', [LabController::class, 'bulkUpdateStatus'])->name('bulkUpdateStatus');
        Route::post('/offline-sync', [LabController::class, 'offlineSync'])->name('offline-sync');
        Route::get('/offline-collection', function() { return Inertia\Inertia::render('Lab/OfflineCollection'); })->name('offline-collection');
        Route::put('/orders/{orderItem}', [LabController::class, 'updateStatus'])->name('updateStatus');

        // Results Entry
        Route::get('/orders/{orderItem}/results', [LabResultController::class, 'create'])->name('results.create');
        Route::post('/results/bulk', [LabController::class, 'bulkStoreResults'])->name('results.bulk'); // Bulk entry support
        Route::post('/results/{orderItem}', [LabController::class, 'storeResult'])->name('storeResult');

        // Queue Displays
        Route::get('/queue/patient', [\App\Http\Controllers\Lab\QueueDisplayController::class, 'patient'])->name('queue.patient');
        Route::get('/queue/staff', [\App\Http\Controllers\Lab\QueueDisplayController::class, 'staff'])->name('queue.staff');

        // Verification & QC
        Route::post('/results/{labResult}/verify', [LabController::class, 'verifyResult'])->name('results.verify');
        Route::post('/results/{labResult}/reject', [LabController::class, 'rejectResult'])->name('results.reject');
        Route::post('/results/{labResult}/reject-doctor', [LabController::class, 'rejectResultByDoctor'])->name('results.reject.doctor');

        // Reporting & History
        Route::post('/mark-printed', [LabController::class, 'markAsPrinted'])->name('markPrinted');
        Route::get('/history/{patient}', [LabController::class, 'getPatientHistory'])->name('patient.history');
        Route::get('/patients/{patient}/tests/{test}/cumulative', [LabController::class, 'cumulativeReport'])->name('test.cumulative');

        // Settings & Analyzer Mappings
        Route::get('/settings/analyzer-mapping', [\App\Http\Controllers\LabSettingsController::class, 'index'])->name('settings.analyzer-mapping');
        Route::post('/settings/analyzer-mapping', [\App\Http\Controllers\LabSettingsController::class, 'store'])->name('settings.analyzer-mapping.store');
        Route::delete('/settings/analyzer-mapping/{mapping}', [\App\Http\Controllers\LabSettingsController::class, 'destroy'])->name('settings.analyzer-mapping.destroy');
    });

    // --- Lab Review/Print (Accessible by Lab Staff + External Partners) ---
    Route::get('/lab/review/{patientId}', [LabController::class, 'review'])
        ->name('lab.review')
        ->middleware('role:Lab Technician,Laboratory,Doctor,admin,external_lab');

    // --- API for PatientDashboard Popup (Accessible by Nurses too) ---
    Route::get('/lab/results/{orderItem}/report-data', [LabController::class, 'getReportData'])
        ->name('lab.results.report.data')
        ->middleware('role:Lab Technician,Laboratory,Doctor,Nurse,admin');

    // --- Lab Reports ---
    Route::get('/lab/reports', [LabController::class, 'reportsIndex'])
        ->name('lab.reports')
        ->middleware('role:Laboratory,admin');
        
    Route::get('/lab/reports/export', [LabController::class, 'exportReports'])
        ->name('lab.reports.export')
        ->middleware('role:Laboratory,admin');

    Route::get('/lab-inventory/export', [LabInventoryController::class, 'exportCsv'])->name('lab-inventory.export');
    Route::resource('lab-inventory', LabInventoryController::class);
    Route::post('/lab-inventory/{id}/adjust', [LabInventoryController::class, 'adjustStock'])->name('lab-inventory.adjust');

    // --- 5. IPD (INPATIENT & NURSING) ---

    // IPD Management (Admins/Doctors)
    Route::prefix('ipd')->name('ipd.')->group(function () {
        Route::get('/', [BedController::class, 'index'])->name('index'); // Bed Board

        // HOUSEKEEPING & BED TRANSFERS (Added in Phase 2)
        Route::patch('/beds/{bed}/status', [BedController::class, 'updateStatus'])->name('beds.status');
        Route::post('/admissions/{admission}/transfer', [AdmissionController::class, 'transfer'])->name('admissions.transfer');

        // Admissions
        Route::get('/admit', [AdmissionController::class, 'create'])->name('admissions.create');
        Route::post('/admit', [AdmissionController::class, 'store'])->name('admissions.store');
        Route::post('/admissions/{admission}/assign-bed', [AdmissionController::class, 'assignBed'])->name('admissions.assign_bed');
        Route::patch('/discharge/{admission}', [AdmissionController::class, 'discharge'])->name('admissions.discharge');

        // Patient Cockpit (The Synergy Hub)
        Route::get('/patient/{admission}', [AdmissionController::class, 'dashboard'])->name('patient.dashboard');

        // Prescriptions (Doctor CPOE for Meds)
        Route::post('/prescriptions/{admission}', [IPDPrescriptionController::class, 'store'])->name('prescriptions.store');
    });

    // --- IPD MEDICATION AUTOMATION (MAR API) ---
    Route::get('/ipd/medication/{admission}', [IPDMedicationController::class, 'getMar'])->name('ipd.medication.get');
    Route::post('/ipd/medication/{dose}/administer', [IPDMedicationController::class, 'administerDose'])->name('ipd.medication.administer');
    Route::delete('/ipd/medication/{id}', [IPDMedicationController::class, 'destroy'])->name('ipd.medication.destroy');
    Route::get('/ipd/discharge-summary/{admission}', [\App\Http\Controllers\PrintController::class, 'dischargeSummary'])->name('ipd.discharge-summary');

    // Nursing Station
    Route::prefix('nursing')->name('ipd.nursing.')->group(function () {
        Route::get('/', [NursingStationController::class, 'index'])->name('index'); // Active Patients List
        Route::get('/tablet', [NursingStationController::class, 'tablet'])->name('tablet');
    });

    // Shared Clinical Routes (Used by both IPD and Nursing)
    Route::prefix('clinical')->name('ipd.')->group(function () {
        // Nursing Notes
        Route::get('/notes/create/{admission}', [NursingNoteController::class, 'create'])->name('nursing-notes.create');
        Route::post('/notes/{admission}', [NursingNoteController::class, 'store'])->name('nursing-notes.store');

        // MAR (Legacy/Fallback)
        Route::get('/mar/{admission}', [MedicationAdministrationController::class, 'show'])->name('mar.show');
        Route::put('/mar/{medicationAdministration}', [MedicationAdministrationController::class, 'update'])->name('mar.update');

        // Handover
        Route::get('/handover/{admission}', [ShiftHandoverController::class, 'create'])->name('shift-handovers.create');
        Route::post('/handover/{admission}', [ShiftHandoverController::class, 'store'])->name('shift-handovers.store');

        // Care Plans
        Route::get('/care-plan/{admission}', [CarePlanController::class, 'show'])->name('care-plans.show');
        Route::post('/care-plan/{admission}', [CarePlanController::class, 'store'])->name('care-plans.store');
    });

    // --- 6. PHARMACY ---
    Route::prefix('pharmacy')->name('pharmacy.')->middleware('role:Pharmacist,admin')->group(function () {
        Route::get('/', [PharmacyController::class, 'index'])->name('index');

        Route::get('/billing/create/{orderId}', [PharmacyBillingController::class, 'create'])->name('billing.create');
        Route::post('/billing/pay', [PharmacyBillingController::class, 'store'])->name('billing.store');
        Route::post('/dispense/{orderItemId}', [PharmacyDispensationController::class, 'store'])->name('dispense.store');
        Route::post('/return', [\App\Http\Controllers\PharmacyReturnController::class, 'store'])->name('return.store');
        Route::get('/batches/{serviceId}', [PharmacyController::class, 'getBatches'])->name('batches');
        Route::post('/direct-sale', [PharmacyController::class, 'storeDirectSale'])->name('direct-sale.store');
        Route::get('/pos', function () {
            return Inertia::render('Pharmacy/Pos');
        })->name('pos');
    });

    Route::resource('inventory', PharmacyInventoryController::class);

    // --- 7. BLOOD BANK ---
    Route::prefix('blood-bank')->name('blood-bank.')->group(function () {
        Route::get('/', [BloodBankController::class, 'index'])->name('index');
        Route::post('/donors', [BloodBankController::class, 'storeDonor'])->name('donor.store');
        Route::post('/bags', [BloodBankController::class, 'storeBag'])->name('bag.store');
        Route::post('/bags/{id}/verify', [BloodBankController::class, 'verifyBag'])->name('bag.verify');
        Route::post('/bags/{id}/discharge', [BloodBankController::class, 'dischargeBag'])->name('bag.discharge');
        Route::post('/temp', [BloodBankController::class, 'storeTempLog'])->name('temp.store');
        Route::post('/request', [BloodBankController::class, 'storeTransfusionRequest'])->name('request.store');
        Route::post('/assign-bag/{requestId}', [BloodBankController::class, 'assignBag'])->name('assign');
        Route::post('/cross-match/{id}', [BloodBankController::class, 'updateCrossMatch'])->name('cross-match.update');
    });

    // --- 8. RADIOLOGY & OT ---
    Route::prefix('radiology')->name('radiology.')->group(function () {
        Route::get('/', [RadiologyController::class, 'index'])->name('index');
        Route::get('/orders/{orderItem}/schedule', [RadiologyScheduleController::class, 'create'])->name('schedule.create');
        Route::post('/orders/{orderItem}/schedule', [RadiologyScheduleController::class, 'store'])->name('schedule.store');
        Route::get('/orders/{orderItem}/report', [RadiologyReportController::class, 'create'])->name('report.create');
        Route::post('/orders/{orderItem}/report', [RadiologyReportController::class, 'store'])->name('report.store');
        Route::get('/orders/{orderItem}/print', [RadiologyController::class, 'showReport'])->name('report.show');

    // API for Templates
    Route::get('/templates', [\App\Http\Controllers\RadiologyTemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates', [\App\Http\Controllers\RadiologyTemplateController::class, 'store'])->name('templates.store');
    });

    Route::prefix('ot')->name('ot.')->group(function () {
        Route::get('/', [OperatingTheaterController::class, 'index'])->name('index');
        Route::get('/orders/{orderItem}/schedule', [OperatingTheaterController::class, 'create'])->name('schedule.create');
        Route::post('/orders/{orderItem}/schedule', [OperatingTheaterController::class, 'store'])->name('schedule.store');
        Route::get('/orders/{orderItem}/notes', [OperativeNoteController::class, 'create'])->name('operative-notes.create');
        Route::post('/orders/{orderItem}/notes', [OperativeNoteController::class, 'store'])->name('operative-notes.store');
        Route::get('/notes/{operativeNote}/anesthesia', [AnesthesiaRecordController::class, 'create'])->name('anesthesia-record.create');
        Route::post('/notes/{operativeNote}/anesthesia', [AnesthesiaRecordController::class, 'store'])->name('anesthesia-record.store');
    });

    // --- 9. BILLING & FINANCE ---
    Route::prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [BillController::class, 'index'])->name('index');
        Route::get('/{bill}', [BillController::class, 'show'])->name('show');
        Route::post('/create', [BillController::class, 'store'])->name('create');
        Route::post('/{bill}/payment', [BillController::class, 'recordPayment'])->name('recordPayment');
        Route::post('/{bill}/discount', [BillController::class, 'applyDiscount'])->name('applyDiscount');
        Route::delete('/{bill}', [BillController::class, 'destroy'])->name('destroy');
        Route::post('/bulk-pay', [BillController::class, 'bulkPay'])->name('bulkPay');
    });

    Route::get('/billing/{bill}/print', [BillController::class, 'printInvoice'])->name('print.billInvoice');

    // --- 10. EMERGENCY DEPARTMENT ---
    
    // Triage & Registration (Reception / Admin)
    Route::prefix('emergency-triage')->name('emergency.triage.')->middleware('role:Reception,Receptionist,clerk,admin')->group(function () {
        Route::get('/', [EmergencyTriageController::class, 'index'])->name('index');
        Route::post('/', [EmergencyTriageController::class, 'store'])->name('store');
        Route::put('/{visit}', [EmergencyTriageController::class, 'update'])->name('update');
        Route::delete('/{visit}', [EmergencyTriageController::class, 'destroy'])->name('destroy');
    });

    // Clinical Cockpit & Whiteboard (Doctor / Nurse / Admin)
    Route::prefix('emergency')->name('emergency.')->middleware('role:Doctor,Nurse,admin')->group(function () {
        Route::get('/', [EmergencyController::class, 'index'])->name('index');
        
        // The Cockpit
        Route::get('/patient/{id}', [EmergencyController::class, 'show'])->name('show');
        Route::put('/patient/{id}', [EmergencyController::class, 'update'])->name('update');

        // Actions
        Route::post('/patient/{id}/vitals', [EmergencyController::class, 'storeVitals'])->name('vitals.store');
        Route::post('/patient/{id}/order', [EmergencyController::class, 'storeOrder'])->name('order.store');
        Route::post('/patient/{id}/admit', [EmergencyController::class, 'admit'])->name('admit');
        Route::post('/patient/{id}/discharge', [EmergencyController::class, 'discharge'])->name('discharge');
        Route::post('/patient/{id}/transfer', [EmergencyController::class, 'transfer'])->name('transfer');

        // API for Bed Selection Modal
        Route::get('/beds/available', [EmergencyController::class, 'getAvailableBeds'])->name('beds.available');
    });

    // --- 11. ADMIN & CONFIGURATION ---
    Route::middleware(['auth'])->prefix('admin')->group(function () {
        Route::resource('services', ServiceController::class);
        Route::resource('test-catalogue', TestCatalogueController::class)->names('test-catalogue');
        Route::resource('lab-departments', \App\Http\Controllers\Admin\LabDepartmentController::class);
        Route::post('lab-departments/toggle-mode', [\App\Http\Controllers\Admin\LabDepartmentController::class, 'toggleMode'])->name('lab-departments.toggle-mode');
        Route::resource('templates', TemplateController::class);
        Route::resource('system-templates', SystemTemplateController::class)->except(['create', 'show', 'edit']);
        Route::resource('order-sets', OrderSetController::class);
        Route::resource('beds', \App\Http\Controllers\Admin\BedConfigController::class)->names('admin.beds');
        Route::post('wards', [\App\Http\Controllers\Admin\BedConfigController::class, 'storeWard'])->name('admin.wards.store');
        Route::resource('formulary', FormularyController::class);

        Route::resource('insurance-providers', InsuranceProviderController::class);
        Route::resource('insurance-policies', InsurancePolicyController::class);
        Route::get('/insurance-providers/{provider}/contracts', [InsuranceContractController::class, 'edit'])->name('insurance-contracts.edit');
        Route::put('/insurance-providers/{provider}/contracts', [InsuranceContractController::class, 'update'])->name('insurance-contracts.update');
        Route::get('/insurance-providers/{provider}/claims', [InsuranceProviderController::class, 'claims'])->name('insurance-providers.claims');
        Route::get('/insurance-providers/{provider}/print-report', [InsuranceProviderController::class, 'printClaimsReport'])->name('insurance-providers.printReport');

        Route::resource('lab-partners', LabPartnerController::class)->middleware('role:admin');
        Route::post('/lab-partners/{labPartner}/payment', [LabPartnerController::class, 'recordPayment'])->name('lab-partners.payment')->middleware('role:admin');

        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index')->middleware('permission:view_finance');
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index')->middleware('permission:view_finance');
        Route::get('/payroll/calculate/{user}', [PayrollController::class, 'calculateCommission'])->name('payroll.calculate');
        Route::post('/payroll', [PayrollController::class, 'store'])->name('payroll.store');
        Route::get('/payroll/report', [PayrollController::class, 'report'])->name('payroll.report');
        Route::get('/billable-events', [BillableEventController::class, 'index'])->name('admin.billable-events.index');
        Route::post('/billable-events/generate', [BillableEventController::class, 'generateBill'])->name('admin.billable-events.generate-bill');

        Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings.index')->middleware('permission:manage_settings');
        Route::post('/settings', [SettingsController::class, 'update'])->name('admin.settings.update')->middleware('permission:manage_settings');
        Route::get('/audit-trail', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/department', [AnalyticsController::class, 'departmentReport'])->name('analytics.department');
        Route::get('/analytics/insurance', [AnalyticsController::class, 'insuranceAnalytics'])->name('analytics.insurance');
        Route::get('/analytics/staff', [AnalyticsController::class, 'staffPerformance'])->name('analytics.staff');
        Route::get('/analytics/export', [AnalyticsController::class, 'exportCsv'])->name('analytics.export');

        // Clinics Management
        Route::resource('clinics', \App\Http\Controllers\ClinicController::class);
    });
});

// --- API & EXTERNAL ---
Route::get('/api/services/search', [ServiceController::class, 'searchApi'])->name('api.services.search');
Route::get('/api/system-templates', [SystemTemplateController::class, 'apiIndex'])->name('api.system-templates.index')->middleware('auth');
Route::middleware('auth')->prefix('api/ai')->name('api.ai.')->group(function () {
    Route::get('/history', [\App\Http\Controllers\Api\AiController::class, 'getHistory'])->name('history');
    Route::post('/clear-history', [\App\Http\Controllers\Api\AiController::class, 'clearHistory'])->name('clear-history');
    Route::post('/ask', [\App\Http\Controllers\Api\AiController::class, 'ask'])->name('ask')->middleware('throttle:30,1');
    Route::post('/upload', [\App\Http\Controllers\Api\AiController::class, 'upload'])->name('upload');
    Route::post('/interactions', [\App\Http\Controllers\Api\AiController::class, 'checkInteractions'])->name('interactions')->middleware('throttle:20,1');
    Route::post('/diagnose', [\App\Http\Controllers\Api\AiController::class, 'diagnose'])->name('diagnose')->middleware('throttle:10,1');
});

Route::prefix('portal')->middleware('auth:patient_portal,web')->name('portal.')->group(function () {
    Route::get('/dashboard', [PatientPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/appointments', [PatientPortalController::class, 'appointments'])->name('appointments');
    Route::get('/bills', [PatientPortalController::class, 'bills'])->name('bills');
    Route::get('/request-appointment', [PatientPortalController::class, 'createAppointment'])->name('appointments.create');
    Route::post('/request-appointment', [AppointmentController::class, 'storeRequest'])->name('appointments.store');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}', [MessageController::class, 'store'])->name('messages.store');

    // Patient Portal Enhancements
    Route::get('/lab-results', [PatientPortalController::class, 'labResults'])->name('lab-results');
    Route::get('/prescriptions', [PatientPortalController::class, 'prescriptions'])->name('prescriptions');
    Route::get('/doctors/{doctor}', [PatientPortalController::class, 'doctorShow'])->name('doctors.show');
});

// --- RECEPTION SERVICE REQUESTS (Admin / Receptionist only) ---
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/reception/service-request', [ServiceRequestController::class, 'index'])->name('service-request.index');
    Route::get('/reception/service-request/search-patients', [ServiceRequestController::class, 'searchPatients'])->name('service-request.search');
    Route::post('/reception/service-request', [ServiceRequestController::class, 'store'])->name('service-request.store');
});

Route::middleware(['auth', 'role:external_lab'])->group(function () {
    Route::get('/partner-portal', [LabPartnerController::class, 'portalDashboard'])->name('lab-partner.portal');
    Route::get('/partner-portal/create', [LabPartnerController::class, 'createOrder'])->name('lab-partner.createOrder');
    Route::post('/partner-portal/store', [LabPartnerController::class, 'storeOrder'])->name('lab-partner.storeOrder');
});

// --- APPOINTMENT REQUESTS (Reception / Admin) ---
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/appointment-requests', [AppointmentRequestController::class, 'index'])->name('appointment-requests.index');
    Route::post('/appointment-requests/{appointment}/approve', [AppointmentRequestController::class, 'approve'])->name('appointment-requests.approve');
    Route::post('/appointment-requests/{appointment}/reject', [AppointmentRequestController::class, 'reject'])->name('appointment-requests.reject');
});

Route::get('/verify-2fa', function () {
    return Inertia::render('Auth/Verify2Fa');
})->name('2fa.index');

Route::post('/verify-2fa', function (Illuminate\Http\Request $request) {
    if ($request->code == session('2fa_code')) {
        session(['2fa_verified' => true]);
        return redirect()->intended('/dashboard');
    }
    return back()->withErrors(['code' => 'Invalid code.']);
})->name('2fa.verify');

require __DIR__.'/auth.php';
