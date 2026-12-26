<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\RemunerationController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FileVersionController;
use App\Http\Controllers\FileAccessController;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskCommentReactionController;
use App\Models\User;
use App\Notifications\ProjaNotification;
use App\Http\Controllers\LiveKitController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\TaskController;


Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Route pour la page de guide
Route::get('/guide', function () { return Inertia::render('Guide'); })->name('guide');
//Route::get('/guide', function () {
   // return view('guide');
//})->name('guide');

//global search route
Route::middleware(['auth'])->get('/api/search', [\App\Http\Controllers\SearchController::class, 'search']);



// ─── Discussions ───
Route::middleware('auth')->group(function () {
 
    // Page liste des discussions (façon WhatsApp)
    Route::get('/discussions', function () {
        return Inertia::render('Discussions/Index');
    });
 
    // Données JSON paginées consommées par Discussions/Index.jsx
    Route::get('/api/discussions', [DiscussionController::class, 'index']);
 
    // Liste des projets pour le filtre (indépendante de la pagination)
    Route::get('/api/discussions/projects', [DiscussionController::class, 'projects']);
 
    // Page dédiée : la discussion d'UNE tâche, isolée de la fiche complète
    Route::get('/tasks/{task}/discussion', [TaskController::class, 'discussion'])
        ->name('tasks.discussion');

// Conversation privée avec un contact (page dédiée, comme tasks.discussion)
Route::get('/inbox/{contact}', function (\Illuminate\Http\Request $request, User $contact) {
    abort_if($contact->id === $request->user()->id, 404);

    return Inertia::render('Discussions/InboxShow', ['contactId' => $contact->id]);
})->name('inbox.show');
        
 
    // Menu "Plus" de la barre de navigation mobile (n'existe qu'en version Mobile UI)
    Route::get('/more', function () {
        return Inertia::render('Mobile/More/Index');
    });
});
 

Route::get('/about', function () { return Inertia::render('About'); })->name('about');
Route::get('/contact', function () { return Inertia::render('Contact'); })->name('contact');
Route::get('/privacy-policy', function () { return Inertia::render('PrivacyPolicy'); })->name('privacy.policy');
Route::get('/terms-of-service', function () { return Inertia::render('TermsOfService'); })->name('terms.of.service');

// Routes publiques pour passer un Quiz sans se connecter
Route::prefix('q/{token}')->name('quizzes.public.')->group(function () {
    Route::get('/', [\App\Http\Controllers\PublicQuizController::class, 'show'])->name('show');
    Route::post('/start', [\App\Http\Controllers\PublicQuizController::class, 'start'])->name('start');
    Route::get('/take/{attempt}', [\App\Http\Controllers\PublicQuizController::class, 'take'])->name('take');
    Route::post('/save-progress/{attempt}', [\App\Http\Controllers\PublicQuizController::class, 'saveProgress'])->name('save-progress');
    Route::post('/submit/{attempt}', [\App\Http\Controllers\PublicQuizController::class, 'submit'])->name('submit');
    Route::get('/results/{attempt}', [\App\Http\Controllers\PublicQuizController::class, 'results'])->name('results');
});


Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
})->middleware('web')->name('csrf.token');

Route::patch(
    '/user/discussion-email-sharing',
    [UserController::class, 'toggleDiscussionEmailSharing']
)->middleware('auth');

