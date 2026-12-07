<?php

use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\MedicationController;
use App\Http\Controllers\Admin\PatientController as AdminPatientController;
use App\Http\Controllers\Admin\SpecialtyController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DoctorAppointmentController;
use App\Http\Controllers\DoctorAvailabilityController;
use App\Http\Controllers\DoctorController as PublicDoctorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientAppointmentController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\SpecialtyController as PublicSpecialtyController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DoctorProfileController;
use App\Http\Controllers\MedicalFileController;
use App\Http\Controllers\ProfileController;

// ===================== Site public (tout le monde) =====================
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/doctors', [PublicDoctorController::class, 'index'])->name('doctor.index');                       // A11
Route::get('/doctors/{doctor}', [PublicDoctorController::class, 'show'])->name('doctor.show');                // A11
Route::get('/specialties/{specialty}', [PublicSpecialtyController::class, 'show'])->name('specialty.show');   // A11

// ===================== Connexion (visiteurs non connectés) =====================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');          // A13
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ===================== Espace patient (patients connectés) =====================
Route::middleware(['auth', 'role:patient'])->group(function () {
    Route::get('/doctors/{doctor}/book', [AppointmentController::class, 'create'])->name('appointment.create');
    Route::post('/doctors/{doctor}/book', [AppointmentController::class, 'store'])->name('appointment.store');

    Route::prefix('my')->name('my.')->group(function () {
        // --- Personne B (B13, B16) : /my/appointments, /my/record, /my/profile ---
        Route::get('/appointments', [PatientAppointmentController::class, 'index'])->name('appointment.index');
        Route::get('/appointments/{appointment}/edit', [PatientAppointmentController::class,
            'edit'])->name('appointment.edit');
        Route::put('/appointments/{appointment}', [PatientAppointmentController::class,
            'update'])->name('appointment.update');
        Route::patch('/appointments/{appointment}/cancel', [PatientAppointmentController::class,
            'cancel'])->name('appointment.cancel');
        Route::get('/record', [MedicalRecordController::class, 'mine'])->name('record');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');           // B16
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');       // B16
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update'); // B16
    });
});

// ===================== Espace médecin (médecins connectés) =====================
Route::middleware(['auth', 'role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
    // --- Personne A (A16) : /doctor/availabilities, /doctor/profile ---
    Route::get('/availabilities', [DoctorAvailabilityController::class, 'edit'])->name('availability.edit');
    Route::put('/availabilities', [DoctorAvailabilityController::class, 'update'])->name('availability.update');
    Route::get('/profile', [DoctorProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [DoctorProfileController::class, 'update'])->name('profile.update');

    // --- Personne B (B14, B15) : /doctor/appointments, consultations, dossiers, fichiers ---
    Route::get('/appointments', [DoctorAppointmentController::class, 'index'])->name('appointment.index');
    Route::patch('/appointments/{appointment}/status', [DoctorAppointmentController::class,
        'updateStatus'])->name('appointment.status');
    Route::get('/appointments/{appointment}/consultation/create', [ConsultationController::class,
        'create'])->name('consultation.create');
    Route::post('/appointments/{appointment}/consultation', [ConsultationController::class,
        'store'])->name('consultation.store');
    Route::get('/patients/{patient}/record', [MedicalRecordController::class,
        'forDoctor'])->name('patient.record');

    Route::patch('/lab-tests/{labTest}', [MedicalFileController::class,
        'updateLabTest'])->name('lab-test.update');      // B15
    Route::patch('/radiologies/{radiology}', [MedicalFileController::class,
        'updateRadiology'])->name('radiology.update'); // B15

    // --- Le médecin ajoute / supprime un rendez-vous ---
    Route::get('/appointments/create', [DoctorAppointmentController::class, 'create'])->name('appointment.create');
    Route::post('/appointments', [DoctorAppointmentController::class, 'store'])->name('appointment.store');
    Route::delete('/appointments/{appointment}', [DoctorAppointmentController::class, 'destroy'])->name('appointment.destroy');

    // --- Modifier / déplacer un rendez-vous (même après acceptation) ---
    Route::get('/appointments/{appointment}/reschedule', [DoctorAppointmentController::class, 'editSchedule'])->name('appointment.reschedule');
    Route::patch('/appointments/{appointment}/reschedule', [DoctorAppointmentController::class, 'reschedule'])->name('appointment.reschedule.update');

    // --- CRUD consultation : ordonnance, analyses, radios ---
    Route::get('/consultations', [ConsultationController::class, 'index'])->name('consultation.index');
    Route::get('/consultations/{consultation}/edit', [ConsultationController::class, 'edit'])->name('consultation.edit');
    Route::put('/consultations/{consultation}', [ConsultationController::class, 'update'])->name('consultation.update');
    Route::delete('/consultations/{consultation}/prescription', [ConsultationController::class, 'destroyPrescription'])->name('prescription.destroy');
    Route::post('/consultations/{consultation}/lab-tests', [MedicalFileController::class, 'storeLabTest'])->name('lab-test.store');
    Route::delete('/lab-tests/{labTest}', [MedicalFileController::class, 'destroyLabTest'])->name('lab-test.destroy');
    Route::post('/consultations/{consultation}/radiologies', [MedicalFileController::class, 'storeRadiology'])->name('radiology.store');
    Route::delete('/radiologies/{radiology}', [MedicalFileController::class, 'destroyRadiology'])->name('radiology.destroy');
});

// ===================== Back-office (admin connecté) =====================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');            // A12

    // --- Personne A ---
    Route::resource('cities', CityController::class)->names('city');                       // A7
    Route::resource('specialties', SpecialtyController::class)->names('specialty');        // A8
    Route::resource('medications', MedicationController::class)->names('medication');      // A8
    Route::patch('doctors/{doctor}/validate', [DoctorController::class, 'toggleValidation'])->name('doctor.validate'); // A9
    Route::resource('doctors', DoctorController::class)->names('doctor');                  // A9

    // --- Personne B ---
    Route::resource('patients', AdminPatientController::class)->names('patient');          // B6
    Route::get('patients/{patient}/record', [MedicalRecordController::class, 'forAdmin'])->name('patient.record');
});

// ===================== Tous les utilisateurs connectés =====================
Route::middleware('auth')->group(function () {
    // --- Personne B (B13) : /notifications, /prescriptions/{prescription} ---
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notification.index');
    Route::post('/notifications/read', [NotificationController::class,
        'markAllRead'])->name('notification.read');
    Route::get('/prescriptions/{prescription}', [PrescriptionController::class,
        'show'])->name('prescription.show');
});
