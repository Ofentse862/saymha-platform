<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ApplicationReviewController;
use App\Http\Controllers\Admin\CourseContentController;
use App\Http\Controllers\Admin\RecordController;
use App\Http\Controllers\Admin\VolunteerAdminController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\Admin\EnrolmentAdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TwoFactorController;
use App\Support\SafeRedirect;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', fn () => view('pages.home'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    Route::get('/auth/google/confirm', [GoogleController::class, 'confirmForm'])->name('google.confirm');
    Route::post('/auth/google/confirm', [GoogleController::class, 'confirm']);
    Route::get('/forgot-password', fn () => view('auth.forgot'))->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'request'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:60,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:30,60');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', fn () => view('auth.verify'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect(SafeRedirect::path($request->session()->pull('intent')));
    })->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent.');
    })->middleware('throttle:3,1')->name('verification.send');
});


// My SAYMHA (Level 2: signed in with a verified email).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/my-saymha', [PortalController::class, 'dashboard'])->name('portal');
    Route::get('/membership/apply', fn () => redirect('/apply/membership'));
    Route::get('/research/submit', fn () => redirect('/apply/research'));
    Route::get('/volunteer/apply', fn () => redirect('/apply/volunteer'));
    Route::get('/enrol/{course:slug}', [LearningController::class, 'enrolFormBySlug']);
    Route::post('/enrol/{course:slug}', [LearningController::class, 'enrolBySlug']);
    Route::get('/enrol-{n}', [LearningController::class, 'enrolForm'])->whereNumber('n');
    Route::post('/enrol-{n}', [LearningController::class, 'enrol'])->whereNumber('n');
    Route::get('/my-saymha/profile', [PortalController::class, 'profile']);
    Route::post('/my-saymha/profile', [PortalController::class, 'saveProfile']);
    Route::get('/my-saymha/notifications', [PortalController::class, 'notifications']);
    Route::get('/my-saymha/settings', [PortalController::class, 'settings']);
    Route::post('/my-saymha/settings/password', [PortalController::class, 'changePassword']);
    Route::post('/my-saymha/settings/sign-out-others', [PortalController::class, 'signOutOthers']);
    Route::get('/my-saymha/settings/export', [PortalController::class, 'export'])->middleware('throttle:5,10');
    Route::post('/my-saymha/settings/delete', [PortalController::class, 'deleteAccount'])->middleware('throttle:5,10');
    Route::get('/my-saymha/membership', [PortalController::class, 'membership']);
    Route::get('/my-saymha/volunteering', [PortalController::class, 'volunteering']);
    Route::get('/my-saymha/research', [PortalController::class, 'research']);
    Route::post('/my-saymha/membership/renew', [PortalController::class, 'renew'])->middleware('throttle:10,10');
    Route::get('/my-saymha/membership/card', [PortalController::class, 'card']);
    Route::get('/my-saymha/payments', [PortalController::class, 'payments']);
    Route::get('/my-saymha/payments/{payment}/receipt', [PortalController::class, 'receipt']);
    Route::post('/pay/{payment}', [PaymentController::class, 'pay']);
    Route::get('/payments/callback', [PaymentController::class, 'callback']);
    Route::get('/my-saymha/learning', [LearningController::class, 'myLearning']);
    Route::get('/my-saymha/learning/{course:slug}', [LearningController::class, 'course']);
    Route::get('/my-saymha/learning/{course:slug}/lessons/{lesson}', [LearningController::class, 'lesson'])->whereNumber('lesson');
    Route::post('/my-saymha/learning/{course:slug}/lessons/{lesson}/complete', [LearningController::class, 'completeLesson'])->whereNumber('lesson')->middleware('throttle:60,1');
    Route::get('/my-saymha/learning/{course:slug}/quiz', [LearningController::class, 'quiz']);
    Route::post('/my-saymha/learning/{course:slug}/quiz', [LearningController::class, 'submitQuiz'])->middleware('throttle:20,10');
    Route::get('/my-saymha/certificates/{reference}', [LearningController::class, 'certificate']);
    Route::get('/my-saymha/volunteering/hours', [PortalController::class, 'hours']);
    Route::post('/my-saymha/volunteering/hours', [PortalController::class, 'logHours'])->middleware('throttle:30,10');
    Route::post('/my-saymha/volunteering/hours/{hour}/delete', [PortalController::class, 'deleteHours']);
    Route::get('/my-saymha/certificates', [LearningController::class, 'myCertificates']);
    Route::get('/apply/{kind}', [ApplicationController::class, 'start'])->where('kind', 'membership|volunteer|research|editorial|fellowship');
    Route::get('/my-saymha/applications', [ApplicationController::class, 'index']);
    Route::get('/my-saymha/applications/{application}', [ApplicationController::class, 'show']);
    Route::get('/my-saymha/applications/{application}/edit/{step}', [ApplicationController::class, 'edit'])->whereNumber('step');
    Route::post('/my-saymha/applications/{application}/edit/{step}', [ApplicationController::class, 'save'])->whereNumber('step');
    Route::post('/my-saymha/applications/{application}/submit', [ApplicationController::class, 'submit']);
    Route::post('/my-saymha/applications/{application}/withdraw', [ApplicationController::class, 'withdraw']);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/two-factor', [TwoFactorController::class, 'show']);
    Route::post('/two-factor', [TwoFactorController::class, 'verify'])->middleware('throttle:10,5');
});