//Remove project consent
Route::delete('/projects/{project}/destroy-with-consent', [ProjectController::class, 'destroyWithConsent'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('projects.destroy.consent');

Route::get('/api/users/search', [\App\Http\Controllers\UserSearchController::class, 'index'])
    ->name('api.users.search')
    ->middleware(['auth']);
    

// Routes protégées par authentification
Route::middleware(['auth', 'verified'])->group(function () {
    
    
    
    Route::get('/test-push', function () {

    $user = User::find(22); // ton utilisateur

    $user->notify(

        new ProjaNotification(
            title: 'Test ProJA',
            message: 'Votre système de notifications fonctionne.',
            url: '/dashboard'
        )

    );

    return 'Notification envoyée';
});


// ============================================================
// Web Push Notifications
// ============================================================
    

Route::prefix('push')->group(function () {

    // Enregistrer l'abonnement du navigateur
    Route::post('/subscribe', [
        \App\Http\Controllers\PushSubscriptionController::class,
        'store'
    ])->name('push.subscribe');


    // Supprimer l'abonnement
    Route::delete('/unsubscribe', [
        \App\Http\Controllers\PushSubscriptionController::class,
        'destroy'
    ])->name('push.unsubscribe');


    // Test d'envoi de notification (à supprimer ou protéger en production)
    Route::get('/test', [
        \App\Http\Controllers\PushSubscriptionController::class,
        'test'
    ])->name('push.test');

});

Route::middleware(['auth'])->group(function () {
    Route::get('/activities/notifications', [ActivityController::class, 'notifications'])
        ->name('activities.notifications');

    Route::post('/activities/notifications/mark-read', [ActivityController::class, 'markNotificationsRead'])
        ->name('activities.notifications.markRead');
});
    

Route::middleware('auth')->group(function () {
    Route::post('/device-tokens', [DeviceTokenController::class, 'store']);
    Route::delete('/device-tokens', [DeviceTokenController::class, 'destroy']);
});

    //LiveKit Routes
    Route::middleware(['auth'])->post('/tasks/{task}/livekit-token', [LiveKitController::class, 'livekitToken']);
    Route::middleware(['auth'])->post('/projects/{project}/livekit-token', [LiveKitController::class, 'livekitTokenForProject']);
    // Routes pour les appels LiveKit
   Route::middleware(['auth'])->post('/projects/{project}/livekit-call/notify', [LiveKitController::class, 'notifyCallStarted']);
   Route::middleware(['auth'])->post('/projects/{project}/livekit-call/end', [LiveKitController::class, 'notifyCallEnded']);
   Route::middleware(['auth'])->post('/projects/{project}/livekit-call/answered', [LiveKitController::class, 'notifyCallAnswered']);
   
   Route::middleware(['auth'])->get('/projects/{project}/livekit-call/status', [LiveKitController::class, 'callStatus']);
   Route::middleware(['auth'])->post('/projects/{project}/livekit-call/join-or-start', [LiveKitController::class, 'joinOrStartCall']);
   Route::middleware(['auth'])->post('/projects/{project}/livekit-call/mute-participant', [LiveKitController::class, 'muteParticipant']);
   Route::middleware(['auth'])->get('/projects/{project}/scheduled-calls', [\App\Http\Controllers\ScheduledCallController::class, 'index']);
   Route::middleware(['auth'])->post('/projects/{project}/scheduled-calls', [\App\Http\Controllers\ScheduledCallController::class, 'store']);
   Route::middleware(['auth'])->delete('/projects/{project}/scheduled-calls/{schedule}', [\App\Http\Controllers\ScheduledCallController::class, 'destroy']);
   Route::middleware(['auth'])->get('/projects/{project}/livekit-call/invite-link', [LiveKitController::class, 'getInviteLink']);


    // Routes Zoom
    Route::prefix('projects/{project}')->group(function () {
        Route::get('/zoom/active', [\App\Http\Controllers\ZoomMeetingController::class, 'active'])->name('api.zoom.active');
        Route::get('/zoom/recent', [\App\Http\Controllers\ZoomMeetingController::class, 'recent'])->name('api.zoom.recent');
        Route::post('/zoom/meetings', [\App\Http\Controllers\ZoomMeetingController::class, 'store'])->name('api.zoom.store');
        Route::get('/zoom/meetings/{meeting}', [\App\Http\Controllers\ZoomMeetingController::class, 'show'])->name('api.zoom.show');
        Route::put('/zoom/meetings/{meeting}/end', [\App\Http\Controllers\ZoomMeetingController::class, 'end'])->name('api.zoom.end');
    });
    
    // Subscription routes
    Route::get('/subscriptions', [App\Http\Controllers\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscriptions/checkout/{plan}', [App\Http\Controllers\SubscriptionController::class, 'checkout'])->name('subscriptions.checkout');
    Route::post('/subscriptions/subscribe', [App\Http\Controllers\SubscriptionController::class, 'subscribe'])->name('subscriptions.subscribe');
    Route::get('/subscriptions/success', [App\Http\Controllers\SubscriptionController::class, 'success'])->name('subscriptions.success');
    Route::get('/subscriptions/cancel', [App\Http\Controllers\SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::get('/settings/billing', [App\Http\Controllers\SubscriptionController::class, 'billing'])->name('settings.billing');
    
    // Route de débogage pour les abonnements (à supprimer en production)
    Route::get('/debug/subscriptions', [App\Http\Controllers\SubscriptionController::class, 'debugSubscriptions'])
        ->name('subscriptions.debug')
        ->middleware('auth');
        
    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/notifications', [ProfileController::class, 'updateNotificationPreferences'])->name('profile.preferences.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/bank-details', [ProfileController::class, 'showBankDetails'])->name('profile.bank-details');
    Route::put('/profile/bank-details', [ProfileController::class, 'updateBankDetails'])->name('profile.update-bank-details');
    // Routes pour le module de recrutement
    Route::resource('recruitment', App\Http\Controllers\RecruitmentController::class);
    
    // Routes pour les candidatures
    Route::prefix('recruitment/{recruitment}')->group(function () {
        Route::get('applications', [App\Http\Controllers\RecruitmentApplicationController::class, 'index'])
            ->name('recruitment.applications.index');
        Route::get('applications/create', [App\Http\Controllers\RecruitmentApplicationController::class, 'create'])
            ->name('recruitment.applications.create');
        Route::post('applications', [App\Http\Controllers\RecruitmentApplicationController::class, 'store'])
            ->name('recruitment.applications.store');
        
        // Routes pour une candidature spécifique
        // Route pour l'exportation Excel des candidatures
        Route::get('applications/export', [App\Http\Controllers\RecruitmentApplicationController::class, 'export'])
            ->name('recruitment.applications.export');
            
        Route::prefix('applications/{application}')->group(function () {
            Route::get('/', [App\Http\Controllers\RecruitmentApplicationController::class, 'show'])
                ->name('recruitment.applications.show');
            Route::put('status', [App\Http\Controllers\RecruitmentApplicationController::class, 'updateStatus'])
                ->name('recruitment.applications.status');
            Route::get('download', [App\Http\Controllers\RecruitmentApplicationController::class, 'downloadResume'])
                ->name('recruitment.applications.download');
            Route::get('download/{fieldName}', [App\Http\Controllers\RecruitmentApplicationController::class, 'downloadCustomFile'])
                ->name('recruitment.applications.download.custom');
            Route::delete('/', [App\Http\Controllers\RecruitmentApplicationController::class, 'destroy'])
                ->name('recruitment.applications.destroy');
        });
    });
    
    // Routes API pour le recrutement
    Route::prefix('api')->group(function () {
        Route::get('/recruitment/statuses', [\App\Http\Controllers\RecruitmentController::class, 'getStatuses']);
        Route::get('/recruitment/types', [\App\Http\Controllers\RecruitmentController::class, 'getTypes']);
        Route::get('/recruitment/experience-levels', [\App\Http\Controllers\RecruitmentController::class, 'getExperienceLevels']);
        Route::get('/recruitment/education-levels', [\App\Http\Controllers\RecruitmentController::class, 'getEducationLevels']);
    });

    // ─── Module de Gestion du Recrutement (CKDev Gender Norms) ───
    Route::middleware(['can:manage-recruitment'])
        ->prefix('recruitment-management')
        ->name('recruitment-management.')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\Recruitment\RecruitmentDashboardController::class, 'index'])
                ->name('dashboard');

            // Candidats
            Route::get('/candidates', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'index'])
                ->name('candidates.index');
            Route::get('/candidates/create', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'create'])
                ->name('candidates.create');
            Route::post('/candidates', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'store'])
                ->name('candidates.store');
            Route::get('/candidates/check-duplicates', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'checkDuplicates'])
                ->name('candidates.check-duplicates');
            Route::get('/candidates/{candidate}', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'show'])
                ->name('candidates.show');
            Route::put('/candidates/{candidate}', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'update'])
                ->name('candidates.update');
            Route::post('/candidates/{candidate}/assign-zone', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'assignZone'])
                ->name('candidates.assign-zone');
            Route::post('/candidates/{candidate}/review', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'review'])
                ->name('candidates.review');
            Route::delete('/candidates/{candidate}', [\App\Http\Controllers\Recruitment\RecruitmentCandidateController::class, 'destroy'])
                ->name('candidates.destroy');

            // Revue des candidatures
            Route::get('/reviews', [\App\Http\Controllers\Recruitment\RecruitmentReviewController::class, 'index'])
                ->name('reviews.index');

            // CV et Documents
            Route::get('/documents', [\App\Http\Controllers\Recruitment\RecruitmentDocumentController::class, 'index'])
                ->name('documents.index');
            Route::post('/documents', [\App\Http\Controllers\Recruitment\RecruitmentDocumentController::class, 'store'])
                ->name('documents.store');
            Route::get('/documents/{document}/download', [\App\Http\Controllers\Recruitment\RecruitmentDocumentController::class, 'download'])
                ->name('documents.download');
            Route::post('/documents/{document}/extract', [\App\Http\Controllers\Recruitment\RecruitmentDocumentController::class, 'extract'])
                ->name('documents.extract');
            Route::post('/documents/{document}/verify', [\App\Http\Controllers\Recruitment\RecruitmentDocumentController::class, 'verify'])
                ->name('documents.verify');

            // Messages WhatsApp
            Route::get('/whatsapp', [\App\Http\Controllers\Recruitment\WhatsAppMessageController::class, 'index'])
                ->name('whatsapp.index');
            Route::post('/whatsapp/{message}/link', [\App\Http\Controllers\Recruitment\WhatsAppMessageController::class, 'linkCandidate'])
                ->name('whatsapp.link');
            Route::post('/whatsapp/{message}/create-candidate', [\App\Http\Controllers\Recruitment\WhatsAppMessageController::class, 'createCandidateFromMessage'])
                ->name('whatsapp.create-candidate');
            Route::post('/whatsapp/{message}/retry-media', [\App\Http\Controllers\Recruitment\WhatsAppMessageController::class, 'retryMedia'])
                ->name('whatsapp.retry-media');

            // Zones de recrutement & communes du Bénin
            Route::get('/zones', [\App\Http\Controllers\Recruitment\RecruitmentZoneController::class, 'index'])
                ->name('zones.index');
            Route::post('/zones', [\App\Http\Controllers\Recruitment\RecruitmentZoneController::class, 'store'])
                ->name('zones.store');
            Route::put('/zones/{zone}', [\App\Http\Controllers\Recruitment\RecruitmentZoneController::class, 'update'])
                ->name('zones.update');
            Route::post('/zones/assign-communes', [\App\Http\Controllers\Recruitment\RecruitmentZoneController::class, 'assignCommunes'])
                ->name('zones.assign-communes');
            Route::post('/zones/communes', [\App\Http\Controllers\Recruitment\RecruitmentZoneController::class, 'storeCommune'])
                ->name('zones.communes.store');

            // Rapports & Exports Excel
            Route::get('/reports', [\App\Http\Controllers\Recruitment\RecruitmentReportController::class, 'index'])
                ->name('reports.index');
            Route::get('/reports/export/candidates', [\App\Http\Controllers\Recruitment\RecruitmentReportController::class, 'exportCandidates'])
                ->name('reports.export.candidates');
            Route::get('/reports/export/summary', [\App\Http\Controllers\Recruitment\RecruitmentReportController::class, 'exportSummary'])
                ->name('reports.export.summary');

            // Paramètres
            Route::get('/settings', [\App\Http\Controllers\Recruitment\RecruitmentDashboardController::class, 'settings'])
                ->name('settings.index');
            Route::put('/settings', [\App\Http\Controllers\Recruitment\RecruitmentDashboardController::class, 'updateSettings'])
                ->name('settings.update');
        });
    // Tableau de bord et profil
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/', [App\Http\Controllers\DashboardController::class, 'index']);
    Route::get('/announcements', [\App\Http\Controllers\ProjectAnnouncementController::class, 'index'])
        ->name('project-announcements.index');
    Route::post('/projects/{project}/announcements', [\App\Http\Controllers\ProjectAnnouncementController::class, 'store'])
        ->name('projects.announcements.store');
    Route::put('/projects/{project}/announcements/{announcement}', [\App\Http\Controllers\ProjectAnnouncementController::class, 'update'])
        ->name('projects.announcements.update');
    Route::delete('/projects/{project}/announcements/{announcement}', [\App\Http\Controllers\ProjectAnnouncementController::class, 'destroy'])
        ->name('projects.announcements.destroy');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Notifications
    Route::get('/notifications', function () {
        return auth()->user()->notifications()->orderBy('created_at', 'desc')->limit(20)->get();
    });
    
    // Ressources principales
    Route::resource('tasks', App\Http\Controllers\TaskController::class);

  
    
    // Gestion des plans d'abonnement
    Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
        // Routes pour la gestion des plans d'abonnement accessibles à tous les utilisateurs authentifiés
        Route::get('subscription-plans', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'index'])->name('subscription-plans.index');
        Route::get('subscription-plans/create', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'create'])->name('subscription-plans.create');
        Route::post('subscription-plans', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'store'])->name('subscription-plans.store');
        Route::get('subscription-plans/{subscription_plan}/edit', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'edit'])->name('subscription-plans.edit');
        Route::put('subscription-plans/{subscription_plan}', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'update'])->name('subscription-plans.update');
        Route::delete('subscription-plans/{subscription_plan}', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'destroy'])->name('subscription-plans.destroy');
        
        // Subscribers routes
        Route::get('subscription-plans/subscribers', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'subscribers'])->name('subscription-plans.subscribers');
        Route::get('subscription-plans/{subscription_plan}/subscribers', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'subscribers'])->name('subscription-plans.plan-subscribers');
        
        // Update subscription status
        Route::put('subscriptions/{subscription}/update-status', [App\Http\Controllers\Admin\SubscriptionPlanController::class, 'updateStatus'])
            ->name('subscriptions.update-status');
    });
    Route::resource('sprints', App\Http\Controllers\SprintController::class);
    Route::resource('projects', App\Http\Controllers\ProjectController::class);

    // Rubrique « Quiz » du menu : tous les quiz de l'utilisateur (candidats inclus)
    Route::get('/quizzes', [\App\Http\Controllers\MyQuizzesController::class, 'index'])->name('quizzes.index');

    // Routes Quiz
    // scopeBindings : {quiz} doit appartenir à {project}, {question}/{response}/{attempt} au {quiz}.
    Route::prefix('projects/{project}/quizzes')->name('projects.quizzes.')->scopeBindings()->group(function () {
        // Bonus de participation : attribués aux membres du quiz
        Route::get('/{quiz}/participation', [\App\Http\Controllers\ParticipationPointController::class, 'quizIndex'])->name('participation.index');
        Route::post('/{quiz}/participation', [\App\Http\Controllers\ParticipationPointController::class, 'quizStore'])->name('participation.store');
        Route::delete('/{quiz}/participation/{participationPoint}', [\App\Http\Controllers\ParticipationPointController::class, 'quizDestroy'])->name('participation.destroy');

        // Candidats du quiz (utilisateurs ProJA inscrits)
        Route::get('/{quiz}/candidates/search', [\App\Http\Controllers\QuizCandidateController::class, 'search'])->name('candidates.search');
        Route::post('/{quiz}/candidates', [\App\Http\Controllers\QuizCandidateController::class, 'store'])->name('candidates.store');
        Route::post('/{quiz}/candidates/members', [\App\Http\Controllers\QuizCandidateController::class, 'addMembers'])->name('candidates.members');
        Route::put('/{quiz}/candidates/restriction', [\App\Http\Controllers\QuizCandidateController::class, 'restriction'])->name('candidates.restriction');
        Route::delete('/{quiz}/candidates/{candidate}', [\App\Http\Controllers\QuizCandidateController::class, 'destroy'])->name('candidates.destroy');
        Route::get('/{quiz}/candidates/importable', [\App\Http\Controllers\QuizCandidateController::class, 'importable'])->name('candidates.importable');
        Route::post('/{quiz}/candidates/import-excel', [\App\Http\Controllers\QuizCandidateController::class, 'importExcel'])->middleware('throttle:10,1')->name('candidates.import-excel');

        Route::get('/', [\App\Http\Controllers\QuizController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\QuizController::class, 'create'])->name('create');
        Route::post('/draft', [\App\Http\Controllers\QuizController::class, 'draft'])->name('draft');
        Route::post('/', [\App\Http\Controllers\QuizController::class, 'store'])->name('store');
        Route::get('/{quiz}', [\App\Http\Controllers\QuizController::class, 'show'])->name('show');
        Route::get('/{quiz}/edit', [\App\Http\Controllers\QuizController::class, 'edit'])->name('edit');
        Route::post('/{quiz}/duplicate', [\App\Http\Controllers\QuizController::class, 'duplicate'])->name('duplicate');
        Route::put('/{quiz}', [\App\Http\Controllers\QuizController::class, 'update'])->name('update');
        Route::delete('/{quiz}', [\App\Http\Controllers\QuizController::class, 'destroy'])->name('destroy');
        Route::post('/{quiz}/launch', [\App\Http\Controllers\QuizController::class, 'launch'])->name('launch');
        Route::post('/{quiz}/submit', [\App\Http\Controllers\QuizController::class, 'submit'])->name('submit');
        Route::get('/{quiz}/results', [\App\Http\Controllers\QuizController::class, 'results'])->name('results');
        Route::get('/{quiz}/ranking', [\App\Http\Controllers\QuizController::class, 'ranking'])->name('ranking');
        Route::post('/{quiz}/grade/{response}', [\App\Http\Controllers\QuizController::class, 'gradeResponse'])->name('grade');
        Route::post('/{quiz}/toggle-public-link', [\App\Http\Controllers\QuizController::class, 'togglePublicLink'])->name('toggle-public-link');
        Route::get('/{quiz}/cheating-logs', [\App\Http\Controllers\QuizController::class, 'cheatingLogs'])->name('cheating-logs');

        // Enregistrement question par question (JSON)
        Route::post('/{quiz}/questions', [\App\Http\Controllers\QuizQuestionController::class, 'store'])->name('questions.store');
        Route::post('/{quiz}/questions/reorder', [\App\Http\Controllers\QuizQuestionController::class, 'reorder'])->name('questions.reorder');
        Route::put('/{quiz}/questions/{question}', [\App\Http\Controllers\QuizQuestionController::class, 'update'])->name('questions.update');
        Route::delete('/{quiz}/questions/{question}', [\App\Http\Controllers\QuizQuestionController::class, 'destroy'])->name('questions.destroy');

        // Espace de correction des copies
        Route::get('/{quiz}/grading', [\App\Http\Controllers\QuizGradingController::class, 'index'])->name('grading');
        Route::post('/{quiz}/grading/{attempt}', [\App\Http\Controllers\QuizGradingController::class, 'save'])->name('grading.save');
        Route::post('/{quiz}/grading/{attempt}/ai', [\App\Http\Controllers\QuizAiGradingController::class, 'grade'])->middleware('throttle:60,1')->name('grading.ai');
        Route::post('/{quiz}/grading/{attempt}/release', [\App\Http\Controllers\QuizGradingController::class, 'release'])->name('grading.release');
        Route::post('/{quiz}/grading/{attempt}/heartbeat', [\App\Http\Controllers\QuizGradingController::class, 'heartbeat'])->name('grading.heartbeat');

        // Délibération (aval des responsables)
        Route::get('/{quiz}/deliberation', [\App\Http\Controllers\QuizDeliberationController::class, 'show'])->name('deliberation');
        Route::post('/{quiz}/deliberation/open', [\App\Http\Controllers\QuizDeliberationController::class, 'open'])->name('deliberation.open');
        Route::post('/{quiz}/deliberation/approve', [\App\Http\Controllers\QuizDeliberationController::class, 'approve'])->name('deliberation.approve');
        Route::post('/{quiz}/deliberation/reopen', [\App\Http\Controllers\QuizDeliberationController::class, 'reopen'])->name('deliberation.reopen');

        // Exports des résultats finaux
        Route::get('/{quiz}/export/{format}', [\App\Http\Controllers\QuizExportController::class, 'quiz'])
            ->whereIn('format', ['xlsx', 'pdf'])->name('export');
    });

    // Cumul de plusieurs quiz
    Route::prefix('projects/{project}/quiz-cumuls')->name('projects.quiz-cumuls.')->scopeBindings()->group(function () {
        Route::get('/create', [\App\Http\Controllers\QuizCumulController::class, 'create'])->name('create');
        Route::post('/preview', [\App\Http\Controllers\QuizCumulController::class, 'preview'])->name('preview');
        Route::post('/', [\App\Http\Controllers\QuizCumulController::class, 'store'])->name('store');
        Route::get('/{quizCumul}', [\App\Http\Controllers\QuizCumulController::class, 'show'])->name('show');
        Route::delete('/{quizCumul}', [\App\Http\Controllers\QuizCumulController::class, 'destroy'])->name('destroy');
        Route::get('/{quizCumul}/export/{format}', [\App\Http\Controllers\QuizExportController::class, 'cumul'])
            ->whereIn('format', ['xlsx', 'pdf'])->name('export');
    });

    // Bonus de participation (formations)
    Route::prefix('projects/{project}/participation-points')->name('projects.participation.')->scopeBindings()->group(function () {
        Route::get('/', [\App\Http\Controllers\ParticipationPointController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\ParticipationPointController::class, 'store'])->name('store');
        Route::delete('/{participationPoint}', [\App\Http\Controllers\ParticipationPointController::class, 'destroy'])->name('destroy');
    });

    Route::post('/quiz-attempts/{attempt}/save-progress', [\App\Http\Controllers\QuizAttemptController::class, 'saveProgress'])
        ->name('quiz-attempts.save-progress');
    Route::resource('files', App\Http\Controllers\FileController::class);
   // Route::post('files/{file}/content', [App\Http\Controllers\FileController::class, 'updateContent'])
      //  ->name('files.update-content');

      Route::put('/files/{file}/yjs-state', [App\Http\Controllers\FileController::class, 'updateYjsState'])
    ->name('files.update-yjs-state');
      Route::post('/files/{file}/yjs-init', [App\Http\Controllers\FileController::class, 'initYjsState'])
    ->name('files.init-yjs-state');
      Route::post('/files/{file}/autosave', [App\Http\Controllers\FileController::class, 'autoSaveContent'])
    ->name('files.autosave');


    
    Route::resource('messages', App\Http\Controllers\MessageController::class);
    Route::resource('audit-logs', App\Http\Controllers\AuditLogController::class);
    Route::resource('project-users', App\Http\Controllers\ProjectUserController::class);
    
    // Routes personnalisées pour les tâches
    Route::post('/tasks/{task}/submit-validation', [\App\Http\Controllers\TaskController::class, 'submitForValidation'])->name('tasks.submit-validation');
    Route::post('/tasks/{task}/resources', [\App\Http\Controllers\TaskController::class, 'storeResource'])->name('tasks.resources.store');
    Route::delete('/tasks/{task}/resources/{resource}', [\App\Http\Controllers\TaskController::class, 'destroyResource'])->name('tasks.resources.destroy');
    Route::post('/tasks/{task}/payment', [App\Http\Controllers\TaskController::class, 'savePaymentInfo'])->name('tasks.payment.save');
    
    // Route pour la mise en sourdine des membres du projet
    Route::post('/projects/{project}/users/{user}/toggle-mute', [App\Http\Controllers\ProjectUserController::class, 'toggleMute'])
        ->name('project-users.toggle-mute');
    Route::post('/tasks/{task}/payment/validate/{taskPayment}', [App\Http\Controllers\TaskController::class, 'validatePayment'])->name('tasks.payment.validate');
    Route::get('/tasks/{task}/download-receipt', [App\Http\Controllers\TaskController::class, 'downloadReceipt'])->name('tasks.receipt.download');
    
    // Tableau Kanban
    Route::get('/kanban', [App\Http\Controllers\KanbanController::class, 'index'])->name('kanban.index');
    Route::put('/kanban/update-order', [App\Http\Controllers\KanbanController::class, 'updateOrder'])->name('kanban.updateOrder');
    Route::get('/api/kanban/tasks', [App\Http\Controllers\KanbanController::class, 'apiTasks'])->name('kanban.api.tasks');
    
    // Gestion des rémunérations
    Route::get('remunerations/dashboard', [RemunerationController::class, 'dashboard'])->name('remunerations.dashboard');
    Route::resource('remunerations', RemunerationController::class)->except(['create', 'edit']);
    Route::post('remunerations/{remuneration}/mark-as-paid', [RemunerationController::class, 'markAsPaid'])->name('remunerations.mark-as-paid');
    Route::post('remunerations/{remuneration}/cancel', [RemunerationController::class, 'cancel'])->name('remunerations.cancel');
    
    // Gestion des projets
    Route::patch('/projects/{id}/status', [App\Http\Controllers\ProjectController::class, 'changeStatus'])->name('projects.change-status');
    
    // Créer un sprint pour un projet spécifique
    Route::get('/projects/{project}/sprints/create', [App\Http\Controllers\SprintController::class, 'createForProject'])->name('projects.sprints.create');
    Route::get('/projects/{id}/suivi-global/{format?}', [App\Http\Controllers\ProjectController::class, 'generateSuiviGlobal'])
        ->where('format', 'txt|pdf|docx')
        ->defaults('format', 'txt')
        ->name('projects.suivi-global');
    Route::get('/projects/{id}/planning/{format?}', [App\Http\Controllers\ProjectController::class, 'generatePlanning'])
        ->where('format', 'pdf')
        ->defaults('format', 'pdf')
        ->name('projects.planning');
    
    // Gestion des fichiers
    Route::post('/files/create-collaborative', [App\Http\Controllers\FileController::class, 'createCollaborative'])->name('files.create-collaborative');
    Route::get('files/{file}/preview', [App\Http\Controllers\FileController::class, 'previewPage'])->name('files.preview-page');
    Route::get('files/{file}/edit-content', [App\Http\Controllers\FileController::class, 'editContent'])->name('files.edit-content');
    Route::post('files/{file}/import', [App\Http\Controllers\FileController::class, 'importSpreadsheet'])->name('files.import');
    Route::get('files/{file}/export-spreadsheet', [App\Http\Controllers\FileController::class, 'exportSpreadsheet'])->name('files.export-spreadsheet');
    Route::put('files/{file}/content', [App\Http\Controllers\FileController::class, 'updateContent'])->name('files.update-content');
    Route::get('files/{file}/download', [App\Http\Controllers\FileController::class, 'download'])->name('files.download');
    Route::post('files/download-multiple', [App\Http\Controllers\FileController::class, 'downloadMultiple'])->name('files.downloadMultiple');
    
    
    
