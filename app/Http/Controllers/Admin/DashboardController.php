<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\Announcement;
use App\Models\Enquiry;
use App\Models\EventItem;
use App\Models\GalleryImage;
use App\Models\Institution;
use App\Models\PendingAction;
use App\Models\Testimonial;
use App\Models\WorkflowLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Core College Stats
        $stats = [
            'totalInstitutions'   => class_exists(Institution::class) ? Institution::count() : 0,
            'totalAdmissions'     => class_exists(Admission::class) ? Admission::count() : 0,
            'totalEnquiries'      => class_exists(Enquiry::class) ? Enquiry::count() : 0,
            'activeAnnouncements' => Announcement::where('status', true)->count(),
            'upcomingEvents'      => EventItem::where('event_date', '>=', now())->count(),
            'galleryImages'       => GalleryImage::count(),
            'pendingTestimonials' => Testimonial::where('status', false)->count(),
        ];

        // Workflow Stats for Checker
        $workflow = [
            'pendingToApprove'    => 0,
            'myProcessedToday'    => 0,
            'pendingItems'        => collect(),
            'myPendingCount'      => 0,
            'myRecentSubmissions' => collect(),
        ];

        if ($user->can('workflow.view')) {
            $query = PendingAction::with(['maker', 'institution'])
                ->where('status', 'pending')
                ->where('maker_id', '!=', $user->id);

            // Scope to assigned institutions if not Super Admin
            if (!$user->hasRole('Super Admin')) {
                $assignedIds = $user->institutions->pluck('id')->toArray();
                $query->where(function ($q) use ($assignedIds) {
                    $q->whereIn('institution_id', $assignedIds)
                      ->orWhereNull('institution_id');
                });
            }

            $workflow['pendingToApprove'] = (clone $query)->count();
            $workflow['pendingItems']     = $query->latest()->take(5)->get();

            $workflow['myProcessedToday'] = PendingAction::where('checker_id', $user->id)
                ->whereDate('updated_at', now()->toDateString())
                ->count();
        }

        // Stats for Makers (their own submissions)
        $workflow['myPendingCount'] = PendingAction::where('maker_id', $user->id)
            ->where('status', 'pending')
            ->count();

        $workflow['myRecentSubmissions'] = PendingAction::where('maker_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        // Recent System Activity Feed
        $recentActivities = collect();
        if (class_exists(WorkflowLog::class) && WorkflowLog::count() > 0) {
            $recentActivities = WorkflowLog::with(['user', 'action.institution'])
                ->latest()
                ->take(6)
                ->get();
        } else {
            // Fallback to latest actions in PendingAction table
            $recentActivities = PendingAction::with(['maker', 'checker', 'institution'])
                ->latest()
                ->take(6)
                ->get();
        }

        // Monthly Admission & Enquiry Trends (Last 6 Months)
        $months = [];
        $admissionTrend = [];
        $enquiryTrend = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthLabel = $date->format('M Y');
            $year = $date->year;
            $month = $date->month;

            $months[] = $monthLabel;

            $admissionCount = class_exists(Admission::class)
                ? Admission::whereYear('created_at', $year)->whereMonth('created_at', $month)->count()
                : 0;

            $enquiryCount = class_exists(Enquiry::class)
                ? Enquiry::whereYear('created_at', $year)->whereMonth('created_at', $month)->count()
                : 0;

            $admissionTrend[] = $admissionCount;
            $enquiryTrend[]   = $enquiryCount;
        }

        $chartData = [
            'labels'     => $months,
            'admissions' => $admissionTrend,
            'enquiries'  => $enquiryTrend,
        ];

        return view('admin.dashboard', compact('stats', 'workflow', 'recentActivities', 'chartData'));
    }
}