// Administration (staff only; per-kind permission checked again in the controller).
Route::middleware(['auth', 'verified', 'admin.access', 'staff'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'overview']);
    Route::get('/search', [AdminController::class, 'search'])->middleware('throttle:60,1');
    Route::get('/users', [AdminController::class, 'users']);
    Route::get('/users.csv', [AdminController::class, 'usersCsv'])->middleware('throttle:10,1');
    Route::get('/users/{user}', [AdminController::class, 'user'])->whereNumber('user');
    Route::get('/memberships', [AdminController::class, 'memberships']);
    Route::post('/payments/{payment}/refund', [AdminController::class, 'refund'])->middleware('throttle:20,1');
    Route::get('/courses/{course}', [CourseContentController::class, 'show']);
    Route::post('/courses/{course}/settings', [CourseContentController::class, 'settings']);
    Route::post('/courses/{course}/lessons', [CourseContentController::class, 'saveLesson']);
    Route::post('/courses/{course}/lessons/{lesson}', [CourseContentController::class, 'saveLesson']);
    Route::post('/courses/{course}/lessons/{lesson}/delete', [CourseContentController::class, 'deleteLesson']);
    Route::post('/courses/{course}/questions', [CourseContentController::class, 'saveQuestion']);
    Route::post('/courses/{course}/questions/{question}', [CourseContentController::class, 'saveQuestion']);
    Route::post('/courses/{course}/questions/{question}/delete', [CourseContentController::class, 'deleteQuestion']);
    Route::get('/volunteers', [VolunteerAdminController::class, 'index']);
    Route::get('/volunteers.csv', [VolunteerAdminController::class, 'csv'])->middleware('throttle:10,1');
    Route::get('/volunteers/roles', [VolunteerAdminController::class, 'roles']);
    Route::get('/volunteers/roles/new', [VolunteerAdminController::class, 'roleForm']);
    Route::post('/volunteers/roles', [VolunteerAdminController::class, 'roleSave']);
    Route::get('/volunteers/roles/{role}', [VolunteerAdminController::class, 'roleForm'])->whereNumber('role');
    Route::post('/volunteers/roles/{role}', [VolunteerAdminController::class, 'roleSave'])->whereNumber('role');
    Route::get('/volunteers/hours', [VolunteerAdminController::class, 'hours']);
    Route::post('/volunteers/hours/{hour}/{decision}', [VolunteerAdminController::class, 'decideHours']);
    Route::post('/volunteers/{relationship}/status', [VolunteerAdminController::class, 'setStatus']);
    Route::post('/volunteers/{user}/certificate', [VolunteerAdminController::class, 'certificate']);
    Route::post('/volunteers/certificates/{certificate}/revoke', [VolunteerAdminController::class, 'revokeCertificate']);
    Route::post('/users/{user}/role', [AdminController::class, 'setRole']);
    Route::post('/users/{user}/status', [AdminController::class, 'setStatus']);
    Route::get('/records/{type}', [RecordController::class, 'index']);
    Route::get('/records/{type}/new', [RecordController::class, 'form']);
    Route::post('/records/{type}', [RecordController::class, 'save']);
    Route::get('/records/{type}/{record}', [RecordController::class, 'form'])->whereNumber('record');
    Route::post('/records/{type}/{record}', [RecordController::class, 'save'])->whereNumber('record');
    Route::get('/enquiries', [AdminController::class, 'enquiries']);
    Route::post('/enquiries/{enquiry}', [AdminController::class, 'enquiryStatus']);
    Route::get('/finance', [AdminController::class, 'finance']);
    Route::get('/finance.csv', [AdminController::class, 'financeCsv'])->middleware('throttle:10,1');
    Route::get('/settings', [AdminController::class, 'settings']);
    Route::post('/settings', [AdminController::class, 'saveSettings']);
    Route::post('/settings/quote', [AdminController::class, 'saveQuote']);
    Route::post('/settings/membership-fee', [AdminController::class, 'saveMembershipFee']);
    Route::get('/audit', [AdminController::class, 'audit_log']);
    Route::get('/learning', [EnrolmentAdminController::class, 'index']);
    Route::post('/enrolments/{enrolment}/result', [EnrolmentAdminController::class, 'result']);
    Route::post('/courses/{course}/fee', [EnrolmentAdminController::class, 'fee']);
    Route::get('/applications', [ApplicationReviewController::class, 'index']);
    Route::get('/applications/{application}', [ApplicationReviewController::class, 'show']);
    Route::get('/applications/{application}/document/{field}', [ApplicationReviewController::class, 'document']);
    Route::post('/applications/{application}/{action}', [ApplicationReviewController::class, 'act']);
});