// Versions
Route::get('/files/{file}/versions',                [FileVersionController::class, 'index'])  ->name('file-versions.index');
Route::get('/files/{file}/versions/{version}',       [FileVersionController::class, 'show'])   ->name('file-versions.show');
Route::post('/files/{file}/versions',               [FileVersionController::class, 'store'])  ->name('file-versions.store');
Route::post('/files/{file}/versions/{version}/restore', [FileVersionController::class, 'restore'])->name('file-versions.restore');

// Accès & Partage
Route::get('/files/{file}/access',                  [FileAccessController::class, 'index'])   ->name('file-access.index');
Route::post('/files/{file}/access',                 [FileAccessController::class, 'store'])   ->name('file-access.store');
Route::post('/files/{file}/public-share',           [FileAccessController::class, 'updatePublicShare'])->name('files.public-share');
Route::delete('/files/{file}/access/{user}',        [FileAccessController::class, 'destroy']) ->name('file-access.destroy');



    
    
    // Téléchargement des fichiers de tâches
    Route::get('/tasks/{task}/files/{file}/download', [App\Http\Controllers\TaskController::class, 'downloadFile'])
        ->name('tasks.files.download');
    
    // API endpoints
    Route::prefix('api')->group(function () {
        // Projets et utilisateurs
        Route::get('/projects/{id}', [\App\Http\Controllers\ProjectController::class, 'apiShow']);
        Route::get('/users/{id}', [\App\Http\Controllers\UserController::class, 'apiShow']);
        
        // Commentaires des tâches
        Route::get('/tasks/{task}/comments', [\App\Http\Controllers\TaskCommentController::class, 'index']);
        Route::post('/tasks/{task}/comments', [\App\Http\Controllers\TaskCommentController::class, 'store']);
        Route::put('/tasks/{task}/comments/{comment}', [\App\Http\Controllers\TaskCommentController::class, 'update']);
        Route::delete('/tasks/{task}/comments/{comment}', [\App\Http\Controllers\TaskCommentController::class, 'destroy']);


        Route::post('/tasks/{task}/comments/{comment}/reactions', [TaskCommentReactionController::class, 'toggle']);
        Route::get('/tasks/{task}/comments/{comment}/reactions', [TaskCommentReactionController::class, 'index']);
        
                // Stickers personnalisés (pack partagé)
        Route::get('/stickers', [\App\Http\Controllers\StickerController::class, 'index']);
        Route::post('/stickers', [\App\Http\Controllers\StickerController::class, 'store']);
        Route::delete('/stickers/{sticker}', [\App\Http\Controllers\StickerController::class, 'destroy']);
        
        
        // Commentaires des fichiers
        Route::get('/files/{file}/comments', [\App\Http\Controllers\FileCommentController::class, 'index']);
        Route::post('/files/{file}/comments', [\App\Http\Controllers\FileCommentController::class, 'store']);
        Route::put('/files/{file}/comments/{comment}', [\App\Http\Controllers\FileCommentController::class, 'update']);
        Route::delete('/files/{file}/comments/{comment}', [\App\Http\Controllers\FileCommentController::class, 'destroy']);
        
        // Détails d'une tâche
        Route::get('/tasks/{task}/details', [\App\Http\Controllers\TaskController::class, 'getTaskDetails'])->name('api.tasks.details');
        
        // Notifications d'activités
        Route::get('/activities/notifications', [ActivityController::class, 'notifications']);
        
        // Gestion des dossiers Dropbox
        Route::get('/dropbox/folders', [App\Http\Controllers\DropboxController::class, 'listFolders'])->name('api.dropbox.folders');
        Route::post('/dropbox/folders', [App\Http\Controllers\DropboxController::class, 'createFolder'])->name('api.dropbox.folders.create');
        
        // Upload vers Dropbox avec chemin personnalisé
        Route::post('/files/{file}/save-to-dropbox', [App\Http\Controllers\DropboxController::class, 'uploadToDropbox'])
            ->name('api.files.save-to-dropbox');
    });
});

