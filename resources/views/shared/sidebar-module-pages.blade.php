@php
    $admin = auth('admin')->check();
    $allModules = (bool) ($enable_auth ?? false);
    $pages = [];

    switch ($sidebarModule) {
        case 'auditmanagement':
            $auditAccess = app(\App\Services\AuditModuleAccess::class);
            $overview = ['Audit Overview', 'audit.analysis', $auditAccess->browse() || ($audit_analysis_auth ?? false) || $allModules];
            $myAudits = ['My audits', 'audit.mine', true, ['audit.mine', 'audit.work']];
            $pages = ($overviewPosition ?? null) === 'first' ? [$overview] : [$myAudits];
            break;
        case 'objectives':
            $objectiveAccess = $admin || $allModules || ($objective_auth ?? false);
            $pages = [
                ['Objective Register', 'objectives.portfolio', $objectiveAccess],
                ['Objectives by department', 'objectives.departments', $objectiveAccess],
                ['Analysis', 'objectives.analysis', $objectiveAccess],
                ['Strategic objectives', 'objectives.strategy', $objectiveAccess, ['objectives.strategy*']],
            ];
            break;
        case 'riskmanagement':
            $riskAccess = $admin || $allModules || ($risk_auth ?? false);
            $pages = [
                ['My risks', 'risk.mine', $riskAccess],
                ['Risk indicators', 'risk.kri.index', $riskAccess, ['risk.kri.*']],
                ['Controls & testing', 'risk.controls.index', $riskAccess, ['risk.controls.*']],
                ['Archived risks', 'risk.archived', app(\App\Services\ModuleWorkflowAccess::class)->permission('delete-risk')],
            ];
            break;
        case 'documentmanagement':
            $documents = app(\App\Services\DocumentWorkspace::class);
            $documentAccess = $documents->canAccess(auth()->user());
            $canDeleteDocuments = $documentAccess && $documents->canDelete(auth()->user());
            $pages = [
                ['Document files', 'doc.files', $documentAccess],
                ['Standard library', 'doc.standard-library', $documentAccess, ['doc.standard-library', 'doc.sample*']],
                ['Procedure drafts', 'doc.document_draft', $documentAccess && $documents->canControl(auth()->user())],
                ['Deleted documents', 'doc.trashdocumentlist', $canDeleteDocuments],
                ['Deleted drafts', 'doc.trashdraftlist', $canDeleteDocuments],
            ];
            break;
        case 'ohsrisk':
            $pages = [['Analysis', '/user/ohsrisk/analysis', $admin || $allModules || ($hsr_auth ?? false)]];
            break;
        case 'vendormanagement':
            $vendorAccess = $admin || $allModules || ($vendor_auth ?? false);
            $pendingList = in_array(request()->query('approval'), ['pending', 'under_review', 'awaiting_approval', 'changes_requested', 'unknown'], true);
            $vendorRegister = request()->routeIs('vendor.index') || request()->is('user/vendor/register');
            $pages = [
                ['Approved vendors', 'vendor.index', $vendorAccess, [], [], $vendorRegister && !$pendingList],
                ['Vendors awaiting approval', 'vendor.index', $vendorAccess, [], ['approval' => 'pending'], $vendorRegister && $pendingList],
                ['My evaluations', 'vendor.my-evaluations', auth()->check(),
                    ['vendor.my-evaluations', 'vendor.cycle.*', 'vendor.approvals', 'vendor.reviewvendor', 'vendor.approvevendor']],
                ['Analysis', 'vendor.analysis', $admin || $allModules || ($vendor_analysis_auth ?? false)],
                ['Procurement data', 'vendor.procurement.import', $admin && \Illuminate\Support\Facades\Schema::hasTable('vendor_procurement_evidence')],
                ['Automation', 'vendor.automation.index', \App\Http\Controllers\VendorAutomationController::canView()
                    && \Illuminate\Support\Facades\Schema::hasTable('vendor_automation_alerts')],
                ['Archived vendors', 'vendor.archived', app(\App\Services\VendorWorkflow::class)->canArchive()],
            ];
            break;
        case 'elearning':
            $pages = [
                ['My learning', 'elearning.micro.index', true],
                ['Assigned learning', 'elearning.micro.assigned', auth('web')->check(), ['elearning.micro.assigned', 'elearning.micro.due']],
                ['Manage learning', 'elearning.micro.author', $admin || Gate::allows('elearning-add-content')],
            ];
            break;
        case 'esg_scoring':
            $pages = [['Evidence register', '/user/score/evidence', true]];
            break;
    }
@endphp
@foreach($pages as $page)
    @php
        [$label, $destination, $allowed] = $page;
        $isPath = strpos($destination, '/') === 0;
    @endphp
    @if($allowed && ($isPath || Route::has($destination)))
        @php
            $current = $page[5] ?? ($isPath
                ? request()->is(ltrim($destination, '/'))
                : request()->routeIs(...($page[3] ?? [$destination])));
        @endphp
        <li class="nav-main-item">
            <a class="nav-main-link{{ $current ? ' active' : '' }}" href="{{ $isPath ? url($destination) : route($destination, $page[4] ?? []) }}"
               @if($current) aria-current="page" @endif>
                <i class="nav-main-link-icon fa fa-circle" style="font-size:10px" aria-hidden="true"></i>
                <span class="nav-main-link-name">{{ $label }}</span>
            </a>
        </li>
    @endif
@endforeach
