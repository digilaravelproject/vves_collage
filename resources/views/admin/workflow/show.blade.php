@extends('layouts.admin.app')

@section('title', 'Review Change')

@section('content')
<div class="container-fluid px-4 py-8">
    <div class="mb-8 flex items-center justify-between">
        <div>
            <nav class="flex mb-2" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-2">
                    <li><a href="{{ route('admin.workflow.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">Workflow</a></li>
                    <li class="flex items-center space-x-2 font-medium text-slate-400">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"></path></svg>
                        <span class="text-slate-600">Review Request #{{ $pendingAction->id }}</span>
                    </li>
                </ol>
            </nav>
            @php
                $recordName = $pendingAction->model
                    ? ($pendingAction->model->name ?? $pendingAction->model->title ?? ('Record #' . $pendingAction->model_id))
                    : 'a new ' . class_basename($pendingAction->model_type);
                $actionLabel = match($pendingAction->action) {
                    'CREATE' => 'Create New',
                    'UPDATE' => 'Update',
                    'DELETE' => 'Delete',
                    'BULK_CREATE' => 'Add Multiple',
                    default => $pendingAction->action,
                };

                // Human-friendly labels for common technical field names
                $fieldLabels = [
                    'slug' => 'Web Link Name (Slug)',
                    'status' => 'Status',
                    'is_active' => 'Status',
                    'active' => 'Status',
                    'logo' => 'Logo',
                    'banner' => 'Banner Image',
                    'banner_image' => 'Banner Image',
                    'video_url' => 'Video Link',
                    'created_at' => 'Created Date',
                    'updated_at' => 'Last Updated',
                ];

                // Which fields actually differ (used for the top-of-page summary)
                $changedKeys = [];
                $proposedKeys = $pendingAction->action === 'CREATE'
                    ? array_keys($proposedData ?: [])
                    : array_diff(array_keys($proposedData ?: []), ['_token', '_method', 'id', 'status_toggle_present']);
                foreach ($proposedKeys as $ck) {
                    if ($pendingAction->action === 'CREATE') { $changedKeys[] = $ck; continue; }
                    $cv = ($currentData && isset($currentData[$ck])) ? $currentData[$ck] : null;
                    $pv = $proposedData[$ck];
                    $cvN = is_array($cv) ? json_encode($cv) : ((($cv === null || $cv === '') ? null : trim((string)$cv)));
                    $pvN = is_array($pv) ? json_encode($pv) : ((($pv === null || $pv === '') ? null : trim((string)$pv)));
                    if ($cvN !== $pvN) { $changedKeys[] = $ck; }
                }
                $hasAnyChangedField = count($changedKeys) > 0;
            @endphp
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div class="min-w-0">
            <h1 class="text-3xl font-bold text-slate-800">{{ $actionLabel }}: {{ $recordName }}</h1>
            <p class="text-slate-500 text-sm mt-1">
                @if($pendingAction->action === 'DELETE')
                    You are reviewing the deletion of this record. After approval, it will be permanently removed from the site.
                @elseif($pendingAction->action === 'CREATE')
                    You are reviewing a new record. After approval, it will go live on the site.
                @else
                    You are reviewing changes to this record. After approval, the new values will go live on the site.
                @endif
            </p>

            {{-- Top summary: what happens on approval --}}
            @if($pendingAction->action !== 'CREATE' && $pendingAction->action !== 'DELETE')
                @if($hasAnyChangedField)
                    <div class="mt-3 inline-flex items-start gap-2 max-w-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-3 text-sm">
                        <i class="bi bi-check-circle-fill mt-0.5"></i>
                        <span><strong>{{ count($changedKeys) }}</strong> field{{ count($changedKeys) > 1 ? 's are' : ' is' }} different: <strong>{{ collect($changedKeys)->map(fn($k) => $fieldLabels[$k] ?? str_replace('_', ' ', ucfirst($k)))->join(', ') }}</strong>. Approving will publish these.</span>
                    </div>
                @else
                    <div class="mt-3 flex items-start gap-3 max-w-2xl bg-amber-50 border border-amber-300 rounded-xl px-4 py-3">
                        <i class="bi bi-exclamation-triangle-fill text-amber-500 text-lg mt-0.5"></i>
                        <div>
                            <p class="text-sm font-bold text-amber-800">No visible changes found</p>
                            <p class="text-xs text-amber-700 leading-relaxed mt-0.5">The requested values look the same as what is already live. This request may only affect system information, or it may be a duplicate. If you are not sure, it is safer to <strong>Reject</strong> it and ask the requester to clarify.</p>
                        </div>
                    </div>
                @endif
            @endif
            </div>
            @if(auth()->user()->can('workflow.approve') && $pendingAction->maker_id !== auth()->id() && $pendingAction->status === 'pending')
            <div class="flex gap-4 shrink-0">
            <button type="button" onclick="const m = document.getElementById('rejectModal'); m.classList.remove('hidden'); m.classList.add('flex');" class="px-6 py-2.5 bg-white border border-rose-600 text-rose-600 font-semibold rounded-xl hover:bg-rose-50 transition-all duration-300">
                @if($pendingAction->action !== 'CREATE' && $pendingAction->action !== 'DELETE' && !$hasAnyChangedField)
                    Reject &amp; Clarify
                @else
                    Reject Change
                @endif
            </button>
            <form action="{{ route('admin.workflow.approve', $pendingAction) }}" method="POST" onsubmit="return confirm('@if($pendingAction->action !== "CREATE" && $pendingAction->action !== "DELETE" && !$hasAnyChangedField)\nNo changes were detected in this request. Are you sure you want to approve it anyway?@else\nAre you sure you want to approve and apply these changes live?@endif');">
                @csrf
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 text-white font-semibold rounded-xl hover:bg-emerald-700 shadow-lg shadow-emerald-200 transition-all duration-300">
                    Approve & Publish
                </button>
            </form>
            </div>
            @endif
            </div>
            </div>

    @if(session('error'))
    <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-700 p-4 mb-8 rounded-r-lg shadow-sm">
        <span class="font-medium">{{ session('error') }}</span>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Main Content (Comparison) -->
        <div class="lg:col-span-2 space-y-8">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <h3 class="font-bold text-slate-800">Proposed Changes</h3>
                    <span class="px-3 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full uppercase">{{ $pendingAction->action }}</span>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 gap-6">
                        @php $hasAnyChangedField = count($changedKeys) > 0; @endphp
                        @foreach($proposedData as $key => $value)
                            @if(!in_array($key, ['_token', '_method', 'id', 'status_toggle_present']))
                                @php
                                    $currentVal = ($currentData && isset($currentData[$key])) ? $currentData[$key] : null;
                                    $isChanged = true;
                                    if ($pendingAction->action !== 'CREATE') {
                                        if (is_array($currentVal) || is_array($value)) {
                                            $isChanged = json_encode($currentVal) !== json_encode($value);
                                        } else {
                                            $normalizedCurrent = ($currentVal === null || $currentVal === '') ? null : trim((string)$currentVal);
                                            $normalizedProposed = ($value === null || $value === '') ? null : trim((string)$value);
                                            $isChanged = $normalizedCurrent !== $normalizedProposed;
                                        }
                                    }
                                @endphp
                                @if($isChanged)
                                    @php $hasAnyChangedField = true; @endphp
                                    <div class="border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">{{ $fieldLabels[$key] ?? str_replace('_', ' ', $key) }}</label>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            {{-- Current State --}}
                                            <div class="p-3 bg-slate-50 rounded-lg border border-slate-100">
                                                <span class="text-xs font-bold text-slate-400 block mb-1 uppercase">Current</span>
                                                <div class="text-sm text-slate-600">
                                                    @if($pendingAction->action === 'CREATE')
                                                        <span class="text-slate-400 italic">[New Record]</span>
                                                    @else
                                                        @php $currentVal = ($currentData && isset($currentData[$key])) ? $currentData[$key] : null; @endphp
                                                        @if((str_contains($key, 'image') || str_contains($key, 'photo') || str_contains($key, 'pdf')) && !is_array($currentVal))
                                                            @if($currentVal)
                                                                <a href="{{ asset('storage/'.$currentVal) }}" target="_blank" class="text-blue-600 underline">View Current File</a>
                                                            @else
                                                                <span class="text-slate-400 italic">No File</span>
                                                            @endif
                                                        @elseif(is_array($currentVal))
                                                            <pre class="text-xs bg-slate-100 p-2 rounded mt-1 overflow-x-auto">{{ json_encode($currentVal, JSON_PRETTY_PRINT) }}</pre>
                                                        @elseif($key === 'status')
                                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ ($currentVal == 1 || $currentVal === true || $currentVal === 'true' || $currentVal === '1') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                                                {{ ($currentVal == 1 || $currentVal === true || $currentVal === 'true' || $currentVal === '1') ? 'Active' : 'Disabled' }}
                                                            </span>
                                                        @else
                                                            {{ is_string($currentVal) || is_numeric($currentVal) ? $currentVal : ($currentVal ?? '[Empty]') }}
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                            
                                            {{-- Proposed State --}}
                                            <div class="p-3 bg-emerald-50 rounded-lg border border-emerald-100">
                                                <span class="text-xs font-bold text-emerald-400 block mb-1 uppercase">Proposed</span>
                                                <div class="text-sm text-emerald-900 font-semibold">
                                                    @if((str_contains($key, 'image') || str_contains($key, 'photo') || str_contains($key, 'pdf')) && !is_array($value))
                                                        @if($value)
                                                            <div class="flex flex-col gap-2">
                                                                @if(str_contains($key, 'image') || str_contains($key, 'photo'))
                                                                    <img src="{{ asset('storage/'.$value) }}" class="h-20 w-auto rounded border border-emerald-200 shadow-sm">
                                                                @endif
                                                                <a href="{{ asset('storage/'.$value) }}" target="_blank" class="text-emerald-700 underline text-xs">View Proposed File</a>
                                                            </div>
                                                        @else
                                                            <span class="text-slate-400 italic">No File</span>
                                                        @endif
                                                    @elseif(is_array($value))
                                                        <pre class="text-xs bg-emerald-100/50 p-2 rounded mt-1 overflow-x-auto">{{ json_encode($value, JSON_PRETTY_PRINT) }}</pre>
                                                    @elseif($key === 'status')
                                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ ($value == 1 || $value === true || $value === 'true' || $value === '1') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                                            {{ ($value == 1 || $value === true || $value === 'true' || $value === '1') ? 'Active' : 'Disabled' }}
                                                        </span>
                                                    @else
                                                        {{ is_string($value) || is_numeric($value) ? $value : ($value === true ? 'TRUE' : ($value === false ? 'FALSE' : ($value ?? '[Empty]'))) }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endif
                        @endforeach

                        @if(!$hasAnyChangedField)
                            <div class="text-center py-8">
                                <div class="mx-auto h-12 w-12 rounded-full bg-slate-100 flex items-center justify-center mb-3">
                                    <i class="bi bi-info-circle text-2xl text-slate-400"></i>
                                </div>
                                <p class="font-semibold text-slate-700">No visible changes found in this request</p>
                                <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto leading-relaxed">
                                    The requested values look the same as what is currently live. This request may only affect system information, or it may be a duplicate.
                                    If you are not sure, it is safer to <strong>Reject</strong> it and ask the requester to clarify.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Audit Trail -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                    <h3 class="font-bold text-slate-800">History & Logs</h3>
                </div>
                <div class="p-6">
                    <div class="relative pl-8 border-l-2 border-slate-100 space-y-8">
                        @foreach($pendingAction->logs as $log)
                        <div class="relative">
                            <div class="absolute -left-[41px] top-0 h-4 w-4 rounded-full border-4 border-white {{ $log->action === 'approved' ? 'bg-emerald-500' : 'bg-rose-500' }}"></div>
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-bold text-slate-800 uppercase">{{ $log->user->name }}</span>
                                    <span class="text-xs text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm text-slate-600 bg-slate-50 p-3 rounded-lg border border-slate-100 italic">"{{ $log->note }}"</p>
                            </div>
                        </div>
                        @endforeach
                        
                        <!-- Initial Action -->
                        <div class="relative">
                            <div class="absolute -left-[41px] top-0 h-4 w-4 rounded-full border-4 border-white bg-amber-500"></div>
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-bold text-slate-800 uppercase">{{ $pendingAction->maker->name }}</span>
                                    <span class="text-xs text-slate-400">{{ $pendingAction->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm text-slate-600">Submitted request for <strong>{{ $pendingAction->action }}</strong> on {{ class_basename($pendingAction->model_type) }}.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="space-y-8">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-4">Maker Information</h4>
                    <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="h-12 w-12 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-md shadow-indigo-100">
                            {{ strtoupper(substr($pendingAction->maker->name, 0, 2)) }}
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">{{ $pendingAction->maker->name }}</p>
                            <p class="text-xs text-slate-500">{{ $pendingAction->maker->roles->pluck('name')->first() ?? 'Staff' }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-6 pt-6 border-t border-slate-100">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-slate-400 font-medium">Status</span>
                            <span class="font-bold text-amber-600 uppercase">{{ $pendingAction->status }}</span>
                        </div>
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-slate-400 font-medium">Institution</span>
                            <span class="text-slate-700 font-semibold">{{ $pendingAction->institution->name ?? 'New / Global' }}</span>
                        </div>
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-slate-400 font-medium">Model Type</span>
                            <span class="text-slate-700 font-semibold">{{ class_basename($pendingAction->model_type) }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-400 font-medium">Target ID</span>
                            <span class="text-slate-700 font-semibold">#{{ $pendingAction->model_id ?? 'New' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Documents & Images in this Record -->
            @php
                $viewableFiles = [];
                foreach (['Current' => ($currentData ?: []), 'Proposed' => ($proposedData ?: [])] as $sourceLabel => $sourceData) {
                    foreach ($sourceData as $fk => $fv) {
                        $fileKey = (str_contains($fk, 'image') || str_contains($fk, 'photo') || str_contains($fk, 'pdf') || str_contains($fk, 'document') || str_contains($fk, 'logo') || str_contains($fk, 'banner') || str_contains($fk, 'file')) ? $fk : null;
                        if (!$fileKey) continue;
                        $items = is_array($fv) ? array_filter($fv, fn($i) => is_string($i)) : (is_string($fv) ? [$fv] : []);
                        foreach ($items as $fval) {
                            $viewableFiles[] = ['source' => $sourceLabel, 'key' => $fk, 'path' => $fval];
                        }
                    }
                }
            @endphp
            @if(count($viewableFiles))
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">Documents &amp; Images</h4>
                    <p class="text-xs text-slate-400 mb-4">Files attached to this record. Click any file to open it in a new tab.</p>
                    <div class="space-y-3">
                        @foreach($viewableFiles as $f)
                            @php
                                $fSrc = (str_starts_with($f['path'], 'http') || str_starts_with($f['path'], '//'))
                                    ? $f['path']
                                    : asset('storage/' . $f['path']);
                                $fIsImage = preg_match('/\.(jpg|jpeg|png|gif|webp|bmp)$/i', $f['path']);
                            @endphp
                            <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl border border-slate-100">
                                @if($fIsImage)
                                    <img src="{{ $fSrc }}" alt="{{ $f['key'] }}" class="h-12 w-12 object-cover rounded-lg border">
                                @else
                                    <div class="h-12 w-12 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-600 text-lg">
                                        <i class="bi bi-file-earmark"></i>
                                    </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-bold text-slate-700 truncate">{{ $f['source'] }}: {{ $f['key'] }}</p>
                                    <a href="{{ $fSrc }}" target="_blank" class="text-xs text-indigo-600 underline font-medium">View file</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @else
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Documents &amp; Images</h4>
                    <p class="text-xs text-slate-400">This record has no attached documents or images.</p>
                </div>
            </div>
            @endif

            <!-- Security Notice -->
            <div class="bg-indigo-900 rounded-2xl p-6 text-white shadow-xl shadow-indigo-100 relative overflow-hidden">
                <div class="absolute -right-4 -top-4 h-24 w-24 bg-white/10 rounded-full"></div>
                <div class="relative z-10">
                    <div class="flex items-center gap-3 mb-4">
                        <svg class="h-6 w-6 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m3.332-4.706C11.054 10.053 9.465 8.358 8.1 6m4 0v2m0 0v2m0-2h2m-2 0H10m11 4a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h4 class="font-bold uppercase tracking-wider text-xs">Security Protocol</h4>
                    </div>
                    <p class="text-xs text-indigo-100 leading-relaxed mb-4">
                        Approving this request will immediately overwrite production data. Ensure all fields (names, slugs, and JSON payloads) are accurate.
                    </p>
                    <div class="text-[10px] font-mono text-indigo-400 bg-black/20 p-2 rounded">
                        Audit Log: {{ now()->format('Y-m-d H:i:s') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@hasanyrole('Approver|Super Admin|admin')
<!-- Reject Modal -->
<div id="rejectModal" class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
        <div class="p-8">
            <h2 class="text-2xl font-bold text-slate-800 mb-2">Reject Request</h2>
            <p class="text-slate-500 mb-6">Please provide a reason for rejecting this change so the Maker can correct it.</p>
            <form action="{{ route('admin.workflow.reject', $pendingAction) }}" method="POST">
                @csrf
                <textarea name="notes" required rows="4" class="w-full px-4 py-3 rounded-2xl border-slate-200 focus:ring-rose-500 focus:border-rose-500 placeholder:text-slate-300" placeholder="Type clarification for rejection..."></textarea>
                <div class="mt-8 flex gap-4">
                    <button type="button" onclick="const m = document.getElementById('rejectModal'); m.classList.add('hidden'); m.classList.remove('flex');" class="flex-1 px-6 py-3 border border-slate-200 text-slate-600 font-bold rounded-xl hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="flex-1 px-6 py-3 bg-rose-600 text-white font-bold rounded-xl hover:bg-rose-700 shadow-lg shadow-rose-200">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endhasanyrole

@endsection