// User search API endpoint
Route::post('/api/users/search-by-email', [App\Http\Controllers\Api\UserController::class, 'searchByEmail'])
    ->name('api.users.search-by-email');

// Zoom Meeting Routes
Route::middleware(['auth'])->group(function () {
    Route::prefix('api/projects/{project}')->group(function () {
        Route::get('/zoom/active', [App\Http\Controllers\ZoomMeetingController::class, 'active'])->name('api.zoom.active');
        Route::post('/zoom/meetings', [App\Http\Controllers\ZoomMeetingController::class, 'store'])->name('api.zoom.store');
        Route::get('/zoom/meetings/{meeting}', [App\Http\Controllers\ZoomMeetingController::class, 'show'])->name('api.zoom.show');
        Route::put('/zoom/meetings/{meeting}/end', [App\Http\Controllers\ZoomMeetingController::class, 'end'])->name('api.zoom.end');
    });
});

// Webhook FedaPay pour les paiements
Route::post('/webhooks/fedapay', [App\Http\Controllers\WebhookController::class, 'handleFedapayWebhook'])
    ->name('webhooks.fedapay')
    ->withoutMiddleware(['web', 'csrf']);

// Route pour gérer l'erreur 419 (Session expirée)
Route::get('/419', function () {
    if (request()->hasHeader('X-Inertia') || request()->header('X-Inertia')) {
        // Pour les requêtes Inertia, on retourne une réponse JSON spéciale
        return response()->json([
            'component' => 'Error419',
            'props' => [
                'status' => 419,
                'message' => 'Votre session a expiré. Veuillez vous reconnecter.'
            ]
        ], 419);
    }
    
    // Pour les requêtes normales, on redirige vers la page de connexion avec un message
    return redirect()->route('login')
        ->with('error', 'Votre session a expiré. Veuillez vous reconnecter.');
})->name('session.expired');