// Public informational pages (Level 1: no account needed).
Route::post('/enquiries/{kind}', [PublicController::class, 'enquire'])->middleware('throttle:6,10');
Route::get('/events', fn () => view('events', ['events' => \App\Http\Controllers\Admin\RecordController::published('event')]));
Route::get('/sitemap.xml', function () {
    $paths = collect(['/', '/volunteer', '/volunteer/opportunities', '/volunteer/training', '/events', '/research-library', '/search', '/opportunities', '/editorial', '/fellowships', '/chapters', '/oli/mind-and-wellbeing', '/oli/neurodiversity-and-inclusion'])->reject(fn ($p) => $p === '/search')
        ->merge(collect(File::files(resource_path('views/pages')))->map(fn ($f) => Str::before($f->getFilename(), '.blade.php'))->reject(fn ($n) => in_array($n, ['home', 'course', 'programme', 'pillar', 'volunteer', 'volunteer-opportunities', 'volunteer-training', 'get-help', 'volunteering', 'chapters', 'opportunities'], true))->map(fn ($n) => '/'.$n))->unique()->values();
    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$paths->map(fn ($p) => '<url><loc>'.e(rtrim((string) config('app.url'), '/').($p === '/' ? '/' : $p)).'</loc></url>')->implode('').'</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
});
Route::get('/search', [PublicController::class, 'search'])->middleware('throttle:60,1');
Route::get('/research-library', [PublicController::class, 'library']);
Route::post('/sponsor-a-child', [DonationController::class, 'start'])->middleware('throttle:10,10');
Route::get('/thank-you', [DonationController::class, 'thanks']);
Route::post('/webhooks/paystack', [PaymentController::class, 'webhook'])->middleware('throttle:120,1');
Route::get('/verify-member/{number}', [LearningController::class, 'verifyMember'])->middleware('throttle:30,1');
Route::get('/verify/{reference}', [LearningController::class, 'verify'])->middleware('throttle:30,1');
Route::redirect('/volunteering', '/volunteer', 301);
Route::redirect('/get-help', '/contact', 301);
Route::get('/volunteer', fn () => view('pages.volunteer'));
Route::get('/volunteer/opportunities', fn () => view('pages.volunteer-opportunities'));
Route::get('/volunteer/training', fn () => view('pages.volunteer-training'));
Route::get('/opportunities', [HubController::class, 'opportunities']);
Route::get('/opportunities/{key}', [HubController::class, 'opportunity']);
Route::get('/programmes/{key}', [HubController::class, 'programme']);
Route::get('/courses/{slug}', [HubController::class, 'course']);
Route::get('/editorial', [HubController::class, 'editorial']);
Route::get('/editorial/{key}', [HubController::class, 'publication']);
Route::get('/fellowships', [HubController::class, 'fellowships']);
Route::get('/fellowships/{key}', [HubController::class, 'cohort']);
Route::get('/chapters', [HubController::class, 'chapters']);
Route::get('/oli/{slug}', [HubController::class, 'collection']);
Route::get('/{page}', fn (string $page) => view('pages.'.$page))
    ->where('page', 'about|policies|privacy|terms|accessibility|safeguarding|complaints|contact|course|course-1|course-2|course-3|course-4|course-5|course-6|course-7|course-8|courses|learning|membership|oli|participation|partnerships|pillar|pillar-1|pillar-2|pillar-3|pillar-4|pillar-5|prog-1|prog-2|prog-3|prog-4|prog-5|prog-6|prog-7|prog-8|programme|programmes|research|sponsor|youth-participation');
