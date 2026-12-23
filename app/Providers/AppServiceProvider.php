<?php

namespace App\Providers;

use App\Events\PaymentThresholdReached;
use App\Listeners\ActivateBusinessProfileAndNotifyMember;
use App\Mail\WelcomeMember;
use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use App\Policies\BusinessProfilePolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     */
    protected $policies = [
        BusinessProfile::class => BusinessProfilePolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\Filament\Auth\Http\Responses\Contracts\LogoutResponse::class, \App\Http\Responses\LogoutToWebsite::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        $this->configureJobModule();

        // Consistent, clean defaults for every Filament table and modal.
        \Filament\Tables\Table::configureUsing(function (\Filament\Tables\Table $table): void {
            $table
                ->paginationPageOptions([10, 25, 50, 100])
                ->defaultPaginationPageOption(25)
                ->searchPlaceholder('Search…')
                ->emptyStateIcon(\Filament\Support\Icons\Heroicon::OutlinedInboxStack)
                ->emptyStateDescription('Nothing here yet.')
                ->recordActionsColumnLabel('')
                ->striped(false);
        });
        \Filament\Actions\CreateAction::configureUsing(fn ($action) => $action->icon(\Filament\Support\Icons\Heroicon::OutlinedPlus));
        \Filament\Actions\EditAction::configureUsing(fn ($action) => $action->icon(\Filament\Support\Icons\Heroicon::OutlinedPencilSquare));
        \Filament\Actions\ViewAction::configureUsing(fn ($action) => $action->icon(\Filament\Support\Icons\Heroicon::OutlinedEye));

        // Flush cached chamber content whenever its source records change.
        foreach ([
            \App\Models\SiteContent::class,
            \App\Models\StrategicPillar::class,
            \App\Models\BoardMember::class,
            \App\Models\Committee::class,
            \App\Models\MembershipTier::class,
            \App\Models\PortalDocument::class,
            \App\Models\Setting::class,
        ] as $model) {
            $model::saved(fn () => \App\Services\ChamberContentService::flush());
            $model::deleted(fn () => \App\Services\ChamberContentService::flush());
        }

        Password::defaults(function () {
            $rule = Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols();

            // Also refuse passwords found in public data breaches (checked online, so production only).
            return app()->isProduction() ? $rule->uncompromised() : $rule;
        });

        Gate::define('manage_finance', function (User $user): bool {
            return $user->isSuperAdmin() || $user->hasAnyRole(User::FINANCE_ROLES);
        });

        Gate::define('manage_content', function (User $user): bool {
            return $user->isSuperAdmin() || $user->hasAnyRole(['media', 'media_officer', 'media_communication']);
        });

        Gate::define('manage_members', function (User $user): bool {
            return $user->isSuperAdmin() || $user->hasAnyRole(['secretariat']);
        });

        Gate::define('view_reports', function (User $user): bool {
            return $user->isSuperAdmin() || $user->hasAnyRole(User::FINANCE_ROLES);
        });

        Gate::define('manage_accounts', function (User $user): bool {
            return $user->isSuperAdmin();
        });

        $this->defineEventGates();
        $this->registerLedgerPostings();

        Event::listen(
            PaymentThresholdReached::class,
            ActivateBusinessProfileAndNotifyMember::class,
        );

        Event::listen(Verified::class, function (Verified $event): void {
            $user = $event->user;
            if (!$user instanceof User) {
                return;
            }

            $profile = BusinessProfile::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->first();

            try {
                Mail::to($user->email)->send(new WelcomeMember($user, $profile));
            } catch (\Throwable $exception) {
                \Log::warning('Failed to send post-verification welcome email', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        });
        
        // Register policies
        foreach ($this->policies as $model => $policy) {
            $this->gate($model, $policy);
        }
    }

    /**
     * Register a model policy mapping.
     */
    protected function gate(string $model, string $policy): void
    {
        \Illuminate\Support\Facades\Gate::policy($model, $policy);
    }

    /**
     * Opportunities (jobs, internships, scholarships...) run on thinker/laravel-job-module.
     * Members with a business post listings; admins approve them in the admin panel.
     */
    /**
     * Events: the global "Events manager" role (and super admins) run every event; anyone else works only
     * on the events they are assigned to, as event manager, front desk (payments + check-in) or check-in.
     */
    /**
     * Books of account: post to the ledger whenever money is billed or received anywhere in the portal.
     * Runs after the surrounding transaction commits, so a ledger problem never undoes a payment;
     * anything that fails is logged and picked up by `php artisan finance:backfill`.
     */
    private function registerLedgerPostings(): void
    {
        $post = function (\Illuminate\Database\Eloquent\Model $source, string $event, string $method): void {
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($source, $event, $method) {
                $postings = app(\App\Services\Finance\AutoPostingService::class);
                $postings->safely(fn () => $postings->{$method}($source->fresh() ?? $source), $source, $event);
            });
        };

        \App\Models\Invoice::created(fn ($invoice) => $post($invoice, 'issued', 'postInvoice'));

        \App\Models\BusinessPayment::saved(function ($payment) use ($post) {
            if ($payment->status === 'verified' && ($payment->wasRecentlyCreated || $payment->wasChanged('status'))) {
                $post($payment, 'received', 'postPayment');
            }
        });

        \App\Models\EventOrder::saved(function ($order) use ($post) {
            if (! $order->wasRecentlyCreated && ! $order->wasChanged('status')) {
                return;
            }
            if ($order->status === \App\Models\EventOrder::STATUS_PAID) {
                $post($order, 'paid', 'postEventOrderPaid');
            } elseif ($order->status === \App\Models\EventOrder::STATUS_REFUNDED) {
                $post($order, 'refunded', 'postEventOrderRefund');
            }
        });

        \App\Models\EventPrintCharge::created(fn ($charge) => $post($charge, 'received', 'postPrintCharge'));
    }

    private function defineEventGates(): void
    {
        $staffRole = function (User $user, \App\Models\ChamberEvent $event): ?string {
            return \App\Models\EventStaff::where('chamber_event_id', $event->id)->where('user_id', $user->id)->value('role');
        };

        Gate::define('manage_events', fn (User $user): bool => $user->is_admin
            && ($user->isSuperAdmin() || $user->hasAnyRole(['events', 'events_manager'])));

        Gate::define('manage_event', fn (User $user, \App\Models\ChamberEvent $event): bool => Gate::forUser($user)->allows('manage_events')
            || ($user->is_admin && $staffRole($user, $event) === \App\Models\EventStaff::MANAGER));

        Gate::define('take_event_payments', fn (User $user, \App\Models\ChamberEvent $event): bool => Gate::forUser($user)->allows('manage_event', $event)
            || ($user->is_admin && $user->hasAnyRole(User::FINANCE_ROLES))
            || ($user->is_admin && $staffRole($user, $event) === \App\Models\EventStaff::FRONT_DESK));

        Gate::define('check_in_event', fn (User $user, \App\Models\ChamberEvent $event): bool => Gate::forUser($user)->allows('take_event_payments', $event)
            || ($user->is_admin && $staffRole($user, $event) === \App\Models\EventStaff::CHECK_IN));

        // Posting news and events (the content side) stays with media and events staff.
        Gate::define('edit_events', fn (User $user): bool => Gate::forUser($user)->allows('manage_events')
            || Gate::forUser($user)->allows('manage_content'));
    }

    private function configureJobModule(): void
    {
        $jobs = app(\Thinker\JobModule\JobModule::class);

        // An admin browsing the member portal sees only their own listings, like any member.
        $jobs->resolveAdminUsing(fn ($user): bool => (bool) ($user->is_admin ?? false)
            && \Filament\Facades\Filament::getCurrentPanel()?->getId() !== 'member');
        $jobs->canPostUsing(function ($user): bool {
            if ($user->is_admin ?? false) {
                return true;
            }

            $profiles = BusinessProfile::with('membershipTier')
                ->where('user_id', $user->getKey())
                ->get();

            if ($profiles->isEmpty()) {
                return false;
            }

            // If any of the member's businesses belongs to a tier with unlimited postings (null), allow.
            $limits = $profiles->map(fn (BusinessProfile $p) => $p->maxActiveOpportunities());
            if ($limits->contains(null)) {
                return true;
            }

            $maxAllowed = (int) $limits->max();
            if ($maxAllowed <= 0) {
                return false;
            }

            $activeCount = \Thinker\JobModule\Models\JobListing::query()
                ->where('owner_type', $user->getMorphClass())
                ->where('owner_id', $user->getKey())
                ->whereIn('status', ['draft', 'pending_review', 'published'])
                ->count();

            return $activeCount < $maxAllowed;
        });
        $jobs->adminsUsing(fn () => User::where('is_admin', true)->get());

        $jobs->listingUrlUsing(fn ($listing): string => route('opportunities.show', $listing->slug));
        $jobs->trackingUrlUsing(fn (string $code): string => route('opportunities.track', ['code' => $code]));
        $jobs->inboxUrlUsing(fn ($listing): string => url('/dashboard/job-applications?' . http_build_query(['filters' => ['listing' => ['value' => $listing->getKey()]]])));
        $jobs->adminUrlUsing(fn ($listing): string => url("/admin/job-listings/{$listing->getKey()}/edit"));
    }
}