// Gestion des utilisateurs (partie publique)
Route::middleware(['auth'])->group(function () {
    // Routes réservées aux administrateurs
    Route::middleware('can:admin-only')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
    
    // Routes accessibles à tous les utilisateurs connectés
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/assign-role', [\App\Http\Controllers\UserController::class, 'assignRole'])->name('users.assignRole');
});

// Messagerie privée chiffrée (inbox). NB : routes/api.php n'est pas chargé par bootstrap/app.php,
// donc ces endpoints doivent vivre ici (session + CSRF) sinon /api/inbox/* répond 404.
Route::middleware(['auth'])->prefix('api/inbox')->group(function () {
    Route::get('/users', [\App\Http\Controllers\InboxController::class, 'users'])->name('api.inbox.users');
    Route::get('/conversations/{user}', [\App\Http\Controllers\InboxController::class, 'messages'])->name('api.inbox.messages');
    Route::post('/conversations/{user}/messages', [\App\Http\Controllers\InboxController::class, 'storeMessage'])->name('api.inbox.store-message');
    Route::post('/conversations/{user}/read', [\App\Http\Controllers\InboxController::class, 'read'])->name('api.inbox.read');
});

// Activités
Route::middleware(['auth'])->group(function () {
    Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');
    Route::get('/activities/export', [ActivityController::class, 'export'])->name('activities.export');
    Route::get('/activities/{activity}', [ActivityController::class, 'show'])->name('activities.show');
});

