@extends('layouts.admin.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-8">

        <!-- Role-Specific Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    @can('workflow.approve')
                        Checker Dashboard
                    @else
                        Staff Dashboard
                    @endcan
                </h1>
                <p class="text-xs text-gray-500 mt-1">
                    {{ now()->format('l, d F Y') }} &bull; Welcome back, <span class="font-semibold text-gray-700">{{ auth()->user()->name }}</span> 👋
                </p>
            </div>
            
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.announcements.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-200 text-xs font-semibold text-gray-700 rounded-xl hover:bg-gray-50 shadow-xs transition">
                    <i class="bi bi-megaphone text-indigo-600"></i>
                    <span>New Notice</span>
                </a>
                <a href="{{ route('admin.leads.admissions') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 text-xs font-bold text-white rounded-xl hover:bg-indigo-700 shadow-md shadow-indigo-100 transition">
                    <i class="bi bi-mortarboard"></i>
                    <span>View Admissions</span>
                </a>
            </div>
        </div>

        @if(auth()->user()->can('workflow.approve') || auth()->user()->hasRole('Super Admin'))
            <!-- Workflow Attention Section (Checker View) -->
            <div class="bg-gradient-to-r from-indigo-600 via-indigo-700 to-purple-700 rounded-3xl p-6 sm:p-8 text-white relative overflow-hidden shadow-2xl shadow-indigo-200">
                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-white/15 backdrop-blur-md rounded-full text-xs font-bold uppercase tracking-wider text-white">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            Approval Pipeline
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-black">Ready for Review?</h2>
                        <p class="text-indigo-100 text-base font-medium opacity-90">
                            There are <span class="bg-white text-indigo-700 px-2.5 py-0.5 rounded-lg font-black shadow-xs">{{ $workflow['pendingToApprove'] }}</span> pending actions awaiting your approval.
                        </p>
                    </div>
                    @if($workflow['pendingToApprove'] > 0)
                        <a href="{{ route('admin.workflow.index') }}" class="inline-flex items-center justify-center px-6 py-3.5 bg-white text-indigo-700 font-extrabold rounded-2xl hover:bg-indigo-50 active:scale-95 transition-all shadow-xl group shrink-0">
                            Review Queue Now
                            <i class="bi bi-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                        </a>
                    @endif
                </div>

                <!-- Abstract Design Elements -->
                <div class="absolute -top-10 -right-10 w-44 h-44 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-10 -left-10 w-60 h-60 bg-indigo-400/20 rounded-full blur-3xl pointer-events-none"></div>
            </div>

            @if(isset($workflow['pendingItems']) && $workflow['pendingItems']->isNotEmpty())
                <!-- Pending Queue Quick Preview -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-5 sm:p-6">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-amber-500/10 text-amber-600 font-bold">
                                <i class="bi bi-clock-history"></i>
                            </span>
                            <h3 class="font-bold text-gray-800 text-sm sm:text-base">Awaiting Your Review (Top 5)</h3>
                        </div>
                        <a href="{{ route('admin.workflow.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 transition">
                            View All Queue &rarr;
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="text-gray-400 font-bold uppercase tracking-wider border-b border-gray-50 pb-2">
                                    <th class="py-2.5">Action &amp; Target</th>
                                    <th class="py-2.5">Campus / Institution</th>
                                    <th class="py-2.5">Submitted By</th>
                                    <th class="py-2.5">Time</th>
                                    <th class="py-2.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach($workflow['pendingItems'] as $item)
                                    <tr class="hover:bg-gray-50/70 transition">
                                        <td class="py-3 font-semibold text-gray-800">
                                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 mr-1.5 uppercase">
                                                {{ $item->action ?? 'Update' }}
                                            </span>
                                            <span>{{ class_basename($item->model_type) }}</span>
                                        </td>
                                        <td class="py-3 text-gray-600 font-medium truncate max-w-xs">
                                            {{ $item->institution?->name ?? 'Global Campus' }}
                                        </td>
                                        <td class="py-3 text-gray-700 font-semibold">
                                            {{ $item->maker?->name ?? 'Staff User' }}
                                        </td>
                                        <td class="py-3 text-gray-400">
                                            {{ $item->created_at?->diffForHumans() }}
                                        </td>
                                        <td class="py-3 text-right">
                                            <a href="{{ route('admin.workflow.show', $item->id) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-50 text-indigo-700 font-bold rounded-lg hover:bg-indigo-600 hover:text-white transition text-xs">
                                                <span>Review</span>
                                                <i class="bi bi-chevron-right text-[10px]"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif

        @if($workflow['myPendingCount'] > 0)
            <!-- Maker Pending Tracker -->
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center text-xl shrink-0">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-amber-900">Your Proposals are Pending</h3>
                        <p class="text-xs text-amber-700 mt-0.5">You have {{ $workflow['myPendingCount'] }} submissions waiting for Checker review.</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-widest text-amber-600 bg-white px-3 py-1 rounded-full border border-amber-200 shrink-0">
                    In Progress
                </span>
            </div>
        @endif

        <!-- Primary Core Operational Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <!-- Institutions / Campuses -->
            <a href="{{ route('admin.institutions.index') }}" class="group bg-white rounded-3xl p-6 shadow-sm border border-gray-100 hover:shadow-xl hover:border-blue-200 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Campuses</p>
                        <h2 class="text-3xl font-black text-gray-900 mt-1 group-hover:text-blue-600 transition">{{ $stats['totalInstitutions'] }}</h2>
                        <span class="inline-block mt-2 text-[11px] font-semibold text-blue-600">Manage Institutions &rarr;</span>
                    </div>
                    <div class="h-12 w-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl group-hover:bg-blue-600 group-hover:text-white transition duration-300">
                        <i class="bi bi-buildings"></i>
                    </div>
                </div>
            </a>

            <!-- Total Admissions -->
            <a href="{{ route('admin.leads.admissions') }}" class="group bg-white rounded-3xl p-6 shadow-sm border border-gray-100 hover:shadow-xl hover:border-emerald-200 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Admissions</p>
                        <h2 class="text-3xl font-black text-gray-900 mt-1 group-hover:text-emerald-600 transition">{{ $stats['totalAdmissions'] }}</h2>
                        <span class="inline-block mt-2 text-[11px] font-semibold text-emerald-600">View Applications &rarr;</span>
                    </div>
                    <div class="h-12 w-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl group-hover:bg-emerald-600 group-hover:text-white transition duration-300">
                        <i class="bi bi-mortarboard"></i>
                    </div>
                </div>
            </a>

            <!-- Total Inquiries -->
            <a href="{{ route('admin.leads.enquiries') }}" class="group bg-white rounded-3xl p-6 shadow-sm border border-gray-100 hover:shadow-xl hover:border-purple-200 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Enquiries</p>
                        <h2 class="text-3xl font-black text-gray-900 mt-1 group-hover:text-purple-600 transition">{{ $stats['totalEnquiries'] }}</h2>
                        <span class="inline-block mt-2 text-[11px] font-semibold text-purple-600">Track Student Leads &rarr;</span>
                    </div>
                    <div class="h-12 w-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-2xl group-hover:bg-purple-600 group-hover:text-white transition duration-300">
                        <i class="bi bi-chat-left-dots"></i>
                    </div>
                </div>
            </a>

            <!-- Active Announcements -->
            <a href="{{ route('admin.announcements.index') }}" class="group bg-white rounded-3xl p-6 shadow-sm border border-gray-100 hover:shadow-xl hover:border-amber-200 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Active Notices</p>
                        <h2 class="text-3xl font-black text-gray-900 mt-1 group-hover:text-amber-600 transition">{{ $stats['activeAnnouncements'] }}</h2>
                        <span class="inline-block mt-2 text-[11px] font-semibold text-amber-600">Manage Notices &rarr;</span>
                    </div>
                    <div class="h-12 w-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl group-hover:bg-amber-600 group-hover:text-white transition duration-300">
                        <i class="bi bi-megaphone"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- Secondary Quick Counters Row -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs font-semibold">
            <div class="bg-white rounded-2xl p-4 border border-gray-100 flex items-center justify-between shadow-xs">
                <span class="text-gray-500">Upcoming Events</span>
                <span class="font-bold text-gray-800 bg-gray-100 px-2.5 py-1 rounded-lg">{{ $stats['upcomingEvents'] }}</span>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100 flex items-center justify-between shadow-xs">
                <span class="text-gray-500">Gallery Images</span>
                <span class="font-bold text-gray-800 bg-gray-100 px-2.5 py-1 rounded-lg">{{ $stats['galleryImages'] }}</span>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100 flex items-center justify-between shadow-xs">
                <span class="text-gray-500">Pending Testimonials</span>
                <span class="font-bold text-gray-800 bg-gray-100 px-2.5 py-1 rounded-lg">{{ $stats['pendingTestimonials'] }}</span>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-gray-100 flex items-center justify-between shadow-xs">
                <span class="text-gray-500">Pending Actions</span>
                <span class="font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-lg">{{ $workflow['pendingToApprove'] }}</span>
            </div>
        </div>

        <!-- Charts & Activity Feed (2 Column Grid) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 1. Interactive Enrollment & Enquiry Trends Chart -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                        <div>
                            <h2 class="text-base font-bold text-gray-800">Admissions &amp; Enquiries Trend</h2>
                            <p class="text-xs text-gray-400">Monthly breakdown for the last 6 months</p>
                        </div>
                        <div class="flex items-center gap-3 text-[11px] font-bold">
                            <span class="flex items-center gap-1 text-emerald-600">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Admissions
                            </span>
                            <span class="flex items-center gap-1 text-purple-600">
                                <span class="h-2.5 w-2.5 rounded-full bg-purple-500"></span> Enquiries
                            </span>
                        </div>
                    </div>

                    <div class="relative h-64 w-full">
                        <canvas id="enrollmentTrendChart"></canvas>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-400">
                    <span>⚡ Live Data Synchronization</span>
                    <a href="{{ route('admin.leads.admissions') }}" class="font-semibold text-indigo-600 hover:underline">Explore Full Reports &rarr;</a>
                </div>
            </div>

            <!-- 2. Real System Activity & Audit Trail -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                        <div>
                            <h2 class="text-base font-bold text-gray-800">Live System Activity</h2>
                            <p class="text-xs text-gray-400">Recent actions and approvals across campuses</p>
                        </div>
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-gray-100 text-gray-600 text-sm">
                            <i class="bi bi-activity"></i>
                        </span>
                    </div>

                    <div class="space-y-4">
                        @forelse($recentActivities as $act)
                            @php
                                $userName = $act->user?->name ?? $act->maker?->name ?? 'Admin User';
                                $actionName = $act->note ?? $act->action ?? 'Updated Content';
                                $timeStr = $act->created_at?->diffForHumans() ?? 'Recently';
                                $statusStr = strtolower($act->status ?? 'pending');
                            @endphp
                            <div class="flex items-start gap-3.5 text-xs">
                                <div class="h-9 w-9 rounded-2xl bg-gradient-to-tr from-indigo-500 to-purple-600 text-white font-bold flex items-center justify-center shrink-0 shadow-xs">
                                    {{ strtoupper(substr($userName, 0, 1)) }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-bold text-gray-800 truncate">{{ $userName }}</p>
                                        <span class="text-[10px] text-gray-400 shrink-0">{{ $timeStr }}</span>
                                    </div>
                                    <p class="text-gray-500 mt-0.5 truncate text-[11px]">{{ $actionName }}</p>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase shrink-0 {{ $statusStr === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($statusStr === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $statusStr }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center py-10 text-gray-400">
                                <i class="bi bi-inbox text-3xl block mb-2 opacity-50"></i>
                                <p class="text-xs">No recent administrative activities logged yet.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-400">
                    <span>Audit trail records</span>
                    <a href="{{ route('admin.workflow.history') }}" class="font-semibold text-indigo-600 hover:underline">View Workflow History &rarr;</a>
                </div>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('enrollmentTrendChart');
        if (!ctx) return;

        const chartData = @json($chartData);

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Admissions',
                        data: chartData.admissions,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#10b981',
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    },
                    {
                        label: 'Enquiries',
                        data: chartData.enquiries,
                        borderColor: '#8b5cf6',
                        backgroundColor: 'rgba(139, 92, 246, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#8b5cf6',
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#1e1b4b',
                        padding: 10,
                        titleFont: { size: 12, weight: 'bold' },
                        bodyFont: { size: 12 },
                        cornerRadius: 8,
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 }, color: '#9ca3af' }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(243, 244, 246, 1)' },
                        ticks: {
                            precision: 0,
                            font: { size: 11 },
                            color: '#9ca3af'
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