// Rémunérations
Route::middleware(['auth'])->group(function () {
    Route::get('/remunerations', [\App\Http\Controllers\RemunerationController::class, 'index'])->name('remunerations.index');
    Route::get('/remunerations/dashboard', [\App\Http\Controllers\RemunerationController::class, 'dashboard'])->name('remunerations.dashboard');
    Route::get('/remunerations/{remuneration}', [\App\Http\Controllers\RemunerationController::class, 'show'])->name('remunerations.show');
    Route::post('/remunerations/{remuneration}/mark-as-paid', [\App\Http\Controllers\RemunerationController::class, 'markAsPaid'])->name('remunerations.markAsPaid');
    Route::post('/remunerations/{remuneration}/cancel', [\App\Http\Controllers\RemunerationController::class, 'cancel'])->name('remunerations.cancel');
});

// Assistant IA
Route::middleware(['auth'])->prefix('assistant')->group(function () {
    Route::get('/', [\App\Http\Controllers\AssistantController::class, 'index'])->name('assistant.index');
    Route::get('/admin', [\App\Http\Controllers\AssistantController::class, 'admin'])->middleware('can:admin-only')->name('assistant.admin');
    Route::get('/admin/stats', [\App\Http\Controllers\AssistantController::class, 'stats'])->middleware('can:admin-only')->name('assistant.admin.stats');
    Route::post('/admin/providers/{name}/test', [\App\Http\Controllers\AssistantController::class, 'testProvider'])->middleware(['can:admin-only', 'throttle:12,1'])->name('assistant.admin.providers.test');
    Route::post('/admin/providers/{name}/reset', [\App\Http\Controllers\AssistantController::class, 'resetProvider'])->middleware('can:admin-only')->name('assistant.admin.providers.reset');
    Route::delete('/admin/logs', [\App\Http\Controllers\AssistantController::class, 'purgeLogs'])->middleware('can:admin-only')->name('assistant.admin.logs.purge');
    Route::put('/admin/settings', [\App\Http\Controllers\AssistantController::class, 'updateAdminSettings'])->middleware('can:admin-only')->name('assistant.admin.settings');
    Route::put('/admin/users/{user}', [\App\Http\Controllers\AssistantController::class, 'updateUserSetting'])->middleware('can:admin-only')->name('assistant.admin.users');
    Route::post('/chat', [\App\Http\Controllers\AssistantController::class, 'chat'])->middleware('throttle:20,1')->name('assistant.chat');
    Route::post('/transcribe', [\App\Http\Controllers\AssistantController::class, 'transcribe'])->middleware('throttle:10,1')->name('assistant.transcribe');
    Route::get('/conversations', [\App\Http\Controllers\AssistantController::class, 'conversations'])->name('assistant.conversations');
    Route::get('/conversations/{id}', [\App\Http\Controllers\AssistantController::class, 'show'])->whereNumber('id')->name('assistant.show');
    Route::delete('/conversations/{id}', [\App\Http\Controllers\AssistantController::class, 'destroy'])->whereNumber('id')->name('assistant.destroy');
    Route::post('/actions/{id}/confirm', [\App\Http\Controllers\AssistantController::class, 'confirm'])->whereNumber('id')->middleware('throttle:10,1')->name('assistant.confirm');
    Route::post('/actions/{id}/cancel', [\App\Http\Controllers\AssistantController::class, 'cancel'])->whereNumber('id')->name('assistant.cancel');
});

// Retraits (payouts Fedapay)
Route::middleware(['auth'])->group(function () {
    Route::get('/api/withdrawals/history', [\App\Http\Controllers\WithdrawalController::class, 'history'])
        ->name('withdrawals.history');
    Route::post('/withdrawals', [\App\Http\Controllers\WithdrawalController::class, 'store'])
        ->middleware('throttle:6,1')->name('withdrawals.store');
    Route::post('/withdrawals/{withdrawal}/cancel', [\App\Http\Controllers\WithdrawalController::class, 'cancel'])
        ->name('withdrawals.cancel');
});
// Webhook Fedapay (retraits) : public mais signé, sans CSRF
Route::post('/webhooks/fedapay/payouts', \App\Http\Controllers\FedapayPayoutWebhookController::class)
    ->name('webhooks.fedapay.payouts'); // exclue du CSRF dans bootstrap/app.php (validateCsrfTokens)

// Gestion des établissements scolaires
Route::middleware(['auth'])->group(function () {
    Route::resource('schools', \App\Http\Controllers\SchoolController::class);
    
    // Routes réservées aux administrateurs
    Route::middleware('can:admin-only')->group(function () {
        Route::get('/schools/{school}/hosts', [\App\Http\Controllers\SchoolController::class, 'indexHosts'])->name('schools.hosts.index');
        Route::post('/schools/{school}/hosts', [\App\Http\Controllers\SchoolController::class, 'addHost'])->name('schools.hosts.add');
        Route::delete('/schools/{school}/hosts/{user}', [\App\Http\Controllers\SchoolController::class, 'removeHost'])->name('schools.hosts.remove');
    });
});

// Gestion des rôles (création/suppression)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/roles/create', [\App\Http\Controllers\UserController::class, 'createRole'])->name('roles.create');
    Route::delete('/roles/{role}', [\App\Http\Controllers\UserController::class, 'deleteRole'])->name('roles.destroy');
    Route::delete('/roles/{role}/delete', [\App\Http\Controllers\UserController::class, 'deleteRole'])->name('roles.destroy.alternative');
});

// Gestion des abonnements
Route::middleware(['auth', 'verified'])->prefix('subscription')->name('subscription.')->group(function () {
    Route::get('/manage', [\App\Http\Controllers\SubscriptionController::class, 'manage'])->name('manage');
    Route::get('/plans', [\App\Http\Controllers\SubscriptionController::class, 'index'])->name('plans');
    Route::get('/checkout/{id}', [\App\Http\Controllers\SubscriptionController::class, 'checkout'])->name('checkout');
    Route::post('/subscribe/{id}', [\App\Http\Controllers\SubscriptionController::class, 'subscribe'])->name('subscribe');
    Route::get('/success', [\App\Http\Controllers\SubscriptionController::class, 'success'])->name('success');
});

//password to protect files accross project
Route::post('/files/{file}/unlock',   [FileController::class, 'unlock'])->name('files.unlock');
Route::patch('/files/{file}/password', [FileController::class, 'setPassword'])->name('files.password');


// Fichiers : accès direct à la vue
Route::get('/fichiers', function () {
    return Inertia::render('Files/Index');
})->middleware(['auth', 'verified'])->name('fichiers');

// Route pour exécuter la file d'attente manuellement (protégée par jeton)
Route::get('/run-queue', function () {
    // Journaliser la tentative d'accès
    \Log::info('Tentative d\'accès à /run-queue', [
        'ip' => request()->ip(),
        'user_agent' => request()->userAgent(),
        'authenticated' => auth()->check(),
        'environment' => app()->environment(),
        'token_provided' => request()->query('token') !== null, // jamais le jeton lui-même
    ]);

    // Vérifier le jeton d'autorisation
    $validToken = env('QUEUE_WORKER_TOKEN');
    $providedToken = request()->query('token');

    if (!$validToken || $providedToken !== $validToken) {
        \Log::warning('Accès non autorisé à /run-queue - Jeton invalide ou manquant');
        abort(403, 'Accès non autorisé - Jeton invalide ou manquant');
    }

    try {
        // Vérifier si la table jobs existe
        if (!\Schema::hasTable('jobs')) {
            throw new \Exception("La table 'jobs' n'existe pas dans la base de données.");
        }
        
        // Vérifier la connexion à la base de données
        \DB::connection()->getPdo();
        
        // Exécuter la file d'attente avec un délai d'expiration
        $exitCode = \Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--tries' => 3,
            '--timeout' => 60,
            '--queue' => 'default',
            '--sleep' => 3,
        ]);
        
        // Récupérer la sortie de la commande
        $output = \Artisan::output();
        
        // Journaliser l'exécution
        \Log::info('File d\'attente exécutée avec succès via /run-queue', [
            'exit_code' => $exitCode,
            'output' => $output,
            'jobs_processed' => trim($output) !== '' ? count(explode("\n", trim($output))) : 0,
            'memory_usage' => memory_get_usage(true) / 1024 / 1024 . 'MB',
            'execution_time' => microtime(true) - LARAVEL_START . 's'
        ]);
        
        return response()->json([
            'status' => 'success',
            'message' => 'File d\'attente traitée avec succès',
            'jobs_processed' => trim($output) !== '' ? count(explode("\n", trim($output))) : 0,
            'memory_usage' => memory_get_usage(true) / 1024 / 1024 . 'MB',
            'execution_time' => microtime(true) - LARAVEL_START . 's'
        ]);
        
    } catch (\PDOException $e) {
        \Log::error('Erreur de connexion à la base de données', [
            'error' => $e->getMessage(),
            'code' => $e->getCode()
        ]);
        
        return response()->json([
            'status' => 'error',
            'message' => 'Erreur de connexion à la base de données',
            'error' => $e->getMessage(),
            'code' => $e->getCode()
        ], 500);
        
    } catch (\Exception $e) {
        \Log::error('Erreur lors de l\'exécution de la file d\'attente', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'code' => $e->getCode()
        ]);
        
        return response()->json([
            'status' => 'error',
            'message' => 'Erreur lors du traitement de la file d\'attente',
            'error' => $e->getMessage(),
            'code' => $e->getCode()
        ], 500);
    }
})->name('queue.work');

// Supprimer l'ancienne route /queue/work si elle existe
if (Route::has('queue.work')) {
    Route::get('/queue/work', function () {
        return response()->json([
            'status' => 'moved',
            'message' => 'Cette route a été déplacée vers /run-queue',
            'new_url' => url('/run-queue')
        ], 301);
    });
}

//send task deadline reminder
Route::get('/run-task-deadline-reminders', function (\Illuminate\Http\Request $request) {
    // Vérification d'un token secret
    if ($request->query('token') !== env('CRON_SECRET_TOKEN')) {
        abort(403, 'Accès non autorisé');
    }

    $exitCode = Artisan::call('tasks:send-deadline-reminders');
    $output = Artisan::output();

    return response()->json([
        'status'    => $exitCode === 0 ? 'success' : 'error',
        'exit_code' => $exitCode,
        'output'    => $output,
    ]);
});

//send zoom meeting reminder
Route::get('/run-zoom-notifications', function (\Illuminate\Http\Request $request) {
    if ($request->query('token') !== env('CRON_SECRET_TOKEN')) {
        abort(403, 'Accès non autorisé');
    }

    $exitCode = Artisan::call('zoom:send-start-notifications');
    $output = Artisan::output();

    return response()->json([
        'status'    => $exitCode === 0 ? 'success' : 'error',
        'exit_code' => $exitCode,
        'output'    => $output,
    ]);
});

// Remplace l'accès direct au storage pour les fichiers protégés__AINT WORKING YET
Route::get('storage/files/{filename}', [FileController::class, 'serveFile'])
    ->middleware('auth')
    ->where('filename', '.+');

// Routes publiques ProJA Meet — accès invité externe (sans compte)
Route::get('/meet/join/{token}', [App\Http\Controllers\LiveKitController::class, 'guestJoinPage'])->name('meet.guest.join');
Route::post('/meet/join/{token}/token', [App\Http\Controllers\LiveKitController::class, 'guestToken'])->name('meet.guest.token');

// Route publique document collaboratif — accès invité externe (sans compte)
Route::match(['get', 'post'], '/shared-document/{token}', [App\Http\Controllers\FileAccessController::class, 'accessSharedDocument'])->name('files.shared');

require __DIR__.'/auth.php';
